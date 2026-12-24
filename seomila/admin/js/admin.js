/**
 * SeoMila admin script.
 *
 * No build step: plain ES5-compatible JavaScript, no external dependencies.
 *
 * @package SeoMila
 */
( function () {
	'use strict';

	var strings = window.seomilaAdmin || {};

	/**
	 * Copy the text content of a target element to the clipboard.
	 *
	 * @param {HTMLElement} target Element holding the text.
	 * @return {Promise<void>}
	 */
	function copyText( target ) {
		var text = ( target.textContent || '' ).trim();

		if ( ! text ) {
			return Promise.reject( new Error( 'empty' ) );
		}

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text );
		}

		return Promise.reject( new Error( 'unsupported' ) );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-seomila-copy]' );

		if ( ! button ) {
			return;
		}

		event.preventDefault();

		var target = document.getElementById( button.getAttribute( 'data-seomila-copy' ) );
		var original = button.textContent;

		if ( ! target ) {
			return;
		}

		copyText( target ).then(
			function () {
				button.textContent = strings.copied || 'Copied';
				window.setTimeout( function () {
					button.textContent = original;
				}, 2000 );
			},
			function () {
				button.textContent = strings.copyFailed || 'Copy failed';
				window.setTimeout( function () {
					button.textContent = original;
				}, 3000 );
			}
		);
	} );

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;

		if ( ! form.classList || ! form.classList.contains( 'seomila-form' ) || form.hasAttribute( 'data-seomila-settings-form' ) ) {
			return;
		}

		var button = form.querySelector( 'input[type="submit"], button[type="submit"]' );

		if ( button ) {
			button.disabled = true;
		}
	} );
}() );

/**
 * Media library picker for settings fields.
 *
 * @package SeoMila
 */
( function () {
	'use strict';

	var boxes = document.querySelectorAll( '[data-seomila-media]' );

	if ( ! boxes.length || ! window.wp || ! window.wp.media ) {
		return;
	}

	var strings = window.seomilaAdmin || {};

	Array.prototype.forEach.call( boxes, function ( box ) {
		var input = box.querySelector( '[data-seomila-media-input]' );
		var preview = box.querySelector( '[data-seomila-media-preview]' );
		var state = box.querySelector( '[data-seomila-media-state]' );
		var select = box.querySelector( '[data-seomila-media-select]' );
		var remove = box.querySelector( '[data-seomila-media-remove]' );
		var frame = null;

		/**
		 * Apply an attachment to the field.
		 *
		 * @param {Object|null} attachment Attachment data.
		 * @return {void}
		 */
		function setImage( attachment ) {
			if ( ! input || ! preview ) {
				return;
			}

			if ( ! attachment ) {
				input.value = '0';
				preview.removeAttribute( 'src' );
				preview.classList.add( 'is-empty' );

				if ( state ) {
					state.textContent = strings.mediaNoImage || 'No image selected';
				}

				return;
			}

			var sizes = attachment.sizes || {};
			var url = ( sizes.medium && sizes.medium.url ) || attachment.url || '';

			input.value = String( attachment.id );
			preview.src = url;
			preview.classList.toggle( 'is-empty', ! url );

			if ( state ) {
				state.textContent = attachment.title || attachment.filename || '';
			}
		}

		if ( select ) {
			select.addEventListener( 'click', function ( event ) {
				event.preventDefault();

				if ( ! frame ) {
					frame = window.wp.media( {
						title: strings.mediaTitle || 'Select image',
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

		if ( remove ) {
			remove.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				setImage( null );
			} );
		}
	} );
}() );

/**
 * Redirect rule form helpers: conditional fields and disabled target handling.
 *
 * @package SeoMila
 */
( function () {
	'use strict';

	/**
	 * Synchronize conditional redirect form fields with the selected status and match type.
	 *
	 * @param {HTMLFormElement} form Rule form.
	 * @return {void}
	 */
	function syncRedirectForm( form ) {
		var status = form.querySelector( '[name="status_code"]' );
		var targetFields = form.querySelector( '[data-seomila-target-fields]' );
		var matchType = form.querySelector( '[name="match_type"]' );
		var prefixFields = form.querySelector( '[data-seomila-prefix-fields]' );
		var pathHint = form.querySelector( '[data-seomila-path-hint]' );
		var regexHint = form.querySelector( '[data-seomila-regex-hint]' );
		var queryMatch = form.querySelector( '[name="query_match"]' );
		var queryRow = form.querySelector( '[data-seomila-query-condition-row]' );
		var queryInput = form.querySelector( '[name="source_query"]' );

		if ( status && targetFields ) {
			var gone = status.value === '410' || status.value === '451';
			var targetInput = targetFields.querySelector( '[name="target_url"]' );

			if ( gone ) {
				targetFields.setAttribute( 'hidden', 'hidden' );
			} else {
				targetFields.removeAttribute( 'hidden' );
			}

			if ( targetInput ) {
				if ( gone ) {
					targetInput.removeAttribute( 'required' );
				} else {
					targetInput.setAttribute( 'required', 'required' );
				}
			}
		}

		if ( matchType && prefixFields ) {
			if ( matchType.value === 'prefix' ) {
				prefixFields.removeAttribute( 'hidden' );
			} else {
				prefixFields.setAttribute( 'hidden', 'hidden' );
			}
		}

		if ( matchType && ( pathHint || regexHint ) ) {
			var isRegex = matchType.value === 'regex';

			if ( pathHint ) {
				if ( isRegex ) {
					pathHint.setAttribute( 'hidden', 'hidden' );
				} else {
					pathHint.removeAttribute( 'hidden' );
				}
			}

			if ( regexHint ) {
				if ( isRegex ) {
					regexHint.removeAttribute( 'hidden' );
				} else {
					regexHint.setAttribute( 'hidden', 'hidden' );
				}
			}
		}

		if ( queryMatch && queryRow ) {
			var hasQueryCondition = queryMatch.value === 'exact' || queryMatch.value === 'contains';

			if ( hasQueryCondition ) {
				queryRow.removeAttribute( 'hidden' );
			} else {
				queryRow.setAttribute( 'hidden', 'hidden' );
			}

			if ( queryInput ) {
				if ( hasQueryCondition ) {
					queryInput.removeAttribute( 'disabled' );
				} else {
					queryInput.setAttribute( 'disabled', 'disabled' );
				}
			}
		}
	}

	Array.prototype.forEach.call( document.querySelectorAll( '[data-seomila-redirect-form]' ), function ( form ) {
		syncRedirectForm( form );

		form.addEventListener( 'change', function ( event ) {
			var target = event.target;

			if ( ! target || ! target.name ) {
				return;
			}

			if ( target.name === 'status_code' || target.name === 'match_type' || target.name === 'query_match' ) {
				syncRedirectForm( form );
			}

			if ( target.name === 'is_external' && target.checked ) {
				var queryMode = form.querySelector( '[name="query_mode"]' );

				if ( queryMode && queryMode.value === 'preserve' ) {
					queryMode.value = 'ignore';
				}
			}
		} );
	} );

	Array.prototype.forEach.call( document.querySelectorAll( '[data-seomila-redirects-check-all]' ), function ( master ) {
		var scope = master.closest( 'table' );

		if ( ! scope ) {
			return;
		}

		var boxes = scope.querySelectorAll( 'input[name="ids[]"]' );

		master.addEventListener( 'change', function () {
			Array.prototype.forEach.call( boxes, function ( box ) {
				box.checked = master.checked;
			} );
		} );

		Array.prototype.forEach.call( boxes, function ( box ) {
			box.addEventListener( 'change', function () {
				var checked = 0;

				Array.prototype.forEach.call( boxes, function ( item ) {
					if ( item.checked ) {
						checked++;
					}
				} );

				master.checked = checked === boxes.length;
				master.indeterminate = checked > 0 && checked < boxes.length;
			} );
		} );
	} );

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;

		if ( ! form || ! form.getAttribute ) {
			return;
		}

		var message = form.getAttribute( 'data-seomila-confirm' );

		if ( ! message ) {
			return;
		}

		var condition = form.getAttribute( 'data-seomila-confirm-if' );

		if ( condition ) {
			var parts = condition.split( ':' );
			var field = form.querySelector( '[name="' + parts[ 0 ] + '"]' );

			if ( ! field || field.value !== parts[ 1 ] ) {
				return;
			}
		}

		if ( ! window.confirm( message ) ) {
			event.preventDefault();
			event.stopPropagation();
		}
	}, true );
}() );

/**
 * Settings forms: REST save, progress dialog and toast feedback.
 *
 * @package SeoMila
 */
( function () {
	'use strict';

	var config = window.seomilaAdmin || {};
	var forms = document.querySelectorAll( 'form[data-seomila-settings-form]' );

	if ( ! forms.length ) {
		return;
	}

	var progressDialog = document.getElementById( 'seomila-progress-dialog' );

	if ( progressDialog ) {
		progressDialog.addEventListener( 'cancel', function ( event ) {
			event.preventDefault();
		} );
	}

	/**
	 * Translate a localized string with an English fallback.
	 *
	 * @param {string} key      Config key.
	 * @param {string} fallback Fallback text.
	 * @return {string} Text.
	 */
	function t( key, fallback ) {
		return Object.prototype.hasOwnProperty.call( config, key ) ? config[ key ] : ( fallback || key );
	}

	/**
	 * Create an element with an optional class and text.
	 *
	 * @param {string} tag       Tag name.
	 * @param {string} className CSS class.
	 * @param {string} text      Text content.
	 * @return {HTMLElement} Element.
	 */
	function el( tag, className, text ) {
		var node = document.createElement( tag );

		if ( className ) {
			node.className = className;
		}

		if ( undefined !== text ) {
			node.textContent = text;
		}

		return node;
	}

	/**
	 * Show the blocking progress dialog.
	 *
	 * @param {string} text Progress text.
	 * @return {void}
	 */
	function showProgress( text ) {
		var label = document.getElementById( 'seomila-progress-text' );

		if ( label ) {
			label.textContent = text || t( 'saving', 'Saving…' );
		}

		if ( progressDialog && ! progressDialog.open && 'function' === typeof progressDialog.showModal ) {
			progressDialog.showModal();
		}
	}

	/**
	 * Hide the blocking progress dialog.
	 *
	 * @return {void}
	 */
	function hideProgress() {
		if ( progressDialog && progressDialog.open && 'function' === typeof progressDialog.close ) {
			progressDialog.close();
		}
	}

	/**
	 * Show a toast notification.
	 *
	 * @param {string} message Message text.
	 * @param {string} type    success|error|info|warning.
	 * @return {void}
	 */
	function toast( message, type ) {
		var container = document.getElementById( 'seomila-toasts' );

		if ( ! container ) {
			return;
		}

		type = type || 'success';

		var item = el( 'div', 'seomila-toast seomila-toast--' + type );
		item.setAttribute( 'role', 'error' === type ? 'alert' : 'status' );

		var text = el( 'span', 'seomila-toast__text', String( message ) );
		var close = el( 'button', 'seomila-toast__close', '×' );

		close.type = 'button';
		close.setAttribute( 'aria-label', t( 'close', 'Close' ) );
		close.addEventListener( 'click', function () {
			if ( item.parentNode ) {
				item.parentNode.removeChild( item );
			}
		} );

		item.appendChild( text );
		item.appendChild( close );
		container.appendChild( item );

		window.setTimeout( function () {
			item.classList.add( 'is-leaving' );
			window.setTimeout( function () {
				if ( item.parentNode ) {
					item.parentNode.removeChild( item );
				}
			}, 220 );
		}, 5200 );
	}

	/**
	 * Send a JSON REST request.
	 *
	 * @param {string} path    Relative route.
	 * @param {Object} options Request options.
	 * @return {Promise<Object|null>} Parsed response.
	 */
	function apiRequest( path, options ) {
		options = options || {};

		var method = options.method || 'GET';
		var headers = {
			Accept: 'application/json',
			'X-WP-Nonce': config.nonce || ''
		};
		var fetchOptions = {
			method: method,
			credentials: 'same-origin',
			headers: headers
		};

		if ( undefined !== options.body ) {
			headers[ 'Content-Type' ] = 'application/json';
			fetchOptions.body = JSON.stringify( options.body );
		}

		var base = String( config.restUrl || '' ).replace( /\/$/, '' );

		return window.fetch( base + path, fetchOptions ).then( function ( response ) {
			var contentType = response.headers.get( 'content-type' ) || '';
			var parsed = contentType.indexOf( 'application/json' ) !== -1
				? response.json().catch( function () {
					return null;
				} )
				: Promise.resolve( null );

			return parsed.then( function ( data ) {
				if ( ! response.ok ) {
					var fallback = t( 'requestFailed', 'Request failed (%s).' ).replace( '%s', String( response.status ) );
					throw new Error( data && data.message ? data.message : fallback );
				}

				return data;
			} );
		}, function () {
			throw new Error( t( 'networkError', 'Network request failed. Check your connection and try again.' ) );
		} );
	}

	/**
	 * Tokenize a field name such as "a[b][]" into ["a", "b", ""].
	 *
	 * @param {string} name Field name.
	 * @return {string[]} Tokens.
	 */
	function tokenizeName( name ) {
		var first = name.indexOf( '[' );

		if ( -1 === first ) {
			return [ name ];
		}

		var tokens = [ name.slice( 0, first ) ];
		var re = /\[([^\]]*)\]/g;
		var match;

		while ( null !== ( match = re.exec( name ) ) ) {
			tokens.push( match[ 1 ] );
		}

		return tokens;
	}

	/**
	 * Assign a value into a nested object following name tokens.
	 *
	 * @param {Object}   root   Root object.
	 * @param {string[]} tokens Name tokens.
	 * @param {*}        value  Field value.
	 * @return {void}
	 */
	function assignTokens( root, tokens, value ) {
		var node = root;
		var i;
		var token;
		var last;
		var next;
		var container;
		var wantArray;

		for ( i = 0; i < tokens.length; i++ ) {
			token = tokens[ i ];
			last = i === tokens.length - 1;
			next = last ? null : tokens[ i + 1 ];

			if ( '' === token ) {
				if ( ! Array.isArray( node ) ) {
					return;
				}

				if ( last ) {
					if ( Array.isArray( value ) ) {
						value.forEach( function ( entry ) {
							node.push( entry );
						} );
					} else {
						node.push( value );
					}

					return;
				}

				container = '' === next ? [] : {};
				node.push( container );
				node = container;
				continue;
			}

			if ( last ) {
				node[ token ] = value;
				return;
			}

			wantArray = '' === next;

			if ( wantArray ) {
				if ( ! Array.isArray( node[ token ] ) ) {
					node[ token ] = [];
				}
			} else if ( null === node[ token ] || 'object' !== typeof node[ token ] || Array.isArray( node[ token ] ) ) {
				node[ token ] = {};
			}

			node = node[ token ];
		}
	}

	/**
	 * Serialize a form into a nested plain object.
	 *
	 * Supports name, name[], name[key] and name[key][] fields. Hidden inputs
	 * placed before checkboxes provide the unchecked zero fallback.
	 *
	 * @param {HTMLFormElement} form Form element.
	 * @return {Object} Serialized values.
	 */
	function serializeForm( form ) {
		var data = {};

		Array.prototype.forEach.call( form.elements, function ( field ) {
			if ( ! field.name || field.disabled ) {
				return;
			}

			var type = ( field.type || '' ).toLowerCase();

			if ( [ 'submit', 'button', 'file', 'reset', 'image' ].indexOf( type ) !== -1 ) {
				return;
			}

			var value;

			if ( 'checkbox' === type ) {
				if ( ! field.checked ) {
					return;
				}

				value = '' === field.value ? '1' : field.value;
			} else if ( 'radio' === type ) {
				if ( ! field.checked ) {
					return;
				}

				value = field.value;
			} else if ( 'select-multiple' === type ) {
				value = [];

				Array.prototype.forEach.call( field.options, function ( option ) {
					if ( option.selected ) {
						value.push( option.value );
					}
				} );
			} else {
				value = field.value;
			}

			assignTokens( data, tokenizeName( field.name ), value );
		} );

		return data;
	}

	Array.prototype.forEach.call( forms, function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( '1' === form.getAttribute( 'data-seomila-saving' ) ) {
				event.preventDefault();
				return;
			}

			event.preventDefault();

			form.setAttribute( 'data-seomila-saving', '1' );

			var submit = form.querySelector( 'button[type="submit"], input[type="submit"]' );
			var serialized = serializeForm( form );
			var payload = serialized && serialized.seomila_settings ? serialized.seomila_settings : {};

			if ( submit ) {
				submit.disabled = true;
				submit.classList.add( 'is-busy' );
			}

			var cleanup = function () {
				form.removeAttribute( 'data-seomila-saving' );

				if ( submit ) {
					submit.disabled = false;
					submit.classList.remove( 'is-busy' );
				}
			};

			showProgress( t( 'saving', 'Saving…' ) );

			apiRequest( '/settings/core', { method: 'POST', body: payload } ).then(
				function ( data ) {
					hideProgress();

					if ( data && data.settings ) {
						config.settings = data.settings;
					}

					toast( ( data && data.message ) || t( 'saved', 'Settings saved.' ), 'success' );
					cleanup();
				},
				function ( error ) {
					hideProgress();
					toast( error && error.message ? error.message : t( 'unknownError', 'Something went wrong. Please try again.' ), 'error' );
					cleanup();
				}
			);
		} );
	} );
}() );