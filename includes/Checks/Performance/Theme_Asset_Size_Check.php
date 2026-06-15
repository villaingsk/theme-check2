<?php
/**
 * Flags large theme-owned runtime assets.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Theme_Asset_Size_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_asset_size';
	}

	public function get_label(): string {
		return __( 'Theme Asset Size', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_PERFORMANCE );
	}

	public function run( Check_Context $context ): array {
		$runtime = $this->get_runtime( $context );

		if ( ( $runtime['status'] ?? '' ) !== 'completed' ) {
			return array();
		}

		$results = array();

		$thresholds = array(
			'scripts' => 150 * KB_IN_BYTES,
			'styles'  => 100 * KB_IN_BYTES,
		);

		foreach ( $thresholds as $type => $threshold ) {
			$items = isset( $runtime[ $type ] ) && is_array( $runtime[ $type ] ) ? $runtime[ $type ] : array();

			foreach ( $items as $item ) {
				if ( ! is_array( $item ) || empty( $item['is_theme_asset'] ) || empty( $item['size_bytes'] ) ) {
					continue;
				}

				$size = (int) $item['size_bytes'];

				if ( $size <= $threshold ) {
					continue;
				}

				$results[] = $this->create_result(
					array(
						'severity'   => Check_Severity::WARNING,
						'category'   => Check_Categories::CATEGORY_PERFORMANCE,
						'message'    => sprintf(
							/* translators: 1: Asset handle, 2: Asset size. */
							__( 'Theme asset "%1$s" is large at %2$s.', 'theme-check2' ),
							(string) $item['handle'],
							size_format( $size, 1 )
						),
						'file'       => (string) $item['src'],
						'confidence' => 'high',
					)
				);
			}
		}

		return $results;
	}
}
