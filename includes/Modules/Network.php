<?php namespace geminorum\gNetwork\Modules;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork;
use geminorum\gNetwork\Core;
use geminorum\gNetwork\Logger;
use geminorum\gNetwork\Scripts;
use geminorum\gNetwork\Settings;
use geminorum\gNetwork\Utilities;
use geminorum\gNetwork\WordPress;

class Network extends gNetwork\Module
{
	protected $key = 'network';

	protected function setup_actions()
	{
		if ( ! is_network_admin() )
			return FALSE;

		$this->action( 'network_admin_menu' );
	}

	protected function setup_checks()
	{
		return is_multisite();
	}

	public function network_admin_menu()
	{
		do_action( $this->hook_base( 'setup_menu' ), 'network' );

		add_submenu_page( 'plugins.php',
			_x( 'Active Plugins', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			_x( 'Active Plugins', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			'manage_network',
			'plugins.php?plugin_status=active',
			'',
			1,
		);

		add_submenu_page( 'plugins.php',
			_x( 'Upload', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			_x( 'Upload', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			'manage_network',
			'plugin-install.php?tab=upload',
		);

		$hook = add_menu_page(
			_x( 'Network Extras', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			_x( 'Extras', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			'manage_network_options',
			$this->base,
			[ $this, 'settings_page' ],
			'dashicons-screenoptions',
			120,
		);

		$tools = add_submenu_page( 'index.php',
			_x( 'Network Tools', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			_x( 'Extras', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
			'manage_network_options',
			$this->base.'-tools',
			[ $this, 'tools_page' ],
		);

		add_action( 'load-'.$hook, [ $this, 'settings_load' ] );
		add_action( 'load-'.$tools, [ $this, 'tools_load' ] );

		foreach ( $this->get_menus() as $priority => $group )
			foreach ( $group as $sub => $args )
				add_submenu_page( $this->base,
					sprintf(
						/* translators: `%s`: menu title */
						_x( 'gNetwork Extras: %s', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
						$args['title']
					),
					$args['title'],
					$args['cap'],
					$this->base.'&sub='.$sub,
					[ $this, 'settings_page' ],
				);

		$GLOBALS['submenu'][$this->base][0] = [
			_x( 'Overview', 'Modules: Menu Name', 'gnetwork-admin' ),
			'manage_network_options',
			$this->base,
			_x( 'Network Extras', 'Modules: Network: Page Menu', 'gnetwork-admin' ),
		];
	}

	public static function menuURL( $full = TRUE, $context = 'settings', $scheme = 'admin', $network = NULL )
	{
		$multisite = is_multisite();

		if ( 'tools' == $context )
			$relative = $multisite
				? 'index.php?page='.static::BASE.'-tools'
				: 'tools.php?page='.static::BASE.'-tools';

		else
			$relative = 'admin.php?page='.static::BASE;

		return $full
			? ( $multisite
				? WordPress\URL::networkAdmin( $network, $relative, $scheme )
				: get_admin_url( NULL, $relative, $scheme ) )
			: $relative;
	}

	public static function registerMenu( $sub, $title = NULL, $callback = FALSE, $capability = NULL, $priority = 10, $icon = NULL )
	{
		if ( ! is_network_admin() )
			return;

		gNetwork()->network->menus['settings'][( (int) $priority )][$sub] = [
			'title' => $title ? $title : $sub,
			'icon'  => $icon ? Core\HTML::getDashicon( $icon ) : NULL,
			'cap'   => $capability ?? 'manage_network_options',
		];

		if ( $callback )
			add_action( static::BASE.'_network_settings', $callback );
	}

	public static function registerTool( $sub, $title = NULL, $callback = FALSE, $capability = NULL, $priority = 10, $icon = NULL )
	{
		if ( ! is_network_admin() )
			return;

		gNetwork()->network->menus['tools'][( (int) $priority )][$sub] = [
			'title' => $title ? $title : $sub,
			'icon'  => Core\HTML::getDashicon( $icon ?? 'admin-tools' ),
			'cap'   => $capability ?? 'manage_network_options',
		];

		if ( $callback )
			add_action( static::BASE.'_network_tools', $callback );
	}

	public function settings_load()
	{
		$sub = Settings::sub( 'overview' );

		if ( 'overview' !== $sub )
			$GLOBALS['submenu_file'] = $this->base.'&sub='.$sub;

		else
			Scripts::enqueueGitHubMarkdown();

		do_action( $this->hook_base( 'network_settings' ), $sub );
	}

	public function tools_load()
	{
		do_action( $this->hook_base( 'network_tools' ), Settings::sub( 'overview' ) );
	}

	public function settings_page()
	{
		$uri  = self::menuURL( FALSE );
		$sub  = Settings::sub( 'overview' );
		$subs = $this->filters( 'settings_subs', $this->get_subs() );

		Settings::wrapOpen( $sub );

		if ( $this->cucSub( $sub ) ) {

			Settings::headerTitle( NULL, 'version' );
			Core\HTML::headerNav( $uri, $sub, $subs );
			Settings::message( $this->filters( 'settings_messages', Settings::messages(), $sub ) );

			if ( 'overview' == $sub )
				$this->settings_overview( $uri );

			else if ( 'console' == $sub )
				@require_once GNETWORK_DIR.'includes/Layouts/console.'.$this->key.'.php';

			else if ( ! $this->actions( 'settings_sub_'.$sub, $uri, $sub ) )
				Settings::cheatin();

		} else {

			Settings::cheatin();
		}

		Settings::wrapClose();
	}

	public function tools_page()
	{
		$uri  = self::menuURL( FALSE, 'tools' );
		$sub  = Settings::sub( 'overview' );
		$subs = $this->filters( 'tools_subs', $this->get_subs( 'tools' ) );

		Settings::wrapOpen( $sub, 'tools' );

		if ( $this->cucSub( $sub, 'tools' ) ) {

			Settings::sideOpen( NULL, $uri, $sub, $subs, FALSE );
			Settings::message( $this->filters( 'tools_messages', Settings::messages(), $sub ) );

			if ( 'overview' == $sub )
				$this->tools_overview( $uri );

			else if ( ! $this->actions( 'tools_sub_'.$sub, $uri, $sub ) )
				Settings::cheatin();

			Settings::sideClose();

		} else {

			Settings::cheatin();
		}

		Settings::wrapClose();
	}

	protected function settings_overview( $uri )
	{
		gnetwork_update_notice();

		gnetwork_github_readme();
	}

	protected function tools_overview( $uri )
	{
		if ( class_exists( __NAMESPACE__.'\\Debug' ) ) {
			Settings::headerTitle( _x( 'System Report', 'Modules: Network', 'gnetwork-admin' ) );
			Debug::displayReport();
		}
	}

	public function setup_screen( object $screen ): void
	{
		if ( 'sites-network' == $screen->base ) {

			$this->filter( 'wpmu_blogs_columns', 1, 20 );
			$this->action( 'manage_sites_custom_column', 2 );

			$this->action( 'wpmuadminedit' );

			add_filter( 'bulk_actions-'.$screen->id, [ $this, 'bulk_actions' ] );
			add_filter( 'network_sites_updated_message_resetadminemail', [ $this, 'updated_message_resetadminemail' ] );

			if ( gNetwork()->ssl() ) {
				add_filter( 'network_sites_updated_message_enablesitessl', [ $this, 'updated_message_enable' ] );
				add_filter( 'network_sites_updated_message_disablesitessl', [ $this, 'updated_message_disable' ] );
			}
		}
	}

	public function bulk_actions( array $actions ): array
	{
		$new = [ 'resetadminemail' => _x( 'Reset Admin Email', 'Modules: Network: Bulk Action', 'gnetwork-admin' ) ];

		if ( gNetwork()->ssl() ) {
			$new['enablesitessl']  = _x( 'Enable SSL', 'Modules: Network: Bulk Action', 'gnetwork-admin' );
			$new['disablesitessl'] = _x( 'Disable SSL', 'Modules: Network: Bulk Action', 'gnetwork-admin' );
		}

		return array_merge( $actions, $new );
	}

	public function wpmuadminedit()
	{
		if ( ! empty( $_POST['action'] ) )
			$action = $_POST['action'];

		else if ( ! empty( $_POST['action2'] ) )
			$action = $_POST['action2'];

		else
			return;

		if ( ! in_array( $action, [ 'resetadminemail', 'enablesitessl', 'disablesitessl' ] ) )
			return;

		check_admin_referer( 'bulk-sites' );

		$blogs = self::req( 'allblogs', [] );

		if ( empty( $blogs ) )
			return;

		$count = 0;

		if ( 'resetadminemail' == $action ) {
			$email = get_network_option( NULL, 'admin_email' );

			foreach ( $blogs as $blog_id )
				if ( update_blog_option( $blog_id, 'admin_email', $email ) )
					$count++;

		} else if ( gNetwork()->ssl() ) {

			$switch = 'enablesitessl' == $action
				? [ 'http://', 'https://' ]
				: [ 'https://', 'http://' ];

			foreach ( $blogs as $blog_id ) {

				WordPress\SwitchSite::to( $blog_id );

				update_option( 'siteurl', str_replace( $switch[0], $switch[1], get_option( 'siteurl' ) ) );
				update_option( 'home', str_replace( $switch[0], $switch[1], get_option( 'home' ) ) );

				Logger::siteINFO( 'SSL', sprintf( 'switched to: %s', str_replace( '://', '', $switch[1] ) ) );

				$count++;

				WordPress\SwitchSite::lap();
			}

			WordPress\SwitchSite::restore();
		}

		WordPress\Redirect::doReferer( [
			'updated' => $action,
			'count'   => $count,
		] );
	}

	public function updated_message_resetadminemail( $msg )
	{
		/* translators: `%1$s`: number of sites, `%2$s`: admin email */
		$message = _x( '%1$s site(s) admin email reset to %2$s', 'Modules: Network: Message', 'gnetwork-admin' );

		$_SERVER['REQUEST_URI'] = remove_query_arg( 'count', $_SERVER['REQUEST_URI'] );

		return sprintf( $message,
			Core\Number::format( self::req( 'count', 0 ) ),
			Core\HTML::code( get_network_option( NULL, 'admin_email' ) ),
		);
	}

	public function updated_message_enable( $msg )
	{
		$_SERVER['REQUEST_URI'] = remove_query_arg( 'count', $_SERVER['REQUEST_URI'] );

		return Utilities::getCounted( self::req( 'count', 0 ),
			/* translators: `%s`: enabled sites count */
			_x( '%s site(s) SSL Enabled', 'Modules: Network: Message', 'gnetwork-admin' ),
		);
	}

	public function updated_message_disable( $msg )
	{
		$_SERVER['REQUEST_URI'] = remove_query_arg( 'count', $_SERVER['REQUEST_URI'] );

		return Utilities::getCounted( self::req( 'count', 0 ),
			/* translators: `%s`: disabled sites count */
			_x( '%s site(s) SSL Disabled', 'Modules: Network: Message', 'gnetwork-admin' ),
		);
	}

	public function wpmu_blogs_columns( array $columns ): array
	{
		$columns = Core\Arraay::insert( $columns, [
			$this->classs( 'ssl' ) => _x( 'SSL', 'Modules: Network: Column', 'gnetwork-admin' ),
		], 'blogname', 'before' );

		return array_merge( $columns, [ $this->classs( 'id' ) => _x( 'ID', 'Modules: Network: Column', 'gnetwork-admin' ) ] );
	}

	public function manage_sites_custom_column( $column_name, $blog_id )
	{
		if ( $this->classs( 'ssl' ) == $column_name ) {

			Utilities::htmlSSLfromURL( get_blog_option( $blog_id, 'siteurl' ) );

		} else if ( $this->classs( 'id' ) == $column_name ) {

			echo '<div class="'.static::BASE.'-admin-wrap-column -network -id">';
				echo Core\HTML::escape( $blog_id );
			echo '</div>';
		}
	}
}
