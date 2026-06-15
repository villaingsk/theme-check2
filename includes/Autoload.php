<?php
/**
 * Autoloader for Theme Check2.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2;

class Autoload {
	/**
	 * Registers the autoloader.
	 *
	 * @return void
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Loads a class when it belongs to this plugin namespace.
	 *
	 * @param string $class Class name.
	 * @return void
	 */
	public static function autoload( string $class ): void {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( $prefix ) );
		$relative_path  = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';
		$file           = __DIR__ . DIRECTORY_SEPARATOR . $relative_path;

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}