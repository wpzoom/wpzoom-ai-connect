<?php
/**
 * AI Connect → the welcome screen: pick your AI, connect this site in one click, learn what to say.
 * The plugin has no settings of its own; this page is onboarding plus status, written for site owners,
 * in tabs: Get started, What it can do, Site checkup, Settings and Developers.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_AI_Admin {

	const CONNECTOR_ORIGIN = 'https://mcp.wpzoom.com';
	const CONNECTOR_URL    = 'https://mcp.wpzoom.com/mcp';
	const ROADMAP_URL      = 'https://www.wpzoom.com/roadmap/?product=wpzoom-ai-connect';
	/** WPZOOM in Claude's connector directory and in ChatGPT's plugin directory: the way to add it, with no address to paste. */
	const CLAUDE_DIRECTORY_URL = 'https://claude.ai/directory/wpzoom';
	const CHATGPT_PLUGIN_URL = 'https://chatgpt.com/plugins/plugin_asdk_app_6aedb19b4eb081919d3c14e622ad8e01';
	/** The setup tutorial (also in the readme, under "Connect your AI"); change the length with it. */
	const VIDEO_URL    = 'https://www.youtube.com/watch?v=xpPeVSwM1Rc';
	const VIDEO_LENGTH = '3:50';
	/** The application-password name the connector creates; how we recognise a connection. */
	const APP_NAME = 'WPZOOM AI Connect';
	const PAGE     = 'wpzoom-ai-connect';
	const TRANSIENT_ACTIVATED = 'wpzoom_ai_connect_activated';

	/** WPZOOM AI mark, box-free, one fill: WordPress recolours it for the admin menu. */
	const MENU_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024"><path fill="black" d="M53.8 590.8 L192 1024 L240.4 1024 L376.3 713 L511.5 1024 L559.9 1024 L695.8 590.8 L749.6 590.8 L749.6 513.3 L534.5 513.3 L534.5 590.8 L603.6 590.8 L526.8 856.6 L401.7 562.4 L355.6 562.4 L230.4 856.6 L148.2 590.8 L215 590.8 L215 513.3 L0 513.3 L0 590.8 Z M830 0 Q860.4 159.6 1020 190 Q860.4 220.4 830 380 Q799.6 220.4 640 190 Q799.6 159.6 830 0 Z M560 10 Q575.2 89.8 655 105 Q575.2 120.2 560 200 Q544.8 120.2 465 105 Q544.8 89.8 560 10 Z"/></svg>';
	/** WPZOOM AI Connect icon: white tile with a grey border, the WPZOOM W in blue, one sparkle. Same file as assets/admin/wpzoom-ai-icon.svg (and the wordpress.org icon). */
	const MARK = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" role="img" aria-label="WPZOOM AI Connect"><rect x="12" y="12" width="1000" height="1000" rx="212" fill="#ffffff" stroke="#d9dce0" stroke-width="24"/><path transform="translate(212.4 330.5) scale(8.3)" fill="#2858d1" d="M5.1 8.3H0V0.8H20.7V8.3H14.3L22.2 33.9L34.3 5.6H38.7L50.8 33.9L58.2 8.3H51.5V0.8H72.2V8.3H67L53.9 50H49.2L36.2 20L23.1 50H18.4L5.1 8.3Z"/><path transform="translate(800 228) scale(7.763) translate(-69.85 -39.5)" fill="#3496ff" stroke="#ffffff" stroke-width="3.34" stroke-linejoin="round" paint-order="stroke" d="M67.8041 54.0231C68.3961 54.4432 69.1045 54.6682 69.8304 54.6666C70.5583 54.67 71.2694 54.4425 71.8625 54.0212C72.4577 53.583 72.9084 52.9768 73.1566 52.2805L74.4709 48.2328C74.7893 47.279 75.3268 46.4111 76.0362 45.6983C76.743 44.9887 77.6064 44.4548 78.5569 44.1396L82.6733 42.8016C83.3541 42.5589 83.9421 42.1123 84.3583 41.5225C84.7758 40.9331 85 40.2286 85 39.5063C85 38.7839 84.7758 38.0794 84.3583 37.49C83.9084 36.8631 83.2698 36.398 82.5352 36.1638L78.4828 34.8494C77.5293 34.5336 76.6626 33.9996 75.9518 33.2899C75.241 32.5802 74.7056 31.7143 74.3883 30.7612L73.0487 26.6495C72.8095 25.9687 72.3646 25.3806 71.7749 24.9644C71.1807 24.5534 70.4754 24.3333 69.7529 24.3333C69.0305 24.3333 68.3252 24.5534 67.7309 24.9644C67.1244 25.3907 66.6694 25.999 66.4335 26.7017L65.0889 30.8371C64.7714 31.7624 64.2489 32.604 63.5602 33.2988C62.8716 33.9936 62.0348 34.5237 61.1123 34.8494L57.0027 36.1806C56.3152 36.4233 55.7221 36.8749 55.3042 37.4715C54.9907 37.9169 54.7855 38.4295 54.705 38.9683C54.6246 39.5071 54.6711 40.0573 54.8408 40.5749C55.0105 41.0926 55.2987 41.5635 55.6825 41.95C56.0663 42.3366 56.5351 42.6282 57.0515 42.8016L61.0972 44.1177C62.0533 44.4381 62.9216 44.977 63.6331 45.6916C64.3456 46.4019 64.8807 47.2702 65.195 48.226L66.5279 52.3226C66.766 53.0084 67.2122 53.6029 67.8041 54.0231Z"/></svg>';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect' ) );
		add_action( 'admin_post_wpzoom_ai_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_post_wpzoom_ai_css_setting', array( __CLASS__, 'handle_css_setting' ) );
		add_action( 'admin_post_wpzoom_ai_updates_setting', array( __CLASS__, 'handle_updates_setting' ) );
		add_action( 'admin_post_wpzoom_ai_installs_setting', array( __CLASS__, 'handle_installs_setting' ) );
		add_action( 'admin_post_wpzoom_ai_switch_setting', array( __CLASS__, 'handle_switch_setting' ) );
		add_action( 'admin_post_wpzoom_ai_post_types', array( __CLASS__, 'handle_post_types' ) );
		add_action( 'admin_post_wpzoom_ai_limits', array( __CLASS__, 'handle_limits' ) );
		add_action( 'admin_post_wpzoom_ai_protected', array( __CLASS__, 'handle_protected' ) );
		add_action( 'wp_ajax_wpzoom_ai_find_posts', array( __CLASS__, 'handle_find_posts' ) );
		add_action( 'admin_post_wpzoom_ai_access', array( __CLASS__, 'handle_access' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'quiet_notices' ), PHP_INT_MAX );
		add_filter( 'plugin_action_links_' . plugin_basename( WPZOOM_AI_CONNECT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	/** The screen's tabs, in order: id => label. */
	public static function tabs(): array {
		return array(
			'start'      => __( 'Get started', 'wpzoom-ai-connect' ),
			'can'        => __( 'What it can do', 'wpzoom-ai-connect' ),
			'checkup'    => __( 'Site checkup', 'wpzoom-ai-connect' ),
			'settings'   => __( 'Settings', 'wpzoom-ai-connect' ),
			'developers' => __( 'Developers', 'wpzoom-ai-connect' ),
		);
	}

	/** A tab's address, with an optional #anchor inside it. */
	public static function tab_url( string $tab, string $anchor = '', array $args = array() ): string {
		return self::url( array_merge( array( 'tab' => $tab ), $args ) ) . ( '' !== $anchor ? '#' . $anchor : '' );
	}

	public static function add_page(): void {
		if ( ! WPZOOM_AI_Access::can_see() ) {
			return; // another administrator chose to keep AI Connect to themselves (For developers)
		}
		add_menu_page(
			__( 'AI Connect', 'wpzoom-ai-connect' ),
			__( 'AI Connect', 'wpzoom-ai-connect' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' ),
			'data:image/svg+xml;base64,' . base64_encode( self::MENU_ICON ),
			59
		);
		add_submenu_page( self::PAGE, __( 'AI Connect', 'wpzoom-ai-connect' ), __( 'AI Connect', 'wpzoom-ai-connect' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
		WPZOOM_AI_SEO_Page::add_page();
		WPZOOM_AI_Vibe_Code::add_page();
	}

	/**
	 * A page of the WPZOOM account (seo, features, report, activity or sites), opened on this site: the connector finds
	 * the site by its address, because it doesn't share its id with the site.
	 */
	public static function account_url( string $page ): string {
		return self::CONNECTOR_ORIGIN . '/open/' . $page . '?host=' . rawurlencode( preg_replace( '#^https?://#', '', untrailingslashit( home_url() ) ) );
	}

	/**
	 * On this screen, SEO and Vibe-code only, other plugins' and themes' admin notices are left out ("required plugins are inactive" and the
	 * like): the setup steps are the page. This plugin's own notices stay. in_admin_header runs just before the notice hooks.
	 */
	public static function quiet_notices(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( 'toplevel_page_' . self::PAGE !== $screen->id && ! WPZOOM_AI_Vibe_Code::is_intro_page() ) ) {
			return;
		}
		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			remove_all_actions( $hook );
		}
		if ( class_exists( 'WPZOOM_AI_Notices' ) ) {
			add_action( 'admin_notices', array( 'WPZOOM_AI_Notices', 'render' ) );
		}
	}

	/** Old Settings-menu links and the post-activation redirect both land on the welcome screen. */
	public static function maybe_redirect(): void {
		global $pagenow;
		if ( wp_doing_ajax() ) {
			return;
		}
		self::remember_source();
		if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url() );
			exit;
		}
		if ( get_transient( self::TRANSIENT_ACTIVATED ) ) {
			delete_transient( self::TRANSIENT_ACTIVATED );
			if ( ! isset( $_GET['activate-multi'] ) && ! is_network_admin() && WPZOOM_AI_Access::can_see() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_safe_redirect( self::url( array( 'welcome' => 1 ) ) );
				exit;
			}
		}
	}

	/**
	 * A link to this screen from Inspiro Starter Sites or the theme says where the user came from (?ref=…). That
	 * last touch replaces the install source, and goes along with "Connect this site".
	 */
	private static function remember_source(): void {
		if ( ! isset( $_GET['page'], $_GET['ref'] ) || self::PAGE !== $_GET['page'] || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$ref = wpzoom_ai_connect_clean_source( sanitize_key( wp_unslash( $_GET['ref'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $ref && get_option( WPZOOM_AI_CONNECT_SOURCE_OPTION ) !== $ref ) {
			update_option( WPZOOM_AI_CONNECT_SOURCE_OPTION, $ref, false );
		}
	}

	public static function action_links( array $links ): array {
		if ( ! WPZOOM_AI_Access::can_see() ) {
			return $links;
		}
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Get started', 'wpzoom-ai-connect' ) . '</a>' );
		return $links;
	}

	public static function enqueue( string $hook ): void {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		WPZOOM_AI_Reach::enqueue();
		wp_enqueue_style( 'wpzoom-ai-admin', plugins_url( 'assets/admin/wpzoom-ai.css', WPZOOM_AI_CONNECT_FILE ), array(), WPZOOM_AI_CONNECT_VERSION );
		wp_enqueue_script( 'wpzoom-ai-admin', plugins_url( 'assets/admin/wpzoom-ai.js', WPZOOM_AI_CONNECT_FILE ), array(), WPZOOM_AI_CONNECT_VERSION, true );
		wp_localize_script( 'wpzoom-ai-admin', 'wzaiL10n', array(
			'copied' => __( 'Copied', 'wpzoom-ai-connect' ),
			'copy'   => __( 'Copy', 'wpzoom-ai-connect' ),
			'open_claude'  => __( 'Open Claude', 'wpzoom-ai-connect' ),
			'open_chatgpt' => __( 'Open ChatGPT', 'wpzoom-ai-connect' ),
			'open_other'   => __( 'Open your AI app', 'wpzoom-ai-connect' ),
			'guide_url'    => self::tab_url( 'start', 'wzai-guide' ),
			'close'        => __( 'Close', 'wpzoom-ai-connect' ),
			'protect'      => array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wpzoom_ai_find_posts' ),
				'none'    => __( 'Nothing found', 'wpzoom-ai-connect' ),
				'remove'  => __( 'Remove', 'wpzoom-ai-connect' ),
			),
			'feedback'     => array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( WPZOOM_AI_Deactivation::FEEDBACK_ACTION ),
				'sending' => __( 'Sending…', 'wpzoom-ai-connect' ),
				'send'    => __( 'Send feedback', 'wpzoom-ai-connect' ),
				'soon'    => __( 'You just sent one. Please wait a minute before sending another.', 'wpzoom-ai-connect' ),
				'failed'  => __( 'It could not be sent. Please try again in a minute, or write to us on the support forum.', 'wpzoom-ai-connect' ),
			),
			'tabs'         => array(
				'wzai-start'      => self::tab_url( 'start' ),
				'wzai-guide'      => self::tab_url( 'start', 'wzai-guide' ),
				'wzai-can'        => self::tab_url( 'can' ),
				'wzai-checkups'   => self::tab_url( 'checkup' ),
				'wzai-limits'     => self::tab_url( 'settings', 'wzai-limits' ),
				'wzai-post-types' => self::tab_url( 'settings', 'wzai-post-types' ),
				'wzai-access'     => self::tab_url( 'settings', 'wzai-access' ),
				'wzai-dev'        => self::tab_url( 'developers' ),
			),
		) );
	}

	/* ---------- connections (application passwords named after the plugin) ---------- */

	/**
	 * Every "WPZOOM AI Connect" application password on the site, with its user.
	 *
	 * @return array<int, array{user_id:int, user:string, uuid:string, created:int, last_used:int, account:string}>
	 */
	public static function connections(): array {
		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return array();
		}
		$out   = array();
		$users = get_users( array(
			'meta_key' => WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'fields'   => array( 'ID', 'display_name' ),
			'number'   => 200,
		) );
		foreach ( $users as $user ) {
			foreach ( WP_Application_Passwords::get_user_application_passwords( (int) $user->ID ) as $password ) {
				if ( 0 !== strcasecmp( (string) ( $password['name'] ?? '' ), self::APP_NAME ) ) {
					continue;
				}
				$out[] = array(
					'user_id'   => (int) $user->ID,
					'user'      => $user->display_name,
					'uuid'      => (string) $password['uuid'],
					'created'   => (int) ( $password['created'] ?? 0 ),
					'last_used' => (int) ( $password['last_used'] ?? 0 ),
					'account'   => wpzoom_ai_connect_account_of( (int) $user->ID, (string) $password['uuid'] ),
				);
			}
		}
		usort( $out, static function ( $a, $b ) { return $b['last_used'] <=> $a['last_used'] ?: $b['created'] <=> $a['created']; } );
		return $out;
	}

	public static function handle_disconnect(): void {
		check_admin_referer( 'wpzoom_ai_disconnect' );
		$user_id = isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;
		$uuid    = isset( $_POST['uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['uuid'] ) ) : '';
		if ( ! $user_id || ! $uuid || ! WPZOOM_AI_Access::can_see() || ( get_current_user_id() !== $user_id && ! current_user_can( 'edit_user', $user_id ) ) ) {
			wp_die( esc_html__( 'You are not allowed to remove this connection.', 'wpzoom-ai-connect' ) );
		}
		$password = WP_Application_Passwords::get_user_application_password( $user_id, $uuid );
		if ( $password && 0 === strcasecmp( (string) $password['name'], self::APP_NAME ) ) {
			WP_Application_Passwords::delete_application_password( $user_id, $uuid );
		}
		wp_safe_redirect( self::url( array( 'wzai_disconnected' => 1 ) ) );
		exit;
	}

	/** Lets the site owner allow or stop the connection editing Additional CSS. */
	public static function handle_css_setting(): void {
		check_admin_referer( 'wpzoom_ai_css_setting' );
		if ( ! WPZOOM_AI_Access::can_see() ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
		update_option( WPZOOM_AI_CSS::OPTION, empty( $_POST['allow_css'] ) ? '0' : '1', false );
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-css', array( 'wzai_css_saved' => 1 ) ) );
		exit;
	}

	/** Lets the site owner allow or stop the connection installing theme and plugin updates (off by default). */
	public static function handle_updates_setting(): void {
		check_admin_referer( 'wpzoom_ai_updates_setting' );
		if ( ! WPZOOM_AI_Access::can_see() || ! ( current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
		update_option( WPZOOM_AI_Updates::OPTION, empty( $_POST['allow_updates'] ) ? '0' : '1', false );
		if ( ! empty( $_POST['allow_updates'] ) && ! empty( $_POST['back_to_sites'] ) ) {
			// Turned on from the Sites page on mcp.wpzoom.com: back there, where Update safely is now offered.
			add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_connector_host' ) );
			wp_safe_redirect( self::CONNECTOR_ORIGIN . '/sites/updates-on?host=' . rawurlencode( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
			exit;
		}
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-updates', array( 'wzai_updates_saved' => 1 ) ) );
		exit;
	}

	/** Lets the site owner allow or stop the connection installing plugins from WordPress.org (off by default). */
	public static function handle_installs_setting(): void {
		check_admin_referer( 'wpzoom_ai_installs_setting' );
		if ( ! WPZOOM_AI_Access::can_see() || ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
		update_option( WPZOOM_AI_Installs::OPTION, empty( $_POST['allow_installs'] ) ? '0' : '1', false );
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-installs', array( 'wzai_installs_saved' => 1 ) ) );
		exit;
	}

	/** Lets the site owner allow or stop the connection turning plugins off (off by default). */
	public static function handle_switch_setting(): void {
		check_admin_referer( 'wpzoom_ai_switch_setting' );
		if ( ! WPZOOM_AI_Access::can_see() || ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
		update_option( WPZOOM_AI_Plugin_Switch::OPTION, empty( $_POST['allow_switch'] ) ? '0' : '1', false );
		if ( ! empty( $_POST['allow_switch'] ) && ! empty( $_POST['back_to_sites'] ) ) {
			// Turned on from the site's page on mcp.wpzoom.com: back there.
			add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_connector_host' ) );
			wp_safe_redirect( self::CONNECTOR_ORIGIN . '/sites/updates-on?what=switch&host=' . rawurlencode( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
			exit;
		}
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-switch', array( 'wzai_switch_saved' => 1 ) ) );
		exit;
	}

	/** The connector's host, for wp_safe_redirect back to its Sites page. */
	public static function allow_connector_host( array $hosts ): array {
		$hosts[] = (string) wp_parse_url( self::CONNECTOR_ORIGIN, PHP_URL_HOST );
		return $hosts;
	}

	/** Saves which areas the connection may change. */
	public static function handle_limits(): void {
		check_admin_referer( 'wpzoom_ai_limits' );
		self::owner_only();
		WPZOOM_AI_Limits::save_areas( isset( $_POST['areas'] ) && is_array( $_POST['areas'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['areas'] ) ) : array() );
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-limits', array( 'wzai_limits_saved' => 1 ) ) );
		exit;
	}

	/** Saves the pages and posts the connection may read but not change. */
	public static function handle_protected(): void {
		check_admin_referer( 'wpzoom_ai_protected' );
		self::owner_only();
		WPZOOM_AI_Limits::save_protected( isset( $_POST['protected'] ) && is_array( $_POST['protected'] ) ? array_map( 'absint', wp_unslash( $_POST['protected'] ) ) : array() );
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-protected', array( 'wzai_protected_saved' => 1 ) ) );
		exit;
	}

	/** Pages and posts for the "Protected pages" picker. */
	public static function handle_find_posts(): void {
		check_ajax_referer( 'wpzoom_ai_find_posts', 'nonce' );
		if ( ! WPZOOM_AI_Access::can_see() || ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$words = isset( $_POST['words'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['words'] ) ) ) : '';
		wp_send_json_success( '' === $words ? array() : WPZOOM_AI_Limits::find( $words ) );
	}

	private static function owner_only(): void {
		if ( ! WPZOOM_AI_Access::can_see() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
	}

	/** Saves which content types the connection may read or change. */
	public static function handle_post_types(): void {
		check_admin_referer( 'wpzoom_ai_post_types' );
		if ( ! WPZOOM_AI_Access::can_see() ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
		$posted = isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ? map_deep( wp_unslash( $_POST['post_types'] ), 'sanitize_key' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by map_deep; save() also checks every type and value against its own lists.
		WPZOOM_AI_Post_Types::save( $posted );
		// From the question the AI linked to: the owner goes back to the chat, so the notice says that.
		wp_safe_redirect( self::tab_url( 'settings', empty( $_POST['asked'] ) ? ( empty( $_POST['shop'] ) ? 'wzai-post-types' : 'wzai-woocommerce' ) : '', array( 'wzai_types_saved' => empty( $_POST['asked'] ) ? 1 : 'asked' ) ) );
		exit;
	}

	/** The content type the link asks about, or ''. */
	private static function asked_type(): string {
		return isset( $_GET['wzai_ask'] ) ? sanitize_key( wp_unslash( $_GET['wzai_ask'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/** Whether WooCommerce runs here, so its section shows. */
	private static function has_shop(): bool {
		return class_exists( 'WooCommerce' ) && post_type_exists( 'product' );
	}

	/** Whether this WooCommerce version has the tools AI apps use for products and orders. */
	private static function shop_has_tools(): bool {
		return function_exists( 'wp_has_ability' ) && wp_has_ability( 'woocommerce/products-query' );
	}

	/** The access select of one content type. */
	private static function type_select( array $choice, string $field ): void {
		?>
		<select id="<?php echo esc_attr( $field ); ?>" name="post_types[<?php echo esc_attr( $choice['type'] ); ?>]">
			<?php if ( empty( $choice['built_in'] ) ) : ?>
			<option value="none" <?php selected( $choice['mode'], WPZOOM_AI_Post_Types::NONE ); ?>><?php esc_html_e( 'No access', 'wpzoom-ai-connect' ); ?></option>
			<?php endif; ?>
			<option value="read" <?php selected( $choice['mode'], WPZOOM_AI_Post_Types::READ ); ?>><?php esc_html_e( 'Can read', 'wpzoom-ai-connect' ); ?></option>
			<option value="edit" <?php selected( $choice['mode'], WPZOOM_AI_Post_Types::EDIT ); ?>><?php esc_html_e( 'Can read and edit', 'wpzoom-ai-connect' ); ?></option>
		</select>
		<?php
	}

	private static function shop_logo(): string {
		return '<img class="wzai-shop__logo" src="' . esc_url( plugins_url( 'assets/admin/woo-logo.svg', WPZOOM_AI_CONNECT_FILE ) ) . '" alt="WooCommerce" width="88" height="24">';
	}

	/**
	 * Settings: what the AI may do with the shop. The AI's link lands on #wzai-post-types, so this section carries
	 * that id when the link asks about a shop type.
	 */
	private static function render_shop_settings( array $choices, bool $first ): void {
		$asked = in_array( self::asked_type(), WPZOOM_AI_Post_Types::SHOP_TYPES, true );
		$about = array(
			'product'    => __( 'Names, descriptions, prices and stock. Reading is on from the start, because your catalog is public.', 'wpzoom-ai-connect' ),
			'shop_order' => __( 'Orders hold your customers\' personal details, such as their email. What your AI reads is sent to the AI app you connected.', 'wpzoom-ai-connect' ),
		);
		?>
		<section class="wzai-section wzai-shop<?php echo $first ? ' wzai-section--first' : ''; ?>" id="<?php echo $asked ? 'wzai-post-types' : 'wzai-woocommerce'; ?>">
			<?php self::render_ask_type( $choices ); ?>
			<?php echo self::shop_logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shop_logo(). ?>
			<div class="wzai-section__head">
				<h2><?php esc_html_e( 'What your AI may do in your shop', 'wpzoom-ai-connect' ); ?></h2>
				<?php if ( ! self::shop_has_tools() ) : ?>
					<p><?php esc_html_e( 'Update WooCommerce and WordPress to let your AI work with orders, prices and stock. This WooCommerce version has no tools for AI apps yet.', 'wpzoom-ai-connect' ); ?></p>
				<?php endif; ?>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'wpzoom_ai_post_types' ); ?>
				<input type="hidden" name="action" value="wpzoom_ai_post_types">
				<input type="hidden" name="shop" value="1">
				<div class="wzai-types">
					<?php foreach ( array( 'product', 'shop_order' ) as $type ) : ?>
						<?php $choice = current( wp_list_filter( $choices, array( 'type' => $type ) ) ); ?>
						<?php if ( $choice ) : ?>
							<div class="wzai-types__row wzai-types__row--about">
								<label for="wzai-type-<?php echo esc_attr( $type ); ?>"><strong><?php echo esc_html( $choice['label'] ); ?></strong><span class="wzai-muted"><?php echo esc_html( $about[ $type ] ); ?></span></label>
								<?php self::type_select( $choice, 'wzai-type-' . $type ); ?>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<div class="wzai-card__actions wzai-mt-16"><button type="submit" class="wzai-btn wzai-btn--primary"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button></div>
			</form>
		</section>
		<?php
	}

	/** What it can do: the shop, with things to ask. Only with WooCommerce's own AI tools. */
	private static function render_shop_card(): void {
		$orders  = WPZOOM_AI_Post_Types::mode( 'shop_order' );
		$edit    = WPZOOM_AI_Post_Types::EDIT === WPZOOM_AI_Post_Types::mode( 'product' );
		$about   = WPZOOM_AI_Post_Types::NONE !== $orders && $edit
			? __( 'It can find orders and products, change prices and stock, and add products.', 'wpzoom-ai-connect' )
			: __( 'It can find orders and products, change prices and stock, and add products. Orders and editing stay off until you allow them.', 'wpzoom-ai-connect' );
		$prompts = array(
			__( 'Which products are out of stock?', 'wpzoom-ai-connect' ),
			__( 'Which orders are waiting to ship? Oldest first', 'wpzoom-ai-connect' ),
			__( 'Put the blue mug on sale for 19.99', 'wpzoom-ai-connect' ),
		);
		?>
		<div class="wzai-card wzai-shop wzai-shop--card">
			<?php echo self::shop_logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shop_logo(). ?>
			<h3 class="wzai-card__title"><?php esc_html_e( 'Your shop', 'wpzoom-ai-connect' ); ?></h3>
			<p class="wzai-card__about"><?php echo esc_html( $about ); ?></p>
			<div class="wzai-shop__prompts">
				<?php foreach ( $prompts as $prompt ) : ?>
					<?php echo wp_kses( self::prompt_row( $prompt ), self::allowed_html() ); ?>
				<?php endforeach; ?>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<div class="wzai-card__actions"><a class="wzai-btn wzai-btn--primary" href="<?php echo esc_url( self::tab_url( 'settings', 'wzai-woocommerce' ) ); ?>"><?php esc_html_e( 'Choose what it may do', 'wpzoom-ai-connect' ); ?></a></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** The question about one content type, when the AI was refused and linked here (WPZOOM_AI_Post_Types::ask_url). */
	private static function render_ask_type( array $choices ): void {
		$type   = self::asked_type();
		$choice = $type ? current( wp_list_filter( $choices, array( 'type' => $type ) ) ) : false;
		if ( ! $choice || ! $choice['available'] || WPZOOM_AI_Post_Types::EDIT === $choice['mode'] ) {
			return;
		}
		$closed = WPZOOM_AI_Post_Types::NONE === $choice['mode'];
		$name   = 'post_types[' . $type . ']';
		?>
		<div class="wzai-ask wzai-ask--type">
			<h2>
				<?php
				echo esc_html(
					$closed
						/* translators: %s: content type, such as Orders */
						? sprintf( __( 'Open "%s" to your AI?', 'wpzoom-ai-connect' ), $choice['label'] )
						/* translators: %s: content type, such as Products */
						: sprintf( __( 'Let your AI edit "%s"?', 'wpzoom-ai-connect' ), $choice['label'] )
				);
				?>
			</h2>
			<?php foreach ( WPZOOM_AI_Post_Types::ask_notes( $type ) as $note ) : ?>
				<p><?php echo esc_html( $note ); ?></p>
			<?php endforeach; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'wpzoom_ai_post_types' ); ?>
				<input type="hidden" name="action" value="wpzoom_ai_post_types">
				<input type="hidden" name="asked" value="1">
				<?php if ( $closed ) : ?>
					<button type="submit" name="<?php echo esc_attr( $name ); ?>" value="read" class="wzai-btn wzai-btn--primary"><?php esc_html_e( 'Allow reading', 'wpzoom-ai-connect' ); ?></button>
				<?php endif; ?>
				<button type="submit" name="<?php echo esc_attr( $name ); ?>" value="edit" class="wzai-btn <?php echo $closed ? 'wzai-btn--secondary' : 'wzai-btn--primary'; ?>"><?php echo esc_html( $closed ? __( 'Allow reading and editing', 'wpzoom-ai-connect' ) : __( 'Allow editing', 'wpzoom-ai-connect' ) ); ?></button>
				<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'settings' ) ); ?>"><?php esc_html_e( 'Not now', 'wpzoom-ai-connect' ); ?></a>
			</form>
		</div>
		<?php
	}

	/** Saves who sees AI Connect: every administrator, or only the ones ticked (always including whoever saves). */
	public static function handle_access(): void {
		check_admin_referer( 'wpzoom_ai_access' );
		if ( ! WPZOOM_AI_Access::can_see() || WPZOOM_AI_Access::locked() ) {
			wp_die( esc_html__( 'You are not allowed to change this setting.', 'wpzoom-ai-connect' ) );
		}
		$only = isset( $_POST['access'] ) && 'chosen' === sanitize_key( wp_unslash( $_POST['access'] ) );
		$ids  = $only && isset( $_POST['admins'] ) && is_array( $_POST['admins'] ) ? array_map( 'absint', wp_unslash( $_POST['admins'] ) ) : array();
		WPZOOM_AI_Access::save( $only ? array_merge( $ids, array( get_current_user_id() ) ) : array() );
		wp_safe_redirect( self::tab_url( 'settings', 'wzai-access', array( 'wzai_access_saved' => 1 ) ) );
		exit;
	}

	/* ---------- what this site can do ---------- */

	private static function abilities(): array {
		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return array();
		}
		$out = array();
		foreach ( wp_get_abilities() as $ability ) {
			if ( 0 !== strpos( $ability->get_name(), 'wpzoom/' ) ) {
				continue;
			}
			$annotations = $ability->get_meta_item( 'annotations' );
			$out[]       = array(
				'name'        => $ability->get_name(),
				'label'       => $ability->get_label(),
				'description' => $ability->get_description(),
				'readonly'    => is_array( $annotations ) && ! empty( $annotations['readonly'] ),
			);
		}
		return $out;
	}

	/**
	 * A site only its owner's computer or network can reach: localhost, development names, private IP ranges. The same
	 * rule as the connector's, which refuses to pair these because nothing on the internet can reach them.
	 */
	public static function is_local( string $url ): bool {
		$host = strtolower( trim( (string) wp_parse_url( $url, PHP_URL_HOST ), '[]' ) );
		if ( '' === $host ) {
			return false;
		}
		if ( false !== strpos( $host, ':' ) ) { // IPv6
			return '::1' === $host || (bool) preg_match( '/^(f[cd]|fe80)/', $host );
		}
		if ( false === strpos( $host, '.' ) || preg_match( '/\.(local|localhost|test|lan|internal|home\.arpa)$/', $host ) ) {
			return true;
		}
		return (bool) preg_match( '/^(10|127)\.\d+\.\d+\.\d+$|^192\.168\.\d+\.\d+$|^169\.254\.\d+\.\d+$|^172\.(1[6-9]|2\d|3[01])\.\d+\.\d+$/', $host );
	}

	/** Where "Connect this site" leads. */
	public static function connect_url(): string {
		$connect = array( 'site_url' => untrailingslashit( home_url() ), 'return' => self::url() );
		$source  = wpzoom_ai_connect_clean_source( (string) get_option( WPZOOM_AI_CONNECT_SOURCE_OPTION, '' ) );
		if ( '' !== $source ) {
			$connect['ref'] = $source;
		}
		return add_query_arg( array_map( 'rawurlencode', $connect ), self::CONNECTOR_ORIGIN . '/connect' );
	}

	/** Everything the screen needs, computed once. */
	private static function state(): array {
		$theme    = wp_get_theme();
		$home     = home_url( '/' );
		$https    = 0 === strpos( $home, 'https://' ) || self::is_local( $home );
		$app_pw   = function_exists( 'wp_is_application_passwords_available' ) && wp_is_application_passwords_available();
		$theme_ok = class_exists( 'WPZOOM_AI_Theme_Settings' ) && WPZOOM_AI_Theme_Settings::is_available();

		$settings_total = 0;
		if ( $theme_ok ) {
			try {
				$all            = WPZOOM_AI_Theme_Settings::all( array( 'include_values' => false ) );
				$settings_total = (int) ( $all['total'] ?? 0 );
			} catch ( Throwable $e ) {
				$settings_total = 0;
			}
		}
		$patterns = class_exists( 'WPZOOM_AI_Patterns' ) ? count( WPZOOM_AI_Patterns::all() ) : 0;
		$starter  = class_exists( 'WPZOOM_AI_Starter_Sites' ) && WPZOOM_AI_Starter_Sites::available();
		$premium  = class_exists( 'WPZOOM_AI_Starter_Sites' ) && WPZOOM_AI_Starter_Sites::premium_importer();
		$demos    = $starter ? WPZOOM_AI_Starter_Sites::demo_count() : 0;
		$imported = (string) get_option( 'inspiro_starter_sites_imported_demo_id', '' );
		$content  = array(
			'forms'     => class_exists( 'WPZOOM_AI_Content' ) && WPZOOM_AI_Content::has_forms(),
			'portfolio' => class_exists( 'WPZOOM_AI_Content' ) && WPZOOM_AI_Content::has_portfolio(),
			'recipes'   => class_exists( 'WPZOOM_AI_Content' ) && WPZOOM_AI_Content::has_recipes(),
		);
		$diagnosis = array( 'summary' => array( 'warnings' => 0, 'verdict' => '' ), 'checks' => array() );
		if ( class_exists( 'WPZOOM_AI_Diagnostics' ) ) {
			try {
				$diagnosis = WPZOOM_AI_Diagnostics::diagnose();
			} catch ( Throwable $e ) {
				// The page must render even if a check throws.
			}
		}
		$other = array();
		foreach ( array( 'vibe-ai/vibe-ai.php' => 'WPVibe', 'easy-mcp-ai/easy-mcp-ai.php' => 'Easy MCP AI', 'mcp-adapter/mcp-adapter.php' => 'MCP Adapter' ) as $file => $name ) {
			if ( is_plugin_active( $file ) ) {
				$other[] = $name;
			}
		}

		$connections = self::connections();

		return array(
			'has_api'        => function_exists( 'wp_register_ability' ),
			'https'          => $https,
			'app_passwords'  => $app_pw,
			'can_connect'    => $https && $app_pw,
			// The connector can't reach a site on this computer or network, so connecting would fail after the approval.
			'local'          => self::is_local( $home ),
			'theme'          => $theme,
			'theme_ok'       => $theme_ok,
			'settings_total' => $settings_total,
			'patterns'       => $patterns,
			'starter'        => $starter,
			'premium_demos'  => $premium,
			'demos'          => $demos,
			'imported'       => $imported,
			'content'        => $content,
			'diagnosis'      => $diagnosis,
			'other'          => $other,
			'connections'    => $connections,
			'last_ai_call'   => WPZOOM_AI_Scope::last_ai_call( $connections ),
			'abilities'      => self::abilities(),
			'site_label'     => preg_replace( '#^https?://#', '', untrailingslashit( $home ) ),
			'report_url'     => self::account_url( 'report' ),
			'connect_url'    => self::connect_url(),
		);
	}

	/**
	 * Free WPZOOM plugins from WordPress.org that the AI can drive through this plugin, with their state on this site and
	 * the action that comes next: core's own installer and activation links, never an automatic install.
	 */
	private static function more_plugins(): array {
		$list = array(
			array(
				'slug'   => 'wpzoom-forms',
				'icon'   => 'form',
				'name'   => __( 'WPZOOM Forms', 'wpzoom-ai-connect' ),
				'about'  => __( 'Contact, booking and quote forms. Your AI builds the whole form from a description and puts it on a page.', 'wpzoom-ai-connect' ),
				'prompt' => __( 'Add a booking request form to the Contact page', 'wpzoom-ai-connect' ),
			),
			array(
				'slug'   => 'wpzoom-portfolio',
				'icon'   => 'grid',
				'name'   => __( 'WPZOOM Portfolio', 'wpzoom-ai-connect' ),
				'about'  => __( 'A filterable portfolio of your projects. Your AI adds the items with their images, categories and text.', 'wpzoom-ai-connect' ),
				'prompt' => __( 'Add a portfolio item for my latest project', 'wpzoom-ai-connect' ),
			),
			array(
				'slug'   => 'recipe-card-blocks-by-wpzoom',
				'icon'   => 'layout',
				'name'   => __( 'Recipe Card Blocks', 'wpzoom-ai-connect' ),
				'about'  => __( 'Recipe cards with ingredients, steps, times and the details search engines show. Your AI writes them from a post or a description.', 'wpzoom-ai-connect' ),
				'prompt' => __( 'Turn my latest post into a recipe card', 'wpzoom-ai-connect' ),
			),
		);
		if ( did_action( 'elementor/loaded' ) ) {
			$list[] = array(
				'slug'   => 'wpzoom-elementor-addons',
				'icon'   => 'brush',
				'name'   => __( 'WPZOOM Addons for Elementor', 'wpzoom-ai-connect' ),
				'about'  => __( 'Team members, pricing tables, sliders and more Elementor widgets. Your AI fills them in on your Elementor pages.', 'wpzoom-ai-connect' ),
				'prompt' => __( 'Update the prices in the pricing table on my homepage', 'wpzoom-ai-connect' ),
			);
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$installed = array();
		foreach ( array_keys( get_plugins() ) as $file ) {
			$installed[ dirname( $file ) ][] = $file;
		}
		$can_install  = current_user_can( 'install_plugins' ) && ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
		$can_activate = current_user_can( 'activate_plugins' );
		foreach ( $list as &$item ) {
			// An active PRO version (same folder plus -pro) counts too; the free one, named on the card, is the one to activate.
			$files          = array_merge( $installed[ $item['slug'] ] ?? array(), $installed[ $item['slug'] . '-pro' ] ?? array() );
			$active         = array_filter( $files, 'is_plugin_active' );
			$item['state']  = $active ? 'active' : ( $files ? 'installed' : 'missing' );
			$item['action'] = array();
			$page           = 'https://wordpress.org/plugins/' . $item['slug'] . '/';
			if ( 'installed' === $item['state'] ) {
				$item['action'] = $can_activate
					? array( __( 'Activate', 'wpzoom-ai-connect' ), wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $files[0] ) ), 'activate-plugin_' . $files[0] ), true )
					: array();
			} elseif ( 'missing' === $item['state'] ) {
				$item['action'] = $can_install
					? array( __( 'Install free', 'wpzoom-ai-connect' ), wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . $item['slug'] ), 'install-plugin_' . $item['slug'] ), true )
					: array( __( 'See on WordPress.org', 'wpzoom-ai-connect' ), $page, false, true );
			}
		}
		unset( $item );
		return $list;
	}

	/** Inspiro Premium, first in "Give your AI more to work with": whether it is this site's theme, and the card's words. */
	private static function inspiro_card(): array {
		$premium = class_exists( 'WPZOOM_AI_Starter_Sites' ) && WPZOOM_AI_Starter_Sites::premium_importer();
		$lite    = ! $premium && 'inspiro' === get_template();
		$page    = add_query_arg(
			array( 'utm_source' => 'ai-connect', 'utm_medium' => 'plugin', 'utm_campaign' => $lite ? 'inspiro-lite' : 'more-from-wpzoom' ),
			'https://www.wpzoom.com/themes/inspiro/'
		);
		return array(
			'active' => $premium,
			'about'  => $lite
				? __( 'The full version of the Inspiro theme you use: more starter sites for Elementor and the block editor, video backgrounds and more settings your AI changes by name. Its license also raises your AI Connect allowance to 500 tool calls a day.', 'wpzoom-ai-connect' )
				: __( 'Business, portfolio and video sites, with starter sites for Elementor or the block editor. Your AI knows its settings by name: colors, fonts, header and footer layouts. Its license also raises your AI Connect allowance to 500 tool calls a day.', 'wpzoom-ai-connect' ),
			'action' => $premium ? array() : array( $lite ? __( 'Go Premium', 'wpzoom-ai-connect' ) : __( 'Inspiro Premium', 'wpzoom-ai-connect' ), $page, true, true ),
			'demos'  => array(
				__( '70+ Starter Sites', 'wpzoom-ai-connect' ),
				add_query_arg( array( 'utm_source' => 'ai-connect', 'utm_medium' => 'plugin', 'utm_campaign' => $lite ? 'inspiro-lite' : 'more-from-wpzoom' ), 'https://www.wpzoom.com/themes/inspiro/starter-sites/' ),
				false,
				true,
			),
		);
	}

	/** Prompts worth trying on this particular site. */
	private static function prompts( array $s ): array {
		$prompts   = array( __( 'Show me my site overview', 'wpzoom-ai-connect' ) );
		$prompts[] = $s['diagnosis']['summary']['warnings'] > 0
			? __( 'Run a checkup of my site and fix what you can', 'wpzoom-ai-connect' )
			: __( 'Run a checkup of my site', 'wpzoom-ai-connect' );
		if ( $s['starter'] && ! $s['premium_demos'] && ! $s['imported'] ) {
			$prompts[] = __( 'Which starter site would fit a photography studio?', 'wpzoom-ai-connect' );
		}
		if ( $s['theme_ok'] ) {
			$prompts[] = __( 'Switch my site to a darker color palette', 'wpzoom-ai-connect' );
		}
		if ( $s['patterns'] ) {
			$prompts[] = __( 'Create an About page with a team section and a contact form', 'wpzoom-ai-connect' );
		}
		if ( $s['content']['forms'] ) {
			$prompts[] = __( 'Create a contact form with name, email, budget and message', 'wpzoom-ai-connect' );
		}
		if ( $s['content']['portfolio'] ) {
			$prompts[] = __( 'Add a portfolio item for my latest project', 'wpzoom-ai-connect' );
		}
		if ( $s['content']['recipes'] ) {
			$prompts[] = __( 'Create a recipe post for banana bread with a recipe card', 'wpzoom-ai-connect' );
		}
		return array_slice( $prompts, 0, 5 );
	}

	/* ---------- markup helpers ---------- */

	/** What the screen's own markup may contain when echoed: post HTML plus the inline SVG icons and copy buttons. */
	public static function allowed_html(): array {
		$svg = array(
			'xmlns'           => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'role'            => true,
			'aria-hidden'     => true,
			'aria-label'      => true,
		);
		$tags = wp_kses_allowed_html( 'post' );
		$tags['svg']    = $svg;
		$tags['path']   = array( 'd' => true, 'fill' => true, 'transform' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linejoin' => true, 'paint-order' => true );
		$tags['rect']   = array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true );
		$tags['circle'] = array( 'cx' => true, 'cy' => true, 'r' => true );
		$tags['button'] = array( 'type' => true, 'class' => true, 'data-copy' => true, 'aria-label' => true );
		return $tags;
	}

	/** An icon of the set below. Print it through wp_kses() with allowed_html(). */
	public static function icon( string $name ): string {
		$paths = array(
			'copy'     => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5h10"/>',
			'check'    => '<path d="M5 12l5 5L20 7"/>',
			'warn'     => '<path d="M12 5v9M12 18h.01"/>',
			'info'     => '<path d="M12 8h.01M12 11v6"/>',
			'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'terminal' => '<path d="M4 17l6-5-6-5M12 19h8"/>',
			'home'     => '<path d="M4 11l8-7 8 7v9H4z"/><path d="M10 20v-6h4v6"/>',
			'palette'  => '<circle cx="12" cy="12" r="9"/><circle cx="8.5" cy="10" r="1.2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="15.5" cy="10" r="1.2"/>',
			'layout'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 10v10"/>',
			'wand'     => '<path d="M5 19l4-4M14 4l6 6-9 9H5v-6z"/>',
			'form'     => '<rect x="4" y="5" width="16" height="14" rx="2"/><path d="M8 10h8M8 14h5"/>',
			'shield'   => '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="M9 12l2 2 4-4"/>',
			'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/>',
			'code'     => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4"/>',
			'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
			'brush'    => '<path d="M14 4l6 6-8 8H6v-6z"/><path d="M4 20l2-2"/>',
			'grid'     => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
			'chevron'  => '<path d="M9 6l6 6-6 6"/>',
			'play'     => '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
			'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
			'report'   => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 16v-3M12 16V9M15 16v-5"/>',
			'history'  => '<path d="M4 12a8 8 0 108-8 8 8 0 00-6.5 3.3M4 4v4h4"/><path d="M12 8v4l3 2"/>',
			'message'  => '<path d="M4 5h16v11H9l-5 4z"/>',
			'map'      => '<path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3zM9 4v13M15 7v13"/>',
			'tasks'    => '<path d="M13 6h8M13 12h8M13 18h8M3 17l2 2 4-4M3 7l2 2 4-4"/>',
			'pulse'    => '<path d="M3 12h4l3 8 4-16 3 8h4"/>',
			'page'     => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5"/>',
			'heading'  => '<path d="M6 5v14M18 5v14M6 12h12"/>',
			'text'     => '<path d="M4 6h16M4 12h16M4 18h10"/>',
			'gauge'    => '<path d="M12 14l4-4"/><path d="M3.5 18a9.5 9.5 0 1117 0"/>',
			'shield-check' => '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="M9 12l2 2 4-4"/>',
		);
		$bold  = in_array( $name, array( 'check', 'warn', 'info' ), true );
		$width = $bold ? 3 : ( in_array( $name, array( 'copy', 'chevron', 'arrow', 'terminal' ), true ) ? 2 : 1.6 );
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $width . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}

	/** Brand marks (Simple Icons, CC0) for the assistants the guide covers. */
	private static function logo( string $name ): string {
		$logos = array(
			'claude'  => array( '#D97757', 'm4.7144 15.9555 4.7174-2.6471.079-.2307-.079-.1275h-.2307l-.7893-.0486-2.6956-.0729-2.3375-.0971-2.2646-.1214-.5707-.1215-.5343-.7042.0546-.3522.4797-.3218.686.0608 1.5179.1032 2.2767.1578 1.6514.0972 2.4468.255h.3886l.0546-.1579-.1336-.0971-.1032-.0972L6.973 9.8356l-2.55-1.6879-1.3356-.9714-.7225-.4918-.3643-.4614-.1578-1.0078.6557-.7225.8803.0607.2246.0607.8925.686 1.9064 1.4754 2.4893 1.8336.3643.3035.1457-.1032.0182-.0728-.164-.2733-1.3539-2.4467-1.445-2.4893-.6435-1.032-.17-.6194c-.0607-.255-.1032-.4674-.1032-.7285L6.287.1335 6.6997 0l.9957.1336.419.3642.6192 1.4147 1.0018 2.2282 1.5543 3.0296.4553.8985.2429.8318.091.255h.1579v-.1457l.1275-1.706.2368-2.0947.2307-2.6957.0789-.7589.3764-.9107.7468-.4918.5828.2793.4797.686-.0668.4433-.2853 1.8517-.5586 2.9021-.3643 1.9429h.2125l.2429-.2429.9835-1.3053 1.6514-2.0643.7286-.8196.85-.9046.5464-.4311h1.0321l.759 1.1293-.34 1.1657-1.0625 1.3478-.8804 1.1414-1.2628 1.7-.7893 1.36.0729.1093.1882-.0183 2.8535-.607 1.5421-.2794 1.8396-.3157.8318.3886.091.3946-.3278.8075-1.967.4857-2.3072.4614-3.4364.8136-.0425.0304.0486.0607 1.5482.1457.6618.0364h1.621l3.0175.2247.7892.522.4736.6376-.079.4857-1.2142.6193-1.6393-.3886-3.825-.9107-1.3113-.3279h-.1822v.1093l1.0929 1.0686 2.0035 1.8092 2.5075 2.3314.1275.5768-.3218.4554-.34-.0486-2.2039-1.6575-.85-.7468-1.9246-1.621h-.1275v.17l.4432.6496 2.3436 3.5214.1214 1.0807-.17.3521-.6071.2125-.6679-.1214-1.3721-1.9246L14.38 17.959l-1.1414-1.9428-.1397.079-.674 7.2552-.3156.3703-.7286.2793-.6071-.4614-.3218-.7468.3218-1.4753.3886-1.9246.3157-1.53.2853-1.9004.17-.6314-.0121-.0425-.1397.0182-1.4328 1.9672-2.1796 2.9446-1.7243 1.8456-.4128.164-.7164-.3704.0667-.6618.4008-.5889 2.386-3.0357 1.4389-1.882.929-1.0868-.0062-.1579h-.0546l-6.3385 4.1164-1.1293.1457-.4857-.4554.0608-.7467.2307-.2429 1.9064-1.3114Z' ),
			'chatgpt' => array( '#000000', 'M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z' ),
		);
		if ( ! isset( $logos[ $name ] ) ) {
			return self::icon( 'terminal' );
		}
		return '<svg viewBox="0 0 24 24" role="img" aria-hidden="true" fill="' . $logos[ $name ][0] . '"><path d="' . $logos[ $name ][1] . '"/></svg>';
	}

	private static function copy_field( string $value ): string {
		return '<span class="wzai-copy"><span class="wzai-copy__text">' . esc_html( $value ) . '</span><button type="button" class="wzai-btn wzai-btn--ghost wzai-btn--sm" data-copy="' . esc_attr( $value ) . '">' . esc_html__( 'Copy', 'wpzoom-ai-connect' ) . '</button></span>';
	}

	private static function notice( string $type, string $html ): void {
		$icon = array( 'ok' => 'check', 'warn' => 'warn', 'info' => 'info' )[ $type ] ?? 'info';
		echo wp_kses( '<div class="wzai-notice wzai-notice--' . esc_attr( $type ) . '" role="status">' . self::icon( $icon ) . '<div>' . $html . '</div></div>', self::allowed_html() );
	}

	/** A prompt to try, with a copy button. */
	private static function prompt_row( string $prompt ): string {
		return '<div class="wzai-prompt"><span>' . esc_html( $prompt ) . '</span><button type="button" data-copy="' . esc_attr( $prompt ) . '" aria-label="' . esc_attr__( 'Copy', 'wpzoom-ai-connect' ) . '">' . self::icon( 'copy' ) . '</button></div>';
	}

	/**
	 * One "Customize & Configure"-style card. $actions: list of [label, url, primary?, external?]. $prompt: an
	 * example to say to the AI, shown with a copy button.
	 */
	private static function card( string $icon, string $title, string $about, array $actions = array(), string $extra_class = '', string $badge = '', string $prompt = '' ): void {
		?>
		<div class="wzai-card <?php echo esc_attr( $extra_class ); ?>">
			<h3 class="wzai-card__title"><?php echo wp_kses( self::icon( $icon ), self::allowed_html() ); ?><?php echo esc_html( $title ); ?><?php echo wp_kses( $badge, self::allowed_html() ); ?></h3>
			<p class="wzai-card__about"><?php echo esc_html( $about ); ?></p>
			<?php if ( '' !== $prompt ) : ?>
				<div class="wzai-card__try"><span class="wzai-card__try-label"><?php esc_html_e( 'Try:', 'wpzoom-ai-connect' ); ?></span><?php echo wp_kses( self::prompt_row( $prompt ), self::allowed_html() ); ?></div>
			<?php endif; ?>
			<?php if ( $actions ) : ?>
				<div class="wzai-card__actions">
					<?php foreach ( $actions as $action ) : ?>
						<a class="wzai-btn <?php echo ! empty( $action[2] ) ? 'wzai-btn--primary' : 'wzai-btn--secondary'; ?>" href="<?php echo esc_url( $action[1] ); ?>"<?php echo ! empty( $action[3] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $action[0] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** "Who sees AI Connect" on the Settings tab: every administrator, or only the ones ticked. */
	private static function render_access(): void {
		$chosen = WPZOOM_AI_Access::chosen();
		$me     = get_current_user_id();
		?>
		<div class="wzai-access" id="wzai-access">
			<h2 class="wzai-access__title"><?php esc_html_e( 'Who sees AI Connect', 'wpzoom-ai-connect' ); ?></h2>
			<p class="wzai-muted"><?php esc_html_e( 'Working on a client\'s site? Keep the AI Connect menu, this screen and its notices to yourself. Other administrators still see the plugin on the Plugins screen, and each connection stays listed on the connected user\'s profile, so the site owner can always remove it.', 'wpzoom-ai-connect' ); ?></p>
			<?php if ( WPZOOM_AI_Access::locked() ) : ?>
				<p>
					<?php
					echo esc_html(
						$chosen
							? sprintf( /* translators: 1: constant name, 2: list of user names */ __( 'Set in wp-config.php (%1$s): only %2$s.', 'wpzoom-ai-connect' ), WPZOOM_AI_Access::CONSTANT, wp_sprintf( '%l', array_map( static function ( $id ) { return get_userdata( $id )->display_name; }, $chosen ) ) )
							: sprintf( /* translators: %s: constant name */ __( '%s is set in wp-config.php but names no administrator of this site, so every administrator sees AI Connect.', 'wpzoom-ai-connect' ), WPZOOM_AI_Access::CONSTANT )
					);
					?>
				</p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'wpzoom_ai_access' ); ?>
					<input type="hidden" name="action" value="wpzoom_ai_access">
					<label class="wzai-access__choice"><input type="radio" name="access" value="all" <?php checked( ! $chosen ); ?>> <?php esc_html_e( 'Every administrator', 'wpzoom-ai-connect' ); ?></label>
					<label class="wzai-access__choice"><input type="radio" name="access" value="chosen" <?php checked( (bool) $chosen ); ?>> <?php esc_html_e( 'Only these administrators:', 'wpzoom-ai-connect' ); ?></label>
					<div class="wzai-access__users">
						<?php foreach ( WPZOOM_AI_Access::administrators() as $admin ) : ?>
							<?php $is_me = (int) $admin->ID === $me; ?>
							<label class="wzai-access__user">
								<input type="checkbox" name="admins[]" value="<?php echo (int) $admin->ID; ?>" <?php checked( $is_me || in_array( (int) $admin->ID, $chosen, true ) ); ?> <?php disabled( $is_me ); ?>>
								<span><?php echo esc_html( $admin->display_name ); ?> <span class="wzai-muted"><?php echo esc_html( $admin->user_email ); ?><?php echo $is_me ? ' · ' . esc_html__( 'you', 'wpzoom-ai-connect' ) : ''; ?></span></span>
							</label>
						<?php endforeach; ?>
					</div>
					<button type="submit" class="wzai-btn wzai-btn--secondary wzai-btn--sm"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button>
					<p class="wzai-muted wzai-small">
						<?php
						printf(
							/* translators: %s: example wp-config.php line */
							esc_html__( 'Setting it up on many sites? Add %s to wp-config.php (logins, user IDs or emails).', 'wpzoom-ai-connect' ),
							'<code>' . esc_html( "define( '" . WPZOOM_AI_Access::CONSTANT . "', 'your-login' );" ) . '</code>'
						);
						?>
					</p>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- the screen ---------- */

	public static function render(): void {
		if ( ! WPZOOM_AI_Access::can_see() ) {
			return;
		}
		$s          = self::state();
		$connected  = ! empty( $s['connections'] );
		$waiting    = $connected && ! $s['last_ai_call']; // the site is connected, but no AI app has used it yet
		$just_done  = isset( $_GET['wzai_connected'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$just_gone  = isset( $_GET['wzai_disconnected'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$prompts    = self::prompts( $s );
		$warnings   = array_values( array_filter( $s['diagnosis']['checks'], static function ( $c ) { return 'warn' === $c['status']; } ) );
		$theme_name = $s['theme']->get( 'Name' );
		$can_click  = $s['can_connect'] && $s['has_api'] && ! $s['local'];
		$account    = '';
		foreach ( $s['connections'] as $c ) {
			if ( '' !== $c['account'] ) {
				$account = $c['account'];
				break;
			}
		}

		if ( ! $s['has_api'] ) {
			$badge = array( 'warn', __( 'Needs WordPress 6.9', 'wpzoom-ai-connect' ) );
		} elseif ( $waiting ) {
			$badge = array( 'warn', __( 'Connected, waiting for your AI', 'wpzoom-ai-connect' ) );
		} elseif ( $connected ) {
			$badge = array( 'ok', sprintf( /* translators: %s: user display name */ __( 'Connected as %s', 'wpzoom-ai-connect' ), $s['connections'][0]['user'] ) );
		} elseif ( $s['local'] ) {
			$badge = array( 'warn', __( 'Local site', 'wpzoom-ai-connect' ) );
		} elseif ( ! $s['can_connect'] ) {
			$badge = array( 'warn', __( 'Needs HTTPS', 'wpzoom-ai-connect' ) );
		} else {
			$badge = array( 'off', __( 'Not connected yet', 'wpzoom-ai-connect' ) );
		}

		// Not menu_page_url(): the page hangs off the theme's custom 'inspiro' parent slug, which that helper turns into wp-admin/inspiro?page=…
		$starter_url = $s['starter'] ? admin_url( 'admin.php?page=inspiro-demo' ) : '';
		$kinds       = array_keys( array_filter( $s['content'] ) );
		$kind_label  = array( 'forms' => __( 'forms', 'wpzoom-ai-connect' ), 'portfolio' => __( 'portfolio items', 'wpzoom-ai-connect' ), 'recipes' => __( 'recipe cards', 'wpzoom-ai-connect' ) );
		$post_types  = current_user_can( 'manage_options' ) ? WPZOOM_AI_Post_Types::choices() : array();
		$tabs        = self::tabs();
		$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $tabs[ $tab ] ) ) {
			// Setup first; once an AI has used the site, what it can do.
			$tab = $connected && ! $waiting ? 'can' : 'start';
		}
		?>
		<div class="wrap wzai" id="wzai">
				<div class="wzai-main">
					<?php // WordPress moves other plugins' notices here; without it they land after the h1 inside the hero. ?>
					<hr class="wp-header-end">

					<?php
					if ( $waiting ) {
						self::notice( $just_done ? 'ok' : 'warn', '<strong>' . esc_html( $just_done ? __( 'Site connected. One more step:', 'wpzoom-ai-connect' ) : __( 'One more step:', 'wpzoom-ai-connect' ) ) . '</strong> '
							. ( '' !== $account
								? sprintf(
									/* translators: %s: WPZOOM account email */
									esc_html__( 'add WPZOOM to your AI app (Claude, ChatGPT or another) and, when it asks you to sign in to WPZOOM, use %s. That is the account this site is connected to; it does not have to match your Claude or ChatGPT login. It takes a minute and you do it once; the steps are below. Until then your AI cannot reach this site.', 'wpzoom-ai-connect' ),
									'<strong>' . esc_html( $account ) . '</strong>'
								)
								: esc_html__( 'add WPZOOM to your AI app (Claude, ChatGPT or another), with the same email you signed in with. It takes a minute and you do it once; the steps are below. Until then your AI cannot reach this site.', 'wpzoom-ai-connect' ) )
							// The two directory links right here, so the step people miss most is one click away.
							. '<span class="wzai-notice__actions">'
							. '<a class="wzai-btn wzai-btn--primary wzai-btn--sm" href="' . esc_url( self::CLAUDE_DIRECTORY_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Add to Claude', 'wpzoom-ai-connect' ) . '</a> '
							. '<a class="wzai-btn wzai-btn--secondary wzai-btn--sm" href="' . esc_url( self::CHATGPT_PLUGIN_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Add to ChatGPT', 'wpzoom-ai-connect' ) . '</a> '
							. '<a href="' . esc_url( self::tab_url( 'start', 'wzai-guide' ) ) . '">' . esc_html__( 'Other apps, step by step', 'wpzoom-ai-connect' ) . ' &darr;</a></span>' );
					} elseif ( $just_done || ( $connected && isset( $_GET['welcome'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', '<strong>' . esc_html__( 'Connected.', 'wpzoom-ai-connect' ) . '</strong> ' . esc_html__( 'Go back to your AI and say "show me my site overview" to start.', 'wpzoom-ai-connect' ) );
					} elseif ( $just_gone ) {
						self::notice( 'info', esc_html__( 'Disconnected. Your AI can no longer reach this site until you connect again.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_limits_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', esc_html__( 'Saved. Your AI follows this from its next request.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_protected_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						$protected = count( WPZOOM_AI_Limits::protected_ids() );
						self::notice( 'ok', esc_html( $protected
							? sprintf( /* translators: %d: number of pages */ _n( 'Saved. Your AI can read %d protected page, not change it.', 'Saved. Your AI can read %d protected pages, not change them.', $protected, 'wpzoom-ai-connect' ), $protected )
							: __( 'Saved. No page is protected.', 'wpzoom-ai-connect' ) ) );
					}
					if ( isset( $_GET['wzai_css_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', WPZOOM_AI_CSS::allowed_for_connection()
							? esc_html__( 'Saved. Your AI may add Additional CSS on this site.', 'wpzoom-ai-connect' )
							: esc_html__( 'Saved. Your AI can no longer change Additional CSS on this site.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_updates_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', WPZOOM_AI_Updates::allowed_for_connection()
							? esc_html__( 'Saved. Your AI may install theme and plugin updates on this site, one at a time after you confirm.', 'wpzoom-ai-connect' )
							: esc_html__( 'Saved. Your AI can no longer install updates on this site.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_installs_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', WPZOOM_AI_Installs::allowed_for_connection()
							? esc_html__( 'Saved. Your AI may install plugins from WordPress.org on this site after you confirm.', 'wpzoom-ai-connect' )
							: esc_html__( 'Saved. Your AI can no longer install plugins on this site.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_switch_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', WPZOOM_AI_Plugin_Switch::allowed_for_connection()
							? esc_html__( 'Saved. Your AI may turn plugins off on this site after you confirm.', 'wpzoom-ai-connect' )
							: esc_html__( 'Saved. Your AI can no longer turn plugins off on this site.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_access_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						$chosen = WPZOOM_AI_Access::chosen();
						self::notice( 'ok', $chosen
							? esc_html( sprintf( /* translators: %s: list of user names */ __( 'Saved. Only %s see AI Connect: its menu, this screen and its notices. Other administrators still see the plugin on the Plugins screen.', 'wpzoom-ai-connect' ), wp_sprintf( '%l', array_map( static function ( $id ) { $u = get_userdata( $id ); return $u ? $u->display_name : '#' . $id; }, $chosen ) ) ) )
							: esc_html__( 'Saved. Every administrator sees AI Connect.', 'wpzoom-ai-connect' ) );
					}
					if ( isset( $_GET['wzai_types_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						self::notice( 'ok', 'asked' === $_GET['wzai_types_saved'] // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							? esc_html__( 'Saved. Go back to your chat and tell your AI to try again.', 'wpzoom-ai-connect' )
							: esc_html__( 'Saved. Your AI now follows these choices.', 'wpzoom-ai-connect' ) );
					}
					if ( ! $s['has_api'] ) {
						self::notice( 'warn', esc_html__( 'This plugin needs WordPress 6.9 or newer. Update WordPress from Dashboard → Updates, then come back.', 'wpzoom-ai-connect' ) );
					} elseif ( $s['local'] && ! $connected ) {
						self::notice( 'warn', esc_html( sprintf(
							/* translators: %s: site address, like localhost/wp */
							__( '%s runs on your computer or a private network, so your AI can\'t reach it from the internet. Install AI Connect on a site that is online (a staging site works), or put this one online first.', 'wpzoom-ai-connect' ),
							$s['site_label']
						) ) );
					} elseif ( ! $s['can_connect'] && ! $connected ) {
						self::notice( 'warn', $s['https']
							? esc_html__( 'Application passwords are turned off on this site, so AI assistants cannot sign in. A security plugin usually does this; allow them and reload this page.', 'wpzoom-ai-connect' )
							: esc_html__( 'Your site is not served over HTTPS yet, so AI assistants cannot connect safely. Ask your host to enable SSL (most do it free), then come back.', 'wpzoom-ai-connect' ) );
					}
					?>

					<div class="wzai-hero">
						<div class="wzai-hero__top">
							<div class="wzai-brand">
								<span class="wzai-brand__mark"><?php echo wp_kses( self::MARK, self::allowed_html() ); ?></span>
								<div>
									<h1><?php esc_html_e( 'AI Connect', 'wpzoom-ai-connect' ); ?> <span class="wzai-brand__version"><?php echo esc_html( WPZOOM_AI_CONNECT_VERSION ); ?></span></h1>
									<div class="wzai-brand__sub"><?php
										echo esc_html( $s['theme_ok']
											? sprintf( /* translators: %s: theme name */ __( 'Your AI just learned %s.', 'wpzoom-ai-connect' ), $theme_name )
											: __( 'Let Claude, ChatGPT or any AI assistant work on this site.', 'wpzoom-ai-connect' ) );
									?></div>
								</div>
							</div>
							<div class="wzai-hero__status">
								<span class="wzai-badge wzai-badge--<?php echo esc_attr( $badge[0] ); ?>"><span class="wzai-dot"></span> <?php echo esc_html( $badge[1] ); ?></span>
								<?php if ( $connected ) : ?>
									<a href="<?php echo esc_url( self::account_url( 'sites' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Your account', 'wpzoom-ai-connect' ); ?> &nearr;</a>
								<?php endif; ?>
							</div>
						</div>
						<p><?php esc_html_e( 'Talk to your site the way you would to a designer: change colors and layouts, add pages and sections, adapt a starter site, create forms. Claude, ChatGPT and other AI assistants work with it.', 'wpzoom-ai-connect' ); ?></p>
						<div class="wzai-hero__actions">
							<?php if ( $waiting ) : ?>
								<a class="wzai-btn wzai-btn--primary" href="<?php echo esc_url( self::tab_url( 'start', 'wzai-guide' ) ); ?>"><?php esc_html_e( 'Add WPZOOM to your AI', 'wpzoom-ai-connect' ); ?></a>
								<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'can' ) ); ?>"><?php esc_html_e( 'What can it do?', 'wpzoom-ai-connect' ); ?> &rarr;</a>
							<?php elseif ( $connected ) : ?>
								<a class="wzai-btn wzai-btn--primary" href="https://claude.ai/new" target="_blank" rel="noopener" data-open-ai><?php esc_html_e( 'Open Claude', 'wpzoom-ai-connect' ); ?></a>
								<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( $s['report_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Your site report', 'wpzoom-ai-connect' ); ?> &nearr;</a>
								<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'can' ) ); ?>"><?php esc_html_e( 'What can it do?', 'wpzoom-ai-connect' ); ?> &rarr;</a>
							<?php elseif ( $can_click ) : ?>
								<a class="wzai-btn wzai-btn--primary" href="<?php echo esc_url( $s['connect_url'] ); ?>"><?php esc_html_e( 'Connect this site', 'wpzoom-ai-connect' ); ?></a>
								<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'start', 'wzai-guide' ) ); ?>"><?php esc_html_e( 'How it works', 'wpzoom-ai-connect' ); ?> &rarr;</a>
							<?php else : ?>
								<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'checkup' ) ); ?>"><?php esc_html_e( 'See what to fix', 'wpzoom-ai-connect' ); ?> &rarr;</a>
							<?php endif; ?>
							<?php if ( ! $connected || $waiting ) : // the walkthrough, while setup isn't finished ?>
								<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::VIDEO_URL ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::icon( 'play' ), self::allowed_html() ); ?><?php esc_html_e( 'Watch the video', 'wpzoom-ai-connect' ); ?> <span class="wzai-btn__meta"><?php echo esc_html( self::VIDEO_LENGTH ); ?></span></a>
							<?php endif; ?>
						</div>
					</div>

					<?php
					if ( $s['other'] ) {
						self::notice( 'info', sprintf( /* translators: %s: plugin names */ esc_html__( 'You already use %s. Your WPZOOM tools show up there too, nothing else to set up.', 'wpzoom-ai-connect' ), '<strong>' . esc_html( implode( ', ', $s['other'] ) ) . '</strong>' ) );
					}
					?>

					<nav class="wzai-tabs" aria-label="<?php esc_attr_e( 'AI Connect sections', 'wpzoom-ai-connect' ); ?>">
						<?php foreach ( $tabs as $id => $label ) : ?>
							<a class="wzai-tabs__tab<?php echo $id === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::tab_url( $id ) ); ?>"<?php echo $id === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?><?php if ( 'checkup' === $id && $warnings ) : ?> <span class="wzai-tabs__count"><?php echo (int) count( $warnings ); ?></span><?php endif; ?></a>
						<?php endforeach; ?>
						<a class="wzai-tabs__feedback" href="<?php echo esc_url( self::ROADMAP_URL ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::icon( 'map' ), self::allowed_html() ); ?><?php esc_html_e( 'Roadmap', 'wpzoom-ai-connect' ); ?></a>
						<button type="button" class="wzai-tabs__feedback" data-wzai-feedback-open><?php echo wp_kses( self::icon( 'message' ), self::allowed_html() ); ?><?php esc_html_e( 'Share feedback', 'wpzoom-ai-connect' ); ?></button>
					</nav>

					<?php if ( 'start' === $tab ) : ?>
					<!-- Get started -->
					<section class="wzai-section wzai-section--first" id="wzai-start">
						<div class="wzai-section__head">
							<h2><?php esc_html_e( 'Get started in three steps', 'wpzoom-ai-connect' ); ?></h2>
							<p><?php esc_html_e( 'About a minute. Nothing to install on your computer.', 'wpzoom-ai-connect' ); ?></p>
						</div>
						<div class="wzai-grid wzai-grid--3">

							<div class="wzai-card wzai-card--done">
								<h3 class="wzai-card__title"><span class="wzai-step__num"><?php echo wp_kses( self::icon( 'check' ), self::allowed_html() ); ?></span><?php esc_html_e( 'Pick your AI', 'wpzoom-ai-connect' ); ?></h3>
								<div class="wzai-card__about" role="group" aria-label="<?php esc_attr_e( 'AI assistant', 'wpzoom-ai-connect' ); ?>">
									<button type="button" class="wzai-choice" data-client="claude" aria-pressed="true"><span class="wzai-choice__icon wzai-choice__icon--logo"><?php echo wp_kses( self::logo( 'claude' ), self::allowed_html() ); ?></span><span><span class="wzai-choice__label">Claude</span><span class="wzai-choice__hint"><?php esc_html_e( 'claude.ai, desktop app, Claude Code', 'wpzoom-ai-connect' ); ?></span></span></button>
									<button type="button" class="wzai-choice" data-client="chatgpt" aria-pressed="false"><span class="wzai-choice__icon wzai-choice__icon--logo"><?php echo wp_kses( self::logo( 'chatgpt' ), self::allowed_html() ); ?></span><span><span class="wzai-choice__label">ChatGPT</span><span class="wzai-choice__hint"><?php esc_html_e( 'chatgpt.com, from its plugin directory', 'wpzoom-ai-connect' ); ?></span></span></button>
									<button type="button" class="wzai-choice" data-client="other" aria-pressed="false"><span class="wzai-choice__icon"><?php echo wp_kses( self::icon( 'terminal' ), self::allowed_html() ); ?></span><span><span class="wzai-choice__label"><?php esc_html_e( 'Cursor and others', 'wpzoom-ai-connect' ); ?></span><span class="wzai-choice__hint"><?php esc_html_e( 'any app that speaks MCP', 'wpzoom-ai-connect' ); ?></span></span></button>
								</div>
								<div class="wzai-card__foot"><?php esc_html_e( 'The same connection works in all of them.', 'wpzoom-ai-connect' ); ?></div>
							</div>

							<div class="wzai-card <?php echo $connected ? 'wzai-card--done' : ( $can_click ? 'wzai-card--active' : '' ); ?>">
								<h3 class="wzai-card__title"><span class="wzai-step__num"><?php echo wp_kses( $connected ? self::icon( 'check' ) : '2', self::allowed_html() ); ?></span><?php esc_html_e( 'Connect this site', 'wpzoom-ai-connect' ); ?></h3>
								<?php if ( $connected ) : ?>
									<div class="wzai-card__about">
										<?php foreach ( array_slice( $s['connections'], 0, 3 ) as $c ) : ?>
											<div class="wzai-conn">
												<div><strong><?php echo esc_html( $c['user'] ); ?></strong><?php if ( '' !== $c['account'] ) : ?><span><?php echo esc_html( sprintf( /* translators: %s: WPZOOM account email */ __( 'WPZOOM account: %s', 'wpzoom-ai-connect' ), $c['account'] ) ); ?></span><?php endif; ?><span><?php
													echo esc_html( $waiting
														? sprintf( /* translators: %s: human time diff */ __( 'Connected %s ago, no AI has used it yet', 'wpzoom-ai-connect' ), human_time_diff( $c['created'] ) )
														: sprintf( /* translators: %s: human time diff */ __( 'Last used %s ago', 'wpzoom-ai-connect' ), human_time_diff( max( $c['last_used'], $s['last_ai_call'] ) ) ) );
												?></span></div>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Disconnect this AI from the site?', 'wpzoom-ai-connect' ) ); ?>');">
													<?php wp_nonce_field( 'wpzoom_ai_disconnect' ); ?>
													<input type="hidden" name="action" value="wpzoom_ai_disconnect">
													<input type="hidden" name="user_id" value="<?php echo (int) $c['user_id']; ?>">
													<input type="hidden" name="uuid" value="<?php echo esc_attr( $c['uuid'] ); ?>">
													<button type="submit" class="wzai-btn wzai-btn--ghost wzai-btn--sm"><?php esc_html_e( 'Disconnect', 'wpzoom-ai-connect' ); ?></button>
												</form>
											</div>
										<?php endforeach; ?>
									</div>
									<div class="wzai-card__actions"><a class="wzai-btn wzai-btn--secondary wzai-btn--block" href="<?php echo esc_url( $s['connect_url'] ); ?>"><?php esc_html_e( 'Connect another account', 'wpzoom-ai-connect' ); ?></a></div>
									<div class="wzai-card__foot"><?php esc_html_e( 'Your AI acts as the connected user, limited to content, design settings and this plugin\'s abilities. It can never delete plugins or themes, manage users, change Settings or add scripts, and it installs plugins or turns them off only if you allow it in Settings.', 'wpzoom-ai-connect' ); ?></div>
								<?php else : ?>
									<p class="wzai-card__about"><?php esc_html_e( 'Sign in with your email, approve the connection on this site, and you are back here. Connecting lets the WPZOOM connector act on this site as you, limited to content, design settings and this plugin\'s abilities, until you disconnect.', 'wpzoom-ai-connect' ); ?></p>
									<div class="wzai-card__actions">
										<?php if ( $can_click ) : ?>
											<?php $connect_label = sprintf( /* translators: %s: site host */ __( 'Connect %s', 'wpzoom-ai-connect' ), $s['site_label'] ); ?>
											<a class="wzai-btn wzai-btn--primary wzai-btn--lg wzai-btn--block" href="<?php echo esc_url( $s['connect_url'] ); ?>" title="<?php echo esc_attr( $connect_label ); ?>"><span class="wzai-btn__label"><?php echo esc_html( $connect_label ); ?></span></a>
										<?php else : ?>
											<span class="wzai-btn wzai-btn--primary wzai-btn--lg wzai-btn--block" aria-disabled="true"><?php echo esc_html( $s['local'] ? __( 'Put this site online to connect', 'wpzoom-ai-connect' ) : __( 'Connect this site', 'wpzoom-ai-connect' ) ); ?></span>
										<?php endif; ?>
									</div>
									<div class="wzai-card__foot"><?php esc_html_e( 'You can disconnect any time from this page.', 'wpzoom-ai-connect' ); ?></div>
									<?php if ( $s['has_api'] ) : ?>
									<details class="wzai-details wzai-details--inline wzai-mt-8"<?php echo $can_click ? '' : ' open'; ?>>
										<summary><?php echo $can_click ? esc_html__( 'Connecting doesn\'t work?', 'wpzoom-ai-connect' ) : esc_html__( 'How to fix it', 'wpzoom-ai-connect' ); ?></summary>
										<?php WPZOOM_AI_Reach::render(); ?>
									</details>
									<?php endif; ?>
								<?php endif; ?>
								<div class="wzai-card__foot"><?php
									echo esc_html__( 'Free to use, with a daily number of tool calls (each read or change your AI makes is one). A WPZOOM theme license or AI Connect Plus gives more.', 'wpzoom-ai-connect' );
									echo ' <a href="' . esc_url( self::CONNECTOR_ORIGIN . '/plan' ) . '" target="_blank" rel="noopener">' . esc_html__( 'See today\'s usage and the plans', 'wpzoom-ai-connect' ) . '</a>';
								?></div>
							</div>

							<div class="wzai-card <?php echo $connected ? 'wzai-card--active' : ''; ?>">
								<h3 class="wzai-card__title"><span class="wzai-step__num">3</span><?php esc_html_e( 'Say this to your AI', 'wpzoom-ai-connect' ); ?></h3>
								<div class="wzai-card__about">
									<?php if ( $waiting ) : ?>
										<p class="wzai-small"><?php esc_html_e( 'First add WPZOOM to your AI app (steps below). Then try:', 'wpzoom-ai-connect' ); ?></p>
									<?php endif; ?>
									<?php foreach ( $prompts as $prompt ) : ?>
										<?php echo wp_kses( self::prompt_row( $prompt ), self::allowed_html() ); ?>
									<?php endforeach; ?>
								</div>
								<div class="wzai-card__foot"><?php esc_html_e( 'Plain language works. New pages start as drafts, and most changes can be undone.', 'wpzoom-ai-connect' ); ?></div>
							</div>
						</div>

						<div class="wzai-card wzai-card--soft wzai-guide wzai-mt-24" id="wzai-guide">
							<div data-guide="claude">
								<h3 class="wzai-card__title"><?php echo wp_kses( self::logo( 'claude' ), self::allowed_html() ); ?><?php esc_html_e( 'Add WPZOOM to Claude', 'wpzoom-ai-connect' ); ?></h3>
								<p class="wzai-small wzai-mt-8"><?php esc_html_e( 'WPZOOM is in Claude\'s connector directory, so there is no address to paste.', 'wpzoom-ai-connect' ); ?></p>
								<p class="wzai-mt-16"><a class="wzai-btn wzai-btn--primary wzai-btn--lg wzai-btn--logo" href="<?php echo esc_url( self::CLAUDE_DIRECTORY_URL ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::logo( 'claude' ), self::allowed_html() ); ?><?php esc_html_e( 'Add to Claude', 'wpzoom-ai-connect' ); ?></a></p>
								<ol>
									<li><?php esc_html_e( 'Press the button. Claude opens WPZOOM in its directory: press "Connect to Claude" there.', 'wpzoom-ai-connect' ); ?></li>
									<li><?php echo '' !== $account
										? wp_kses( sprintf( /* translators: %s: WPZOOM account email */ __( 'When Claude asks you to sign in to WPZOOM, use %s (we send a code). It does not have to match your Claude login.', 'wpzoom-ai-connect' ), '<strong>' . esc_html( $account ) . '</strong>' ), array( 'strong' => array() ) )
										: esc_html__( 'When Claude asks you to sign in to WPZOOM, use your email (we send a code).', 'wpzoom-ai-connect' ); ?></li>
									<li><?php esc_html_e( 'Come back here and press "Connect this site".', 'wpzoom-ai-connect' ); ?></li>
								</ol>
								<details class="wzai-details wzai-details--inline">
									<summary><?php echo wp_kses( self::icon( 'chevron' ), self::allowed_html() ); ?><?php esc_html_e( 'Add it by address instead', 'wpzoom-ai-connect' ); ?></summary>
									<p class="wzai-small wzai-mt-8"><?php esc_html_e( 'Do this if your Claude does not show the directory listing, for example in a workspace where an admin limits which connectors can be added.', 'wpzoom-ai-connect' ); ?></p>
									<ol>
										<li><?php printf( /* translators: %s: link */ esc_html__( 'Open %s and choose "Add custom connector".', 'wpzoom-ai-connect' ), '<a href="https://claude.ai/new#customize/connectors/yours" target="_blank" rel="noopener">claude.ai → Customize → Connectors</a>' ); ?></li>
										<li><?php esc_html_e( 'Name it WPZOOM and paste this address:', 'wpzoom-ai-connect' ); ?> <?php echo wp_kses( self::copy_field( self::CONNECTOR_URL ), self::allowed_html() ); ?></li>
										<li><?php echo '' !== $account
											? wp_kses( sprintf( /* translators: %s: WPZOOM account email */ __( 'Press Connect and sign in to WPZOOM with %s (we send a code). It does not have to match your Claude login.', 'wpzoom-ai-connect' ), '<strong>' . esc_html( $account ) . '</strong>' ), array( 'strong' => array() ) )
											: esc_html__( 'Press Connect. Claude asks you to sign in with your email (we send a code).', 'wpzoom-ai-connect' ); ?></li>
									</ol>
								</details>
							</div>
							<div data-guide="chatgpt" hidden>
								<h3 class="wzai-card__title"><?php echo wp_kses( self::logo( 'chatgpt' ), self::allowed_html() ); ?><?php esc_html_e( 'Add WPZOOM to ChatGPT', 'wpzoom-ai-connect' ); ?></h3>
								<p class="wzai-small wzai-mt-8"><?php esc_html_e( 'WPZOOM is in ChatGPT\'s plugin directory, so there is no address to paste. If your ChatGPT plan has no plugins, use Claude, where WPZOOM works on the free plan.', 'wpzoom-ai-connect' ); ?></p>
								<p class="wzai-mt-16"><a class="wzai-btn wzai-btn--primary wzai-btn--lg wzai-btn--logo" href="<?php echo esc_url( self::CHATGPT_PLUGIN_URL ); ?>" target="_blank" rel="noopener"><?php echo wp_kses( self::logo( 'chatgpt' ), self::allowed_html() ); ?><?php esc_html_e( 'Add to ChatGPT', 'wpzoom-ai-connect' ); ?></a></p>
								<ol>
									<li><?php esc_html_e( 'Press the button. ChatGPT opens the WPZOOM plugin: press "Install plugin" there.', 'wpzoom-ai-connect' ); ?></li>
									<li><?php echo '' !== $account
										? wp_kses( sprintf( /* translators: %s: WPZOOM account email */ __( 'When ChatGPT asks you to sign in to WPZOOM, use %s (we send a code). It does not have to match your ChatGPT login.', 'wpzoom-ai-connect' ), '<strong>' . esc_html( $account ) . '</strong>' ), array( 'strong' => array() ) )
										: esc_html__( 'When ChatGPT asks you to sign in to WPZOOM, use your email (we send a code).', 'wpzoom-ai-connect' ); ?></li>
									<li><?php esc_html_e( 'Come back here and press "Connect this site". In a chat, type @WPZOOM to use it.', 'wpzoom-ai-connect' ); ?></li>
								</ol>
								<details class="wzai-details wzai-details--inline">
									<summary><?php echo wp_kses( self::icon( 'chevron' ), self::allowed_html() ); ?><?php esc_html_e( 'Add it by address instead', 'wpzoom-ai-connect' ); ?></summary>
									<p class="wzai-small wzai-mt-8"><?php esc_html_e( 'Do this when other plugins on your site give AI their own tools, as some SEO and code-snippet plugins do: the directory version has a fixed set of tools and leaves those out. It works on paid ChatGPT plans; in a Business or Enterprise workspace an admin may have to allow custom MCP servers first.', 'wpzoom-ai-connect' ); ?></p>
									<ol>
										<li><?php printf( /* translators: %s: link */ esc_html__( 'Open %s (or Plugins in the ChatGPT sidebar), press the + button and choose "Add custom MCP server".', 'wpzoom-ai-connect' ), '<a href="https://chatgpt.com/settings/plugins-settings" target="_blank" rel="noopener">ChatGPT → Settings → Plugins</a>' ); ?></li>
										<li><?php esc_html_e( 'Name it WPZOOM. Under Connection, paste this address:', 'wpzoom-ai-connect' ); ?> <?php echo wp_kses( self::copy_field( self::CONNECTOR_URL ), self::allowed_html() ); ?></li>
										<li><?php echo '' !== $account
											? wp_kses( sprintf( /* translators: %s: WPZOOM account email */ __( 'Choose OAuth for authentication, tick "I understand and want to continue", then press "Create as a plugin" and sign in to WPZOOM with %s (we send a code). It does not have to match your ChatGPT login.', 'wpzoom-ai-connect' ), '<strong>' . esc_html( $account ) . '</strong>' ), array( 'strong' => array() ) )
											: esc_html__( 'Choose OAuth for authentication, tick "I understand and want to continue", then press "Create as a plugin" and sign in with your email (we send a code).', 'wpzoom-ai-connect' ); ?></li>
									</ol>
								</details>
							</div>
							<div data-guide="other" hidden>
								<h3 class="wzai-card__title"><?php echo wp_kses( self::icon( 'terminal' ), self::allowed_html() ); ?><?php esc_html_e( 'Add WPZOOM to Cursor, Claude Code or any MCP app', 'wpzoom-ai-connect' ); ?></h3>
								<ol>
									<li><?php esc_html_e( 'Claude Code, in a terminal:', 'wpzoom-ai-connect' ); ?> <?php echo wp_kses( self::copy_field( 'claude mcp add --transport http wpzoom ' . self::CONNECTOR_URL ), self::allowed_html() ); ?></li>
									<li><?php esc_html_e( 'Cursor and others: add a server named WPZOOM with this address (Streamable HTTP, OAuth):', 'wpzoom-ai-connect' ); ?> <?php echo wp_kses( self::copy_field( self::CONNECTOR_URL ), self::allowed_html() ); ?></li>
									<li><?php esc_html_e( 'Sign in with your email when the app opens the browser, then come back here and press "Connect this site".', 'wpzoom-ai-connect' ); ?></li>
								</ol>
							</div>
						</div>
					</section>
					<?php endif; ?>

					<?php if ( 'can' === $tab ) : ?>
					<?php if ( $connected && ! $waiting ) : // first the AI app; these pages mean little before it works ?>
					<!-- The account's pages for this site -->
					<section class="wzai-section wzai-section--first" id="wzai-online">
						<div class="wzai-section__head">
							<h2><?php esc_html_e( 'Your site online', 'wpzoom-ai-connect' ); ?></h2>
							<p><?php
								echo '' !== $account
									? sprintf( /* translators: %s: WPZOOM account email */ esc_html__( 'On mcp.wpzoom.com, signed in as %s.', 'wpzoom-ai-connect' ), '<strong>' . esc_html( $account ) . '</strong>' )
									: esc_html__( 'On mcp.wpzoom.com, with the email you connected this site with.', 'wpzoom-ai-connect' );
							?></p>
						</div>
						<div class="wzai-grid wzai-grid--4">
							<?php
							self::card( 'search', __( 'SEO', 'wpzoom-ai-connect' ),
								__( 'What people search on Google to find you, which pages are slipping, and what to fix first.', 'wpzoom-ai-connect' ),
								array( array( __( 'Open SEO', 'wpzoom-ai-connect' ), self::account_url( 'seo' ), true, true ), array( __( 'How it works', 'wpzoom-ai-connect' ), WPZOOM_AI_SEO_Page::url() ) ), '',
								' <span class="wzai-badge wzai-badge--off">' . esc_html__( 'Beta', 'wpzoom-ai-connect' ) . '</span>' );
							self::card( 'code', __( 'Vibe-code', 'wpzoom-ai-connect' ),
								__( 'Describe a small feature and AI writes it for this site. Nothing runs until you switch it on. Your first three features are free.', 'wpzoom-ai-connect' ),
								array( array( __( 'Build a feature', 'wpzoom-ai-connect' ), self::account_url( 'features' ), false, true ), array( is_plugin_active( WPZOOM_AI_Addon::FILE ) ? __( 'Your features', 'wpzoom-ai-connect' ) : __( 'How it works', 'wpzoom-ai-connect' ), WPZOOM_AI_Vibe_Code::url() ) ) );
							self::card( 'report', __( 'Site report', 'wpzoom-ai-connect' ),
								__( 'Design, content, accessibility, phone and errors on your pages, each with a grade.', 'wpzoom-ai-connect' ),
								array( array( __( 'Open the report', 'wpzoom-ai-connect' ), self::account_url( 'report' ), false, true ) ) );
							self::card( 'history', __( 'Activity', 'wpzoom-ai-connect' ),
								__( 'What your AI changed in the last 30 days, with an Undo button.', 'wpzoom-ai-connect' ),
								array( array( __( 'See the changes', 'wpzoom-ai-connect' ), self::account_url( 'activity' ), false, true ) ) );
							?>
						</div>
					</section>
					<?php endif; ?>

					<!-- What your AI can do -->
					<section class="wzai-section<?php echo $connected && ! $waiting ? '' : ' wzai-section--first'; ?>" id="wzai-can">
						<div class="wzai-section__head"><h2><?php esc_html_e( 'What your AI can do on this site', 'wpzoom-ai-connect' ); ?></h2></div>
						<?php if ( self::has_shop() && self::shop_has_tools() ) { self::render_shop_card(); } ?>
						<div class="wzai-grid wzai-grid--3">
							<?php
							if ( $s['theme_ok'] ) {
								self::card( 'palette', __( 'Theme and design', 'wpzoom-ai-connect' ),
									sprintf( /* translators: %d: count */ _n( '%d theme setting it can read and change: colors, palettes, fonts, header and footer layouts.', '%d theme settings it can read and change: colors, palettes, fonts, header and footer layouts.', $s['settings_total'], 'wpzoom-ai-connect' ), $s['settings_total'] ),
									array( array( __( 'Open Customizer', 'wpzoom-ai-connect' ), admin_url( 'customize.php' ) ) ), '', '',
									__( 'Make the header dark and use a serif font for headings', 'wpzoom-ai-connect' ) );
							} else {
								self::card( 'palette', __( 'Theme and design', 'wpzoom-ai-connect' ),
									__( 'Theme settings work with WPZOOM themes. With another theme, your AI can still build pages, forms and checkups.', 'wpzoom-ai-connect' ),
									array( array( __( 'Browse WPZOOM themes', 'wpzoom-ai-connect' ), 'https://www.wpzoom.com/themes/', false, true ) ), 'wzai-card--soft', '',
									__( 'What can you change on this site?', 'wpzoom-ai-connect' ) );
							}
							self::card( 'layout', __( 'Pages and sections', 'wpzoom-ai-connect' ),
								$s['patterns']
									? sprintf( /* translators: %d: count */ _n( '%d ready-made section it can drop into any page: hero, services, pricing, team, FAQ, contact.', '%d ready-made sections it can drop into any page: hero, services, pricing, team, FAQ, contact.', $s['patterns'], 'wpzoom-ai-connect' ), $s['patterns'] )
									: __( 'It can create and edit pages, and drop 100+ ready-made design sections from the WPZOOM catalog into any page: hero, services, pricing, team, FAQ, contact.', 'wpzoom-ai-connect' ),
								array( array( __( 'View pages', 'wpzoom-ai-connect' ), admin_url( 'edit.php?post_type=page' ) ) ), '', '',
								__( 'Add a Services page with a hero, three services and a FAQ', 'wpzoom-ai-connect' ) );
							if ( $s['premium_demos'] ) {
								self::card( 'wand', __( 'Demo importer', 'wpzoom-ai-connect' ),
									__( 'Inspiro Premium installs its demos from the theme\'s own importer. Pick one there, then ask your AI to adapt the pages to your business.', 'wpzoom-ai-connect' ),
									array( array( __( 'Open demo importer', 'wpzoom-ai-connect' ), admin_url( 'admin.php?page=wpzoom_demo_importer' ) ) ), '', '',
									__( 'Rewrite the homepage for my bakery in Amsterdam', 'wpzoom-ai-connect' ) );
							} elseif ( $s['starter'] ) {
								self::card( 'wand', __( 'Starter sites', 'wpzoom-ai-connect' ),
									$s['imported']
										? sprintf( /* translators: %s: demo id */ __( 'You imported "%s". Ask your AI to adapt its pages to your business.', 'wpzoom-ai-connect' ), $s['imported'] )
										: sprintf( /* translators: %d: count */ _n( '%d complete demo to import here; then ask your AI to adapt it to your business.', '%d complete demos to import here; then ask your AI to adapt one to your business.', $s['demos'], 'wpzoom-ai-connect' ), $s['demos'] ),
									$starter_url ? array( array( __( 'Browse starter sites', 'wpzoom-ai-connect' ), $starter_url ) ) : array(), '', '',
									$s['imported'] ? __( 'Rewrite the homepage for my bakery in Amsterdam', 'wpzoom-ai-connect' ) : __( 'Which starter site fits a photography studio?', 'wpzoom-ai-connect' ) );
							} else {
								self::card( 'wand', __( 'Starter sites', 'wpzoom-ai-connect' ),
									__( 'Install the free Inspiro Starter Sites plugin to import a complete demo, then ask your AI to adapt it to your business.', 'wpzoom-ai-connect' ),
									array( array( __( 'Install plugin', 'wpzoom-ai-connect' ), admin_url( 'plugin-install.php?s=inspiro%20starter%20sites&tab=search&type=term' ) ) ), 'wzai-card--soft', '',
									__( 'Rewrite my homepage for a yoga studio in Lisbon', 'wpzoom-ai-connect' ) );
							}
							self::card( 'form', __( 'Forms, portfolio, recipes', 'wpzoom-ai-connect' ),
								$kinds
									? sprintf( /* translators: %s: list of content types */ __( 'Ready on this site: %s. Describe what you need and it builds it.', 'wpzoom-ai-connect' ), implode( ', ', array_map( static function ( $k ) use ( $kind_label ) { return $kind_label[ $k ]; }, $kinds ) ) )
									: __( 'Add WPZOOM Forms, Portfolio or Recipe Card and your AI can create them by description.', 'wpzoom-ai-connect' ),
								$kinds ? array() : array( array( __( 'Get the plugins', 'wpzoom-ai-connect' ), self::tab_url( 'can', 'wzai-more' ) ) ), $kinds ? '' : 'wzai-card--soft', '',
								in_array( 'forms', $kinds, true ) ? __( 'Add a booking request form to the Contact page', 'wpzoom-ai-connect' )
									: ( in_array( 'portfolio', $kinds, true ) ? __( 'Add a portfolio item for my latest project', 'wpzoom-ai-connect' )
									: ( in_array( 'recipes', $kinds, true ) ? __( 'Turn my latest post into a recipe card', 'wpzoom-ai-connect' )
									: __( 'Add a contact section to my homepage', 'wpzoom-ai-connect' ) ) ) );
							self::card( 'shield', __( 'Checkups', 'wpzoom-ai-connect' ),
								$s['diagnosis']['summary']['verdict'] ? $s['diagnosis']['summary']['verdict'] . ' ' . __( 'License, HTTPS, permalinks, front page, slideshow and menus are checked.', 'wpzoom-ai-connect' ) : __( 'Ask your AI for a checkup of license, HTTPS, permalinks, front page and menus.', 'wpzoom-ai-connect' ),
								array( array( $warnings ? __( 'See what to fix', 'wpzoom-ai-connect' ) : __( 'See the checkup', 'wpzoom-ai-connect' ), self::tab_url( 'checkup' ) ) ),
								'wzai-card--soft',
								$warnings ? ' <span class="wzai-badge wzai-badge--warn">' . esc_html( sprintf( /* translators: %d: count */ _n( '%d to fix', '%d to fix', count( $warnings ), 'wpzoom-ai-connect' ), count( $warnings ) ) ) . '</span>' : ' <span class="wzai-badge wzai-badge--ok">' . esc_html__( 'All good', 'wpzoom-ai-connect' ) . '</span>',
								__( 'Run a checkup of my site and fix what you can', 'wpzoom-ai-connect' ) );
							self::card( 'lock', __( 'Safe by design', 'wpzoom-ai-connect' ),
								__( 'Your AI works as the WordPress user who connected, most of its changes can be undone for 30 days, and it loses access the moment you disconnect.', 'wpzoom-ai-connect' ),
								array( array( __( 'Your WPZOOM AI account', 'wpzoom-ai-connect' ), self::account_url( 'sites' ), false, true ) ), 'wzai-card--soft', '',
								__( 'Show me what you changed this week and undo the last change', 'wpzoom-ai-connect' ) );
							?>
						</div>
					</section>

					<section class="wzai-section" id="wzai-more">
						<div class="wzai-section__head">
							<h2><?php esc_html_e( 'Give your AI more to work with', 'wpzoom-ai-connect' ); ?></h2>
							<p><?php esc_html_e( 'The WPZOOM theme and free plugins your AI can use through AI Connect.', 'wpzoom-ai-connect' ); ?></p>
						</div>
						<div class="wzai-grid wzai-grid--3">
							<?php
							$inspiro = self::inspiro_card();
							self::card(
								'palette',
								__( 'Inspiro Premium theme', 'wpzoom-ai-connect' ),
								$inspiro['about'],
								array_values( array_filter( array( $inspiro['action'], $inspiro['demos'] ) ) ),
								$inspiro['active'] ? '' : 'wzai-card--soft',
								$inspiro['active'] ? ' <span class="wzai-badge wzai-badge--ok">' . esc_html__( 'Active', 'wpzoom-ai-connect' ) . '</span>' : '',
								__( 'Make the header dark and use a serif font for headings', 'wpzoom-ai-connect' )
							);
							foreach ( self::more_plugins() as $item ) {
								self::card(
									$item['icon'],
									$item['name'],
									$item['about'],
									$item['action'] ? array( $item['action'] ) : array(),
									'active' === $item['state'] ? '' : 'wzai-card--soft',
									'active' === $item['state'] ? ' <span class="wzai-badge wzai-badge--ok">' . esc_html__( 'Active', 'wpzoom-ai-connect' ) . '</span>' : '',
									$item['prompt']
								);
							}
							?>
						</div>
					</section>
					<?php endif; ?>

					<?php if ( 'checkup' === $tab ) : ?>
						<?php
						$order  = array( 'warn' => 0, 'info' => 1, 'ok' => 2 );
						$checks = $s['diagnosis']['checks'];
						usort( $checks, static function ( $a, $b ) use ( $order ) { return ( $order[ $a['status'] ] ?? 1 ) <=> ( $order[ $b['status'] ] ?? 1 ); } );
						?>
						<?php if ( $connected ) : ?>
						<section class="wzai-section wzai-section--first" id="wzai-report">
							<div class="wzai-section__head">
								<h2><?php esc_html_e( 'Site report', 'wpzoom-ai-connect' ); ?></h2>
								<p><?php esc_html_e( 'WPZOOM also opens your home page in a real browser, on a computer and a phone, and grades design, content, search, accessibility, phone and errors. Each finding says what to tell your AI to fix it.', 'wpzoom-ai-connect' ); ?></p>
							</div>
							<div class="wzai-card__actions"><a class="wzai-btn wzai-btn--primary" href="<?php echo esc_url( $s['report_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See your site report', 'wpzoom-ai-connect' ); ?> &nearr;</a></div>
							<div class="wzai-card__foot"><?php esc_html_e( 'It opens in your WPZOOM AI account. Sign in with the email you connected this site with.', 'wpzoom-ai-connect' ); ?></div>
						</section>
						<?php endif; ?>
						<section class="wzai-section<?php echo $connected ? '' : ' wzai-section--first'; ?>" id="wzai-checkups">
							<div class="wzai-section__head">
								<h2><?php echo esc_html( $warnings ? __( 'Worth fixing', 'wpzoom-ai-connect' ) : __( 'All good', 'wpzoom-ai-connect' ) ); ?></h2>
								<p><?php echo esc_html( $warnings ? __( 'Your AI can do most of these: say "run a checkup and fix what you can".', 'wpzoom-ai-connect' ) : __( 'Nothing to fix on this site right now. Your AI runs the same checkup when you ask for one.', 'wpzoom-ai-connect' ) ); ?></p>
							</div>
							<?php foreach ( $checks as $check ) : ?>
								<?php $status = in_array( $check['status'], array( 'ok', 'warn' ), true ) ? $check['status'] : 'info'; ?>
								<div class="wzai-check wzai-check--<?php echo esc_attr( $status ); ?>">
									<span class="wzai-check__icon"><?php echo wp_kses( self::icon( 'ok' === $status ? 'check' : $status ), self::allowed_html() ); ?></span>
									<div>
										<div class="wzai-check__title"><?php echo esc_html( $check['title'] ); ?></div>
										<?php if ( ! empty( $check['detail'] ) ) : ?><div class="wzai-check__detail"><?php echo esc_html( $check['detail'] ); ?></div><?php endif; ?>
										<?php if ( 'warn' === $status && ! empty( $check['fix'] ) ) : ?><div class="wzai-check__fix"><?php echo esc_html( $check['fix'] ); ?></div><?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</section>
					<?php endif; ?>

					<?php if ( 'settings' === $tab ) : ?>
						<?php
						// Linked from the Sites page on mcp.wpzoom.com ("Turn on in WordPress"): the one question, ready to answer.
						$ask_updates = isset( $_GET['wzai_ask'] ) && 'updates' === sanitize_key( wp_unslash( $_GET['wzai_ask'] ) ) && ( current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						?>
						<?php if ( $ask_updates && ! WPZOOM_AI_Updates::allowed_for_connection() ) : ?>
							<section class="wzai-section wzai-section--first wzai-ask" id="wzai-ask-updates">
								<div class="wzai-section__head">
									<h2><?php esc_html_e( 'Let your AI install updates on this site?', 'wpzoom-ai-connect' ); ?></h2>
									<p><?php esc_html_e( 'Your AI and the Update safely button on mcp.wpzoom.com can then install theme and plugin updates here, one at a time. After each update the homepage is checked, and an update that breaks the site is put back. WordPress itself stays for you to update. You can switch this off below at any time.', 'wpzoom-ai-connect' ); ?></p>
								</div>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'wpzoom_ai_updates_setting' ); ?>
									<input type="hidden" name="action" value="wpzoom_ai_updates_setting">
									<input type="hidden" name="allow_updates" value="1">
									<input type="hidden" name="back_to_sites" value="1">
									<button type="submit" class="wzai-btn wzai-btn--primary"><?php esc_html_e( 'Turn on and go back', 'wpzoom-ai-connect' ); ?></button>
									<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'settings' ) ); ?>"><?php esc_html_e( 'Not now', 'wpzoom-ai-connect' ); ?></a>
								</form>
							</section>
						<?php elseif ( $ask_updates ) : ?>
							<?php self::notice( 'ok', esc_html__( 'Your AI may already install updates on this site.', 'wpzoom-ai-connect' ) . ' <a href="' . esc_url( self::CONNECTOR_ORIGIN . '/sites' ) . '">' . esc_html__( 'Back to your sites', 'wpzoom-ai-connect' ) . '</a>' ); ?>
						<?php endif; ?>
						<?php
						// The same for turning plugins off, linked from the security risks on a site's page and from the AI's answer.
						$ask_switch = isset( $_GET['wzai_ask'] ) && 'switch' === sanitize_key( wp_unslash( $_GET['wzai_ask'] ) ) && current_user_can( 'activate_plugins' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						?>
						<?php if ( $ask_switch && ! WPZOOM_AI_Plugin_Switch::allowed_for_connection() ) : ?>
							<section class="wzai-section wzai-section--first wzai-ask" id="wzai-ask-switch">
								<div class="wzai-section__head">
									<h2><?php esc_html_e( 'Let your AI turn plugins off on this site?', 'wpzoom-ai-connect' ); ?></h2>
									<p><?php esc_html_e( 'You can then turn a plugin off from mcp.wpzoom.com or by asking your AI, for example one with a security hole. The homepage is checked afterwards, and a plugin the site needs is turned on again. Nothing is deleted. You can switch this off below at any time.', 'wpzoom-ai-connect' ); ?></p>
								</div>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'wpzoom_ai_switch_setting' ); ?>
									<input type="hidden" name="action" value="wpzoom_ai_switch_setting">
									<input type="hidden" name="allow_switch" value="1">
									<input type="hidden" name="back_to_sites" value="1">
									<button type="submit" class="wzai-btn wzai-btn--primary"><?php esc_html_e( 'Turn on and go back', 'wpzoom-ai-connect' ); ?></button>
									<a class="wzai-btn wzai-btn--secondary" href="<?php echo esc_url( self::tab_url( 'settings' ) ); ?>"><?php esc_html_e( 'Not now', 'wpzoom-ai-connect' ); ?></a>
								</form>
							</section>
						<?php elseif ( $ask_switch ) : ?>
							<?php self::notice( 'ok', esc_html__( 'Your AI may already turn plugins off on this site.', 'wpzoom-ai-connect' ) . ' <a href="' . esc_url( self::CONNECTOR_ORIGIN . '/sites' ) . '">' . esc_html__( 'Back to your sites', 'wpzoom-ai-connect' ) . '</a>' ); ?>
						<?php endif; ?>
						<?php
						$first_taken = $ask_updates && ! WPZOOM_AI_Updates::allowed_for_connection();
						$shop_types  = self::has_shop() ? array_values( array_filter( $post_types, static function ( $choice ) { return in_array( $choice['type'], WPZOOM_AI_Post_Types::SHOP_TYPES, true ); } ) ) : array();
						if ( $shop_types ) {
							$post_types = array_values( array_filter( $post_types, static function ( $choice ) { return ! in_array( $choice['type'], WPZOOM_AI_Post_Types::SHOP_TYPES, true ); } ) );
							self::render_shop_settings( $shop_types, ! $first_taken );
							$first_taken = true;
						}
						?>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<section class="wzai-section<?php echo $first_taken ? '' : ' wzai-section--first'; ?>" id="wzai-limits">
							<div class="wzai-section__head">
								<h2><?php esc_html_e( 'What your AI may change', 'wpzoom-ai-connect' ); ?></h2>
								<p><?php esc_html_e( 'Untick what it should leave alone. It can still read it. WordPress Settings, users, and deleting pages or posts for good are always off limits.', 'wpzoom-ai-connect' ); ?></p>
							</div>
							<div class="wzai-settings">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'wpzoom_ai_limits' ); ?>
								<input type="hidden" name="action" value="wpzoom_ai_limits">
								<?php
								foreach ( array(
									'design'   => array( __( 'Design and theme settings', 'wpzoom-ai-connect' ), __( 'Colors, fonts, header, theme options and templates.', 'wpzoom-ai-connect' ) ),
									'menus'    => array( __( 'Menus', 'wpzoom-ai-connect' ), __( 'Adding, renaming and removing menu links.', 'wpzoom-ai-connect' ) ),
									'identity' => array( __( 'Site title and tagline', 'wpzoom-ai-connect' ), __( 'Shown on every page and in search results.', 'wpzoom-ai-connect' ) ),
									'trash'    => array( __( 'Deleting', 'wpzoom-ai-connect' ), __( 'Moving pages and posts to the trash, and deleting media files and categories. Switched off, your AI can\'t undo a page or upload it added either.', 'wpzoom-ai-connect' ) ),
								) as $area => $words ) :
									?>
									<label class="wzai-setting"><input type="checkbox" name="areas[]" value="<?php echo esc_attr( $area ); ?>" <?php checked( WPZOOM_AI_Limits::may( $area ) ); ?> onchange="this.form.submit()"> <span><strong><?php echo esc_html( $words[0] ); ?></strong><span class="wzai-muted"><?php echo esc_html( $words[1] ); ?></span></span></label>
									<?php if ( 'design' === $area ) : ?>
										<?php // Saved by its own form below, shown here because it needs design to be on. ?>
										<label class="wzai-setting" id="wzai-css"><input type="checkbox" form="wzai-css-form" name="allow_css" value="1" <?php checked( WPZOOM_AI_CSS::allowed_for_connection() && WPZOOM_AI_Limits::may( 'design' ) ); ?> <?php disabled( ! WPZOOM_AI_Limits::may( 'design' ) ); ?> onchange="this.form.submit()"> <span><strong><?php esc_html_e( 'Additional CSS', 'wpzoom-ai-connect' ); ?></strong><span class="wzai-muted"><?php echo esc_html( WPZOOM_AI_Limits::may( 'design' ) ? __( 'For design changes the theme settings cannot make. Each change is labelled and saved as a revision you can restore in the Customizer.', 'wpzoom-ai-connect' ) : __( 'Off while design changes are off.', 'wpzoom-ai-connect' ) ); ?></span></span></label>
									<?php endif; ?>
								<?php endforeach; ?>
								<noscript><button type="submit" class="wzai-btn wzai-btn--secondary wzai-btn--sm"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button></noscript>
							</form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wzai-css-form">
								<?php wp_nonce_field( 'wpzoom_ai_css_setting' ); ?>
								<input type="hidden" name="action" value="wpzoom_ai_css_setting">
								<noscript><button type="submit" class="wzai-btn wzai-btn--secondary wzai-btn--sm"><?php esc_html_e( 'Save Additional CSS', 'wpzoom-ai-connect' ); ?></button></noscript>
							</form>
							<?php if ( current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wzai-updates">
									<?php wp_nonce_field( 'wpzoom_ai_updates_setting' ); ?>
									<input type="hidden" name="action" value="wpzoom_ai_updates_setting">
									<label class="wzai-setting"><input type="checkbox" name="allow_updates" value="1" <?php checked( WPZOOM_AI_Updates::allowed_for_connection() ); ?> onchange="this.form.submit()"> <span><strong><?php esc_html_e( 'Let your AI install updates', 'wpzoom-ai-connect' ); ?></strong><span class="wzai-muted"><?php esc_html_e( 'Theme and plugin updates only, one at a time after you confirm. Your AI checks the homepage after each update and puts the previous version back if the update broke the site. WordPress itself is still updated by you in Dashboard → Updates.', 'wpzoom-ai-connect' ); ?></span></span></label>
									<noscript><button type="submit" class="wzai-btn wzai-btn--secondary wzai-btn--sm"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button></noscript>
								</form>
							<?php endif; ?>
							<?php if ( current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wzai-installs">
									<?php wp_nonce_field( 'wpzoom_ai_installs_setting' ); ?>
									<input type="hidden" name="action" value="wpzoom_ai_installs_setting">
									<label class="wzai-setting"><input type="checkbox" name="allow_installs" value="1" <?php checked( WPZOOM_AI_Installs::allowed_for_connection() ); ?> onchange="this.form.submit()"> <span><strong><?php esc_html_e( 'Let your AI install plugins', 'wpzoom-ai-connect' ); ?></strong><span class="wzai-muted"><?php esc_html_e( 'Only from WordPress.org, one at a time after you confirm. Your AI checks the homepage afterwards and deactivates a plugin that breaks it. It cannot install plugins that run code or manage files, and it never deletes anything.', 'wpzoom-ai-connect' ); ?></span></span></label>
									<noscript><button type="submit" class="wzai-btn wzai-btn--secondary wzai-btn--sm"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button></noscript>
								</form>
							<?php endif; ?>
							<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wzai-switch">
									<?php wp_nonce_field( 'wpzoom_ai_switch_setting' ); ?>
									<input type="hidden" name="action" value="wpzoom_ai_switch_setting">
									<label class="wzai-setting"><input type="checkbox" name="allow_switch" value="1" <?php checked( WPZOOM_AI_Plugin_Switch::allowed_for_connection() ); ?> onchange="this.form.submit()"> <span><strong><?php esc_html_e( 'Let your AI turn plugins off', 'wpzoom-ai-connect' ); ?></strong><span class="wzai-muted"><?php esc_html_e( 'One at a time after you confirm, for example a plugin with a security hole. Your AI checks the homepage afterwards and turns the plugin on again if the site needs it. The plugin keeps its files and settings. Security, login and activity log plugins stay with you.', 'wpzoom-ai-connect' ); ?></span></span></label>
									<noscript><button type="submit" class="wzai-btn wzai-btn--secondary wzai-btn--sm"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button></noscript>
								</form>
							<?php endif; ?>
							</div>
						</section>

						<section class="wzai-section" id="wzai-protected">
							<div class="wzai-section__head">
								<h2><?php esc_html_e( 'Protected pages', 'wpzoom-ai-connect' ); ?></h2>
								<p><?php esc_html_e( 'Your AI can read these pages and posts, but not change, unpublish or trash them. Changes to the site\'s design can still show on them.', 'wpzoom-ai-connect' ); ?></p>
							</div>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wzai-protect>
								<?php wp_nonce_field( 'wpzoom_ai_protected' ); ?>
								<input type="hidden" name="action" value="wpzoom_ai_protected">
								<ul class="wzai-protect__list" data-wzai-protect-list>
									<?php foreach ( WPZOOM_AI_Limits::protected_ids() as $id ) : ?>
										<?php
										$protected_post = get_post( $id );
										if ( ! $protected_post ) {
											continue;
										}
										$row = WPZOOM_AI_Limits::row( $protected_post );
										?>
										<li><input type="hidden" name="protected[]" value="<?php echo (int) $row['id']; ?>"><span><strong><?php echo esc_html( $row['title'] ); ?></strong> <span class="wzai-muted"><?php echo esc_html( $row['type'] ); ?></span></span><button type="button" class="wzai-btn wzai-btn--ghost wzai-btn--sm" data-wzai-unprotect><?php esc_html_e( 'Remove', 'wpzoom-ai-connect' ); ?></button></li>
									<?php endforeach; ?>
								</ul>
								<div class="wzai-protect__find">
									<label for="wzai-protect-search"><?php esc_html_e( 'Add a page or post', 'wpzoom-ai-connect' ); ?></label>
									<input type="search" id="wzai-protect-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Type part of its title', 'wpzoom-ai-connect' ); ?>" data-wzai-protect-search>
									<ul class="wzai-protect__found" data-wzai-protect-found aria-live="polite" hidden></ul>
								</div>
								<div class="wzai-card__actions wzai-mt-16"><button type="submit" class="wzai-btn wzai-btn--primary" data-wzai-protect-save><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button> <span class="wzai-muted" data-wzai-protect-note hidden><?php esc_html_e( 'Not saved yet', 'wpzoom-ai-connect' ); ?></span></div>
							</form>
						</section>
					<?php endif; ?>

					<?php if ( $post_types ) : ?>
						<section class="wzai-section" id="<?php echo $shop_types && in_array( self::asked_type(), WPZOOM_AI_Post_Types::SHOP_TYPES, true ) ? 'wzai-content-types' : 'wzai-post-types'; ?>">
							<?php self::render_ask_type( $post_types ); ?>
							<div class="wzai-section__head">
								<h2><?php esc_html_e( 'Content your AI can use', 'wpzoom-ai-connect' ); ?></h2>
								<p><?php esc_html_e( 'Choose what your AI may do with each type of content. Types added by plugins stay closed until you open them, because some hold private data such as form entries.', 'wpzoom-ai-connect' ); ?></p>
							</div>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'wpzoom_ai_post_types' ); ?>
								<input type="hidden" name="action" value="wpzoom_ai_post_types">
							<div class="wzai-types">
								<?php foreach ( $post_types as $choice ) : ?>
									<?php $field = 'wzai-type-' . sanitize_html_class( $choice['type'] ); ?>
									<div class="wzai-types__row">
										<label for="<?php echo esc_attr( $field ); ?>"><strong><?php echo esc_html( $choice['label'] ); ?></strong> <code><?php echo esc_html( $choice['type'] ); ?></code></label>
										<?php if ( $choice['available'] ) : ?>
											<?php self::type_select( $choice, $field ); ?>
										<?php else : ?>
											<span class="wzai-types__note"><?php esc_html_e( 'Not available: this type is closed to the WordPress REST API', 'wpzoom-ai-connect' ); ?></span>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
								<div class="wzai-card__actions wzai-mt-16"><button type="submit" class="wzai-btn wzai-btn--primary"><?php esc_html_e( 'Save', 'wpzoom-ai-connect' ); ?></button></div>
								<div class="wzai-card__foot"><?php esc_html_e( 'Published pages your visitors can see stay public, so your AI can still view those like any visitor.', 'wpzoom-ai-connect' ); ?></div>
							</form>
						</section>
					<?php endif; ?>

						<section class="wzai-section">
							<?php self::render_access(); ?>
						</section>
					<?php endif; ?>

					<?php if ( 'developers' === $tab ) : ?>
					<section class="wzai-section wzai-section--first" id="wzai-dev">
							<div class="wzai-section__head">
								<h2><?php esc_html_e( 'For developers', 'wpzoom-ai-connect' ); ?></h2>
								<p><?php esc_html_e( 'Endpoints, the abilities this site offers your AI, and other MCP plugins.', 'wpzoom-ai-connect' ); ?></p>
							</div>
							<table class="wzai-table">
								<tbody>
								<tr><th><?php esc_html_e( 'Connector', 'wpzoom-ai-connect' ); ?></th><td><code><?php echo esc_html( self::CONNECTOR_URL ); ?></code> <span class="wzai-muted"><?php esc_html_e( 'Streamable HTTP, OAuth 2.1, hosted by WPZOOM', 'wpzoom-ai-connect' ); ?></span></td></tr>
								<tr><th><?php esc_html_e( 'Site REST', 'wpzoom-ai-connect' ); ?></th><td><code><?php echo esc_html( rest_url( 'wp-abilities/v1/abilities' ) ); ?></code> <span class="wzai-muted"><?php esc_html_e( 'Abilities API, application-password auth', 'wpzoom-ai-connect' ); ?></span></td></tr>
								<tr><th><?php esc_html_e( 'Theme', 'wpzoom-ai-connect' ); ?></th><td><?php echo esc_html( $theme_name . ' ' . $s['theme']->get( 'Version' ) ); ?> <span class="wzai-muted"><?php echo esc_html( $s['theme_ok'] ? __( 'Customizer catalog available', 'wpzoom-ai-connect' ) : __( 'no WPZOOM Customizer catalog; theme-setting abilities are off', 'wpzoom-ai-connect' ) ); ?></span></td></tr>
								<tr><th><?php esc_html_e( 'App passwords', 'wpzoom-ai-connect' ); ?></th><td><?php echo esc_html( $s['app_passwords'] ? __( 'Available', 'wpzoom-ai-connect' ) : __( 'Unavailable', 'wpzoom-ai-connect' ) ); ?> · <a href="<?php echo esc_url( admin_url( 'profile.php#application-passwords-section' ) ); ?>"><?php esc_html_e( 'manage on your profile', 'wpzoom-ai-connect' ); ?></a></td></tr>
								<tr><th><?php esc_html_e( 'Other MCP plugins', 'wpzoom-ai-connect' ); ?></th><td><?php echo esc_html( $s['other'] ? implode( ', ', $s['other'] ) : __( 'None detected', 'wpzoom-ai-connect' ) ); ?></td></tr>
								</tbody>
							</table>
							<table class="wzai-table wzai-mt-24">
								<thead><tr><th><?php echo esc_html( sprintf( /* translators: %d: count */ __( 'Abilities (%d)', 'wpzoom-ai-connect' ), count( $s['abilities'] ) ) ); ?></th><th><?php esc_html_e( 'What it does', 'wpzoom-ai-connect' ); ?></th><th><?php esc_html_e( 'Writes', 'wpzoom-ai-connect' ); ?></th></tr></thead>
								<tbody>
								<?php foreach ( $s['abilities'] as $ability ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $ability['label'] ); ?></strong><br><code><?php echo esc_html( $ability['name'] ); ?></code></td>
										<td><?php echo esc_html( $ability['description'] ); ?></td>
										<td><?php echo $ability['readonly'] ? esc_html__( 'No', 'wpzoom-ai-connect' ) : esc_html__( 'Yes', 'wpzoom-ai-connect' ); ?></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
					</section>
					<?php endif; ?>

				</div>
				<?php self::render_feedback(); ?>
		</div>
		<?php
	}

	/** "Share feedback": one question, anonymous unless they want a reply. */
	private static function render_feedback(): void {
		$email = wp_get_current_user()->user_email;
		?>
		<div class="wzai-modal" id="wzai-feedback" hidden>
			<div class="wzai-modal__box" role="dialog" aria-modal="true" aria-labelledby="wzai-feedback-title">
				<form class="wzai-modal__body" data-wzai-feedback-form>
					<h2 id="wzai-feedback-title"><?php esc_html_e( 'What should AI Connect do next?', 'wpzoom-ai-connect' ); ?></h2>
					<p><?php esc_html_e( 'Something your AI couldn\'t do on your site, a tool you\'re missing, or something that got in your way. A sentence or two is enough, and we read every message.', 'wpzoom-ai-connect' ); ?></p>
					<label class="screen-reader-text" for="wzai-feedback-message"><?php esc_html_e( 'Your feedback', 'wpzoom-ai-connect' ); ?></label>
					<textarea id="wzai-feedback-message" name="message" rows="5" maxlength="2000" placeholder="<?php esc_attr_e( 'My AI should be able to…', 'wpzoom-ai-connect' ); ?>"></textarea>
					<label class="wzai-modal__check"><input type="checkbox" name="consent" value="1"> <?php echo wp_kses( sprintf( /* translators: %s: the current user's email */ __( 'You may reply to me at %s', 'wpzoom-ai-connect' ), '<strong>' . esc_html( $email ) . '</strong>' ), array( 'strong' => array() ) ); ?></label>
					<p class="wzai-modal__note"><?php echo wp_kses( self::icon( 'shield-check' ), self::allowed_html() ); ?><span><?php echo esc_html( sprintf( /* translators: %s: plugin version */ __( 'Anonymous unless you tick the box: we receive your message, the plugin version (%s) and your WordPress version, not your site address or email, and we don\'t store IP addresses.', 'wpzoom-ai-connect' ), WPZOOM_AI_CONNECT_VERSION ) ); ?></span></p>
					<p class="wzai-modal__error" role="alert" hidden></p>
				</form>
				<div class="wzai-modal__done" hidden>
					<h2><?php esc_html_e( 'Thank you!', 'wpzoom-ai-connect' ); ?></h2>
					<p><?php esc_html_e( 'Your message reached us. Ideas like yours decide what we build next.', 'wpzoom-ai-connect' ); ?></p>
					<p><a href="<?php echo esc_url( self::ROADMAP_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See what\'s planned and vote for ideas', 'wpzoom-ai-connect' ); ?></a></p>
				</div>
				<div class="wzai-modal__foot">
					<button type="button" class="wzai-btn wzai-btn--ghost" data-wzai-feedback-close><?php esc_html_e( 'Cancel', 'wpzoom-ai-connect' ); ?></button>
					<button type="button" class="wzai-btn wzai-btn--primary" data-wzai-feedback-send disabled><?php esc_html_e( 'Send feedback', 'wpzoom-ai-connect' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}
}
