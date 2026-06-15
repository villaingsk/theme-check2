<?php
/**
 * Check contract.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

interface Check_Interface {
	/**
	 * Returns the machine-readable slug.
	 *
	 * @return string
	 */
	public function get_slug(): string;

	/**
	 * Returns the human-readable label.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Returns the categories for this check.
	 *
	 * @return string[]
	 */
	public function get_categories(): array;

	/**
	 * Runs the check.
	 *
	 * @param Check_Context $context Check context.
	 * @return Check_Result[]
	 */
	public function run( Check_Context $context ): array;
}