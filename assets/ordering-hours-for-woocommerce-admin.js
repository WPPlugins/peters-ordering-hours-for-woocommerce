( function() {
	'use strict';

	var specialDatesTableBody = document.querySelector( '#ordering-hours-for-woocommerce-special-dates tbody' );
	var addSpecialDateButton = document.querySelector( '#ordering-hours-for-woocommerce-add-special-date' );
	var specialDateTemplate = document.querySelector( '#ordering-hours-for-woocommerce-special-date-template' );
	var nextSpecialDateIndex = specialDatesTableBody ? specialDatesTableBody.querySelectorAll( 'tr' ).length : 0;

	if ( ! specialDatesTableBody || ! addSpecialDateButton || ! specialDateTemplate ) {
		return;
	}

	addSpecialDateButton.addEventListener( 'click', function() {
		var specialDateMarkup = specialDateTemplate.innerHTML.replace( /__index__/g, nextSpecialDateIndex );

		specialDatesTableBody.insertAdjacentHTML( 'beforeend', specialDateMarkup );
		nextSpecialDateIndex++;
	} );

	specialDatesTableBody.addEventListener( 'click', function( event ) {
		if ( ! event.target.classList.contains( 'ordering-hours-for-woocommerce-remove-special-date' ) ) {
			return;
		}

		event.target.closest( 'tr' ).remove();
	} );
}() );
