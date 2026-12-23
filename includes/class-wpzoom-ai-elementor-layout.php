<?php
/**
 * The layout of a page built with Elementor: moves, copies and removes its sections, columns, containers and widgets.
 *
 * Works on the elements a page already has, so a copy keeps the original's styling and nothing new gets onto the site.
 * The nesting rules are the Elementor editor's own: columns only in sections, widgets in columns or containers, one
 * level of inner sections. All steps of a call are checked before the page is saved, so a call changes everything it
 * says or nothing.
 *
 * Each save keeps the layout it replaced for 30 days (a transient, compressed) and returns an "undo" key for it.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPZOOM_AI_Elementor_Layout {

	const ACTIONS   = array( 'move', 'duplicate', 'remove' );
	const POSITIONS = array( 'before', 'after', 'first_inside', 'last_inside' );

	/** Steps in one call. */
	const MAX_ACTIONS = 20;

	/** Columns in one section, as in the editor. */
	const MAX_COLUMNS = 10;

	/** Settings that hold the words a widget shows, most telling first, for the outline. */
	const TEXT_SETTINGS = array( 'title', 'title_text', 'text', 'editor', 'heading', 'name', 'tab_title', 'caption', 'description', 'description_text', 'content', 'shortcode', 'html' );

	/* ----- reading ----- */

	/** Every element of the page as a tree: id, type, a few words of its text, how wide a column is, what is inside. */
	public static function outline( array $elements ): array {
		$out = array();
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) || empty( $element['id'] ) ) {
				continue;
			}
			$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
			$kind     = self::kind( $element );
			$row      = array( 'id' => (string) $element['id'], 'type' => self::type( $element ) );
			if ( ! empty( $settings['_title'] ) && is_string( $settings['_title'] ) ) {
				$row['name'] = $settings['_title'];
			}
			if ( 'widget' === $kind ) {
				$text = self::text( $settings );
				if ( '' !== $text ) {
					$row['text'] = $text;
				}
			} elseif ( 'column' === $kind ) {
				$row['width'] = (float) ( ! empty( $settings['_inline_size'] ) ? $settings['_inline_size'] : ( $settings['_column_size'] ?? 100 ) ) . '%';
			} elseif ( 'container' === $kind ) {
				$row['direction'] = 'grid' === ( $settings['container_type'] ?? '' ) ? 'grid' : (string) ( ! empty( $settings['flex_direction'] ) ? $settings['flex_direction'] : 'column' );
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) && 'atomic' !== $kind ) {
				$row['inside'] = self::outline( $element['elements'] );
			}
			$out[] = $row;
		}
		return $out;
	}

	private static function text( array $settings ): string {
		foreach ( self::TEXT_SETTINGS as $name ) {
			if ( isset( $settings[ $name ] ) && is_string( $settings[ $name ] ) ) {
				$text = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $settings[ $name ] ) ) );
				if ( '' !== $text ) {
					return wp_html_excerpt( $text, 80, '…' );
				}
			}
		}
		return '';
	}

	/** section, column, container, widget, or atomic (Elementor 4's own elements). */
	private static function kind( array $element ): string {
		return WPZOOM_AI_Elementor::is_atomic( $element ) ? 'atomic' : (string) ( $element['elType'] ?? '' );
	}

	private static function type( array $element ): string {
		return (string) ( $element['widgetType'] ?? $element['elType'] ?? 'element' );
	}

	/** "heading "About us" (a1b2c3)", for messages. */
	private static function describe( array $element ): string {
		$text = self::text( isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array() );
		return self::type( $element ) . ( '' !== $text ? ' "' . $text . '"' : '' ) . ' (' . ( $element['id'] ?? '' ) . ')';
	}

	/* ----- the tree: a path is the list of indexes that leads to an element ----- */

	/** @return int[]|null */
	private static function path( array $elements, string $id ) {
		foreach ( $elements as $index => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['id'] ) && (string) $element['id'] === $id ) {
				return array( $index );
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$below = self::path( $element['elements'], $id );
				if ( null !== $below ) {
					return array_merge( array( $index ), $below );
				}
			}
		}
		return null;
	}

	/** The element at a path, by reference. */
	private static function &at( array &$elements, array $path ) {
		$index = array_shift( $path );
		if ( ! $path ) {
			return $elements[ $index ];
		}
		return self::at( $elements[ $index ]['elements'], $path );
	}

	/** Puts an element into the list under $parent (an empty path is the page itself) at an index. */
	private static function insert( array &$elements, array $parent, int $index, array $element ): void {
		if ( ! $parent ) {
			array_splice( $elements, $index, 0, array( $element ) );
			return;
		}
		$box = &self::at( $elements, $parent );
		if ( empty( $box['elements'] ) || ! is_array( $box['elements'] ) ) {
			$box['elements'] = array();
		}
		array_splice( $box['elements'], $index, 0, array( $element ) );
	}

	private static function cut( array &$elements, array $path ): void {
		$index = array_pop( $path );
		if ( ! $path ) {
			array_splice( $elements, $index, 1 );
			return;
		}
		$box = &self::at( $elements, $path );
		array_splice( $box['elements'], $index, 1 );
	}

	/** Every element id, in page order. */
	private static function ids( array $elements ): array {
		$ids = array();
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			$ids[] = (string) ( $element['id'] ?? '' );
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$ids = array_merge( $ids, self::ids( $element['elements'] ) );
			}
		}
		return $ids;
	}

	/** Whether an element holds one of a kind, at any depth. */
	private static function holds( array $element, string $kind ): bool {
		foreach ( (array) ( $element['elements'] ?? array() ) as $child ) {
			if ( is_array( $child ) && ( self::kind( $child ) === $kind || self::holds( $child, $kind ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Widgets whose plugin is inactive: Elementor drops them from the page on every save. */
	private static function unregistered( array $elements ): array {
		$types = array();
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( ! WPZOOM_AI_Elementor::instance( $element ) ) {
				$types[] = self::type( $element );
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$types = array_merge( $types, self::unregistered( $element['elements'] ) );
			}
		}
		return array_values( array_unique( $types ) );
	}

	/* ----- nesting rules ----- */

	/** Why an element cannot go under a parent (null: the page itself), or '' when it can. */
	private static function refusal( ?array $parent, array $element ): string {
		$kind = self::kind( $element );
		if ( null === $parent ) {
			return in_array( $kind, array( 'section', 'container' ), true )
				? ''
				: __( 'only sections and containers go directly on the page; choose a place inside a column or container', 'wpzoom-ai-connect' );
		}
		switch ( self::kind( $parent ) ) {
			case 'section':
				if ( 'column' !== $kind ) {
					return __( 'a section holds only columns; choose a place inside one of its columns', 'wpzoom-ai-connect' );
				}
				if ( count( (array) ( $parent['elements'] ?? array() ) ) >= self::MAX_COLUMNS ) {
					return __( 'a section holds 10 columns at most', 'wpzoom-ai-connect' );
				}
				return ! empty( $parent['isInner'] ) && self::holds( $element, 'section' )
					? __( 'an inner section cannot hold another inner section', 'wpzoom-ai-connect' )
					: '';
			case 'column':
				if ( 'widget' === $kind ) {
					return '';
				}
				if ( 'section' === $kind ) {
					return ! empty( $parent['isInner'] ) || self::holds( $element, 'section' )
						? __( 'an inner section cannot hold another inner section', 'wpzoom-ai-connect' )
						: '';
				}
				return __( 'a column holds widgets and inner sections', 'wpzoom-ai-connect' );
			case 'container':
				return in_array( $kind, array( 'widget', 'container' ), true ) ? '' : __( 'a container holds widgets and other containers', 'wpzoom-ai-connect' );
			case 'atomic':
				return __( 'that place is inside an Elementor 4 atomic element, which is changed in the Elementor editor', 'wpzoom-ai-connect' );
			default:
				return __( 'widgets hold no other elements', 'wpzoom-ai-connect' );
		}
	}

	/** An element's "inner" marks for the place it is in. */
	private static function mark_inner( array &$element, ?array $parent ): void {
		$kind = self::kind( $element );
		if ( 'section' === $kind ) {
			$element['isInner'] = null !== $parent;
			foreach ( (array) ( $element['elements'] ?? array() ) as $index => $column ) {
				$element['elements'][ $index ]['isInner'] = null !== $parent;
			}
		} elseif ( 'column' === $kind ) {
			$element['isInner'] = ! empty( $parent['isInner'] );
		} elseif ( 'container' === $kind ) {
			$element['isInner'] = null !== $parent;
		}
	}

	/** Equal widths for a section's columns, as the editor does when their number changes. */
	private static function even_columns( array &$section ): void {
		$count = count( (array) ( $section['elements'] ?? array() ) );
		if ( ! $count ) {
			return;
		}
		$section['settings']              = isset( $section['settings'] ) && is_array( $section['settings'] ) ? $section['settings'] : array();
		$section['settings']['structure'] = $count . '0';
		foreach ( $section['elements'] as $index => $column ) {
			$settings                 = isset( $column['settings'] ) && is_array( $column['settings'] ) ? $column['settings'] : array();
			$settings['_column_size'] = (int) floor( 100 / $count );
			unset( $settings['_inline_size'] );
			$section['elements'][ $index ]['settings'] = $settings;
		}
	}

	/** New ids for an element and everything in it. */
	private static function renew_ids( array &$element, array &$taken ): void {
		do {
			$id = substr( md5( wp_generate_uuid4() ), 0, 7 );
		} while ( isset( $taken[ $id ] ) );
		$taken[ $id ]  = true;
		$element['id'] = $id;
		foreach ( (array) ( $element['elements'] ?? array() ) as $index => $child ) {
			if ( is_array( $child ) ) {
				self::renew_ids( $element['elements'][ $index ], $taken );
			}
		}
	}

	/* ----- changing ----- */

	private static function bad( string $message ): WP_Error {
		return new WP_Error( 'wpzoom_bad_layout', $message, array( 'status' => 400 ) );
	}

	/** Carries out one step on the elements. Returns what was done, or an error that names the step. */
	private static function step( array &$elements, array $step, string $where ) {
		$action = (string) ( $step['action'] ?? '' );
		$id     = (string) ( $step['element_id'] ?? '' );
		$target = (string) ( $step['target_id'] ?? '' );
		$place  = (string) ( $step['position'] ?? '' );
		if ( ! in_array( $action, self::ACTIONS, true ) ) {
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: the actions, comma-separated */ __( '%1$s: "action" is one of %2$s.', 'wpzoom-ai-connect' ), $where, implode( ', ', self::ACTIONS ) ) );
		}
		$path = self::path( $elements, $id );
		if ( null === $path ) {
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: element ID */ __( '%1$s: no element with id "%2$s" on this page. Read the ids with wpzoom/get-elementor-page and layout: true.', 'wpzoom-ai-connect' ), $where, $id ) );
		}
		$element     = self::at( $elements, $path );
		$parent_path = array_slice( $path, 0, -1 );
		$parent      = $parent_path ? self::at( $elements, $parent_path ) : null;
		$kind        = self::kind( $element );
		if ( 'atomic' === $kind || ( 'duplicate' === $action && self::holds( $element, 'atomic' ) ) ) {
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: the element */ __( '%1$s: %2$s is or holds an Elementor 4 atomic element; change it with Elementor\'s own abilities or in the editor.', 'wpzoom-ai-connect' ), $where, self::describe( $element ) ) );
		}
		if ( $parent && 'widget' === self::kind( $parent ) ) {
			// Tabs, accordions and carousels pair each container with an item of their own list.
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: the element, 3: the widget it is in */ __( '%1$s: %2$s is one of the panels of %3$s; panels are added, moved and removed in the Elementor editor.', 'wpzoom-ai-connect' ), $where, self::describe( $element ), self::describe( $parent ) ) );
		}
		$done = array( 'action' => $action, 'element' => self::describe( $element ) );

		if ( 'move' !== $action && '' === $target && '' !== $place ) {
			return self::bad( sprintf( /* translators: %s: the step's path in the request */ __( '%s: "position" needs a "target_id".', 'wpzoom-ai-connect' ), $where ) );
		}

		if ( 'remove' === $action ) {
			if ( ! $parent && 1 === count( $elements ) ) {
				return self::bad( sprintf( /* translators: %s: the step's path in the request */ __( '%s: this is the only section on the page; the page would be empty.', 'wpzoom-ai-connect' ), $where ) );
			}
			if ( 'column' === $kind && 1 === count( (array) ( $parent['elements'] ?? array() ) ) ) {
				return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: section ID */ __( '%1$s: this is the only column of its section; remove the section (%2$s) instead.', 'wpzoom-ai-connect' ), $where, $parent['id'] ) );
			}
			self::cut( $elements, $path );
			if ( 'column' === $kind ) {
				$section = &self::at( $elements, $parent_path );
				self::even_columns( $section );
				$done['columns'] = __( 'The columns left in the section now have equal widths.', 'wpzoom-ai-connect' );
			}
			return $done;
		}

		if ( 'duplicate' === $action && '' === $target ) {
			$target = $id;
			$place  = 'after';
		}
		if ( '' === $target || ! in_array( $place, self::POSITIONS, true ) ) {
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: the positions, comma-separated */ __( '%1$s: say where with "target_id" and "position" (%2$s).', 'wpzoom-ai-connect' ), $where, implode( ', ', self::POSITIONS ) ) );
		}
		$target_path = self::path( $elements, $target );
		if ( null === $target_path ) {
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: element ID */ __( '%1$s: no element with id "%2$s" on this page. Read the ids with wpzoom/get-elementor-page and layout: true.', 'wpzoom-ai-connect' ), $where, $target ) );
		}
		if ( 'move' === $action && array_slice( $target_path, 0, count( $path ) ) === $path ) {
			return self::bad( sprintf( /* translators: %s: the step's path in the request */ __( '%s: an element cannot be moved next to or into itself.', 'wpzoom-ai-connect' ), $where ) );
		}

		if ( 'move' === $action ) {
			self::cut( $elements, $path );
			$target_path = self::path( $elements, $target );
		} else {
			$taken = array_fill_keys( self::ids( $elements ), true );
			self::renew_ids( $element, $taken );
		}
		$inside = in_array( $place, array( 'first_inside', 'last_inside' ), true );
		$into   = $inside ? $target_path : array_slice( $target_path, 0, -1 );
		$box    = $into ? self::at( $elements, $into ) : null;
		if ( $inside ) {
			$index = 'first_inside' === $place ? 0 : count( (array) ( $box['elements'] ?? array() ) );
		} else {
			$index = end( $target_path ) + ( 'after' === $place ? 1 : 0 );
		}
		// The same box it came from holds it already, whatever the rules say about new arrivals.
		$same = ( $box['id'] ?? null ) === ( $parent['id'] ?? null );
		if ( ! $same || 'duplicate' === $action ) {
			$refusal = self::refusal( $box, $element );
			if ( '' !== $refusal ) {
				return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: the element, 3: the reason */ __( '%1$s: %2$s cannot go there: %3$s.', 'wpzoom-ai-connect' ), $where, self::describe( $element ), $refusal ) );
			}
		}
		if ( 'move' === $action && ! $same && 'column' === $kind && 1 === count( (array) $parent['elements'] ) ) {
			return self::bad( sprintf( /* translators: 1: the step's path in the request, 2: section ID */ __( '%1$s: this is the only column of its section; move its widgets, or the section (%2$s), instead.', 'wpzoom-ai-connect' ), $where, $parent['id'] ) );
		}
		self::mark_inner( $element, $box );
		self::insert( $elements, $into, $index, $element );

		if ( 'column' === $kind && ( ! $same || 'duplicate' === $action ) ) {
			$sections = array( (string) $box['id'] );
			if ( 'move' === $action ) {
				$sections[] = (string) $parent['id'];
			}
			foreach ( $sections as $section_id ) {
				$section = &self::at( $elements, self::path( $elements, $section_id ) );
				self::even_columns( $section );
				unset( $section );
			}
			$done['columns'] = __( 'The columns of the section now have equal widths.', 'wpzoom-ai-connect' );
		}
		if ( 'duplicate' === $action ) {
			$done['copy'] = self::outline( array( self::at( $elements, self::path( $elements, $element['id'] ) ) ) )[0];
		}
		return $done;
	}

	/* ----- undo ----- */

	private static function undo_name( int $post_id, string $key ): string {
		return 'wpzoom_ai_layout_' . $post_id . '_' . $key;
	}

	/** Keeps a layout for 30 days and returns its key, or '' when it could not be stored. */
	private static function keep( int $post_id, array $elements ): string {
		$json = wp_json_encode( $elements );
		if ( ! is_string( $json ) ) {
			return '';
		}
		$key  = strtolower( wp_generate_password( 12, false ) );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- compressed data in a text column
		$data = function_exists( 'gzcompress' ) ? 'gz:' . base64_encode( (string) gzcompress( $json ) ) : $json;
		return set_transient( self::undo_name( $post_id, $key ), $data, 30 * DAY_IN_SECONDS ) ? $key : '';
	}

	/** @return array|null */
	private static function kept( int $post_id, string $key ) {
		$data = preg_match( '/^[a-z0-9]{12}$/', $key ) ? get_transient( self::undo_name( $post_id, $key ) ) : false;
		if ( ! is_string( $data ) ) {
			return null;
		}
		if ( 0 === strpos( $data, 'gz:' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$data = function_exists( 'gzuncompress' ) ? gzuncompress( (string) base64_decode( substr( $data, 3 ) ) ) : false;
		}
		$elements = is_string( $data ) ? json_decode( $data, true ) : null;
		return is_array( $elements ) ? $elements : null;
	}

	/* ----- the ability ----- */

	/** Moves, copies and removes elements of one page, or puts back the layout an earlier call replaced ("undo"). */
	public static function arrange( array $in ) {
		$post_id  = (int) ( $in['post_id'] ?? 0 );
		$document = WPZOOM_AI_Elementor::document( $post_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}
		$edited = WPZOOM_AI_Elementor::edited_since( $document->get_post(), $in );
		if ( $edited ) {
			return $edited;
		}
		$undo  = (string) ( $in['undo'] ?? '' );
		$steps = array_values( (array) ( $in['actions'] ?? array() ) );
		if ( ( '' === $undo ) === ! $steps ) {
			return self::bad( __( 'Pass "actions": a list of { "action", "element_id", "target_id", "position" }, or "undo" with the key an earlier change returned.', 'wpzoom-ai-connect' ) );
		}
		if ( count( $steps ) > self::MAX_ACTIONS ) {
			return self::bad( sprintf( /* translators: %d: number of steps */ __( 'At most %d actions in one call.', 'wpzoom-ai-connect' ), self::MAX_ACTIONS ) );
		}

		$before = (array) $document->get_elements_data();
		$gone   = self::unregistered( $before );
		if ( $gone ) {
			return new WP_Error( 'wpzoom_unknown_widget', sprintf( /* translators: %s: widget types, comma-separated */ __( 'This page has widgets whose plugin is inactive (%s). Elementor would drop them when the page is saved, so its layout is not changed here. Activate the plugin that adds them, or remove them in the Elementor editor first.', 'wpzoom-ai-connect' ), implode( ', ', $gone ) ), array( 'status' => 409 ) );
		}

		$done = array();
		if ( '' !== $undo ) {
			$elements = self::kept( $post_id, $undo );
			if ( null === $elements ) {
				return self::bad( __( 'That layout is no longer kept (30 days). The page\'s revisions in the Elementor editor (History → Revisions) may still have it.', 'wpzoom-ai-connect' ) );
			}
			$done[] = array( 'action' => 'undo' );
		} else {
			$elements = $before;
			foreach ( $steps as $n => $step ) {
				$result = self::step( $elements, (array) $step, "actions[{$n}]" );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$done[] = $result;
			}
		}

		$key = self::keep( $post_id, $before );
		if ( ! WPZOOM_AI_Elementor::save( $document, $elements ) ) {
			return new WP_Error( 'wpzoom_save_failed', __( 'Elementor did not save the page (it may be locked by someone editing it, or you lack permission).', 'wpzoom-ai-connect' ), array( 'status' => 500 ) );
		}
		if ( self::ids( (array) $document->get_elements_data() ) !== self::ids( $elements ) ) {
			WPZOOM_AI_Elementor::save( $document, $before );
			return new WP_Error( 'wpzoom_save_failed', __( 'Elementor saved a different layout than the one asked for, so the page was put back as it was.', 'wpzoom-ai-connect' ), array( 'status' => 500 ) );
		}
		clean_post_cache( $post_id );
		$post = get_post( $post_id );
		$out  = array(
			'post_id'  => $post_id,
			'link'     => get_permalink( $post ),
			'modified' => $post->post_modified,
			'done'     => $done,
			'note'     => __( 'Saved through Elementor. Look at the page on desktop and phone: a different number of columns or a copy in a row can change how things line up.', 'wpzoom-ai-connect' ),
		);
		if ( '' !== $key ) {
			$out['undo'] = $key;
		}
		return $out;
	}
}
