<?php
/**
 * Nonce action names shared by the views and handlers.
 *
 * @package Sitetrail\BISN
 */

namespace Sitetrail\BISN;

defined( 'ABSPATH' ) || exit;

/** Nonce action names shared by the views and handlers. */
final class Nonces {
	const SUBSCRIBE = 'sitetrail_bisn_subscribe';
	const SAVE      = 'sitetrail_bisn_save';
	const DELETE    = 'sitetrail_bisn_delete';
	const EXPORT    = 'sitetrail_bisn_export';
	const NOTIFY    = 'sitetrail_bisn_notify';
	const SEND_NOW  = 'sitetrail_bisn_send_now';
	const BULK      = 'sitetrail_bisn_bulk';
	const FIELD     = 'sitetrail_bisn_nonce';
}
