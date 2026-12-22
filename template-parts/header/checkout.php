<?php
/**
 * Minimal checkout header: store logo (Site Identity, same as the site header), link back to the cart,
 * then a band of trust lines in the announcement-bar colours (Customizer → Checkout).
 *
 * @package CustomImpulse
 */

defined( 'ABSPATH' ) || exit;

$ci_trust = ci_checkout_trust_lines();
?>
<header class="checkout-header">
	<div class="checkout-header__inner">
		<a class="checkout-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php echo ci_logo( 'checkout' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in ci_logo(). ?>
		</a>
		<a class="checkout-header__cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<?php echo ci_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="visually-hidden"><?php esc_html_e( 'Back to cart', 'customimpulse' ); ?></span>
		</a>
	</div>
	<?php if ( $ci_trust ) : ?>
		<ul class="checkout-trust" role="list" aria-label="<?php esc_attr_e( 'Why shop with us', 'customimpulse' ); ?>">
			<?php foreach ( $ci_trust as $ci_line ) : ?>
				<li class="checkout-trust__item">
					<?php echo ci_icon( $ci_line['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span><?php echo esc_html( $ci_line['text'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</header>
