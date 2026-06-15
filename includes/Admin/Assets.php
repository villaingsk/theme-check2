<?php
/**
 * Admin asset loader.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Admin;

class Assets {
	/**
	 * Plugin bootstrap file path.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_file Plugin bootstrap file.
	 */
	public function __construct( string $plugin_file ) {
		$this->plugin_file = $plugin_file;
	}

	/**
	 * Enqueues admin assets for the plugin page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( 'tools_page_theme-check2' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'theme-check2-admin',
			plugin_dir_url( $this->plugin_file ) . 'assets/css/admin.css',
			array(),
			'0.1.0'
		);

		wp_enqueue_script(
			'theme-check2-admin',
			plugin_dir_url( $this->plugin_file ) . 'assets/js/admin.js',
			array(),
			'0.1.0',
			true
		);
	}
}