document.addEventListener( 'DOMContentLoaded', function() {
	// WordPress core uses ClipboardJS, but some environments might expose Clipboard.
	const ClipboardHandler = window.ClipboardJS || window.Clipboard;

	if ( typeof ClipboardHandler === 'undefined' ) {
		return;
	}

	const clipboard = new ClipboardHandler( '.arab-copy-btn' );
	const copiedText = ( typeof window.ngarab_copy_vars !== 'undefined' && window.ngarab_copy_vars.copied_text )
		? window.ngarab_copy_vars.copied_text
		: 'Copied!';

	clipboard.on( 'success', function( e ) {
		const button = e.trigger;

		if ( ! button.dataset.originalLabel ) {
			button.dataset.originalLabel = button.textContent;
		}

		if ( button._ngarabCopyTimer ) {
			clearTimeout( button._ngarabCopyTimer );
		}

		button.classList.add( 'arab-copy-success' );
		button.textContent = copiedText;

		button._ngarabCopyTimer = setTimeout( function() {
			button.classList.remove( 'arab-copy-success' );
			button.textContent = button.dataset.originalLabel;
			button._ngarabCopyTimer = null;
		}, 2000 );

		e.clearSelection();
	} );
} );
