# RSS Reply

<!-- Generated from readme.txt by "npm run readme". Do not edit. -->

- **Contributors:** voitto
- **Tags:** rss, feed, comments, reply, conversation
- **Requires at least:** 6.8
- **Tested up to:** 7.2
- **Requires PHP:** 7.4
- **Stable tag:** 0.1.0
- **License:** GPL-2.0-or-later
- **License URI:** https://www.gnu.org/licenses/gpl-2.0.html

Let friends reply to your posts from their feed reader. Each reply becomes a pending comment.

## Description

RSS Reply gives each user of your site a personal feed URL. A friend who subscribes to it in a feed reader that supports replies can answer your posts without leaving the reader.

* Each reply becomes a comment under your friend's account. It always waits for your approval.
* Approved comments appear in your friends' personal feeds, including your own answers, so the conversation continues in the reader.
* The public feed of your site does not change.

Replies use the [RSS GroupChat](https://github.com/voitto/rssGroupChat) specification. Each post is one conversation. This [fork of PressForward](https://github.com/voitto/pressforward) is a feed reader for WordPress that supports it.

### What is in a personal feed

Your latest posts, and the 50 latest approved comments on them. Private posts and posts with a password are not included. A post with closed comments is included, but cannot be replied to.

### What is supported

Text replies (`metaWeblog.newPost`). Attachments, deleting a reply, reactions, group icons and member lists are part of the specification but are not supported yet.

## Installation

On the site that publishes posts:

1. Upload the plugin to `/wp-content/plugins/rss-reply` and activate it.
2. Give each friend an account. Add them in Users > Add User, or turn on "Anyone can register" in Settings > General until they have signed up. The Subscriber role is enough.
3. Ask each friend to log in, open the menu under their name in the toolbar, and choose "Copy Feed URL with my login identity".
4. Approve replies in Comments, as you do with other comments.

Your friend then subscribes to the copied URL. In the PressForward fork that is Subscribed Feeds > Add Feeds. Posts that accept replies get a Reply button.

For a conversation in both directions, each of you installs both plugins and subscribes to the other.

## Frequently Asked Questions

### Is the feed URL secret?

Yes. Anyone who has it can send comments under that person's name. Those comments still wait for your approval. Use HTTPS, so that the URL is not visible on the network.

### What if a feed URL leaks?

Choose "Reset feed URL" on the profile screen. The old URL stops working at once, and the feed reader needs the new one. Administrators can also reset the URL of another user.

### How do I stop someone from replying?

Delete the account, or set its role to "No role for this site".

### Does it need xmlrpc.php?

No. Replies go to the feed URL itself, so it works on sites that block `xmlrpc.php`.

### Can people reply to pages or custom post types?

Only to posts. Use the `rss_reply_post_types` filter to allow more types. Your feed must include them too.

## Changelog

### 0.1.0

* First version.
