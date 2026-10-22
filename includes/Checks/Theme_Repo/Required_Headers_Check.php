<?php
/**
 * Verifies repository-oriented style.css headers.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Theme_Repo;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Required_Headers_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_repo_required_headers';
	}

	public function get_label(): string {
		return __( 'Theme Repo Headers', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_THEME_REPO );
	}

	public function run( Check_Context $context ): array {
		$style_path = $this->get_file_path( $context, 'style.css' );

		if ( '' === $style_path ) {
			return array();
		}

		$headers = get_file_data(
			$style_path,
			array(
				'license'          => 'License',
				'license_uri'      => 'License URI',
				'requires_at_least'=> 'Requires at Least',
				'requires_php'     => 'Requires PHP',
				'tested_up_to'     => 'Tested up to',
				'template'         => 'Template',
			)
		);

		$rules = array(
			'license' => array(
				'severity' => Check_Severity::ERROR,
				'message'  => __( 'style.css is missing the License header required for WordPress.org theme submissions.', 'theme-check2' ),
			),
			'license_uri' => array(
				'severity' => Check_Severity::ERROR,
				'message'  => __( 'style.css is missing the License URI header required for WordPress.org theme submissions.', 'theme-check2' ),
			),
			'requires_at_least' => array(
				'severity' => Check_Severity::WARNING,
				'message'  => __( 'style.css is missing the Requires at Least header expected for WordPress.org theme metadata.', 'theme-check2' ),
			),
			'requires_php' => array(
				'severity' => Check_Severity::WARNING,
				'message'  => __( 'style.css is missing the Requires PHP header expected for WordPress.org theme metadata.', 'theme-check2' ),
			),
			'tested_up_to' => array(
				'severity' => Check_Severity::INFO,
				'message'  => __( 'style.css is missing the Tested up to header.', 'theme-check2' ),
			),
		);

		$results = array();
		$theme   = $context->get( 'theme' );

		// Child themes must declare the parent theme template slug.
		if ( $theme instanceof \WP_Theme && $theme->parent() && empty( $headers['template'] ) ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::ERROR,
					'category'   => Check_Categories::CATEGORY_THEME_REPO,
					'message'    => __( 'Child theme style.css is missing the required "Template" header specifying the parent theme.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'high',
				)
			);
		}

		foreach ( $rules as $key => $rule ) {
			if ( empty( $headers[ $key ] ) ) {
				$results[] = $this->create_result(
					array(
						'severity'   => $rule['severity'],
						'category'   => Check_Categories::CATEGORY_THEME_REPO,
						'message'    => $rule['message'],
						'file'       => 'style.css',
						'confidence' => 'high',
					)
				);
			}
		}

		return $results;
	}
}
