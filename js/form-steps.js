// Keep all fields in the original Contact Form 7 form, including hidden steps.
( function ( i18n ) {
	'use strict';

	const { __, sprintf } = i18n;

	function setupSteps( group ) {
		const form = group.closest( 'form.wpcf7-form' );
		const steps = Array.from( group.querySelectorAll( ':scope > .cf7-step' ) );
		const submit = form?.querySelector( '.wpcf7-submit' );
		if ( ! submit || steps.length < 2 ) {
			return;
		}

		const progress = document.createElement( 'label' );
		const count = document.createElement( 'span' );
		const bar = document.createElement( 'progress' );
		progress.className = 'cf7-progress';
		count.setAttribute( 'aria-live', 'polite' );
		bar.max = steps.length;
		progress.append( count, bar );
		const navigation = document.createElement( 'div' );
		navigation.className = 'cf7-step-links';
		navigation.setAttribute( 'role', 'group' );
		navigation.setAttribute( 'aria-label', __( 'Formulierstappen', 'oudgoud' ) );
		const links = steps.map( ( step, index ) => {
			const button = document.createElement( 'button' );
			const title = document.createElement( 'span' );
			title.textContent = step.dataset.stepTitle || step.querySelector( 'h2' )?.textContent.trim() || '';
			button.type = 'button';
			button.append( String( index + 1 ), title );
			button.addEventListener( 'click', () => navigate( index ) );
			navigation.append( button );
			return button;
		} );
		group.prepend( progress, navigation );
		const response = form.querySelector( '.wpcf7-response-output' );
		if ( response ) {
			navigation.after( response );
		}

		const actions = document.createElement( 'div' );
		const previous = document.createElement( 'button' );
		const next = document.createElement( 'button' );
		previous.type = next.type = 'button';
		previous.textContent = __( 'Vorige', 'oudgoud' );
		next.textContent = __( 'Volgende', 'oudgoud' );
		actions.className = 'cf7-step-actions';
		previous.className = 'cf7-previous';
		next.className = 'cf7-next';

		// CF7 may wrap the submit tag in a paragraph inside or after the last step.
		const submitRow = submit.closest( 'p' ) || submit;
		actions.append( previous, next, submitRow );
		group.append( actions );
		group.classList.add( 'is-multistep' );

		let current = 0;
		function showStep( index, focus = true ) {
			current = index;
			steps.forEach( ( step, i ) => {
				step.hidden = i !== index;
				links[ i ].setAttribute( 'aria-current', i === index ? 'step' : 'false' );
			} );
			previous.hidden = index === 0;
			next.hidden = index === steps.length - 1;
			submitRow.hidden = ! next.hidden;
			bar.value = index + 1;
			// translators: 1: current step, 2: total steps.
			count.textContent = sprintf( __( 'Stap %1$d van %2$d', 'oudgoud' ), bar.value, bar.max );
			for ( const [ button, target ] of [ [ previous, steps[ index - 1 ] ], [ next, steps[ index + 1 ] ] ] ) {
				const title = target?.dataset.stepTitle;
				button.setAttribute( 'aria-label', title ? button.textContent + ': ' + title : button.textContent );
			}

			if ( focus ) {
				const heading = steps[ index ].querySelector( 'h2' ) || steps[ index ];
				heading.tabIndex = -1;
				heading.focus( { preventScroll: true } );
				const dialog = group.closest( 'dialog' );
				if ( dialog ) {
					dialog.scrollTop = 0;
				} else {
					group.scrollIntoView( { block: 'start', behavior: 'instant' } );
				}
			}
		}

		function markErrors( index, invalid ) {
			const button = links[ index ];
			const title = button.querySelector( 'span' ).textContent;
			// translators: 1: step number, 2: step title.
			const label = sprintf( __( 'Stap %1$d: %2$s', 'oudgoud' ), index + 1, title );
			button.classList.toggle( 'has-errors', invalid );
			button.title = invalid ? label + ' — ' + __( 'Controleer de invoer', 'oudgoud' ) : label;
			button.setAttribute( 'aria-label', button.title );
		}

		// CF7 adds and clears errors asynchronously on field changes and submission.
		const invalidSelector = '.wpcf7-not-valid, [aria-invalid="true"]';
		steps.forEach( ( step, index ) => {
			const update = () => markErrors( index, !! step.querySelector( invalidSelector ) );
			new MutationObserver( update ).observe( step, {
				subtree: true,
				attributeFilter: [ 'class', 'aria-invalid' ],
			} );
			update();
		} );

		function navigate( index ) {
			const step = steps[ current ];
			if ( form.wpcf7?.schema && window.wpcf7?.validate ) {
				window.wpcf7.validate( form, { scope: step } );
			} else {
				// The validation schema may still be loading.
				const required = step.querySelectorAll( '[aria-required="true"]:enabled' );
				const missing = Array.from( required ).some( ( field ) => ! field.value.trim() );
				markErrors( current, missing || !! step.querySelector( ':invalid' ) );
			}
			showStep( index );
		}

		// CF7 can remove an error on blur and move the button before mouseup.
		actions.addEventListener( 'mousedown', ( event ) => {
			if ( event.button === 0 && event.target.matches( 'button' ) ) {
				event.preventDefault();
			}
		} );
		previous.addEventListener( 'click', () => navigate( current - 1 ) );
		next.addEventListener( 'click', () => navigate( current + 1 ) );
		// Catch implicit Enter submissions before CF7 sends its AJAX request.
		form.addEventListener( 'submit', ( event ) => {
			if ( ! next.hidden ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				navigate( current + 1 );
			} else {
				// Commit edits before the server response moves focus to an earlier step.
				submit.focus( { preventScroll: true } );
			}
		}, true );
		form.addEventListener( 'wpcf7invalid', () => requestAnimationFrame( () => {
			const index = steps.findIndex( ( step ) => step.querySelector( invalidSelector ) );
			if ( index >= 0 ) {
				showStep( index );
				const error = steps[ index ].querySelector( invalidSelector );
				const control = error.querySelector( 'input, select, textarea' ) || error;
				control.focus();
			}
		} ) );
		form.addEventListener( 'reset', () => {
			steps.forEach( ( step, index ) => markErrors( index, false ) );
			showStep( 0, false );
		} );
		showStep( 0, false );
	}

	document.querySelectorAll( '.wpcf7-form .cf7-steps' ).forEach( setupSteps );
} )( window.wp.i18n );
