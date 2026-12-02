/**
 * Frontend interactions for Copy Markdown for AI.
 */
( function () {
	function fallbackCopy( text ) {
		const textarea = document.createElement( 'textarea' );
		textarea.value = text;
		textarea.setAttribute( 'readonly', '' );
		textarea.style.position = 'fixed';
		textarea.style.opacity = '0';
		textarea.style.left = '-9999px';
		document.body.appendChild( textarea );
		textarea.select();
		let copied = false;
		try {
			copied = document.execCommand( 'copy' );
		} catch {
			copied = false;
		}
		document.body.removeChild( textarea );
		return copied;
	}

	async function copyText( text ) {
		if (
			typeof navigator !== 'undefined' &&
			navigator.clipboard &&
			typeof navigator.clipboard.writeText === 'function'
		) {
			try {
				await navigator.clipboard.writeText( text );
				return true;
			} catch {
				return fallbackCopy( text );
			}
		}
		return fallbackCopy( text );
	}

	function downloadMarkdown( text, filename ) {
		const blob = new Blob( [ text ], {
			type: 'text/markdown;charset=utf-8',
		} );
		const url = URL.createObjectURL( blob );
		const anchor = document.createElement( 'a' );
		anchor.href = url;
		anchor.download = filename || 'post.md';
		anchor.style.display = 'none';
		document.body.appendChild( anchor );
		anchor.click();
		document.body.removeChild( anchor );
		window.setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 1000 );
	}

	function initBar( bar ) {
		if ( bar.dataset.cmfaiReady === '1' ) {
			return;
		}
		bar.dataset.cmfaiReady = '1';

		const payloadEl = bar.querySelector( '.cmfai-payload' );
		if ( ! payloadEl ) {
			return;
		}

		let payload = null;
		try {
			payload = JSON.parse( payloadEl.textContent || '{}' );
		} catch {
			return;
		}
		if ( ! payload || typeof payload.markdown !== 'string' ) {
			return;
		}

		const statusEl = bar.querySelector( '.cmfai-status' );
		const copyBtn = bar.querySelector( '.cmfai-copy-btn' );
		const downloadBtn = bar.querySelector( '.cmfai-download-btn' );
		let statusTimer = null;

		function setStatus( msg ) {
			if ( ! statusEl ) {
				return;
			}
			statusEl.textContent = msg;
			if ( statusTimer ) {
				window.clearTimeout( statusTimer );
			}
			statusTimer = window.setTimeout( function () {
				statusEl.textContent = '';
			}, 3000 );
		}

		if ( copyBtn ) {
			copyBtn.addEventListener( 'click', async function () {
				const ok = await copyText( payload.markdown );
				if ( ok ) {
					copyBtn.classList.add( 'is-copied' );
					setStatus(
						payload.copiedMessage || 'Copied Markdown to clipboard.'
					);
					window.setTimeout( function () {
						copyBtn.classList.remove( 'is-copied' );
					}, 2500 );
				} else {
					setStatus(
						payload.copyErrorMessage ||
							'Copy failed. Please download the .md file instead.'
					);
				}
			} );
		}

		if ( downloadBtn ) {
			downloadBtn.addEventListener( 'click', function () {
				downloadMarkdown( payload.markdown, payload.filename );
				setStatus(
					payload.downloadedMsg || 'Downloaded Markdown file.'
				);
			} );
		}
	}

	function initAll() {
		const bars = document.querySelectorAll( '.cmfai-bar' );
		bars.forEach( initBar );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}
} )();
