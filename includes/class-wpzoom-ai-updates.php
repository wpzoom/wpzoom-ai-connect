<?php
/**
 * Available updates, and installing one theme or plugin update when the site owner allows it.
 *
 * Listing is read only: which themes and plugins have a newer version and what would block it. Themes are listed
 * only to users who can update themes, plugins only to users who can update plugins.
 *
 * Installing is off until the site owner switches on "Let your AI install updates" on the AI Connect screen
 * (option wpzoom_ai_connect_allow_updates); until then the WPZOOM AI Connect connection is refused the
 * update_plugins and update_themes capabilities (WPZOOM_AI_Scope). An update goes through WordPress's own upgrader
 * (Plugin_Upgrader, Theme_Upgrader), the same code as Dashboard → Updates, so premium WPZOOM items update through
 * their license channel. WordPress keeps a temporary backup of the old version during the update; this class adds
 * what the Updates screen does in a second browser request: it reactivates an active plugin, loads the homepage,
 * and puts the old version back when the update broke the site. WordPress core is never updated here.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the theme and plugin updates that are available.
 */
class WPZOOM_AI_Updates {

	/** Option the site owner uses to let the WPZOOM AI Connect connection install theme and plugin updates. Off by default. */
	const OPTION = 'wpzoom_ai_connect_allow_updates';

	/** Whether the connection may install updates on this site. */
	public static function allowed_for_connection(): bool {
		return '1' === (string) get_option( self::OPTION, '0' );
	}

	/** What the AI should tell the user when installing updates is switched off. */
	public static function off_message(): string {
		return sprintf(
			/* translators: %s: URL of the AI Connect settings screen */
			__( 'Installing updates is switched off on this site. The site owner can switch on "Let your AI install updates" on the AI Connect screen (%s), or install the updates in Dashboard → Updates.', 'wpzoom-ai-connect' ),
			admin_url( 'admin.php?page=wpzoom-ai-connect&tab=settings#wzai-updates' ) // The admin class is not loaded on REST requests.
		);
	}

	private static function load_admin(): void {
		require_once ABSPATH . 'wp-admin/includes/update.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
	}

	/**
	 * Asks WordPress.org and the premium update channels again (they cache for up to 12 hours), for what the user may update.
	 *
	 * @param bool $themes Whether to refresh theme updates.
	 * @param bool $plugins Whether to refresh plugin updates.
	 */
	private static function refresh( bool $themes, bool $plugins ): void {
		if ( $themes ) {
			delete_site_transient( 'update_themes' );
			wp_update_themes();
		}
		if ( $plugins ) {
			delete_site_transient( 'update_plugins' );
			wp_update_plugins();
		}
	}

	/**
	 * Where an update downloads from, in plain words.
	 *
	 * @param string $package The package address; empty when there is none.
	 */
	private static function source( string $package ): string {
		if ( '' === $package ) {
			return __( 'no download', 'wpzoom-ai-connect' );
		}
		$host = (string) wp_parse_url( $package, PHP_URL_HOST );
		return false !== strpos( $host, 'wordpress.org' ) ? 'WordPress.org' : $host;
	}

	/**
	 * Why an update without a download package cannot be installed, in plain words.
	 *
	 * @param string $type plugin or theme.
	 * @param string $name The name of the plugin or theme.
	 * @param string $author The author of the plugin or theme.
	 */
	private static function no_package_reason( string $type, string $name, string $author ): string {
		if ( 'theme' === $type && false !== stripos( $author, 'wpzoom' ) && class_exists( 'WPZOOM_AI_Diagnostics' ) ) {
			$license = WPZOOM_AI_Diagnostics::license_status();
			if ( empty( $license['license_valid'] ) ) {
				return implode(
					' ',
					array_filter(
						array(
							sprintf( /* translators: 1: theme name, 2: license status */ __( '%1$s updates need an active WPZOOM license on this site (status: %2$s).', 'wpzoom-ai-connect' ), $name, $license['license'] ?? __( 'unknown', 'wpzoom-ai-connect' ) ),
							(string) ( $license['meaning'] ?? '' ),
							sprintf( /* translators: %s: where to manage the license, a URL */ __( 'Activate or renew it at %s, then try again.', 'wpzoom-ai-connect' ), $license['manage_url'] ?? __( 'the theme\'s License page', 'wpzoom-ai-connect' ) ),
						)
					)
				);
			}
		}
		return sprintf( /* translators: %s: theme or plugin name */ __( 'The update for %s has no download, which usually means its license is missing or expired, or the vendor delivers updates elsewhere. Check Dashboard → Updates or the vendor\'s site.', 'wpzoom-ai-connect' ), $name );
	}

	/** Problems that block an update before it starts: requirements and file access. */
	public static function blockers( array $update ): array {
		$out = array();
		if ( ! empty( $update['requires_php'] ) && version_compare( PHP_VERSION, (string) $update['requires_php'], '<' ) ) {
			$out[] = sprintf( /* translators: 1: required PHP version, 2: the site's PHP version */ __( 'needs PHP %1$s, the site runs %2$s (ask the host to upgrade PHP first)', 'wpzoom-ai-connect' ), $update['requires_php'], PHP_VERSION );
		}
		if ( ! empty( $update['requires_wp'] ) && version_compare( get_bloginfo( 'version' ), (string) $update['requires_wp'], '<' ) ) {
			$out[] = sprintf( /* translators: 1: required WordPress version, 2: the site's WordPress version */ __( 'needs WordPress %1$s, the site runs %2$s (update WordPress first in Dashboard → Updates)', 'wpzoom-ai-connect' ), $update['requires_wp'], get_bloginfo( 'version' ) );
		}
		return $out;
	}

	/**
	 * The available updates, as WordPress holds them.
	 *
	 * @return array{0: array, 1: array} Themes and plugins with the update data WordPress has.
	 */
	private static function items(): array {
		$theme_updates  = get_site_transient( 'update_themes' );
		$plugin_updates = get_site_transient( 'update_plugins' );

		$themes = array();
		foreach ( wp_get_themes() as $stylesheet => $theme ) {
			$u        = isset( $theme_updates->response[ $stylesheet ] ) ? (array) $theme_updates->response[ $stylesheet ] : null;
			$update   = $u ? array(
				'new_version'  => (string) ( $u['new_version'] ?? '' ),
				'download'     => ! empty( $u['package'] ),
				'source'       => self::source( (string) ( $u['package'] ?? '' ) ),
				'requires_wp'  => (string) ( $u['requires'] ?? '' ),
				'requires_php' => (string) ( $u['requires_php'] ?? '' ),
			) : null;
			$themes[] = array(
				'type'    => 'theme',
				'slug'    => (string) $stylesheet,
				'name'    => $theme->get( 'Name' ),
				'author'  => wp_strip_all_tags( (string) $theme->get( 'Author' ) ),
				'version' => $theme->get( 'Version' ),
				'active'  => get_stylesheet() === $stylesheet,
				'parent'  => get_template() === $stylesheet && get_stylesheet() !== $stylesheet,
				'update'  => $update,
			);
		}

		$plugins = array();
		foreach ( get_plugins() as $file => $data ) {
			$u         = isset( $plugin_updates->response[ $file ] ) ? (array) $plugin_updates->response[ $file ] : null;
			$update    = $u ? array(
				'new_version'  => (string) ( $u['new_version'] ?? '' ),
				'download'     => ! empty( $u['package'] ),
				'source'       => self::source( (string) ( $u['package'] ?? '' ) ),
				'requires_wp'  => (string) ( $u['requires'] ?? '' ),
				'requires_php' => (string) ( $u['requires_php'] ?? '' ),
			) : null;
			$plugins[] = array(
				'type'    => 'plugin',
				'slug'    => (string) $file,
				'name'    => (string) $data['Name'],
				'author'  => wp_strip_all_tags( (string) $data['Author'] ),
				'version' => (string) $data['Version'],
				'active'  => is_plugin_active( $file ),
				'update'  => $update,
			);
		}
		return array( $themes, $plugins );
	}

	/**
	 * Ability wpzoom/list-updates
	 *
	 * @param array $in The ability input.
	 */
	public static function all( array $in = array() ) {
		self::load_admin();
		$can_themes  = current_user_can( 'update_themes' );
		$can_plugins = current_user_can( 'update_plugins' );
		if ( ! empty( $in['refresh'] ) ) {
			self::refresh( $can_themes, $can_plugins );
		}
		list( $themes, $plugins ) = self::items();
		$all                      = ! empty( $in['include_all'] );
		$pending                  = array();
		foreach ( array_merge( $can_themes ? $themes : array(), $can_plugins ? $plugins : array() ) as $item ) {
			if ( ! $item['update'] && ! $all && ! ( 'theme' === $item['type'] && ( $item['active'] || $item['parent'] ) ) ) {
				continue;
			}
			if ( $item['update'] ) {
				$why = array();
				if ( ! $item['update']['download'] ) {
					$why[] = self::no_package_reason( $item['type'], $item['name'], $item['author'] );
				}
				$why = array_merge( $why, self::blockers( $item['update'] ) );
				if ( $why ) {
					$item['update']['blocked'] = implode( ' ', $why );
				}
			}
			unset( $item['author'] );
			$pending[] = $item;
		}

		$core   = get_core_updates( array( 'dismissed' => false ) );
		$latest = null;
		foreach ( (array) $core as $offer ) {
			if ( isset( $offer->response ) && 'upgrade' === $offer->response ) {
				$latest = $offer->current ?? $offer->version ?? null;
				break;
			}
		}
		$count            = count(
			array_filter(
				$pending,
				static function ( $i ) {
					return ! empty( $i['update'] );
				}
			)
		);
		$plugin_transient = get_site_transient( 'update_plugins' );
		return array(
			'wordpress'       => array( 'version' => get_bloginfo( 'version' ), 'update' => $latest, 'note' => $latest ? __( 'WordPress itself is updated in Dashboard → Updates.', 'wpzoom-ai-connect' ) : __( 'Up to date.', 'wpzoom-ai-connect' ) ),
			'php'             => PHP_VERSION,
			'updates'         => $count,
			'items'           => $pending,
			'last_checked'    => ( $t = get_site_transient( 'update_plugins' ) ) && ! empty( $t->last_checked ) ? gmdate( 'Y-m-d H:i', (int) $t->last_checked ) . ' UTC' : 'unknown',
			'listed'          => array( 'themes' => $can_themes, 'plugins' => $can_plugins ),
			'update_url'      => self_admin_url( 'update-core.php' ),
			'ai_can_install'  => self::allowed_for_connection(),
			'self_update'     => ( $self = get_option( self::SELF_OPTION ) ) && is_array( $self ) && ( time() - (int) ( $self['at'] ?? 0 ) ) < DAY_IN_SECONDS ? $self : null,
			'note'            => ! $count
				? __( 'Everything listed is up to date. Pass refresh: true to ask the update servers again.', 'wpzoom-ai-connect' )
				: ( self::allowed_for_connection()
					? __( 'Tell the user what is waiting. After they confirm, install updates one at a time with wpzoom/install-update; a failed or breaking update is rolled back. Items with "blocked" cannot be updated until the reason is fixed. WordPress itself is updated in Dashboard → Updates (update_url).', 'wpzoom-ai-connect' )
					: __( 'Tell the user what is waiting and send them to Dashboard → Updates (update_url) to install it, or tell them they can switch on "Let your AI install updates" on the AI Connect screen so you can install them. Items with "blocked" cannot be updated until the reason is fixed.', 'wpzoom-ai-connect' ) ),
		);
	}

	/** Loads the homepage the way a visitor does: "broken" means it shows a PHP fatal error. */
	public static function homepage_ok(): array {
		sleep( 2 ); // Lets PHP's opcode cache see the new files before the loopback request, as core does.
		$url      = add_query_arg( 'wzai_update_check', (string) time(), home_url( '/' ) );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 30,
				'sslverify' => apply_filters( 'https_local_ssl_verify', false, $url ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
				'headers'   => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return array( 'state' => 'unknown', 'detail' => sprintf( /* translators: %s: error message */ __( 'The site could not load its own homepage to check it: %s', 'wpzoom-ai-connect' ), $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code >= 500 || false !== stripos( $body, 'There has been a critical error' ) || preg_match( '#<b>(Fatal|Parse) error</b>#i', $body ) ) {
			return array( 'state' => 'broken', 'detail' => sprintf( /* translators: %d: HTTP status code */ __( 'the homepage answered %d with a PHP error', 'wpzoom-ai-connect' ), $code ) );
		}
		if ( $code >= 400 ) {
			return array( 'state' => 'unknown', 'detail' => sprintf( /* translators: %d: HTTP status code */ __( 'The homepage answered %d to the check (a login wall or firewall can do that).', 'wpzoom-ai-connect' ), $code ) );
		}
		return array( 'state' => 'ok', 'detail' => __( 'The homepage loads.', 'wpzoom-ai-connect' ) );
	}

	/** Option holding the outcome of AI Connect updating itself, which runs after the answer is sent. */
	const SELF_OPTION = 'wpzoom_ai_connect_self_update';

	/** Lock name for WP_Upgrader::create_lock: one update at a time (AI apps send several calls at once). */
	const LOCK = 'wpzoom_ai_update';

	/** A failed update as something to act on, with links reduced to their host (a premium package URL can carry a license key). */
	public static function failure_text( $error, $skin = null ): string {
		$text = is_wp_error( $error ) ? $error->get_error_message() : (string) $error;
		if ( $skin && $skin->get_errors()->has_errors() ) {
			$text .= ' ' . implode( ' ', (array) $skin->get_error_messages() );
		}
		$text = (string) preg_replace( '#\b(https?://)(?:[^/\s@?\#]*@)?([^/\s?\#&]+)\S*#i', '$1$2/…', wp_strip_all_tags( $text ) );
		if ( is_wp_error( $error ) && 0 === strpos( (string) $error->get_error_code(), 'copy_failed' ) ) {
			$text .= ' ' . __( 'WordPress could not write the new files. Some managed hosts (WP Engine among them) only allow that from wp-admin, so retrying here fails the same way: install the update in Dashboard → Updates.', 'wpzoom-ai-connect' );
		}
		return trim( $text );
	}

	/**
	 * Runs one update the way Dashboard → Updates does (bulk_upgrade: an active plugin stays active, the site is in
	 * maintenance mode for the seconds the files are swapped), then loads the homepage and puts the old version back
	 * if the update broke the site.
	 *
	 * @return array|WP_Error
	 */
	private static function run_update( string $type, array $item ) {
		$file           = $item['slug'];
		$was_active     = 'plugin' === $type && is_plugin_active( $file );
		$network_active = 'plugin' === $type && is_multisite() && is_plugin_active_for_network( $file );
		$backup         = 'plugin' === $type
			? array( 'dir' => 'plugins', 'slug' => dirname( $file ), 'src' => WP_PLUGIN_DIR )
			: array( 'dir' => 'themes', 'slug' => $file, 'src' => get_theme_root( $file ) );

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = 'plugin' === $type ? new Plugin_Upgrader( $skin ) : new Theme_Upgrader( $skin );
		ob_start();
		$bulk = $upgrader->bulk_upgrade( array( $file ) );
		ob_end_clean();
		$result = is_array( $bulk ) && array_key_exists( $file, $bulk ) ? $bulk[ $file ] : $bulk;

		if ( ! $result || is_wp_error( $result ) ) {
			/* translators: 1: theme or plugin name, 2: error message */
			return new WP_Error( 'wpzoom_update_failed', sprintf( __( 'Updating %1$s failed: %2$s Nothing changed; the previous version is still installed.', 'wpzoom-ai-connect' ), $item['name'], self::failure_text( $result ? $result : __( 'The upgrader reported a failure.', 'wpzoom-ai-connect' ), $skin ) ) );
		}
		if ( $was_active && ! is_plugin_active( $file ) ) {
			activate_plugin( $file, '', $network_active, true );
		}

		$health = self::homepage_ok();
		if ( 'broken' === $health['state'] ) {
			$restored = $upgrader->restore_temp_backup( array( $backup ) );
			'plugin' === $type ? wp_clean_plugins_cache() : wp_clean_themes_cache();
			if ( is_wp_error( $restored ) || false === $restored ) {
				/* translators: 1: name, 2: new version, 3: what broke, 4: name */
				return new WP_Error( 'wpzoom_update_rollback_failed', sprintf( __( '%1$s %2$s broke the site (%3$s) and the previous version could not be restored. Restore %4$s from a backup or reinstall it.', 'wpzoom-ai-connect' ), $item['name'], $item['update']['new_version'], $health['detail'], $item['name'] ) );
			}
			/* translators: 1: name, 2: new version, 3: what broke, 4: previous version */
			return new WP_Error( 'wpzoom_update_rolled_back', sprintf( __( '%1$s %2$s broke the site (%3$s), so version %4$s was put back and the site works as before. Tell the user; the vendor may need to fix the update.', 'wpzoom-ai-connect' ), $item['name'], $item['update']['new_version'], $health['detail'], $item['version'] ) );
		}

		'plugin' === $type ? wp_clean_plugins_cache() : wp_clean_themes_cache();
		return array(
			'updated'    => true,
			'type'       => $type,
			'name'       => $item['name'],
			'from'       => $item['version'],
			'to'         => $item['update']['new_version'],
			'active'     => 'plugin' === $type ? ( $was_active ? 'still active' : 'not active' ) : ( $item['active'] ? 'active theme' : 'not the active theme' ),
			'site_check' => $health,
			'note'       => 'unknown' === $health['state'] ? __( 'Updated, but the homepage check could not run: ask the user to look at the site.', 'wpzoom-ai-connect' ) : __( 'Updated, and the homepage still loads.', 'wpzoom-ai-connect' ),
		);
	}

	/**
	 * AI Connect updating itself: the request serving this call must not replace its own files and then keep
	 * running, so the update starts once the answer is sent (the connection is released first where PHP-FPM or
	 * LiteSpeed allows it), and its outcome is kept in SELF_OPTION for wpzoom/list-updates.
	 */
	private static function update_self_later( array $item ): array {
		$state = array( 'state' => 'running', 'from' => $item['version'], 'to' => $item['update']['new_version'], 'at' => time() );
		update_option( self::SELF_OPTION, $state, false );
		register_shutdown_function(
			static function () use ( $item, $state ) {
				if ( function_exists( 'fastcgi_finish_request' ) ) {
					fastcgi_finish_request();
				} elseif ( function_exists( 'litespeed_finish_request' ) ) {
					litespeed_finish_request();
				}
				ignore_user_abort( true );
				if ( function_exists( 'set_time_limit' ) ) {
					@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- an update can outlast a 30-second limit; core's own updater raises it too.
				}
				try {
					$outcome = self::run_update( 'plugin', $item );
				} catch ( Throwable $e ) {
					$outcome = new WP_Error( 'wpzoom_update_failed', $e->getMessage() );
				}
				// Core deletes its temporary backup on the shutdown action, which has already run by now.
				$backups = WP_CONTENT_DIR . '/upgrade-temp-backup/plugins/' . dirname( $item['slug'] );
				global $wp_filesystem;
				if ( $wp_filesystem && $wp_filesystem->exists( $backups ) ) {
					$wp_filesystem->delete( $backups, true );
				}
				WP_Upgrader::release_lock( self::LOCK );
				update_option(
					self::SELF_OPTION,
					array_merge( $state, array( 'state' => is_wp_error( $outcome ) ? $outcome->get_error_code() : 'updated', 'message' => is_wp_error( $outcome ) ? $outcome->get_error_message() : $outcome['note'], 'at' => time() ) ),
					false
				);
			}
		);
		return array(
			'updated'   => false,
			'scheduled' => true,
			'name'      => $item['name'],
			'from'      => $item['version'],
			'to'        => $item['update']['new_version'],
			'note'      => __( 'WPZOOM AI Connect updates itself right after this answer, which takes up to a minute. Then call wpzoom/list-updates: its self_update field says how it went.', 'wpzoom-ai-connect' ),
		);
	}

	/** wpzoom/install-update: one theme or plugin to its latest version, rolled back if it breaks the site. */
	public static function update( array $in ) {
		self::load_admin();
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$type   = (string) ( $in['type'] ?? '' );
		$slug   = trim( (string) ( $in['slug'] ?? '' ) );
		$expect = trim( (string) ( $in['version'] ?? '' ) );
		if ( ! in_array( $type, array( 'theme', 'plugin' ), true ) || '' === $slug ) {
			return new WP_Error( 'wpzoom_update_input', __( 'Pass type ("theme" or "plugin") and slug from wpzoom/list-updates.', 'wpzoom-ai-connect' ) );
		}
		if ( WPZOOM_AI_Scope::is_connector_request() && ! self::allowed_for_connection() ) {
			return new WP_Error( 'wpzoom_updates_off', self::off_message() );
		}
		if ( ! current_user_can( 'theme' === $type ? 'update_themes' : 'update_plugins' ) ) {
			/* translators: %s: "theme" or "plugin" */
			return new WP_Error( 'wpzoom_update_forbidden', sprintf( __( 'This WordPress user may not update %ss, or the site disallows updates from the dashboard (DISALLOW_FILE_MODS).', 'wpzoom-ai-connect' ), $type ) );
		}
		if ( 'direct' !== get_filesystem_method() && ! ( defined( 'FTP_HOST' ) && defined( 'FTP_USER' ) ) ) {
			return new WP_Error( 'wpzoom_update_filesystem', __( 'WordPress cannot write files directly on this server: updates here ask for FTP details. Update from Dashboard → Updates, or ask the host to allow direct file access.', 'wpzoom-ai-connect' ) );
		}

		self::refresh( 'theme' === $type, 'plugin' === $type );
		list( $themes, $plugins ) = self::items();
		$item = null;
		foreach ( 'theme' === $type ? $themes : $plugins as $candidate ) {
			$folder = 'plugin' === $type ? dirname( $candidate['slug'] ) : $candidate['slug'];
			if ( $candidate['slug'] === $slug || $folder === $slug || ( 'plugin' === $type && basename( $candidate['slug'], '.php' ) === $slug ) ) {
				$item = $candidate;
				break;
			}
		}
		if ( ! $item ) {
			/* translators: 1: "theme" or "plugin", 2: the slug given */
			return new WP_Error( 'wpzoom_update_unknown', sprintf( __( 'No installed %1$s matches "%2$s". Use the slug from wpzoom/list-updates.', 'wpzoom-ai-connect' ), $type, $slug ) );
		}
		if ( ! $item['update'] ) {
			/* translators: %s: theme or plugin name */
			return array( 'updated' => false, 'name' => $item['name'], 'version' => $item['version'], 'note' => sprintf( __( '%s is already at the latest version WordPress knows of.', 'wpzoom-ai-connect' ), $item['name'] ) );
		}
		if ( '' !== $expect && $expect !== $item['update']['new_version'] ) {
			/* translators: 1: name, 2: version the user approved, 3: version on offer now */
			return new WP_Error( 'wpzoom_update_version_changed', sprintf( __( 'Not updated: the user approved %1$s %2$s, but the update on offer now is %3$s. Tell them and ask again.', 'wpzoom-ai-connect' ), $item['name'], $expect, $item['update']['new_version'] ) );
		}
		if ( ! $item['update']['download'] ) {
			return new WP_Error( 'wpzoom_update_no_package', self::no_package_reason( $type, $item['name'], $item['author'] ) );
		}
		$blockers = self::blockers( $item['update'] );
		if ( $blockers ) {
			return new WP_Error( 'wpzoom_update_requirements', sprintf( '%s %s %s.', $item['name'], $item['update']['new_version'], implode( '; ', $blockers ) ) );
		}

		// One update at a time on a site: two at once would share maintenance mode and the backup folder.
		if ( ! WP_Upgrader::create_lock( self::LOCK, 10 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'wpzoom_update_busy', __( 'Another update is running on this site. Wait for it to finish, then try again; install updates one after another, not at the same time.', 'wpzoom-ai-connect' ) );
		}
		if ( 'plugin' === $type && plugin_basename( WPZOOM_AI_CONNECT_FILE ) === $item['slug'] ) {
			return self::update_self_later( $item ); // Releases the lock when it is done.
		}
		ignore_user_abort( true );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- an update can outlast a 30-second limit; core's own updater raises it too.
		}
		try {
			return self::run_update( $type, $item );
		} finally {
			WP_Upgrader::release_lock( self::LOCK );
		}
	}

	/** For the checkup: updates WordPress already knows about for what the site actually runs (no network calls). */
	public static function outdated(): array {
		self::load_admin();
		list( $themes, $plugins ) = self::items();
		$out                      = array();
		foreach ( array_merge( $themes, $plugins ) as $item ) {
			$used = 'theme' === $item['type'] ? ( $item['active'] || $item['parent'] ) : $item['active'];
			if ( $used && $item['update'] ) {
				$out[] = sprintf( '%s %s → %s%s', $item['name'], $item['version'], $item['update']['new_version'], $item['update']['download'] ? '' : ' (needs a license)' );
			}
		}
		return $out;
	}
}
