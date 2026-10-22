<?php
/**
 * Plugin Name: Theme Check2
 * Plugin URI:  https://example.com/theme-check2
 * Description: Modern theme auditing foundation with structured checks, categories, and reporting.
 * Version:     0.2.0
 * Author:      Kref Studio
 * License:     GPL-2.0-or-later
 * Text Domain: theme-check2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/Autoload.php';

Theme_Check2\Autoload::register();

function theme_check2(): Theme_Check2\Plugin {
	static $plugin = null;

	if ( null === $plugin ) {
		$plugin = new Theme_Check2\Plugin( __FILE__ );
	}

	return $plugin;
}

theme_check2()->boot();