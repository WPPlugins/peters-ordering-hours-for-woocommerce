( function() {
	'use strict';

	function disableOrderingButtons() {
		var orderingButtons = document.querySelectorAll(
			'.wc-block-components-checkout-place-order-button, .wc-block-cart__submit-button, .wc-block-checkout__actions_row button, .wc-block-components-express-payment button'
		);
		var expressCheckoutContainers = document.querySelectorAll( '.wc-block-components-express-payment' );

		orderingButtons.forEach( function( orderingButton ) {
			orderingButton.disabled = true;
			orderingButton.setAttribute( 'aria-disabled', 'true' );
			orderingButton.setAttribute( 'title', 'Online ordering is currently closed.' );
		} );

		expressCheckoutContainers.forEach( function( expressCheckoutContainer ) {
			expressCheckoutContainer.setAttribute( 'aria-disabled', 'true' );

			expressCheckoutContainer.querySelectorAll( '[tabindex]' ).forEach( function( focusableElement ) {
				focusableElement.setAttribute( 'tabindex', '-1' );
			} );
		} );
	}

	disableOrderingButtons();

	new MutationObserver( disableOrderingButtons ).observe( document.body, {
		childList: true,
		subtree: true
	} );
}() );
