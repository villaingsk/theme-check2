<?php
/**
 * Validates screenshot submission requirements.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Theme_Repo;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Screenshot_Requirements_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_repo_screenshot';
	}

	public function get_label(): string {
		return __( 'Screenshot Requirements', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_THEME_REPO );
	}

	public function run( Check_Context $context ): array {
		$candidates = array(
			'screenshot.png',
			'screenshot.jpg',
		);

		$screenshot_path = '';
		$screenshot_file = '';

		foreach ( $candidates as $candidate ) {
			$path = $this->get_file_path( $context, $candidate );

			if ( '' !== $path ) {
				$screenshot_path = $path;
				$screenshot_file = $candidate;
				break;
			}
		}

		if ( '' === $screenshot_path ) {
			return array(
				$this->create_result(
					array(
						'severity'   => Check_Severity::ERROR,
						'category'   => Check_Categories::CATEGORY_THEME_REPO,
						'message'    => __( 'No screenshot.png or screenshot.jpg was found for theme repository submission.', 'theme-check2' ),
						'file'       => 'screenshot.png',
						'confidence' => 'high',
					)
				),
			);
		}

		$size = @getimagesize( $screenshot_path );

		if ( ! is_array( $size ) || empty( $size[0] ) || empty( $size[1] ) ) {
			return array(
				$this->create_result(
					array(
						'severity'   => Check_Severity::WARNING,
						'category'   => Check_Categories::CATEGORY_THEME_REPO,
						'message'    => __( 'Screenshot file exists but its dimensions could not be determined.', 'theme-check2' ),
						'file'       => $screenshot_file,
						'confidence' => 'medium',
					)
				),
			);
		}

		$width   = (int) $size[0];
		$height  = (int) $size[1];
		$results = array();

		if ( $width > 1200 || $height > 900 ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::ERROR,
					'category'   => Check_Categories::CATEGORY_THEME_REPO,
					'message'    => sprintf(
						/* translators: %s: Screenshot dimensions. */
						__( 'Screenshot dimensions %s exceed the maximum allowed size of 1200x900px.', 'theme-check2' ),
						$width . 'x' . $height
					),
					'file'       => $screenshot_file,
					'confidence' => 'high',
				)
			);
		}

		if ( abs( ( $height / max( $width, 1 ) ) - 0.75 ) > 0.001 ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::ERROR,
					'category'   => Check_Categories::CATEGORY_THEME_REPO,
					'message'    => __( 'Screenshot ratio should be 4:3 for WordPress.org submissions.', 'theme-check2' ),
					'file'       => $screenshot_file,
					'confidence' => 'high',
				)
			);
		}

		if ( 1200 !== $width || 900 !== $height ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_THEME_REPO,
					'message'    => __( 'Screenshot is acceptable if it stays 4:3, but 1200x900 is the recommended submission size.', 'theme-check2' ),
					'file'       => $screenshot_file,
					'confidence' => 'high',
				)
			);
		}

		return $results;
	}
}
