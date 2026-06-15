<?php
/**
 * Check execution context.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

class Check_Context {
	/**
	 * Context payload.
	 *
	 * @var array<string, mixed>
	 */
	private $data;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Context data.
	 */
	public function __construct( array $data = array() ) {
		$this->data = $data;
	}

	/**
	 * Returns one context field.
	 *
	 * @param string $key Context key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		return $this->data[ $key ] ?? $default;
	}

	/**
	 * Exports the full context.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return $this->data;
	}

	/**
	 * Returns a cloned context with one value replaced.
	 *
	 * @param string $key Context key.
	 * @param mixed  $value Context value.
	 * @return self
	 */
	public function with( string $key, $value ): self {
		$data         = $this->data;
		$data[ $key ] = $value;

		return new self( $data );
	}
}
