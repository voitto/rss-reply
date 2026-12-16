<?php
/**
 * Receives replies: MetaWeblog XML-RPC calls posted to a personal feed URL.
 *
 * @package RssReply
 */

defined( 'ABSPATH' ) || exit;

/**
 * Largest request body to accept, in bytes. A comment holds at most 64 KB.
 */
const RSS_REPLY_MAX_REQUEST = 262144;

/**
 * Answers an XML-RPC call and ends the request.
 *
 * @param WP_User|null $user User the key belongs to, or null if the key is not valid.
 */
function rss_reply_serve_xmlrpc( $user ) {
	require_once ABSPATH . WPINC . '/class-IXR.php';
	require_once __DIR__ . '/class-rss-reply-server.php';

	$request = (string) file_get_contents( 'php://input', false, null, 0, RSS_REPLY_MAX_REQUEST + 1 );

	new RSS_Reply_Server( $user, $request );
}
