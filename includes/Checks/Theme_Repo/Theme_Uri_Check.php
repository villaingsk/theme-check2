<?php
/**
 * Validates Theme URI policy for WordPress.org submissions.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Theme_Repo;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Theme_Uri_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_repo_theme_uri';
	}

	public function get_label(): string {
		return __( 'Theme URI Policy', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_THEME_REPO );
	}

	public function run( Check_Context $context ): array {
		$theme = $context->get( 'theme' );

		if ( ! $theme instanceof \WP_Theme ) {
			return array();
		}

		$theme_uri = (string) $theme->get( 'ThemeURI' );
		$author    = (string) $theme->get( 'Author' );

		if ( '' === $theme_uri ) {
			return array();
		}

		if ( 'the WordPress team' !== $author && false !== stripos( $theme_uri, 'wordpress.org' ) ) {
			return array(
				$this->create_result(
					array(
						'severity'   => Check_Severity::ERROR,
						'category'   => Check_Categories::CATEGORY_THEME_REPO,
						'message'    => __( 'Using a WordPress.org Theme URI is reserved for default and bundled themes.', 'theme-check2' ),
						'file'       => 'style.css',
						'confidence' => 'high',
					)
				),
			);
		}

		if ( 'the WordPress team' !== $author && false !== stripos( $theme_uri, 'w.org' ) ) {
			return array(
				$this->create_result(
					array(
						'severity'   => Check_Severity::ERROR,
						'category'   => Check_Categories::CATEGORY_THEME_REPO,
						'message'    => __( 'Using a w.org Theme URI is reserved for default and bundled themes.', 'theme-check2' ),
						'file'       => 'style.css',
						'confidence' => 'high',
					)
				),
			);
		}

		return array();
	}
}
