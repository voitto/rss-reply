<?php
/**
 * Plugin Name:       RSS Reply
 * Plugin URI:        https://github.com/voitto/rss-reply
 * Description:       Gives each user a personal feed URL. A feed reader that supports RSS GroupChat can use it to reply to your posts, and each reply becomes a pending comment.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Brian Hendrickson
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rss-reply
 *
 * @package RssReply
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RSS_REPLY_VERSION', '0.1.0' );
define( 'RSS_REPLY_FILE', __FILE__ );

/**
 * Query argument that carries a user's key in a feed URL.
 */
define( 'RSS_REPLY_QUERY_ARG', 'rss_reply_key' );

require __DIR__ . '/includes/keys.php';
require __DIR__ . '/includes/conversations.php';
require __DIR__ . '/includes/feed.php';
require __DIR__ . '/includes/xmlrpc.php';

if ( ! wp_installing() ) {
	require __DIR__ . '/includes/copy-url.php';
}
