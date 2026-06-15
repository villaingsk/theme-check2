<?php
/**
 * Flags broad theme-owned global enqueue scope.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Enqueue_Scope_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'enqueue_scope';
	}

	public function get_label(): string {
		return __( 'Enqueue Scope', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_PERFORMANCE );
	}

	public function run( Check_Context $context ): array {
		$runtime = $this->get_runtime( $context );

		if ( ( $runtime['status'] ?? '' ) !== 'completed' ) {
			return array();
		}

		$scripts = isset( $runtime['scripts'] ) && is_array( $runtime['scripts'] ) ? $runtime['scripts'] : array();
		$styles  = isset( $runtime['styles'] ) && is_array( $runtime['styles'] ) ? $runtime['styles'] : array();

		$theme_scripts = count(
			array_filter(
				$scripts,
				static function ( $item ): bool {
					return is_array( $item ) && ! empty( $item['is_theme_asset'] );
				}
			)
		);
		$theme_styles = count(
			array_filter(
				$styles,
				static function ( $item ): bool {
					return is_array( $item ) && ! empty( $item['is_theme_asset'] );
				}
			)
		);

		if ( $theme_scripts <= 3 && $theme_styles <= 4 ) {
			return array();
		}

		return array(
			$this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_PERFORMANCE,
					'message'    => sprintf(
						/* translators: 1: Script count, 2: Style count. */
						__( 'The theme globally enqueued %1$d theme-owned scripts and %2$d theme-owned styles in a generic frontend request. Review whether some assets can be loaded conditionally.', 'theme-check2' ),
						$theme_scripts,
						$theme_styles
					),
					'confidence' => 'medium',
				)
			),
		);
	}
}
