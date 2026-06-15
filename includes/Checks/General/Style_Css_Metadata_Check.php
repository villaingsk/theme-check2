<?php
/**
 * Verifies additional style.css metadata fields.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Style_Css_Metadata_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'style_css_metadata';
	}

	public function get_label(): string {
		return __( 'Style.css Metadata', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	public function run( Check_Context $context ): array {
		$style_path = $this->get_file_path( $context, 'style.css' );

		if ( '' === $style_path ) {
			return array();
		}

		$headers = get_file_data(
			$style_path,
			array(
				'author'           => 'Author',
				'requires_at_least'=> 'Requires at Least',
				'requires_php'     => 'Requires PHP',
				'license'          => 'License',
			)
		);

		$results = array();

		$checks = array(
			'author' => array(
				'severity' => Check_Severity::INFO,
				'message'  => __( 'style.css is missing the Author header.', 'theme-check2' ),
			),
			'requires_at_least' => array(
				'severity' => Check_Severity::WARNING,
				'message'  => __( 'style.css is missing the Requires at Least header.', 'theme-check2' ),
			),
			'requires_php' => array(
				'severity' => Check_Severity::WARNING,
				'message'  => __( 'style.css is missing the Requires PHP header.', 'theme-check2' ),
			),
			'license' => array(
				'severity' => Check_Severity::INFO,
				'message'  => __( 'style.css is missing the License header.', 'theme-check2' ),
			),
		);

		foreach ( $checks as $key => $config ) {
			if ( empty( $headers[ $key ] ) ) {
				$results[] = $this->create_result(
					array(
						'severity' => $config['severity'],
						'category' => Check_Categories::CATEGORY_GENERAL,
						'message'  => $config['message'],
						'file'     => 'style.css',
					)
				);
			}
		}

		return $results;
	}
}
