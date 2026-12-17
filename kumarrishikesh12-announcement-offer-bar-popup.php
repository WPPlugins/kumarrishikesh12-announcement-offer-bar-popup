<?php
/**
 * Plugin Name:       Kumarrishikesh12 Announcement Offer Bar & Popup
 * Description:       Top header offer bar (static or scrolling) plus a popup offer banner — pick a pre-built template or upload a banner image. Change everything from Offer Bar in the left sidebar — no code edits needed. Email Support: kumarrishikesh12@gmail.com
 * Version:           3.0.4
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Kumarrishikesh12
 * Author URI:        https://kumarrishikesh12.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kumarrishikesh12-announcement-offer-bar-popup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'RISHII_VERSION', '3.0.4' );
define( 'RISHII_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RISHII_OPTION', 'rishii_settings' );

require_once plugin_dir_path( __FILE__ ) . 'includes/popup.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/bar-designs.php';

/**
 * Default settings.
 */
/**
 * One-time migration from the old "hot_" prefix (v3.0.1 and earlier) to
 * the new "rishii_" prefix (v3.0.2). Copies each old option to the new
 * name when the new one does not exist yet, so existing sites keep
 * their settings. The old options are left in place, so rolling back
 * to v3.0.1 still reads them.
 */
function rishii_migrate_options() {
    static $done = false;
    if ( $done ) {
        return;
    }
    $done = true;
    $map = array(
        'hot_settings' => 'rishii_settings',
        'hot_popup_settings' => 'rishii_popup_settings',
        'hot_custom_templates' => 'rishii_custom_templates',
        'hot_schedules' => 'rishii_schedules',
        'hot_saved_templates' => 'rishii_saved_templates',
        'hot_custom_template_notice' => 'rishii_custom_template_notice',
        'hot_saved_template_notice' => 'rishii_saved_template_notice',
    );
    foreach ( $map as $old => $new ) {
        if ( false === get_option( $new, false ) ) {
            $old_value = get_option( $old, false );
            if ( false !== $old_value ) {
                update_option( $new, $old_value );
            }
        }
    }
}
add_action( 'init', 'rishii_migrate_options' );

function rishii_defaults() {
    return array(
        'enabled'      => 1,
        'mode'         => 'static',
        'messages'     => "🔥 Active Offer — Limited Time Only!",
        'link_url'     => 'https://kumarrishikesh12.com',
        'link_text'    => '',
        'bg_color'     => '#ffc107',
        'text_color'   => '#000000',
        'label_text'   => '',
        'label_bg'     => '#111111',
        'label_color'  => '#ffffff',
        'separator'    => '✦',
        'speed'        => 10,
        // Offers: a countdown timer and a coupon code on the bar.
        'countdown_enabled' => 0,
        'countdown_end'     => '',
        'countdown_bg'      => '#fde047',
        'countdown_color'   => '#111111',
        'coupon_code'       => '',
        'sticky'       => 1,
        'show_close'   => 1,
        'show_mobile'  => 1,
        'visibility'   => 'all',
        'pages'        => array(),
        'fs_enabled'   => 0,
        'fs_threshold' => 999,
        'fs_currency'  => '₹',
        'schedule_enabled' => 0,
        'schedule_start'   => '',
        'schedule_end'     => '',
    );
}

function rishii_get_settings() {
    $saved = get_option( RISHII_OPTION, array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    return wp_parse_args( $saved, rishii_defaults() );
}

/**
 * Should the automatic bar show on the current page?
 * 'all' = every page, 'only' = only the ticked pages,
 * 'except' = every page except the ticked pages.
 * The [kumarrishikesh12_offer_bar] shortcode always shows where it is placed,
 * regardless of this setting.
 */
function rishii_should_show() {
    $s = rishii_get_settings();
    if ( empty( $s['enabled'] ) ) {
        return false;
    }
    // The header bar is completely separate from the Schedule tab:
    // it shows by its own settings here (enabled + page visibility).
    // Only the popup is driven by scheduled offers.
    $visibility = $s['visibility'] ?? 'all';
    if ( 'all' === $visibility ) {
        return true;
    }
    $pages = ( isset( $s['pages'] ) && is_array( $s['pages'] ) ) ? array_map( 'absint', $s['pages'] ) : array();
    $current_id = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
    if ( 'only' === $visibility ) {
        return $current_id > 0 && in_array( $current_id, $pages, true );
    }
    if ( 'except' === $visibility ) {
        return ! ( $current_id > 0 && in_array( $current_id, $pages, true ) );
    }
    return true;
}

/**
 * Is the offer currently inside its scheduled window?
 * When scheduling is off, always true.
 */
/**
 * Front-end: styles + scripts.
 */
function rishii_enqueue_assets() {
    if ( ! rishii_should_show() ) {
        return;
    }
    $s = rishii_get_settings();
    wp_enqueue_style( 'rishii-ticker', RISHII_PLUGIN_URL . 'assets/css/ticker.css', array(), RISHII_VERSION );
    wp_enqueue_script( 'rishii-ticker', RISHII_PLUGIN_URL . 'assets/js/ticker.js', array(), RISHII_VERSION, true );

    $css  = '.rishii-ticker{background-color:' . esc_attr( $s['bg_color'] ) . ';color:' . esc_attr( $s['text_color'] ) . ';--rishii-bg:' . esc_attr( $s['bg_color'] ) . ';--rishii-color:' . esc_attr( $s['text_color'] ) . ';}';
    $css .= '.rishii-ticker a{color:' . esc_attr( $s['text_color'] ) . ';}';
    if ( ( $s['mode'] ?? 'static' ) === 'scroll' ) {
        $css .= '.rishii-ticker-track{animation-duration:' . absint( $s['speed'] ) . 's;}';
    }
    if ( ! empty( $s['sticky'] ) ) {
        $css .= '.rishii-ticker{position:sticky;top:0;z-index:99999;}';
    }
    if ( empty( $s['show_mobile'] ) ) {
        $css .= '@media (max-width:768px){.rishii-ticker{display:none;}}';
    }
    wp_add_inline_style( 'rishii-ticker', $css );
}
add_action( 'wp_enqueue_scripts', 'rishii_enqueue_assets' );

/**
 * Build the ticker HTML. Used by wp_body_open and the [kumarrishikesh12_offer_bar] shortcode.
 * $check_visibility = true for the automatic bar, false for the shortcode
 * (a shortcode placed on a page always shows there).
 */
/**
 * Countdown text for a number of seconds left: "2d 03:04:05", or
 * "03:04:05" when under a day.
 */
function rishii_countdown_text( $seconds ) {
    $seconds = max( 0, (int) $seconds );
    $days = (int) floor( $seconds / 86400 );
    $h = (int) floor( ( $seconds % 86400 ) / 3600 );
    $m = (int) floor( ( $seconds % 3600 ) / 60 );
    $s = $seconds % 60;
    $time = sprintf( '%02d:%02d:%02d', $h, $m, $s );
    return $days ? $days . 'd ' . $time : $time;
}

/**
 * The offers group for the bar: a countdown timer and/or a coupon code
 * with a Copy button. In Scrolling mode it is fixed on the right, like
 * the label is fixed on the left; in Static mode it sits in the centred
 * line after the text. Returns '' when neither is on.
 */
function rishii_bar_offers_html( $s ) {
    $cd_html = '';
    if ( ! empty( $s['countdown_enabled'] ) && '' !== trim( (string) ( $s['countdown_end'] ?? '' ) ) ) {
        $end_ts = strtotime( (string) $s['countdown_end'] );
        // The end is a datetime-local string (site time); the offsets
        // cancel, so remaining = parsed end - site now.
        $left = $end_ts ? $end_ts - current_time( 'timestamp' ) : 0;
        if ( $left > 0 ) {
            $cd_html = '<span class="rishii-ticker-countdown" style="background:' . esc_attr( $s['countdown_bg'] ?? '#fde047' ) . ';color:' . esc_attr( $s['countdown_color'] ?? '#111111' ) . ';"><span class="rishii-ticker-cd-label">' . esc_html__( 'Ends in', 'kumarrishikesh12-announcement-offer-bar-popup' ) . '</span> <span class="rishii-ticker-cd" data-countdown-end="' . esc_attr( (string) $s['countdown_end'] ) . '">' . esc_html( rishii_countdown_text( $left ) ) . '</span></span>';
        }
    }
    $cp_html = '';
    if ( '' !== trim( (string) ( $s['coupon_code'] ?? '' ) ) ) {
        $code = trim( (string) $s['coupon_code'] );
        $cp_html = '<span class="rishii-ticker-coupon"><span class="rishii-ticker-coupon-code">' . esc_html( $code ) . '</span> <button type="button" class="rishii-ticker-copy" data-code="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'kumarrishikesh12-announcement-offer-bar-popup' ) . '</button></span>';
    }
    if ( '' === $cd_html && '' === $cp_html ) {
        return '';
    }
    return '<span class="rishii-ticker-offers">' . $cd_html . $cp_html . '</span>';
}

function rishii_render_ticker( $check_visibility = true ) {
    $s = rishii_get_settings();
    if ( empty( $s['enabled'] ) ) {
        return '';
    }
    if ( $check_visibility && ! rishii_should_show() ) {
        return '';
    }

    $lines = array_filter( array_map( 'trim', explode( "\n", (string) $s['messages'] ) ) );
    if ( empty( $lines ) ) {
        return '';
    }

    // One segment, joined with the chosen separator.
    $sep_char = (string) ( $s['separator'] ?? '✦' );
    $segment = implode( ' &nbsp;&nbsp;' . esc_html( $sep_char ) . '&nbsp;&nbsp; ', array_map( 'esc_html', $lines ) );

    // Fixed label: a small badge on the left. In Scrolling mode it stays
    // put (absolute, outside the moving track); in Static mode it sits
    // at the start of the centred line.
    $label_html = '';
    if ( '' !== trim( (string) ( $s['label_text'] ?? '' ) ) ) {
        $label_html = '<span class="rishii-ticker-label" style="background:' . esc_attr( $s['label_bg'] ?? '#111111' ) . ';color:' . esc_attr( $s['label_color'] ?? '#ffffff' ) . ';">' . esc_html( $s['label_text'] ) . '</span>';
    }

    $is_scroll = ( ( $s['mode'] ?? 'static' ) === 'scroll' );
    // Single copy only. In Scrolling mode the CSS moves it from
    // off-screen right (translateX 100vw) to off-screen left
    // (translateX -100%), so duplicating it would start it mid-bar.
    $track_inner = '<span class="rishii-ticker-segment">' . $segment . '</span>';

    if ( ! empty( $s['link_url'] ) ) {
        $track_inner = '<a href="' . esc_url( $s['link_url'] ) . '" class="rishii-ticker-link">' . $track_inner . '</a>';
        if ( ! empty( $s['link_text'] ) ) {
            $track_inner .= '<a href="' . esc_url( $s['link_url'] ) . '" class="rishii-ticker-btn">' . esc_html( $s['link_text'] ) . '</a>';
        }
    }

    $close = '';
    if ( ! empty( $s['show_close'] ) ) {
        $close = '<button type="button" class="rishii-ticker-close" aria-label="Close offer bar">&times;</button>';
    }

    $fs_html = '';
    $fs_class = '';
    if ( ! empty( $s['fs_enabled'] ) ) {
        $total = rishii_fs_cart_total();
        if ( false !== $total ) {
            $threshold = max( 1, absint( $s['fs_threshold'] ?? 999 ) );
            $currency = (string) ( $s['fs_currency'] ?? '₹' );
            $remaining = $threshold - $total;
            $pct = (int) min( 100, max( 0, ( $total / $threshold ) * 100 ) );
            if ( $remaining <= 0 ) {
                $msg = esc_html__( "You've unlocked FREE shipping!", 'kumarrishikesh12-announcement-offer-bar-popup' );
            } else {
                $msg = sprintf(
                    /* translators: %s: amount left for free shipping */
                    esc_html__( "You're %s away from FREE shipping", 'kumarrishikesh12-announcement-offer-bar-popup' ),
                    esc_html( $currency . rishii_fs_format_amount( $remaining ) )
                );
            }
            $fs_html = '<div class="rishii-fs"><div class="rishii-fs-msg">' . $msg . '</div><div class="rishii-fs-track"><div class="rishii-fs-fill" style="width:' . $pct . '%"></div></div></div>';
            $fs_class = ' rishii-ticker--fs';
        }
    }

    $mode_class = $is_scroll ? ' rishii-ticker--scroll' : ' rishii-ticker--static';
    $label_class = ( '' !== $label_html ) ? ' rishii-ticker--label' : '';
    $offers_html = rishii_bar_offers_html( $s );
    $offers_class = ( '' !== $offers_html ) ? ' rishii-ticker--offers' : '';
    $close_class = ( '' !== $close ) ? ' rishii-ticker--has-close' : '';
    // Scrolling: the label is a fixed badge outside the moving track,
    // and the offers sit fixed on the right.
    // Static: both sit in the centred line, inside the track.
    $track_inner = $is_scroll ? $track_inner : $label_html . $track_inner . $offers_html;
    return '<div class="rishii-ticker' . esc_attr( $mode_class . $fs_class . $label_class . $offers_class . $close_class ) . '" role="region" aria-label="Active offer">'
        . ( $is_scroll ? $label_html : '' )
        . '<div class="rishii-ticker-track">' . $track_inner . '</div>'
        . ( $is_scroll ? $offers_html : '' )
        . $fs_html
        . $close
        . '</div>';
}

/**
 * WooCommerce cart total, or false when WooCommerce is not active.
 */
function rishii_fs_cart_total() {
    if ( ! function_exists( 'WC' ) ) {
        return false;
    }
    $wc = WC();
    if ( ! $wc || ! isset( $wc->cart ) || ! $wc->cart ) {
        return false;
    }
    if ( ! method_exists( $wc->cart, 'get_cart_contents_total' ) ) {
        return false;
    }
    return (float) $wc->cart->get_cart_contents_total();
}

function rishii_fs_format_amount( $amount ) {
    $formatted = number_format( (float) $amount, 2, '.', ',' );
    if ( '.00' === substr( $formatted, -3 ) ) {
        $formatted = substr( $formatted, 0, -3 );
    }
    return $formatted;
}

function rishii_output_ticker() {
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rishii_render_ticker() escapes its own output.
    echo rishii_render_ticker();
}
add_action( 'wp_body_open', 'rishii_output_ticker' );
function rishii_shortcode_ticker() {
    return rishii_render_ticker( false );
}
add_shortcode( 'kumarrishikesh12_offer_bar', 'rishii_shortcode_ticker' );

/**
 * Admin: settings page as a top-level Offer Bar menu in the sidebar.
 */
function rishii_admin_menu() {
    // Top-level menu in the main left sidebar, so it is easy to find
    // without going into Settings.
    add_menu_page(
        __( 'Kumarrishikesh12 Announcement Offer Bar & Popup', 'kumarrishikesh12-announcement-offer-bar-popup' ),
        __( 'Offer Bar', 'kumarrishikesh12-announcement-offer-bar-popup' ),
        'manage_options',
        'kumarrishikesh12-announcement-offer-bar-popup',
        'rishii_settings_page',
        'dashicons-megaphone',
        30
    );
}
add_action( 'admin_menu', 'rishii_admin_menu' );

function rishii_register_settings() {
    register_setting( 'rishii_settings_group', RISHII_OPTION, 'rishii_sanitize_settings' );
}
add_action( 'admin_init', 'rishii_register_settings' );

function rishii_sanitize_settings( $input ) {
    $out = rishii_defaults();
    if ( ! is_array( $input ) ) {
        return $out;
    }
    $out['enabled']     = ! empty( $input['enabled'] ) ? 1 : 0;
    $out['mode']         = ( isset( $input['mode'] ) && 'scroll' === $input['mode'] ) ? 'scroll' : 'static';
    $out['messages']    = isset( $input['messages'] ) ? sanitize_textarea_field( wp_unslash( $input['messages'] ) ) : '';
    $out['link_url']    = isset( $input['link_url'] ) ? esc_url_raw( trim( wp_unslash( $input['link_url'] ) ) ) : '';
    $out['link_text']   = isset( $input['link_text'] ) ? sanitize_text_field( wp_unslash( $input['link_text'] ) ) : '';
    $out['bg_color']    = isset( $input['bg_color'] ) ? sanitize_hex_color( wp_unslash( $input['bg_color'] ) ) : '';
    $out['text_color']  = isset( $input['text_color'] ) ? sanitize_hex_color( wp_unslash( $input['text_color'] ) ) : '';
    if ( ! $out['bg_color'] ) {
        $out['bg_color'] = '#ffc107';
    }
    if ( ! $out['text_color'] ) {
        $out['text_color'] = '#000000';
    }
    $out['label_text']  = isset( $input['label_text'] ) ? sanitize_text_field( wp_unslash( $input['label_text'] ) ) : '';
    $out['label_bg']    = isset( $input['label_bg'] ) ? sanitize_hex_color( wp_unslash( $input['label_bg'] ) ) : '';
    $out['label_color'] = isset( $input['label_color'] ) ? sanitize_hex_color( wp_unslash( $input['label_color'] ) ) : '';
    if ( ! $out['label_bg'] ) {
        $out['label_bg'] = '#111111';
    }
    if ( ! $out['label_color'] ) {
        $out['label_color'] = '#ffffff';
    }
    $allowed_separators = array( '✦', '•', '★', '|', '—', '·' );
    $out['separator']   = ( isset( $input['separator'] ) && in_array( $input['separator'], $allowed_separators, true ) ) ? $input['separator'] : '✦';
    $out['speed']       = isset( $input['speed'] ) ? max( 10, min( 120, absint( $input['speed'] ) ) ) : 10;
    // Offers: countdown + coupon code on the bar.
    $out['countdown_enabled'] = ! empty( $input['countdown_enabled'] ) ? 1 : 0;
    $end_raw = isset( $input['countdown_end'] ) ? sanitize_text_field( wp_unslash( $input['countdown_end'] ) ) : '';
    $out['countdown_end'] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $end_raw ) ? $end_raw : '';
    $out['countdown_bg'] = sanitize_hex_color( $input['countdown_bg'] ?? '' );
    if ( ! $out['countdown_bg'] ) {
        $out['countdown_bg'] = '#fde047';
    }
    $out['countdown_color'] = sanitize_hex_color( $input['countdown_color'] ?? '' );
    if ( ! $out['countdown_color'] ) {
        $out['countdown_color'] = '#111111';
    }
    $out['coupon_code'] = isset( $input['coupon_code'] ) ? sanitize_text_field( wp_unslash( $input['coupon_code'] ) ) : '';
    $out['visibility']  = ( isset( $input['visibility'] ) && in_array( $input['visibility'], array( 'all', 'only', 'except' ), true ) ) ? $input['visibility'] : 'all';
    $out['pages']       = ( isset( $input['pages'] ) && is_array( $input['pages'] ) ) ? array_values( array_filter( array_map( 'absint', $input['pages'] ) ) ) : array();
    $out['sticky']      = ! empty( $input['sticky'] ) ? 1 : 0;
    $out['show_close']  = ! empty( $input['show_close'] ) ? 1 : 0;
    $out['show_mobile'] = ! empty( $input['show_mobile'] ) ? 1 : 0;
    $out['fs_enabled']  = ! empty( $input['fs_enabled'] ) ? 1 : 0;
    $out['fs_threshold'] = isset( $input['fs_threshold'] ) ? max( 1, min( 100000, absint( $input['fs_threshold'] ) ) ) : 999;
    if ( isset( $input['fs_currency'] ) ) {
        $out['fs_currency'] = sanitize_text_field( wp_unslash( $input['fs_currency'] ) );
        if ( '' === $out['fs_currency'] ) {
            $out['fs_currency'] = '₹';
        }
    }
    // Schedule lives on its own tab (saved via admin-post), so keep the
    // saved values when this form does not send them.
    $existing = rishii_get_settings();
    $out['schedule_enabled'] = isset( $input['schedule_enabled'] ) ? ( ! empty( $input['schedule_enabled'] ) ? 1 : 0 ) : (int) ( $existing['schedule_enabled'] ?? 0 );
    $out['schedule_start'] = isset( $input['schedule_start'] ) ? sanitize_text_field( wp_unslash( $input['schedule_start'] ) ) : (string) ( $existing['schedule_start'] ?? '' );
    $out['schedule_end'] = isset( $input['schedule_end'] ) ? sanitize_text_field( wp_unslash( $input['schedule_end'] ) ) : (string) ( $existing['schedule_end'] ?? '' );
    return $out;
}

function rishii_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'offer';
    if ( ! in_array( $tab, array( 'offer', 'popup', 'custom', 'schedule' ), true ) ) {
        $tab = 'offer';
    }
    $s = rishii_get_settings();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Kumarrishikesh12 Announcement Offer Bar & Popup', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></h1>
        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=offer' ) ); ?>" class="nav-tab <?php echo 'offer' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Header Offer Bar Text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=popup' ) ); ?>" class="nav-tab <?php echo 'popup' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Popup Templates', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=custom' ) ); ?>" class="nav-tab <?php echo 'custom' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Custom Popup / Banner', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule' ) ); ?>" class="nav-tab <?php echo 'schedule' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Schedule', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
        </h2>
        <?php if ( 'popup' === $tab ) : ?>
            <?php rishii_popup_tab(); ?>
        <?php elseif ( 'custom' === $tab ) : ?>
            <?php rishii_custom_tab(); ?>
        <?php elseif ( 'schedule' === $tab ) : ?>
            <?php rishii_schedule_tab(); ?>
        <?php else : ?>
        <p><?php esc_html_e( 'Announcement bar at the very top of your site header — static centred, or scrolling. Change the offer here any time — no code needed.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
        <p><strong><?php esc_html_e( 'Tip:', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></strong> <?php esc_html_e( 'Put one offer per line in the box below. In Static mode they join into one centred line; in Scrolling mode they scroll one after another. You can also place it manually anywhere with the shortcode [kumarrishikesh12_offer_bar].', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields( 'rishii_settings_group' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Bar designs', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <td>
                        <?php $bar_designs = rishii_bar_designs(); $bar_categories = rishii_bar_design_categories(); ?>
                        <p class="description"><?php esc_html_e( 'Pick a ready-made design — or start from scratch with a plain dark bar — it fills the fields below. Edit anything, then Save Changes.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                        <?php $preview_lines = array_filter( array_map( 'trim', explode( "\n", (string) $s['messages'] ) ) ); $preview_sep = (string) ( $s['separator'] ?? '✦' ); $preview_scroll = ( ( $s['mode'] ?? 'static' ) === 'scroll' ); $preview_text = implode( '  ' . $preview_sep . '  ', $preview_lines ); $preview_display = $preview_scroll ? $preview_text . '  ' . $preview_sep . '  ' . $preview_text . '  ' . $preview_sep . '  ' : $preview_text; ?>
                        <div class="rishii-bar-preview<?php echo $preview_scroll ? ' rishii-bar-preview--scroll' : ' rishii-bar-preview--static'; ?>" id="rishii-bar-preview" style="background:<?php echo esc_attr( $s['bg_color'] ); ?>;color:<?php echo esc_attr( $s['text_color'] ); ?>;">
                            <?php if ( '' !== trim( (string) ( $s['label_text'] ?? '' ) ) ) : ?>
                                <span class="rishii-bar-preview-label" style="background:<?php echo esc_attr( $s['label_bg'] ?? '#111111' ); ?>;color:<?php echo esc_attr( $s['label_color'] ?? '#ffffff' ); ?>;"><?php echo esc_html( $s['label_text'] ); ?></span>
                            <?php endif; ?>
                            <span class="rishii-bar-preview-track"<?php echo $preview_scroll ? ' style="animation-duration:' . absint( $s['speed'] ) . 's;"' : ''; ?>><?php echo esc_html( $preview_display ); ?></span>
                            <?php echo rishii_bar_offers_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                        <p>
                            <input type="search" id="rishii-bar-design-search" class="regular-text" placeholder="<?php esc_attr_e( 'Search designs…', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>" />
                            <?php foreach ( $bar_categories as $cat_id => $cat_name ) : ?>
                                <button type="button" class="button rishii-bar-design-filter<?php echo 'all' === $cat_id ? ' rishii-bar-design-filter-active' : ''; ?>" data-category="<?php echo esc_attr( $cat_id ); ?>"><?php echo esc_html( $cat_name ); ?></button>
                            <?php endforeach; ?>
                        </p>
                        <div class="rishii-bar-design-grid">
                            <?php foreach ( $bar_designs as $design ) : ?>
                                <?php $d = $design['settings']; $d_lines = array_filter( array_map( 'trim', explode( "\n", $d['messages'] ) ) ); $d_scroll = ( 'scroll' === $d['mode'] ); $d_text = implode( '  ' . $d['separator'] . '  ', $d_lines ); $d_display = $d_scroll ? $d_text . '  ' . $d['separator'] . '  ' . $d_text . '  ' . $d['separator'] . '  ' : $d_text; $d_offers = array( 'countdown_enabled' => ! empty( $d['countdown_days'] ) ? 1 : 0, 'countdown_end' => ! empty( $d['countdown_days'] ) ? gmdate( 'Y-m-d\TH:i', current_time( 'timestamp' ) + (int) $d['countdown_days'] * 86400 ) : '', 'countdown_bg' => '#fde047', 'countdown_color' => '#111111', 'coupon_code' => $d['coupon_code'] ?? '' ); ?>
                                <label class="rishii-bar-design-card<?php echo ! empty( $design['blank'] ) ? ' rishii-bar-design-card--blank' : ''; ?>" data-category="<?php echo esc_attr( $design['category'] ); ?>">
                                    <?php if ( ! empty( $design['blank'] ) ) : ?>
                                        <span class="rishii-bar-design-blank"><span class="rishii-bar-design-plus">+</span></span>
                                    <?php else : ?>
                                    <div class="rishii-bar-preview<?php echo $d_scroll ? ' rishii-bar-preview--scroll' : ' rishii-bar-preview--static'; ?> rishii-bar-design-preview" style="background:<?php echo esc_attr( $d['bg_color'] ); ?>;color:<?php echo esc_attr( $d['text_color'] ); ?>;">
                                        <?php if ( '' !== trim( $d['label_text'] ) ) : ?>
                                            <span class="rishii-bar-preview-label" style="background:<?php echo esc_attr( $d['label_bg'] ); ?>;color:<?php echo esc_attr( $d['label_color'] ); ?>;"><?php echo esc_html( $d['label_text'] ); ?></span>
                                        <?php endif; ?>
                                        <span class="rishii-bar-preview-track"<?php echo $d_scroll ? ' style="animation-duration:' . absint( $d['speed'] ) . 's;"' : ''; ?>><?php echo esc_html( $d_display ); ?></span>
                                        <?php echo rishii_bar_offers_html( $d_offers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </div>
                                    <?php endif; ?>
                                    <span class="rishii-bar-design-title"><input type="radio" name="rishii_bar_design" value="<?php echo esc_attr( $design['id'] ); ?>" class="rishii-bar-design-radio" /> <strong><?php echo esc_html( $design['name'] ); ?></strong></span>
                                    <span class="description"><?php echo esc_html( $design['desc'] ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_enabled"><?php esc_html_e( 'Show offer bar', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="checkbox" id="rishii_enabled" name="<?php echo esc_attr( RISHII_OPTION ); ?>[enabled]" value="1" <?php checked( $s['enabled'], 1 ); ?> /> <?php esc_html_e( 'Enabled', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Show on', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <td>
                        <label><input type="radio" name="<?php echo esc_attr( RISHII_OPTION ); ?>[visibility]" value="all" <?php checked( $s['visibility'] ?? 'all', 'all' ); ?> /> <?php esc_html_e( 'All pages', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><input type="radio" name="<?php echo esc_attr( RISHII_OPTION ); ?>[visibility]" value="only" <?php checked( $s['visibility'] ?? 'all', 'only' ); ?> /> <?php esc_html_e( 'Only these pages', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><input type="radio" name="<?php echo esc_attr( RISHII_OPTION ); ?>[visibility]" value="except" <?php checked( $s['visibility'] ?? 'all', 'except' ); ?> /> <?php esc_html_e( 'All pages except these', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                        <div style="margin-top:8px;max-height:180px;overflow:auto;border:1px solid #dcdcde;padding:8px 12px;background:#fff;">
                            <?php
                            $selected_pages = ( isset( $s['pages'] ) && is_array( $s['pages'] ) ) ? array_map( 'absint', $s['pages'] ) : array();
                            $all_pages = function_exists( 'get_pages' ) ? get_pages( array( 'sort_column' => 'post_title' ) ) : array();
                            if ( empty( $all_pages ) ) {
                                esc_html_e( 'No pages yet — create a page first, then tick it here.', 'kumarrishikesh12-announcement-offer-bar-popup' );
                            } else {
                                foreach ( $all_pages as $page ) {
                                    echo '<label style="display:block;"><input type="checkbox" name="' . esc_attr( RISHII_OPTION ) . '[pages][]" value="' . esc_attr( $page->ID ) . '" ' . checked( in_array( (int) $page->ID, $selected_pages, true ), true, false ) . ' /> ' . esc_html( $page->post_title ) . '</label>';
                                }
                            }
                            ?>
                        </div>
                        <p class="description"><?php esc_html_e( 'Tick the pages above, then choose “Only these pages” to show the bar only there, or “All pages except these” to hide it there. The [kumarrishikesh12_offer_bar] shortcode always shows where you place it, regardless of this setting.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Display style', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <td>
                        <label><input type="radio" name="<?php echo esc_attr( RISHII_OPTION ); ?>[mode]" value="static" <?php checked( $s['mode'] ?? 'static', 'static' ); ?> /> <?php esc_html_e( 'Static, centred (yellow bar, text in the middle)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><input type="radio" name="<?php echo esc_attr( RISHII_OPTION ); ?>[mode]" value="scroll" <?php checked( $s['mode'] ?? 'static', 'scroll' ); ?> /> <?php esc_html_e( 'Scrolling (marquee — text moves left)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_messages"><?php esc_html_e( 'Offer text (one per line)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><textarea id="rishii_messages" name="<?php echo esc_attr( RISHII_OPTION ); ?>[messages]" rows="4" cols="70" class="large-text"><?php echo esc_textarea( $s['messages'] ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'Example: Flat 50% OFF — Limited Time Only', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_link_url"><?php esc_html_e( 'Link URL (when clicked)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="url" id="rishii_link_url" name="<?php echo esc_attr( RISHII_OPTION ); ?>[link_url]" value="<?php echo esc_attr( $s['link_url'] ); ?>" class="regular-text" placeholder="https://example.com/your-offer-page" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_link_text"><?php esc_html_e( 'Button text (optional)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="text" id="rishii_link_text" name="<?php echo esc_attr( RISHII_OPTION ); ?>[link_text]" value="<?php echo esc_attr( $s['link_text'] ); ?>" class="regular-text" placeholder="e.g. Shop Now / Read Now" />
                    <p class="description"><?php esc_html_e( 'Leave empty for no button — the whole bar stays clickable.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_bg_color"><?php esc_html_e( 'Background colour', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="color" id="rishii_bg_color" name="<?php echo esc_attr( RISHII_OPTION ); ?>[bg_color]" value="<?php echo esc_attr( $s['bg_color'] ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_text_color"><?php esc_html_e( 'Text colour', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="color" id="rishii_text_color" name="<?php echo esc_attr( RISHII_OPTION ); ?>[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_label_text"><?php esc_html_e( 'Fixed label (optional)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td>
                        <input type="text" id="rishii_label_text" name="<?php echo esc_attr( RISHII_OPTION ); ?>[label_text]" value="<?php echo esc_attr( $s['label_text'] ?? '' ); ?>" class="regular-text" placeholder="e.g. BLACK FRIDAY" />
                        <label><?php esc_html_e( 'Background', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="color" id="rishii_label_bg" name="<?php echo esc_attr( RISHII_OPTION ); ?>[label_bg]" value="<?php echo esc_attr( $s['label_bg'] ?? '#111111' ); ?>" /></label>
                        <label><?php esc_html_e( 'Text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="color" id="rishii_label_color" name="<?php echo esc_attr( RISHII_OPTION ); ?>[label_color]" value="<?php echo esc_attr( $s['label_color'] ?? '#ffffff' ); ?>" /></label>
                        <p class="description"><?php esc_html_e( 'A small badge on the left of the bar, like “BLACK FRIDAY”. In Scrolling mode it stays put while the text scrolls. Leave empty for no label.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_separator"><?php esc_html_e( 'Separator between messages', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td>
                        <select id="rishii_separator" name="<?php echo esc_attr( RISHII_OPTION ); ?>[separator]">
                            <?php foreach ( array( '✦' => '✦ Star', '•' => '• Dot', '★' => '★ Star (filled)', '|' => '| Line', '—' => '— Dash', '·' => '· Middle dot' ) as $sep_value => $sep_name ) : ?>
                                <option value="<?php echo esc_attr( $sep_value ); ?>" <?php selected( $s['separator'] ?? '✦', $sep_value ); ?>><?php echo esc_html( $sep_name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'The character shown between your offer lines in the bar.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_speed"><?php esc_html_e( 'Scroll speed (seconds per loop)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="number" id="rishii_speed" name="<?php echo esc_attr( RISHII_OPTION ); ?>[speed]" value="<?php echo esc_attr( $s['speed'] ); ?>" min="10" max="120" step="1" /> <span class="description"><?php esc_html_e( 'Lower = faster. Default is 10.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></span></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Countdown (optional)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <td>
                        <label><input type="checkbox" id="rishii_countdown_enabled" name="<?php echo esc_attr( RISHII_OPTION ); ?>[countdown_enabled]" value="1" <?php checked( $s['countdown_enabled'] ?? 0, 1 ); ?> /> <?php esc_html_e( 'Show a countdown on the bar', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><?php esc_html_e( 'Ends at', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="datetime-local" id="rishii_countdown_end" name="<?php echo esc_attr( RISHII_OPTION ); ?>[countdown_end]" value="<?php echo esc_attr( $s['countdown_end'] ); ?>" /></label>
                        <label><?php esc_html_e( 'Background', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="color" id="rishii_countdown_bg" name="<?php echo esc_attr( RISHII_OPTION ); ?>[countdown_bg]" value="<?php echo esc_attr( $s['countdown_bg'] ); ?>" /></label>
                        <label><?php esc_html_e( 'Text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="color" id="rishii_countdown_color" name="<?php echo esc_attr( RISHII_OPTION ); ?>[countdown_color]" value="<?php echo esc_attr( $s['countdown_color'] ); ?>" /></label>
                        <p class="description"><?php esc_html_e( 'Counts down to the end date — it hides itself once the offer ends.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_coupon_code"><?php esc_html_e( 'Coupon code (optional)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td>
                        <input type="text" id="rishii_coupon_code" name="<?php echo esc_attr( RISHII_OPTION ); ?>[coupon_code]" value="<?php echo esc_attr( $s['coupon_code'] ); ?>" class="regular-text" placeholder="WELCOME10" />
                        <p class="description"><?php esc_html_e( 'Shows the code on the bar with a Copy button.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Free shipping progress', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr( RISHII_OPTION ); ?>[fs_enabled]" value="1" <?php checked( $s['fs_enabled'] ?? 0, 1 ); ?> /> <?php esc_html_e( 'Show free-shipping progress in the bar (for eCommerce sites)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><?php esc_html_e( 'Free shipping over', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="number" name="<?php echo esc_attr( RISHII_OPTION ); ?>[fs_threshold]" value="<?php echo esc_attr( $s['fs_threshold'] ?? 999 ); ?>" min="1" max="100000" step="1" /> </label>
                        <label><?php esc_html_e( 'Currency', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?> <input type="text" name="<?php echo esc_attr( RISHII_OPTION ); ?>[fs_currency]" value="<?php echo esc_attr( $s['fs_currency'] ?? '₹' ); ?>" size="3" /></label>
                        <p class="description"><?php esc_html_e( 'Shows “You’re ₹500 away from FREE shipping” with a progress bar, using the visitor’s WooCommerce cart total. Needs WooCommerce — if it is not active, nothing extra shows. With page caching the total may stay cached until the cache clears.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Display options', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr( RISHII_OPTION ); ?>[sticky]" value="1" <?php checked( $s['sticky'], 1 ); ?> /> <?php esc_html_e( 'Keep bar visible at top while scrolling (sticky)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><input type="checkbox" name="<?php echo esc_attr( RISHII_OPTION ); ?>[show_close]" value="1" <?php checked( $s['show_close'], 1 ); ?> /> <?php esc_html_e( 'Show close (×) button', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                        <label><input type="checkbox" name="<?php echo esc_attr( RISHII_OPTION ); ?>[show_mobile]" value="1" <?php checked( $s['show_mobile'], 1 ); ?> /> <?php esc_html_e( 'Show on mobile', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <h2><?php esc_html_e( 'How to use', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></h2>
        <ol>
            <li><?php esc_html_e( 'Install and activate this plugin.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></li>
            <li><?php esc_html_e( 'Go to Offer Bar in the left sidebar, type your active offer, save.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></li>
            <li><?php esc_html_e( 'The bar appears at the very top of the pages you choose below, above the header. Untick “Show offer bar” to hide it when the offer ends — no need to deactivate.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></li>
            <li><?php esc_html_e( 'If your theme does not show it, add the shortcode [kumarrishikesh12_offer_bar] at the top of your header template.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></li>
        </ol>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * "Schedule" tab: start / end date & time for the bar and the popup.
 * Saved via admin-post (not options.php) so it only touches the
 * three schedule keys and never resets the other bar settings.
 */
function rishii_schedule_tab() {
    $schedules = rishii_get_schedules();
    $templates = rishii_popup_templates();
    $saved_designs = rishii_get_custom_templates();
    $saved_templates = rishii_get_saved_templates();
    $popup_settings = rishii_get_popup_settings();
    $edit_id = isset( $_GET['edit_schedule'] ) ? sanitize_key( wp_unslash( $_GET['edit_schedule'] ) ) : '';
    $editing = ( '' !== $edit_id && isset( $schedules[ $edit_id ] ) ) ? $schedules[ $edit_id ] : null;
    $now = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
    ?>
    <p><?php esc_html_e( 'Create offers with a start and end date/time. The popup for the offer that is live right now shows on the site — when it ends, it disappears and the next scheduled offer goes live automatically.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <p><?php esc_html_e( 'The header offer bar is separate from schedules: it keeps showing with its own settings from the Header Offer Bar Text tab, whatever the schedules say. Only the popup is driven by the Schedule tab.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Schedule saved.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Schedule deleted.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['duplicated'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Schedule duplicated — set the new dates and save.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php $toggled = isset( $_GET['toggled'] ) ? sanitize_key( wp_unslash( $_GET['toggled'] ) ) : ''; ?>
    <?php if ( in_array( $toggled, array( 'hold', 'deactivate', 'activate' ), true ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php
            if ( 'hold' === $toggled ) {
                esc_html_e( 'Schedule put on hold — it will not go live.', 'kumarrishikesh12-announcement-offer-bar-popup' );
            } elseif ( 'deactivate' === $toggled ) {
                esc_html_e( 'Schedule deactivated.', 'kumarrishikesh12-announcement-offer-bar-popup' );
            } else {
                esc_html_e( 'Schedule activated.', 'kumarrishikesh12-announcement-offer-bar-popup' );
            }
        ?></p></div>
    <?php endif; ?>
    <p><strong><?php esc_html_e( 'Current site time:', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></strong> <?php echo esc_html( function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' ) ); ?></p>
    <h2><?php echo $editing ? esc_html__( 'Edit Schedule', 'kumarrishikesh12-announcement-offer-bar-popup' ) : esc_html__( 'Add New Schedule', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></h2>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="rishii_save_schedule" />
        <input type="hidden" name="schedule_id" value="<?php echo esc_attr( $editing['id'] ?? '' ); ?>" />
        <?php wp_nonce_field( 'rishii_save_schedule' ); ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="rishii_schedule_name"><?php esc_html_e( 'Offer name', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_schedule_name" name="schedule_name" value="<?php echo esc_attr( $editing['name'] ?? '' ); ?>" class="regular-text" placeholder="e.g. Diwali Offer" required /></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Enabled', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td><label><input type="checkbox" name="schedule_enabled" value="1" <?php checked( $editing['enabled'] ?? 1, 1 ); ?> /> <?php esc_html_e( 'This schedule is active', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_schedule_template"><?php esc_html_e( 'Template', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td>
                    <select id="rishii_schedule_template" name="schedule_template">
                        <?php
                        $current_template = $editing['template'] ?? '';
                        if ( '' === $current_template ) {
                            $first_saved = ! empty( $saved_templates ) ? 'st:' . array_key_first( $saved_templates ) : '';
                            $first_design = ! empty( $saved_designs ) ? 'cus:' . array_key_first( $saved_designs ) : '';
                            $current_template = '' !== $first_saved ? $first_saved : $first_design;
                        }
                        ?>
                        <?php if ( ! empty( $saved_templates ) ) : ?>
                            <optgroup label="<?php esc_attr_e( 'Saved popup templates', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>">
                                <?php foreach ( $saved_templates as $snap ) : ?>
                                    <option value="st:<?php echo esc_attr( $snap['id'] ); ?>" <?php selected( $current_template, 'st:' . $snap['id'] ); ?>><?php echo esc_html( $snap['name'] ?? '' ); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if ( ! empty( $saved_designs ) ) : ?>
                            <optgroup label="<?php esc_attr_e( 'My saved custom designs', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>">
                                <?php foreach ( $saved_designs as $design ) : ?>
                                    <option value="cus:<?php echo esc_attr( $design['id'] ); ?>" <?php selected( $current_template, 'cus:' . $design['id'] ); ?>><?php echo esc_html( $design['name'] ?? '' ); ?> (<?php esc_html_e( 'Image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>)</option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if ( empty( $saved_templates ) && empty( $saved_designs ) ) : ?>
                            <option value="" disabled><?php esc_html_e( 'No saved templates yet — save one on the Popup Templates or Custom Popup / Banner tab first.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></option>
                        <?php endif; ?>
                        <?php
                        // An older schedule may still use a pre-built template.
                        // Keep it as a selected option so editing it does not lose the value.
                        if ( '' !== $current_template && 0 !== strpos( $current_template, 'st:' ) && 0 !== strpos( $current_template, 'cus:' ) ) :
                            $old_tpl_id = $current_template;
                            if ( 0 === strpos( $old_tpl_id, 'tpl:' ) ) { $old_tpl_id = substr( $old_tpl_id, 4 ); }
                        ?>
                            <option value="<?php echo esc_attr( $current_template ); ?>" selected><?php echo esc_html( $templates[ $old_tpl_id ]['name'] ?? $old_tpl_id ); ?> (<?php esc_html_e( 'pre-built', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>)</option>
                        <?php endif; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Pick one of your saved templates — a saved popup template from the Popup Templates tab, or one of your saved custom designs from the Custom Popup / Banner tab. To make a new one, save it on those tabs first.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_schedule_start"><?php esc_html_e( 'Start (date & time)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="datetime-local" id="rishii_schedule_start" name="schedule_start" value="<?php echo esc_attr( $editing['start'] ?? '' ); ?>" />
                <p class="description"><?php esc_html_e( 'Leave empty to start immediately.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_schedule_end"><?php esc_html_e( 'End (date & time)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="datetime-local" id="rishii_schedule_end" name="schedule_end" value="<?php echo esc_attr( $editing['end'] ?? '' ); ?>" />
                <p class="description"><?php esc_html_e( 'When the end passes, this offer disappears and the next scheduled offer goes live. The popup countdown counts down to the end of the current occurrence (for a repeating offer, today’s end time).', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Repeat', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td>
                    <label><input type="radio" name="schedule_recur_mode" value=""<?php checked( $editing['recur_mode'] ?? '', '' ); ?> /> <?php esc_html_e( 'Do not repeat — one time only', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                    <label><input type="radio" name="schedule_recur_mode" value="every"<?php checked( $editing['recur_mode'] ?? '', 'every' ); ?> /> <?php esc_html_e( 'Every week', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                    <label><input type="radio" name="schedule_recur_mode" value="alternate"<?php checked( $editing['recur_mode'] ?? '', 'alternate' ); ?> /> <?php esc_html_e( 'Alternate weeks (every other week)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                    <p class="description"><?php esc_html_e( 'The offer repeats on the days below, between the start and end dates, at the same time each day (start time to end time).', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_schedule_recur_days"><?php esc_html_e( 'Repeat days', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td>
                    <select id="rishii_schedule_recur_days" name="schedule_recur_days[]" multiple size="7">
                        <?php $recur_days = $editing['recur_days'] ?? array(); ?>
                        <?php foreach ( rishii_recur_weekdays() as $num => $label ) : ?>
                            <option value="<?php echo esc_attr( $num ); ?>" <?php echo in_array( $num, (array) $recur_days ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e( 'Only used when the offer repeats. Hold Ctrl (Cmd on Mac) to pick more than one day. If you pick no days, the offer repeats on the start date’s weekday.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                </td>
            </tr>
        </table>
        <?php submit_button( $editing ? __( 'Update Schedule', 'kumarrishikesh12-announcement-offer-bar-popup' ) : __( 'Add Schedule', 'kumarrishikesh12-announcement-offer-bar-popup' ) ); ?>
        <?php if ( $editing ) : ?>
            <p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule' ) ); ?>"><?php esc_html_e( 'Cancel editing — add a new schedule instead', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a></p>
        <?php endif; ?>
    </form>
    <h2><?php esc_html_e( 'All Schedules', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></h2>
    <?php if ( empty( $schedules ) ) : ?>
        <p><?php esc_html_e( 'No schedules yet. Add your first offer above — no popup shows on the site until a scheduled offer is live. The header offer bar is separate and keeps working with its own settings from the Header Offer Bar Text tab.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <?php else : ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Offer', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <th><?php esc_html_e( 'Template / Banner', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <th><?php esc_html_e( 'Start', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <th><?php esc_html_e( 'End', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <th><?php esc_html_e( 'Current Status', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <th><?php esc_html_e( 'Activate / Deactivate Offer', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $schedules as $sch ) : ?>
                    <?php $status = rishii_schedule_status( $sch, $now ); ?>
                    <tr>
                        <td><strong><?php echo esc_html( $sch['name'] ?? '' ); ?></strong><?php $recur_label = rishii_schedule_recur_label( $sch ); if ( '' !== $recur_label ) : ?><br /><span class="description"><?php echo esc_html( $recur_label ); ?></span><?php endif; ?></td>
                        <td>
                            <?php if ( 'image' === ( $sch['type'] ?? 'template' ) ) : ?>
                                <?php esc_html_e( 'Banner image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
                                <?php if ( ! empty( $sch['image_url'] ) ) : ?><br /><img src="<?php echo esc_url( $sch['image_url'] ); ?>" alt="" style="max-width:120px;height:auto;margin-top:6px;" /><?php endif; ?>
                            <?php elseif ( 0 === strpos( (string) ( $sch['template'] ?? '' ), 'cus:' ) ) : ?>
                                <?php $dname = $saved_designs[ substr( (string) $sch['template'], 4 ) ]['name'] ?? ''; ?>
                                <?php if ( '' !== $dname ) : ?>
                                    <?php echo esc_html( $dname ); ?> <span class="description"><?php esc_html_e( '(saved custom design)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></span>
                                <?php else : ?>
                                    <?php esc_html_e( 'Deleted custom design', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
                                <?php endif; ?>
                            <?php elseif ( 0 === strpos( (string) ( $sch['template'] ?? '' ), 'st:' ) ) : ?>
                                <?php $tname = $saved_templates[ substr( (string) $sch['template'], 3 ) ]['name'] ?? ''; ?>
                                <?php if ( '' !== $tname ) : ?>
                                    <?php echo esc_html( $tname ); ?> <span class="description"><?php esc_html_e( '(saved template)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></span>
                                <?php else : ?>
                                    <?php esc_html_e( 'Deleted saved template', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
                                <?php endif; ?>
                            <?php else : ?>
                                <?php $tpl_id = (string) ( $sch['template'] ?? 'diwali-gold' ); if ( 0 === strpos( $tpl_id, 'tpl:' ) ) { $tpl_id = substr( $tpl_id, 4 ); } echo esc_html( $templates[ $tpl_id ]['name'] ?? $tpl_id ); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( ! empty( $sch['start'] ) ? str_replace( 'T', ' ', $sch['start'] ) : '—' ); ?></td>
                        <td><?php echo esc_html( ! empty( $sch['end'] ) ? str_replace( 'T', ' ', $sch['end'] ) : '—' ); ?></td>
                        <td><span style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;<?php echo esc_attr( rishii_schedule_status_style( $status ) ); ?>"><?php echo esc_html( rishii_schedule_status_label( $status ) ); ?></span></td>
                        <td>
                            <?php if ( 'active' === $status ) : ?>
                                <a class="button" style="background:#dc3232;border-color:#dc3232;color:#fff;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_toggle_schedule&id=' . $sch['id'] . '&do=deactivate' ), 'rishii_toggle_schedule' ) ); ?>"><?php esc_html_e( 'Deactivate', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <?php elseif ( 'scheduled' === $status ) : ?>
                                <a class="button" style="background:#ffb900;border-color:#ffb900;color:#000;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_toggle_schedule&id=' . $sch['id'] . '&do=hold' ), 'rishii_toggle_schedule' ) ); ?>"><?php esc_html_e( 'Hold', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <?php elseif ( 'ended' === $status ) : ?>
                                <a class="button" style="background:#6c7781;border-color:#6c7781;color:#fff;" href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule&edit_schedule=' . $sch['id'] ) ); ?>"><?php esc_html_e( 'Reactivate', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <?php else : ?>
                                <a class="button" style="background:#46b450;border-color:#46b450;color:#fff;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_toggle_schedule&id=' . $sch['id'] . '&do=activate' ), 'rishii_toggle_schedule' ) ); ?>"><?php esc_html_e( 'Activate', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule&edit_schedule=' . $sch['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_duplicate_schedule&id=' . $sch['id'] ), 'rishii_duplicate_schedule' ) ); ?>"><?php esc_html_e( 'Duplicate', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_delete_schedule&id=' . $sch['id'] ), 'rishii_delete_schedule' ) ); ?>" onclick="return confirm('Delete this schedule?');"><?php esc_html_e( 'Delete', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <button type="button" class="button rishii-preview-schedule-btn" data-schedule="<?php echo esc_attr( $sch['id'] ); ?>"><?php esc_html_e( 'Preview', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php foreach ( $schedules as $sch ) : ?>
            <?php $parts = rishii_schedule_popup_parts( $sch, $popup_settings ); ?>
            <div class="rishii-schedule-preview-data" data-schedule="<?php echo esc_attr( $sch['id'] ); ?>" data-width-desktop="<?php echo esc_attr( $parts['image_widths'][0] ?? 480 ); ?>" data-width-mobile="<?php echo esc_attr( $parts['image_widths'][1] ?? 320 ); ?>" style="display:none;">
                <div class="rishii-schedule-preview-html"><?php echo $parts['inner']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered popup HTML, same as the front end. ?></div>
            </div>
        <?php endforeach; ?>
        <div id="rishii-schedule-preview" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:100000;align-items:center;justify-content:center;">
            <div id="rishii-schedule-preview-box" style="position:relative;background:#fff;border-radius:16px;max-width:480px;width:90%;max-height:90vh;overflow:auto;">
                <button type="button" id="rishii-schedule-preview-close" style="position:absolute;top:8px;right:12px;background:transparent;border:0;font-size:24px;cursor:pointer;z-index:2;">&times;</button>
                <div id="rishii-schedule-preview-body"></div>
            </div>
        </div>
    <?php endif; ?>
    <p class="description"><?php esc_html_e( 'Note: with page caching (WP Rocket), a cached page can keep showing an offer after its end time until the cache clears — clear the cache when an offer ends.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <?php
}

/**
 * Settings link on the Plugins page.
 */
function rishii_plugin_action_links( $links ) {
    $links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup' ) ) . '">' . esc_html__( 'Settings', 'kumarrishikesh12-announcement-offer-bar-popup' ) . '</a>';
    return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'rishii_plugin_action_links' );
