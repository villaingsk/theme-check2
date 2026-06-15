<?php

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );
}

$search = $_GET['search'];
$safe_search = sanitize_text_field( wp_unslash( $_GET['search'] ) );

if ( isset( $_POST['page'] ) ) {
	$page = absint( $_POST['page'] );
}

$nonce = $_REQUEST['nonce'];
