document.addEventListener( 'DOMContentLoaded', function() {
	const vars = window.ngarab_copy_vars || {};
	const copiedText = vars.copied_text || 'Copied!';
	const playText = vars.play_text || 'Listen';
	const pauseText = vars.pause_text || 'Pause';
	const siteName = vars.site_name || document.title || '';
	const cardThemeKey = vars.card_theme || 'parchment';

	const CARD_THEMES = {
		parchment: {
			bgStart: '#fdfbf7',
			bgEnd: '#f4efe4',
			border: '#c5a059',
			arabic: '#1d2327',
			translation: '#4a5568',
			footer: '#9a7b3e'
		},
		emerald: {
			bgStart: '#0f3d2e',
			bgEnd: '#09291f',
			border: '#d4af37',
			arabic: '#fdf8ec',
			translation: '#d6e4dc',
			footer: '#d4af37'
		},
		midnight: {
			bgStart: '#141926',
			bgEnd: '#0b0e17',
			border: '#d4af37',
			arabic: '#f7f3e8',
			translation: '#c4cbd9',
			footer: '#d4af37'
		}
	};

	// 1. Copy to Clipboard via WordPress core ClipboardJS.
	const ClipboardHandler = window.ClipboardJS || window.Clipboard;
	if ( typeof ClipboardHandler !== 'undefined' ) {
		const clipboard = new ClipboardHandler( '.arab-copy-btn' );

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
	}

	// Shared audio state so only one murottal plays at a time.
	let activeAudio = null;
	let activeAudioBtn = null;

	const stopActiveAudio = function() {
		if ( activeAudio ) {
			activeAudio.pause();
			activeAudio.currentTime = 0;
			activeAudio = null;
		}
		if ( activeAudioBtn ) {
			activeAudioBtn.classList.remove( 'is-active' );
			activeAudioBtn.setAttribute( 'aria-pressed', 'false' );
			activeAudioBtn.textContent = playText;
			activeAudioBtn = null;
		}
	};

	// Helper: strip Arabic diacritics (harakat / tashkeel) from text nodes only.
	const HARAKAT_REGEX = /[\u0610-\u061A\u064B-\u065F\u0670\u06D6-\u06ED]/g;

	// Helper: wrap text for HTML5 Canvas Quote Card export.
	const wrapCanvasLines = function( ctx, text, maxWidth ) {
		const words = String( text || '' ).trim().split( /\s+/ );
		const lines = [];
		let current = '';

		for ( let i = 0; i < words.length; i++ ) {
			const test = current ? current + ' ' + words[ i ] : words[ i ];
			if ( ctx.measureText( test ).width > maxWidth && current ) {
				lines.push( current );
				current = words[ i ];
			} else {
				current = test;
			}
		}
		if ( current ) {
			lines.push( current );
		}
		return lines;
	};

	const downloadQuoteCard = function( container, arabicText, translationText ) {
		const width = 1080;
		const padding = 90;
		const maxTextWidth = width - padding * 2;
		const fontFamily = container.dataset.fontFamily || "'Scheherazade New', serif";

		const canvas = document.createElement( 'canvas' );
		const ctx = canvas.getContext( '2d' );
		if ( ! ctx ) {
			return;
		}

		// Measure lines first to compute dynamic card height.
		ctx.font = '56px ' + fontFamily;
		const arabicLines = wrapCanvasLines( ctx, arabicText, maxTextWidth );
		ctx.font = '28px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
		const transLines = translationText ? wrapCanvasLines( ctx, translationText, maxTextWidth ) : [];

		const arabicBlockHeight = arabicLines.length * 96;
		const transBlockHeight = transLines.length ? ( transLines.length * 42 + 48 ) : 0;
		const height = Math.max( 620, padding * 2 + arabicBlockHeight + transBlockHeight + 90 );

		canvas.width = width;
		canvas.height = height;

		// Background gradient based on selected theme.
		const palette = CARD_THEMES[ cardThemeKey ] || CARD_THEMES.parchment;
		const grad = ctx.createLinearGradient( 0, 0, width, height );
		grad.addColorStop( 0, palette.bgStart );
		grad.addColorStop( 1, palette.bgEnd );
		ctx.fillStyle = grad;
		ctx.fillRect( 0, 0, width, height );

		// Decorative double border.
		ctx.strokeStyle = palette.border;
		ctx.lineWidth = 4;
		ctx.strokeRect( 28, 28, width - 56, height - 56 );
		ctx.lineWidth = 1.5;
		ctx.strokeRect( 40, 40, width - 80, height - 80 );

		// Draw Arabic lines (RTL centered).
		ctx.fillStyle = palette.arabic;
		ctx.textAlign = 'center';
		ctx.direction = 'rtl';
		ctx.font = '56px ' + fontFamily;

		let y = padding + 64;
		arabicLines.forEach( function( line ) {
			ctx.fillText( line, width / 2, y );
			y += 96;
		} );

		// Draw Translation lines (LTR centered).
		if ( transLines.length ) {
			y += 24;
			ctx.direction = 'ltr';
			ctx.fillStyle = palette.translation;
			ctx.font = '28px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
			transLines.forEach( function( line ) {
				ctx.fillText( line, width / 2, y );
				y += 42;
			} );
		}

		// Footer branding.
		if ( siteName ) {
			ctx.direction = 'ltr';
			ctx.fillStyle = palette.footer;
			ctx.font = '600 22px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
			ctx.fillText( siteName, width / 2, height - 62 );
		}

		const link = document.createElement( 'a' );
		link.download = 'ngarab-quote.png';
		link.href = canvas.toDataURL( 'image/png' );
		link.click();
	};

	// 2. Delegated event listener for Reader Controls, Audio, WhatsApp Share, and Quote Card.
	document.addEventListener( 'click', function( event ) {
		const target = event.target.closest( '.ngarab-tool-btn, .ngarab-action-btn' );
		if ( ! target ) {
			return;
		}

		const container = target.closest( '.arab-container' );
		if ( ! container ) {
			return;
		}

		const arabEl = container.querySelector( '.arab' );

		// Font size zoom (A+ / A-).
		if ( target.classList.contains( 'ngarab-zoom-in' ) || target.classList.contains( 'ngarab-zoom-out' ) ) {
			const current = parseInt( container.dataset.fontSize || '24', 10 );
			const delta = target.classList.contains( 'ngarab-zoom-in' ) ? 3 : -3;
			const next = Math.min( 72, Math.max( 12, current + delta ) );
			container.dataset.fontSize = String( next );
			container.style.setProperty( '--ng-arab-font-size', next + 'pt' );
			container.style.setProperty( '--ng-arab-mobile-font-size', Math.max( 12, next - 4 ) + 'pt' );
			return;
		}

		// Toggle Harakat (diacritics).
		if ( target.classList.contains( 'ngarab-toggle-harakat' ) && arabEl ) {
			const stripped = target.getAttribute( 'aria-pressed' ) === 'true';
			if ( ! arabEl.dataset.originalHtml ) {
				arabEl.dataset.originalHtml = arabEl.innerHTML;
			}

			if ( stripped ) {
				arabEl.innerHTML = arabEl.dataset.originalHtml;
				target.setAttribute( 'aria-pressed', 'false' );
				target.classList.remove( 'is-active' );
			} else {
				const walker = document.createTreeWalker( arabEl, NodeFilter.SHOW_TEXT, null );
				let node;
				while ( ( node = walker.nextNode() ) ) {
					node.nodeValue = node.nodeValue.replace( HARAKAT_REGEX, '' );
				}
				target.setAttribute( 'aria-pressed', 'true' );
				target.classList.add( 'is-active' );
			}
			return;
		}

		// Toggle Translation / Transliteration meta.
		if ( target.classList.contains( 'ngarab-toggle-meta' ) ) {
			const metaEl = container.querySelector( '.arab-meta' );
			if ( ! metaEl ) {
				return;
			}
			const hidden = metaEl.classList.toggle( 'ngarab-hidden' );
			target.setAttribute( 'aria-pressed', hidden ? 'true' : 'false' );
			target.classList.toggle( 'is-active', hidden );
			return;
		}

		// Audio Murottal Play/Pause.
		if ( target.classList.contains( 'ngarab-audio-btn' ) ) {
			const audioUrl = target.dataset.audioUrl;
			if ( ! audioUrl ) {
				return;
			}

			if ( activeAudioBtn === target && activeAudio ) {
				stopActiveAudio();
				return;
			}

			stopActiveAudio();
			const audio = new Audio( audioUrl );
			activeAudio = audio;
			activeAudioBtn = target;

			target.classList.add( 'is-active' );
			target.setAttribute( 'aria-pressed', 'true' );
			target.textContent = pauseText;

			audio.addEventListener( 'ended', stopActiveAudio );
			audio.addEventListener( 'error', stopActiveAudio );
			audio.play().catch( stopActiveAudio );
			return;
		}

		// WhatsApp Share.
		if ( target.classList.contains( 'ngarab-wa-btn' ) ) {
			const arabicText = target.dataset.arabic || '';
			const translationText = target.dataset.translation || '';
			const parts = [ arabicText ];
			if ( translationText ) {
				parts.push( translationText );
			}
			parts.push( window.location.href );
			const waUrl = 'https://wa.me/?text=' + encodeURIComponent( parts.join( '\n\n' ) );
			window.open( waUrl, '_blank', 'noopener,noreferrer' );
			return;
		}

		// Save Quote Card PNG.
		if ( target.classList.contains( 'ngarab-card-btn' ) ) {
			downloadQuoteCard( container, target.dataset.arabic || '', target.dataset.translation || '' );
		}
	} );
} );
