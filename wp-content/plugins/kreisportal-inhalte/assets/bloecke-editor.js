/**
 * Editor-Vorschau für die serverseitigen Kreisportal-Blöcke (ohne Build-Schritt).
 * Titel und Attribute kommen vom Server (register_block_type in bloecke.php).
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var Vorschau = wp.serverSideRender;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var namen = [
		'brotkrumen', 'suchfeld', 'beliebt', 'lebenslagen', 'top-dienstleistungen', 'termine', 'details',
		'archiv', 'suche', 'organigramm', 'downloads', 'intranet-begruessung', 'schnellzugriff', 'meldungen',
		'telefonverzeichnis', 'checkliste', 'dokumente', 'fachbereich-intern', 'fachbereiche', 'stellen-intern', 'kopf', 'fuss'
	];
	namen.forEach( function ( kurz ) {
		var name = 'kreisportal/' + kurz;
		if ( wp.blocks.getBlockType( name ) ) {
			return;
		}
		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			edit: function ( props ) {
				return el( 'div', useBlockProps(), el( Vorschau, { block: name, attributes: props.attributes } ) );
			},
			save: function () { return null; }
		} );
	} );
} )( window.wp );
