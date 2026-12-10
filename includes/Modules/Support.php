<?php namespace geminorum\gNetwork\Modules;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork;
use geminorum\gNetwork\Ajax;
use geminorum\gNetwork\Core;
use geminorum\gNetwork\Scripts;
use geminorum\gNetwork\Settings;
use geminorum\gNetwork\WordPress;

class Support extends gNetwork\Module
{
	protected $key     = 'support';
	protected $network = FALSE;
	protected $front   = FALSE;
	protected $ajax    = TRUE;

	public function setup_menu( ?string $context ): void
	{
		$this->register_menu( _x( 'Support', 'Modules: Menu Name', 'gnetwork-admin' ) );
	}

	protected function setup_ajax( $request )
	{
		$this->_hook_ajax();
	}

	public function default_options(): array
	{
		return [
			'provider_name'       => '',
			'provider_email'      => '',
			'subject_template'    => '',
			'message_template'    => '',
			'report_topics'       => '',
			'dashboard_widget'    => 0,
			'dashboard_accesscap' => 'edit_others_posts',
			'dashboard_intro'     => '',
		];
	}

	public function default_settings(): array
	{
		return [
			'_general' => [
				[
					'field'       => 'provider_name',
					'type'        => 'text',
					'title'       => _x( 'Provider Name', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'description' => _x( 'Will be used as support provider name. Leave empty to use the brand name.', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'placeholder' => gNetwork()->brand( 'name' ),
				],
				[
					'field'       => 'provider_email',
					'type'        => 'email',
					'title'       => _x( 'Provider Email', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'description' => _x( 'Will be used as support provider email. Leave empty to use the brand email.', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'placeholder' => gNetwork()->brand( 'email' ),
				],
				[
					'field'       => 'subject_template',
					'type'        => 'text',
					'title'       => _x( 'Subject Template', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'description' => _x( 'Customize the subject of the report.', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'placeholder' => $this->default_subject_template(),
					'field_class' => 'large-text',
				],
				[
					'field'       => 'message_template',
					'type'        => 'textarea-quicktags-tokens',
					'title'       => _x( 'Message Template', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'description' => _x( 'Customize the content of the report.', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'placeholder' => $this->default_message_template(),
					'field_class' => [ 'large-text', 'textarea-autosize' ],
					'values'      => [ 'subject', 'content', 'topic', 'site', 'domain', 'url', 'display_name', 'email', 'useragent' ],
				],
				[
					'field'       => 'report_topics',
					'type'        => 'textarea',
					'title'       => _x( 'Report Topics', 'Modules: Support: Settings', 'gnetwork-admin' ),
					'description' => _x( 'Line-seperated list of topics of the report.', 'Modules: Support: Settings', 'gnetwork-admin' ),
				],
			],
			'_dashboard' => [
				'dashboard_widget',
				'dashboard_accesscap' => 'edit_others_posts',
				'dashboard_intro',
			],
		];
	}

	public function setup_dashboard()
	{
		if ( $this->add_dashboard_widget( 'report', _x( 'Technical Support', 'Modules: Support: Widget Title', 'gnetwork-admin' ), 'info' ) )
			Scripts::enqueueScript( 'admin.support.report' );
	}

	protected function get_widget_report_info()
	{
		$html = sprintf(
			/* translators: `%s`: support provider name */
			_x( 'Please use this form to report encountered bugs, issues and other support requests directly to %s.', 'Modules: Support', 'gnetwork-admin' ),
			$this->get_option_fallback( 'provider_name', gNetwork()->brand( 'name' ) ),
		);

		$html.= ' '._x( 'Note that a response e-mail will be sent to the address associated with your profile.', 'Modules: Support', 'gnetwork-admin' );
		$html.= ' '._x( 'In order to change that please visit your profile page.', 'Modules: Support', 'gnetwork-admin' );

		return $html;
	}

	public function render_widget_report()
	{
		if ( $this->check_hidden_metabox( 'report' ) )
			return;

		Core\HTML::desc( $this->options['dashboard_intro'], TRUE, '-intro' );

		echo $this->wrap_open( '-widget-form' );
		$this->render_form_start( NULL, 'report', 'ajax', 'widget', FALSE );

		echo Core\HTML::wrap( ' ', '-message' );

		$this->do_settings_field( [
			'type'        => 'text',
			'name_attr'   => 'report_subject',
			'field'       => 'subject',
			'field_class' => 'large-text',
			'placeholder' => _x( 'Subject', 'Modules: Support', 'gnetwork-admin' ),
			'description' => _x( 'Give your issue a short subject.', 'Modules: Support', 'gnetwork-admin' ),
			'cap'         => TRUE,
			'wrap'        => TRUE,
		] );

		if ( ! empty( $this->options['report_topics'] ) )
			$this->do_settings_field( [
				'type'        => 'select',
				'name_attr'   => 'report_topic',
				'field'       => 'topic',
				'values'      => Core\Arraay::sameKey( Core\Text::splitLines( $this->options['report_topics'] ) ),
				'description' => _x( 'Pick one that suits your issue.', 'Modules: Support', 'gnetwork-admin' ),
				'cap'         => TRUE,
				'wrap'        => TRUE,
			] );

		$this->do_settings_field( [
			'type'        => 'textarea',
			'name_attr'   => 'report_content',
			'rows_attr'   => '3',
			'field'       => 'content',
			'field_class' => [ 'large-text', 'textarea-autosize' ],
			'placeholder' => _x( 'Description', 'Modules: Support', 'gnetwork-admin' ),
			'description' => _x( 'Please describe your issue as detailed as possible.', 'Modules: Support', 'gnetwork-admin' ),
			'cap'         => TRUE,
			'wrap'        => TRUE,
		] );

		echo $this->wrap_open_buttons();

			Settings::submitButton( 'support_send_report', _x( 'Send Report', 'Modules: Support', 'gnetwork-admin' ), TRUE );
			echo Ajax::spinner();

		echo '</p>';

		$this->render_form_end( NULL, 'report', 'ajax', 'widget', FALSE );
		echo '</div>';
	}

	public function do_ajax(): void
	{
		$post = self::unslash( $_REQUEST );
		$what = empty( $post['what'] ) ? 'nothing': trim( $post['what'] );

		switch ( $what ) {
			case 'submit_report':

				$this->check_referer_ajax( 'report', 'widget' );

				$done = $this->do_submit_report( Core\Arraay::parseSerialized( $post['form'] ) );

				if ( TRUE === $done )
					Ajax::successMessage( _x( 'Your report has been sent.', 'Modules: Support: Ajax', 'gnetwork-admin' ) );

				Ajax::errorMessage( $done );

			break;
		}

		Ajax::errorWhat();
	}

	private function default_subject_template()
	{
		return sprintf(
			/* translators: `%1$s`: site placeholder, `%2$s`: subject placeholder */
			_x( '[%1$s] Support Ticket: %2$s', 'Modules: Support: Template', 'gnetwork' ),
			'{{site}}',
			'{{subject}}',
		);
	}

	private function default_message_template()
	{
		$template = sprintf(
			/* translators: `%s`: domain placeholder */
			_x( 'A new support ticket has been submitted at %s. Details follow:', 'Modules: Support: Template', 'gnetwork' ),
			'{{domain}}',
		);

		$template.= "\n\n";
		$template.= sprintf(
			/* translators: `%1$s`: display name placeholder, `%2$s`: email placeholder */
			_x( 'From: %1$s (%2$s)', 'Modules: Support: Template', 'gnetwork' ),
			'{{display_name}}',
			'{{email}}',
		);

		$template.= "\n";
		$template.= sprintf(
			/* translators: `%s`: topic placeholder */
			_x( 'Related to: %s', 'Modules: Support: Template', 'gnetwork' ),
			'{{topic}}',
		);

		$template.= "\n\n";
		$template.= '<h3>{{subject}}</h3>';
		$template.= '{{content}}';
		$template.= "\n\n";
		$template.= '<hr />';

		$template.= sprintf(
			/* translators: `%s`: domain placeholder */
			_x( '%s &mdash; Technical Support', 'Modules: Support: Template', 'gnetwork' ),
			'{{domain}}',
		);

		return $template;
	}

	private function do_submit_report( array $data )
	{
		$parsed = self::parsed( [
			'report_subject' => _x( '[UNTITLED]', 'Modules: Support: Defaults', 'gnetwork' ),
			'report_content' => _x( '[EMPTY]', 'Modules: Support: Defaults', 'gnetwork' ),
			'report_topic'   => _x( '[UKNOWN]', 'Modules: Support: Defaults', 'gnetwork' ),
		], $data );

		if ( strlen( $parsed['report_subject'] ) < 1 && strlen( $parsed['report_content'] ) < 1 )
			return _x( 'Please don\'t submit empty reports!', 'Modules: Support: Ajax', 'gnetwork' );

		$email = $this->get_option_fallback( 'provider_email', gNetwork()->brand( 'email' ) );
		$user  = wp_get_current_user();

		$headers = [
			'Content-Type: text/html; charset=UTF-8',
			'Reply-To: '.$user->display_name.' <'.$user->user_email.'>',
		];

		$tokens = [
			'subject'      => $parsed['report_subject'],
			'content'      => $parsed['report_content'],
			'topic'        => $parsed['report_topic'],
			'site'         => WordPress\Site::nameforEmail(),
			'domain'       => WordPress\Site::name(),
			'url'          => get_option( 'home' ),
			'display_name' => $user->display_name,
			'email'        => $user->user_email,
			'useragent'    => $_SERVER['HTTP_USER_AGENT'] ?? '[UNDEFINED]',
		];

		$subject = Core\Text::replaceTokens( $this->get_option_fallback( 'subject_template', $this->default_subject_template() ), $tokens );
		$message = Core\Text::replaceTokens( $this->get_option_fallback( 'message_template', $this->default_message_template() ), $tokens );
		$message = Core\Text::autoP( $message );

		if ( Core\L10n::rtl() )
			$message = '<div dir="rtl">'.$message.'</div>';

		if ( wp_mail( $email, $subject, $message, $headers ) )
			return TRUE;

		return sprintf(
			/* translators: `%s`: email address */
			_x( 'E-mail could not be sent, please contact support directly: %s', 'Modules: Support: Ajax', 'gnetwork' ),
			Settings::fieldAfterEmail( $email ),
		);
	}
}
