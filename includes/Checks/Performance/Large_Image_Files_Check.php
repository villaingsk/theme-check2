<?php
/**
 * Flags large image files in the theme package.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Large_Image_Files_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'large_image_files';
	}

	public function get_label(): string {
		return __( 'Large Image Files', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_PERFORMANCE );
	}

	public function run( Check_Context $context ): array {
		$results    = array();
		$threshold  = 500 * KB_IN_BYTES;
		$extensions = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg' );

		foreach ( $this->get_files_by_group( $context, 'other' ) as $relative_path => $absolute_path ) {
			$extension = strtolower( pathinfo( $relative_path, PATHINFO_EXTENSION ) );

			if ( ! in_array( $extension, $extensions, true ) || ! is_readable( $absolute_path ) ) {
				continue;
			}

			$size = filesize( $absolute_path );

			if ( ! is_int( $size ) || $size < $threshold ) {
				continue;
			}

			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::WARNING,
					'category'   => Check_Categories::CATEGORY_PERFORMANCE,
					'message'    => sprintf(
						/* translators: %s: File size label. */
						__( 'Large image asset detected (%s). Consider compressing or resizing it.', 'theme-check2' ),
						size_format( $size, 1 )
					),
					'file'       => $relative_path,
					'confidence' => 'high',
				)
			);
		}

		return $results;
	}
}
