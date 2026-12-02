#!/bin/bash
# Lists every hook the plugin registers in includes/ beside the test that fires it.
#
#   tests/bin/hooks.sh
#
# A test covers a hook when the exact quoted hook name appears inside it (a dynamic hook such as 'load-' . $hook
# by its quoted static part), on a line that is not only a has_/remove_/hooked() check, or inside a helper of the same test class that it calls.
# The test file is the mirror of the source file: includes/Admin/Menu.php is tests/phpunit/Admin/MenuTest.php.
# Exits 1 when any hook has no test.

set -eo pipefail
cd "$(dirname "$0")/../.."

php -r '
$missing = 0;
$rows    = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "includes" ) ) as $file ) {
	if ( "php" !== $file->getExtension() ) {
		continue;
	}
	$src  = str_replace( "\\", "/", $file->getPathname() );
	$test = "tests/phpunit/" . substr( $src, 9, -4 ) . "Test.php";
	if ( "includes/functions.php" === $src ) {
		$test = "tests/phpunit/FunctionsTest.php";
	}
	$code = file_exists( $test ) ? file_get_contents( $test ) : "";
	foreach ( file( $src ) as $n => $line ) {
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
	printf( "%-34s %-54s %s\n", $r[0], $r[1], "" === $r[2] ? "MISSING" : $r[2] );
	$missing += "" === $r[2] ? 1 : 0;
}
exit( $missing ? 1 : 0 );
'
