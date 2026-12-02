#!/bin/bash
# Lists every hook Pro registers in its includes/ and main file beside the test that fires it.
# Pro is checked out beside this plugin as wc-min-max-quantities-pro.
#
#   tests/bin/hooks-premium.sh
#
# A test covers a hook when the exact quoted hook name appears inside it (a dynamic hook such as 'load-' . $hook
# by its quoted static part), on a line that is not only a has_/remove_/hooked() check, or inside a helper of the same test class that it calls.
# The test file is the mirror of the source file: includes/Admin/Menu.php is tests/phpunit/Premium/Admin/MenuTest.php;
# includes/functions.php is FunctionsTest.php and the main file is PluginTest.php.
# A hook whose name is built at runtime is listed under each name it resolves to, matched exactly.
# Exits 1 when any hook has no test.

set -eo pipefail
cd "$(dirname "$0")/../../../wc-min-max-quantities-pro"

php -r '
$missing = 0;
$rows    = array();
// Hooks whose name is built at runtime, by source line, with every name they resolve to.
$resolved = array(
	"includes/Products.php:30" => array( "woocommerce_after_add_to_cart_form", "woocommerce_before_add_to_cart_form" ),
	// The basename is the test site path, not wc-min-max-quantities-pro/wc-min-max-quantities-pro.php, so the test builds it the same way.
	"includes/Plugin.php:42"   => array( "plugin_action_links_\x27 . \$this->plugin_basename()" ),
);
$files = array( "wc-min-max-quantities-pro.php" );
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "includes" ) ) as $file ) {
	if ( "php" === $file->getExtension() ) {
		$files[] = str_replace( "\\", "/", $file->getPathname() );
	}
}
sort( $files );
foreach ( $files as $src ) {
	$test = "../wc-min-max-quantities/tests/phpunit/Premium/" . substr( $src, 9, -4 ) . "Test.php";
	if ( "includes/functions.php" === $src ) {
		$test = "../wc-min-max-quantities/tests/phpunit/Premium/FunctionsTest.php";
	}
	if ( "wc-min-max-quantities-pro.php" === $src ) {
		$test = "../wc-min-max-quantities/tests/phpunit/Premium/PluginTest.php";
	}
	$code  = file_exists( $test ) ? file_get_contents( $test ) : "";
	$lines = file( $src );
	foreach ( $lines as $n => $line ) {
		// A call whose hook name sits on the next line.
		if ( preg_match( "/\\b(add_action|add_filter)\\(\\s*$/", $line ) && isset( $lines[ $n + 1 ] ) ) {
			$line = rtrim( $line ) . ltrim( $lines[ $n + 1 ] );
		}
		if ( isset( $resolved[ $src . ":" . ( $n + 1 ) ] ) ) {
			foreach ( $resolved[ $src . ":" . ( $n + 1 ) ] as $hook ) {
				$needle = "\x27" . $hook . ( false === strpos( $hook, "\x27" ) ? "\x27" : "" );
				$rows[] = array( $src . ":" . ( $n + 1 ), str_replace( "\x27 . \$this->plugin_basename()", "<basename>", $hook ), covering( $code, $needle ) );
			}
			continue;
		}
		if ( ! preg_match( "/(add_action|add_filter|->on_action|->on_filter)\(\s*([\"\x27])([^\"\x27{]*)(.)/", $line, $m ) ) {
			continue;
		}
		$hook = 0 === strpos( $m[1], "->" ) ? "wc_min_max_quantities_" . $m[3] : $m[3];
		$needle = "\x27" . $hook . ( $m[4] === $m[2] && "." !== substr( trim( substr( $line, strpos( $line, $m[0] ) + strlen( $m[0] ) ) ), 0, 1 ) ? "\x27" : "" );
		$rows[] = array( $src . ":" . ( $n + 1 ), $hook, covering( $code, $needle ) );
	}
}
function covering( string $code, string $needle ): string {
	preg_match_all( "/function (\w+)\s*\(/", $code, $f, PREG_OFFSET_CAPTURE );
	$names = array_column( $f[1], 0 );
	$at    = array_column( $f[1], 1 );
	$owner = static function ( int $pos ) use ( $names, $at ) {
		$i = -1;
		foreach ( $at as $k => $p ) {
			if ( $p < $pos ) { $i = $k; }
		}
		return $i < 0 ? array( "", "" ) : array( $names[ $i ], substr( $GLOBALS["__c"], $at[ $i ], ( $at[ $i + 1 ] ?? PHP_INT_MAX ) - $at[ $i ] ) );
	};
	$GLOBALS["__c"] = $code;
	$offset = 0;
	while ( "\x27" !== $needle && false !== ( $pos = strpos( $code, $needle, $offset ) ) ) {
		$offset = $pos + 1;
		$start  = strrpos( substr( $code, 0, $pos ), "\n" );
		$line   = substr( $code, $start, strpos( $code . "\n", "\n", $pos ) - $start );
		if ( preg_match( "/\b(has_action|has_filter|remove_action|remove_filter|remove_all_actions|remove_all_filters)\(|->hooked\(/", $line ) ) {
			continue;
		}
		list( $name ) = $owner( $pos );
		if ( 0 === strpos( $name, "test" ) ) {
			return $name;
		}
		if ( "" !== $name && preg_match( "/function (test\w+)\s*\([^)]*\)[^{]*\{(?:(?!function ).)*\\\$this->" . $name . "\(/s", $code, $t ) ) {
			return $t[1];
		}
	}
	return "";
}
foreach ( $rows as $r ) {
	printf( "%-34s %-78s %s\n", $r[0], $r[1], "" === $r[2] ? "MISSING" : $r[2] );
	$missing += "" === $r[2] ? 1 : 0;
}
exit( $missing ? 1 : 0 );
'
