<?php
/**
 * Where users get their personal feed URL: the toolbar and the profile screen.
 *
 * @package RssReply
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the copy item to the user menu in the toolbar.
 *
 * @param WP_Admin_Bar $wp_admin_bar Toolbar.
 */
function rss_reply_admin_bar_menu( $wp_admin_bar ) {
	if ( ! current_user_can( 'read' ) ) {
		return;
	}

	$wp_admin_bar->add_node(
		array(
			'parent' => 'user-actions',
			'id'     => 'rss-reply-copy',
			'title'  => esc_html__( 'Copy Feed URL with my login identity', 'rss-reply' ),
			// Where the link goes if the script does not run.
			'href'   => get_edit_profile_url() . '#rss-reply',
		)
	);

	// Keep "Log Out" as the last item.
	$logout = $wp_admin_bar->get_node( 'logout' );
	if ( $logout ) {
		$wp_admin_bar->remove_node( 'logout' );
		$wp_admin_bar->add_node( $logout );
	}
}
// Late, because WordPress adds the user menu late too.
add_action( 'admin_bar_menu', 'rss_reply_admin_bar_menu', 10000 );

/**
 * Loads the script that copies the URL.
 */
function rss_reply_enqueue_script() {
	if ( ! is_user_logged_in() || ! current_user_can( 'read' ) || ! ( is_admin() || is_admin_bar_showing() ) ) {
		return;
	}

	wp_enqueue_script( 'rss-reply-copy', plugins_url( 'assets/copy-url.js', RSS_REPLY_FILE ), array( 'wp-a11y' ), RSS_REPLY_VERSION, true );
	wp_add_inline_script(
		'rss-reply-copy',
		'window.rssReplyCopy = ' . wp_json_encode(
			array(
				'url'    => rss_reply_get_feed_url( get_current_user_id() ),
				'copied' => __( 'Feed URL copied', 'rss-reply' ),
				'manual' => __( 'Copy your feed URL:', 'rss-reply' ),
			),
			JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'rss_reply_enqueue_script' );
add_action( 'admin_enqueue_scripts', 'rss_reply_enqueue_script' );

/**
 * Shows the feed URL on the profile screen.
 *
 * Administrators who edit someone else can reset the URL but do not see it,
 * because it lets its holder comment as that person.
 *
 * @param WP_User $user User being edited.
 */
function rss_reply_profile_section( $user ) {
	if ( ! user_can( $user, 'read' ) ) {
		return;
	}

	$is_self   = get_current_user_id() === $user->ID;
	$reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=rss_reply_reset&user_id=' . $user->ID ), 'rss_reply_reset_' . $user->ID );
	?>
	<h2 id="rss-reply"><?php esc_html_e( 'Feed URL with login identity', 'rss-reply' ); ?></h2>
	<?php if ( isset( $_GET['rss_reply_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'The feed URL was reset. The old one no longer works.', 'rss-reply' ); ?></p></div>
	<?php endif; ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">
				<?php if ( $is_self ) : ?>
					<label for="rss-reply-url"><?php esc_html_e( 'Your feed URL', 'rss-reply' ); ?></label>
				<?php else : ?>
					<?php esc_html_e( 'Feed URL', 'rss-reply' ); ?>
				<?php endif; ?>
			</th>
			<td>
				<?php if ( $is_self ) : ?>
					<p>
						<input type="text" id="rss-reply-url" class="regular-text code" readonly value="<?php echo esc_attr( rss_reply_get_feed_url( $user->ID ) ); ?>" />
						<button type="button" class="button rss-reply-copy"><?php esc_html_e( 'Copy', 'rss-reply' ); ?></button>
					</p>
					<p class="description"><?php esc_html_e( 'Subscribe to this URL in a feed reader that supports replies. Anyone who has it can comment as you, so keep it private.', 'rss-reply' ); ?></p>
				<?php endif; ?>
				<p>
					<a class="button" href="<?php echo esc_url( $reset_url ); ?>"><?php esc_html_e( 'Reset feed URL', 'rss-reply' ); ?></a>
				</p>
				<p class="description"><?php esc_html_e( 'The current URL stops working, and the feed reader needs the new one.', 'rss-reply' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'rss_reply_profile_section' );
add_action( 'edit_user_profile', 'rss_reply_profile_section' );

/**
 * Resets a feed URL from the profile screen.
 */
function rss_reply_handle_reset() {
	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;

	check_admin_referer( 'rss_reply_reset_' . $user_id );

	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		wp_die( esc_html__( 'You are not allowed to change this user.', 'rss-reply' ), 403 );
	}

	rss_reply_reset_key( $user_id );

	$url = get_current_user_id() === $user_id ? get_edit_profile_url() : get_edit_user_link( $user_id );
	wp_safe_redirect( add_query_arg( 'rss_reply_reset', '1', $url ) . '#rss-reply' );
	exit;
}
add_action( 'admin_post_rss_reply_reset', 'rss_reply_handle_reset' );
