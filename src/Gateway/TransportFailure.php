<?php
/**
 * TransportFailure.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Gateway;

/**
 * No HTTP response was obtained: a timeout, a refused connection, a name that does not resolve.
 */
final class TransportFailure extends \RuntimeException {}
