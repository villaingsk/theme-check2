<?php
/**
 * Flags duplicate runtime assets by source URL.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Duplicate_Assets_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'duplicate_assets';
	}

	public function get_label(): string {
		return __( 'Duplicate Assets', 'theme-check2' );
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

		foreach ( array( 'scripts', 'styles' ) as $type ) {
			$seen  = array();
			$items = isset( $runtime[ $type ] ) && is_array( $runtime[ $type ] ) ? $runtime[ $type ] : array();

			foreach ( $items as $item ) {
				if ( ! is_array( $item ) || empty( $item['src'] ) ) {
					continue;
				}

				$src = (string) $item['src'];

				if ( ! isset( $seen[ $src ] ) ) {
					$seen[ $src ] = array();
				}

				$seen[ $src ][] = (string) $item['handle'];
			}

			foreach ( $seen as $src => $handles ) {
				if ( count( $handles ) < 2 ) {
					continue;
				}

				$results[] = $this->create_result(
					array(
						'severity'   => Check_Severity::WARNING,
						'category'   => Check_Categories::CATEGORY_PERFORMANCE,
						'message'    => sprintf(
							/* translators: 1: Asset type, 2: Comma-separated handles. */
							__( 'Duplicate %1$s source detected across handles: %2$s', 'theme-check2' ),
							rtrim( $type, 's' ),
							implode( ', ', $handles )
						),
						'file'       => $src,
						'confidence' => 'high',
					)
				);
			}
		}

		return $results;
	}
}
