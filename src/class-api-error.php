<?php
/**
 * API error.
 *
 * @package BudapestTransitDelays
 */

namespace BudapestTransitDelays;

/**
 * Raised when the API cannot be reached or returns unexpected data.
 */
class Api_Error extends \RuntimeException {

	/**
	 * Code of errors where the server gave no answer at all.
	 */
	public const UNREACHABLE = 1;
}
