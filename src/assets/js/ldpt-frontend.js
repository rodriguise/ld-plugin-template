/**
 * Frontend script, shared by all blocks (handle: ldpt-frontend).
 *
 * Localize data onto it from PHP when a block needs AJAX, e.g.:
 *
 *   wp_localize_script( 'ldpt-frontend', 'ldptData', array(
 *       'ajaxUrl' => admin_url( 'admin-ajax.php' ),
 *       'nonce'   => wp_create_nonce( 'ldpt_nonce' ),
 *   ) );
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		// Wire up your block's frontend behaviour here.
	} );
} )();
