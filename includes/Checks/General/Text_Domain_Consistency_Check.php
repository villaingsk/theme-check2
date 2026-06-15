<?php
/**
 * Checks text domain consistency.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Text_Domain_Consistency_Check extends Abstract_Check {
	/**
	 * {@inheritDoc}
	 */
	public function get_slug(): string {
		return 'text_domain_consistency';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Text Domain Consistency', 'theme-check2' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	/**
	 * {@inheritDoc}
	 */
	public function run( Check_Context $context ): array {
		$style_path = $this->get_file_path( $context, 'style.css' );

		if ( '' === $style_path ) {
			return array();
		}

		$headers = get_file_data(
			$style_path,
			array(
				'textdomain' => 'Text Domain',
			)
		);

		$text_domain = isset( $headers['textdomain'] ) ? trim( (string) $headers['textdomain'] ) : '';
		$theme_slug  = (string) $context->get( 'theme_slug', '' );
		$results     = array();

		if ( '' === $text_domain ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::WARNING,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'style.css is missing the Text Domain header.', 'theme-check2' ),
					'file'     => 'style.css',
				)
			);

			return $results;
		}

		if ( '' !== $theme_slug && $text_domain !== $theme_slug ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::WARNING,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => sprintf(
						/* translators: 1: Text domain, 2: Theme slug. */
						__( 'Text Domain "%1$s" does not match the theme slug "%2$s".', 'theme-check2' ),
						$text_domain,
						$theme_slug
					),
					'file'     => 'style.css',
				)
			);
		}

		return $results;
	}
}
