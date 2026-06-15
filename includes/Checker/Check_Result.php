<?php
/**
 * Check result value object.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

class Check_Result {
	/**
	 * Result data.
	 *
	 * @var array<string, mixed>
	 */
	private $data;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Result payload.
	 */
	public function __construct( array $data ) {
		$defaults   = array(
			'check'      => '',
			'label'      => '',
			'severity'   => Check_Severity::INFO,
			'category'   => Check_Categories::CATEGORY_GENERAL,
			'message'    => '',
			'file'       => '',
			'line'       => 0,
			'context'    => array(),
			'docs_url'   => '',
			'confidence' => '',
		);
		$this->data = array_merge( $defaults, $data );
	}

	/**
	 * Returns one field from the result.
	 *
	 * @param string $key Data key.
	 * @return mixed|null
	 */
	public function get( string $key ) {
		return $this->data[ $key ] ?? null;
	}

	/**
	 * Returns the whole payload.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return $this->data;
	}
}