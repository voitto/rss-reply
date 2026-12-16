<?php
/**
 * XML-RPC server for personal feed URLs.
 *
 * @package RssReply
 */

defined( 'ABSPATH' ) || exit;

/**
 * Implements the RSS GroupChat methods that this plugin supports.
 */
class RSS_Reply_Server extends IXR_Server {
	/**
	 * User who is calling.
	 *
	 * @var WP_User
	 */
	private $user;

	/**
	 * Answers a request.
	 *
	 * @param WP_User|null $user    User the key belongs to, or null if the key is not valid.
	 * @param string       $request Request body.
	 */
	public function __construct( $user, $request ) {
		if ( ! $user ) {
			$this->error( 403, __( 'This feed URL is no longer valid. Log in to the site and copy your feed URL again.', 'rss-reply' ) );
		}

		if ( strlen( $request ) > RSS_REPLY_MAX_REQUEST ) {
			$this->error( 413, __( 'This reply is too long.', 'rss-reply' ) );
		}

		if ( '' === trim( $request ) ) {
			$this->error( -32700, __( 'The request is empty.', 'rss-reply' ) );
		}

		$this->user = $user;

		parent::__construct(
			array(
				'metaWeblog.newPost'        => array( $this, 'new_post' ),
				'metaWeblog.newMediaObject' => array( $this, 'not_supported' ),
				'metaWeblog.deletePost'     => array( $this, 'not_supported' ),
				'groupchat.setReaction'     => array( $this, 'not_supported' ),
			),
			$request
		);
	}

	/**
	 * Adds the standard system methods, without the one that batches calls.
	 */
	public function setCallbacks() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
		parent::setCallbacks();
		unset( $this->callbacks['system.multicall'] );
	}

	/**
	 * Answers methods of the specification that this plugin does not support yet.
	 *
	 * @return IXR_Error
	 */
	public function not_supported() {
		return new IXR_Error( 501, __( 'This site accepts text replies only.', 'rss-reply' ) );
	}

	/**
	 * Handles metaWeblog.newPost: adds a pending comment.
	 *
	 * @param array $args Blog ID, username, password, content struct, publish flag.
	 *                    The key in the URL identifies the user, so only the struct is used.
	 * @return string|IXR_Error Comment ID.
	 */
	public function new_post( $args ) {
		$content = is_array( $args ) && isset( $args[3] ) && is_array( $args[3] ) ? $args[3] : null;

		if ( null === $content ) {
			return new IXR_Error( 400, __( 'The reply has no content struct.', 'rss-reply' ) );
		}

		if ( ! empty( $content['enclosure'] ) ) {
			return $this->not_supported();
		}

		$categories = isset( $content['categories'] ) ? array_values( (array) $content['categories'] ) : array();
		$post       = rss_reply_get_post_by_group_id( $categories ? $categories[0] : '' );

		if ( ! $post ) {
			return new IXR_Error( 404, __( 'The post you are replying to was not found.', 'rss-reply' ) );
		}

		// Readers fill in a title by themselves, so it only counts when it is all there is.
		$text = isset( $content['description'] ) ? $content['description'] : ( isset( $content['title'] ) ? $content['title'] : '' );

		return $this->add_comment( $post, is_scalar( $text ) ? trim( (string) $text ) : '' );
	}

	/**
	 * Adds a pending comment by the calling user.
	 *
	 * Goes through the same checks as the site's comment form: length, duplicates,
	 * flooding, closed comments, allowed HTML and spam filters.
	 *
	 * @param WP_Post $post Post to comment on.
	 * @param string  $text Comment text.
	 * @return string|IXR_Error Comment ID.
	 */
	private function add_comment( $post, $text ) {
		wp_set_current_user( $this->user->ID );

		add_filter( 'pre_comment_approved', array( $this, 'hold_for_moderation' ), PHP_INT_MAX );
		$comment = wp_handle_comment_submission(
			array(
				'comment_post_ID' => $post->ID,
				'comment'         => $text,
			)
		);
		remove_filter( 'pre_comment_approved', array( $this, 'hold_for_moderation' ), PHP_INT_MAX );

		if ( is_wp_error( $comment ) ) {
			$code    = $comment->get_error_data();
			$message = html_entity_decode( wp_strip_all_tags( $comment->get_error_message() ), ENT_QUOTES, 'UTF-8' );

			return new IXR_Error(
				is_int( $code ) && $code >= 400 ? $code : 400,
				$message ? $message : __( 'The reply could not be saved.', 'rss-reply' )
			);
		}

		return (string) $comment->comment_ID;
	}

	/**
	 * Holds a comment for moderation, whatever the site's discussion settings are.
	 *
	 * A feed URL can leak, so it never publishes anything by itself.
	 *
	 * @param int|string|WP_Error $approved Status that WordPress chose.
	 * @return int|string|WP_Error
	 */
	public function hold_for_moderation( $approved ) {
		return is_wp_error( $approved ) || in_array( $approved, array( 'spam', 'trash' ), true ) ? $approved : 0;
	}
}
