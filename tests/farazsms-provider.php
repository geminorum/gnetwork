<?php
/**
 * Standalone Faraz SMS provider checks.
 *
 * Run: php tests/farazsms-provider.php
 */

declare( strict_types=1 );

namespace {
	if ( ! defined( 'ABSPATH' ) )
		define( 'ABSPATH', __DIR__.'/' );

	if ( ! class_exists( 'WP_Error' ) ) {
		class WP_Error {
			public $errors = [];
			public $error_data = [];

			public function __construct( $code = '', $message = '', $data = '' ) {
				if ( $code )
					$this->errors[$code][] = $message;
			}

			public function get_error_message() {
				foreach ( $this->errors as $messages )
					return $messages[0] ?? '';

				return '';
			}
		}
	}

	if ( ! function_exists( '_x' ) ) {
		function _x( $text, $context, $domain = NULL ) {
			return $text;
		}
	}

	if ( ! function_exists( 'wp_json_encode' ) ) {
		function wp_json_encode( $data, $options = 0, $depth = 512 ) {
			return json_encode( $data, $options | JSON_UNESCAPED_UNICODE, $depth );
		}
	}

	require_once dirname( __DIR__ ).'/includes/Core/Base.php';
	require_once dirname( __DIR__ ).'/includes/Core/Error.php';
	require_once dirname( __DIR__ ).'/includes/Core/Number.php';
	require_once dirname( __DIR__ ).'/includes/Provider.php';
	require_once dirname( __DIR__ ).'/includes/Providers/Farazsms.php';
}

namespace geminorum\gNetwork\Tests {

	use geminorum\gNetwork\Providers\Farazsms;
	use ReflectionClass;
	use ReflectionMethod;
	use ReflectionProperty;

	final class FarazsmsProviderTest
	{
		private int $passed = 0;
		private int $failed = 0;
		private Farazsms $provider;

		public function run(): int
		{
			$this->provider = $this->makeProvider();

			$this->testRegistration();
			$this->testEndpoints();
			$this->testHeaders();
			$this->testSimplePayload();
			$this->testPatternPayload();
			$this->testRecipientNormalization();
			$this->testResultDetection();
			$this->testJsonEncoding();
			$this->testBrandRule();

			echo PHP_EOL.$this->passed.' passed, '.$this->failed.' failed'.PHP_EOL;

			return $this->failed ? 1 : 0;
		}

		private function makeProvider(): Farazsms
		{
			$reflection = new ReflectionClass( Farazsms::class );
			$provider   = $reflection->newInstanceWithoutConstructor();

			$this->set( $provider, 'api_key', 'test-api-key' );
			$this->set( $provider, 'options', [
				'farazsms_api_key'       => 'test-api-key',
				'farazsms_from_number'   => '90008361',
				'farazsms_admin_numbers' => '09120000000',
				'farazsms_number_format' => 'english',
				'debug_providers'        => '0',
			] );

			return $provider;
		}

		private function testRegistration(): void
		{
			$sms = file_get_contents( dirname( __DIR__ ).'/includes/Modules/SMS.php' );

			$this->assertTrue(
				FALSE !== strpos( $sms, "'farazsms'" )
					&& FALSE !== strpos( $sms, 'Farazsms::class' ),
				'Faraz SMS is registered in the SMS module provider loader'
			);
		}

		private function testEndpoints(): void
		{
			$this->assertSame(
				'https://api.farazsms.com/ws/v1/sms/simple',
				$this->call( 'apiEndpoint', [ 'sms', 'simple' ] ),
				'Simple SMS endpoint uses the official Faraz SMS base URL'
			);

			$this->assertSame(
				'https://api.farazsms.com/ws/v1/sms/pattern',
				$this->call( 'apiEndpoint', [ 'sms', 'pattern' ] ),
				'Pattern SMS endpoint uses the official Faraz SMS base URL'
			);

			$this->assertSame(
				'https://api.farazsms.com/ws/v1/account/balance',
				$this->call( 'apiEndpoint', [ 'account', 'balance' ] ),
				'Balance endpoint uses the official Faraz SMS base URL'
			);
		}

		private function testHeaders(): void
		{
			$headers = $this->call( 'curlDefaultHeaders' );

			$this->assertSame(
				[
					'Api-Key: test-api-key',
					'Content-Type: application/json',
					'Accept: application/json',
				],
				$headers,
				'Auth headers match the official Faraz SMS REST spec'
			);
		}

		private function testSimplePayload(): void
		{
			$payload = $this->call( 'simplePayload', [
				'hello',
				[ '09120000000' ],
				'90008361',
				'english',
			] );

			$this->assertSame(
				[
					'text'          => 'hello',
					'recipients'    => [ '09120000000' ],
					'line_number'   => '90008361',
					'number_format' => 'english',
				],
				$payload,
				'Simple SMS payload matches POST /ws/v1/sms/simple'
			);
		}

		private function testPatternPayload(): void
		{
			$payload = $this->call( 'patternPayload', [
				'otp-code',
				[ 'var1' => 'val1' ],
				'09120000000',
				'90008361',
				'english',
			] );

			$this->assertSame( 'otp-code', $payload['code'], 'Pattern payload includes the pattern code' );
			$this->assertSame( '09120000000', $payload['recipient'], 'Pattern payload includes a single recipient' );
			$this->assertSame( '90008361', $payload['line_number'], 'Pattern payload includes the line number' );
			$this->assertSame( 'english', $payload['number_format'], 'Pattern payload uses english number format' );
			$this->assertTrue( $payload['attributes'] instanceof \stdClass, 'Pattern attributes are encoded as a JSON object' );
			$this->assertSame( 'val1', $payload['attributes']->var1, 'Pattern attributes keep variable values' );

			$encoded = json_decode( $this->call( 'encodePayload', [ $payload ] ), TRUE );

			$this->assertSame(
				[
					'code'          => 'otp-code',
					'attributes'    => [ 'var1' => 'val1' ],
					'recipient'     => '09120000000',
					'line_number'   => '90008361',
					'number_format' => 'english',
				],
				$encoded,
				'Pattern SMS JSON body matches POST /ws/v1/sms/pattern'
			);
		}

		private function testRecipientNormalization(): void
		{
			$this->assertSame(
				[ '09120000000', '09120000002' ],
				$this->call( 'normalizeRecipients', [ '09120000000, +989120000002' ] ),
				'Comma-separated and +98 numbers normalize to 09xxxxxxxxx'
			);

			$this->assertSame(
				[ '09120000000' ],
				$this->call( 'normalizeRecipients', [ '9120000000' ] ),
				'Ten-digit numbers gain the leading zero'
			);

			$this->assertSame(
				'otp-code',
				$this->call( 'patternCode', [ [ 'code' => 'otp-code' ] ] ),
				'Pattern code can be supplied in send attributes'
			);
		}

		private function testResultDetection(): void
		{
			$this->assertTrue(
				$this->call( 'isResults', [ [ 'status' => 'success', 'data' => [ 'id' => 1 ] ] ] ),
				'Success envelope is treated as a successful API result'
			);

			$this->assertFalse(
				$this->call( 'isResults', [ [ 'status' => 'error', 'message' => 'Unauthorized' ] ] ),
				'Error envelope is treated as a failed API result'
			);
		}

		private function testJsonEncoding(): void
		{
			$payload = $this->call( 'simplePayload', [
				'متن پیام',
				[ '09120000000' ],
				'90008361',
				'english',
			] );

			$json = $this->call( 'encodePayload', [ $payload ] );
			$data = json_decode( $json, TRUE );

			$this->assertSame( 'متن پیام', $data['text'], 'JSON encoding keeps UTF-8 message text' );
			$this->assertSame( [ '09120000000' ], $data['recipients'], 'JSON encoding keeps recipients as an array' );
		}

		private function testBrandRule(): void
		{
			$files = [
				dirname( __DIR__ ).'/includes/Providers/Farazsms.php',
				dirname( __DIR__ ).'/includes/Modules/SMS.php',
				__FILE__,
			];

			$needles = [
				'ip'.'panel',
				'med'.'iana',
				'iran'.'payamak',
			];

			foreach ( $files as $file ) {
				$contents = strtolower( file_get_contents( $file ) );
				$found    = FALSE;

				foreach ( $needles as $needle )
					if ( FALSE !== strpos( $contents, $needle ) )
						$found = TRUE;

				$this->assertFalse(
					$found,
					basename( $file ).' does not mention restricted provider aliases'
				);
			}
		}

		private function call( string $method, array $args = [] )
		{
			$reflection = new ReflectionMethod( $this->provider, $method );
			$reflection->setAccessible( TRUE );

			return $reflection->invokeArgs( $this->provider, $args );
		}

		private function set( object $object, string $property, $value ): void
		{
			$reflection = new ReflectionProperty( $object, $property );
			$reflection->setAccessible( TRUE );
			$reflection->setValue( $object, $value );
		}

		private function assertSame( $expected, $actual, string $message ): void
		{
			if ( $expected === $actual ) {
				$this->passed++;
				echo 'PASS  '.$message.PHP_EOL;
				return;
			}

			$this->failed++;
			echo 'FAIL  '.$message.PHP_EOL;
			echo '      expected: '.var_export( $expected, TRUE ).PHP_EOL;
			echo '      actual:   '.var_export( $actual, TRUE ).PHP_EOL;
		}

		private function assertTrue( $actual, string $message ): void
		{
			$this->assertSame( TRUE, (bool) $actual, $message );
		}

		private function assertFalse( $actual, string $message ): void
		{
			$this->assertSame( FALSE, (bool) $actual, $message );
		}
	}
}

namespace {
	exit( ( new \geminorum\gNetwork\Tests\FarazsmsProviderTest() )->run() );
}
