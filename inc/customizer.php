<?php
/**
 * Customizer settings. All store content lives here (or in WP menus), never in templates.
 * Defaults are deliberately content-free; real content is seeded with tools/seed.sh.
 *
 * @package CustomImpulse
 */

defined( 'ABSPATH' ) || exit;

const CI_ANNOUNCEMENT_SLOTS = 3;
const CI_SALES_POINT_SLOTS = 3;

/**
 * Icons offered for selling points.
 *
 * @return array<string,string>
 */
function ci_sales_point_icons() {
	return array(
		'truck'  => __( 'Truck', 'customimpulse' ),
		'lock'   => __( 'Lock', 'customimpulse' ),
		'return' => __( 'Return', 'customimpulse' ),
		'gift'   => __( 'Gift', 'customimpulse' ),
		'check'  => __( 'Check mark', 'customimpulse' ),
		'chat'   => __( 'Chat', 'customimpulse' ),
	);
}


/**
 * Payment icons available in the footer, in display order.
 *
 * @return array<string,string> key => label
 */
function ci_payment_icon_choices() {
	return array(
		'amex'       => 'American Express',
		'apple_pay'  => 'Apple Pay',
		'diners'     => 'Diners Club',
		'discover'   => 'Discover',
		'google_pay' => 'Google Pay',
		'jcb'        => 'JCB',
		'mastercard' => 'Mastercard',
		'visa'       => 'Visa',
		'paypal'     => 'PayPal',
		'klarna'     => 'Klarna',
	);
}

/**
 * Default values for every theme mod.
 *
 * @return array<string,mixed>
 */
function ci_defaults() {
	static $defaults = null;
	if ( null !== $defaults ) {
		return $defaults;
	}

	$defaults = array(
		// Header.
		// A 10:1 wordmark at 170px wide = 17px tall (mobile header height unchanged).
		'logo_width_desktop'    => 220,
		'logo_width_mobile'     => 170,
		// Brand colours (tokens.css --brand-*; these defaults = the values there).
		'brand_primary'         => '#1c253b',
		'brand_accent'          => '#c1a584',
		'brand_bg'              => '#fafafa',
		// Main menu (inc/menu.php): promo tile in the desktop mega panel, drawer extras.
		'menu_promo_image'      => 0,
		'menu_promo_eyebrow'    => '',
		'menu_promo_title'      => '',
		'menu_promo_label'      => '',
		'menu_promo_link'       => '',
		'menu_brand_grid'       => true,
		'menu_shipping_note'    => true,
		// Announcement bar.
		'announcement_enable'   => true,
		'announcement_interval' => 5,
		// Footer.
		'newsletter_title'      => '',
		'newsletter_text'       => '',
		'newsletter_shortcode'  => '',
		'newsletter_action'     => '',
		'newsletter_field'      => 'email',
		// The contact column only shows once its text is filled in (Customizer → Footer).
		'contact_title'         => __( 'Contact information', 'customimpulse' ),
		'contact_text'          => '',
		'footer_logo'           => 0, // empty = site title as text
		'footer_logo_height'    => 24,
		'payment_icons_enable'  => true,
		'copyright_text'        => '',
		// Collection page.
		'collection_title_enable' => false,
		'collection_sort_enable'  => false,
		'card_hover_image'        => true,
		'savings_type'            => 'percent',
		'banner_enable'           => true,
		'banner_heading'          => '',
		'banner_text'             => '',
		'banner_link'             => '',
		'banner_label'            => '',
		'banner_tint'             => '', // empty = brand primary colour
		'banner_tint_opacity'     => 10,
		// Product page.
		'variant_preselect'          => true,
		'product_qty_enable'         => false,
		'product_shipping_title'     => '',
		'product_shipping_text'      => '',
		'product_authenticity_title' => '',
		'product_authenticity_text'  => '',
		'related_enable'             => false,
		'sticky_atc_enable'          => true,
		'stock_status_enable'        => true,
		'stock_low_threshold'        => 10,
		'trust_badges_enable'        => true,
		'trust_badges_title'         => '',
		'size_system_label'          => 'UK',
		'product_videos_enable'      => true,
		'product_auth_enable'        => true,
		'product_auth_badge'         => '',
		'product_auth_title'         => '',
		'product_auth_text'          => '',
		'product_auth_link_label'    => '',
		'product_auth_link_url'      => '',
		// Quick shop + cart drawer.
		'quick_shop_enable'          => true,
		'quick_shop_text'            => '',
		'cart_note_text'             => '',
		// Checkout header trust lines (empty = line hidden).
		'checkout_trust_1'           => 'Free UK shipping',
		'checkout_trust_2'           => '30-day returns',
		'checkout_trust_3'           => 'Secure checkout',
		// Checkout header logo: 0 = the Site Identity logo; widths 0 = the Site Identity logo widths.
		'checkout_logo'               => 0,
		'checkout_logo_width_mobile'  => 0,
		'checkout_logo_width_desktop' => 0,
	);
	$point_icons = array( 1 => 'truck', 2 => 'lock', 3 => 'return' );
	for ( $i = 1; $i <= 3; $i++ ) {
		$defaults[ "sales_point_{$i}_icon" ] = $point_icons[ $i ];
		$defaults[ "sales_point_{$i}_text" ] = '';
	}
	for ( $i = 1; $i <= CI_ANNOUNCEMENT_SLOTS; $i++ ) {
		$defaults[ "announcement_{$i}_text" ] = '';
		$defaults[ "announcement_{$i}_link" ] = '';
	}
	foreach ( array_keys( ci_payment_icon_choices() ) as $key ) {
		$defaults[ "payment_{$key}" ] = ! in_array( $key, array( 'paypal', 'klarna' ), true );
	}
	// Other modules (homepage…) register their defaults here.
	$defaults = apply_filters( 'ci_defaults', $defaults );
	return $defaults;
}

/**
 * Theme mod with the theme default applied. Texts can use the store placeholders (ci_placeholders()).
 *
 * @param string $key Setting key.
 * @return mixed
 */
function ci_mod( $key ) {
	$defaults = ci_defaults();
	$value    = get_theme_mod( $key, $defaults[ $key ] ?? '' );
	if ( is_string( $value ) && false !== strpos( $value, '{' ) ) {
		$value = strtr( $value, ci_placeholders() );
	}
	return $value;
}

/**
 * Store placeholders for Customizer texts, so the same texts work for every store:
 * {brand} = Settings → General → Site Title, {email} = Site Identity → Support email
 * (else WooCommerce's "From" address, else the admin email).
 *
 * @return array<string,string>
 */
function ci_placeholders() {
	static $map = null;
	if ( null === $map ) {
		$email = (string) get_theme_mod( 'support_email', '' );
		if ( '' === $email ) {
			$email = (string) get_option( 'woocommerce_email_from_address', '' ) ?: (string) get_option( 'admin_email' );
		}
		$map = array(
			'{brand}' => get_bloginfo( 'name' ),
			'{email}' => $email,
		);
	}
	return $map;
}

function ci_sanitize_checkbox( $value ) {
	return (bool) $value;
}

function ci_sanitize_sales_point_icon( $value ) {
	return array_key_exists( $value, ci_sales_point_icons() ) ? $value : 'check';
}

function ci_sanitize_savings_type( $value ) {
	return in_array( $value, array( 'percent', 'amount', 'none' ), true ) ? $value : 'percent';
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$d = ci_defaults();

		$add = function ( $id, $section, $label, $type = 'text', $sanitize = 'sanitize_text_field', $args = array() ) use ( $wp_customize, $d ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $d[ $id ] ?? '',
					'sanitize_callback' => $sanitize,
					'transport'         => 'refresh',
				)
			);
			$wp_customize->add_control(
				$id,
				array_merge(
					array(
						'label'   => $label,
						'section' => $section,
						'type'    => $type,
					),
					$args
				)
			);
		};

		$wp_customize->add_panel(
			'ci_theme',
			array(
				'title'       => __( 'CustomImpulse theme', 'customimpulse' ),
				'priority'    => 30,
				'description' => __( 'In any text you can write {brand} (the Site Title) and {email} (Site Identity → Support email): they are replaced on the site.', 'customimpulse' ),
			)
		);

		// Logo sizes sit with the core logo control. No logo uploaded = the site title as text.
		if ( $wp_customize->get_control( 'custom_logo' ) ) {
			$wp_customize->get_control( 'custom_logo' )->description = __( 'Leave empty to show the site title as text. The Site Icon below is the favicon.', 'customimpulse' );
		}
		$add(
			'support_email',
			'title_tagline',
			__( 'Support email', 'customimpulse' ),
			'email',
			'sanitize_email',
			array( 'description' => __( 'Shown wherever a Customizer text contains {email}. Empty = WooCommerce "From" address.', 'customimpulse' ) )
		);
		$px = array( 'input_attrs' => array( 'min' => 40, 'max' => 400, 'step' => 1 ) );
		$add( 'logo_width_desktop', 'title_tagline', __( 'Logo width on desktop (px)', 'customimpulse' ), 'number', 'absint', $px );
		$add( 'logo_width_mobile', 'title_tagline', __( 'Logo width on mobile (px)', 'customimpulse' ), 'number', 'absint', $px );

		// Brand colours.
		$wp_customize->add_section(
			'ci_colors',
			array(
				'title'       => __( 'Brand colours', 'customimpulse' ),
				'panel'       => 'ci_theme',
				'description' => __( 'Primary: text, buttons, header icons, footer background. Accent: announcement bar, sale badges, selected size, button hover, footer links. Keep the primary dark and the accent light enough for primary text on it (4.5:1).', 'customimpulse' ),
			)
		);
		$colors = array(
			'brand_primary' => __( 'Primary colour', 'customimpulse' ),
			'brand_accent'  => __( 'Accent colour', 'customimpulse' ),
			'brand_bg'      => __( 'Page background', 'customimpulse' ),
		);
		foreach ( $colors as $id => $label ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $d[ $id ],
					'sanitize_callback' => 'sanitize_hex_color',
				)
			);
			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					$id,
					array(
						'label'   => $label,
						'section' => 'ci_colors',
					)
				)
			);
		}

		// Main menu.
		$wp_customize->add_section(
			'ci_menu',
			array(
				'title'       => __( 'Main menu', 'customimpulse' ),
				'panel'       => 'ci_theme',
				'description' => __( 'The links are in Menus ("Main menu" location). Give a top-level item the CSS class "mega" (Screen Options → CSS Classes) to open a full-width panel: its sub-items are columns, with the brand logo when the item is a brand or a category named like one.', 'customimpulse' ),
			)
		);
		$wp_customize->add_setting(
			'menu_promo_image',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'menu_promo_image',
				array(
					'label'       => __( 'Mega menu promo image', 'customimpulse' ),
					'description' => __( 'Shown at the end of the desktop mega panel (portrait works best). Needs a link.', 'customimpulse' ),
					'section'     => 'ci_menu',
					'mime_type'   => 'image',
				)
			)
		);
		$add( 'menu_promo_eyebrow', 'ci_menu', __( 'Promo small text', 'customimpulse' ) );
		$add( 'menu_promo_title', 'ci_menu', __( 'Promo title', 'customimpulse' ) );
		$add( 'menu_promo_label', 'ci_menu', __( 'Promo link text', 'customimpulse' ) );
		$add( 'menu_promo_link', 'ci_menu', __( 'Promo link', 'customimpulse' ), 'url', 'esc_url_raw' );
		$add( 'menu_brand_grid', 'ci_menu', __( 'Mobile menu: brand logo grid', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'menu_shipping_note', 'ci_menu', __( 'Mobile menu: free shipping note (from the Free shipping minimum)', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );

		// Announcement bar.
		$wp_customize->add_section(
			'ci_announcement',
			array(
				'title' => __( 'Announcement bar', 'customimpulse' ),
				'panel' => 'ci_theme',
			)
		);
		$add( 'announcement_enable', 'ci_announcement', __( 'Show announcement bar', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add(
			'announcement_interval',
			'ci_announcement',
			__( 'Seconds per message', 'customimpulse' ),
			'number',
			'absint',
			array( 'input_attrs' => array( 'min' => 2, 'max' => 30 ) )
		);
		for ( $i = 1; $i <= CI_ANNOUNCEMENT_SLOTS; $i++ ) {
			/* translators: %d: message number */
			$add( "announcement_{$i}_text", 'ci_announcement', sprintf( __( 'Message %d', 'customimpulse' ), $i ) );
			/* translators: %d: message number */
			$add( "announcement_{$i}_link", 'ci_announcement', sprintf( __( 'Message %d link (optional)', 'customimpulse' ), $i ), 'url', 'esc_url_raw' );
		}

		// Footer.
		$wp_customize->add_section(
			'ci_footer',
			array(
				'title'       => __( 'Footer', 'customimpulse' ),
				'panel'       => 'ci_theme',
				'description' => __( 'The footer link column uses the "Footer menu" location (Menus).', 'customimpulse' ),
			)
		);
		$add( 'newsletter_title', 'ci_footer', __( 'Newsletter title', 'customimpulse' ) );
		$add( 'newsletter_text', 'ci_footer', __( 'Newsletter text', 'customimpulse' ), 'textarea', 'wp_kses_post' );
		$add(
			'newsletter_shortcode',
			'ci_footer',
			__( 'Newsletter form shortcode', 'customimpulse' ),
			'text',
			'sanitize_text_field',
			array( 'description' => __( 'Optional, e.g. a Klaviyo, Mailchimp or MailPoet form shortcode. Replaces the built-in sign-up.', 'customimpulse' ) )
		);
		$add(
			'newsletter_action',
			'ci_footer',
			__( 'Newsletter form action URL', 'customimpulse' ),
			'url',
			'esc_url_raw',
			array( 'description' => __( 'Optional external form URL (used only without a shortcode). Leave both empty to use the built-in sign-up: emails are saved under Users → Subscribers.', 'customimpulse' ) )
		);
		$add( 'newsletter_field', 'ci_footer', __( 'Email field name', 'customimpulse' ), 'text', 'sanitize_key' );
		$add( 'contact_title', 'ci_footer', __( 'Contact column title', 'customimpulse' ) );
		$add( 'contact_text', 'ci_footer', __( 'Contact column text (HTML allowed)', 'customimpulse' ), 'textarea', 'wp_kses_post' );
		$wp_customize->add_setting(
			'footer_logo',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'footer_logo',
				array(
					'label'       => __( 'Footer logo (light version, for the dark footer)', 'customimpulse' ),
					'description' => __( 'Leave empty to show the site title as text.', 'customimpulse' ),
					'section'     => 'ci_footer',
					'mime_type'   => 'image',
				)
			)
		);
		$add(
			'footer_logo_height',
			'ci_footer',
			__( 'Footer logo height (px)', 'customimpulse' ),
			'number',
			'absint',
			array( 'input_attrs' => array( 'min' => 20, 'max' => 200 ) )
		);
		foreach ( ci_social_networks() as $key => $label ) {
			/* translators: %s: social network name */
			$add( "social_{$key}", 'ci_footer', sprintf( __( '%s link (optional)', 'customimpulse' ), $label ), 'url', 'esc_url_raw' );
		}
		$add( 'payment_icons_enable', 'ci_footer', __( 'Show payment icons', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		foreach ( ci_payment_icon_choices() as $key => $label ) {
			$add( "payment_{$key}", 'ci_footer', $label, 'checkbox', 'ci_sanitize_checkbox' );
		}
		// Collection page.
		$wp_customize->add_section(
			'ci_collection',
			array(
				'title' => __( 'Collection page', 'customimpulse' ),
				'panel' => 'ci_theme',
			)
		);
		$add( 'collection_title_enable', 'ci_collection', __( 'Show collection title', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'collection_sort_enable', 'ci_collection', __( 'Show sorting', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'card_hover_image', 'ci_collection', __( 'Show second image on hover', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add(
			'savings_type',
			'ci_collection',
			__( 'Sale savings', 'customimpulse' ),
			'select',
			'ci_sanitize_savings_type',
			array(
				'choices' => array(
					'percent' => __( 'Percentage (Save 50%)', 'customimpulse' ),
					'amount'  => __( 'Amount (Save £50.00)', 'customimpulse' ),
					'none'    => __( 'Hidden', 'customimpulse' ),
				),
			)
		);
		$add( 'quick_shop_enable', 'ci_collection', __( 'Quick shop button on product cards (desktop)', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add(
			'quick_shop_text',
			'ci_collection',
			__( 'Quick shop button text', 'customimpulse' ),
			'text',
			'sanitize_text_field',
			array( 'description' => __( 'Leave empty for "Shop Now".', 'customimpulse' ) )
		);
		$add( 'banner_enable', 'ci_collection', __( 'Show promo banner', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'banner_heading', 'ci_collection', __( 'Banner heading', 'customimpulse' ) );
		$add( 'banner_text', 'ci_collection', __( 'Banner text', 'customimpulse' ) );
		$add( 'banner_link', 'ci_collection', __( 'Banner link (optional)', 'customimpulse' ), 'url', 'esc_url_raw' );
		$add(
			'banner_label',
			'ci_collection',
			__( 'Banner link label (optional)', 'customimpulse' ),
			'text',
			'sanitize_text_field',
			array( 'description' => __( 'Without a label the whole banner is clickable.', 'customimpulse' ) )
		);
		$wp_customize->add_setting(
			'banner_tint',
			array(
				'default'           => $d['banner_tint'],
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				'banner_tint',
				array(
					'label'       => __( 'Banner tint color', 'customimpulse' ),
					'description' => __( 'Empty = primary brand colour.', 'customimpulse' ),
					'section'     => 'ci_collection',
				)
			)
		);
		$add(
			'banner_tint_opacity',
			'ci_collection',
			__( 'Banner tint opacity (%)', 'customimpulse' ),
			'number',
			'absint',
			array( 'input_attrs' => array( 'min' => 0, 'max' => 100 ) )
		);

		// Product page.
		$wp_customize->add_section(
			'ci_product',
			array(
				'title' => __( 'Product page', 'customimpulse' ),
				'panel' => 'ci_theme',
			)
		);
		$add( 'variant_preselect', 'ci_product', __( 'Preselect the first available variant', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'product_qty_enable', 'ci_product', __( 'Show quantity selector', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'sticky_atc_enable', 'ci_product', __( 'Sticky add to cart bar on mobile', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'related_enable', 'ci_product', __( 'Show related products', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'stock_status_enable', 'ci_product', __( 'Show stock status', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add(
			'stock_low_threshold',
			'ci_product',
			__( 'Show "Low stock" at or below (units)', 'customimpulse' ),
			'number',
			'absint',
			array( 'input_attrs' => array( 'min' => 0, 'max' => 100 ) )
		);
		for ( $i = 1; $i <= CI_SALES_POINT_SLOTS; $i++ ) {
			/* translators: %d: selling point number */
			$add( "sales_point_{$i}_text", 'ci_product', sprintf( __( 'Trust line %d (under add to cart)', 'customimpulse' ), $i ) );
			$add(
				"sales_point_{$i}_icon",
				'ci_product',
				/* translators: %d: selling point number */
				sprintf( __( 'Selling point %d icon', 'customimpulse' ), $i ),
				'select',
				'ci_sanitize_sales_point_icon',
				array( 'choices' => ci_sales_point_icons() )
			);
		}
		$add( 'product_videos_enable', 'ci_product', __( 'Show video reviews (Customizer → Homepage → Video reviews: heading, count)', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'size_system_label', 'ci_product', __( 'Size system shown after "Size" (e.g. UK; empty = none)', 'customimpulse' ) );
		$add( 'product_auth_enable', 'ci_product', __( 'Show the authenticity box under add to cart', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'product_auth_badge', 'ci_product', __( 'Authenticity box: badge text (e.g. 100%)', 'customimpulse' ) );
		$add( 'product_auth_title', 'ci_product', __( 'Authenticity box: title', 'customimpulse' ) );
		$add( 'product_auth_text', 'ci_product', __( 'Authenticity box: text', 'customimpulse' ) );
		$add( 'product_auth_link_label', 'ci_product', __( 'Authenticity box: link label', 'customimpulse' ) );
		$add( 'product_auth_link_url', 'ci_product', __( 'Authenticity box: link URL', 'customimpulse' ), 'url', 'esc_url_raw' );
		$add( 'trust_badges_enable', 'ci_product', __( 'Show trust badges under add to cart (payment icons from Footer settings)', 'customimpulse' ), 'checkbox', 'ci_sanitize_checkbox' );
		$add( 'trust_badges_title', 'ci_product', __( 'Trust badges title (optional)', 'customimpulse' ) );
		// Accordions under the product (Description and Product details come from the product itself).
		$add( 'product_shipping_title', 'ci_product', __( 'Accordion: Shipping & returns title', 'customimpulse' ) );
		$add( 'product_shipping_text', 'ci_product', __( 'Accordion: Shipping & returns text (HTML allowed; a product can override it)', 'customimpulse' ), 'textarea', 'wp_kses_post' );
		$add( 'product_authenticity_title', 'ci_product', __( 'Accordion: Authenticity guarantee title', 'customimpulse' ) );
		$add( 'product_authenticity_text', 'ci_product', __( 'Accordion: Authenticity guarantee text (HTML allowed; a product can override it)', 'customimpulse' ), 'textarea', 'wp_kses_post' );

		// Cart drawer.
		$wp_customize->add_section(
			'ci_cart',
			array(
				'title' => __( 'Cart drawer', 'customimpulse' ),
				'panel' => 'ci_theme',
			)
		);
		$add(
			'cart_note_text',
			'ci_cart',
			__( 'Note under the subtotal', 'customimpulse' ),
			'text',
			'sanitize_text_field',
			array( 'description' => __( 'Leave empty for "Shipping, taxes, and discount codes calculated at checkout."', 'customimpulse' ) )
		);

		// Checkout header: trust lines under the logo (truck, return arrow, padlock icons).
		$wp_customize->add_section(
			'ci_checkout',
			array(
				'title'       => __( 'Checkout', 'customimpulse' ),
				'panel'       => 'ci_theme',
				'description' => __( 'Trust lines in the band under the checkout header. Leave a line empty to hide it.', 'customimpulse' ),
			)
		);
		$add( 'checkout_trust_1', 'ci_checkout', __( 'Line 1 (delivery truck icon)', 'customimpulse' ) );
		$add( 'checkout_trust_2', 'ci_checkout', __( 'Line 2 (return arrow icon)', 'customimpulse' ) );
		$add( 'checkout_trust_3', 'ci_checkout', __( 'Line 3 (padlock icon)', 'customimpulse' ) );

		// Checkout-only logo (store-specific: never exported as a starter setting).
		$wp_customize->add_setting(
			'checkout_logo',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'checkout_logo',
				array(
					'label'       => __( 'Checkout logo', 'customimpulse' ),
					'description' => __( 'Shown in the checkout header only. Leave empty to use the logo from Site Identity.', 'customimpulse' ),
					'section'     => 'ci_checkout',
					'mime_type'   => 'image',
				)
			)
		);
		$ci_logo_px = array(
			'description' => __( '0 = same width as the Site Identity logo.', 'customimpulse' ),
			'input_attrs' => array( 'min' => 0, 'max' => 600 ),
		);
		$add( 'checkout_logo_width_mobile', 'ci_checkout', __( 'Checkout logo width on mobile (px)', 'customimpulse' ), 'number', 'absint', $ci_logo_px );
		$add( 'checkout_logo_width_desktop', 'ci_checkout', __( 'Checkout logo width on desktop (px)', 'customimpulse' ), 'number', 'absint', $ci_logo_px );

		$add(
			'copyright_text',
			'ci_footer',
			__( 'Copyright text', 'customimpulse' ),
			'text',
			'sanitize_text_field',
			array( 'description' => __( 'Leave empty for "© {year} {site name}".', 'customimpulse' ) )
		);
	}
);

/**
 * Customizer-driven CSS variables.
 */
function ci_customizer_css() {
	$d      = ci_defaults();
	$colors = '';
	foreach ( array( 'brand_primary' => '--brand-primary', 'brand_accent' => '--brand-accent', 'brand_bg' => '--brand-bg' ) as $key => $var ) {
		$hex = sanitize_hex_color( ci_mod( $key ) );
		if ( $hex && strtolower( $hex ) !== $d[ $key ] ) { // Defaults are already in tokens.css.
			$colors .= "{$var}:{$hex};";
		}
	}
	// Checkout logo widths: only when set (0 = the CSS falls back to the Site Identity logo widths).
	foreach ( array( 'mobile', 'desktop' ) as $ci_bp ) {
		$ci_w = absint( ci_mod( "checkout_logo_width_{$ci_bp}" ) );
		if ( $ci_w ) {
			$colors .= "--checkout-logo-w-{$ci_bp}:{$ci_w}px;";
		}
	}
	return sprintf(
		':root{%s--logo-w-mobile:%dpx;--logo-w-desktop:%dpx;--footer-logo-h:%dpx}',
		$colors,
		absint( ci_mod( 'logo_width_mobile' ) ),
		absint( ci_mod( 'logo_width_desktop' ) ),
		absint( ci_mod( 'footer_logo_height' ) )
	);
}
