// Add forms to the same link search used by Buttons and inline links.
( function ( data, forms ) {
	const store = 'core/block-editor';
	const suggestions = new WeakSet();

	function addFormLinks() {
		const search = data.select( store ).getSettings().__experimentalFetchLinkSuggestions;
		if ( ! search || suggestions.has( search ) ) {
			return;
		}

		async function searchWithForms( value, options = {} ) {
			const results = await search( value, options );
			const query = value.trim().toLowerCase();
			if ( ! query || options.type || options.subtype ) {
				return results;
			}

			const matches = forms
				.filter( ( form ) => form.title.toLowerCase().includes( query ) )
				.map( ( form ) => ( { ...form, id: form.url, type: 'internal' } ) );
			return [ ...matches, ...results ];
		}

		suggestions.add( searchWithForms );
		data.dispatch( store ).updateSettings( { __experimentalFetchLinkSuggestions: searchWithForms } );
	}

	data.subscribe( addFormLinks, store );
	addFormLinks();
} )( window.wp.data, window.oudgoudFormLinks );
