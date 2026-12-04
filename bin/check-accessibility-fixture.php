<?php
/**
 * Runs the accessibility checks on tests/accessibility-fixture.html and compares the counts with the ones the fixture
 * states. No WordPress needed: analyze() takes HTML. Usage: php bin/check-accessibility-fixture.php (exit 1 on a mismatch).
 *
 * @package WPZOOM_AI_Connect
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

// A command-line tool: refuse to run when a web server executes it.
if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- A standalone script that stands in for core's translation functions and uses its own variables.
// The messages are translatable; without WordPress they stay in English.
if ( ! function_exists( '__' ) ) {
	/**
	 * Stand-in for the WordPress translation function, so the fixture runs without WordPress.
	 *
	 * @param string $text The text.
	 * @param string $domain Text domain.
	 */
	function __( $text, $domain = 'default' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Mirrors the signature of core's __().
		return $text;
	}
}
if ( ! function_exists( '_n' ) ) {
	/**
	 * Stand-in for the WordPress plural translation function, so the fixture runs without WordPress.
	 *
	 * @param string $single The singular form.
	 * @param string $plural The plural form.
	 * @param int    $number The number.
	 * @param string $domain Text domain.
	 */
	function _n( $single, $plural, $number, $domain = 'default' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Mirrors the signature of core's _n().
		return 1 === (int) $number ? $single : $plural;
	}
}
require __DIR__ . '/../includes/class-wpzoom-ai-accessibility.php';

$expected = array(
	'image_alt'      => 1,
	'link_text'      => 2,
	'heading_order'  => 2,
	'form_labels'    => 1,
	'page_language'  => 1,
	'iframe_title'   => 1,
	'color_contrast' => 2,
);
$result   = WPZOOM_AI_Accessibility::analyze( (string) file_get_contents( __DIR__ . '/../tests/accessibility-fixture.html' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local fixture file, not a remote URL.
$counts   = array_fill_keys( array_keys( $expected ), 0 );
foreach ( $result['findings'] as $finding ) {
	$counts[ $finding['check'] ] = $finding['count'];
}
$failed = false;
foreach ( $expected as $check => $want ) {
	$ok     = $want === $counts[ $check ];
	$failed = $failed || ! $ok;
	echo str_pad( $check, 16 ), $counts[ $check ], ' (expected ', $want, ') ', $ok ? 'ok' : 'MISMATCH', "\n";
}
echo $result['summary'], "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text for the terminal, not HTML.
exit( $failed ? 1 : 0 );
