<?php
/**
 * Check repository contract.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

interface Check_Repository_Interface {
	/**
	 * Returns available checks.
	 *
	 * @return Check_Collection
	 */
	public function get_checks(): Check_Collection;
}