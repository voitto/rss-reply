<?php
/**
 * Per-user feed keys.
 *
 * A key is a random string that stands in for a user's login when a feed
 * reader calls this site. It is stored as a user option, so on multisite each
 * site has its own key for the same person.
 *
 * @package RssReply
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gets a user's key, creating it the first time.
 *
 * @param int $user_id User ID.
 * @return string
 */
function rss_reply_get_key( $user_id ) {
	$key = get_user_option( 'rss_reply_key', $user_id );

	return $key ? $key : rss_reply_reset_key( $user_id );
}

/**
 * Gives a user a new key. Feed URLs with the old key stop working.
 *
 * @param int $user_id User ID.
 * @return string The new key.
 */
function rss_reply_reset_key( $user_id ) {
	$key = bin2hex( random_bytes( 20 ) );
	update_user_option( $user_id, 'rss_reply_key', $key );

	return $key;
}

/**
 * Finds the user a key belongs to.
 *
 * A user who was removed from the site, or left with no role, has no access.
 *
 * @param string $key Key from a feed URL.
 * @return WP_User|null
 */
function rss_reply_get_user_by_key( $key ) {
	global $wpdb;

	if ( ! is_string( $key ) || ! preg_match( '/^[0-9a-f]{40}$/', $key ) ) {
		return null;
	}

	$users = get_users(
		array(
			'meta_key'    => $wpdb->get_blog_prefix() . 'rss_reply_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'number'      => 1,
			'count_total' => false,
		)
	);

	return $users && user_can( $users[0], 'read' ) ? $users[0] : null;
}

/**
 * Gets a user's personal feed URL.
 *
 * @param int $user_id User ID.
 * @return string
 */
function rss_reply_get_feed_url( $user_id ) {
	return add_query_arg( RSS_REPLY_QUERY_ARG, rss_reply_get_key( $user_id ), get_feed_link( 'rss2' ) );
}
