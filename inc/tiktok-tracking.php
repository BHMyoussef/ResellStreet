<?php
/**
 * TikTok Pixel + Events API 2.0 for WooCommerce, no plugin.
 * Same events and moments as inc/meta-tracking.php (which it reuses for consent, hashing and product IDs).
 *
 * Config goes in wp-config.php (keeps the token out of git):
 *   define( 'NV_TT_PIXEL_ID',     'CXXXXXXXXXXXXXXXXXXX' ); // TikTok Events Manager → your pixel → Pixel ID
 *   define( 'NV_TT_ACCESS_TOKEN', '...' );                  // pixel → Settings → Events API → Generate access token
 *   define( 'NV_TT_TEST_CODE',    'TEST12345' );            // only while testing, delete after
 * Consent: the same cookie / switch as Meta. Your banner calls nvMeta.grant(), which also grants TikTok.
 *
 * Events:
 *   Pageview         -> browser only (ttq.page()); the browser can't send it with an event ID, so a server copy
 *                       could not be deduplicated
 *   ViewContent, InitiateCheckout -> browser fires with a client-side event ID, then relays to
 *                       /wp-json/nv-tt/v1/event -> Events API (page-cache safe)
 *   AddToCart        -> server hook sends the Events API event, queues the browser event with the same ID
 *                       (div.nv-tt-q cart fragment, drained by cart.js)
 *   Purchase         -> server sends once when the order is paid (Processing / Completed); thank-you page fires
 *                       the browser event with the same ID (purchase_{order_id})
 */

defined( 'ABSPATH' ) || exit;

define( 'NV_TT_API', 'https://business-api.tiktok.com/open_api/v1.3/event/track/' );
define( 'NV_TT_CLICK_COOKIE', 'nv_ttclid' ); // ttclid from the ad click URL, kept 30 days

/* ---------------------------------------------------------------- helpers */

function nv_tt_on() {
    return defined( 'NV_TT_PIXEL_ID' ) && NV_TT_PIXEL_ID && class_exists( 'WooCommerce' ) && function_exists( 'nv_meta_consented' );
}

/** One TikTok "contents" item. */
function nv_tt_item( WC_Product $p, $qty = 1, $price = null ) {
    return [
        'content_id'   => nv_meta_content_id( $p ),
        'content_type' => 'product',
        'content_name' => $p->get_name(),
        'quantity'     => (int) $qty,
        'price'        => round( (float) ( null === $price ? wc_get_price_to_display( $p ) : $price ), 2 ),
    ];
}

function nv_tt_params( array $items, $value, $currency ) {
    return [
        'contents'     => array_values( $items ),
        'content_type' => 'product',
        'value'        => round( (float) $value, 2 ),
        'currency'     => $currency,
    ];
}

/** Hashed E.164 phone (+447...), or '' when there's none. */
function nv_tt_phone( $phone, $country ) {
    $d = nv_meta_phone( $phone, $country );
    return $d ? nv_meta_hash( '+' . $d ) : '';
}

/** User data from the current request (IP, UA, TikTok cookies, logged-in email). */
function nv_tt_request_user( $ttclid_fallback = '' ) {
    $ttclid = nv_meta_cookie( NV_TT_CLICK_COOKIE );
    if ( ! $ttclid && preg_match( '/^[\w.-]{8,200}$/', (string) $ttclid_fallback ) ) {
        $ttclid = $ttclid_fallback;
    }
    $u = [
        'ip'         => WC_Geolocation::get_ip_address(),
        'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) ? wc_clean( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
        'ttp'        => nv_meta_cookie( '_ttp' ),
        'ttclid'     => $ttclid,
    ];
    if ( is_user_logged_in() ) {
        $wpu              = wp_get_current_user();
        $u['email']       = nv_meta_hash( $wpu->user_email );
        $u['external_id'] = nv_meta_hash( (string) $wpu->ID );
    }
    return $u;
}

/** Whitelist params coming from the browser relay. */
function nv_tt_clean_params( array $p ) {
    $out = [];
    if ( isset( $p['contents'] ) && is_array( $p['contents'] ) ) {
        foreach ( array_slice( $p['contents'], 0, 50 ) as $c ) {
            if ( ! is_array( $c ) ) {
                continue;
            }
            $item = [];
            foreach ( [ 'content_id', 'content_type', 'content_name' ] as $k ) {
                if ( isset( $c[ $k ] ) && is_scalar( $c[ $k ] ) ) {
                    $item[ $k ] = sanitize_text_field( (string) $c[ $k ] );
                }
            }
            if ( isset( $c['quantity'] ) && is_numeric( $c['quantity'] ) ) {
                $item['quantity'] = (int) $c['quantity'];
            }
            if ( isset( $c['price'] ) && is_numeric( $c['price'] ) ) {
                $item['price'] = round( (float) $c['price'], 2 );
            }
            if ( $item ) {
                $out['contents'][] = $item;
            }
        }
    }
    foreach ( [ 'content_type', 'currency' ] as $k ) {
        if ( isset( $p[ $k ] ) && is_scalar( $p[ $k ] ) ) {
            $out[ $k ] = sanitize_text_field( (string) $p[ $k ] );
        }
    }
    if ( isset( $p['value'] ) && is_numeric( $p['value'] ) ) {
        $out['value'] = round( (float) $p['value'], 2 );
    }
    return $out;
}

/** Send one event to the Events API. $referrer = the browser's document.referrer (relayed events only). */
function nv_tt_api( $event, $id, array $params, array $user, $url, $referrer = '' ) {
    if ( ! defined( 'NV_TT_ACCESS_TOKEN' ) || ! NV_TT_ACCESS_TOKEN ) {
        return;
    }
    $user = array_filter( $user );
    $body = [
        'event_source'    => 'web',
        'event_source_id' => NV_TT_PIXEL_ID,
        'data'            => [
            [
                'event'      => $event,
                'event_time' => time(),
                'event_id'   => $id,
                'user'       => (object) $user,
                'page'       => array_filter( [
                    'url'      => $url ?: home_url( '/' ),
                    'referrer' => preg_match( '#^https?://#i', (string) $referrer ) ? esc_url_raw( $referrer ) : '',
                ] ),
                'properties' => (object) $params,
            ],
        ],
    ];
    if ( defined( 'NV_TT_TEST_CODE' ) && NV_TT_TEST_CODE ) {
        $body['test_event_code'] = NV_TT_TEST_CODE;
    }
    $res = wp_remote_post(
        NV_TT_API,
        [
            'timeout' => 3,
            'headers' => [
                'Content-Type' => 'application/json',
                'Access-Token' => NV_TT_ACCESS_TOKEN,
            ],
            'body'    => wp_json_encode( $body ),
        ]
    );
    if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
        $data = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
        // TikTok answers HTTP 200 with a non-zero "code" on errors.
        if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) || ! isset( $data['code'] ) || 0 !== (int) $data['code'] ) {
            error_log( '[nv-tt] ' . $event . ' failed: ' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_body( $res ) ) );
        }
    }
}

/* ------------------------------------------------- browser event queue */

function nv_tt_queue( $event, array $params, $id ) {
    if ( ! WC()->session ) {
        return;
    }
    $q   = (array) WC()->session->get( 'nv_tt_q', [] );
    $q[] = [ 'e' => $event, 'p' => $params, 'id' => $id ];
    WC()->session->set( 'nv_tt_q', array_slice( $q, -10 ) );
}

function nv_tt_queue_html() {
    $q = [];
    if ( function_exists( 'WC' ) && WC()->session ) {
        $q = (array) WC()->session->get( 'nv_tt_q', [] );
        if ( $q ) {
            WC()->session->set( 'nv_tt_q', [] );
        }
    }
    return '<div class="nv-tt-q" hidden data-q="' . esc_attr( wp_json_encode( $q ) ) . '"></div>';
}

// AJAX add-to-cart: deliver queued events through the fragments response.
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
    if ( nv_tt_on() ) {
        $fragments['div.nv-tt-q'] = nv_tt_queue_html();
    }
    return $fragments;
} );

/* ------------------------------------------------------- base pixel */

add_action( 'wp_head', function () {
    if ( ! nv_tt_on() ) {
        return;
    }
    $cfg = [
        'pixel'   => NV_TT_PIXEL_ID,
        'rest'    => esc_url_raw( rest_url( 'nv-tt/v1/event' ) ),
        'cookie'  => NV_META_CONSENT_COOKIE,
        'click'   => NV_TT_CLICK_COOKIE,
        'consent' => nv_meta_requires_consent(),
    ];
    ?>
<script>
(function(w,d){
var C=<?php echo wp_json_encode( $cfg ); ?>;
!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=d.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=d.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)}}(w,d,'ttq');
function ok(){return !C.consent||d.cookie.indexOf(C.cookie+'=1')>-1;}
function seen(id){try{var s=JSON.parse(sessionStorage.getItem('nvTtSeen')||'[]');if(s.indexOf(id)>-1)return true;s.push(id);sessionStorage.setItem('nvTtSeen',JSON.stringify(s.slice(-50)));}catch(e){}return false;}
function keepClick(){var c=new URLSearchParams(location.search).get('ttclid');if(c&&ok())d.cookie=C.click+'='+encodeURIComponent(c)+'; path=/; max-age=2592000; SameSite=Lax';}
function click(){var m=d.cookie.match(new RegExp('(?:^|; )'+C.click+'=([^;]+)'));return m?decodeURIComponent(m[1]):(new URLSearchParams(location.search).get('ttclid')||'');}
function relay(ev,id,p){if(!ok())return;try{fetch(C.rest,{method:'POST',keepalive:true,credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({event:ev,id:id,params:p||{},url:location.href,ref:d.referrer,ttclid:click()})});}catch(e){}}
if(!ok())ttq.holdConsent();
ttq.load(C.pixel);
ttq.page();
keepClick();
w.nvTiktok={
 track:function(ev,p,id,r){id=id||ev.toLowerCase()+'_'+Date.now().toString(36)+Math.random().toString(36).slice(2,10);if(seen(id))return;ttq.track(ev,p||{},{event_id:id});if(r)relay(ev,id,p);},
 grant:function(){d.cookie=C.cookie+'=1; path=/; max-age=31536000; SameSite=Lax';ttq.grantConsent();keepClick();},
 drain:function(){var el=d.querySelector('.nv-tt-q');if(!el)return;try{JSON.parse(el.getAttribute('data-q')||'[]').forEach(function(x){w.nvTiktok.track(x.e,x.p,x.id,false);});el.setAttribute('data-q','[]');}catch(e){}}
};
// One consent call for every pixel: the banner calls nvMeta.grant() (stub when the Meta pixel is off).
var m=w.nvMeta=w.nvMeta||{track:function(){},drain:function(){},grant:function(){d.cookie=C.cookie+'=1; path=/; max-age=31536000; SameSite=Lax';}};
var g=m.grant;m.grant=function(){g.apply(m,arguments);ttq.grantConsent();keepClick();};
d.addEventListener('DOMContentLoaded',function(){w.nvTiktok.drain();if(w.jQuery)jQuery(d.body).on('added_to_cart wc_fragments_refreshed wc_fragments_loaded',w.nvTiktok.drain);});
})(window,document);
</script>
    <?php
}, 2 ); // after the Meta pixel (priority 1), so nvMeta exists to wrap

/* -------------------------------------- ViewContent / InitiateCheckout */

add_action( 'wp_footer', function () {
    if ( ! nv_tt_on() ) {
        return;
    }
    $ev = null;
    $p  = [];

    if ( is_product() ) {
        $product = wc_get_product( get_queried_object_id() );
        if ( $product ) {
            $ev = 'ViewContent';
            $p  = nv_tt_params( [ nv_tt_item( $product ) ], wc_get_price_to_display( $product ), get_woocommerce_currency() );
        }
    } elseif ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' ) && WC()->cart && ! WC()->cart->is_empty() ) {
        $items = [];
        foreach ( WC()->cart->get_cart() as $item ) {
            $qty     = max( 1, (int) $item['quantity'] );
            $items[] = nv_tt_item( $item['data'], $qty, ( (float) $item['line_total'] + (float) $item['line_tax'] ) / $qty );
        }
        $ev = 'InitiateCheckout';
        $p  = nv_tt_params( $items, WC()->cart->get_total( 'edit' ), get_woocommerce_currency() );
    }

    if ( $ev ) {
        printf( '<script>nvTiktok.track(%s,%s,null,true);</script>', wp_json_encode( $ev ), wp_json_encode( $p ) );
    }
    echo nv_tt_queue_html(); // phpcs:ignore WordPress.Security.EscapeOutput
}, 20 );

/* ------------------------------------------------------------ AddToCart */

add_action( 'woocommerce_add_to_cart', function ( $key, $product_id, $qty, $variation_id ) {
    if ( ! nv_tt_on() || ! nv_meta_consented() ) {
        return;
    }
    $product = wc_get_product( $variation_id ?: $product_id );
    if ( ! $product ) {
        return;
    }
    $id     = 'addtocart_' . str_replace( '-', '', wp_generate_uuid4() );
    $params = nv_tt_params( [ nv_tt_item( $product, $qty ) ], wc_get_price_to_display( $product ) * $qty, get_woocommerce_currency() );
    nv_tt_api( 'AddToCart', $id, $params, nv_tt_request_user(), wp_get_referer() ?: home_url( '/' ) );
    nv_tt_queue( 'AddToCart', $params, $id );
}, 10, 4 );

/* ------------------------------------------------------------- Purchase */

// Store TikTok browser IDs on the order (classic and block checkout). Consent is stamped by meta-tracking.php.
function nv_tt_stamp_order( $order ) {
    foreach ( [ '_ttp' => '_nv_ttp', NV_TT_CLICK_COOKIE => '_nv_ttclid' ] as $cookie => $meta ) {
        $v = nv_meta_cookie( $cookie );
        if ( $v ) {
            $order->update_meta_data( $meta, $v );
        }
    }
}
add_action( 'woocommerce_checkout_create_order', 'nv_tt_stamp_order' );
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'nv_tt_stamp_order' );

function nv_tt_order_params( WC_Order $order ) {
    $items = [];
    foreach ( $order->get_items() as $item ) {
        $prod = $item->get_product();
        if ( $prod ) {
            $qty     = max( 1, (int) $item->get_quantity() );
            $items[] = nv_tt_item( $prod, $qty, $order->get_item_total( $item, true ) );
        }
    }
    $p             = nv_tt_params( $items, $order->get_total(), $order->get_currency() );
    $p['order_id'] = (string) $order->get_order_number();
    return $p;
}

// Server side: once, when the order is actually paid (works even if they never see the thank-you page).
function nv_tt_purchase_api( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! $order || ! nv_tt_on() || $order->get_meta( '_nv_tt_api_sent' ) ) {
        return;
    }
    if ( nv_meta_requires_consent() && 'yes' !== $order->get_meta( '_nv_meta_consent' ) ) {
        return;
    }
    $user = [
        'email'       => nv_meta_hash( $order->get_billing_email() ),
        'phone'       => nv_tt_phone( $order->get_billing_phone(), $order->get_billing_country() ),
        'external_id' => nv_meta_hash( $order->get_customer_id() ? (string) $order->get_customer_id() : $order->get_billing_email() ),
        'ip'          => $order->get_customer_ip_address(),
        'user_agent'  => $order->get_customer_user_agent(),
        'ttp'         => $order->get_meta( '_nv_ttp' ),
        'ttclid'      => $order->get_meta( '_nv_ttclid' ),
    ];
    nv_tt_api( 'Purchase', 'purchase_' . $order->get_id(), nv_tt_order_params( $order ), $user, $order->get_checkout_order_received_url() );
    $order->update_meta_data( '_nv_tt_api_sent', 1 );
    $order->save();
}
add_action( 'woocommerce_order_status_processing', 'nv_tt_purchase_api' );
add_action( 'woocommerce_order_status_completed', 'nv_tt_purchase_api' );

// Browser side: same event ID so TikTok deduplicates. Fires once per order.
add_action( 'woocommerce_thankyou', function ( $order_id ) {
    $order = $order_id ? wc_get_order( $order_id ) : null;
    if ( ! $order || ! nv_tt_on() || $order->has_status( 'failed' ) || $order->get_meta( '_nv_tt_px_sent' ) ) {
        return;
    }
    $order->update_meta_data( '_nv_tt_px_sent', 1 );
    $order->save();
    // Advanced matching for the browser event (hashed, only after consent).
    if ( nv_meta_consented() ) {
        printf(
            '<script>ttq.identify(%s);</script>',
            wp_json_encode( array_filter( [
                'email'        => nv_meta_hash( $order->get_billing_email() ),
                'phone_number' => nv_tt_phone( $order->get_billing_phone(), $order->get_billing_country() ),
            ] ) )
        );
    }
    printf(
        '<script>nvTiktok.track("Purchase",%s,%s,false);</script>',
        wp_json_encode( nv_tt_order_params( $order ) ),
        wp_json_encode( 'purchase_' . $order->get_id() )
    );
} );

/* ------------------------------------------------ browser -> Events API relay */

add_action( 'rest_api_init', function () {
    register_rest_route( 'nv-tt/v1', '/event', [
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function ( WP_REST_Request $r ) {
            $event = (string) $r->get_param( 'event' );
            $id    = (string) $r->get_param( 'id' );
            if ( ! nv_tt_on() || ! nv_meta_consented()
                || ! in_array( $event, [ 'ViewContent', 'InitiateCheckout' ], true )
                || ! preg_match( '/^[a-z0-9_]{6,64}$/i', $id ) ) {
                return new WP_REST_Response( null, 204 );
            }
            $url = esc_url_raw( (string) $r->get_param( 'url' ) );
            if ( wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
                $url = home_url( '/' );
            }
            $params = $r->get_param( 'params' );
            nv_tt_api(
                $event,
                $id,
                nv_tt_clean_params( is_array( $params ) ? $params : [] ),
                nv_tt_request_user( (string) $r->get_param( 'ttclid' ) ),
                $url,
                substr( (string) $r->get_param( 'ref' ), 0, 2000 )
            );
            return new WP_REST_Response( null, 204 );
        },
    ] );
} );
