<?php
/**
 * One admin notice: the review request.
 *
 * Shown once, on the AI Connect screen only, the first time an administrator opens it after an AI app has used the
 * site. Showing it records it as done for that user, so it never comes back, whatever they click. "Leave a review"
 * opens wordpress.org in a new tab; "No thanks" and the close button just hide it.
 *
 * Setup help lives on the AI Connect screen itself (its status, checkup and walkthrough), so there is no notice for it
 * on other screens.
 *
 * Administrators who see AI Connect only (WPZOOM_AI_Access). Each user's choice is kept in their user meta.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The setup-help and review notices shown to administrators in the dashboard.
 */
class WPZOOM_AI_Notices {

	/** When the plugin was activated, or first loaded in wp-admin for sites that had it before (the deactivation survey reads it). */
	const INSTALLED_OPTION = 'wpzoom_ai_connect_installed';
	/** Per user: array( 'review' => 'done' ). Older versions also stored 'setup' and a snooze time; both are ignored. */
	const USER_META = 'wpzoom_ai_connect_notices';
	const ACTION    = 'wpzoom_ai_notice';

	const REVIEW_URL = 'https://wordpress.org/support/plugin/wpzoom-ai-connect/reviews/#new-post';
	const HELP_URL   = 'https://wordpress.org/support/plugin/wpzoom-ai-connect/';

	/** Whether the review request shows on this screen. */
	private static $show = false;

	/**
	 * Hooks the notices into the admin.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'remember_install' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'prepare' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/** Sites that had the plugin before the install date was kept start counting now. */
	public static function remember_install(): void {
		if ( false === get_option( self::INSTALLED_OPTION, false ) ) {
			add_option( self::INSTALLED_OPTION, time(), '', false );
		}
	}

	/* ---------- whether to show it ---------- */

	/** On the AI Connect screen only, once an AI app has used the site, until this user has seen it once. */
	public static function prepare(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || is_network_admin() || ! WPZOOM_AI_Access::can_see() || ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		if ( 'toplevel_page_' . WPZOOM_AI_Admin::PAGE !== $screen->id ) {
			return;
		}
		$choices = self::choices();
		if ( isset( $choices['review'] ) && 'done' === $choices['review'] ) {
			return;
		}
		// The stored last-call time answers most page loads without listing the connections.
		$last = (int) get_option( WPZOOM_AI_Scope::LAST_AI_CALL_OPTION, 0 );
		if ( ! $last ) {
			$last = WPZOOM_AI_Scope::last_ai_call( WPZOOM_AI_Admin::connections() );
		}
		if ( ! $last ) {
			return;
		}
		self::$show = true;
		wp_enqueue_style( 'wpzoom-ai-notices', plugins_url( 'assets/admin/notices.css', WPZOOM_AI_CONNECT_FILE ), array(), WPZOOM_AI_CONNECT_VERSION );
		wp_enqueue_script( 'wpzoom-ai-notices', plugins_url( 'assets/admin/notices.js', WPZOOM_AI_CONNECT_FILE ), array(), WPZOOM_AI_CONNECT_VERSION, true );
	}

	/**
	 * The current user's saved notice choices.
	 */
	private static function choices(): array {
		$saved = get_user_meta( get_current_user_id(), self::USER_META, true );
		return is_array( $saved ) ? $saved : array();
	}

	/** Records that this user has seen the review request (or answered it), for good. */
	private static function mark_done(): void {
		$choices           = self::choices();
		$choices['review'] = 'done';
		update_user_meta( get_current_user_id(), self::USER_META, $choices );
	}

	/* ---------- the notice ---------- */

	/** A link that records the choice (admin-post), then comes back here or goes on to wordpress.org. */
	private static function action_url( string $choice ): string {
		return wp_nonce_url(
			add_query_arg( array( 'action' => self::ACTION, 'notice' => 'review', 'choice' => $choice ), admin_url( 'admin-post.php' ) ),
			self::ACTION
		);
	}

	/**
	 * Prints the notice picked for this screen, if any.
	 */
	public static function render(): void {
		if ( ! self::$show ) {
			return;
		}
		self::$show = false;
		self::mark_done(); // Shown once: it does not come back on the next page load, whatever the user clicks.
		$close = self::action_url( 'done' );
		?>
		<div class="notice notice-info is-dismissible wzai-admin-notice" data-wzai-notice="review" data-wzai-close="<?php echo esc_url( $close ); ?>">
			<img class="wzai-admin-notice__mark" src="<?php echo esc_url( plugins_url( 'assets/admin/wpzoom-ai-icon.svg', WPZOOM_AI_CONNECT_FILE ) ); ?>" alt="" width="40" height="40">
			<div class="wzai-admin-notice__body">
				<p class="wzai-admin-notice__title"><strong><?php esc_html_e( 'Your AI just worked on this site. How was it?', 'wpzoom-ai-connect' ); ?></strong></p>
				<p><?php esc_html_e( 'The plugin is new on WordPress.org, and a few honest words from someone who uses it help other site owners find it. A sentence or two is plenty. We will not ask again.', 'wpzoom-ai-connect' ); ?></p>
				<p class="wzai-admin-notice__actions">
					<a class="button button-primary" href="<?php echo esc_url( self::action_url( 'review' ) ); ?>" target="_blank" rel="noopener" data-wzai-choice><?php esc_html_e( 'Leave a review', 'wpzoom-ai-connect' ); ?></a>
					<a class="wzai-admin-notice__link" href="<?php echo esc_url( $close ); ?>" data-wzai-choice><?php esc_html_e( 'No thanks', 'wpzoom-ai-connect' ); ?></a>
					<a class="wzai-admin-notice__link wzai-admin-notice__help" href="<?php echo esc_url( self::HELP_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Something not working? Tell us first', 'wpzoom-ai-connect' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/* ---------- choices ---------- */

	/** Records the choice, then returns to the screen (or sends "Leave a review" on to wordpress.org). */
	public static function handle(): void {
		if ( ! WPZOOM_AI_Access::can_see() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wpzoom-ai-connect' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
		self::mark_done();

		if ( isset( $_GET['js'] ) ) { // the notice's script already hid it.
			status_header( 204 );
			exit;
		}
		if ( 'review' === $choice ) {
			add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_wordpress_org' ) );
			wp_safe_redirect( self::REVIEW_URL );
			exit;
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Lets wp_safe_redirect() send the reader to wordpress.org (the review page).
	 *
	 * @param array $hosts Allowed redirect hosts.
	 */
	public static function allow_wordpress_org( array $hosts ): array {
		$hosts[] = 'wordpress.org';
		return $hosts;
	}
}
