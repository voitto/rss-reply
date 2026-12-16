<?php
/**
 * Removes every user's key when the plugin is deleted.
 *
 * @package RssReply
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) : array( get_current_blog_id() ) as $rss_reply_site_id ) {
	delete_metadata( 'user', 0, $wpdb->get_blog_prefix( $rss_reply_site_id ) . 'rss_reply_key', '', true );
}
