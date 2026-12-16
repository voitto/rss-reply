/**
 * Copies the current user's personal feed URL.
 */
( function () {
	const { url, copied, manual } = window.rssReplyCopy;

	/**
	 * Copies without the Clipboard API, which browsers offer on HTTPS only.
	 *
	 * @return {boolean} Whether the copy worked.
	 */
	function copyWithSelection() {
		const field = document.createElement( 'textarea' );
		field.value = url;
		field.readOnly = true;
		field.style.position = 'fixed';
		field.style.opacity = '0';
		document.body.append( field );
		field.select();
		const worked = document.execCommand( 'copy' );
		field.remove();
		return worked;
	}

	async function copy() {
		try {
			await navigator.clipboard.writeText( url );
			return true;
		} catch {
			return copyWithSelection();
		}
	}

	document.addEventListener( 'click', async ( event ) => {
		const trigger = event.target.closest(
			'#wp-admin-bar-rss-reply-copy a, .rss-reply-copy'
		);

		if ( ! trigger ) {
			return;
		}

		event.preventDefault();

		if ( ! ( await copy() ) ) {
			// eslint-disable-next-line no-alert
			window.prompt( manual, url );
			return;
		}

		window.wp.a11y.speak( copied );

		if ( ! trigger.dataset.label ) {
			trigger.dataset.label = trigger.textContent;
			trigger.textContent = copied;
			setTimeout( () => {
				trigger.textContent = trigger.dataset.label;
				delete trigger.dataset.label;
			}, 2000 );
		}
	} );
} )();
