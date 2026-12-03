<?php
/**
 * LicenceController.
 *
 * @package Tellship\AuspostRates
 */

namespace Tellship\AuspostRates\Admin;

use Tellship\AuspostRates\Gateway\GatewayClient;
use Tellship\AuspostRates\Gateway\GatewayFailure;
use Tellship\AuspostRates\Licence\LicenceKeyStore;
use Tellship\AuspostRates\RateLog\RateLogEntry;
use Tellship\AuspostRates\RateLog\RateLogFilter;
use Tellship\AuspostRates\RateLog\RateLogReader;

/**
 * The Licence card's routes: what the site's key is worth, saving a key and removing it. The plugin decides nothing here:
 * the status, the plan, the limit and the features are the gateway's answer. The key itself is never sent to the browser.
 */
final class LicenceController {

	/**
	 * Longer than any key issued; the gateway does not look up a longer one either.
	 */
	public const MAX_KEY_LENGTH = 128;

	private const KEY_ENDING_LENGTH = 4;
	private const QUOTA_EXCEEDED    = 'QUOTA_EXCEEDED';
	private const STATUSES          = array( 'NONE', 'ACTIVE', 'EXPIRED', 'CANCELLED', 'UNKNOWN', 'NOT_CHECKED' );

	/**
	 * The time in unix seconds.
	 *
	 * @var \Closure(): int
	 */
	private readonly \Closure $now;

	/**
	 * A controller.
	 *
	 * @param GatewayClient   $gateway The gateway as this site.
	 * @param LicenceKeyStore $keys    Where the site keeps its licence key.
	 * @param RateLogReader   $log     The rate log, for whether checkout has just hit the quote limit.
	 * @param callable(): int $now     The time in unix seconds.
	 */
	public function __construct(
		private readonly GatewayClient $gateway,
		private readonly LicenceKeyStore $keys,
		private readonly RateLogReader $log,
		callable $now,
	) {
		$this->now = $now( ... );
	}

	/**
	 * Everything the Licence card draws.
	 */
	public function read(): RestAnswer {
		$key     = $this->keys->key();
		$problem = null;
		try {
			$answer = $this->gateway->licence();
		} catch ( GatewayFailure $failure ) {
			$problem = $failure->reason;
			$answer  = array();
		}
		$status = $answer['status'] ?? null;
		$quota  = self::quota_of( $answer['quota'] ?? null );
		return new RestAnswer(
			200,
			array(
				// Enough of the key to recognise it by, never the key.
				'key'            => '' === $key ? null : array( 'ending' => strlen( $key ) > 2 * self::KEY_ENDING_LENGTH ? substr( $key, -self::KEY_ENDING_LENGTH ) : '' ),
				// Without an answer the site has no key, or has one nobody could check.
				'status'         => in_array( $status, self::STATUSES, true ) ? $status : ( '' === $key ? 'NONE' : 'NOT_CHECKED' ),
				'plan'           => self::plan_of( $answer['plan'] ?? null ),
				'expiresAt'      => is_string( $answer['expiresAt'] ?? null ) ? $answer['expiresAt'] : null,
				'quota'          => $quota,
				'features'       => self::features_of( $answer['features'] ?? null ),
				'plansUrl'       => self::web_address( $answer['plansUrl'] ?? null ),
				'gatewayProblem' => $problem,
				'limitReached'   => null !== $quota && $quota['used'] >= $quota['limit'] ? $this->limit_reached( $quota['periodSeconds'] ) : null,
			)
		);
	}

	/**
	 * Keeps the key the owner pasted and answers what it is worth. A key the gateway does not know is kept too: the card says so beside it.
	 *
	 * @param mixed $params The request body: { key }.
	 */
	public function activate( mixed $params ): RestAnswer {
		$key = is_array( $params ) && is_string( $params['key'] ?? null ) ? trim( $params['key'] ) : '';
		if ( '' === $key ) {
			return RestAnswer::refusal( 400, 'LICENCE_KEY_MISSING', 'Paste the licence key first.' );
		}
		if ( strlen( $key ) > self::MAX_KEY_LENGTH || 1 === preg_match( '/\s/', $key ) ) {
			return RestAnswer::refusal( 400, 'LICENCE_KEY_MALFORMED', 'That is not a licence key: a key is one run of characters, with no spaces.' );
		}
		$this->keys->save( $key );
		return $this->read();
	}

	/**
	 * Forgets the site's key and answers what the site is on without one.
	 */
	public function remove(): RestAnswer {
		$this->keys->forget();
		return $this->read();
	}

	/**
	 * For a store the gateway says has used its whole limit: when checkout last ran into it and what the shopper got instead, from the
	 * rate log. `at` is null when the log holds no such quote in the period (the limit was used up by quotes that were all priced) or
	 * cannot be read: the card is about the licence, and the Overview reports a log it cannot read.
	 *
	 * @param int $period_seconds The length of the quota period.
	 * @return array{at: int|null, outcome: string|null, rates: array<int, mixed>}
	 */
	private function limit_reached( int $period_seconds ): array {
		$since = ( $this->now )() - $period_seconds;
		try {
			$newest = null;
			foreach ( array( RateLogFilter::Auspost, RateLogFilter::Fallback, RateLogFilter::NoRate ) as $group ) {
				$entry = $this->log->newest( $group, $since, '', 1, 0 )[0] ?? null;
				if ( $entry instanceof RateLogEntry && ( null === $newest || $entry->id > $newest->id ) ) {
					$newest = $entry;
				}
			}
		} catch ( \RuntimeException ) {
			$newest = null;
		}
		if ( null === $newest || self::QUOTA_EXCEEDED !== $newest->reason ) {
			return array(
				'at'      => null,
				'outcome' => null,
				'rates'   => array(),
			);
		}
		return array(
			'at'      => $newest->created_at,
			'outcome' => $newest->outcome->value,
			'rates'   => $newest->rates,
		);
	}

	/**
	 * The limit as { limit, periodSeconds, used }; null for none or for anything else. `used` is how many quotes of the current period
	 * the gateway has counted, 0 when it does not say.
	 *
	 * @param mixed $quota What the gateway sent.
	 * @return array{limit: int, periodSeconds: int, used: int}|null
	 */
	private static function quota_of( mixed $quota ): ?array {
		$limit  = is_array( $quota ) ? ( $quota['limit'] ?? null ) : null;
		$period = is_array( $quota ) ? ( $quota['periodSeconds'] ?? null ) : null;
		if ( ! is_int( $limit ) || $limit < 1 || ! is_int( $period ) || $period < 1 ) {
			return null;
		}
		$used = $quota['used'] ?? 0;
		return array(
			'limit'         => $limit,
			'periodSeconds' => $period,
			'used'          => is_int( $used ) && $used > 0 ? $used : 0,
		);
	}

	/**
	 * The plan as { name, title }; null without a title to show.
	 *
	 * @param mixed $plan What the gateway sent.
	 * @return array{name: string, title: string}|null
	 */
	private static function plan_of( mixed $plan ): ?array {
		$title = is_array( $plan ) ? ( $plan['title'] ?? null ) : null;
		if ( ! is_string( $title ) || '' === trim( $title ) ) {
			return null;
		}
		return array(
			'name'  => is_string( $plan['name'] ?? null ) ? $plan['name'] : '',
			'title' => $title,
		);
	}

	/**
	 * The features as a list of { title, value }, leaving out what is not one.
	 *
	 * @param mixed $features What the gateway sent.
	 * @return array<int, array{title: string, value: string|int|float|null}>
	 */
	private static function features_of( mixed $features ): array {
		$listed = array();
		foreach ( is_array( $features ) ? $features : array() as $feature ) {
			$title = is_array( $feature ) ? ( $feature['title'] ?? null ) : null;
			$value = is_array( $feature ) ? ( $feature['value'] ?? null ) : null;
			if ( is_string( $title ) && '' !== trim( $title ) ) {
				$listed[] = array(
					'title' => $title,
					'value' => is_string( $value ) || is_int( $value ) || is_float( $value ) ? $value : null,
				);
			}
		}
		return $listed;
	}

	/**
	 * An http or https address, or null: the card makes a link of it.
	 *
	 * @param mixed $address What the gateway sent.
	 */
	private static function web_address( mixed $address ): ?string {
		return is_string( $address ) && 1 === preg_match( '#^https?://\S+$#', $address ) ? $address : null;
	}
}
