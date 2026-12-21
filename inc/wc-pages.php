<?php
/**
 * Cart and checkout pages (classic shortcodes), via hooks only. Account pages: inc/account.php.
 *
 * Cart: Impulse layout (items left, grey subtotal box right), no shipping calculator / coupon field
 *       ("Shipping, taxes, and discount codes calculated at checkout").
 * Checkout: Shopify-checkout look from settings_data.json (checkout_* colours): minimal header,
 *       form + payment on the left, order summary (with discount code) on the #fafafa sidebar.
 *
 * @package CustomImpulse
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkout pages use the minimal header/footer (like Shopify's hosted checkout). So does the
 * "Order confirmation (from link)" page (inc/order-redirect.php), a copy of the order-received page.
 */
function ci_is_minimal_checkout() {
	return ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'rs_is_order_copy_page' ) && rs_is_order_copy_page() );
}

/**
 * Trust lines for the checkout header band (Customizer → Checkout), empty lines skipped.
 *
 * @return array<int,array{icon:string,text:string}>
 */
function ci_checkout_trust_lines() {
	$lines = array();
	foreach ( array( 1 => 'truck', 2 => 'return', 3 => 'lock' ) as $i => $icon ) {
		$text = trim( (string) ci_mod( "checkout_trust_{$i}" ) );
		if ( '' !== $text ) {
			$lines[] = array(
				'icon' => $icon,
				'text' => $text,
			);
		}
	}
	return $lines;
}

/**
 * Checkout tab title: "Checkout – {Site Title}" (en dash). Rank Math's global separator is "-", so both its
 * title and WordPress's own are set here, on the checkout form only (not order-received / order-pay).
 */
function ci_checkout_document_title( $title ) {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url() ) {
		return $title;
	}
	return sprintf(
		/* translators: %s: store name (Site Title) */
		__( 'Checkout – %s', 'customimpulse' ),
		wp_strip_all_tags( get_bloginfo( 'name', 'display' ) )
	);
}
add_filter( 'pre_get_document_title', 'ci_checkout_document_title', 99 );
add_filter( 'rank_math/frontend/title', 'ci_checkout_document_title', 99 );

/**
 * The checkout form offers Stripe's card form. Stripe enqueues its scripts late (while printing the payment
 * fields), so <head> hooks can't ask wp_script_is(); ask WooCommerce whether the gateway is available instead.
 */
function ci_checkout_uses_stripe() {
	static $uses = null;
	if ( null === $uses ) {
		$uses = function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() && function_exists( 'WC' ) && WC()->payment_gateways()
			&& isset( WC()->payment_gateways()->get_available_payment_gateways()['stripe'] );
	}
	return $uses;
}

/**
 * Stripe card form: open the connections to Stripe while the page is still loading (its script, card iframe
 * and API calls otherwise each wait for a fresh DNS + TLS handshake on phones).
 */
add_filter(
	'wp_resource_hints',
	function ( $urls, $relation ) {
		if ( 'preconnect' !== $relation || ! ci_checkout_uses_stripe() ) {
			return $urls;
		}
		$urls[] = 'https://js.stripe.com';
		$urls[] = array(
			'href'        => 'https://api.stripe.com',
			'crossorigin' => 'anonymous',
		);
		return $urls;
	},
	10,
	2
);

/**
 * Tell the theme when Stripe's card form has finished drawing: the Payment Element's "ready" event, which the
 * plugin doesn't expose. Runs right after stripe.js (before the plugin's script creates the element) and wraps
 * Stripe() → elements() → create() to add one listener. Any failure leaves Stripe untouched; wc-pages.js also
 * has a timeout fallback, so the placeholder never stays up.
 */
add_action(
	'wp_footer',
	function () {
		if ( ! ci_checkout_uses_stripe() || ! wp_script_is( 'stripe', 'registered' ) ) { // a dependency of the plugin's script, not enqueued itself
			return;
		}
		wp_add_inline_script(
			'stripe',
			'(function(){try{var S=window.Stripe;if(typeof S!=="function"||S.__ci)return;' .
			'var fire=function(){document.dispatchEvent(new CustomEvent("ci:stripe-ready"));};' .
			// elements is a getter without a setter on Stripe instances (plain assignment is ignored): redefine it.
			'var W=function(){var s=S.apply(this,arguments);try{var el=s.elements;Object.defineProperty(s,"elements",{configurable:true,writable:true,value:function(){var e=el.apply(s,arguments);' .
			// Card form only ("payment" = Payment Element, "card" = legacy): the express checkout buttons are elements too.
			'try{var c=e.create;e.create=function(t){var x=c.apply(e,arguments);try{if(t==="payment"||t==="card"){x.on("ready",fire);x.on("loaderror",fire);}}catch(_){}return x;};}catch(_){}return e;}});}catch(_){}return s;};' .
			'for(var k in S){try{W[k]=S[k];}catch(_){}}W.__ci=1;window.Stripe=W;}catch(_){}})();'
		);
	},
	1 // before the footer scripts are printed (priority 20)
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_cart() ) {
			$classes[] = 'ci-cart-page';
		}
		if ( ci_is_minimal_checkout() ) {
			$classes[] = 'ci-checkout-page';
			// Placeholder card fields until Stripe's form is drawn (removed by wc-pages.js on its "ready" event).
			if ( ci_checkout_uses_stripe() ) {
				$classes[] = 'ci-stripe-loading';
			}
			if ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) || ! is_checkout() ) {
				$classes[] = 'ci-checkout-page--single';
			}
		}
		if ( is_account_page() ) {
			$classes[] = 'ci-account-page';
		}
		return $classes;
	}
);

/* ---------------------------------------------------------------------------
 * Assets
 * ------------------------------------------------------------------------ */

add_action(
	'wp_enqueue_scripts',
	function () {
		// Native selects instead of selectWoo (lighter; WC's country/state script works without it).
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
		// Only drives AJAX buttons on product cards, which this theme doesn't render.
		wp_dequeue_script( 'wc-add-to-cart' );

		// Order confirmation (from link): order-received styles only.
		if ( ! is_checkout() && ci_is_minimal_checkout() ) {
			ci_enqueue_style( 'wc-pages' );
		}

		// Account pages have their own account.css/js (inc/account.php).
		if ( is_cart() || is_checkout() ) {
			ci_enqueue_style( 'wc-pages' );
			ci_enqueue_script( 'wc-pages' );
			wp_localize_script(
				'ci-wc-pages',
				'ciWcPages',
				array(
					'decrease' => __( 'Reduce quantity', 'customimpulse' ),
					'increase' => __( 'Increase quantity', 'customimpulse' ),
					'summary'  => __( 'Order summary', 'customimpulse' ),
					/* translators: %s: field label */
					'required' => __( '%s is a required field.', 'customimpulse' ),
					'email'    => __( 'Enter a valid email address.', 'customimpulse' ),
					'phone'    => __( 'Enter a valid phone number.', 'customimpulse' ),
					// WooCommerce prefixes server messages ("Billing First name is…"); redundant under the field.
					'prefixes' => array_values(
						array_filter(
							array(
								trim( str_replace( '%s', '', __( 'Billing %s', 'woocommerce' ) ) ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
								trim( str_replace( '%s', '', __( 'Shipping %s', 'woocommerce' ) ) ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
							)
						)
					),
				)
			);
		}
	},
	110
);

/* ---------------------------------------------------------------------------
 * Cart page
 * ------------------------------------------------------------------------ */

/* Shipping and coupons are handled at checkout (reference cart shows only the subtotal). */
add_filter(
	'woocommerce_cart_ready_to_calc_shipping',
	fn( $ready ) => is_cart() ? false : $ready
);
add_filter(
	'woocommerce_coupons_enabled',
	fn( $enabled ) => is_cart() ? false : $enabled
);
remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );

/* "Continue shopping" under the page title, like the reference. */
add_action(
	'woocommerce_before_cart',
	function () {
		printf(
			'<p class="cart-page__continue"><a class="text-link" href="%s">%s</a></p>',
			esc_url( wc_get_page_permalink( 'shop' ) ),
			esc_html__( 'Continue shopping', 'customimpulse' )
		);
	},
	5
);

/* "Check out" (reference wording) instead of "Proceed to checkout". */
remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
add_action(
	'woocommerce_proceed_to_checkout',
	function () {
		printf(
			'<a href="%s" class="checkout-button button alt wc-forward">%s</a>',
			esc_url( wc_get_checkout_url() ),
			esc_html__( 'Check out', 'customimpulse' )
		);
	},
	20
);

/* Note under the checkout button in the subtotal box. */
add_action(
	'woocommerce_after_cart_totals',
	function () {
		$note = trim( (string) ci_mod( 'cart_note_text' ) );
		echo '<p class="cart-totals__note">' . esc_html( $note ? $note : __( 'Shipping, taxes, and discount codes calculated at checkout.', 'customimpulse' ) ) . '</p>';
	}
);

/* "Remove" as a text link under the quantity (reference) instead of the × column. */
add_filter(
	'woocommerce_cart_item_remove_link',
	function ( $link, $cart_item_key ) {
		if ( ! is_cart() ) {
			return $link;
		}
		return sprintf(
			'<a href="%s" class="remove cart-item-remove" aria-label="%s" data-product_id="%s">%s</a>',
			esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
			esc_attr__( 'Remove this item', 'customimpulse' ),
			esc_attr( WC()->cart->get_cart_item( $cart_item_key )['product_id'] ?? '' ),
			esc_html__( 'Remove', 'customimpulse' )
		);
	},
	10,
	2
);

/* ---------------------------------------------------------------------------
 * Checkout
 * ------------------------------------------------------------------------ */

/* Payment + "Place order" go to the left column under the address fields (Shopify order).
   WooCommerce refreshes it by class, so its position in the form doesn't matter. */
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
add_action( 'woocommerce_checkout_after_customer_details', 'woocommerce_checkout_payment', 20 );

/* Discount code lives in the order summary, after the items (Shopify), instead of the "Have a coupon?" notice.
   It's not a nested form: wc-pages.js posts it to wc-ajax=apply_coupon and refreshes the checkout. */
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
add_action(
	'woocommerce_review_order_after_cart_contents',
	function () {
		if ( ! wc_coupons_enabled() ) {
			return;
		}
		?>
		<tr class="checkout-coupon-row">
			<td colspan="2">
				<div class="checkout-coupon" data-checkout-coupon>
					<label class="visually-hidden" for="ci-coupon-code"><?php esc_html_e( 'Discount code', 'customimpulse' ); ?></label>
					<input type="text" id="ci-coupon-code" class="input-text" placeholder="<?php esc_attr_e( 'Discount code', 'customimpulse' ); ?>" autocomplete="off" enterkeyhint="done">
					<button type="button" class="checkout-coupon__apply" data-coupon-apply><?php esc_html_e( 'Apply', 'customimpulse' ); ?></button>
				</div>
				<p class="checkout-coupon__message" data-coupon-message role="status" hidden></p>
			</td>
		</tr>
		<?php
	}
);

/* Order summary lines: thumbnail with a quantity badge, no "× 1". */
add_filter(
	'woocommerce_cart_item_name',
	function ( $name, $cart_item ) {
		if ( ! is_checkout() || ! did_action( 'woocommerce_review_order_before_cart_contents' ) || did_action( 'woocommerce_review_order_after_cart_contents' ) ) {
			return $name;
		}
		$product = $cart_item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			return $name;
		}
		$thumb = $product->get_image( 'thumbnail', array( 'class' => 'summary-item__img', 'loading' => 'lazy', 'alt' => '' ) );
		return sprintf(
			'<span class="summary-item"><span class="summary-item__media">%s<span class="summary-item__qty" aria-label="%s">%d</span></span><span class="summary-item__name">%s</span></span>',
			$thumb,
			esc_attr__( 'Quantity', 'customimpulse' ),
			(int) $cart_item['quantity'],
			$name
		);
	},
	10,
	2
);
add_filter(
	'woocommerce_checkout_cart_item_quantity',
	fn( $html ) => '<span class="visually-hidden">' . wp_strip_all_tags( $html ) . '</span>'
);

/* ---------------------------------------------------------------------------
 * Track my order ([woocommerce_order_tracking] page)
 * ------------------------------------------------------------------------ */

/**
 * Whether the current page holds WooCommerce's order tracking shortcode.
 */
function ci_is_order_tracking_page() {
	return is_page() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'woocommerce_order_tracking' );
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ci_is_order_tracking_page() ) {
			ci_enqueue_style( 'track-order' );
		}
	},
	110
);

/* Order number, status pill and date instead of "Order #1 was placed on … and is currently …" (yellow <mark>s). */
add_filter(
	'woocommerce_order_tracking_status',
	function ( $text, $order ) {
		if ( ! $order instanceof WC_Order || ! $order->get_date_created() ) {
			return $text;
		}
		return sprintf(
			'<span class="track-status"><span class="track-status__number">%1$s</span> %2$s <span class="track-status__date">%3$s</span></span>',
			/* translators: %s: order number */
			esc_html( sprintf( __( 'Order #%s', 'customimpulse' ), $order->get_order_number() ) ),
			ci_order_status_pill( $order ),
			/* translators: %s: order date */
			esc_html( sprintf( __( 'Placed on %s', 'customimpulse' ), wc_format_datetime( $order->get_date_created() ) ) )
		);
	},
	10,
	2
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( ci_is_order_tracking_page() ) {
			$classes[] = 'track-order';
		}
		return $classes;
	}
);

/* "Track another order" under the results (the shortcode prints them in place of the form). */
add_action(
	'woocommerce_view_order',
	function () {
		if ( ci_is_order_tracking_page() ) {
			printf(
				'<p class="track-order__again"><a class="text-link" href="%s">%s</a></p>',
				esc_url( get_permalink() ),
				esc_html__( 'Track another order', 'customimpulse' )
			);
		}
	},
	20
);
