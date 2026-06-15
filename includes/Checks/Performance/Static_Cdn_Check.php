<?php
/**
 * Flags static references to known CDN hosts.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Static_Cdn_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'static_cdn';
	}

	public function get_label(): string {
		return __( 'Static CDN References', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_PERFORMANCE );
	}

	public function run( Check_Context $context ): array {
		$cdn_hosts = array(
			'maxcdn.bootstrapcdn.com',
			'netdna.bootstrapcdn.com',
			'stackpath.bootstrapcdn.com',
			'kit.fontawesome.com',
			'googlecode.com/svn/',
			'oss.maxcdn.com',
			'code.jquery.com/jquery-',
			'aspnetcdn.com',
			'cloudflare.com',
			'keycdn.com',
			'pxgcdn.com',
			'vimeocdn.com',
		);

		$results = array();
		$groups  = array( 'php', 'css', 'js', 'json' );

		foreach ( $groups as $group ) {
			foreach ( $this->get_files_by_group( $context, $group ) as $relative_path => $absolute_path ) {
				$content = $this->read_file( $context, $relative_path );

				if ( '' === $content ) {
					continue;
				}

				foreach ( $cdn_hosts as $host ) {
					if ( false === strpos( $content, $host ) ) {
						continue;
					}

					$results[] = $this->create_result(
						array(
							'severity'   => Check_Severity::WARNING,
							'category'   => Check_Categories::CATEGORY_PERFORMANCE,
							'message'    => sprintf(
								/* translators: %s: CDN host. */
								__( 'Found a static reference to CDN host %s. Bundle critical assets locally when possible.', 'theme-check2' ),
								$host
							),
							'file'       => $relative_path,
							'confidence' => 'high',
						)
					);

					break;
				}
			}
		}

		return $results;
	}
}
