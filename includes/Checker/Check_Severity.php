<?php
/**
 * Severity registry.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

class Check_Severity {
	const ERROR   = 'error';
	const WARNING = 'warning';
	const INFO    = 'info';

	/**
	 * Returns supported severities.
	 *
	 * @return string[]
	 */
	public static function all(): array {
		return array(
			self::ERROR,
			self::WARNING,
			self::INFO,
		);
	}
}