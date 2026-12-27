document.addEventListener( 'click', ( event ) => {
	const link = event.target.closest( 'a[aria-haspopup="dialog"][href^="#formulier-"]' );
	if ( ! link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
		return;
	}

	const dialog = document.getElementById( link.hash.slice( 1 ) );
	if ( dialog instanceof HTMLDialogElement ) {
		event.preventDefault();
		dialog.showModal();
	}
} );

for ( const dialog of document.querySelectorAll( 'dialog.form-dialog' ) ) {
	dialog.addEventListener( 'click', ( event ) => {
		if ( event.target !== dialog ) {
			return;
		}
		const bounds = dialog.getBoundingClientRect();
		if ( event.clientX < bounds.left || event.clientX > bounds.right ||
			event.clientY < bounds.top || event.clientY > bounds.bottom ) {
			dialog.close();
		}
	} );

	if ( location.hash === '#' + dialog.id ) {
		dialog.showModal();
	}
}
