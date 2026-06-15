<?php
/**
 * Check category registry.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

class Check_Categories {
	const CATEGORY_GENERAL       = 'general';
	const CATEGORY_THEME_REPO    = 'theme_repo';
	const CATEGORY_SECURITY      = 'security';
	const CATEGORY_PERFORMANCE   = 'performance';
	const CATEGORY_ACCESSIBILITY = 'accessibility';

	/**
	 * Returns default categories.
	 *
	 * @return array<string, string>
	 */
	public static function get_categories(): array {
		$categories = array(
			self::CATEGORY_GENERAL       => __( 'General', 'theme-check2' ),
			self::CATEGORY_THEME_REPO    => __( 'Theme Repo', 'theme-check2' ),
			self::CATEGORY_SECURITY      => __( 'Security', 'theme-check2' ),
			self::CATEGORY_PERFORMANCE   => __( 'Performance', 'theme-check2' ),
			self::CATEGORY_ACCESSIBILITY => __( 'Accessibility', 'theme-check2' ),
		);

		return (array) apply_filters( 'theme_check2_categories', $categories );
	}

	/**
	 * Returns category slugs.
	 *
	 * @return string[]
	 */
	public static function get_category_slugs(): array {
		return array_keys( self::get_categories() );
	}
}
