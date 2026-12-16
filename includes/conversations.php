<?php
/**
 * Maps blog posts to RSS GroupChat conversations.
 *
 * Every post is one conversation. Its messages are the post and the approved
 * comments on it.
 *
 * @package RssReply
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gets the post types that can be replied to.
 *
 * @return string[]
 */
function rss_reply_get_post_types() {
	/**
	 * Filters the post types that can be replied to from a feed reader.
	 *
	 * @param string[] $post_types Post types. Default `post`.
	 */
	return (array) apply_filters( 'rss_reply_post_types', array( 'post' ) );
}

/**
 * Whether a post and its comments may appear in personal feeds.
 *
 * @param WP_Post|null $post Post.
 * @return bool
 */
function rss_reply_is_post_visible( $post ) {
	return $post
		&& in_array( $post->post_type, rss_reply_get_post_types(), true )
		&& 'publish' === $post->post_status
		&& is_post_publicly_viewable( $post )
		&& '' === $post->post_password;
}

/**
 * Gets the conversation ID for a post.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function rss_reply_get_group_id( $post_id ) {
	return 'post-' . (int) $post_id;
}

/**
 * Gets the post for a conversation ID, if it accepts replies.
 *
 * @param string $group_id Conversation ID.
 * @return WP_Post|null
 */
function rss_reply_get_post_by_group_id( $group_id ) {
	if ( ! is_string( $group_id ) || ! preg_match( '/^post-([1-9][0-9]*)$/', $group_id, $matches ) ) {
		return null;
	}

	$post = get_post( (int) $matches[1] );

	return rss_reply_is_post_visible( $post ) ? $post : null;
}
