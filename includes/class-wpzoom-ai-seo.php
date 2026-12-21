<?php
/**
 * The SEO title, meta description, focus keyword and noindex flag of a post or page, read and set the same way
 * whether the site runs Yoast SEO, Rank Math, SEOPress or All in One SEO (the first of them in that order when several
 * are active).
 *
 * All in One SEO keeps its fields in a table of its own and is read and written through its own PostSeoService (4.9.8+),
 * so its sanitizing and the columns its editor reads stay in step. The other three keep these fields in post meta. Yoast's keys start with an underscore (protected meta that the REST
 * API will not write), which is one reason this lives in the plugin. Yoast's own WPSEO_Meta is used when it exists,
 * so its sanitizing runs; otherwise, and for Rank Math and SEOPress, plain post meta. An empty string clears a field, which puts
 * the plugin's template back. Canonical URLs, social previews and schema are not covered.
 *
 * Related keyphrases are Yoast SEO Premium's "related keyphrases", Rank Math's extra focus keywords or SEOPress's
 * target keywords after the first, or All in One SEO's additional keyphrases. Synonyms are
 * Yoast SEO Premium's only. Premium keeps both as JSON, the way its editor saves them: _yoast_wpseo_focuskeywords is
 * [{"keyword","score"}, ...] and _yoast_wpseo_keywordsynonyms is [focus keyphrase synonyms, then one string per
 * related keyphrase], each a comma-separated list. The SEO and readability scores are read only: the plugins work
 * them out in the post editor and store them when the post is saved there, so they describe the post as it was then.
 * SEOPress has no score of its own, only checks: its score here is the share of them that passed, as in its posts list.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_AI_SEO {

	/** Lengths search results show before cutting; longer values are saved, with a warning. */
	const TITLE_MAX       = 60;
	const DESCRIPTION_MAX = 160;

	/** The fields update() sets. */
	const FIELDS = array( 'title', 'description', 'focus_keyword', 'noindex', 'synonyms', 'related_keyphrases' );

	/** Related keyphrases besides the focus keyphrase: four in Yoast SEO Premium, five keywords in all in Rank Math. */
	const RELATED_MAX = 4;

	/** Where a 0-100 score turns from "needs improvement" to "ok", and from "ok" to "good". */
	const YOAST_BOUNDS     = array( 40, 70 );
	const RANK_MATH_BOUNDS = array( 50, 80 );
	/** All in One SEO's TruSEO: 80 and up is good, 50 to 79 okay. */
	const AIOSEO_BOUNDS = array( 49, 79 );

	/** All in One SEO's service for a post's SEO fields (4.9.8 and later). */
	const AIOSEO_SERVICE = '\\AIOSEO\\Plugin\\Common\\Services\\PostSeoService';

	/** Yoast's WPSEO_Meta keys, without the _yoast_wpseo_ prefix. */
	const YOAST_KEYS = array( 'title' => 'title', 'description' => 'metadesc', 'focus_keyword' => 'focuskw' );

	/** Rank Math's post meta keys. */
	const RANK_MATH_KEYS = array( 'title' => 'rank_math_title', 'description' => 'rank_math_description', 'focus_keyword' => 'rank_math_focus_keyword' );

	/** SEOPress's post meta keys. */
	const SEOPRESS_KEYS = array( 'title' => '_seopress_titles_title', 'description' => '_seopress_titles_desc', 'focus_keyword' => '_seopress_analysis_target_kw' );

	/** The plugins' names as people know them. */
	const NAMES = array( 'yoast' => 'Yoast SEO', 'rank_math' => 'Rank Math', 'seopress' => 'SEOPress', 'aioseo' => 'All in One SEO' );

	/** The supported SEO plugins that are active, in the order they are used. */
	private static function active(): array {
		return array_keys( array_filter( array(
			'yoast'     => defined( 'WPSEO_VERSION' ),
			'rank_math' => defined( 'RANK_MATH_VERSION' ),
			'seopress'  => defined( 'SEOPRESS_VERSION' ),
			'aioseo'    => defined( 'AIOSEO_VERSION' ) && function_exists( 'aioseo' ),
		) ) );
	}

	/** The SEO plugin whose fields are used: yoast, rank_math, seopress, aioseo or none. */
	public static function plugin(): string {
		return self::active()[0] ?? 'none';
	}

	/** Whether Yoast SEO Premium is active: synonyms and related keyphrases are its fields. */
	public static function yoast_premium(): bool {
		return defined( 'WPSEO_PREMIUM_FILE' ) || defined( 'WPSEO_PREMIUM_VERSION' );
	}

	/** The post, or an error when it does not exist or the user may not edit it. */
	private static function post( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) || 'revision' === $post->post_type ) {
			return new WP_Error( 'wpzoom_not_found', sprintf( /* translators: %d: post ID */ __( 'No post or page with id %d.', 'wpzoom-ai-connect' ), (int) $post_id ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'wpzoom_forbidden', __( 'You cannot edit this post, so its SEO fields cannot be read or changed.', 'wpzoom-ai-connect' ), array( 'status' => 403 ) );
		}
		return $post;
	}

	/**
	 * sanitize_text_field() without its removal of "%" followed by two hex digits, which would cut template variables
	 * such as Rank Math's %category% or %date% apart.
	 */
	private static function text( $value ): string {
		$guard = "\u{E000}";
		$value = str_replace( array( $guard, '%' ), array( '', $guard ), (string) $value );
		return str_replace( $guard, '%', sanitize_text_field( $value ) );
	}

	/** Rendered text: tags removed and entities decoded, the way a search result shows it. */
	private static function shown( string $html ): string {
		return self::text( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	}

	private static function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}

	/* ---------- reading ---------- */

	private static function yoast_value( WP_Post $post, string $key ): string {
		if ( class_exists( 'WPSEO_Meta' ) && method_exists( 'WPSEO_Meta', 'get_value' ) ) {
			return (string) WPSEO_Meta::get_value( $key, $post->ID );
		}
		return (string) get_post_meta( $post->ID, '_yoast_wpseo_' . $key, true );
	}

	/** A Yoast field that holds a JSON list; an empty list when it is unset or unreadable. */
	private static function yoast_list( WP_Post $post, string $key ): array {
		$raw  = self::yoast_value( $post, $key );
		$data = '' === $raw ? null : json_decode( $raw, true );
		return is_array( $data ) ? array_values( $data ) : array();
	}

	/** Yoast SEO Premium's synonyms list: the focus keyphrase's first, then one per related keyphrase. */
	private static function yoast_synonyms( WP_Post $post ): array {
		return array_map( static function ( $value ) {
			return is_string( $value ) ? $value : '';
		}, self::yoast_list( $post, 'keywordsynonyms' ) );
	}

	/** Yoast SEO Premium's related keyphrases with their synonyms and the stored 0-100 score. */
	private static function yoast_related( WP_Post $post ): array {
		$synonyms = self::yoast_synonyms( $post );
		$related  = array();
		foreach ( self::yoast_list( $post, 'focuskeywords' ) as $i => $item ) {
			// Premium's editor stores {keyword, score}; Yoast's SEOPressor importer stores plain strings.
			$keyphrase = is_array( $item ) ? (string) ( $item['keyword'] ?? '' ) : ( is_string( $item ) ? $item : '' );
			if ( '' === trim( $keyphrase ) ) {
				continue;
			}
			$related[] = array(
				'keyphrase' => $keyphrase,
				'synonyms'  => $synonyms[ $i + 1 ] ?? '',
				'score'     => is_array( $item ) && is_numeric( $item['score'] ?? null ) ? (int) $item['score'] : 0,
			);
		}
		return $related;
	}

	/** A stored 0-100 score as { score, rating }, or null when the post was never analyzed (0 or nothing stored). */
	private static function score( $raw, array $bounds ): ?array {
		$score = is_numeric( $raw ) ? min( 100, (int) $raw ) : 0;
		if ( $score <= 0 ) {
			return null;
		}
		$rating = $score > $bounds[1] ? 'good' : ( $score > $bounds[0] ? 'ok' : 'needs improvement' );
		return array( 'score' => $score, 'rating' => $rating );
	}

	/** The post meta keys of a plugin that keeps its fields in plain post meta: Rank Math or SEOPress. */
	private static function keys( string $plugin ): array {
		return 'seopress' === $plugin ? self::SEOPRESS_KEYS : self::RANK_MATH_KEYS;
	}

	/** Rank Math's focus keywords or SEOPress's target keywords: a comma-separated list, the focus keyword first. */
	private static function keywords( string $plugin, WP_Post $post ): array {
		$raw = (string) get_post_meta( $post->ID, self::keys( $plugin )['focus_keyword'], true );
		return array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ), 'strlen' ) );
	}

	/** Rank Math's robots list for the post (empty when it follows the site default). */
	private static function rank_math_robots( WP_Post $post ): array {
		$robots = get_post_meta( $post->ID, 'rank_math_robots', true );
		return is_array( $robots ) ? array_values( array_filter( array_map( 'strval', $robots ) ) ) : array();
	}

	/** A Rank Math setting, or $default_value when it is not set or the helper is missing. */
	private static function rank_math_setting( string $key, $default_value = null ) {
		if ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'get_settings' ) ) {
			return \RankMath\Helper::get_settings( $key, $default_value );
		}
		return $default_value;
	}

	/**
	 * Rank Math registers its %variables% only on the front end ('wp') and in admin screens, never for a REST request,
	 * which is how abilities run. Its manager's setup() is public and runs once, so call it before replacing.
	 */
	private static function rank_math_variables(): void {
		$rank_math = function_exists( 'rank_math' ) ? rank_math() : null;
		$variables = is_object( $rank_math ) && isset( $rank_math->variables ) ? $rank_math->variables : null;
		if ( is_object( $variables ) && method_exists( $variables, 'setup' ) ) {
			$variables->setup();
		}
	}

	/** One of SEOPress's own services, or null when this version does not have it. */
	private static function seopress( string $service, string $method ) {
		$object = function_exists( 'seopress_get_service' ) ? seopress_get_service( $service ) : null;
		return is_object( $object ) && method_exists( $object, $method ) ? $object : null;
	}

	/** SEOPress's choice for the post: "yes" is noindex, "index" is indexed whatever the post type says, "" the default. */
	private static function seopress_choice( WP_Post $post ): string {
		$value = get_post_meta( $post->ID, '_seopress_robots_index', true );
		return true === $value || 'yes' === $value ? 'yes' : ( 'index' === $value ? 'index' : '' );
	}

	/** Whether SEOPress hides the whole site, whatever a post says. */
	private static function seopress_site_noindex(): bool {
		$options = self::seopress( 'TitleOption', 'getTitleNoIndex' );
		return $options && (bool) $options->getTitleNoIndex();
	}

	/** SEOPress's last analysis of the post as the share of its checks that passed; null when there is none to count. */
	private static function seopress_score( WP_Post $post ): ?array {
		$helper = '\SEOPress\Helpers\ContentAnalysis';
		$stored = self::seopress( 'ContentAnalysisRepository', 'getScoresForPostIds' );
		if ( ! $stored || ! method_exists( $helper, 'getScoreSummary' ) ) {
			return null;
		}
		try {
			$checks  = $stored->getScoresForPostIds( array( $post->ID ) )[ $post->ID ] ?? null;
			$ignored = method_exists( $helper, 'getIgnoredChecksForPostIds' ) ? (array) ( $helper::getIgnoredChecksForPostIds( array( $post->ID ) )[ $post->ID ] ?? array() ) : array();
			$summary = is_array( $checks ) ? $helper::getScoreSummary( array_diff_key( $checks, array_flip( $ignored ) ) ) : array();
		} catch ( \Throwable $e ) {
			return null;
		}
		if ( empty( $summary['total'] ) ) {
			return null;
		}
		$passed = (int) $summary['passed'];
		$total  = (int) $summary['total'];
		return array( 'score' => (int) floor( 100 * $passed / $total ), 'rating' => $passed === $total ? 'good' : 'needs improvement', 'checks_passed' => $passed, 'checks_total' => $total );
	}

	/** All in One SEO's service, or null when this version is older than 4.9.8 and has none. */
	private static function aioseo_service() {
		$class = self::AIOSEO_SERVICE;
		return class_exists( $class ) && method_exists( $class, 'getSeoData' ) && method_exists( $class, 'updateSeoData' ) ? new $class() : null;
	}

	/** All in One SEO's fields for the post as its own service gives them; an error when it cannot. */
	private static function aioseo_snapshot( WP_Post $post ) {
		$service = self::aioseo_service();
		if ( ! $service ) {
			return self::aioseo_too_old();
		}
		try {
			// All in One SEO asks for its own SEO access too, which it may limit to some roles (All in One SEO → Settings → Access Control).
			if ( isset( aioseo()->access ) && method_exists( aioseo()->access, 'hasAccess' ) && ! aioseo()->access->hasAccess( 'aioseo_page_general_settings' ) ) {
				return new WP_Error( 'wpzoom_aioseo_no_access', __( 'All in One SEO does not let the WordPress user this site is connected with change SEO settings. An administrator can allow it in All in One SEO → Settings → Access Control, or connect the site with an administrator account.', 'wpzoom-ai-connect' ), array( 'status' => 403 ) );
			}
			$data = $service->getSeoData( $post->ID );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'wpzoom_aioseo_failed', __( 'All in One SEO could not read the SEO fields of this post.', 'wpzoom-ai-connect' ), array( 'status' => 500 ) );
		}
		return is_wp_error( $data ) || is_array( $data ) ? $data : new WP_Error( 'wpzoom_aioseo_failed', __( 'All in One SEO could not read the SEO fields of this post.', 'wpzoom-ai-connect' ), array( 'status' => 500 ) );
	}

	private static function aioseo_too_old(): WP_Error {
		return new WP_Error( 'wpzoom_aioseo_too_old', __( 'This version of All in One SEO is too old to change SEO fields from here. Update All in One SEO (Dashboard → Updates), then try again.', 'wpzoom-ai-connect' ), array( 'status' => 400 ) );
	}

	/** The robots flags All in One SEO's settings give a post that follows the defaults. */
	const AIOSEO_FLAGS = array( 'noindex', 'nofollow', 'noarchive', 'nosnippet', 'noimageindex', 'notranslate', 'noodp' );

	/**
	 * The robots flags All in One SEO's settings give this post type, the way its robots tag works them out for a post
	 * that follows the defaults: the post type's own setting, else the site-wide one. All false when unreadable.
	 */
	private static function aioseo_default_robots( WP_Post $post ): array {
		$flags = array_fill_keys( self::AIOSEO_FLAGS, false );
		try {
			// Read as arrays: All in One SEO's option objects keep track of where a chain is, so a saved reference wanders.
			$types  = (array) aioseo()->dynamicOptions->noConflict( true )->searchAppearance->postTypes->all();
			$type   = isset( $types[ $post->post_type ] ) && is_array( $types[ $post->post_type ] ) ? $types[ $post->post_type ] : array();
			$hidden = array_key_exists( 'show', $type ) && ! $type['show'];
			$robots = isset( $type['advanced']['robotsMeta'] ) && is_array( $type['advanced']['robotsMeta'] ) ? $type['advanced']['robotsMeta'] : null;
			if ( ! $robots || ! empty( $robots['default'] ) ) {
				$robots = (array) aioseo()->options->noConflict()->searchAppearance->advanced->globalRobotsMeta->all();
			}
			if ( empty( $robots['default'] ) ) {
				foreach ( self::AIOSEO_FLAGS as $flag ) {
					$flags[ $flag ] = ! empty( $robots[ $flag ] );
				}
			}
			$flags['noindex'] = $flags['noindex'] || $hidden;
		} catch ( \Throwable $e ) {
			return $flags;
		}
		return $flags;
	}

	/** Whether All in One SEO's settings hide this post type from search engines. */
	private static function aioseo_default_noindex( WP_Post $post ): bool {
		return self::aioseo_default_robots( $post )['noindex'];
	}

	/** Whether the site default for this post type hides it from search engines. */
	private static function default_noindex( string $plugin, WP_Post $post ): bool {
		if ( 'aioseo' === $plugin ) {
			return self::aioseo_default_noindex( $post );
		}
		if ( 'yoast' === $plugin ) {
			return class_exists( 'WPSEO_Options' ) && method_exists( 'WPSEO_Options', 'get' ) && (bool) WPSEO_Options::get( 'noindex-' . $post->post_type, false );
		}
		if ( 'seopress' === $plugin ) {
			$options = self::seopress( 'TitleOption', 'getSingleCptNoIndex' );
			return self::seopress_site_noindex() || ( $options && (bool) $options->getSingleCptNoIndex( $post->ID ) );
		}
		$custom = self::rank_math_setting( "titles.pt_{$post->post_type}_custom_robots" );
		$robots = $custom ? self::rank_math_setting( "titles.pt_{$post->post_type}_robots" ) : self::rank_math_setting( 'titles.robots_global' );
		return is_array( $robots ) && in_array( 'noindex', $robots, true );
	}

	/** The keywords after the first as related keyphrases, for the plugins that keep no synonyms or scores with them. */
	private static function plain_related( array $keywords ): array {
		return array_map( static function ( $keyphrase ) {
			return array( 'keyphrase' => $keyphrase, 'synonyms' => '', 'score' => null );
		}, array_slice( $keywords, 1 ) );
	}

	/** The four fields as stored, plus whether noindex follows the site default. */
	private static function read( string $plugin, WP_Post $post ): array {
		if ( 'yoast' === $plugin ) {
			$robots   = self::yoast_value( $post, 'meta-robots-noindex' ); // "1" noindex, "2" index, "0" or "" the default.
			$default  = ! in_array( $robots, array( '1', '2' ), true );
			$values   = array(
				'title'         => self::yoast_value( $post, self::YOAST_KEYS['title'] ),
				'description'   => self::yoast_value( $post, self::YOAST_KEYS['description'] ),
				'focus_keyword' => self::yoast_value( $post, self::YOAST_KEYS['focus_keyword'] ),
				'noindex'       => $default ? self::default_noindex( $plugin, $post ) : '1' === $robots,
			);
			$values['synonyms']          = self::yoast_synonyms( $post )[0] ?? '';
			$values['related']           = array_map( static function ( $item ) {
				$item['score'] = self::score( $item['score'], self::YOAST_BOUNDS );
				return $item;
			}, self::yoast_related( $post ) );
			$values['seo_score']         = self::score( self::yoast_value( $post, 'linkdex' ), self::YOAST_BOUNDS );
			$values['readability_score'] = self::score( self::yoast_value( $post, 'content_score' ), self::YOAST_BOUNDS );
		} elseif ( 'aioseo' === $plugin ) {
			$data     = self::aioseo_snapshot( $post );
			$data     = is_array( $data ) ? $data : array();
			$robots   = isset( $data['robots'] ) && is_array( $data['robots'] ) ? $data['robots'] : array();
			$default  = ! isset( $robots['use_default'] ) || (bool) $robots['use_default'];
			$keywords = array_values( array_filter( array_map( 'strval', array_merge( array( $data['focus_keyphrase'] ?? '' ), (array) ( $data['additional_keyphrases'] ?? array() ) ) ), 'strlen' ) );
			$values   = array(
				'title'             => (string) ( $data['title'] ?? '' ),
				'description'       => (string) ( $data['description'] ?? '' ),
				'focus_keyword'     => (string) ( $data['focus_keyphrase'] ?? '' ),
				'noindex'           => $default ? self::default_noindex( $plugin, $post ) : ! empty( $robots['noindex'] ),
				'synonyms'          => '',
				'related'           => self::plain_related( '' === (string) ( $data['focus_keyphrase'] ?? '' ) ? array_merge( array( '' ), $keywords ) : $keywords ),
				'seo_score'         => self::score( $data['seo_score'] ?? 0, self::AIOSEO_BOUNDS ),
				'readability_score' => null,
			);
		} elseif ( 'seopress' === $plugin ) {
			$choice   = self::seopress_choice( $post );
			$default  = '' === $choice;
			$keywords = self::keywords( $plugin, $post );
			$values   = array(
				'title'             => (string) get_post_meta( $post->ID, self::SEOPRESS_KEYS['title'], true ),
				'description'       => (string) get_post_meta( $post->ID, self::SEOPRESS_KEYS['description'], true ),
				'focus_keyword'     => $keywords[0] ?? '',
				'noindex'           => 'yes' === $choice || self::seopress_site_noindex() || ( self::default_noindex( $plugin, $post ) && ! ( 'index' === $choice && class_exists( '\SEOPress\Helpers\Metas\RobotIndex' ) ) ),
				'synonyms'          => '',
				'related'           => self::plain_related( $keywords ),
				'seo_score'         => self::seopress_score( $post ),
				'readability_score' => null,
			);
		} else {
			$robots   = self::rank_math_robots( $post );
			$default  = ! in_array( 'noindex', $robots, true ) && ! in_array( 'index', $robots, true );
			$keywords = self::keywords( $plugin, $post );
			$values   = array(
				'title'         => (string) get_post_meta( $post->ID, self::RANK_MATH_KEYS['title'], true ),
				'description'   => (string) get_post_meta( $post->ID, self::RANK_MATH_KEYS['description'], true ),
				'focus_keyword' => $keywords[0] ?? '',
				'noindex'       => $default ? self::default_noindex( $plugin, $post ) : in_array( 'noindex', $robots, true ),
			);
			$values['synonyms']          = '';
			$values['related']           = self::plain_related( $keywords );
			$values['seo_score']         = self::score( get_post_meta( $post->ID, 'rank_math_seo_score', true ), self::RANK_MATH_BOUNDS );
			$values['readability_score'] = null;
		}
		$values['noindex_default'] = $default;
		return $values;
	}

	/** What a search result would show, with the plugin's variables filled in; null when the plugin cannot say. */
	private static function render( string $plugin, WP_Post $post, string $field, string $value ): ?string {
		try {
			if ( 'yoast' === $plugin ) {
				if ( ! function_exists( 'wpseo_replace_vars' ) ) {
					return null;
				}
				$option   = ( 'title' === $field ? 'title-' : 'metadesc-' ) . $post->post_type;
				$template = '' !== $value ? $value : ( class_exists( 'WPSEO_Options' ) && method_exists( 'WPSEO_Options', 'get' ) ? (string) WPSEO_Options::get( $option, '' ) : '' );
				return self::rendered( $template, static function ( $text ) use ( $post ) {
					return wpseo_replace_vars( $text, $post );
				} );
			}
			if ( 'aioseo' === $plugin ) {
				// What All in One SEO prints. The post's own value goes through the same helper its page head uses; without one,
				// its own getter works out the template. That getter keeps its answer for the rest of the request, so it is not
				// used for a value just saved.
				$meta = 'title' === $field ? aioseo()->meta->title : aioseo()->meta->description;
				if ( '' !== $value && isset( $meta->helpers ) && method_exists( $meta->helpers, 'prepare' ) ) {
					$text = self::shown( (string) $meta->helpers->prepare( $value, $post->ID ) );
				} else {
					$text = self::shown( (string) ( 'title' === $field ? $meta->getPostTitle( $post ) : $meta->getPostDescription( $post ) ) );
				}
				return '' === $text ? null : $text;
			}
			if ( 'seopress' === $plugin ) {
				// The whole value SEOPress prints: the post's own, else the post type's template, else SEOPress's default.
				$meta = self::seopress( 'title' === $field ? 'TitleMeta' : 'DescriptionMeta', 'getValue' );
				$page = self::seopress( 'ContextPage', 'buildContextWithCurrentId' );
				if ( ! $meta || ! $page ) {
					return null;
				}
				$context = $page->buildContextWithCurrentId( $post->ID );
				$context->setPostById( $post->ID );
				$context->setIsSingle( true );
				$text = self::shown( (string) $meta->getValue( $context->getContext() ) );
				return '' === $text ? null : $text;
			}
			if ( ! class_exists( '\RankMath\Helper' ) || ! method_exists( '\RankMath\Helper', 'replace_vars' ) ) {
				return null;
			}
			// Rank Math's own fallback title template when the post type has none.
			$template = '' !== $value ? $value : (string) self::rank_math_setting( "titles.pt_{$post->post_type}_{$field}", 'title' === $field ? '%title% %sep% %sitename%' : '' );
			self::rank_math_variables();
			return self::rendered( $template, static function ( $text ) use ( $post ) {
				return \RankMath\Helper::replace_vars( $text, $post );
			} );
		} catch ( \Throwable $e ) {
			return null; // a template helper that needs the front end: leave the rendered value out rather than guess
		}
	}

	/** A template run through the plugin's replacer; null when there is no template or nothing comes out. */
	private static function rendered( string $template, callable $replace ): ?string {
		if ( '' === $template ) {
			return null;
		}
		$text = self::shown( (string) $replace( $template ) );
		return '' === $text ? null : $text;
	}

	/** The shape get() returns. */
	private static function describe( string $plugin, WP_Post $post ): array {
		$values = self::read( $plugin, $post );
		$out    = array(
			'post_id'         => $post->ID,
			'plugin'          => $plugin,
			'title'           => self::text( $values['title'] ),
			'description'     => self::text( $values['description'] ),
			'focus_keyword'   => self::text( $values['focus_keyword'] ),
			'noindex'         => (bool) $values['noindex'],
			'noindex_default' => (bool) $values['noindex_default'],
		);
		if ( 'yoast' === $plugin && ( self::yoast_premium() || '' !== $values['synonyms'] ) ) {
			$out['synonyms'] = self::text( $values['synonyms'] );
		}
		if ( 'yoast' !== $plugin || self::yoast_premium() || $values['related'] ) {
			$out['related_keyphrases'] = array_map( array( __CLASS__, 'related_out' ), $values['related'] );
		}
		foreach ( array( 'seo_score', 'readability_score' ) as $score ) {
			if ( $values[ $score ] ) {
				$out[ $score ] = $values[ $score ];
			}
		}
		$title       = self::render( $plugin, $post, 'title', $values['title'] );
		$description = self::render( $plugin, $post, 'description', $values['description'] );
		if ( null !== $title ) {
			$out['rendered_title'] = $title;
		}
		if ( null !== $description ) {
			$out['rendered_description'] = $description;
		}
		$out['title_too_long']       = self::length( $title ?? $out['title'] ) > self::TITLE_MAX;
		$out['description_too_long'] = self::length( $description ?? $out['description'] ) > self::DESCRIPTION_MAX;
		$out['search_engines']       = self::visibility( $out['noindex'], $out['noindex_default'] );
		$out['link']                 = get_permalink( $post );
		$out['edit_url']             = get_edit_post_link( $post->ID, 'raw' );
		$notes                       = array();
		$name   = self::NAMES[ $plugin ];
		$active = self::active();
		if ( count( $active ) > 1 ) {
			/* translators: 1: names of SEO plugins, e.g. "Yoast SEO, Rank Math", 2: the one whose values these are */
			$notes[] = sprintf( __( 'More than one SEO plugin is active (%1$s); these are the %2$s values.', 'wpzoom-ai-connect' ), implode( ', ', array_map( static function ( $id ) {
				return self::NAMES[ $id ];
			}, $active ) ), $name );
		}
		if ( 'seopress' === $plugin ) {
			if ( self::seopress_site_noindex() ) {
				$notes[] = __( 'SEOPress is set to hide the whole site from search engines (SEO → Titles & Metas → Advanced), whatever a single post says.', 'wpzoom-ai-connect' );
			} elseif ( $out['noindex'] && 'index' === self::seopress_choice( $post ) ) {
				$notes[] = __( 'This version of SEOPress cannot show a single post when its post type is hidden from search engines. Update SEOPress, or change the post type in SEO → Titles & Metas.', 'wpzoom-ai-connect' );
			}
			if ( function_exists( 'seopress_get_toggle_option' ) && '1' !== (string) seopress_get_toggle_option( 'titles' ) ) {
				$notes[] = __( 'SEOPress\'s Titles & Metas feature is switched off, so it does not use these fields on the site until someone switches it on in the SEOPress dashboard.', 'wpzoom-ai-connect' );
			}
		}
		if ( $out['title_too_long'] ) {
			$notes[] = sprintf( /* translators: %d: number of characters */ __( 'The title is longer than %d characters, so search results may cut it.', 'wpzoom-ai-connect' ), self::TITLE_MAX );
		}
		if ( $out['description_too_long'] ) {
			$notes[] = sprintf( /* translators: %d: number of characters */ __( 'The description is longer than %d characters, so search results may cut it.', 'wpzoom-ai-connect' ), self::DESCRIPTION_MAX );
		}
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			$notes[] = __( 'WordPress is set to discourage search engines from indexing the whole site (Settings → Reading).', 'wpzoom-ai-connect' );
		}
		if ( 'seopress' === $plugin && isset( $out['seo_score'] ) ) {
			$notes[] = __( 'The score is the share of SEOPress\'s checks the post passed the last time SEOPress analyzed it. Changes made since then are not in it.', 'wpzoom-ai-connect' );
		} elseif ( isset( $out['seo_score'] ) || isset( $out['readability_score'] ) ) {
			/* translators: %s: the SEO plugin, e.g. Yoast SEO */
			$notes[] = sprintf( __( 'The scores are the ones %s worked out the last time the post was saved in the WordPress editor. Changes made since then, here or anywhere else, are not in them until someone opens the post in the editor and saves it.', 'wpzoom-ai-connect' ), $name );
		} else {
			/* translators: %s: the SEO plugin, e.g. Yoast SEO */
			$notes[] = sprintf( __( '%s has no scores for this post yet: it works them out when the post is saved in the WordPress editor.', 'wpzoom-ai-connect' ), $name );
		}
		if ( $notes ) {
			$out['note'] = implode( ' ', $notes );
		}
		return $out;
	}

	/** A related keyphrase as get() returns it: synonyms and score only when there are any. */
	private static function related_out( array $item ): array {
		$out = array( 'keyphrase' => self::text( $item['keyphrase'] ) );
		if ( '' !== $item['synonyms'] ) {
			$out['synonyms'] = self::text( $item['synonyms'] );
		}
		if ( $item['score'] ) {
			$out['score'] = $item['score'];
		}
		return $out;
	}

	/** The noindex flag in plain words. */
	private static function visibility( bool $noindex, bool $default ): string {
		$text = $noindex ? __( 'This page is hidden from search engines (noindex).', 'wpzoom-ai-connect' ) : __( 'Search engines may show this page.', 'wpzoom-ai-connect' );
		return $default ? $text . ' ' . __( 'This is the site default for this post type.', 'wpzoom-ai-connect' ) : $text;
	}

	/* ---------- the abilities ---------- */

	/** wpzoom/get-seo: the SEO fields of a post. Changes nothing. */
	public static function get( $post_id ) {
		$post = self::post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$plugin = self::plugin();
		if ( 'aioseo' === $plugin ) {
			$check = self::aioseo_snapshot( $post );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}
		if ( 'none' !== $plugin ) {
			return self::describe( $plugin, $post );
		}
		$hidden = '0' === (string) get_option( 'blog_public' );
		return array(
			'post_id'        => $post->ID,
			'plugin'         => 'none',
			'title'          => self::shown( get_the_title( $post ) ),
			'description'    => self::shown( get_the_excerpt( $post ) ),
			'noindex'        => $hidden,
			'search_engines' => $hidden ? __( 'WordPress is set to discourage search engines from indexing the whole site (Settings → Reading).', 'wpzoom-ai-connect' ) : __( 'Search engines may show this page.', 'wpzoom-ai-connect' ),
			'link'           => get_permalink( $post ),
			'note'           => __( 'No SEO plugin is active, so there are no SEO fields. Search engines use the post title and usually a snippet of its text, shown here as title and description (the excerpt). Install Yoast SEO, Rank Math, SEOPress or All in One SEO to set them.', 'wpzoom-ai-connect' ),
		);
	}

	/** wpzoom/update-seo: sets the fields that were passed, and returns get()'s shape plus the previous values. */
	public static function update( array $in ) {
		$post = self::post( $in['post_id'] ?? 0 );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$plugin = self::plugin();
		if ( 'none' === $plugin ) {
			return new WP_Error( 'wpzoom_no_seo_plugin', __( 'No SEO plugin is active, so there are no SEO fields to set. Install and activate Yoast SEO, Rank Math, SEOPress or All in One SEO (Plugins → Add New), then try again. Until then search engines use the post title and text.', 'wpzoom-ai-connect' ), array( 'status' => 400 ) );
		}
		$given = array_intersect_key( $in, array_flip( self::FIELDS ) );
		if ( ! $given ) {
			return new WP_Error( 'wpzoom_nothing_to_change', __( 'Nothing to change: pass at least one of title, description, focus_keyword, noindex, synonyms or related_keyphrases.', 'wpzoom-ai-connect' ), array( 'status' => 400 ) );
		}
		$synonyms = array_key_exists( 'synonyms', $given ) ? self::text( $given['synonyms'] ) : null;
		$related  = array_key_exists( 'related_keyphrases', $given ) ? self::related_in( $plugin, $given['related_keyphrases'] ) : null;
		if ( is_wp_error( $related ) ) {
			return $related;
		}
		$with_synonyms = null !== $synonyms || ( $related && array_filter( array_column( $related, 'synonyms' ), static function ( $value ) {
			return null !== $value && '' !== $value;
		} ) );
		if ( 'yoast' === $plugin && ! self::yoast_premium() && ( null !== $synonyms || null !== $related ) ) {
			return new WP_Error( 'wpzoom_needs_yoast_premium', __( 'Synonyms and related keyphrases are Yoast SEO Premium fields, and Yoast SEO Premium is not active on this site. The other fields (title, description, focus_keyword, noindex) work with the free Yoast SEO.', 'wpzoom-ai-connect' ), array( 'status' => 400 ) );
		}
		if ( 'aioseo' === $plugin ) {
			$check = self::aioseo_snapshot( $post );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}
		if ( 'yoast' !== $plugin && $with_synonyms ) {
			/* translators: %s: the SEO plugin, Rank Math, SEOPress or All in One SEO */
			return new WP_Error( 'wpzoom_no_synonyms', sprintf( __( '%s has no keyphrase synonyms; leave synonyms out. Related keyphrases are its extra keywords and can be set.', 'wpzoom-ai-connect' ), self::NAMES[ $plugin ] ), array( 'status' => 400 ) );
		}

		$before = self::read( $plugin, $post );
		if ( 'aioseo' === $plugin ) {
			$saved = self::aioseo_write( $post, $given, $related );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
			$given = array_intersect_key( $given, array_flip( array( 'title', 'description', 'focus_keyword', 'noindex', 'related_keyphrases' ) ) );
		}
		foreach ( 'aioseo' === $plugin ? array() : $given as $field => $value ) {
			if ( 'noindex' === $field ) {
				self::write_noindex( $plugin, $post, null === $value ? null : (bool) $value );
			} elseif ( in_array( $field, array( 'title', 'description', 'focus_keyword' ), true ) ) {
				self::write_text( $plugin, $post, $field, self::text( $value ) );
			}
		}
		if ( 'yoast' === $plugin && ( null !== $synonyms || null !== $related ) ) {
			self::yoast_write_keyphrases( $post, $synonyms, $related );
		} elseif ( 'yoast' !== $plugin && 'aioseo' !== $plugin && null !== $related ) {
			$keywords = self::keywords( $plugin, $post );
			// Clearing the focus keyword moved the next one up: with a new list in the same call, it is not kept.
			$focus    = array_key_exists( 'focus_keyword', $given ) && '' === self::text( $given['focus_keyword'] ) ? '' : ( $keywords[0] ?? '' );
			$rest     = array_values( array_filter( array_column( $related, 'keyphrase' ), static function ( $k ) use ( $focus ) {
				return strtolower( $k ) !== strtolower( $focus );
			} ) );
			self::meta_write( $post, self::keys( $plugin )['focus_keyword'], implode( ',', '' === $focus ? $rest : array_merge( array( $focus ), $rest ) ) );
		}
		clean_post_cache( $post->ID );

		$out      = self::describe( $plugin, $post );
		$previous = array();
		foreach ( array_keys( $given ) as $field ) {
			if ( 'noindex' === $field ) {
				$previous[ $field ] = $before['noindex_default'] ? null : (bool) $before['noindex'];
			} elseif ( 'related_keyphrases' === $field ) {
				$previous[ $field ] = array_map( array( __CLASS__, 'related_out' ), $before['related'] );
			} else {
				$previous[ $field ] = self::text( $before[ $field ] );
			}
		}
		$out['changed']  = array_keys( $given );
		$out['previous'] = $previous;
		$saved           = __( 'Saved.', 'wpzoom-ai-connect' );
		if ( array_key_exists( 'noindex', $given ) ) {
			$saved .= ' ' . ( null === $given['noindex']
				/* translators: %s: the page's search engine visibility, e.g. "search engines may show this page." */
				? sprintf( __( 'Search engine visibility is back to the site default: %s', 'wpzoom-ai-connect' ), lcfirst( $out['search_engines'] ) )
				: ( $given['noindex'] ? __( 'This page is now hidden from search engines; it drops out of search results over the coming days or weeks.', 'wpzoom-ai-connect' ) : ( $out['noindex'] ? __( 'The page is still hidden from search engines.', 'wpzoom-ai-connect' ) : __( 'This page may now appear in search results again.', 'wpzoom-ai-connect' ) ) ) );
		}
		$out['note'] = $saved . ( isset( $out['note'] ) ? ' ' . $out['note'] : '' );
		return $out;
	}

	/* ---------- writing ---------- */

	/**
	 * related_keyphrases as passed: a list of { keyphrase, synonyms } objects or plain strings. Empty keyphrases and
	 * repeats are dropped. synonyms is null when an item leaves it out, which keeps the synonyms the keyphrase has.
	 */
	private static function related_in( string $plugin, $value ) {
		if ( ! is_array( $value ) ) {
			return new WP_Error( 'wpzoom_invalid_related', __( 'related_keyphrases must be a list, e.g. [{"keyphrase": "family trips"}]; [] removes them all.', 'wpzoom-ai-connect' ), array( 'status' => 400 ) );
		}
		$related = array();
		$seen    = array();
		foreach ( $value as $item ) {
			$keyphrase = self::text( is_array( $item ) ? ( $item['keyphrase'] ?? '' ) : $item );
			$key       = strtolower( $keyphrase );
			if ( '' === $keyphrase || isset( $seen[ $key ] ) ) {
				continue;
			}
			if ( in_array( $plugin, array( 'rank_math', 'seopress' ), true ) && false !== strpos( $keyphrase, ',' ) ) {
				/* translators: 1: the SEO plugin, Rank Math or SEOPress, 2: a keyphrase */
				return new WP_Error( 'wpzoom_invalid_related', sprintf( __( '%1$s keeps its keywords as a comma-separated list, so a keyphrase cannot contain a comma: "%2$s".', 'wpzoom-ai-connect' ), self::NAMES[ $plugin ], $keyphrase ), array( 'status' => 400 ) );
			}
			$seen[ $key ] = true;
			$related[]    = array(
				'keyphrase' => $keyphrase,
				'synonyms'  => is_array( $item ) && array_key_exists( 'synonyms', $item ) && null !== $item['synonyms'] ? self::text( $item['synonyms'] ) : null,
			);
		}
		if ( count( $related ) > self::RELATED_MAX ) {
			/* translators: %d: the number of related keyphrases allowed */
			return new WP_Error( 'wpzoom_too_many_related', sprintf( __( 'At most %d related keyphrases besides the focus keyphrase.', 'wpzoom-ai-connect' ), self::RELATED_MAX ), array( 'status' => 400 ) );
		}
		return $related;
	}

	/**
	 * Yoast SEO Premium's related keyphrases and synonyms, stored the way its editor stores them. null leaves that part
	 * as it is. A related keyphrase that was already there keeps its score and, unless new ones are passed, its synonyms.
	 */
	private static function yoast_write_keyphrases( WP_Post $post, ?string $synonyms, ?array $related ): void {
		$current = array();
		foreach ( self::yoast_related( $post ) as $item ) {
			$current[ strtolower( $item['keyphrase'] ) ] = $item;
		}
		if ( null === $related ) {
			$related = array_values( $current );
		}
		$keywords = array();
		$list     = array( null !== $synonyms ? $synonyms : ( self::yoast_synonyms( $post )[0] ?? '' ) );
		foreach ( $related as $item ) {
			$old        = $current[ strtolower( $item['keyphrase'] ) ] ?? null;
			$keywords[] = array( 'keyword' => $item['keyphrase'], 'score' => $old ? $old['score'] : 0 );
			$list[]     = $item['synonyms'] ?? ( $old ? $old['synonyms'] : '' );
		}
		$json = static function ( array $value ): string {
			return (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		};
		self::yoast_write( $post, 'focuskeywords', $keywords ? $json( $keywords ) : '' );
		self::yoast_write( $post, 'keywordsynonyms', array_filter( $list, 'strlen' ) ? $json( $list ) : '' );
	}

	/**
	 * The fields passed, saved through All in One SEO's own service in one go. An empty string clears a field (null to
	 * All in One SEO), which puts its template back. noindex null goes back to the defaults; true or false sets the
	 * post's own robots settings, starting from the defaults' other flags (nofollow and the like) when it followed them.
	 */
	private static function aioseo_write( WP_Post $post, array $given, ?array $related ) {
		$fields = array();
		foreach ( array( 'title' => 'title', 'description' => 'description', 'focus_keyword' => 'focus_keyphrase' ) as $ours => $theirs ) {
			if ( array_key_exists( $ours, $given ) ) {
				$value            = self::text( $given[ $ours ] );
				$fields[ $theirs ] = '' === $value ? null : $value;
			}
		}
		$focus = array_key_exists( 'focus_keyword', $given ) ? self::text( $given['focus_keyword'] ) : null;
		if ( null !== $related || ( null !== $focus && '' !== $focus ) ) {
			// The list passed, else the one there now (when only the focus changed): without the focus keyphrase in it.
			$now   = null === $related ? self::read( 'aioseo', $post ) : null;
			$list  = null === $related ? array_column( $now['related'], 'keyphrase' ) : array_column( $related, 'keyphrase' );
			$focus = null !== $focus ? $focus : (string) self::read( 'aioseo', $post )['focus_keyword'];
			$rest  = array_values( array_filter( $list, static function ( $k ) use ( $focus ) {
				return strtolower( $k ) !== strtolower( $focus );
			} ) );
			if ( null !== $related || count( $rest ) !== count( $list ) ) {
				$fields['additional_keyphrases'] = $rest;
			}
		}
		if ( array_key_exists( 'noindex', $given ) ) {
			if ( null === $given['noindex'] ) {
				$fields['robots'] = array( 'use_default' => true );
			} else {
				// Leaving the defaults: the post's own flags start as the defaults it had, so nofollow and the like carry on.
				$current          = self::aioseo_snapshot( $post );
				$own              = is_array( $current ) && isset( $current['robots'] ) && is_array( $current['robots'] ) ? $current['robots'] : array();
				$flags            = ! isset( $own['use_default'] ) || $own['use_default'] ? self::aioseo_default_robots( $post ) : array();
				$fields['robots'] = array_merge( $flags, array( 'use_default' => false, 'noindex' => (bool) $given['noindex'] ) );
			}
		}
		try {
			$result = self::aioseo_service()->updateSeoData( $post->ID, $fields );
		} catch ( \Throwable $e ) {
			$result = new WP_Error( 'wpzoom_aioseo_failed', __( 'All in One SEO could not save the SEO fields of this post.', 'wpzoom-ai-connect' ), array( 'status' => 500 ) );
		}
		if ( function_exists( 'aioseo' ) && isset( aioseo()->meta->metaData ) && method_exists( aioseo()->meta->metaData, 'bustPostCache' ) ) {
			aioseo()->meta->metaData->bustPostCache( $post->ID );
		}
		return is_wp_error( $result ) ? $result : true;
	}

	private static function write_text( string $plugin, WP_Post $post, string $field, string $value ): void {
		if ( 'yoast' === $plugin ) {
			$key = self::YOAST_KEYS[ $field ];
			self::yoast_write( $post, $key, $value );
			return;
		}
		if ( 'focus_keyword' === $field ) {
			// Rank Math and SEOPress keep several keywords; the first is the focus keyword. Replace that one, keep the rest.
			$keywords = self::keywords( $plugin, $post );
			$rest     = array_values( array_filter( array_slice( $keywords, 1 ), static function ( $k ) use ( $value ) {
				return strtolower( $k ) !== strtolower( $value );
			} ) );
			$value    = implode( ',', '' === $value ? $rest : array_merge( array( $value ), $rest ) );
		}
		self::meta_write( $post, self::keys( $plugin )[ $field ], $value );
	}

	/** true: noindex; false: index; null: the site default. Rank Math's other robots values are left alone. */
	private static function write_noindex( string $plugin, WP_Post $post, ?bool $noindex ): void {
		if ( 'yoast' === $plugin ) {
			self::yoast_write( $post, 'meta-robots-noindex', null === $noindex ? '' : ( $noindex ? '1' : '2' ) );
			return;
		}
		if ( 'seopress' === $plugin ) {
			self::meta_write( $post, '_seopress_robots_index', null === $noindex ? '' : ( $noindex ? 'yes' : 'index' ) );
			return;
		}
		$robots = array_values( array_diff( self::rank_math_robots( $post ), array( 'noindex', 'index' ) ) );
		if ( null !== $noindex ) {
			array_unshift( $robots, $noindex ? 'noindex' : 'index' );
		}
		if ( $robots ) {
			update_post_meta( $post->ID, 'rank_math_robots', $robots );
		} else {
			delete_post_meta( $post->ID, 'rank_math_robots' );
		}
	}

	/** A Yoast field through WPSEO_Meta when it exists (Yoast's own sanitizing); an empty value deletes it. */
	private static function yoast_write( WP_Post $post, string $key, string $value ): void {
		if ( class_exists( 'WPSEO_Meta' ) ) {
			if ( '' === $value && method_exists( 'WPSEO_Meta', 'delete' ) ) {
				WPSEO_Meta::delete( $key, $post->ID );
				return;
			}
			if ( '' !== $value && method_exists( 'WPSEO_Meta', 'set_value' ) ) {
				WPSEO_Meta::set_value( $key, $value, $post->ID ); // set_value slashes it for update_post_meta itself
				return;
			}
		}
		self::meta_write( $post, '_yoast_wpseo_' . $key, $value );
	}

	private static function meta_write( WP_Post $post, string $key, string $value ): void {
		if ( '' === $value ) {
			delete_post_meta( $post->ID, $key );
		} else {
			update_post_meta( $post->ID, $key, wp_slash( $value ) );
		}
	}
}
