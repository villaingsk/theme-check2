<?php
/**
 * Runtime asset collector.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Runtime;

use WP_Scripts;
use WP_Styles;
use WP_Theme;

class Asset_Collector {
	/**
	 * Collects runtime asset information for the active theme.
	 *
	 * @param WP_Theme $theme Theme under inspection.
	 * @return array<string, mixed>
	 */
	public function collect( WP_Theme $theme ): array {
		if ( get_stylesheet() !== $theme->get_stylesheet() ) {
			return array(
				'status'  => 'skipped',
				'message' => __( 'Runtime checks only run for the currently active theme.', 'theme-check2' ),
				'scripts' => array(),
				'styles'  => array(),
				'summary' => array(
					'scripts' => 0,
					'styles'  => 0,
				),
			);
		}

		$original_scripts = $GLOBALS['wp_scripts'] ?? null;
		$original_styles  = $GLOBALS['wp_styles'] ?? null;

		try {
			$GLOBALS['wp_scripts'] = new WP_Scripts();
			$GLOBALS['wp_styles']  = new WP_Styles();

			wp_default_scripts( $GLOBALS['wp_scripts'] );
			wp_default_styles( $GLOBALS['wp_styles'] );

			do_action( 'wp_enqueue_scripts' );

			$scripts = $this->snapshot_scripts( $GLOBALS['wp_scripts'], $theme );
			$styles  = $this->snapshot_styles( $GLOBALS['wp_styles'], $theme );

			return array(
				'status'  => 'completed',
				'message' => __( 'Runtime asset probe completed against the active theme.', 'theme-check2' ),
				'scripts' => $scripts,
				'styles'  => $styles,
				'summary' => array(
					'scripts' => count( $scripts ),
					'styles'  => count( $styles ),
				),
			);
		} catch ( \Throwable $throwable ) {
			return array(
				'status'  => 'error',
				'message' => sprintf(
					/* translators: %s: Error message. */
					__( 'Runtime asset probe failed: %s', 'theme-check2' ),
					$throwable->getMessage()
				),
				'scripts' => array(),
				'styles'  => array(),
				'summary' => array(
					'scripts' => 0,
					'styles'  => 0,
				),
			);
		} finally {
			$GLOBALS['wp_scripts'] = $original_scripts;
			$GLOBALS['wp_styles']  = $original_styles;
		}
	}

	/**
	 * Creates a runtime snapshot of enqueued scripts.
	 *
	 * @param WP_Scripts $scripts Scripts registry.
	 * @param WP_Theme   $theme Theme under inspection.
	 * @return array<int, array<string, mixed>>
	 */
	private function snapshot_scripts( WP_Scripts $scripts, WP_Theme $theme ): array {
		$items = array();

		foreach ( $scripts->queue as $handle ) {
			$dependency = $scripts->registered[ $handle ] ?? null;

			if ( ! $dependency ) {
				continue;
			}

			$src = $this->resolve_asset_src( (string) $dependency->src, 'script' );

			$items[] = array(
				'handle'         => $handle,
				'src'            => $src,
				'deps'           => $dependency->deps,
				'ver'            => $dependency->ver,
				'in_footer'      => 1 === (int) $scripts->get_data( $handle, 'group' ),
				'strategy'       => $scripts->get_data( $handle, 'strategy' ),
				'is_theme_asset' => $this->is_theme_asset( $src, $theme ),
				'is_remote'      => $this->is_remote_asset( $src ),
				'path'           => $this->resolve_theme_asset_path( $src, $theme ),
				'size_bytes'     => $this->resolve_theme_asset_size( $src, $theme ),
			);
		}

		return $items;
	}

	/**
	 * Creates a runtime snapshot of enqueued styles.
	 *
	 * @param WP_Styles $styles Styles registry.
	 * @param WP_Theme  $theme Theme under inspection.
	 * @return array<int, array<string, mixed>>
	 */
	private function snapshot_styles( WP_Styles $styles, WP_Theme $theme ): array {
		$items = array();

		foreach ( $styles->queue as $handle ) {
			$dependency = $styles->registered[ $handle ] ?? null;

			if ( ! $dependency ) {
				continue;
			}

			$src = $this->resolve_asset_src( (string) $dependency->src, 'style' );

			$items[] = array(
				'handle'         => $handle,
				'src'            => $src,
				'deps'           => $dependency->deps,
				'ver'            => $dependency->ver,
				'media'          => $dependency->args,
				'is_theme_asset' => $this->is_theme_asset( $src, $theme ),
				'is_remote'      => $this->is_remote_asset( $src ),
				'path'           => $this->resolve_theme_asset_path( $src, $theme ),
				'size_bytes'     => $this->resolve_theme_asset_size( $src, $theme ),
			);
		}

		return $items;
	}

	/**
	 * Resolves an asset source to an absolute URL when possible.
	 *
	 * @param string $src Asset source.
	 * @param string $type Asset type.
	 * @return string
	 */
	private function resolve_asset_src( string $src, string $type ): string {
		if ( '' === $src ) {
			return '';
		}

		if ( preg_match( '#^https?://#i', $src ) ) {
			return $src;
		}

		if ( 0 === strpos( $src, '//' ) ) {
			return is_ssl() ? 'https:' . $src : 'http:' . $src;
		}

		$base = 'script' === $type ? includes_url() : content_url();

		if ( 0 === strpos( $src, '/' ) ) {
			return home_url( $src );
		}

		return trailingslashit( $base ) . ltrim( $src, '/' );
	}

	/**
	 * Determines whether a URL points to the inspected theme.
	 *
	 * @param string   $src Asset URL.
	 * @param WP_Theme $theme Theme under inspection.
	 * @return bool
	 */
	private function is_theme_asset( string $src, WP_Theme $theme ): bool {
		if ( '' === $src ) {
			return false;
		}

		$template_uri   = trailingslashit( get_theme_root_uri( $theme->get_template() ) . '/' . $theme->get_template() );
		$stylesheet_uri = trailingslashit( get_theme_root_uri( $theme->get_stylesheet() ) . '/' . $theme->get_stylesheet() );

		return 0 === strpos( $src, $template_uri ) || 0 === strpos( $src, $stylesheet_uri );
	}

	/**
	 * Determines whether a URL points to an external host.
	 *
	 * @param string $src Asset URL.
	 * @return bool
	 */
	private function is_remote_asset( string $src ): bool {
		if ( '' === $src ) {
			return false;
		}

		$asset_host = wp_parse_url( $src, PHP_URL_HOST );
		$site_host  = wp_parse_url( home_url(), PHP_URL_HOST );

		if ( ! is_string( $asset_host ) || ! is_string( $site_host ) ) {
			return false;
		}

		return strtolower( $asset_host ) !== strtolower( $site_host );
	}

	/**
	 * Resolves a theme-owned asset URL to a filesystem path.
	 *
	 * @param string   $src Asset URL.
	 * @param WP_Theme $theme Theme under inspection.
	 * @return string
	 */
	private function resolve_theme_asset_path( string $src, WP_Theme $theme ): string {
		if ( ! $this->is_theme_asset( $src, $theme ) ) {
			return '';
		}

		$template_uri        = trailingslashit( get_theme_root_uri( $theme->get_template() ) . '/' . $theme->get_template() );
		$stylesheet_uri      = trailingslashit( get_theme_root_uri( $theme->get_stylesheet() ) . '/' . $theme->get_stylesheet() );
		$template_directory  = trailingslashit( get_theme_root( $theme->get_template() ) . DIRECTORY_SEPARATOR . $theme->get_template() );
		$stylesheet_directory = trailingslashit( $theme->get_stylesheet_directory() );

		if ( 0 === strpos( $src, $stylesheet_uri ) ) {
			$relative = ltrim( substr( $src, strlen( $stylesheet_uri ) ), '/' );
			$path     = $stylesheet_directory . str_replace( '/', DIRECTORY_SEPARATOR, $relative );

			return file_exists( $path ) ? $path : '';
		}

		if ( 0 === strpos( $src, $template_uri ) ) {
			$relative = ltrim( substr( $src, strlen( $template_uri ) ), '/' );
			$path     = $template_directory . str_replace( '/', DIRECTORY_SEPARATOR, $relative );

			return file_exists( $path ) ? $path : '';
		}

		return '';
	}

	/**
	 * Resolves the size of a theme-owned asset.
	 *
	 * @param string   $src Asset URL.
	 * @param WP_Theme $theme Theme under inspection.
	 * @return int
	 */
	private function resolve_theme_asset_size( string $src, WP_Theme $theme ): int {
		$path = $this->resolve_theme_asset_path( $src, $theme );

		if ( '' === $path || ! is_readable( $path ) ) {
			return 0;
		}

		$size = filesize( $path );

		return is_int( $size ) ? $size : 0;
	}
}
