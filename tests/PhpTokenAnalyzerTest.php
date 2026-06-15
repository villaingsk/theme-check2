<?php
/**
 * Minimal tests for Php_Token_Analyzer.
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );
}

require_once __DIR__ . '/bootstrap.php';

use Theme_Check2\Security\Php_Token_Analyzer;

$analyzer = new Php_Token_Analyzer();

$output_code = file_get_contents( __DIR__ . '/fixtures/security-output.php' );
$input_code  = file_get_contents( __DIR__ . '/fixtures/security-input.php' );

if ( ! is_string( $output_code ) || ! is_string( $input_code ) ) {
	fwrite( STDERR, "Failed to load test fixtures.\n" );
	exit( 1 );
}

$output_findings = $analyzer->find_unescaped_output( $output_code );
$input_findings  = $analyzer->find_unsanitized_input( $input_code );

$assertions = array(
	array(
		'pass'    => count( $output_findings ) === 3,
		'message' => 'Expected 3 unescaped output findings.',
	),
	array(
		'pass'    => count( $input_findings ) === 2,
		'message' => 'Expected 2 unsanitized input findings.',
	),
);

$failed = false;

foreach ( $assertions as $assertion ) {
	if ( $assertion['pass'] ) {
		continue;
	}

	$failed = true;
	fwrite( STDERR, $assertion['message'] . "\n" );
}

if ( $failed ) {
	exit( 1 );
}

fwrite( STDOUT, "PhpTokenAnalyzerTest passed.\n" );
