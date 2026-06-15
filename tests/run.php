<?php
/**
 * Minimal test runner for Theme Check2.
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );
}

$tests = array(
	__DIR__ . '/PhpTokenAnalyzerTest.php',
);

$php = 'C:\\xampp\\php\\php.exe';

$failures = 0;

foreach ( $tests as $test ) {
	$command = '"' . $php . '" "' . $test . '"';
	passthru( $command, $exit_code );

	if ( 0 !== $exit_code ) {
		$failures++;
	}
}

if ( $failures > 0 ) {
	exit( 1 );
}

echo "All Theme Check2 tests passed.\n";
