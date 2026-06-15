<?php
/**
 * Main plugin bootstrapper.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Theme_Check2\Admin\Assets;
use Theme_Check2\Admin\Page;
use Theme_Check2\CLI\Command;
use Theme_Check2\Checker\Default_Check_Repository;
use Theme_Check2\Checker\Runner;

class Plugin {
	/**
	 * Plugin bootstrap file path.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Admin assets handler.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * Admin page handler.
	 *
	 * @var Page
	 */
	private $page;

	/**
	 * Check runner.
	 *
	 * @var Runner
	 */
	private $runner;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_file Plugin bootstrap file.
	 */
	public function __construct( string $plugin_file ) {
		$this->plugin_file = $plugin_file;
		$this->assets      = new Assets( $plugin_file );
		$this->runner      = new Runner( new Default_Check_Repository() );
		$this->page        = new Page( $this->runner );
	}

	/**
	 * Boots the plugin.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( 'admin_menu', array( $this->page, 'register' ) );
		add_action( 'admin_init', array( $this->page, 'maybe_export_json' ) );
		add_action( 'admin_enqueue_scripts', array( $this->assets, 'enqueue' ) );
		add_action( 'cli_init', array( $this, 'register_cli' ) );
	}

	/**
	 * Registers the WP-CLI command when available.
	 *
	 * @return void
	 */
	public function register_cli(): void {
		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		Command::register( $this->runner );
	}
}
