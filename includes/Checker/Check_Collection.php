<?php
/**
 * Collection of checks.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

class Check_Collection implements Countable, IteratorAggregate {
	/**
	 * Checks list.
	 *
	 * @var Check_Interface[]
	 */
	private $checks = array();

	/**
	 * Constructor.
	 *
	 * @param Check_Interface[] $checks Checks.
	 */
	public function __construct( array $checks = array() ) {
		foreach ( $checks as $check ) {
			$this->add( $check );
		}
	}

	/**
	 * Adds a check to the collection.
	 *
	 * @param Check_Interface $check Check instance.
	 * @return void
	 */
	public function add( Check_Interface $check ): void {
		$this->checks[] = $check;
	}

	/**
	 * Returns the iterator.
	 *
	 * @return Traversable
	 */
	public function getIterator(): Traversable {
		return new ArrayIterator( $this->checks );
	}

	/**
	 * Returns the number of checks.
	 *
	 * @return int
	 */
	public function count(): int {
		return count( $this->checks );
	}
}