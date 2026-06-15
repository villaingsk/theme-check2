<?php
/**
 * Flags remote enqueued assets.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Remote_Assets_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'remote_assets';
	}

	public function get_label(): string {
		return __( 'Remote Assets', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_PERFORMANCE );
	}

	public function run( Check_Context $context ): array {
		$runtime = $this->get_runtime( $context );
		$status  = isset( $runtime['status'] ) ? (string) $runtime['status'] : '';

		if ( 'completed' !== $status ) {
			return array();
		}

		$results = array();

		foreach ( array( 'scripts', 'styles' ) as $type ) {
			$items = isset( $runtime[ $type ] ) && is_array( $runtime[ $type ] ) ? $runtime[ $type ] : array();

			foreach ( $items as $item ) {
				if ( ! is_array( $item ) || empty( $item['is_remote'] ) ) {
					continue;
				}

				$results[] = $this->create_result(
					array(
						'severity'   => Check_Severity::WARNING,
						'category'   => Check_Categories::CATEGORY_PERFORMANCE,
						'message'    => sprintf(
							/* translators: 1: Asset type, 2: Handle. */
							__( 'Remote %1$s asset detected for handle "%2$s". Review whether this should be bundled locally.', 'theme-check2' ),
							rtrim( $type, 's' ),
							(string) $item['handle']
						),
						'file'       => (string) $item['src'],
						'confidence' => 'medium',
					)
				);
			}
		}

		return $results;
	}
}
