<?php
/**
 * Waitlist persistence and worker ownership.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN;

defined( 'ABSPATH' ) || exit;

/** Waitlist persistence and worker ownership. */
final class Repository {
	const STATUSES    = array( 'pending', 'waiting', 'queued', 'sending', 'sent', 'failed' );
	const CACHE_GROUP = 'sitetrail_bisn';

	/**
	 * Resolve the table for the current site.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sitetrail_bisn_waitlist';
	}

	/**
	 * Create or update the site table.
	 *
	 * @return bool
	 */
	public static function install(): bool {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $table (
				id bigint unsigned NOT NULL AUTO_INCREMENT,
				product_id bigint unsigned NOT NULL,
				parent_id bigint unsigned NOT NULL DEFAULT 0,
				email varchar(190) NOT NULL,
				user_id bigint unsigned NOT NULL DEFAULT 0,
				status varchar(12) NOT NULL DEFAULT 'waiting',
				attempts tinyint unsigned NOT NULL DEFAULT 0,
				token char(32) NOT NULL,
				claim_token char(36) DEFAULT NULL,
				claimed_at datetime DEFAULT NULL,
				dispatch_started_at datetime DEFAULT NULL,
				delivery_uncertain tinyint unsigned NOT NULL DEFAULT 0,
				confirm_sent_at datetime DEFAULT NULL,
				consent_at datetime DEFAULT NULL,
				locale varchar(32) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				confirmed_at datetime DEFAULT NULL,
				notified_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY product_email (product_id,email),
				UNIQUE KEY token (token),
				KEY status_product (status,product_id),
				KEY parent_status (parent_id,status),
				KEY claim_token (claim_token),
				KEY stale_claim (status,claimed_at),
				KEY email (email)
			) $collate;"
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the real table after schema setup.
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Add a signup, preserving any active item and its confirmation.
	 *
	 * @param int    $product Product or variation ID.
	 * @param int    $parent_id Variable parent ID, or zero for a simple product.
	 * @param string $email Subscriber email address.
	 * @param int    $user Matched customer account ID, or zero for a guest.
	 * @param bool   $pending Whether the request must be confirmed by email.
	 * @param bool   $consent Whether the shopper selected the consent checkbox.
	 * @param string $locale Locale used in the storefront form.
	 * @return int
	 */
	public static function subscribe( int $product, int $parent_id, string $email, int $user, bool $pending, bool $consent, string $locale ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomically upsert a signup in the waitlist table.
		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO %i (product_id,parent_id,email,user_id,status,token,consent_at,locale,created_at)
				VALUES (%d,%d,%s,%d,%s,%s,NULLIF(%s,''),%s,%s)
				ON DUPLICATE KEY UPDATE
				id=LAST_INSERT_ID(id),
				parent_id=IF(status IN ('sent','failed'),VALUES(parent_id),parent_id),
				user_id=IF(status IN ('sent','failed'),VALUES(user_id),user_id),
				token=IF(status IN ('sent','failed'),VALUES(token),token),
				consent_at=IF(status IN ('sent','failed'),VALUES(consent_at),consent_at),
				locale=IF(status IN ('sent','failed'),VALUES(locale),locale),
				created_at=IF(status IN ('sent','failed'),VALUES(created_at),created_at),
				attempts=IF(status IN ('sent','failed'),0,attempts),
				claim_token=IF(status IN ('sent','failed'),NULL,claim_token),
				claimed_at=IF(status IN ('sent','failed'),NULL,claimed_at),
				dispatch_started_at=IF(status IN ('sent','failed'),NULL,dispatch_started_at),
				delivery_uncertain=IF(status IN ('sent','failed'),0,delivery_uncertain),
				confirm_sent_at=IF(status IN ('sent','failed'),NULL,confirm_sent_at),
				confirmed_at=IF(status IN ('sent','failed'),NULL,confirmed_at),
				notified_at=IF(status IN ('sent','failed'),NULL,notified_at),
				status=IF(status IN ('sent','failed'),VALUES(status),status)",
				self::table(),
				$product,
				$parent_id,
				$email,
				$user,
				$pending ? 'pending' : 'waiting',
				bin2hex( random_bytes( 16 ) ),
				$consent ? gmdate( 'Y-m-d H:i:s' ) : '',
				$locale,
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		if ( false === $result ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		self::invalidate( $product );
		return $id;
	}

	/**
	 * Find a row by primary key.
	 *
	 * @param int $id ID of the product or waitlist entry.
	 * @return object|null
	 */
	public static function entry( int $id ): ?object {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the current entry after state transitions.
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id=%d', self::table(), $id ) ) ?? null;
	}

	/**
	 * Find a row using an unguessable email-link token.
	 *
	 * @param string $token Email token or worker claim token.
	 * @return object|null
	 */
	public static function by_token( string $token ): ?object {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the live token owner for email actions.
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token=%s', self::table(), $token ) ) ?? null;
	}

	/**
	 * Atomically enforce the confirmation send cooldown.
	 *
	 * @param int $id ID of the product or waitlist entry.
	 * @return bool
	 */
	public static function claim_confirmation( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Claim the confirmation atomically.
		return 1 === $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET confirm_sent_at=%s WHERE id=%d AND status='pending' AND (confirm_sent_at IS NULL OR confirm_sent_at<%s)",
				self::table(),
				gmdate( 'Y-m-d H:i:s' ),
				$id,
				gmdate( 'Y-m-d H:i:s', time() - 10 * MINUTE_IN_SECONDS )
			)
		);
	}

	/**
	 * Confirm an entry only while the original request remains pending and valid.
	 *
	 * @param object $row Stored waitlist entry.
	 * @return bool
	 */
	public static function confirm( object $row ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Confirm the current pending row atomically.
		$confirmed = 1 === $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status='waiting',confirmed_at=%s WHERE id=%d AND token=%s AND status='pending' AND created_at>=%s",
				self::table(),
				gmdate( 'Y-m-d H:i:s' ),
				(int) $row->id,
				$row->token,
				gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * (int) Settings::get( 'pending_expiry_days' ) )
			)
		);
		if ( $confirmed ) {
			self::invalidate( (int) $row->product_id );
		}
		return $confirmed;
	}

	/**
	 * Delete an entry, optionally checking that the original token still owns it.
	 *
	 * @param int    $id ID of the product or waitlist entry.
	 * @param string $token Email token or worker claim token.
	 * @return bool
	 */
	public static function remove( int $id, string $token = '' ): bool {
		global $wpdb;
		$row = self::entry( $id );
		if ( ! $row ) {
			return false;
		}
		$keys = array( 'id' => $id );
		if ( '' !== $token ) {
			$keys['token'] = $token;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete the authorized row in the custom table.
		$removed = 1 === $wpdb->delete( self::table(), $keys );
		if ( $removed ) {
			self::invalidate( (int) $row->product_id );
		}
		return $removed;
	}

	/**
	 * Delete rows when a product or variation is permanently removed.
	 *
	 * @param int $id ID of the product or waitlist entry.
	 */
	public static function remove_product( int $id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Find products whose count cache needs invalidating.
		$products = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT product_id FROM %i WHERE product_id=%d OR parent_id=%d', self::table(), $id, $id ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove entries for the deleted product and variations.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id=%d OR parent_id=%d', self::table(), $id, $id ) );
		foreach ( $products as $product ) {
			self::invalidate( (int) $product );
		}
	}

	/**
	 * Queue waiting rows for a validated in-stock product or a specific signup.
	 *
	 * @param int $product WooCommerce product, when available.
	 * @param int $entry Optional waitlist entry to queue.
	 * @return int
	 */
	public static function queue( int $product, int $entry = 0 ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Move only currently waiting rows to the queue.
		$changed = (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status='queued' WHERE product_id=%d AND status='waiting' AND (%d=0 OR id=%d)",
				self::table(),
				$product,
				$entry,
				$entry
			)
		);
		return $changed;
	}

	/**
	 * Claim a disjoint batch in one atomic write.
	 *
	 * @param string $token Email token or worker claim token.
	 * @param int    $limit Maximum number of rows to query or process.
	 * @return array
	 */
	public static function claim( string $token, int $limit ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomically claim a bounded batch.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET status='sending',claim_token=%s,claimed_at=%s,dispatch_started_at=NULL
				WHERE status='queued' ORDER BY id LIMIT %d",
				self::table(),
				$token,
				gmdate( 'Y-m-d H:i:s' ),
				$limit
			)
		);
		if ( ! $updated ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read only live rows claimed by this worker.
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM %i WHERE status='sending' AND claim_token=%s ORDER BY id", self::table(), $token )
		);
	}

	/**
	 * Mark the transport boundary only if this worker still owns the claim.
	 *
	 * @param int    $id ID of the product or waitlist entry.
	 * @param string $token Email token or worker claim token.
	 * @return bool
	 */
	public static function begin_dispatch( int $id, string $token ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Record dispatch under the current claim.
		return 1 === $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET dispatch_started_at=%s,claimed_at=%s,attempts=attempts+1
				WHERE id=%d AND claim_token=%s AND status='sending' AND dispatch_started_at IS NULL",
				self::table(),
				gmdate( 'Y-m-d H:i:s' ),
				gmdate( 'Y-m-d H:i:s' ),
				$id,
				$token
			)
		);
	}

	/**
	 * Settle only an owned claim, invalidating the shopper count.
	 *
	 * @param object $row Stored waitlist entry.
	 * @param string $token Email token or worker claim token.
	 * @param string $status Product stock or waitlist status.
	 * @param bool   $uncertain Whether delivery was attempted with an unconfirmed result.
	 */
	public static function finish( object $row, string $token, string $status, bool $uncertain = false ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Finish a row only for the worker that owns it.
		$changed = $wpdb->update(
			self::table(),
			array(
				'status'              => $status,
				'claim_token'         => null,
				'claimed_at'          => null,
				'dispatch_started_at' => null,
				'delivery_uncertain'  => $uncertain ? 1 : 0,
				'notified_at'         => 'sent' === $status ? gmdate( 'Y-m-d H:i:s' ) : null,
			),
			array(
				'id'          => (int) $row->id,
				'status'      => 'sending',
				'claim_token' => $token,
			)
		);
		if ( $changed ) {
			self::invalidate( (int) $row->product_id );
		}
	}

	/**
	 * Clear a missing product's owned row safely.
	 *
	 * @param object $row Stored waitlist entry.
	 * @param string $token Email token or worker claim token.
	 */
	public static function remove_claim( object $row, string $token ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove a claimed entry for a deleted product.
		if ( $wpdb->delete(
			self::table(),
			array(
				'id'          => (int) $row->id,
				'status'      => 'sending',
				'claim_token' => $token,
			)
		) ) {
			self::invalidate( (int) $row->product_id );
		}
	}

	/**
	 * Recover undispatched rows and stop retries on ambiguous outcomes.
	 *
	 * @param int $lease_seconds Age at which an incomplete worker claim becomes stale.
	 */
	public static function recover( int $lease_seconds ): void {
		global $wpdb;
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - $lease_seconds );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current stale claims for recovery.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id,product_id,claim_token,dispatch_started_at FROM %i WHERE status='sending' AND claimed_at<%s ORDER BY id LIMIT 200",
				self::table(),
				$cutoff
			)
		);
		foreach ( $rows as $row ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Recover only rows whose claim still matches.
			$changed = $wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET status=IF(dispatch_started_at IS NULL,'queued','failed'),
					delivery_uncertain=IF(dispatch_started_at IS NULL,0,1),claim_token=NULL,claimed_at=NULL,dispatch_started_at=NULL
					WHERE id=%d AND status='sending' AND claim_token=%s AND claimed_at<%s",
					self::table(),
					(int) $row->id,
					$row->claim_token,
					$cutoff
				)
			);
			if ( $changed ) {
				self::invalidate( (int) $row->product_id );
			}
		}
	}

	/**
	 * Check if the sender has more work. Called only by processing hooks.
	 *
	 * @return bool
	 */
	public static function has_queue(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read live queue state before scheduling the next batch.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE status='queued' LIMIT 1", self::table() ) );
	}

	/**
	 * Check for waiting subscribers on the product or any of its variations.
	 *
	 * @param int $id ID of the WooCommerce product or variation.
	 * @return bool
	 */
	public static function has_waiting( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check live product and variation waitlists before scheduling.
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT EXISTS(SELECT 1 FROM %i WHERE product_id=%d AND status='waiting')
					OR EXISTS(SELECT 1 FROM %i WHERE parent_id=%d AND status='waiting')",
				self::table(),
				$id,
				self::table(),
				$id
			)
		);
	}

	/**
	 * Traverse waiting products without holding all IDs in memory.
	 *
	 * @param int $after Only include product IDs after this value.
	 * @param int $parent_id Variable parent ID, or zero for a simple product.
	 * @return array
	 */
	public static function waiting_products( int $after = 0, int $parent_id = 0 ): array {
		global $wpdb;
		if ( $parent_id ) {
			return array_map(
				'intval',
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current child waitlists under the parent stock change.
				$wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT product_id FROM %i WHERE parent_id=%d AND status='waiting' AND product_id>%d ORDER BY product_id LIMIT 200", self::table(), $parent_id, $after ) )
			);
		}
		return array_map(
			'intval',
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Page through the current waitlist during reconciliation.
			$wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT product_id FROM %i WHERE status='waiting' AND product_id>%d ORDER BY product_id LIMIT 200", self::table(), $after ) )
		);
	}

	/**
	 * Cache the storefront's optional public count.
	 *
	 * @param int $id ID of the product or waitlist entry.
	 * @return int
	 */
	public static function count_waiting( int $id ): int {
		global $wpdb;
		$key   = 'sitetrail_bisn_count_' . $id;
		$count = wp_cache_get( $key, self::CACHE_GROUP );
		if ( false === $count ) {
			$count = get_transient( $key );
		}
		if ( false === $count ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Populate the public count caches after a miss.
			$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE product_id=%d AND status IN ('waiting','queued','sending')", self::table(), $id ) );
			set_transient( $key, $count, 10 * MINUTE_IN_SECONDS );
		}
		wp_cache_set( $key, $count, self::CACHE_GROUP, 10 * MINUTE_IN_SECONDS );
		return (int) $count;
	}

	/**
	 * Invalidate both levels of the optional public count cache.
	 *
	 * @param int $id ID of the product or waitlist entry.
	 */
	private static function invalidate( int $id ): void {
		$key = 'sitetrail_bisn_count_' . $id;
		wp_cache_delete( $key, self::CACHE_GROUP );
		delete_transient( $key );
	}

	/**
	 * Read the products screen counts in one query.
	 *
	 * @param array $ids Product IDs on the Products screen.
	 * @return array
	 */
	public static function product_counts( array $ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_unique( array_map( 'absint', $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$markers = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- The interpolated markers are a generated list of integer placeholders.
		$query = $wpdb->prepare( "SELECT IF(parent_id>0,parent_id,product_id) AS pid,COUNT(*) AS amount FROM %i WHERE status IN ('waiting','queued') AND (product_id IN ($markers) OR parent_id IN ($markers)) GROUP BY pid", array_merge( array( self::table() ), $ids, $ids ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current grouped counts for the product list. SQL is prepared immediately above.
		return $wpdb->get_results( $query, OBJECT_K );
	}

	/**
	 * Counts by product or variation and status for the edit-screen panel.
	 *
	 * @param int $id ID of the product or waitlist entry.
	 * @return array
	 */
	public static function detail_counts( int $id ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current counts for the product editor and Notify now.
		return $wpdb->get_results( $wpdb->prepare( 'SELECT product_id,status,COUNT(*) AS amount FROM %i WHERE product_id=%d OR parent_id=%d GROUP BY product_id,status', self::table(), $id, $id ) );
	}

	/**
	 * Prepare query conditions for the admin list, filters, and export.
	 *
	 * @param array $filter Validated waitlist search and sorting filters.
	 * @param array $values Query values accumulated for prepared SQL.
	 * @return string
	 */
	private static function filter_sql( array $filter, array &$values ): string {
		global $wpdb;
		$conditions = array( '1=1' );
		if ( in_array( $filter['status'] ?? '', self::STATUSES, true ) ) {
			$conditions[] = 'status=%s';
			$values[]     = $filter['status'];
		}
		if ( ! empty( $filter['product'] ) ) {
			$conditions[] = '(product_id=%d OR parent_id=%d)';
			$values[]     = (int) $filter['product'];
			$values[]     = (int) $filter['product'];
		}
		if ( ! empty( $filter['email'] ) ) {
			$conditions[] = 'email LIKE %s';
			$values[]     = '%' . $wpdb->esc_like( $filter['email'] ) . '%';
		}
		return implode( ' AND ', $conditions );
	}

	/**
	 * Fetch one bounded list page, or an export page ordered by ID.
	 *
	 * @param array    $filter Validated waitlist search and sorting filters.
	 * @param int      $limit Maximum number of rows to query or process.
	 * @param int      $offset Number of matching entries to skip.
	 * @param int|null $cursor Optional last row ID for streaming pages.
	 * @return array
	 */
	public static function rows( array $filter, int $limit, int $offset = 0, ?int $cursor = null ): array {
		global $wpdb;
		$values = array( self::table() );
		$where  = self::filter_sql( $filter, $values );
		$order  = 'product' === ( $filter['orderby'] ?? '' ) ? 'product_id' : 'created_at';
		$sort   = 'asc' === ( $filter['order'] ?? '' ) ? 'ASC' : 'DESC';
		if ( null !== $cursor ) {
			$where   .= ' AND id>%d';
			$values[] = $cursor;
			$order    = 'id';
			$sort     = 'ASC';
		}
		$values[] = $limit;
		$values[] = $offset;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- WHERE uses fixed fragments and placeholders. ORDER BY terms are whitelisted above.
		$query = $wpdb->prepare( "SELECT * FROM %i WHERE $where ORDER BY $order $sort,id $sort LIMIT %d OFFSET %d", $values );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the requested waitlist page or export chunk. SQL is prepared immediately above.
		return $wpdb->get_results( $query );
	}

	/**
	 * Return grouped filter counts in one query.
	 *
	 * @param array $filter Validated waitlist search and sorting filters.
	 * @return array
	 */
	public static function status_counts( array $filter ): array {
		global $wpdb;
		unset( $filter['status'] );
		$values = array( self::table() );
		$where  = self::filter_sql( $filter, $values );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- WHERE contains fixed predicates with placeholders.
		$query = $wpdb->prepare( "SELECT status,COUNT(*) AS amount FROM %i WHERE $where GROUP BY status", $values );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current status counts under the admin filters. SQL is prepared immediately above.
		return array_map( 'intval', wp_list_pluck( $wpdb->get_results( $query ), 'amount', 'status' ) );
	}

	/**
	 * Fetch an exact email's rows for WordPress privacy requests.
	 *
	 * @param string $email Subscriber email address.
	 * @param int    $limit Maximum number of rows to query or process.
	 * @param int    $offset Number of matching entries to skip.
	 * @return array
	 */
	public static function by_email( string $email, int $limit, int $offset = 0 ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current matching entries for a privacy request.
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email=%s ORDER BY id LIMIT %d OFFSET %d', self::table(), $email, $limit, $offset ) );
	}

	/** Prune records in small batches under the merchant's retention policy. */
	public static function cleanup(): void {
		global $wpdb;
		$cutoffs = array(
			'terminal' => (int) Settings::get( 'retention_days' ),
			'pending'  => (int) Settings::get( 'pending_expiry_days' ),
			'waiting'  => (int) Settings::get( 'waiting_max_days' ),
		);
		foreach ( $cutoffs as $type => $days ) {
			if ( ! $days ) {
				continue;
			}
			$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			do {
				if ( 'terminal' === $type ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current expired terminal entries for deletion.
					$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,product_id,status,created_at FROM %i WHERE status IN ('sent','failed') AND COALESCE(notified_at,created_at)<%s ORDER BY id LIMIT 200", self::table(), $cutoff ) );
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current expired pending or waiting entries for deletion.
					$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,product_id,status,created_at FROM %i WHERE status=%s AND created_at<%s ORDER BY id LIMIT 200', self::table(), $type, $cutoff ) );
				}
				$progress = false;
				foreach ( $rows as $row ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete only entries that still match the retention criteria.
					if ( $wpdb->delete(
						self::table(),
						array(
							'id'         => (int) $row->id,
							'status'     => $row->status,
							'created_at' => $row->created_at,
						)
					) ) {
						$progress = true;
						self::invalidate( (int) $row->product_id );
					}
				}
				$more = count( $rows ) === 200;
			} while ( $more && $progress );
		}
	}

	/** Delete local rate-limit and count transients on uninstall. */
	public static function clear_transients(): void {
		global $wpdb;
		foreach ( array( 'sitetrail_bisn_rl_', 'sitetrail_bisn_count_' ) as $prefix ) {
			// Access the options table solely to enumerate this plugin's transients.
			$marker = '_transient_';
			do {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Find this plugin’s remaining transients during uninstall.
				$keys = $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s LIMIT 250', $wpdb->options, $wpdb->esc_like( $marker . $prefix ) . '%' ) );
				foreach ( $keys as $key ) {
					$name = substr( $key, strlen( $marker ) );
					wp_cache_delete( $name, self::CACHE_GROUP );
					delete_transient( $name );
					// Persistent object-cache mode can leave behind earlier database transients.
					delete_option( $key );
					delete_option( '_transient_timeout_' . $name );
				}
				$more = count( $keys ) === 250;
			} while ( $more );
		}
	}

	/** Drop the plugin table only after the user has opted in at uninstall. */
	public static function drop(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Drop the custom table only with explicit uninstall opt-in.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) );
	}
}
