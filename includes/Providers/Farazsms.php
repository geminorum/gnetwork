<?php namespace geminorum\gNetwork\Providers;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork;
use geminorum\gNetwork\Settings;
use geminorum\gNetwork\Core\Error;
use geminorum\gNetwork\Core\Number;

class Farazsms extends gNetwork\Provider
{

	// https://docs.farazsms.com
	// https://farazsms.com

	const API_KEY_CONSTANT = 'FARAZSMS_API_KEY';

	protected $key  = 'farazsms';
	protected $type = 'sms';

	protected $api_uri    = 'https://api.farazsms.com/ws/v1/';
	protected $api_suffix = '';

	public function providerName(): string
	{
		return _x( 'Faraz SMS', 'Provider: Farazsms', 'gnetwork-admin' );
	}

	protected function setup_actions()
	{
		$this->api_key = self::const(
			static::API_KEY_CONSTANT,
			$this->options['farazsms_api_key']
		);
	}

	public function default_settings(): array
	{
		return [
			'api_key' => [
				'type'        => 'text',
				'title'       => _x( 'API Key', 'Provider: Farazsms', 'gnetwork-admin' ),
				'description' => _x( 'Key for communication between this site and Faraz SMS.', 'Provider: Farazsms', 'gnetwork-admin' ),
				'constant'    => static::API_KEY_CONSTANT,
				'field_class' => [ 'regular-text', 'code-text' ],
			],
			'from_number' => [
				'type'        => 'text',
				'title'       => _x( 'From Number', 'Provider: Farazsms', 'gnetwork-admin' ),
				'description' => _x( 'Specifies the phone number that messages should be sent from.', 'Provider: Farazsms', 'gnetwork-admin' ),
				'field_class' => [ 'regular-text', 'code-text' ],
			],
			'admin_numbers' => [
				'type'        => 'text',
				'title'       => _x( 'Admin Numbers', 'Provider: Farazsms', 'gnetwork-admin' ),
				'field_class' => [ 'regular-text', 'code-text' ],
			],
			'pattern_code' => [
				'type'        => 'text',
				'title'       => _x( 'Pattern Code', 'Provider: Farazsms', 'gnetwork-admin' ),
				'description' => _x( 'Optional default pattern code used for OTP and pattern messages.', 'Provider: Farazsms', 'gnetwork-admin' ),
				'field_class' => [ 'regular-text', 'code-text' ],
			],
			'number_format' => [
				'type'        => 'select',
				'title'       => _x( 'Number Format', 'Provider: Farazsms', 'gnetwork-admin' ),
				'description' => _x( 'Digit format sent to the Faraz SMS API.', 'Provider: Farazsms', 'gnetwork-admin' ),
				'default'     => 'english',
				'values'      => [
					'english' => _x( 'English', 'Provider: Farazsms', 'gnetwork-admin' ),
					'persian' => _x( 'Persian', 'Provider: Farazsms', 'gnetwork-admin' ),
				],
			],
		];
	}

	public function settings_section()
	{
		Settings::fieldSection(
			_x( 'Faraz SMS', 'Provider: Farazsms: Settings', 'gnetwork-admin' ),
			_x( 'Faraz SMS is a Persian SMS Provider.', 'Provider: Farazsms: Settings', 'gnetwork-admin' )
		);
	}

	protected function curlDefaultHeaders( $method = NULL )
	{
		return [
			'Api-Key: '.$this->api_key,
			'Content-Type: application/json',
			'Accept: application/json',
		];
	}

	protected function curlResults( $response, $code )
	{
		return json_decode( $response, TRUE );
	}

	protected function isResults( $response, $status_code = NULL )
	{
		if ( self::isError( $response ) )
			return FALSE;

		if ( ! is_array( $response ) )
			return FALSE;

		if ( isset( $response['status'] )
			&& 'success' === $response['status'] )
				return TRUE;

		return FALSE;
	}

	protected function curlExecute( $url, $data = [], $method = 'get', $headers = [] )
	{
		if ( ! $url )
			return new Error( 'curl_no_endpoint', 'NO EndPoint for cURL' );

		$handle = curl_init();

		curl_setopt( $handle, CURLOPT_URL, $url );
		curl_setopt( $handle, CURLOPT_HTTPHEADER, array_merge( $this->curlDefaultHeaders( $method ), $headers ) );
		curl_setopt( $handle, CURLOPT_RETURNTRANSFER, TRUE );

		switch ( strtolower( $method ) ) {

			case 'get':

				curl_setopt( $handle, CURLOPT_CUSTOMREQUEST, 'GET' );
				break;

			case 'post':

				curl_setopt( $handle, CURLOPT_POST, TRUE );
				curl_setopt( $handle, CURLOPT_POSTFIELDS, $this->encodePayload( $data ) );
				break;

			case 'put':

				curl_setopt( $handle, CURLOPT_CUSTOMREQUEST, 'PUT' );
				curl_setopt( $handle, CURLOPT_POSTFIELDS, $this->encodePayload( $data ) );
				break;

			case 'delete':

				curl_setopt( $handle, CURLOPT_CUSTOMREQUEST, 'DELETE' );
		}

		$response = curl_exec( $handle );
		$httpcode = curl_getinfo( $handle, CURLINFO_HTTP_CODE );

		if ( ! empty( $this->options['debug_providers'] ) )
			gNetwork\Logger::DEBUG( 'CURL-CALL: {provider}: {code}::{url} - {data} - {response}', [
				'provider' => $this->key,
				'code'     => $httpcode,
				'url'      => $url,
				'data'     => $data,
				'response' => $response,
			] );

		return $this->curlResults( $response, $httpcode );
	}

	public function providerStatus(): false|array
	{
		if ( $balance = $this->providerBalance() )
			return [
				'working',
				sprintf(
					/* translators: `%s`: toman */
					_x( '%s Tomans for SMS', 'Provider: Farazsms', 'gnetwork-admin' ),
					Number::format( $balance )
				),
			];

		return [
			'warning -must-charge',
			_x( 'Charge SMS Credits!', 'Provider: Farazsms', 'gnetwork-admin' ),
		];
	}

	public function providerBalance()
	{
		static $balance = NULL;

		if ( ! is_null( $balance ) )
			return $balance;

		$results = $this->curlExecute( $this->apiEndpoint( 'account', 'balance' ) );

		if ( ! $this->isResults( $results ) )
			return FALSE;

		$balance = isset( $results['data']['balanceAmount'] )
			? $results['data']['balanceAmount']
			: FALSE;

		return $balance;
	}

	public function smsSend( $message, $target = NULL, $atts = [] )
	{
		$pattern = $this->patternCode( $atts );

		if ( ! $pattern
			&& ( ! empty( $atts['attributes'] ) || ! empty( $atts['otp'] ) ) )
				$pattern = $this->options['farazsms_pattern_code'] ?? '';

		if ( $pattern )
			return $this->smsPattern( $pattern, $target, $atts, $message );

		$args = self::parsed( [
			'recipients'    => $target ?: $this->options['farazsms_admin_numbers'],
			'line_number'   => $this->options['farazsms_from_number'],
			'text'          => $message,
			'number_format' => $this->numberFormat(),
		], $atts );

		$recipients = $this->normalizeRecipients( $args['recipients'] );

		if ( empty( $recipients ) )
			return new Error( 'sms_no_reciver', 'NO SMS Reciver', $args );

		if ( empty( $args['line_number'] ) )
			return new Error( 'sms_no_sender', 'NO SMS Sender', $args );

		$payload = $this->simplePayload(
			$args['text'],
			$recipients,
			$args['line_number'],
			$args['number_format']
		);

		$results = $this->curlExecute( $this->apiEndpoint( 'sms', 'simple' ), $payload, 'post' );

		if ( ! $this->isResults( $results ) )
			return FALSE;

		return $results;
	}

	public function smsBulk( $message, $target = NULL, $atts = [] )
	{
		return $this->smsSend( $message, $target, $atts );
	}

	public function smsPattern( $code, $target = NULL, $atts = [], $message = NULL )
	{
		$args = self::parsed( [
			'recipient'     => $target ?: $this->options['farazsms_admin_numbers'],
			'line_number'   => $this->options['farazsms_from_number'],
			'code'          => $code,
			'attributes'    => [],
			'number_format' => $this->numberFormat(),
		], $atts );

		$recipients = $this->normalizeRecipients( $args['recipient'] );

		if ( empty( $recipients ) )
			return new Error( 'sms_no_reciver', 'NO SMS Reciver', $args );

		if ( empty( $args['line_number'] ) )
			return new Error( 'sms_no_sender', 'NO SMS Sender', $args );

		if ( empty( $args['code'] ) )
			return new Error( 'sms_no_pattern', 'NO SMS Pattern', $args );

		$attributes = $this->normalizeAttributes( $args['attributes'], $message );
		$results    = [];

		foreach ( $recipients as $recipient ) {

			$payload = $this->patternPayload(
				$args['code'],
				$attributes,
				$recipient,
				$args['line_number'],
				$args['number_format']
			);

			$response = $this->curlExecute( $this->apiEndpoint( 'sms', 'pattern' ), $payload, 'post' );

			if ( ! $this->isResults( $response ) )
				return FALSE;

			$results[] = $response;
		}

		return 1 === count( $results ) ? $results[0] : $results;
	}

	protected function simplePayload( $text, array $recipients, $line_number, $number_format = 'english' ): array
	{
		return [
			'text'          => (string) $text,
			'recipients'    => array_values( $recipients ),
			'line_number'   => (string) $line_number,
			'number_format' => $this->sanitizeNumberFormat( $number_format ),
		];
	}

	protected function patternPayload( $code, $attributes, $recipient, $line_number, $number_format = 'english' ): array
	{
		return [
			'code'          => (string) $code,
			'attributes'    => empty( $attributes ) ? new \stdClass() : (object) $attributes,
			'recipient'     => (string) $recipient,
			'line_number'   => (string) $line_number,
			'number_format' => $this->sanitizeNumberFormat( $number_format ),
		];
	}

	protected function encodePayload( $data )
	{
		if ( is_string( $data ) )
			return $data;

		if ( function_exists( 'wp_json_encode' ) )
			return wp_json_encode( $data );

		return json_encode( $data, JSON_UNESCAPED_UNICODE );
	}

	protected function patternCode( $atts )
	{
		if ( ! is_array( $atts ) )
			return '';

		foreach ( [ 'code', 'pattern', 'pattern_code' ] as $key )
			if ( ! empty( $atts[$key] ) )
				return $atts[$key];

		return '';
	}

	protected function numberFormat()
	{
		$format = $this->options['farazsms_number_format'] ?? 'english';

		return $this->sanitizeNumberFormat( $format );
	}

	protected function sanitizeNumberFormat( $format )
	{
		return 'persian' === $format ? 'persian' : 'english';
	}

	protected function normalizeAttributes( $attributes, $message = NULL ): array
	{
		if ( is_string( $attributes ) && '' !== $attributes )
			$attributes = [ 'var1' => $attributes ];

		if ( ! is_array( $attributes ) )
			$attributes = [];

		if ( empty( $attributes ) && NULL !== $message && '' !== $message )
			$attributes = [ 'var1' => (string) $message ];

		$normalized = [];

		foreach ( $attributes as $key => $value )
			$normalized[(string) $key] = (string) $value;

		return $normalized;
	}

	protected function normalizeRecipients( $target ): array
	{
		if ( empty( $target ) && '0' !== $target && 0 !== $target )
			return [];

		if ( is_array( $target ) )
			$items = $target;
		else
			$items = preg_split( '/[\s,;]+/', (string) $target, -1, PREG_SPLIT_NO_EMPTY );

		$recipients = [];

		foreach ( $items as $item ) {

			$number = $this->normalizeRecipient( $item );

			if ( $number )
				$recipients[] = $number;
		}

		return array_values( array_unique( $recipients ) );
	}

	protected function normalizeRecipient( $number )
	{
		$number = Number::translate( trim( (string) $number ) );
		$number = preg_replace( '/[^\d+]/', '', $number );

		if ( str_starts_with( $number, '+98' ) )
			$number = '0'.substr( $number, 3 );

		else if ( str_starts_with( $number, '0098' ) )
			$number = '0'.substr( $number, 4 );

		else if ( str_starts_with( $number, '98' ) && 12 === strlen( $number ) )
			$number = '0'.substr( $number, 2 );

		else if ( str_starts_with( $number, '9' ) && 10 === strlen( $number ) )
			$number = '0'.$number;

		if ( preg_match( '/^09\d{9}$/', $number ) )
			return $number;

		return '';
	}
}
