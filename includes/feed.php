<?php
/**
 * Personal feeds: the site's RSS feed, requested with a user's key.
 *
 * GET returns the feed with RSS GroupChat elements and recent comments added.
 * POST is an XML-RPC call, see xmlrpc.php.
 *
 * @package RssReply
 */

defined( 'ABSPATH' ) || exit;

const RSS_REPLY_NAMESPACE = 'https://rss.ag/rss-groupchat-extension/ns/1.0/';

/**
 * Handles feed requests that carry a key.
 *
 * @param WP $wp WordPress environment.
 */
function rss_reply_parse_request( $wp ) {
	// The key is the credential here, so there is no nonce to check.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( empty( $wp->query_vars['feed'] ) || ! isset( $_GET[ RSS_REPLY_QUERY_ARG ] ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$user = rss_reply_get_user_by_key( sanitize_text_field( wp_unslash( $_GET[ RSS_REPLY_QUERY_ARG ] ) ) );

	// The response is for one person, so no cache may store it or answer for it.
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );

	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		rss_reply_serve_xmlrpc( $user );
		exit;
	}

	if ( ! $user ) {
		status_header( 403 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		esc_html_e( 'This feed URL is no longer valid. Log in to the site and copy your feed URL again.', 'rss-reply' );
		exit;
	}

	// WordPress dates a feed by its newest post, so it would answer "not
	// modified" after a comment is approved.
	unset( $_SERVER['HTTP_IF_NONE_MATCH'], $_SERVER['HTTP_IF_MODIFIED_SINCE'] );
	add_filter( 'wp_headers', 'rss_reply_remove_validators' );

	$feed = new RSS_Reply_Feed( $user );
	add_action( 'rss2_ns', array( $feed, 'the_namespace' ) );
	add_action( 'rss2_item', array( $feed, 'the_post_elements' ) );
	// Late, so that comments follow the channel elements of other plugins.
	add_action( 'rss2_head', array( $feed, 'the_comments' ), 9999 );
}
add_action( 'parse_request', 'rss_reply_parse_request' );

/**
 * Removes the headers a client would use for a conditional request.
 *
 * @param string[] $headers Response headers.
 * @return string[]
 */
function rss_reply_remove_validators( $headers ) {
	unset( $headers['Last-Modified'], $headers['ETag'] );

	return $headers;
}

/**
 * Makes text safe for an XML element or attribute.
 *
 * Titles and comments can hold HTML entities that XML does not define, so the
 * text is decoded first.
 *
 * @param string $text Text, possibly with HTML.
 * @return string
 */
function rss_reply_xml( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', wp_check_invalid_utf8( $text, true ) );

	return htmlspecialchars( (string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
}

/**
 * Adds RSS GroupChat elements to the feed of one user.
 */
class RSS_Reply_Feed {
	/**
	 * User the feed belongs to.
	 *
	 * @var WP_User
	 */
	private $user;

	/**
	 * Constructor.
	 *
	 * @param WP_User $user User the feed belongs to.
	 */
	public function __construct( WP_User $user ) {
		$this->user = $user;
	}

	/**
	 * Outputs the namespace declaration.
	 */
	public function the_namespace() {
		echo 'xmlns:groupchat="' . esc_attr( RSS_REPLY_NAMESPACE ) . '"' . "\n";
	}

	/**
	 * Outputs the elements for the current post.
	 */
	public function the_post_elements() {
		$post = get_post();

		if ( rss_reply_is_post_visible( $post ) ) {
			$this->the_elements( $post, (int) $post->post_author );
		}
	}

	/**
	 * Outputs recent approved comments as items.
	 *
	 * They go in the site's main feed only, not in feeds for a category or a search.
	 */
	public function the_comments() {
		if ( is_archive() || is_search() || is_singular() ) {
			return;
		}

		$comments = get_comments(
			array(
				'status'      => 'approve',
				'type'        => 'comment',
				'post_type'   => rss_reply_get_post_types(),
				'post_status' => 'publish',
				'orderby'     => 'comment_date_gmt',
				'order'       => 'DESC',
				/**
				 * Filters how many recent comments a personal feed carries.
				 *
				 * @param int $number Number of comments. Default 50.
				 */
				'number'      => (int) apply_filters( 'rss_reply_comments_per_feed', 50 ),
			)
		);

		foreach ( $comments as $comment ) {
			$post = get_post( (int) $comment->comment_post_ID );

			if ( rss_reply_is_post_visible( $post ) ) {
				$this->the_comment( $comment, $post );
			}
		}
	}

	/**
	 * Outputs one comment as an item.
	 *
	 * @param WP_Comment $comment Comment.
	 * @param WP_Post    $post    Post the comment is on.
	 */
	private function the_comment( $comment, $post ) {
		// Not get_comment_link(): its page number changes as comments are added,
		// and readers use the link to recognize an item.
		$link = get_permalink( $post ) . '#comment-' . $comment->comment_ID;
		/* translators: %s: Post title. */
		$title = sprintf( __( 'Re: %s', 'rss-reply' ), get_the_title( $post ) );
		/** This filter is documented in wp-includes/comment-template.php */
		$content = apply_filters( 'comment_text', get_comment_text( $comment ), $comment, array() );

		// Every value below is escaped for XML, or is in a CDATA section that it cannot close.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo "\t<item>\n";
		echo "\t\t<title>" . rss_reply_xml( $title ) . "</title>\n";
		echo "\t\t<link>" . rss_reply_xml( $link ) . "</link>\n";
		echo "\t\t<dc:creator>" . rss_reply_xml( get_comment_author( $comment ) ) . "</dc:creator>\n";
		echo "\t\t<pubDate>" . mysql2date( 'D, d M Y H:i:s +0000', $comment->comment_date_gmt, false ) . "</pubDate>\n";
		echo "\t\t<guid isPermaLink=\"false\">" . rss_reply_xml( get_comment_guid( $comment ) ) . "</guid>\n";
		echo "\t\t<description>" . rss_reply_xml( $content ) . "</description>\n";
		echo "\t\t<content:encoded><![CDATA[" . str_replace( ']]>', ']]&gt;', $content ) . "]]></content:encoded>\n";
		// phpcs:enable

		$this->the_elements( $post, (int) $comment->user_id );

		echo "\t</item>\n";
	}

	/**
	 * Outputs the RSS GroupChat elements of an item.
	 *
	 * The group element is what makes a reader offer a reply, so it is left out
	 * when comments are closed.
	 *
	 * @param WP_Post $post      Post that is the conversation.
	 * @param int     $author_id User who wrote the item, or 0 for a visitor.
	 */
	private function the_elements( $post, $author_id ) {
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( comments_open( $post ) ) {
			printf(
				"\t\t<groupchat:group id=\"%s\" url=\"%s\" title=\"%s\" />\n",
				rss_reply_xml( rss_reply_get_group_id( $post->ID ) ),
				rss_reply_xml( rss_reply_get_feed_url( $this->user->ID ) ),
				rss_reply_xml( get_the_title( $post ) )
			);
		}

		printf( "\t\t<groupchat:isItemOwner>%s</groupchat:isItemOwner>\n", $author_id === $this->user->ID ? 'true' : 'false' );

		if ( $author_id ) {
			printf( "\t\t<groupchat:authorId>%d</groupchat:authorId>\n", $author_id );
		}
		// phpcs:enable
	}
}
