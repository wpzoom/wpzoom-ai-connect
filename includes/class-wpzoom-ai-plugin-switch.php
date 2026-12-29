<?php
/**
 * Turning a plugin off, and on again, when the site owner allows it.
 *
 * Off until the site owner switches on "Let your AI turn plugins off" on the AI Connect screen (option
 * wpzoom_ai_connect_allow_switch). While it is on, the WPZOOM AI Connect connection has the capabilities to activate and
 * deactivate plugins only during wpzoom/switch-plugin (WPZOOM_AI_Scope). Only plugins turned off this way can be turned
 * on this way. The homepage is loaded afterwards, and a change that breaks it is taken back. Plugins that protect the
 * site or record what happens on it, plugins another active one needs, and AI Connect itself stay with the owner.
 * Nothing is deleted: a plugin that is off keeps its files and settings.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_AI_Plugin_Switch {

	/** Option the site owner uses to let the WPZOOM AI Connect connection turn plugins off. Off by default. */
	const OPTION = 'wpzoom_ai_connect_allow_switch';

	/** Plugins turned off with this ability: plugin file => epoch seconds. Only these can be turned on with it. */
	const TURNED_OFF = 'wpzoom_ai_connect_turned_off';

	const ABILITY = 'wpzoom/switch-plugin';

	/** Folders of plugins that guard the site or keep its records, paid editions (-pro, -premium) included: turning one off is for the owner, on the Plugins screen. */
	const KEPT_ON = array(
		'wpzoom-ai-connect',
		'wpzoom-ai-features',
		'goodbye-captcha',
		'wordfence',
		'wordfence-login-security',
		'better-wp-security',
		'ithemes-security',
		'solid-security',
		'all-in-one-wp-security-and-firewall',
		'sucuri-scanner',
		'ninjafirewall',
		'malcare-security',
		'wp-cerber',
		'wp-simple-firewall',
		'secupress',
		'security-ninja',
		'defender-security',
		'jetpack-protect',
		'limit-login-attempts-reloaded',
		'loginizer',
		'wps-hide-login',
		'two-factor',
		'two-factor-authentication',
		'wp-2fa',
		'miniorange-2-factor-authentication',
		'google-authenticator',
		'advanced-google-recaptcha',
		'simple-cloudflare-turnstile',
		'cleantalk-spam-protect',
		'akismet',
		'password-protected',
		'restricted-site-access',
		'wp-security-audit-log',
		'simple-history',
		'aryo-activity-log',
		'stream',
		'really-simple-ssl',
		'patchstack',
		'bulletproof-security',
		'astra-security',
		'wp-defender',
		'wps-limit-login',
		'login-lockdown',
		'wp-limit-login-attempts',
		'rename-wp-login',
		'duo-wordpress',
		'wordfence-assistant',
		'antispam-bee',
		'zero-spam',
		'wp-force-login',
		'user-activity-log',
	);

	public static function init(): void {
		add_action( 'activated_plugin', array( __CLASS__, 'forget' ) );
		add_action( 'deleted_plugin', array( __CLASS__, 'forget' ) );
	}

	/** Turned on or deleted, by anyone: if the owner turns it off later, it is not the AI's to turn on. */
	public static function forget( $file ): void {
		$list = get_option( self::TURNED_OFF, array() );
		if ( is_array( $list ) && isset( $list[ $file ] ) ) {
			unset( $list[ $file ] );
			update_option( self::TURNED_OFF, $list, false );
		}
	}

	/** Whether the connection may turn plugins off on this site. */
	public static function allowed_for_connection(): bool {
		return '1' === (string) get_option( self::OPTION, '0' );
	}

	/** What the AI should tell the user when this is switched off. */
	public static function off_message(): string {
		return sprintf(
			/* translators: %s: URL of the AI Connect settings screen */
			__( 'Turning plugins off is not allowed on this site yet. The site owner can switch on "Let your AI turn plugins off" on the AI Connect screen (%s), or deactivate the plugin on the Plugins screen.', 'wpzoom-ai-connect' ),
			admin_url( 'admin.php?page=wpzoom-ai-connect&tab=settings&wzai_ask=switch#wzai-ask-switch' ) // The admin class is not loaded on REST requests.
		);
	}

	private static function folder( string $file ): string {
		return strtolower( false === strpos( $file, '/' ) ? basename( $file, '.php' ) : dirname( $file ) );
	}

	private static function plain( $text ): string {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** Whether only the owner may turn this plugin off. */
	private static function kept_on( string $file ): bool {
		/**
		 * Filters extra plugin folders the AI may never turn off. The built-in ones cannot be taken away.
		 *
		 * @param string[] $folders Plugin folder names.
		 */
		$more = array_map( 'strtolower', array_filter( (array) apply_filters( 'wpzoom_ai_connect_plugins_kept_on', array() ), 'is_string' ) );
		$folder = self::folder( $file );
		$list   = array_merge( self::KEPT_ON, $more );
		return plugin_basename( WPZOOM_AI_CONNECT_FILE ) === $file || in_array( $folder, $list, true ) || in_array( preg_replace( '/[-_](pro|premium)$/', '', $folder ), $list, true );
	}

	/** Names of the active plugins that need this one ("Requires Plugins" in their header). */
	private static function needed_by( string $file, array $plugins ): array {
		$out = array();
		foreach ( $plugins as $other => $data ) {
			$needs = array_map( 'trim', explode( ',', strtolower( (string) ( $data['RequiresPlugins'] ?? '' ) ) ) );
			if ( $other !== $file && in_array( self::folder( $file ), $needs, true ) && is_plugin_active( $other ) ) {
				$out[] = self::plain( $data['Name'] );
			}
		}
		return $out;
	}

	/** Plugins turned off with this ability that are still installed and still off: file => epoch seconds. */
	private static function turned_off(): array {
		$plugins = get_plugins();
		$saved   = get_option( self::TURNED_OFF, array() );
		$out     = array();
		foreach ( is_array( $saved ) ? $saved : array() as $file => $at ) {
			if ( isset( $plugins[ $file ] ) && ! is_plugin_active( $file ) ) {
				$out[ $file ] = (int) $at;
			}
		}
		return $out;
	}

	private static function remember( string $file, bool $off ): void {
		$list = self::turned_off();
		unset( $list[ $file ] );
		if ( $off ) {
			$list[ $file ] = time();
		}
		update_option( self::TURNED_OFF, $list, false );
	}

	/** For wpzoom/list-updates: whether plugins may be turned off here, which only the owner may, and which are off because of this. */
	public static function overview(): array {
		$plugins = get_plugins();
		$off     = array();
		foreach ( self::turned_off() as $file => $at ) {
			$off[] = array(
				'slug' => $file,
				'name' => self::plain( $plugins[ $file ]['Name'] ),
			);
		}
		$kept = array();
		foreach ( array_keys( $plugins ) as $file ) {
			if ( is_plugin_active( $file ) && ( self::kept_on( $file ) || is_plugin_active_for_network( $file ) || self::needed_by( $file, $plugins ) ) ) {
				$kept[] = $file;
			}
		}
		return array(
			'allowed'    => self::allowed_for_connection(),
			'only_owner' => $kept,
			'turned_off' => $off,
		);
	}

	private static function fail( string $code, string $message, int $status = 409 ): WP_Error {
		return new WP_Error( 'wpzoom_switch_' . $code, $message, array( 'status' => $status ) );
	}

	/** wpzoom/switch-plugin: one installed plugin off, or on again. */
	public static function run( array $in ) {
		if ( WPZOOM_AI_Scope::is_connector_request() && ! self::allowed_for_connection() ) {
			return self::fail( 'off', self::off_message(), 403 );
		}
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return self::fail( 'forbidden', __( 'This WordPress user may not turn plugins on or off.', 'wpzoom-ai-connect' ), 403 );
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$plugins = get_plugins();
		$wanted  = trim( (string) ( $in['plugin'] ?? '' ) );
		$on      = ! empty( $in['active'] );
		$matches = array();
		foreach ( array_keys( $plugins ) as $file ) {
			if ( $file === $wanted ) {
				$matches = array( $file );
				break;
			}
			if ( self::folder( $file ) === strtolower( $wanted ) ) {
				$matches[] = $file;
			}
		}
		if ( ! $matches ) {
			/* translators: %s: the plugin asked for */
			return self::fail( 'unknown', sprintf( __( 'No installed plugin matches "%s". Use the slug from wpzoom/list-updates with include_all.', 'wpzoom-ai-connect' ), $wanted ), 400 );
		}
		if ( count( $matches ) > 1 ) {
			/* translators: 1: folder name, 2: plugin files */
			return self::fail( 'which', sprintf( __( 'More than one plugin is in the folder "%1$s". Pass the plugin file: %2$s.', 'wpzoom-ai-connect' ), $wanted, implode( ', ', $matches ) ), 400 );
		}
		$file = $matches[0];
		$name = self::plain( $plugins[ $file ]['Name'] );
		if ( is_plugin_active( $file ) === $on ) {
			return array(
				'changed' => false,
				'plugin'  => $file,
				'name'    => $name,
				'active'  => $on,
				/* translators: %s: plugin name */
				'note'    => sprintf( $on ? __( '%s is already on.', 'wpzoom-ai-connect' ) : __( '%s is already off.', 'wpzoom-ai-connect' ), $name ),
			);
		}
		$refusal = $on ? self::may_not_turn_on( $file, $name ) : self::may_not_turn_off( $file, $name, $plugins );
		if ( $refusal ) {
			return $refusal;
		}

		// Shares the updates lock: an update activates the plugin it replaced again.
		if ( ! WP_Upgrader::create_lock( WPZOOM_AI_Updates::LOCK, 10 * MINUTE_IN_SECONDS ) ) {
			return self::fail( 'busy', __( 'An install, an update or another plugin change is running on this site. Wait for it to finish, then try again, one at a time.', 'wpzoom-ai-connect' ) );
		}
		// Runs also when a plugin's own code ends the request, so the lock does not stay behind.
		register_shutdown_function( array( 'WP_Upgrader', 'release_lock' ), WPZOOM_AI_Updates::LOCK );
		ignore_user_abort( true );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- the homepage is loaded twice, which can outlast a 30-second limit.
		}
		try {
			return $on ? self::turn_on( $file, $name ) : self::turn_off( $file, $name );
		} finally {
			WP_Upgrader::release_lock( WPZOOM_AI_Updates::LOCK );
		}
	}

	private static function may_not_turn_off( string $file, string $name, array $plugins ): ?WP_Error {
		if ( self::kept_on( $file ) ) {
			/* translators: %s: plugin name */
			return self::fail( 'kept_on', sprintf( __( '%s protects the site, records what happens on it or keeps this connection working, so only the site owner can turn it off, on the Plugins screen.', 'wpzoom-ai-connect' ), $name ), 403 );
		}
		if ( is_plugin_active_for_network( $file ) ) {
			/* translators: %s: plugin name */
			return self::fail( 'network', sprintf( __( '%s is active for the whole network, so a network administrator has to turn it off.', 'wpzoom-ai-connect' ), $name ), 403 );
		}
		$needed_by = self::needed_by( $file, $plugins );
		if ( $needed_by ) {
			/* translators: 1: plugin name, 2: names of plugins */
			return self::fail( 'needed', sprintf( __( '%1$s was not turned off, because these active plugins need it: %2$s.', 'wpzoom-ai-connect' ), $name, implode( ', ', $needed_by ) ) );
		}
		return null;
	}

	private static function may_not_turn_on( string $file, string $name ): ?WP_Error {
		if ( ! isset( self::turned_off()[ $file ] ) ) {
			/* translators: %s: plugin name */
			return self::fail( 'not_ours', sprintf( __( '%s was not turned off through AI Connect, so it can\'t be turned on through it either. The site owner can activate it on the Plugins screen.', 'wpzoom-ai-connect' ), $name ), 403 );
		}
		return null;
	}

	/** Activates or deactivates, with the plugin's own hooks. Returns what went wrong, or ''. */
	private static function set( string $file, bool $on ): string {
		$problem = '';
		ob_start();
		try {
			$result = $on ? activate_plugin( $file ) : deactivate_plugins( $file );
			// "unexpected_output" only means the plugin printed something; WordPress has activated it by then.
			$problem = is_wp_error( $result ) ? self::plain( $result->get_error_message() ) : '';
		} catch ( Throwable $e ) {
			$problem = $e->getMessage();
		}
		ob_end_clean();
		if ( is_plugin_active( $file ) === $on ) {
			return '';
		}
		return $problem ? $problem : __( 'WordPress did not say why.', 'wpzoom-ai-connect' );
	}

	/** @return array|WP_Error */
	private static function turn_off( string $file, string $name ) {
		$before = WPZOOM_AI_Updates::homepage_ok();
		self::remember( $file, true ); // First: if the plugin's own code ends the request, it can still be turned on from here.
		$problem = self::set( $file, false );
		if ( '' !== $problem ) {
			self::remember( $file, false );
			/* translators: 1: plugin name, 2: error message */
			return self::fail( 'failed', sprintf( __( '%1$s could not be turned off: %2$s', 'wpzoom-ai-connect' ), $name, $problem ) );
		}
		$health = WPZOOM_AI_Updates::homepage_ok();
		// With a homepage that was broken before, turning the plugin on again would repair nothing.
		if ( 'broken' === $health['state'] && 'broken' !== $before['state'] ) {
			$problem = self::set( $file, true );
			if ( '' !== $problem ) {
				/* translators: 1: plugin name, 2: what broke, 3: error message */
				return self::fail( 'stuck', sprintf( __( 'Without %1$s the site breaks (%2$s), and it could not be turned on again: %3$s The site owner has to activate it on the Plugins screen now.', 'wpzoom-ai-connect' ), $name, $health['detail'], $problem ), 500 );
			}
			self::remember( $file, false );
			/* translators: 1: plugin name, 2: what broke */
			return self::fail( 'undone', sprintf( __( 'Without %1$s the site breaks (%2$s), so it was turned on again and the site works as before. The theme or another plugin needs it.', 'wpzoom-ai-connect' ), $name, $health['detail'] ) );
		}
		if ( 'broken' === $health['state'] ) {
			$note = __( 'It is off. The homepage showed a PHP error before and still does, so something else causes that.', 'wpzoom-ai-connect' );
		} elseif ( 'unknown' === $health['state'] ) {
			$note = __( 'It is off, but the homepage check could not run: ask the user to look at the site.', 'wpzoom-ai-connect' );
		} else {
			$note = __( 'It is off, and the homepage loads. Its files and settings are kept. What it added to pages (forms, blocks, shortcodes) no longer works, so ask the user to look at the pages that used it. It can be turned on again with active: true.', 'wpzoom-ai-connect' );
		}
		return array(
			'changed'    => true,
			'plugin'     => $file,
			'name'       => $name,
			'active'     => false,
			'site_check' => $health,
			'note'       => $note,
		);
	}

	/** @return array|WP_Error */
	private static function turn_on( string $file, string $name ) {
		$before = WPZOOM_AI_Updates::homepage_ok();
		if ( 'broken' === $before['state'] ) {
			return self::fail( 'site_broken', __( 'The homepage shows a PHP error, so nothing was turned on. Fix that first.', 'wpzoom-ai-connect' ) );
		}
		$problem = self::set( $file, true );
		if ( '' !== $problem ) {
			/* translators: 1: plugin name, 2: error message */
			return self::fail( 'failed', sprintf( __( '%1$s could not be turned on: %2$s', 'wpzoom-ai-connect' ), $name, $problem ) );
		}
		$health = WPZOOM_AI_Updates::homepage_ok();
		if ( 'broken' === $health['state'] ) {
			$problem = self::set( $file, false );
			if ( '' !== $problem ) {
				deactivate_plugins( $file, true ); // Without its own hooks, one of which stopped it.
				$problem = is_plugin_active( $file ) ? $problem : '';
			}
			if ( '' !== $problem ) {
				/* translators: 1: plugin name, 2: what broke, 3: error message */
				return self::fail( 'stuck', sprintf( __( '%1$s breaks the site (%2$s), and it could not be turned off again: %3$s The site owner has to deactivate it on the Plugins screen now.', 'wpzoom-ai-connect' ), $name, $health['detail'], $problem ), 500 );
			}
			self::remember( $file, true );
			/* translators: 1: plugin name, 2: what broke */
			return self::fail( 'undone', sprintf( __( '%1$s breaks the site (%2$s), so it was turned off again and the site works as before.', 'wpzoom-ai-connect' ), $name, $health['detail'] ) );
		}
		self::remember( $file, false );
		return array(
			'changed'    => true,
			'plugin'     => $file,
			'name'       => $name,
			'active'     => true,
			'site_check' => $health,
			'note'       => 'unknown' === $health['state']
				? __( 'It is on, but the homepage check could not run: ask the user to look at the site.', 'wpzoom-ai-connect' )
				: __( 'It is on again, and the homepage loads.', 'wpzoom-ai-connect' ),
		);
	}
}
