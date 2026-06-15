<?php
/**
 * Performs theme.json schema-level checks.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Theme_Json_Schema_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_json_schema';
	}

	public function get_label(): string {
		return __( 'Theme JSON Schema', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	public function run( Check_Context $context ): array {
		$theme_json_path = $this->get_file_path( $context, 'theme.json' );

		if ( '' === $theme_json_path ) {
			return array();
		}

		$content = $this->read_file( $context, 'theme.json' );

		if ( '' === $content ) {
			return array();
		}

		$data = json_decode( $content, true );

		if ( ! is_array( $data ) ) {
			return array();
		}

		$results = array();

		if ( ! array_key_exists( 'version', $data ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'theme.json is missing the required version property.', 'theme-check2' ),
					'file'     => 'theme.json',
				)
			);

			return $results;
		}

		if ( ! is_int( $data['version'] ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'theme.json version must be an integer.', 'theme-check2' ),
					'file'     => 'theme.json',
				)
			);
		}

		$latest_schema = \WP_Theme_JSON::LATEST_SCHEMA;

		if ( is_int( $data['version'] ) && $data['version'] > $latest_schema ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::WARNING,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => sprintf(
						/* translators: 1: Declared schema version, 2: Latest supported schema version. */
						__( 'theme.json declares schema version %1$d, but this WordPress install supports up to %2$d.', 'theme-check2' ),
						$data['version'],
						$latest_schema
					),
					'file'     => 'theme.json',
				)
			);
		}

		if ( is_int( $data['version'] ) && $data['version'] < $latest_schema ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::INFO,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => sprintf(
						/* translators: 1: Declared schema version, 2: Latest supported schema version. */
						__( 'theme.json uses schema version %1$d. The latest supported schema version here is %2$d.', 'theme-check2' ),
						$data['version'],
						$latest_schema
					),
					'file'     => 'theme.json',
				)
			);
		}

		$unknown_keys = array_diff( array_keys( $data ), \WP_Theme_JSON::VALID_TOP_LEVEL_KEYS );

		if ( ! empty( $unknown_keys ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::WARNING,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => sprintf(
						/* translators: %s: Comma-separated top-level keys. */
						__( 'theme.json contains unknown top-level keys: %s', 'theme-check2' ),
						implode( ', ', $unknown_keys )
					),
					'file'     => 'theme.json',
				)
			);
		}

		if ( isset( $data['settings'] ) && ! is_array( $data['settings'] ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'theme.json settings must be an object.', 'theme-check2' ),
					'file'     => 'theme.json',
				)
			);
		}

		if ( isset( $data['styles'] ) && ! is_array( $data['styles'] ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'theme.json styles must be an object.', 'theme-check2' ),
					'file'     => 'theme.json',
				)
			);
		}

		return $results;
	}
}
