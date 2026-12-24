/**
 * SeoMila editor script.
 *
 * Vanilla JavaScript, no build step and no external dependencies. Updates the
 * search preview, the character counters and the social image picker.
 *
 * @package SeoMila
 */
( function () {
	'use strict';

	var box = document.querySelector( '[data-seomila-box]' );
	var tabs = box ? box.querySelectorAll( '[data-seomila-tab]' ) : [];
	var panels = box ? box.querySelectorAll( '[data-seomila-panel]' ) : [];

	if ( ! box || ! tabs.length || ! panels.length ) {
		return;
	}

	/**
	 * Show one tab panel and update tab state.
	 *
	 * @param {string}  key   Tab key.
	 * @param {boolean} focus Whether to move focus to the selected tab.
	 * @return {void}
	 */
	function activateTab( key, focus ) {
		Array.prototype.forEach.call( tabs, function ( tab ) {
			var active = tab.getAttribute( 'data-seomila-tab' ) === key;

			tab.classList.toggle( 'is-active', active );
			tab.setAttribute( 'aria-selected', active ? 'true' : 'false' );
			tab.setAttribute( 'tabindex', active ? '0' : '-1' );

			if ( active && focus ) {
				tab.focus();
			}
		} );

		Array.prototype.forEach.call( panels, function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-seomila-panel' ) !== key;
		} );
	}

	box.classList.add( 'is-tabbed' );

	var selected = box.querySelector( '[data-seomila-tab][aria-selected="true"]' );

	activateTab( selected ? selected.getAttribute( 'data-seomila-tab' ) : tabs[0].getAttribute( 'data-seomila-tab' ), false );

	Array.prototype.forEach.call( tabs, function ( tab, index ) {
		tab.addEventListener( 'click', function () {
			activateTab( tab.getAttribute( 'data-seomila-tab' ), false );
		} );

		tab.addEventListener( 'keydown', function ( event ) {
			var next = null;

			if ( 'ArrowRight' === event.key ) {
				next = ( index + 1 ) % tabs.length;
			} else if ( 'ArrowLeft' === event.key ) {
				next = ( index - 1 + tabs.length ) % tabs.length;
			} else if ( 'Home' === event.key ) {
				next = 0;
			} else if ( 'End' === event.key ) {
				next = tabs.length - 1;
			}

			if ( null === next ) {
				return;
			}

			event.preventDefault();
			activateTab( tabs[ next ].getAttribute( 'data-seomila-tab' ), true );
		} );
	} );
}() );

( function () {
	'use strict';

	var box = document.querySelector( '[data-seomila-box]' );

	if ( ! box ) {
		return;
	}

	var strings = window.seomilaEditor || {};

	var titleInput = box.querySelector( '[data-seomila-field="title"]' );
	var descriptionInput = box.querySelector( '[data-seomila-field="description"]' );
	var previewTitle = box.querySelector( '[data-seomila-preview-title]' );
	var previewDescription = box.querySelector( '[data-seomila-preview-description]' );
	var titleFallback = box.getAttribute( 'data-seomila-title-fallback' ) || '';
	var descriptionFallback = box.getAttribute( 'data-seomila-description-fallback' ) || '';

	/**
	 * Value or fallback.
	 *
	 * @param {string} value    Current input value.
	 * @param {string} fallback Fallback text.
	 * @return {string}
	 */
	function text( value, fallback ) {
		var trimmed = ( value || '' ).trim();

		return trimmed || fallback;
	}

	/**
	 * Refresh the search result preview.
	 *
	 * @return {void}
	 */
	function updatePreview() {
		if ( previewTitle && titleInput ) {
			previewTitle.textContent = text( titleInput.value, titleFallback );
		}

		if ( previewDescription && descriptionInput ) {
			previewDescription.textContent = text( descriptionInput.value, descriptionFallback );
		}
	}

	/**
	 * Update one character counter.
	 *
	 * @param {HTMLElement} input Field input.
	 * @return {void}
	 */
	function updateCounter( input ) {
		if ( ! input ) {
			return;
		}

		var key = input.getAttribute( 'data-seomila-field' );
		var counter = box.querySelector( '[data-seomila-counter="' + key + '"]' );

		if ( ! counter ) {
			return;
		}

		var limit = parseInt( input.getAttribute( 'data-seomila-soft-limit' ), 10 ) || 0;
		var length = input.value.length;

		counter.textContent = limit ? length + ' / ' + limit : String( length );
		counter.classList.toggle( 'is-over', limit > 0 && length > limit );
	}

	/**
	 * Wire one field to the preview and its counter.
	 *
	 * @param {HTMLElement} input Field input.
	 * @return {void}
	 */
	function wire( input ) {
		if ( ! input ) {
			return;
		}

		input.addEventListener( 'input', function () {
			updatePreview();
			updateCounter( input );
		} );

		updateCounter( input );
	}

	wire( titleInput );
	wire( descriptionInput );
	updatePreview();

	var preview = box.querySelector( '[data-seomila-preview]' );
	var previewModeButtons = box.querySelectorAll( '[data-seomila-preview-mode]' );

	Array.prototype.forEach.call( previewModeButtons, function ( button ) {
		button.addEventListener( 'click', function () {
			var isMobile = 'mobile' === button.getAttribute( 'data-seomila-preview-mode' );

			Array.prototype.forEach.call( previewModeButtons, function ( item ) {
				var active = item === button;

				item.classList.toggle( 'is-active', active );
				item.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );

			if ( preview ) {
				preview.classList.toggle( 'is-mobile', isMobile );
			}
		} );
	} );

	var imageInput = box.querySelector( '[data-seomila-image-input]' );
	var imagePreview = box.querySelector( '[data-seomila-image-preview]' );
	var imageState = box.querySelector( '[data-seomila-image-state]' );
	var selectButton = box.querySelector( '[data-seomila-image-select]' );
	var removeButton = box.querySelector( '[data-seomila-image-remove]' );
	var frame = null;

	/**
	 * Apply an attachment to the social image field.
	 *
	 * @param {Object|null} attachment Attachment data.
	 * @return {void}
	 */
	function setImage( attachment ) {
		if ( ! imageInput || ! imagePreview ) {
			return;
		}

		if ( ! attachment ) {
			imageInput.value = '0';
			imagePreview.removeAttribute( 'src' );
			imagePreview.classList.add( 'is-empty' );

			if ( imageState ) {
				imageState.textContent = strings.noImage || 'No image selected';
			}

			return;
		}

		var sizes = attachment.sizes || {};
		var url = ( sizes.medium && sizes.medium.url ) || attachment.url || '';

		imageInput.value = String( attachment.id );
		imagePreview.src = url;
		imagePreview.classList.toggle( 'is-empty', ! url );

		if ( imageState ) {
			imageState.textContent = attachment.title || attachment.filename || '';
		}
	}

	if ( selectButton && window.wp && window.wp.media ) {
		selectButton.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			if ( ! frame ) {
				frame = window.wp.media( {
					title: strings.mediaTitle || 'Select social image',
					button: { text: strings.mediaButton || 'Use this image' },
					library: { type: 'image' },
					multiple: false
				} );

				frame.on( 'select', function () {
					var selection = frame.state().get( 'selection' ).first();

					if ( selection ) {
						setImage( selection.toJSON() );
					}
				} );
			}

			frame.open();
		} );
	}

	if ( removeButton ) {
		removeButton.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			setImage( null );
		} );
	}

	var analysisConfig = strings.analysis || {};
	var analysisPanel = box.querySelector( '[data-seomila-analysis]' );
	var analysisSummary = box.querySelector( '[data-seomila-analysis-summary]' );
	var analysisList = box.querySelector( '[data-seomila-analysis-list]' );
	var focusInput = box.querySelector( '[data-seomila-field="focus_keyword"]' );
	var analysisTimer = null;
	var analysisRequest = 0;

	/**
	 * Content from the block editor or the classic textarea.
	 *
	 * @return {string}
	 */
	function currentContent() {
		var sources = [ window ];

		try {
			if ( window.parent && window.parent !== window ) {
				sources.push( window.parent );
			}
		} catch ( error ) {}

		for ( var i = 0; i < sources.length; i++ ) {
			var wp = sources[ i ].wp;

			if ( wp && wp.data && wp.data.select ) {
				try {
					var editor = wp.data.select( 'core/editor' );

					if ( editor && typeof editor.getEditedPostContent === 'function' ) {
						var content = editor.getEditedPostContent();

						if ( content ) {
							return content;
						}
					}
				} catch ( error ) {}
			}
		}

		var textarea = document.getElementById( 'content' );

		return textarea ? textarea.value : '';
	}

	/**
	 * Render the analysis result.
	 *
	 * @param {Object} data Response payload.
	 * @return {void}
	 */
	function renderAnalysis( data ) {
		if ( analysisSummary ) {
			analysisSummary.textContent = data.summary_text || '';
		}

		if ( ! analysisList ) {
			return;
		}

		while ( analysisList.firstChild ) {
			analysisList.removeChild( analysisList.firstChild );
		}

		var checks = data.checks || [];

		checks.forEach( function ( check ) {
			var item = document.createElement( 'li' );
			item.className = 'seomila-analysis__item seomila-analysis__item--' + ( check.status || 'warn' );

			var label = document.createElement( 'span' );
			label.className = 'seomila-analysis__label';
			label.textContent = check.label || '';

			var message = document.createElement( 'span' );
			message.className = 'seomila-analysis__message';
			message.textContent = check.message || '';

			item.appendChild( label );
			item.appendChild( message );
			analysisList.appendChild( item );
		} );
	}

	/**
	 * Request the analysis.
	 *
	 * @return {void}
	 */
	function runAnalysis() {
		if ( ! analysisConfig.restUrl || ! analysisConfig.postId ) {
			return;
		}

		analysisRequest += 1;

		var token = analysisRequest;

		if ( analysisSummary ) {
			analysisSummary.textContent = analysisConfig.running || '';
		}

		var payload = {
			post_id: analysisConfig.postId,
			title: titleInput ? titleInput.value : '',
			description: descriptionInput ? descriptionInput.value : '',
			focus_keyword: focusInput ? focusInput.value : '',
			content: currentContent()
		};

		window.fetch( analysisConfig.restUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': analysisConfig.nonce
			},
			body: JSON.stringify( payload )
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( data ) {
			if ( token !== analysisRequest ) {
				return;
			}

			renderAnalysis( data );
		} ).catch( function () {
			if ( token !== analysisRequest ) {
				return;
			}

			if ( analysisSummary ) {
				analysisSummary.textContent = analysisConfig.error || '';
			}
		} );
	}

	/**
	 * Debounce the analysis request.
	 *
	 * @return {void}
	 */
	function scheduleAnalysis() {
		if ( ! analysisConfig.restUrl ) {
			return;
		}

		window.clearTimeout( analysisTimer );
		analysisTimer = window.setTimeout( runAnalysis, 800 );
	}

	if ( analysisPanel ) {
		var contentArea = document.getElementById( 'content' );

		if ( contentArea ) {
			contentArea.addEventListener( 'input', scheduleAnalysis );
		}

		if ( focusInput ) {
			focusInput.addEventListener( 'input', scheduleAnalysis );
		}

		if ( titleInput ) {
			titleInput.addEventListener( 'input', scheduleAnalysis );
		}

		if ( descriptionInput ) {
			descriptionInput.addEventListener( 'input', scheduleAnalysis );
		}

		scheduleAnalysis();
	}
}() );

/**
 * SEO JSON import for the meta box.
 *
 * The file is read in the browser and only fills the existing fields; saving and
 * sanitization still go through the normal WordPress save path.
 *
 * @package SeoMila
 */
( function () {
	'use strict';

	var box = document.querySelector( '[data-seomila-box]' );

	if ( ! box ) {
		return;
	}

	var fileInput = box.querySelector( '[data-seomila-import-file]' );
	var applyButton = box.querySelector( '[data-seomila-import-apply]' );
	var status = box.querySelector( '[data-seomila-import-status]' );
	var strings = ( window.seomilaEditor && window.seomilaEditor.import ) || {};
	var pending = null;
	var MAX_SIZE = 512 * 1024;

	function setStatus( text ) {
		if ( status ) {
			status.textContent = text || '';
		}
	}

	function clean( value ) {
		return typeof value === 'string' ? value.trim() : '';
	}

	function clamp( value, max ) {
		value = clean( value );

		return value.length > max ? value.slice( 0, max ) : value;
	}

	function safeUrl( value ) {
		value = clean( value );

		if ( '' === value ) {
			return '';
		}

		try {
			var url = new URL( value );

			return ( 'http:' === url.protocol || 'https:' === url.protocol ) ? url.href : '';
		} catch ( error ) {
			return '';
		}
	}

	function enumValue( value, allowed ) {
		value = clean( value ).toLowerCase();

		return allowed.indexOf( value ) === -1 ? '' : value;
	}

	function normalize( data ) {
		if ( ! data || typeof data !== 'object' || Array.isArray( data ) ) {
			return null;
		}

		if ( data.seo && typeof data.seo === 'object' && ! Array.isArray( data.seo ) ) {
			data = data.seo;
		}

		var fields = {};
		var title = clean( data.title ) || clean( data.seo_title ) || clean( data.meta_title );
		var description = clean( data.description ) || clean( data.meta_description );
		var keyword = clean( data.primary_keyword ) || clean( data.focus_keyword ) || clean( data.keyword );

		if ( title ) {
			fields.title = clamp( title, 200 );
		}

		if ( description ) {
			fields.description = clamp( description, 300 );
		}

		if ( keyword ) {
			fields.focus_keyword = clamp( keyword, 100 );
		}

		var canonical = safeUrl( data.canonical || data.canonical_url );

		if ( canonical ) {
			fields.canonical = canonical;
		}

		var index = enumValue( data.robots_index || '', [ 'default', 'index', 'noindex' ] );

		if ( index ) {
			fields.robots_index = index;
		}

		var follow = enumValue( data.robots_follow || '', [ 'default', 'follow', 'nofollow' ] );

		if ( follow ) {
			fields.robots_follow = follow;
		}

		return Object.keys( fields ).length > 0 ? fields : null;
	}

	function setField( name, value ) {
		var element = null;

		if ( 'title' === name ) {
			element = box.querySelector( '[data-seomila-field="title"]' );
		} else if ( 'description' === name ) {
			element = box.querySelector( '[data-seomila-field="description"]' );
		} else if ( 'focus_keyword' === name ) {
			element = box.querySelector( '[data-seomila-field="focus_keyword"]' );
		} else if ( 'canonical' === name ) {
			element = document.getElementById( 'seomila-canonical' );
		} else if ( 'robots_index' === name ) {
			element = document.getElementById( 'seomila-robots-index' );
		} else if ( 'robots_follow' === name ) {
			element = document.getElementById( 'seomila-robots-follow' );
		}

		if ( ! element ) {
			return false;
		}

		element.value = value;

		var eventName = 'SELECT' === element.tagName ? 'change' : 'input';

		element.dispatchEvent( new Event( eventName, { bubbles: true } ) );

		return true;
	}

	if ( fileInput ) {
		fileInput.addEventListener( 'change', function () {
			pending = null;

			if ( applyButton ) {
				applyButton.disabled = true;
			}

			var file = fileInput.files && fileInput.files[0];

			if ( ! file ) {
				setStatus( '' );

				return;
			}

			if ( file.size > MAX_SIZE ) {
				setStatus( strings.tooLarge || 'The file is too large.' );
				fileInput.value = '';

				return;
			}

			if ( ! /\.json$/i.test( file.name ) && 'application/json' !== file.type ) {
				setStatus( strings.invalid || 'Unsupported file.' );
				fileInput.value = '';

				return;
			}

			var reader = new FileReader();

			reader.onload = function () {
				var data;

				try {
					data = JSON.parse( String( reader.result || '' ).replace( /^\uFEFF/, '' ) );
				} catch ( error ) {
					setStatus( strings.invalid || 'Invalid JSON.' );

					return;
				}

				pending = normalize( data );

				if ( ! pending ) {
					setStatus( strings.empty || 'No supported fields.' );

					return;
				}

				if ( applyButton ) {
					applyButton.disabled = false;
				}

				setStatus( strings.loaded || 'File loaded.' );
			};

			reader.onerror = function () {
				setStatus( strings.invalid || 'Invalid JSON.' );
			};

			reader.readAsText( file );
		} );
	}

	if ( applyButton ) {
		applyButton.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			if ( ! pending ) {
				return;
			}

			var applied = 0;

			Object.keys( pending ).forEach( function ( name ) {
				if ( setField( name, pending[ name ] ) ) {
					applied += 1;
				}
			} );

			setStatus( applied > 0 ? ( strings.applied || 'Fields updated.' ) : ( strings.empty || 'No supported fields.' ) );

			applyButton.disabled = true;
			fileInput.value = '';
			pending = null;
		} );
	}
}() );