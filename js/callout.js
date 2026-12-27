( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	const { createBlock, registerBlockType } = blocks;
	const { useBlockProps, useInnerBlocksProps } = blockEditor;
	const { createElement: el } = element;
	const { __ } = i18n;
	const contentProps = { className: 'callout__content' };
	const emojis = [
		[ '💡', __( 'Tip', 'oudgoud' ) ],
		[ 'ℹ️', __( 'Informatie', 'oudgoud' ) ],
		[ '⚠️', __( 'Waarschuwing', 'oudgoud' ) ],
		[ '❗', __( 'Belangrijk', 'oudgoud' ) ],
		[ '📢', __( 'Mededeling', 'oudgoud' ) ],
		[ '🔔', __( 'Herinnering', 'oudgoud' ) ],
		[ '✅', __( 'Bevestiging', 'oudgoud' ) ],
		[ '❓', __( 'Vraag', 'oudgoud' ) ],
		[ '📅', __( 'Datum', 'oudgoud' ) ],
		[ '📍', __( 'Locatie', 'oudgoud' ) ],
		[ '⭐', __( 'Uitgelicht', 'oudgoud' ) ],
		[ '⛺', __( 'Kamp', 'oudgoud' ) ],
		[ '📌', __( 'Prikbord', 'oudgoud' ) ],
		[ '📝', __( 'Notitie', 'oudgoud' ) ],
		[ '📋', __( 'Checklist', 'oudgoud' ) ],
		[ '⏰', __( 'Tijd', 'oudgoud' ) ],
		[ '✉️', __( 'E-mail', 'oudgoud' ) ],
		[ '📞', __( 'Telefoon', 'oudgoud' ) ],
		[ '💬', __( 'Bericht', 'oudgoud' ) ],
		[ '🔗', __( 'Link', 'oudgoud' ) ],
		[ '🔍', __( 'Zoeken', 'oudgoud' ) ],
		[ '🚫', __( 'Verboden', 'oudgoud' ) ],
		[ '❌', __( 'Afgelast', 'oudgoud' ) ],
		[ '🩹', __( 'Eerste hulp', 'oudgoud' ) ],
		[ '🔥', __( 'Kampvuur', 'oudgoud' ) ],
		[ '🧭', __( 'Kompas', 'oudgoud' ) ],
		[ '🎒', __( 'Rugzak', 'oudgoud' ) ],
		[ '🌳', __( 'Natuur', 'oudgoud' ) ],
		[ '🚲', __( 'Fiets', 'oudgoud' ) ],
		[ '🥾', __( 'Wandeling', 'oudgoud' ) ],
		[ '☀️', __( 'Zon', 'oudgoud' ) ],
		[ '☔', __( 'Regen', 'oudgoud' ) ],
		[ '🎉', __( 'Feest', 'oudgoud' ) ],
		[ '🏆', __( 'Prijs', 'oudgoud' ) ],
		[ '🤝', __( 'Samenwerking', 'oudgoud' ) ],
		[ '❤️', __( 'Hart', 'oudgoud' ) ],
	];

	registerBlockType( 'oudgoud/callout', {
		transforms: {
			from: [
				{
					type: 'block',
					blocks: [ 'core/paragraph' ],
					transform: ( attributes ) => createBlock( 'oudgoud/callout', {}, [
						createBlock( 'core/paragraph', attributes ),
					] ),
				},
			],
		},
		edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps();
			const innerBlocksProps = useInnerBlocksProps( contentProps, {
				template: [ [ 'core/paragraph', { placeholder: __( 'Schrijf je tekst…', 'oudgoud' ) } ] ],
			} );

			return el( 'div', blockProps,
				el( components.DropdownMenu, {
					className: 'callout__emoji',
					label: __( 'Emoji kiezen', 'oudgoud' ),
					icon: el( 'span', { 'aria-hidden': true }, attributes.emoji ),
					menuProps: { className: 'oudgoud-emoji-picker', orientation: 'both' },
					controls: emojis.map( ( [ emoji, title ] ) => ( {
						title: emoji,
						label: title,
						role: 'menuitemradio',
						isActive: emoji === attributes.emoji,
						onClick: () => setAttributes( { emoji } ),
					} ) ),
				} ),
				el( 'div', innerBlocksProps )
			);
		},
		save( { attributes } ) {
			return el( 'div', useBlockProps.save(),
				el( 'span', { className: 'callout__emoji', 'aria-hidden': true }, attributes.emoji ),
				el( 'div', useInnerBlocksProps.save( contentProps ) )
			);
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
