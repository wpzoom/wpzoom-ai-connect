<?php
/**
 * Renders one catalog section: the demo's own block markup with copy, photos, the site palette and the display
 * heading weight swapped in for the extractor's sentinels.
 *
 * Ported from Inspiro Starter Sites 1.5.1, components/importer/inc/Ai/Catalog/SectionRenderer.php, with one
 * addition: the `rebuild_buttons` option (false keeps the demo's buttons as they are, so a block theme's own
 * button style applies). Everything else, the constants and the `.iss-ai-cs` wrapper classes included, is kept as
 * in the source: the stylesheet in WPZOOM_AI_Catalog::css() relies on them. Keep the two in step.
 *
 * Output is native block markup that stays valid in the editor: only text, attribute values that mirror each
 * other in the block comment and the saved HTML, and whole repeatable items are ever changed, plus buttons, which
 * are rebuilt without the demo's own styling so every section shares the site's button style.
 *
 * @package WPZOOM_AI_Connect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns one catalog section into block markup: fills in the content, images, links and colors.
 */
class WPZOOM_AI_Section_Renderer {

	const ID_BASE = 900000000;

	/** Blocks that disappear when their text is empty. */
	const TEXT_BLOCKS = array( 'core/heading', 'core/paragraph', 'core/button', 'core/list-item', 'core/accordion-heading' );

	/** Containers that disappear when every child was pruned. */
	const EMPTY_DROP = array( 'core/columns', 'core/buttons', 'core/list', 'core/gallery', 'core/social-links', 'core/accordion' );

	/** Palette roles and theme color slugs that paint a dark ground. */
	const DARK_ROLES = array( 'dark', 'accent', 'accentdark', 'black', 'primary', 'secondary', 'header-footer' );

	/** Palette roles and theme color slugs that paint a light ground. */
	const LIGHT_ROLES = array( 'surface', 'accentlight', 'white', 'background', 'base' );

	/**
	 * Role => hex.
	 *
	 * @var array
	 */
	private $palette;

	/**
	 * Display heading weight, '' keeps the demo's.
	 *
	 * @var string
	 */
	private $weight;

	/**
	 * Page slug => URL.
	 *
	 * @var array
	 */
	private $links;

	/**
	 * ( string $query, string $orientation ) : array{id:int,url:string}|null.
	 *
	 * @var callable|null
	 */
	private $resolve_image;

	/**
	 * ( string $url ) : array{id:int,url:string}|null — local copy of a demo asset.
	 *
	 * @var callable|null
	 */
	private $resolve_asset;

	/**
	 * Query used when the content gave none.
	 *
	 * @var string
	 */
	private $fallback_query;

	/**
	 * WPZOOM Forms form ID, 0 drops the form block.
	 *
	 * @var int
	 */
	private $form_id;

	/**
	 * Network => profile URL; null keeps the demo's social icons.
	 *
	 * @var array|null
	 */
	private $social;

	/**
	 * Whether to rebuild the buttons.
	 *
	 * True: every button becomes a plain core button in one of the catalog's three roles, painted by the site's
	 * button style (WPZOOM_AI_Catalog::css()). False: every button becomes a plain core button with none of the
	 * demo's styling (only is-style-outline survives), so the theme's own button style paints it.
	 *
	 * @var bool
	 */
	private $rebuild_buttons;

	/**
	 * Per-render state: the flattened content, by path.
	 *
	 * @var array
	 */
	private $flat = array();

	/**
	 * Per-render state: how many items each collection has, by path.
	 *
	 * @var array
	 */
	private $counts = array();

	/**
	 * Sets up a renderer for the sections of one design.
	 *
	 * @param array $args {
	 *     Settings for the renderer.
	 *
	 *     @type array    $palette         Role => hex, see WPZOOM_AI_Catalog::palette().
	 *     @type string   $weight          Display heading weight (300-800) or ''.
	 *     @type array    $links           Page slug => URL.
	 *     @type callable $resolve_image   Photo resolver.
	 *     @type callable $resolve_asset   Asset resolver (local copy of a demo file).
	 *     @type string   $fallback_query  Photo query when a slot has none.
	 *     @type int      $form_id         Form for contact sections.
	 *     @type array    $social          Network => URL: social icons show only these ([] = none).
	 *     @type bool     $rebuild_buttons Default true; false leaves the buttons to the theme's style.
	 * }
	 */
	public function __construct( array $args ) {
		$this->palette         = isset( $args['palette'] ) ? $args['palette'] : WPZOOM_AI_Catalog::palette( '#0bb4aa' );
		$this->weight          = isset( $args['weight'] ) && preg_match( '/^[1-9]00$/', (string) $args['weight'] ) ? (string) $args['weight'] : '';
		$this->links           = isset( $args['links'] ) ? $args['links'] : array();
		$this->resolve_image   = isset( $args['resolve_image'] ) ? $args['resolve_image'] : null;
		$this->resolve_asset   = isset( $args['resolve_asset'] ) ? $args['resolve_asset'] : null;
		$this->fallback_query  = isset( $args['fallback_query'] ) ? (string) $args['fallback_query'] : 'modern interior';
		$this->form_id         = isset( $args['form_id'] ) ? (int) $args['form_id'] : 0;
		$this->social          = isset( $args['social'] ) && is_array( $args['social'] ) ? $args['social'] : null;
		$this->rebuild_buttons = ! isset( $args['rebuild_buttons'] ) || (bool) $args['rebuild_buttons'];
	}

	/**
	 * Renders one catalog section to block markup.
	 *
	 * @param array $section Catalog entry (fields, markup, ids, source_theme).
	 * @param array $content Content keyed by field name.
	 *
	 * @return string Block markup ('' when nothing renders).
	 */
	public function render( array $section, array $content ) {
		$this->flat   = array();
		$this->counts = array();
		$this->flatten( isset( $section['fields'] ) ? (array) $section['fields'] : array(), $content, '' );

		$tone   = isset( $section['tone'] ) ? $section['tone'] : 'light';
		$blocks = array();
		foreach ( parse_blocks( (string) $section['markup'] ) as $block ) {
			if ( empty( $block['blockName'] ) ) {
				continue;
			}
			$block = $this->prune( $block );
			if ( null !== $block ) {
				$blocks[] = $this->buttons( $block, in_array( $tone, array( 'dark', 'image', 'accent' ), true ) );
			}
		}
		if ( ! $blocks ) {
			return '';
		}

		$this->wrap_class( $blocks[0], isset( $section['source_theme'] ) ? $section['source_theme'] : 'lite' );

		$markup = serialize_blocks( $blocks );
		$images = $this->resolve_images( $section, $markup );
		$assets = $this->resolve_assets( $section, $markup );

		return $this->substitute( $markup, $section, $images, $assets );
	}

	/*
	 * ------------------------------------------------------------------
	 * Content
	 * ----------------------------------------------------------------
	 */

	/**
	 * Content → path-keyed scalars ("t:items.2.title") + collection counts.
	 *
	 * @param array  $fields The field definitions.
	 * @param mixed  $content The content of the section.
	 * @param string $prefix The path prefix.
	 */
	private function flatten( array $fields, $content, $prefix ) {
		$content = is_array( $content ) ? $content : array();

		foreach ( $fields as $name => $field ) {
			$path  = $prefix . $name;
			$value = isset( $content[ $name ] ) ? $content[ $name ] : null;

			switch ( isset( $field['type'] ) ? $field['type'] : '' ) {
				case 'text':
					$this->flat[ 't:' . $path ] = is_scalar( $value ) ? $this->clean( $value ) : '';
					break;

				case 'button':
					$label                      = is_array( $value ) ? ( isset( $value['label'] ) ? $value['label'] : ( isset( $value['text'] ) ? $value['text'] : '' ) ) : $value;
					$href                       = is_array( $value ) && isset( $value['href'] ) ? $value['href'] : '';
					$this->flat[ 't:' . $path ] = is_scalar( $label ) ? $this->clean( $label ) : '';
					$this->flat[ 'h:' . $path ] = is_scalar( $href ) ? trim( (string) $href ) : '';
					break;

				case 'image':
					$this->image_value( $path, $value, isset( $field['orientation'] ) ? $field['orientation'] : 'landscape' );
					break;

				case 'items':
					$list                  = is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
					$list                  = array_slice( $list, 0, isset( $field['max'] ) ? (int) $field['max'] : count( $list ) );
					$this->counts[ $path ] = count( $list );
					foreach ( $list as $k => $item ) {
						$this->flatten( isset( $field['fields'] ) ? (array) $field['fields'] : array(), $item, $path . '.' . $k . '.' );
					}
					break;

				case 'list':
					$list                  = is_array( $value ) ? array_values( array_filter( array_map( array( $this, 'clean' ), array_filter( $value, 'is_scalar' ) ), 'strlen' ) ) : array();
					$list                  = array_slice( $list, 0, isset( $field['max'] ) ? (int) $field['max'] : count( $list ) );
					$this->counts[ $path ] = count( $list );
					foreach ( $list as $k => $text ) {
						$this->flat[ 't:' . $path . '.' . $k ] = $text;
					}
					break;

				case 'gallery':
					$list = is_array( $value ) ? array_values( $value ) : array();
					$list = array_slice( $list, 0, isset( $field['max'] ) ? (int) $field['max'] : count( $list ) );
					if ( ! $list && isset( $field['min'] ) ) {
						$list = array_fill( 0, (int) $field['min'], '' );
					}
					$this->counts[ $path ] = count( $list );
					foreach ( $list as $k => $item ) {
						$this->image_value( $path . '.' . $k, $item, isset( $field['orientation'] ) ? $field['orientation'] : 'landscape' );
					}
					break;
			}
		}
	}

	/**
	 * The image query and alt text for a photo slot.
	 *
	 * @param string $path The path of the slot.
	 * @param mixed  $value A query string, or an array with query and alt.
	 * @param string $orientation Landscape, portrait or square.
	 */
	private function image_value( $path, $value, $orientation ) {
		$query = is_array( $value ) ? ( isset( $value['query'] ) ? $value['query'] : '' ) : $value;
		$query = is_scalar( $query ) ? $this->clean( $query ) : '';
		$alt   = is_array( $value ) && isset( $value['alt'] ) && is_scalar( $value['alt'] ) ? $this->clean( $value['alt'] ) : $query;

		$this->flat[ 'q:' . $path ] = $query;
		$this->flat[ 'o:' . $path ] = in_array( $orientation, array( 'landscape', 'portrait', 'square' ), true ) ? $orientation : 'landscape';
		$this->flat[ 'a:' . $path ] = $alt;
	}

	/**
	 * Plain copy: no markup, no sentinel look-alikes; "\n" survives as a deliberate line break.
	 *
	 * @param mixed $text The copy to clean.
	 */
	public function clean( $text ) {
		$text = wp_strip_all_tags( str_replace( array( '\\n', '\n' ), "\n", (string) $text ) );
		$text = str_replace( '%%', '%', $text );
		$text = preg_replace( '/[ \t\r\x{00A0}]+/u', ' ', $text );
		$text = preg_replace( '/ *\n+ */u', "\n", (string) $text );
		return trim( (string) $text );
	}

	/*
	 * ------------------------------------------------------------------
	 * Structure
	 * ----------------------------------------------------------------
	 */

	/**
	 * Drop items beyond the content's count and text blocks it left empty; containers emptied by that go too.
	 * Returns null to drop the block.
	 *
	 * @param array $block The parsed block.
	 */
	private function prune( array $block ) {
		$name = (string) $block['blockName'];

		if ( isset( $block['attrs']['metadata']['issItem'] ) ) {
			$path = (string) $block['attrs']['metadata']['issItem'];
			$dot  = strrpos( $path, '.' );
			$coll = substr( $path, 0, $dot );
			if ( (int) substr( $path, $dot + 1 ) >= ( isset( $this->counts[ $coll ] ) ? $this->counts[ $coll ] : 0 ) ) {
				return null;
			}
			unset( $block['attrs']['metadata']['issItem'] );
			if ( empty( $block['attrs']['metadata'] ) ) {
				unset( $block['attrs']['metadata'] );
			}
		}

		if ( in_array( $name, self::TEXT_BLOCKS, true ) && preg_match( '/%%iss:t:([^%]+)%%/', (string) $block['innerHTML'], $m ) ) {
			if ( '' === ( isset( $this->flat[ 't:' . $m[1] ] ) ? $this->flat[ 't:' . $m[1] ] : '' ) ) {
				return null;
			}
		}

		if ( 'wpzoom-forms/form-block' === $name && ! $this->form_id ) {
			return null;
		}

		// A real business's profiles only, never the demo's icon row.
		if ( 'core/social-link' === $name && null !== $this->social ) {
			$service = isset( $block['attrs']['service'] ) ? (string) $block['attrs']['service'] : '';
			if ( ! isset( $this->social[ $service ] ) ) {
				return null;
			}
			$block['attrs']['url'] = $this->social[ $service ];
		}

		if ( ! empty( $block['innerBlocks'] ) ) {
			$kept    = array();
			$content = array();
			$i       = 0;
			foreach ( $block['innerContent'] as $chunk ) {
				if ( is_string( $chunk ) ) {
					$content[] = $chunk;
					continue;
				}
				$child = isset( $block['innerBlocks'][ $i ] ) ? $this->prune( $block['innerBlocks'][ $i ] ) : null;
				++$i;
				if ( null !== $child ) {
					$kept[]    = $child;
					$content[] = null;
				}
			}
			$block['innerBlocks']  = $kept;
			$block['innerContent'] = $content;
			if ( ! $kept && in_array( $name, self::EMPTY_DROP, true ) ) {
				return null;
			}
		}

		return $block;
	}

	/*
	 * ------------------------------------------------------------------
	 * Buttons
	 * ----------------------------------------------------------------
	 */

	/**
	 * Every demo styled its buttons its own way (radius, size, case, colors, glass). Rebuild each one as a plain
	 * core button with one of three roles (a filled call to action, a secondary outline, a text link) plus the
	 * ground it sits on, and let the site's button style paint them all.
	 *
	 * @param array $block Block.
	 * @param bool  $dark  Whether the block sits on a dark ground.
	 *
	 * @return array
	 */
	private function buttons( array $block, $dark ) {
		if ( 'core/button' === $block['blockName'] ) {
			return $this->button( $block, $dark );
		}

		$ground = $this->ground( $block );
		$dark   = null === $ground ? $dark : $ground;
		foreach ( $block['innerBlocks'] as $i => $child ) {
			$block['innerBlocks'][ $i ] = $this->buttons( $child, $dark );
		}
		return $block;
	}

	/**
	 * Restyles a link button block to match a dark or light ground.
	 *
	 * @param array     $block The parsed block.
	 * @param bool|null $dark True for a dark ground, false for a light one, null when unknown.
	 */
	private function button( array $block, $dark ) {
		$html = (string) $block['innerHTML'];
		if ( ! preg_match( '#^(\s*)<div\b[^>]*>\s*<a\b([^>]*)>(.*)</a>\s*</div>(\s*)$#s', $html, $m ) ) {
			return $block; // Not a link button: left as designed.
		}

		$attrs = $block['attrs'];
		$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
		$fill  = isset( $attrs['style']['color']['background'] ) ? (string) $attrs['style']['color']['background'] : '';
		if ( preg_match( '/\bis-style-outline\b|\bglass-button\b/', $class ) ) {
			$role = 'is-style-outline';
		} elseif ( 'transparent' === $fill || preg_match( '/^%%iss:c:[a-z]+:00%%$/', $fill ) ) {
			$role = 'iss-btn-link';
		} else {
			$role = 'is-style-fill';
		}
		if ( $this->rebuild_buttons ) {
			$class = $role . ' iss-btn' . ( $dark ? ' iss-btn-on-dark' : '' );
		} else {
			// The theme's buttons: a filled call to action, or its outline style for the secondary action and text link.
			$class = 'is-style-fill' === $role ? '' : 'is-style-outline';
		}

		$kept = '' !== $class ? array( 'className' => $class ) : array();
		if ( isset( $attrs['width'] ) && in_array( (int) $attrs['width'], array( 25, 50, 75, 100 ), true ) ) {
			$kept['width'] = (int) $attrs['width'];
		}
		if ( ! empty( $attrs['metadata'] ) ) {
			$kept['metadata'] = $attrs['metadata'];
		}

		// Exactly what core's button save() writes for these attributes.
		$wrap = 'wp-block-button' . ( isset( $kept['width'] ) ? ' has-custom-width wp-block-button__width-' . $kept['width'] : '' ) . ( '' !== $class ? ' ' . $class : '' );
		$href = preg_match( '/\shref="([^"]*)"/', $m[2], $h ) ? ' href="' . $h[1] . '"' : '';
		$html = $m[1] . '<div class="' . $wrap . '"><a class="wp-block-button__link wp-element-button"' . $href . '>' . $m[3] . '</a></div>' . $m[4];

		$block['attrs']        = $kept;
		$block['innerHTML']    = $html;
		$block['innerContent'] = array( $html );
		return $block;
	}

	/**
	 * Whether a block paints a dark (true) or light (false) ground, or null when it paints none and its parent's
	 * ground shows through.
	 *
	 * @param array $block The parsed block.
	 */
	private function ground( array $block ) {
		$attrs = $block['attrs'];
		if ( 'core/cover' === $block['blockName'] ) {
			return true; // A photo under a scrim: the demos set white text on every one.
		}
		if ( ! empty( $attrs['gradient'] ) || ! empty( $attrs['style']['color']['gradient'] ) ) {
			return null;
		}
		if ( ! empty( $attrs['backgroundColor'] ) ) {
			return $this->role_dark( (string) $attrs['backgroundColor'] );
		}
		if ( empty( $attrs['style']['color']['background'] ) ) {
			return null;
		}

		$value = strtolower( trim( (string) $attrs['style']['color']['background'] ) );
		if ( preg_match( '/^%%iss:c:([a-z]+)(?::([0-9a-f]{2}))?%%$/', $value, $m ) ) {
			return isset( $m[2] ) && hexdec( $m[2] ) < 128 ? null : $this->role_dark( $m[1] );
		}
		if ( preg_match( '/^var:preset\|color\|([a-z0-9-]+)$/', $value, $m ) ) {
			return $this->role_dark( $m[1] );
		}
		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})([0-9a-f]{2})?$/', $value, $m ) ) {
			if ( isset( $m[2] ) && hexdec( $m[2] ) < 128 ) {
				return null;
			}
			$hex = 3 === strlen( $m[1] ) ? $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] : $m[1];
			$rgb = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
		} elseif ( preg_match( '/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/', $value, $m ) ) {
			if ( isset( $m[4] ) && (float) $m[4] < 0.5 ) {
				return null;
			}
			$rgb = array( (int) $m[1], (int) $m[2], (int) $m[3] );
		} else {
			return null; // Transparent, inherit and similar values.
		}
		return ( 0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2] ) < 140;
	}

	/**
	 * Whether a color role sits on a dark ground (true), a light one (false), or neither (null).
	 *
	 * @param string $role The color role.
	 */
	private function role_dark( $role ) {
		if ( in_array( $role, self::DARK_ROLES, true ) ) {
			return true;
		}
		return in_array( $role, self::LIGHT_ROLES, true ) ? false : null;
	}

	/**
	 * Mark the section root so the palette's preset overrides apply inside it.
	 *
	 * @param array  &$block The root block, changed in place.
	 * @param string $source_theme The theme the design came from.
	 */
	private function wrap_class( array &$block, $source_theme ) {
		$classes = 'iss-ai-cs iss-ai-cs--' . sanitize_html_class( $source_theme );

		$block['attrs']['className'] = trim( ( isset( $block['attrs']['className'] ) ? $block['attrs']['className'] . ' ' : '' ) . $classes );

		if ( isset( $block['innerContent'][0] ) && is_string( $block['innerContent'][0] ) ) {
			$block['innerContent'][0] = preg_replace( '/^(\s*<[a-z0-9]+\b[^>]*?\bclass=")([^"]*)"/', '$1$2 ' . $classes . '"', $block['innerContent'][0], 1 );
		}
	}

	/*
	 * ------------------------------------------------------------------
	 * Photos and sentinels
	 * ----------------------------------------------------------------
	 */

	/**
	 * Resolve every photo slot still present after pruning.
	 *
	 * @param array  $section The section.
	 * @param string $markup The block markup.
	 */
	private function resolve_images( array $section, $markup ) {
		$images = array();
		if ( ! is_callable( $this->resolve_image ) || empty( $section['ids'] ) ) {
			return $images;
		}
		foreach ( $section['ids'] as $path ) {
			if ( false === strpos( $markup, '%%iss:u:' . $path . '%%' ) ) {
				continue;
			}
			$query = isset( $this->flat[ 'q:' . $path ] ) && '' !== $this->flat[ 'q:' . $path ] ? $this->flat[ 'q:' . $path ] : $this->fallback_query;
			$image = call_user_func( $this->resolve_image, $query, isset( $this->flat[ 'o:' . $path ] ) ? $this->flat[ 'o:' . $path ] : 'landscape' );
			if ( is_array( $image ) && ! empty( $image['url'] ) ) {
				$images[ $path ] = array(
					'id'  => isset( $image['id'] ) ? (int) $image['id'] : 0,
					'url' => (string) $image['url'],
				);
			}
		}
		return $images;
	}

	/**
	 * Local copies of the demo's static assets (icons, logos) still present.
	 *
	 * @param array  $section The section.
	 * @param string $markup The block markup.
	 */
	private function resolve_assets( array $section, $markup ) {
		$assets = array();
		foreach ( isset( $section['assets'] ) ? (array) $section['assets'] : array() as $k => $url ) {
			if ( false === strpos( $markup, '%%iss:s:' . $k . '%%' ) ) {
				continue;
			}
			$local = is_callable( $this->resolve_asset ) ? call_user_func( $this->resolve_asset, $url ) : null;
			// Without a local copy the demo file itself is used.
			$assets[ $k ] = is_array( $local ) && ! empty( $local['url'] ) ? $local : array(
				'id'  => 0,
				'url' => $url,
			);
		}
		return $assets;
	}

	/**
	 * Replaces the %%iss:..%% placeholders in the markup with the content, images and assets.
	 *
	 * @param string $markup The block markup.
	 * @param array  $section The section.
	 * @param array  $images The resolved images.
	 * @param array  $assets The resolved assets.
	 */
	private function substitute( $markup, array $section, array $images, array $assets = array() ) {
		$markup = preg_replace_callback(
			'/%%iss:([a-z]):([^%]*)%%/',
			function ( $m ) use ( $images, $assets ) {
				$key = $m[2];
				switch ( $m[1] ) {
					case 't':
						return str_replace( "\n", '<br>', esc_html( isset( $this->flat[ 't:' . $key ] ) ? $this->flat[ 't:' . $key ] : '' ) );
					case 'h':
						return esc_url( $this->href( isset( $this->flat[ 'h:' . $key ] ) ? $this->flat[ 'h:' . $key ] : '' ) );
					case 'u':
						return isset( $images[ $key ] ) ? esc_url( $images[ $key ]['url'] ) : '';
					case 's':
						return isset( $assets[ $key ] ) ? esc_url( $assets[ $key ]['url'] ) : '';
					case 'a':
						return esc_attr( isset( $this->flat[ 'a:' . $key ] ) ? $this->flat[ 'a:' . $key ] : '' );
					case 'j':
						return $this->json_fragment( isset( $this->flat[ 'a:' . $key ] ) ? $this->flat[ 'a:' . $key ] : '' );
					case 'c':
						return $this->color( $key );
					case 'w':
						return '' !== $this->weight ? $this->weight : $key;
				}
				return '';
			},
			$markup
		);

		// Numeric sentinels: photo IDs (9000000NN), asset IDs (9000005NN), the contact form.
		$ids    = isset( $section['ids'] ) ? $section['ids'] : array();
		$markup = preg_replace_callback(
			'/\b(900000\d{3}|899999999)\b/',
			function ( $m ) use ( $ids, $images, $assets ) {
				$n = (int) $m[1];
				if ( self::ID_BASE - 1 === $n ) {
					return (string) $this->form_id;
				}
				if ( $n >= self::ID_BASE + 500 ) {
					$k = $n - self::ID_BASE - 500;
					return isset( $assets[ $k ] ) ? (string) (int) $assets[ $k ]['id'] : '0';
				}
				if ( isset( $ids[ $m[1] ] ) && isset( $images[ $ids[ $m[1] ] ] ) ) {
					return (string) $images[ $ids[ $m[1] ] ]['id'];
				}
				return $m[0];
			},
			$markup
		);

		return $this->drop_zero_ids( $markup );
	}

	/**
	 * A file without a media-library copy has no attachment ID. Core's save() emits no wp-image-N class for ID 0,
	 * so both traces must go or the editor reports the block as invalid.
	 *
	 * @param string $markup The block markup.
	 */
	private function drop_zero_ids( $markup ) {
		$markup = preg_replace( '/"id":0,|,"id":0(?=})/', '', $markup );
		$markup = preg_replace( '/\sclass="wp-image-0"/', '', $markup );
		return preg_replace( '/(class="[^"]*?)\s?\bwp-image-0\b/', '$1', $markup );
	}

	/**
	 * A link target from the design: a page placeholder, an absolute URL, or an anchor.
	 *
	 * @param string $href The link target from the design.
	 */
	private function href( $href ) {
		if ( preg_match( '/^#page:([a-z0-9-]+)$/', $href, $m ) ) {
			return isset( $this->links[ $m[1] ] ) ? $this->links[ $m[1] ] : home_url( '/' );
		}
		if ( preg_match( '#^(https?:)?//#', $href ) || 0 === strpos( $href, 'mailto:' ) || 0 === strpos( $href, 'tel:' ) ) {
			return $href;
		}
		// No target given: a call to action points at the contact page.
		return isset( $this->links['contact'] ) ? $this->links['contact'] : '#';
	}

	/**
	 * A color spec (role:alpha) as a hex value.
	 *
	 * @param string $spec The color role and optional alpha, e.g. primary:80.
	 */
	private function color( $spec ) {
		$parts = explode( ':', $spec );
		$hex   = isset( $this->palette[ $parts[0] ] ) ? $this->palette[ $parts[0] ] : '#111111';
		return $hex . ( isset( $parts[1] ) && preg_match( '/^[0-9a-f]{2}$/', $parts[1] ) ? $parts[1] : '' );
	}

	/**
	 * A string as it appears inside serialized block attributes (escaped exactly like core does).
	 *
	 * @param string $text The text.
	 */
	private function json_fragment( $text ) {
		$json = serialize_block_attributes( array( 'v' => (string) $text ) );
		return substr( $json, 6, -2 );
	}
}
