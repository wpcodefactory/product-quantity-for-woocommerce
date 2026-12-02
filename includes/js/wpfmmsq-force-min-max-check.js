/**
 * wpfmmsq-force-min-max-check.js
 *
 * @version 5.5.1
 * @since   1.6.2
 */

function wpfmmsq_check_qty_min_max_for_input( qty_input ) {
	if ( qty_input.length ) {
		var attr_min = qty_input.attr( 'min' );
		var attr_max = qty_input.attr( 'max' );
		var has_min  = ( typeof attr_min !== typeof undefined && false !== attr_min && '' !== attr_min );
		var has_max  = ( typeof attr_max !== typeof undefined && false !== attr_max && '' !== attr_max );

		// If the min is greater than the max (e.g. an out-of-stock variation whose
		// max is 0 while min is higher), clamping would keep toggling the value
		// between min and max forever. Let the server/stock rules decide instead.
		if ( has_min && has_max && parseFloat( attr_min ) > parseFloat( attr_max ) ) {
			return;
		}

		if ( has_min && parseFloat( qty_input.val() ) < parseFloat( attr_min ) ) {
			qty_input.val( attr_min );
		} else if ( has_max && parseFloat( qty_input.val() ) > parseFloat( attr_max ) ) {
			qty_input.val( attr_max );
		}
	}
}

function wpfmmsq_check_qty_min_max_all() {
	jQuery( 'input[id^=quantity_]' ).each( function () {
		wpfmmsq_check_qty_min_max_for_input( jQuery( this ) )
	} );
}

if ( wpfmmsq_force_min_max_check_options.force_check_min_max_periodically ) {
	setInterval( wpfmmsq_check_qty_min_max_all, wpfmmsq_force_min_max_check_options.force_check_min_max_periodically_ms );
}

if ( wpfmmsq_force_min_max_check_options.force_check_min_max_on_change ) {
	jQuery( document ).on( 'change', 'input[id^=quantity_]', function () {
		wpfmmsq_check_qty_min_max_for_input( jQuery( this ) )
	} );
}
