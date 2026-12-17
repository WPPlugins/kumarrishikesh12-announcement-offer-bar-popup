<?php
/**
 * Popup Offer Banner + Custom Popup / Banner.
 * Pre-built templates and banner-image popups, shown only by a live schedule.
 * Loaded from kumarrishikesh12-announcement-offer-bar-popup.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'RISHII_POPUP_OPTION', 'rishii_popup_settings' );
define( 'RISHII_CUSTOM_TEMPLATES_OPTION', 'rishii_custom_templates' );
define( 'RISHII_SCHEDULES_OPTION', 'rishii_schedules' );
define( 'RISHII_SAVED_TEMPLATES_OPTION', 'rishii_saved_templates' );

/**
 * Scheduled offers. Each schedule is one offer with its own template
 * or banner image, start and end date/time, and an enabled flag.
 * When one ends, the next scheduled offer goes live automatically.
 */
function rishii_get_schedules() {
    $saved = get_option( RISHII_SCHEDULES_OPTION, array() );
    return is_array( $saved ) ? $saved : array();
}

/**
 * Weekday names for the recurring-schedule days picker.
 * Keys are PHP date('w') numbers: 0 = Sunday … 6 = Saturday,
 * listed Monday first.
 */
function rishii_recur_weekdays() {
    return array(
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        0 => 'Sunday',
    );
}

/**
 * The selected repeat days, as sorted date('w') numbers 0–6.
 */
function rishii_schedule_recur_days( $schedule ) {
    $days = $schedule['recur_days'] ?? array();
    if ( ! is_array( $days ) ) {
        return array();
    }
    $clean = array();
    foreach ( $days as $d ) {
        if ( ! is_numeric( $d ) ) {
            continue;
        }
        $d = (int) $d;
        if ( $d >= 0 && $d <= 6 ) {
            $clean[ $d ] = $d;
        }
    }
    sort( $clean );
    return $clean;
}

/**
 * Clean the repeat-days picker value: weekday numbers 0–6, unique, sorted.
 * Non-numeric values are dropped (a plain (int) cast would turn them
 * into 0, i.e. Sunday).
 */
function rishii_sanitize_recur_days( $raw ) {
    if ( ! is_array( $raw ) ) {
        return array();
    }
    $clean = array();
    foreach ( $raw as $d ) {
        if ( ! is_numeric( $d ) ) {
            continue;
        }
        $d = (int) $d;
        if ( $d >= 0 && $d <= 6 ) {
            $clean[ $d ] = $d;
        }
    }
    sort( $clean );
    return $clean;
}

/**
 * Short label for a schedule's repeat setting, e.g.
 * "Repeats every week: Fri" or "Repeats alternate weeks: Mon, Wed".
 * Empty for a one-time offer.
 */
function rishii_schedule_recur_label( $schedule ) {
    $mode = $schedule['recur_mode'] ?? '';
    if ( 'every' !== $mode && 'alternate' !== $mode ) {
        return '';
    }
    $days = rishii_schedule_recur_days( $schedule );
    if ( empty( $days ) ) {
        return '';
    }
    $short = array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' );
    $picked = array();
    foreach ( $days as $d ) {
        $picked[] = $short[ (int) $d ];
    }
    $label = ( 'every' === $mode ) ? 'Repeats every week: ' : 'Repeats alternate weeks: ';
    return $label . implode( ', ', $picked );
}

/**
 * End of the next occurrence of a schedule, as a "Y-m-d\TH:i" string.
 * For a one-time offer this is just the schedule end. For a repeating
 * offer it is the end of the occurrence that is running now (or the
 * next one coming up), so the popup countdown counts down to today's
 * end time, not to the end of the whole repeat period.
 * Returns '' when there is no coming occurrence.
 */
function rishii_schedule_occurrence_end( $schedule, $now = null ) {
    if ( null === $now ) {
        $now = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
    }
    $end = (string) ( $schedule['end'] ?? '' );
    $mode = $schedule['recur_mode'] ?? '';
    if ( 'every' !== $mode && 'alternate' !== $mode ) {
        return $end;
    }
    $days = rishii_schedule_recur_days( $schedule );
    $start_ts = ! empty( $schedule['start'] ) ? strtotime( (string) $schedule['start'] ) : false;
    $end_ts = '' !== $end ? strtotime( $end ) : false;
    if ( empty( $days ) || false === $start_ts || false === $end_ts ) {
        return $end;
    }
    $start_time = gmdate( 'H:i', $start_ts );
    $end_time = gmdate( 'H:i', $end_ts );
    if ( $end_time <= $start_time ) {
        return $end;
    }
    // Walk day by day from today (or the period start, whichever is
    // later) to the period end, looking for the first occurrence
    // whose end has not passed yet.
    $day = max( strtotime( gmdate( 'Y-m-d', $now ) ), strtotime( gmdate( 'Y-m-d', $start_ts ) ) );
    $last_day = strtotime( gmdate( 'Y-m-d', $end_ts ) );
    $start_monday = strtotime( 'monday this week', $start_ts );
    while ( $day <= $last_day ) {
        $weekday = (int) gmdate( 'w', $day );
        if ( in_array( $weekday, $days, true ) ) {
            if ( 'alternate' === $mode ) {
                $monday = strtotime( 'monday this week', $day );
                $weeks = (int) round( ( $monday - $start_monday ) / 604800 );
                if ( 1 === $weeks % 2 ) {
                    $day = strtotime( '+1 day', $day );
                    continue;
                }
            }
            $occ_end = strtotime( gmdate( 'Y-m-d', $day ) . ' ' . $end_time );
            if ( $occ_end && $occ_end >= $now ) {
                return gmdate( 'Y-m-d\TH:i', $occ_end );
            }
        }
        $day = strtotime( '+1 day', $day );
    }
    return '';
}

function rishii_schedule_status( $schedule, $now = null ) {
    if ( empty( $schedule['enabled'] ) ) {
        return 'disabled';
    }
    if ( null === $now ) {
        $now = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
    }
    $mode = $schedule['recur_mode'] ?? '';
    if ( ( 'every' === $mode || 'alternate' === $mode ) && ! empty( $schedule['start'] ) && ! empty( $schedule['end'] ) ) {
        $days = rishii_schedule_recur_days( $schedule );
        $start_ts = strtotime( (string) $schedule['start'] );
        $end_ts = strtotime( (string) $schedule['end'] );
        $start_time = $start_ts ? gmdate( 'H:i', $start_ts ) : '';
        $end_time = $end_ts ? gmdate( 'H:i', $end_ts ) : '';
        if ( ! empty( $days ) && $start_ts && $end_ts && $end_time > $start_time ) {
            if ( $now < $start_ts ) {
                return 'scheduled';
            }
            if ( $now > $end_ts ) {
                return 'ended';
            }
            // Inside the period: live only during an occurrence window.
            $today = gmdate( 'Y-m-d', $now );
            $weekday = (int) gmdate( 'w', $now );
            if ( in_array( $weekday, $days, true ) ) {
                $ok_week = true;
                if ( 'alternate' === $mode ) {
                    $start_monday = strtotime( 'monday this week', $start_ts );
                    $monday = strtotime( 'monday this week', $now );
                    $weeks = (int) round( ( $monday - $start_monday ) / 604800 );
                    $ok_week = ( 0 === $weeks % 2 );
                }
                if ( $ok_week ) {
                    $win_start = strtotime( $today . ' ' . $start_time );
                    $win_end = strtotime( $today . ' ' . $end_time );
                    if ( $win_start && $win_end && $now >= $win_start && $now <= $win_end ) {
                        return 'active';
                    }
                }
            }
            // No live window right now: ended if no occurrence is left,
            // otherwise scheduled for the next one.
            return '' === rishii_schedule_occurrence_end( $schedule, $now ) ? 'ended' : 'scheduled';
        }
    }
    if ( ! empty( $schedule['start'] ) ) {
        $start = strtotime( (string) $schedule['start'] );
        if ( $start && $now < $start ) {
            return 'scheduled';
        }
    }
    if ( ! empty( $schedule['end'] ) ) {
        $end = strtotime( (string) $schedule['end'] );
        if ( $end && $now > $end ) {
            return 'ended';
        }
    }
    return 'active';
}

function rishii_schedule_status_label( $status ) {
    $labels = array(
        'active'    => 'Active',
        'scheduled' => 'Scheduled',
        'ended'     => 'Ended',
        'disabled'  => 'Disabled',
    );
    return $labels[ $status ] ?? $status;
}

/**
 * Button-style pill colours for the Current Status column.
 * Active limegreen, Scheduled skyblue, Ended lightgrey, Disabled grey.
 */
function rishii_schedule_status_style( $status ) {
    $styles = array(
        'active'    => 'background:#32cd32;color:#111111;',
        'scheduled' => 'background:#87ceeb;color:#111111;',
        'ended'     => 'background:#d3d3d3;color:#333333;',
        'disabled'  => 'background:#6c7781;color:#ffffff;',
    );
    return $styles[ $status ] ?? '';
}

/**
 * A saved code design has its own countdown end baked into its HTML
 * (data-countdown-end="..."). When a schedule is live, the schedule's
 * end is the countdown end — rewrite the baked-in value so the timer
 * counts down to the offer's actual end, not the design's old date.
 */
function rishii_get_active_schedule( $now = null ) {
    $schedules = rishii_get_schedules();
    if ( empty( $schedules ) ) {
        return null;
    }
    if ( null === $now ) {
        $now = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
    }
    uasort( $schedules, function ( $a, $b ) {
        return strcmp( (string) ( $a['start'] ?? '' ), (string) ( $b['start'] ?? '' ) );
    } );
    foreach ( $schedules as $schedule ) {
        if ( 'active' === rishii_schedule_status( $schedule, $now ) ) {
            return $schedule;
        }
    }
    return null;
}

function rishii_get_custom_templates() {
    $saved = get_option( RISHII_CUSTOM_TEMPLATES_OPTION, array() );
    if ( ! is_array( $saved ) ) {
        return array();
    }
    // Since v3.0.0 only banner-image designs exist. A saved code design
    // (from before the WordPress.org review) is ignored here — it is
    // never listed, rendered or exported, and it is dropped the next
    // time the designs are saved.
    $out = array();
    foreach ( $saved as $id => $design ) {
        if ( is_array( $design ) && 'image' === ( $design['type'] ?? '' ) ) {
            $out[ $id ] = $design;
        }
    }
    return $out;
}

function rishii_add_custom_template( $name, $p ) {
    $templates = rishii_get_custom_templates();
    $id = 'ct_' . time() . '_' . wp_rand( 100, 999 );
    $templates[ $id ] = array(
        'id' => $id,
        'name' => sanitize_text_field( $name ),
        'type' => 'image',
        'image_url' => $p['image_url'] ?? '',
        'image_link' => $p['image_link'] ?? '',
        'image_alt' => $p['image_alt'] ?? '',
        'image_width_desktop' => isset( $p['image_width_desktop'] ) ? max( 200, min( 1000, absint( $p['image_width_desktop'] ) ) ) : 480,
        'image_width_mobile' => isset( $p['image_width_mobile'] ) ? max( 200, min( 800, absint( $p['image_width_mobile'] ) ) ) : 320,
        'banner_title' => $p['banner_title'] ?? '',
        'banner_text' => $p['banner_text'] ?? '',
        'banner_coupon' => $p['banner_coupon'] ?? '',
        'banner_foot' => $p['banner_foot'] ?? '',
        'created' => current_time( 'mysql' ),
    );
    update_option( RISHII_CUSTOM_TEMPLATES_OPTION, $templates );
    return $id;
}

function rishii_get_saved_templates() {
    $saved = get_option( RISHII_SAVED_TEMPLATES_OPTION, array() );
    return is_array( $saved ) ? $saved : array();
}

/**
 * Save a customized popup template (from the Popup Templates tab).
 * $p is the full popup settings array. When $editing_id names an
 * existing saved template it is updated; otherwise a template with
 * the same name is updated, or a new one is created.
 */
function rishii_save_saved_template( $name, $p, $editing_id = '' ) {
    $templates = rishii_get_saved_templates();
    $name = sanitize_text_field( $name );
    $id = '';
    if ( '' !== $editing_id && isset( $templates[ $editing_id ] ) ) {
        $id = $editing_id;
    } else {
        foreach ( $templates as $tid => $tpl ) {
            if ( isset( $tpl['name'] ) && $tpl['name'] === $name ) {
                $id = $tid;
                break;
            }
        }
    }
    if ( '' === $id ) {
        do {
            $id = 'st_' . time() . '_' . wp_rand( 100, 999 );
        } while ( isset( $templates[ $id ] ) );
    }
    $now = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );
    $templates[ $id ] = array(
        'id' => $id,
        'name' => $name,
        'template' => $p['template'] ?? 'diwali-gold',
        'badge' => $p['badge'] ?? '',
        'foot' => $p['foot'] ?? '',
        'title' => $p['title'] ?? '',
        'text' => $p['text'] ?? '',
        'button_text' => $p['button_text'] ?? '',
        'button_url' => $p['button_url'] ?? '',
        'countdown_enabled' => ! empty( $p['countdown_enabled'] ) ? 1 : 0,
        'countdown_end' => $p['countdown_end'] ?? '',
        'coupon_code' => $p['coupon_code'] ?? '',
        'delay' => isset( $p['delay'] ) ? max( 0, min( 30, absint( $p['delay'] ) ) ) : 3,
        'frequency' => $p['frequency'] ?? 'session',
        'popup_show_mobile' => ! empty( $p['popup_show_mobile'] ) ? 1 : 0,
        'created' => $templates[ $id ]['created'] ?? $now,
        'updated' => $now,
    );
    update_option( RISHII_SAVED_TEMPLATES_OPTION, $templates );
    update_option( 'rishii_saved_template_notice', $name );
    return $id;
}

function rishii_delete_saved_template_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_delete_saved_template' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $templates = rishii_get_saved_templates();
    if ( '' !== $id && isset( $templates[ $id ] ) ) {
        unset( $templates[ $id ] );
        update_option( RISHII_SAVED_TEMPLATES_OPTION, $templates );
    }
    wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=popup&deleted=1' ) );
    exit;
}
add_action( 'admin_post_rishii_delete_saved_template', 'rishii_delete_saved_template_action' );

function rishii_duplicate_saved_template_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_duplicate_saved_template' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $templates = rishii_get_saved_templates();
    $new_id = '';
    if ( '' !== $id && isset( $templates[ $id ] ) ) {
        do {
            $new_id = 'st_' . time() . '_' . wp_rand( 100, 999 );
        } while ( isset( $templates[ $new_id ] ) );
        $copy = $templates[ $id ];
        $copy['id'] = $new_id;
        $copy['name'] = ( $copy['name'] ?? 'Untitled' ) . ' (copy)';
        $copy['created'] = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );
        $copy['updated'] = $copy['created'];
        $templates[ $new_id ] = $copy;
        update_option( RISHII_SAVED_TEMPLATES_OPTION, $templates );
    }
    if ( '' !== $new_id ) {
        wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=popup&edit_saved=' . $new_id . '&duplicated=1' ) );
    } else {
        wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=popup' ) );
    }
    exit;
}
add_action( 'admin_post_rishii_duplicate_saved_template', 'rishii_duplicate_saved_template_action' );

function rishii_delete_custom_template_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_delete_custom_template' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $templates = rishii_get_custom_templates();
    if ( '' !== $id && isset( $templates[ $id ] ) ) {
        unset( $templates[ $id ] );
        update_option( RISHII_CUSTOM_TEMPLATES_OPTION, $templates );
    }
    wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=custom&deleted=1' ) );
    exit;
}
add_action( 'admin_post_rishii_delete_custom_template', 'rishii_delete_custom_template_action' );

function rishii_duplicate_custom_template_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_duplicate_custom_template' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $templates = rishii_get_custom_templates();
    $new_id = '';
    if ( '' !== $id && isset( $templates[ $id ] ) ) {
        do {
            $new_id = 'ct_' . time() . '_' . wp_rand( 100, 999 );
        } while ( isset( $templates[ $new_id ] ) );
        $copy = $templates[ $id ];
        $copy['id'] = $new_id;
        $copy['name'] = ( $copy['name'] ?? 'Untitled' ) . ' (copy)';
        $copy['created'] = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );
        $templates[ $new_id ] = $copy;
        update_option( RISHII_CUSTOM_TEMPLATES_OPTION, $templates );
    }
    if ( '' !== $new_id ) {
        wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=custom&edit_design=' . $new_id . '&duplicated=1' ) );
    } else {
        wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=custom' ) );
    }
    exit;
}
add_action( 'admin_post_rishii_duplicate_custom_template', 'rishii_duplicate_custom_template_action' );

/**
 * Add or edit one scheduled offer (Schedule tab form).
 */
function rishii_save_schedule_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_save_schedule' );
    $schedules = rishii_get_schedules();
    $id = isset( $_POST['schedule_id'] ) ? sanitize_key( wp_unslash( $_POST['schedule_id'] ) ) : '';
    if ( '' === $id || ! isset( $schedules[ $id ] ) ) {
        // New schedule: generate an id that does not already exist.
        do {
            $id = 'sch_' . time() . '_' . wp_rand( 100, 999 );
        } while ( isset( $schedules[ $id ] ) );
    }
    // Offer type is always "Offer template" now — the Banner image
    // type was removed from the Schedule tab. (Old Banner image
    // schedules keep showing their image until they are edited.)
    $type = 'template';
    $start = isset( $_POST['schedule_start'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_start'] ) ) : '';
    $end = isset( $_POST['schedule_end'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_end'] ) ) : '';
    // Template dropdown value: "st:<template-id>" for a saved popup
    // template (Popup Templates tab), "cus:<design-id>" for a saved
    // custom design (Custom Popup tab). "tpl:<id>" / plain ids are only
    // kept for schedules made before the dropdown changed.
    // A saved template carries its own title / text / button / coupon;
    // a pre-built one takes them from the Popup Templates tab.
    $template_value = isset( $_POST['schedule_template'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_template'] ) ) : 'tpl:diwali-gold';
    $templates = rishii_popup_templates();
    if ( 0 === strpos( $template_value, 'st:' ) ) {
        $saved = rishii_get_saved_templates();
        if ( ! isset( $saved[ substr( $template_value, 3 ) ] ) ) {
            $template_value = 'tpl:diwali-gold';
        }
    } elseif ( 0 === strpos( $template_value, 'cus:' ) ) {
        $designs = rishii_get_custom_templates();
        $design_id = substr( $template_value, 4 );
        if ( ! isset( $designs[ $design_id ] ) ) {
            $template_value = 'tpl:diwali-gold';
        }
    } elseif ( 0 === strpos( $template_value, 'tpl:' ) ) {
        if ( ! isset( $templates[ substr( $template_value, 4 ) ] ) ) {
            $template_value = 'tpl:diwali-gold';
        }
    } elseif ( isset( $templates[ $template_value ] ) ) {
        $template_value = 'tpl:' . $template_value;
    } else {
        $template_value = 'tpl:diwali-gold';
    }
    // Repeat: "every" (every week) or "alternate" (every other week)
    // on the picked weekdays, between the start and end dates, at the
    // same time each day. No days picked means the start date's weekday.
    $recur_mode = '';
    $recur_mode_raw = isset( $_POST['schedule_recur_mode'] ) ? sanitize_key( wp_unslash( $_POST['schedule_recur_mode'] ) ) : '';
    if ( in_array( $recur_mode_raw, array( 'every', 'alternate' ), true ) ) {
        $recur_mode = $recur_mode_raw;
    }
    $recur_days = rishii_sanitize_recur_days( isset( $_POST['schedule_recur_days'] ) && is_array( $_POST['schedule_recur_days'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['schedule_recur_days'] ) ) : array() );
    if ( '' !== $recur_mode && empty( $recur_days ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $start ) ) {
        $recur_days = array( (int) gmdate( 'w', strtotime( $start ) ) );
    }
    $schedules[ $id ] = array(
        'id' => $id,
        'name' => isset( $_POST['schedule_name'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_name'] ) ) : '',
        'enabled' => ! empty( $_POST['schedule_enabled'] ) ? 1 : 0,
        'type' => $type,
        'template' => $template_value,
        'image_url' => isset( $_POST['schedule_image_url'] ) ? esc_url_raw( sanitize_text_field( wp_unslash( $_POST['schedule_image_url'] ) ) ) : '',
        'image_link' => isset( $_POST['schedule_image_link'] ) ? esc_url_raw( sanitize_text_field( wp_unslash( $_POST['schedule_image_link'] ) ) ) : '',
        'image_alt' => isset( $_POST['schedule_image_alt'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_image_alt'] ) ) : '',
        'image_width_desktop' => isset( $_POST['schedule_image_width_desktop'] ) ? max( 200, min( 1000, absint( $_POST['schedule_image_width_desktop'] ) ) ) : 480,
        'image_width_mobile' => isset( $_POST['schedule_image_width_mobile'] ) ? max( 200, min( 800, absint( $_POST['schedule_image_width_mobile'] ) ) ) : 320,
        'start' => preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $start ) ? $start : '',
        'end' => preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $end ) ? $end : '',
        'recur_mode' => $recur_mode,
        'recur_days' => $recur_days,
        'created' => $schedules[ $id ]['created'] ?? ( function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' ) ),
    );
    if ( '' === $schedules[ $id ]['name'] ) {
        $schedules[ $id ]['name'] = 'Untitled Offer';
    }
    update_option( RISHII_SCHEDULES_OPTION, $schedules );
    wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule&saved=1' ) );
    exit;
}
add_action( 'admin_post_rishii_save_schedule', 'rishii_save_schedule_action' );

function rishii_delete_schedule_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_delete_schedule' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $schedules = rishii_get_schedules();
    if ( '' !== $id && isset( $schedules[ $id ] ) ) {
        unset( $schedules[ $id ] );
        update_option( RISHII_SCHEDULES_OPTION, $schedules );
    }
    wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule&deleted=1' ) );
    exit;
}
add_action( 'admin_post_rishii_delete_schedule', 'rishii_delete_schedule_action' );

function rishii_toggle_schedule_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_toggle_schedule' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
    $schedules = rishii_get_schedules();
    $done = '';
    if ( '' !== $id && isset( $schedules[ $id ] ) && in_array( $do, array( 'hold', 'deactivate', 'activate' ), true ) ) {
        // Hold and Deactivate both switch the offer off so it never goes
        // live; Activate switches it back on.
        $schedules[ $id ]['enabled'] = ( 'activate' === $do ) ? 1 : 0;
        update_option( RISHII_SCHEDULES_OPTION, $schedules );
        $done = $do;
    }
    $url = admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule' );
    if ( '' !== $done ) {
        $url .= '&toggled=' . $done;
    }
    wp_safe_redirect( $url );
    exit;
}
add_action( 'admin_post_rishii_toggle_schedule', 'rishii_toggle_schedule_action' );

function rishii_duplicate_schedule_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_duplicate_schedule' );
    $id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
    $schedules = rishii_get_schedules();
    $new_id = '';
    if ( '' !== $id && isset( $schedules[ $id ] ) ) {
        do {
            $new_id = 'sch_' . time() . '_' . wp_rand( 100, 999 );
        } while ( isset( $schedules[ $new_id ] ) );
        $copy = $schedules[ $id ];
        $copy['id'] = $new_id;
        $copy['name'] = ( $copy['name'] ?? 'Untitled Offer' ) . ' (copy)';
        $copy['created'] = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );
        $schedules[ $new_id ] = $copy;
        update_option( RISHII_SCHEDULES_OPTION, $schedules );
    }
    if ( '' !== $new_id ) {
        wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule&edit_schedule=' . $new_id . '&duplicated=1' ) );
    } else {
        wp_safe_redirect( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=schedule' ) );
    }
    exit;
}
add_action( 'admin_post_rishii_duplicate_schedule', 'rishii_duplicate_schedule_action' );

/**
 * Export all saved designs as a JSON file download.
 */
function rishii_export_custom_templates_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_export_custom_templates' );
    $templates = rishii_get_custom_templates();
    $filename = 'kumarrishikesh12-announcement-offer-bar-popup-designs-' . gmdate( 'Y-m-d' ) . '.json';
    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=' . $filename );
    echo wp_json_encode( array_values( $templates ), JSON_PRETTY_PRINT );
    exit;
}
add_action( 'admin_post_rishii_export_custom_templates', 'rishii_export_custom_templates_action' );

/**
 * Import saved designs from a JSON file (exported from this plugin).
 * Each imported design gets a new id, so it never overwrites existing ones.
 */
function rishii_import_custom_templates_action() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do this.', 'kumarrishikesh12-announcement-offer-bar-popup' ) );
    }
    check_admin_referer( 'rishii_import_custom_templates' );
    $redirect = admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=custom' );
    if ( empty( $_FILES['rishii_import_file'] ) || ! empty( $_FILES['rishii_import_file']['error'] ) ) {
        wp_safe_redirect( $redirect . '&import_error=1' );
        exit;
    }
    $file = $_FILES['rishii_import_file'];
    $ext = strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
    if ( 'json' !== $ext || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
        wp_safe_redirect( $redirect . '&import_error=1' );
        exit;
    }
    $data = json_decode( (string) file_get_contents( (string) $file['tmp_name'] ), true );
    if ( ! is_array( $data ) ) {
        wp_safe_redirect( $redirect . '&import_error=1' );
        exit;
    }
    $templates = rishii_get_custom_templates();
    $imported = 0;
    foreach ( $data as $design ) {
        // Only banner-image designs are imported (v3.0.0). A code
        // design in the file is skipped — no HTML, CSS or JavaScript
        // from an import is ever stored.
        if ( ! is_array( $design ) || empty( $design['name'] ) || 'image' !== ( $design['type'] ?? '' ) ) {
            continue;
        }
        $id = 'ct_' . time() . '_' . wp_rand( 100, 999 );
        while ( isset( $templates[ $id ] ) ) {
            $id = 'ct_' . time() . '_' . wp_rand( 100, 999 );
        }
        $templates[ $id ] = array(
            'id' => $id,
            'name' => sanitize_text_field( $design['name'] ),
            'type' => 'image',
            'image_url' => esc_url_raw( (string) ( $design['image_url'] ?? '' ) ),
            'image_link' => esc_url_raw( (string) ( $design['image_link'] ?? '' ) ),
            'image_alt' => sanitize_text_field( (string) ( $design['image_alt'] ?? '' ) ),
            'image_width_desktop' => isset( $design['image_width_desktop'] ) ? max( 200, min( 1000, absint( $design['image_width_desktop'] ) ) ) : 480,
            'image_width_mobile' => isset( $design['image_width_mobile'] ) ? max( 200, min( 800, absint( $design['image_width_mobile'] ) ) ) : 320,
            'created' => function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' ),
        );
        $imported++;
    }
    if ( $imported > 0 ) {
        update_option( RISHII_CUSTOM_TEMPLATES_OPTION, $templates );
    }
    wp_safe_redirect( $redirect . '&imported=' . $imported );
    exit;
}
add_action( 'admin_post_rishii_import_custom_templates', 'rishii_import_custom_templates_action' );

function rishii_popup_defaults() {
    return array(
        'enabled'        => 0,
        'template'       => 'diwali-gold',
        'template_name'  => '',
        'badge'          => '',
        'foot'           => '',
        'title'          => 'Special Offer!',
        'text'           => 'Flat 50% OFF on all products — Limited Time Only!',
        'button_text'    => 'Shop Now',
        'button_url'     => '',
        'delay'          => 3,
        'frequency'      => 'session',
        'countdown_enabled' => 0,
        'countdown_end'  => '',
        'coupon_code'    => '',
        'popup_show_mobile' => 1,
        'custom_show_mobile' => 1,
        // No custom code any more (v3.0.0): the WordPress.org review
        // does not allow plugins to save arbitrary HTML, CSS or
        // JavaScript. The Custom tab is banner images only now.
        'image_url'      => '',
        'image_link'     => '',
        'image_alt'      => 'Offer banner',
        'image_width_desktop' => 480,
        'image_width_mobile'  => 320,
        'banner_title'   => '',
        'banner_text'    => '',
        'banner_coupon'  => '',
        'banner_foot'    => '',
    );
}

function rishii_get_popup_settings() {
    $saved = get_option( RISHII_POPUP_OPTION, array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    $defaults = rishii_popup_defaults();
    $settings = wp_parse_args( $saved, $defaults );
    // Strip any custom code saved before v3.0.0, so it can never be
    // rendered or edited again.
    unset( $settings['custom_type'], $settings['custom_html'], $settings['custom_css'], $settings['custom_js'] );
    return $settings;
}

function rishii_popup_templates() {
    return array(
        'diwali-gold'   => array( 'name' => 'Festival Gold', 'desc' => 'Warm gold on dark — Diwali & festival season sale', 'badge' => '🪔 Festival Sale', 'foot' => 'Celebrate the season — offer ends soon' ),
        'flash-sale'    => array( 'name' => 'Mega Flash Sale', 'desc' => 'Bold red — big discounts, limited time', 'badge' => '⚡ Flash Sale', 'foot' => 'Hurry — ends soon, while stocks last' ),
        'minimal'       => array( 'name' => 'Clean Offer', 'desc' => 'Crisp white — professional everyday offer', 'badge' => '✦ Limited Offer', 'foot' => 'Valid for a limited time only' ),
        'elegant'       => array( 'name' => 'Luxury Black & Gold', 'desc' => 'Premium black & gold — luxury & festive sale', 'badge' => '👑 Luxury Sale', 'foot' => 'Exclusive offer — members save more' ),
        'festive-green' => array( 'name' => 'Christmas Sale', 'desc' => 'Festive green & gold — Christmas & New Year sale', 'badge' => '🎄 Christmas Sale', 'foot' => "Season's greetings — offer ends soon" ),
        'black-friday'  => array( 'name' => 'Black Friday', 'desc' => 'Bold black & yellow — the biggest sale of the year', 'badge' => '🖤 Black Friday', 'foot' => 'Biggest sale of the year — ends soon' ),
        'new-year'      => array( 'name' => 'New Year Sale', 'desc' => 'Deep navy & gold — New Year celebrations', 'badge' => '🎆 New Year Sale', 'foot' => 'Start the year with savings' ),
        'valentines-day' => array( 'name' => "Valentine's Day", 'desc' => 'Romantic pink & red — Valentine’s Day offer', 'badge' => '💝 Valentine’s Day', 'foot' => 'Spread the love — limited time only' ),
        'eid'           => array( 'name' => 'Eid Sale', 'desc' => 'Emerald & gold — Eid celebrations', 'badge' => '🌙 Eid Sale', 'foot' => 'Eid Mubarak — celebrate with savings' ),
        'rakhi'         => array( 'name' => 'Rakhi Special', 'desc' => 'Warm orange & maroon — Raksha Bandhan offer', 'badge' => '🎀 Rakhi Special', 'foot' => 'Celebrate the bond — limited time offer' ),
        'independence-day' => array( 'name' => 'Independence Day', 'desc' => 'Saffron & green — 15th August special', 'badge' => '🇮🇳 Independence Day', 'foot' => 'Celebrate freedom — 15th August special' ),
        'chhath-pooja' => array( 'name' => 'Chhath Pooja Special', 'desc' => 'Sunrise orange & gold — Chhath Pooja offer', 'badge' => '🌅 Chhath Pooja', 'foot' => 'Celebrate the sun — offer ends soon' ),
    );
}

/**
 * Countdown timer + coupon code HTML for the popup.
 * Shown when enabled in the Popup Templates tab.
 */
function rishii_popup_countdown_html( $p ) {
    if ( empty( $p['countdown_enabled'] ) || empty( $p['countdown_end'] ) ) {
        return '';
    }
    return '<div class="rishii-popup-countdown" data-countdown-end="' . esc_attr( $p['countdown_end'] ) . '"><span class="rishii-popup-countdown-label">' . esc_html__( 'Offer ends in', 'kumarrishikesh12-announcement-offer-bar-popup' ) . '</span> <span class="rishii-popup-countdown-time">&hellip;</span></div>';
}

function rishii_popup_coupon_html( $p ) {
    return rishii_popup_coupon_code_html( $p['coupon_code'] ?? '' );
}

function rishii_popup_extras_html( $p ) {
    return rishii_popup_countdown_html( $p ) . rishii_popup_coupon_html( $p );
}

/**
 * Countdown / coupon extras for a custom popup, without duplicating
 * what the custom HTML already shows. A banner image has neither, so
 * it always gets both below the image; a code design that already
 * shows its own countdown or coupon (e.g. the template code) gets
 * only the missing one, so the coupon never appears twice.
 */
function rishii_popup_extras_for_custom( $inner, $p ) {
    $extras = '';
    if ( false === strpos( $inner, 'rishii-popup-countdown' ) ) {
        $extras .= rishii_popup_countdown_html( $p );
    }
    if ( false === strpos( $inner, 'rishii-popup-coupon' ) ) {
        $extras .= rishii_popup_coupon_html( $p );
    }
    return '' === $extras ? '' : '<div class="rishii-popup-extras">' . $extras . '</div>';
}

function rishii_popup_coupon_code_html( $code ) {
    $code = trim( (string) $code );
    if ( '' === $code ) {
        return '';
    }
    return '<div class="rishii-popup-coupon"><span class="rishii-popup-coupon-code">' . esc_html( $code ) . '</span><button type="button" class="rishii-popup-coupon-copy">' . esc_html__( 'Copy', 'kumarrishikesh12-announcement-offer-bar-popup' ) . '</button></div>';
}

/**
 * Banner image popup content: title, text, image, countdown, coupon,
 * footer — the template look, with the banner image in place of the
 * Shop Now button. The coupon comes from the banner's own field, or
 * falls back to the live coupon so existing banners keep showing it.
 */
function rishii_banner_popup_html( $p, $image_html ) {
    $html = '';
    if ( '' !== trim( (string) ( $p['banner_title'] ?? '' ) ) ) {
        $html .= '<h2 class="rishii-popup-title">' . esc_html( trim( (string) $p['banner_title'] ) ) . '</h2>';
    }
    if ( '' !== trim( (string) ( $p['banner_text'] ?? '' ) ) ) {
        $html .= '<p class="rishii-popup-text">' . esc_html( trim( (string) $p['banner_text'] ) ) . '</p>';
    }
    $html .= '<div class="rishii-popup-banner-image">' . $image_html . '</div>';
    $html .= rishii_popup_countdown_html( $p );
    $coupon = trim( (string) ( $p['banner_coupon'] ?? '' ) );
    if ( '' === $coupon ) {
        $coupon = trim( (string) ( $p['coupon_code'] ?? '' ) );
    }
    $html .= rishii_popup_coupon_code_html( $coupon );
    if ( '' !== trim( (string) ( $p['banner_foot'] ?? '' ) ) ) {
        $html .= '<p class="rishii-popup-foot">' . esc_html( trim( (string) $p['banner_foot'] ) ) . '</p>';
    }
    return '<div class="rishii-popup-banner">' . $html . '</div>';
}

/**
 * Inner card HTML for one pre-built template, using the saved
 * title / text / button. Shared by the front-end popup and the
 * admin live preview, so the preview is exactly what visitors see.
 */
function rishii_popup_template_inner( $template_id, $p ) {
    $templates = rishii_popup_templates();
    if ( ! isset( $templates[ $template_id ] ) ) {
        $template_id = 'diwali-gold';
    }
    $badge       = esc_html( '' !== trim( (string) ( $p['badge'] ?? '' ) ) ? $p['badge'] : ( $templates[ $template_id ]['badge'] ?? '' ) );
    $foot        = esc_html( '' !== trim( (string) ( $p['foot'] ?? '' ) ) ? $p['foot'] : ( $templates[ $template_id ]['foot'] ?? '' ) );
    $title       = esc_html( $p['title'] ?? '' );
    $text        = esc_html( $p['text'] ?? '' );
    $button_text = esc_html( $p['button_text'] ?? '' );
    $button_url  = ! empty( $p['button_url'] ) ? esc_url( $p['button_url'] ) : '#';
    $html  = '<div class="rishii-popup-card rishii-popup--' . esc_attr( $template_id ) . '">';
    if ( '' !== $badge ) {
        $html .= '<span class="rishii-popup-badge">' . $badge . '</span>';
    }
    $html .= '<h2 class="rishii-popup-title">' . $title . '</h2>';
    $html .= '<p class="rishii-popup-text">' . $text . '</p>';
    if ( '' !== $button_text ) {
        $html .= '<a class="rishii-popup-btn" href="' . $button_url . '">' . $button_text . ' &rarr;</a>';
    }
    $html .= rishii_popup_extras_html( $p );
    if ( '' !== $foot ) {
        $html .= '<p class="rishii-popup-foot">' . $foot . '</p>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Does the popup respect the Offer Bar "Show on" page setting?
 * (Independent of whether the top bar itself is enabled.)
 */
function rishii_popup_page_allowed() {
    $s = rishii_get_settings();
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

function rishii_popup_should_show() {
    $schedules = rishii_get_schedules();
    if ( ! empty( $schedules ) ) {
        // Scheduled offers: the popup shows only while one is live.
        // When it ends, the popup disappears until the next one starts.
        return null !== rishii_get_active_schedule() && rishii_popup_page_allowed();
    }
    // No schedules at all: the popup never shows. The Popup Templates
    // and Custom tabs only create and save templates — only a live
    // scheduled offer puts a popup on the site.
    return false;
}

/**
 * Full popup HTML for the front end. Only a live scheduled offer shows
 * a popup — the Popup Templates and Custom tabs only create and save
 * templates, they never display anything on the site themselves.
 */
/**
 * Build the popup content for one schedule, for the front end and for
 * the Schedule tab preview. The schedule's end date is also the
 * countdown end, so the timer counts down to it. Returns the inner
 * HTML, custom CSS/JS, whether it is a custom popup, the mobile
 * setting and the image widths (for image popups).
 */
function rishii_schedule_popup_parts( $schedule, $p ) {
    $parts = array(
        'inner' => '',
        'is_custom' => false,
        'show_mobile' => $p['popup_show_mobile'] ?? 1,
        'image_widths' => null,
    );
    // A scheduled offer is live: it drives the popup. Its end date
    // is also the countdown end, so the timer counts down to it.
    // Title / text / button come from the Popup Templates tab
    // (pre-built template) or from the saved custom design itself.
    // For a repeating offer the countdown end is the end of the
    // occurrence running now (today's end time), not the end of the
    // whole repeat period.
    $sp = $p;
    $sp['countdown_end'] = rishii_schedule_occurrence_end( $schedule );
    $sp['countdown_enabled'] = '' !== $sp['countdown_end'] ? 1 : 0;
    if ( 'image' === ( $schedule['type'] ?? 'template' ) && ! empty( $schedule['image_url'] ) ) {
        $img = '<img class="rishii-popup-image" src="' . esc_url( $schedule['image_url'] ) . '" alt="' . esc_attr( $schedule['image_alt'] ?? 'Offer banner' ) . '" />';
        $parts['inner'] = ! empty( $schedule['image_link'] ) ? '<a href="' . esc_url( $schedule['image_link'] ) . '">' . $img . '</a>' : $img;
        $parts['is_custom'] = true;
        $parts['show_mobile'] = $p['custom_show_mobile'] ?? 1;
        $parts['image_widths'] = array(
            isset( $schedule['image_width_desktop'] ) ? max( 200, min( 1000, absint( $schedule['image_width_desktop'] ) ) ) : 480,
            isset( $schedule['image_width_mobile'] ) ? max( 200, min( 800, absint( $schedule['image_width_mobile'] ) ) ) : 320,
        );
        $parts['inner'] .= rishii_popup_extras_for_custom( $parts['inner'], $sp );
    } elseif ( 0 === strpos( (string) ( $schedule['template'] ?? '' ), 'cus:' ) ) {
        // Saved custom design from the Custom Popup tab.
        $designs = rishii_get_custom_templates();
        $design = $designs[ substr( (string) $schedule['template'], 4 ) ] ?? null;
        if ( null !== $design ) {
            $parts['is_custom'] = true;
            $parts['show_mobile'] = $p['custom_show_mobile'] ?? 1;
            if ( 'image' === ( $design['type'] ?? 'code' ) && ! empty( $design['image_url'] ) ) {
                $img = '<img class="rishii-popup-image" src="' . esc_url( $design['image_url'] ) . '" alt="' . esc_attr( $design['image_alt'] ?? 'Offer banner' ) . '" />';
                $img_html = ! empty( $design['image_link'] ) ? '<a href="' . esc_url( $design['image_link'] ) . '">' . $img . '</a>' : $img;
                $bp = $sp;
                $bp['banner_title'] = $design['banner_title'] ?? '';
                $bp['banner_text'] = $design['banner_text'] ?? '';
                $bp['banner_coupon'] = $design['banner_coupon'] ?? '';
                $bp['banner_foot'] = $design['banner_foot'] ?? '';
                $parts['inner'] = rishii_banner_popup_html( $bp, $img_html );
                $parts['image_widths'] = array(
                    isset( $design['image_width_desktop'] ) ? max( 200, min( 1000, absint( $design['image_width_desktop'] ) ) ) : 480,
                    isset( $design['image_width_mobile'] ) ? max( 200, min( 800, absint( $design['image_width_mobile'] ) ) ) : 320,
                );
            }
            // A saved code design can no longer exist (v3.0.0): the
            // designs list only holds banner images, so there is no
            // code branch here any more. If the design is somehow not
            // an image, the popup stays empty.
            $parts['inner'] .= rishii_popup_extras_for_custom( $parts['inner'], $sp );
        }
    } elseif ( 0 === strpos( (string) ( $schedule['template'] ?? '' ), 'st:' ) ) {
        // Saved popup template from the Popup Templates tab.
        // Its own title / text / button / coupon are used; the
        // schedule end still becomes the countdown end.
        $saved = rishii_get_saved_templates();
        $snap = $saved[ substr( (string) $schedule['template'], 3 ) ] ?? null;
        if ( null !== $snap ) {
            $sp = array_merge( $p, $snap );
            $sp['countdown_end'] = rishii_schedule_occurrence_end( $schedule );
            $sp['countdown_enabled'] = '' !== $sp['countdown_end'] ? 1 : 0;
            $parts['inner'] = rishii_popup_template_inner( $snap['template'] ?? 'diwali-gold', $sp );
        }
    } else {
        // Pre-built template. "tpl:<id>" or a plain old id.
        $tpl_id = (string) ( $schedule['template'] ?? 'diwali-gold' );
        if ( 0 === strpos( $tpl_id, 'tpl:' ) ) {
            $tpl_id = substr( $tpl_id, 4 );
        }
        $parts['inner'] = rishii_popup_template_inner( $tpl_id, $sp );
    }
    return $parts;
}

function rishii_render_popup() {
    if ( ! rishii_popup_should_show() ) {
        return '';
    }
    $p = rishii_get_popup_settings();
    $delay = max( 0, min( 30, absint( $p['delay'] ?? 3 ) ) );
    $frequency = in_array( $p['frequency'] ?? 'session', array( 'session', 'always', 'daily', 'snooze10' ), true ) ? $p['frequency'] : 'session';

    $inner = '';
    $show_mobile = $p['popup_show_mobile'] ?? 1;
    $image_widths = null;

    $active = rishii_get_active_schedule();
    if ( null !== $active ) {
        $parts = rishii_schedule_popup_parts( $active, $p );
        $inner = $parts['inner'];
        $show_mobile = $parts['show_mobile'];
        $image_widths = $parts['image_widths'];
    }
    if ( '' === $inner ) {
        return '';
    }

    $hide_mobile_class = empty( $show_mobile ) ? ' rishii-popup--hide-mobile' : '';
    // Banner widths are CSS variables on the box (popup.css reads
    // them with var(), falling back to 480 px / 480 px). No <style>
    // tag is printed — the review requires enqueued styles only.
    $box_style = '';
    if ( null !== $image_widths ) {
        $box_style = ' style="--rishii-popup-img-w:' . absint( $image_widths[0] ) . 'px;--rishii-popup-img-w-m:' . absint( $image_widths[1] ) . 'px;"';
    }
    $out = '';
    $out .= '<div class="rishii-popup-overlay' . esc_attr( $hide_mobile_class ) . '" data-delay="' . esc_attr( $delay ) . '" data-frequency="' . esc_attr( $frequency ) . '" role="dialog" aria-modal="true" aria-label="Offer popup" style="display:none;">';
    $out .= '<div class="rishii-popup-box"' . $box_style . '>';
    $out .= '<button type="button" class="rishii-popup-close" aria-label="Close popup">&times;</button>';
    $out .= $inner;
    $out .= '</div></div>';
    return $out;
}

function rishii_output_popup() {
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rishii_render_popup() escapes its own output.
    echo rishii_render_popup();
}
add_action( 'wp_footer', 'rishii_output_popup' );

function rishii_popup_enqueue_assets() {
    if ( ! rishii_popup_should_show() ) {
        return;
    }
    wp_enqueue_style( 'rishii-popup', RISHII_PLUGIN_URL . 'assets/css/popup.css', array(), RISHII_VERSION );
    wp_enqueue_script( 'rishii-popup', RISHII_PLUGIN_URL . 'assets/js/popup.js', array(), RISHII_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'rishii_popup_enqueue_assets' );

/* ---------- Admin: settings, tabs, preview ---------- */

function rishii_register_popup_settings() {
    register_setting( 'rishii_popup_group', RISHII_POPUP_OPTION, 'rishii_sanitize_popup_settings' );
}
add_action( 'admin_init', 'rishii_register_popup_settings' );

function rishii_sanitize_popup_settings( $input ) {
    $existing = rishii_get_popup_settings();
    $out = $existing;
    if ( ! is_array( $input ) ) {
        return $out;
    }
    $form = isset( $input['form'] ) ? sanitize_key( wp_unslash( $input['form'] ) ) : 'template';
    if ( 'custom' === $form ) {
        // Banner images only since v3.0.0 — no custom code is accepted
        // any more (the review does not allow arbitrary HTML/CSS/JS).
        // Any custom_* fields in the request are ignored.
        if ( isset( $input['image_url'] ) ) {
            $out['image_url'] = esc_url_raw( trim( wp_unslash( $input['image_url'] ) ) );
        }
        if ( isset( $input['image_link'] ) ) {
            $out['image_link'] = esc_url_raw( trim( wp_unslash( $input['image_link'] ) ) );
        }
        if ( isset( $input['image_alt'] ) ) {
            $out['image_alt'] = sanitize_text_field( wp_unslash( $input['image_alt'] ) );
        }
        if ( isset( $input['image_width_desktop'] ) ) {
            $out['image_width_desktop'] = max( 200, min( 1000, absint( $input['image_width_desktop'] ) ) );
        }
        if ( isset( $input['image_width_mobile'] ) ) {
            $out['image_width_mobile'] = max( 200, min( 800, absint( $input['image_width_mobile'] ) ) );
        }
        if ( isset( $input['banner_title'] ) ) {
            $out['banner_title'] = sanitize_text_field( wp_unslash( $input['banner_title'] ) );
        }
        if ( isset( $input['banner_text'] ) ) {
            $out['banner_text'] = sanitize_text_field( wp_unslash( $input['banner_text'] ) );
        }
        if ( isset( $input['banner_coupon'] ) ) {
            $out['banner_coupon'] = sanitize_text_field( wp_unslash( $input['banner_coupon'] ) );
        }
        if ( isset( $input['banner_foot'] ) ) {
            $out['banner_foot'] = sanitize_text_field( wp_unslash( $input['banner_foot'] ) );
        }
        $out['custom_show_mobile'] = ! empty( $input['custom_show_mobile'] ) ? 1 : 0;
        $editing_id = isset( $input['editing_design_id'] ) ? sanitize_key( wp_unslash( $input['editing_design_id'] ) ) : '';
        if ( '' !== $editing_id ) {
            // Edit mode: overwrite the SAME saved design (same name).
            $saved_templates = rishii_get_custom_templates();
            if ( isset( $saved_templates[ $editing_id ] ) ) {
                $saved_templates[ $editing_id ]['type'] = 'image';
                $saved_templates[ $editing_id ]['image_url'] = $out['image_url'] ?? '';
                $saved_templates[ $editing_id ]['image_link'] = $out['image_link'] ?? '';
                $saved_templates[ $editing_id ]['image_alt'] = $out['image_alt'] ?? '';
                $saved_templates[ $editing_id ]['image_width_desktop'] = $out['image_width_desktop'] ?? 480;
                $saved_templates[ $editing_id ]['image_width_mobile'] = $out['image_width_mobile'] ?? 320;
                $saved_templates[ $editing_id ]['banner_title'] = $out['banner_title'] ?? '';
                $saved_templates[ $editing_id ]['banner_text'] = $out['banner_text'] ?? '';
                $saved_templates[ $editing_id ]['banner_coupon'] = $out['banner_coupon'] ?? '';
                $saved_templates[ $editing_id ]['banner_foot'] = $out['banner_foot'] ?? '';
                if ( function_exists( 'current_time' ) ) {
                    $saved_templates[ $editing_id ]['updated'] = current_time( 'mysql' );
                }
                update_option( RISHII_CUSTOM_TEMPLATES_OPTION, $saved_templates );
            }
        } elseif ( ! empty( $input['save_as_name'] ) ) {
            rishii_add_custom_template( sanitize_text_field( wp_unslash( $input['save_as_name'] ) ), $out );
        }
        if ( ! empty( $input['save_template'] ) ) {
            if ( '' !== $editing_id && isset( $saved_templates[ $editing_id ] ) ) {
                update_option( 'rishii_custom_template_notice', $saved_templates[ $editing_id ]['name'] ?? '' );
            } elseif ( '' === trim( (string) ( $input['save_as_name'] ?? '' ) ) ) {
                update_option( 'rishii_custom_template_notice', 'name_required' );
            } else {
                update_option( 'rishii_custom_template_notice', sanitize_text_field( wp_unslash( $input['save_as_name'] ) ) );
            }
        }
    } else {
        if ( isset( $input['enabled'] ) ) {
            $out['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;
        }
        $templates = rishii_popup_templates();
        $out['template']      = ( isset( $input['template'] ) && isset( $templates[ $input['template'] ] ) ) ? $input['template'] : 'diwali-gold';
        if ( isset( $input['badge'] ) ) {
            $out['badge'] = sanitize_text_field( wp_unslash( $input['badge'] ) );
        }
        if ( isset( $input['foot'] ) ) {
            $out['foot'] = sanitize_text_field( wp_unslash( $input['foot'] ) );
        }
        if ( isset( $input['title'] ) ) {
            $out['title'] = sanitize_text_field( wp_unslash( $input['title'] ) );
        }
        if ( isset( $input['text'] ) ) {
            $out['text'] = sanitize_textarea_field( wp_unslash( $input['text'] ) );
        }
        if ( isset( $input['button_text'] ) ) {
            $out['button_text'] = sanitize_text_field( wp_unslash( $input['button_text'] ) );
        }
        if ( isset( $input['button_url'] ) ) {
            $out['button_url'] = esc_url_raw( trim( wp_unslash( $input['button_url'] ) ) );
        }
        $out['delay']         = isset( $input['delay'] ) ? max( 0, min( 30, absint( $input['delay'] ) ) ) : 3;
        $out['frequency']     = ( isset( $input['frequency'] ) && in_array( $input['frequency'], array( 'session', 'always', 'daily', 'snooze10' ), true ) ) ? $input['frequency'] : 'session';
        $out['countdown_enabled'] = ! empty( $input['countdown_enabled'] ) ? 1 : 0;
        if ( isset( $input['countdown_end'] ) ) {
            $end = trim( wp_unslash( $input['countdown_end'] ) );
            $out['countdown_end'] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $end ) ? $end : '';
        }
        if ( isset( $input['coupon_code'] ) ) {
            $out['coupon_code'] = sanitize_text_field( wp_unslash( $input['coupon_code'] ) );
        }
            $out['popup_show_mobile'] = ! empty( $input['popup_show_mobile'] ) ? 1 : 0;
        if ( isset( $input['template_name'] ) ) {
            $out['template_name'] = sanitize_text_field( wp_unslash( $input['template_name'] ) );
        }
        if ( '' !== trim( (string) ( $out['template_name'] ?? '' ) ) ) {
            $editing_id = isset( $input['editing_saved_id'] ) ? sanitize_key( wp_unslash( $input['editing_saved_id'] ) ) : '';
            rishii_save_saved_template( $out['template_name'], $out, $editing_id );
            // Reset the Template Name box after saving (new or update).
            $out['template_name'] = '';
        }
    }
    return $out;
}

function rishii_admin_popup_assets( $hook ) {
    if ( ! isset( $_GET['page'] ) || 'kumarrishikesh12-announcement-offer-bar-popup' !== $_GET['page'] ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style( 'rishii-popup', RISHII_PLUGIN_URL . 'assets/css/popup.css', array(), RISHII_VERSION );
    wp_enqueue_script( 'rishii-admin-popup', RISHII_PLUGIN_URL . 'assets/js/admin-popup.js', array( 'jquery' ), RISHII_VERSION, true );
    // Bar designs data for the offer tab. The review requires inline
    // JavaScript to go through wp_add_inline_script, not a <script>
    // tag, so the data rides on the admin script handle (printed
    // before it, so admin-popup.js can read rishiiBarDesigns).
    $bar_designs = rishii_bar_designs();
    $designs_js = array();
    foreach ( $bar_designs as $d ) {
        $designs_js[ $d['id'] ] = $d['settings'];
    }
    wp_add_inline_script( 'rishii-admin-popup', 'var rishiiBarDesigns = ' . wp_json_encode( $designs_js ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'rishii_admin_popup_assets' );

/**
 * "Popup Templates" tab: pick a pre-built template, edit it, preview it.
 */
function rishii_popup_tab() {
    $p = rishii_get_popup_settings();
    $templates = rishii_popup_templates();
    $editing_saved_id = '';
    if ( isset( $_GET['edit_saved'] ) ) {
        $saved_templates = rishii_get_saved_templates();
        $edit_id = sanitize_key( wp_unslash( $_GET['edit_saved'] ) );
        if ( isset( $saved_templates[ $edit_id ] ) ) {
            $st = $saved_templates[ $edit_id ];
            $editing_saved_id = $edit_id;
            foreach ( array( 'template', 'badge', 'foot', 'title', 'text', 'button_text', 'button_url', 'countdown_enabled', 'countdown_end', 'coupon_code', 'delay', 'frequency', 'popup_show_mobile' ) as $k ) {
                if ( isset( $st[ $k ] ) ) {
                    $p[ $k ] = $st[ $k ];
                }
            }
            $p['template_name'] = $st['name'] ?? '';
        }
    }
    if ( '' === $editing_saved_id ) {
        // Default templates always reset on refresh: start with empty
        // Badge and Footer boxes so every template shows its original
        // badge and footer, and Festival Gold selected. Nothing is saved
        // until Save Template is clicked.
        $p['badge'] = '';
        $p['foot'] = '';
        $p['template'] = 'diwali-gold';
    }
    ?>
    <p class="rishii-popup-intro"><?php esc_html_e( 'Pick a ready-made popup template, edit the text and button, and save it as a template — then pick it in a Schedule to show it on the site.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <?php $saved_notice = get_option( 'rishii_saved_template_notice', '' ); if ( '' !== $saved_notice ) : delete_option( 'rishii_saved_template_notice' ); ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php
            /* translators: %s: template name. */
            printf( esc_html__( 'Template “%s” saved below.', 'kumarrishikesh12-announcement-offer-bar-popup' ), esc_html( $saved_notice ) );
        ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php esc_html_e( 'Saved template deleted.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['duplicated'] ) ) : ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php esc_html_e( 'Template duplicated — edit it above and save.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <form method="post" action="options.php">
        <?php settings_fields( 'rishii_popup_group' ); ?>
        <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=popup' ) ); ?>" />
        <input type="hidden" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[form]" value="template" />
        <input type="hidden" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[editing_saved_id]" value="<?php echo esc_attr( $editing_saved_id ); ?>" />
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Template', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td>
                    <div class="rishii-template-grid">
                        <?php foreach ( $templates as $id => $tpl ) : ?>
                            <label class="rishii-template-card<?php echo ( $p['template'] ?? 'diwali-gold' ) === $id ? ' rishii-template-selected' : ''; ?>" data-default-badge="<?php echo esc_attr( $tpl['badge'] ?? '' ); ?>" data-default-foot="<?php echo esc_attr( $tpl['foot'] ?? '' ); ?>">
                                <input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[template]" value="<?php echo esc_attr( $id ); ?>" <?php checked( $p['template'] ?? 'diwali-gold', $id ); ?> class="rishii-template-radio" />
                                <strong><?php echo esc_html( $tpl['name'] ); ?></strong><br />
                                <span class="description"><?php echo esc_html( $tpl['desc'] ); ?></span>
                                <div class="rishii-template-mini"><?php echo rishii_popup_template_inner( $id, $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                            </label>
                        <?php endforeach; ?>
                        <span class="rishii-template-card rishii-template-create rishii-template-locked" title="<?php esc_attr_e( 'Coming soon', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>">
                            <span class="rishii-template-create-plus">&#128272;</span>
                            <strong><?php esc_html_e( 'Create Your Custom Template', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></strong><br />
                            <span class="description"><?php esc_html_e( 'Make your own popup with code or a banner image.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></span><br />
                            <span class="description"><?php esc_html_e( 'Coming soon', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></span>
                        </span>
                    </div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_badge"><?php esc_html_e( 'Badge text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_popup_badge" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[badge]" value="<?php echo esc_attr( $p['badge'] ?? '' ); ?>" class="regular-text" placeholder="e.g. 🪔 Festival Sale" />
                <p class="description"><?php esc_html_e( 'The small pill at the top of the popup. Leave empty to use the selected template’s own badge text.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_title"><?php esc_html_e( 'Popup title', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_popup_title" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[title]" value="<?php echo esc_attr( $p['title'] ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_text"><?php esc_html_e( 'Popup text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><textarea id="rishii_popup_text" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[text]" rows="3" cols="70" class="large-text"><?php echo esc_textarea( $p['text'] ); ?></textarea></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_button_text"><?php esc_html_e( 'Button text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_popup_button_text" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[button_text]" value="<?php echo esc_attr( $p['button_text'] ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_button_url"><?php esc_html_e( 'Button link', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="url" id="rishii_popup_button_url" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[button_url]" value="<?php echo esc_attr( $p['button_url'] ); ?>" class="regular-text" placeholder="https://example.com/offer" /></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Countdown timer', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td>
                    <label><input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[countdown_enabled]" value="1" <?php checked( $p['countdown_enabled'] ?? 0, 1 ); ?> /> <?php esc_html_e( 'On', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                    <label><input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[countdown_enabled]" value="0" <?php checked( $p['countdown_enabled'] ?? 0, 0 ); ?> /> <?php esc_html_e( 'Off', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Shows a live “Offer ends in 2 days 04:12:33” countdown in the popup. Set the end date and time below.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_countdown_end"><?php esc_html_e( 'Offer ends (date & time)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="datetime-local" id="rishii_countdown_end" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[countdown_end]" value="<?php echo esc_attr( $p['countdown_end'] ?? '' ); ?>" />
                <p class="description"><?php esc_html_e( 'When the countdown reaches zero the popup closes and its coupon disappears. When a scheduled offer is live, its end date is used as the countdown end instead of this one.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_coupon_code"><?php esc_html_e( 'Coupon code', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_coupon_code" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[coupon_code]" value="<?php echo esc_attr( $p['coupon_code'] ?? '' ); ?>" class="regular-text" placeholder="e.g. DIWALI50" />
                <p class="description"><?php esc_html_e( 'Shown in the popup with a one-click Copy button, so visitors can copy the code without typing. Leave empty to hide it.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_foot"><?php esc_html_e( 'Footer text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_popup_foot" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[foot]" value="<?php echo esc_attr( $p['foot'] ?? '' ); ?>" class="regular-text" placeholder="e.g. Celebrate the season — offer ends soon" />
                <p class="description"><?php esc_html_e( 'The small line at the bottom of the popup. Leave empty to use the selected template’s own line.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_delay"><?php esc_html_e( 'Show after (seconds)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="number" id="rishii_popup_delay" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[delay]" value="<?php echo esc_attr( $p['delay'] ); ?>" min="0" max="30" step="1" /> <span class="description"><?php esc_html_e( '0 = show immediately.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></span></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'How often', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td>
                    <label><input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[frequency]" value="session" <?php checked( $p['frequency'] ?? 'session', 'session' ); ?> /> <?php esc_html_e( 'Once per visit (until the browser tab is closed)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                    <label><input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[frequency]" value="daily" <?php checked( $p['frequency'] ?? 'session', 'daily' ); ?> /> <?php esc_html_e( 'Once per day', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                    <label><input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[frequency]" value="always" <?php checked( $p['frequency'] ?? 'session', 'always' ); ?> /> <?php esc_html_e( 'Every page load', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label><br />
                    <label><input type="radio" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[frequency]" value="snooze10" <?php checked( $p['frequency'] ?? 'session', 'snooze10' ); ?> /> <?php esc_html_e( 'Don’t show again for 10 minutes after closing', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label>
                </td>
            </tr>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Show on mobile device', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td><label><input type="checkbox" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[popup_show_mobile]" value="1" <?php checked( $p['popup_show_mobile'] ?? 1, 1 ); ?> /> <?php esc_html_e( 'Show this popup on mobile devices', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_popup_template_name"><?php esc_html_e( 'Template Name', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_popup_template_name" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[template_name]" value="<?php echo esc_attr( $p['template_name'] ?? '' ); ?>" class="regular-text" placeholder="e.g. My Diwali Template" />
                <p class="description"><?php esc_html_e( 'Give this customized template a name, then click Save Template to store it in the table below. Saving again with the same name updates it.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
            </tr>
        </table>
        <?php $button_label = ( '' !== $editing_saved_id ) ? __( 'Update Template Changes', 'kumarrishikesh12-announcement-offer-bar-popup' ) : __( 'Save Template', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
        <?php submit_button( $button_label ); ?>
    </form>
    <?php $saved_templates = rishii_get_saved_templates(); ?>
    <h2><?php esc_html_e( 'Saved templates', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></h2>
    <?php if ( empty( $saved_templates ) ) : ?>
        <p><?php esc_html_e( 'No saved templates yet. Customize a template above, type a Template Name, and click Save Template.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <?php else : ?>
        <table class="widefat striped">
            <thead><tr><th><?php esc_html_e( 'Template Name', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th><th><?php esc_html_e( 'Badge', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th><th><?php esc_html_e( 'Created', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th><th><?php esc_html_e( 'Actions', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th></tr></thead>
            <tbody>
                <?php foreach ( $saved_templates as $st ) : ?>
                    <?php $badge = '' !== trim( (string) ( $st['badge'] ?? '' ) ) ? $st['badge'] : ( $templates[ $st['template'] ]['badge'] ?? '' ); ?>
                    <tr>
                        <td><strong><?php echo esc_html( $st['name'] ); ?></strong></td>
                        <td><?php echo esc_html( $badge ); ?></td>
                        <td><?php echo esc_html( $st['created'] ?? '' ); ?></td>
                        <td>
                            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=popup&edit_saved=' . $st['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_duplicate_saved_template&id=' . $st['id'] ), 'rishii_duplicate_saved_template' ) ); ?>"><?php esc_html_e( 'Make Duplicate', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_delete_saved_template&id=' . $st['id'] ), 'rishii_delete_saved_template' ) ); ?>" onclick="return confirm('<?php esc_attr_e( 'Delete this saved template?', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>');"><?php esc_html_e( 'Delete', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                            <button type="button" class="button button-primary rishii-preview-template-btn" data-template="<?php echo esc_attr( $st['id'] ); ?>"><?php esc_html_e( 'Preview', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php foreach ( $saved_templates as $st ) : ?>
            <?php $sp = $p; foreach ( array( 'template', 'badge', 'foot', 'title', 'text', 'button_text', 'button_url', 'countdown_enabled', 'countdown_end', 'coupon_code' ) as $k ) { if ( isset( $st[ $k ] ) ) { $sp[ $k ] = $st[ $k ]; } } ?>
            <div class="rishii-saved-template-preview-data" data-template="<?php echo esc_attr( $st['id'] ); ?>" style="display:none;">
                <div class="rishii-saved-template-preview-html"><?php echo rishii_popup_template_inner( $st['template'], $sp ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            </div>
        <?php endforeach; ?>
        <div id="rishii-saved-template-preview" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:100000;align-items:center;justify-content:center;">
            <div style="position:relative;border-radius:16px;max-width:480px;width:90%;max-height:90vh;overflow:auto;">
                <button type="button" id="rishii-saved-template-preview-close" style="position:absolute;top:8px;right:12px;background:transparent;border:0;font-size:24px;cursor:pointer;z-index:2;">&times;</button>
                <div id="rishii-saved-template-preview-body"></div>
            </div>
        </div>
    <?php endif; ?>
    <?php
}

/**
 * "Custom Popup / Banner" tab: banner-image designs only.
 */
function rishii_custom_tab() {
    $p = rishii_get_popup_settings();
    $templates = rishii_popup_templates();
    $loaded_name = '';
    $editing_id = '';
    $editing_name = '';
    // BUG FIX: only load a saved design when first arriving here.
    // After Save Changes WordPress redirects back with settings-updated=true
    // (and the load_design parameter still in the URL) — if we
    // loaded the template again then, it would overwrite the edits just saved
    // and the preview would keep showing the old template. So skip loading
    // on a just-saved page load.
    $just_saved = ! empty( $_GET['settings-updated'] );
    if ( ! $just_saved ) {
        $load_id = isset( $_GET['load_design'] ) ? sanitize_key( wp_unslash( $_GET['load_design'] ) ) : '';
        if ( '' !== $load_id ) {
            $saved_designs = rishii_get_custom_templates();
            if ( isset( $saved_designs[ $load_id ] ) ) {
                $d = $saved_designs[ $load_id ];
                $p['image_url'] = $d['image_url'] ?? '';
                $p['image_link'] = $d['image_link'] ?? '';
                $p['image_alt'] = $d['image_alt'] ?? '';
                $p['image_width_desktop'] = $d['image_width_desktop'] ?? 480;
                $p['image_width_mobile'] = $d['image_width_mobile'] ?? 320;
                $p['banner_title'] = $d['banner_title'] ?? '';
                $p['banner_text'] = $d['banner_text'] ?? '';
                $p['banner_coupon'] = $d['banner_coupon'] ?? '';
                $p['banner_foot'] = $d['banner_foot'] ?? '';
                // Load / Reuse = a COPY: saving will NOT overwrite the original.
                $loaded_name = sprintf( 'Loaded a copy of saved design “%s” — your changes will NOT overwrite the original. Type a new name in “Save this design” to store it as a new design, or just Save Changes to use it as the active popup.', $d['name'] ?? $load_id );
            }
        }
        $edit_id = isset( $_GET['edit_design'] ) ? sanitize_key( wp_unslash( $_GET['edit_design'] ) ) : '';
        if ( '' !== $edit_id ) {
            $saved_designs = rishii_get_custom_templates();
            if ( isset( $saved_designs[ $edit_id ] ) ) {
                $d = $saved_designs[ $edit_id ];
                $p['image_url'] = $d['image_url'] ?? '';
                $p['image_link'] = $d['image_link'] ?? '';
                $p['image_alt'] = $d['image_alt'] ?? '';
                $p['image_width_desktop'] = $d['image_width_desktop'] ?? 480;
                $p['image_width_mobile'] = $d['image_width_mobile'] ?? 320;
                $p['banner_title'] = $d['banner_title'] ?? '';
                $p['banner_text'] = $d['banner_text'] ?? '';
                $p['banner_coupon'] = $d['banner_coupon'] ?? '';
                $p['banner_foot'] = $d['banner_foot'] ?? '';
                // Edit = OVERWRITE the same saved design (same name).
                $editing_id = $edit_id;
                $editing_name = $d['name'] ?? '';
                $loaded_name = sprintf( 'Editing saved design “%s” — Save Changes will overwrite this same design (same name).', $d['name'] ?? $edit_id );
            }
        }
    }
    if ( '' === $loaded_name && '' === $editing_id ) {
        // The Banner image fields always reset to their defaults on
        // load, so the form opens fresh.
        $p['image_url'] = '';
        $p['image_link'] = '';
        $p['image_alt'] = '';
        $p['image_width_desktop'] = 480;
        $p['image_width_mobile'] = 320;
        $p['custom_show_mobile'] = 1;
    }
    ?>
    <?php if ( '' !== $loaded_name ) : ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php echo esc_html( $loaded_name ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php esc_html_e( 'Saved design deleted.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['duplicated'] ) ) : ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php esc_html_e( 'Template duplicated — edit it below and save.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php if ( isset( $_GET['imported'] ) ) : ?>
        <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php echo esc_html( sprintf( '%d design(s) imported.', absint( $_GET['imported'] ) ) ); ?></p></div>
    <?php endif; ?>
    <?php if ( ! empty( $_GET['import_error'] ) ) : ?>
        <div class="notice notice-error inline is-dismissible rishii-auto-notice"><p><?php esc_html_e( 'Import failed — please upload a .json file exported from this plugin.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
    <?php endif; ?>
    <?php $template_notice = get_option( 'rishii_custom_template_notice', '' ); if ( '' !== $template_notice ) : delete_option( 'rishii_custom_template_notice' ); ?>
        <?php if ( 'name_required' === $template_notice ) : ?>
            <div class="notice notice-error inline is-dismissible rishii-auto-notice"><p><?php esc_html_e( 'Please enter a Template Name before clicking Save Template.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></div>
        <?php else : ?>
            <div class="notice notice-success inline is-dismissible rishii-auto-notice"><p><?php
                /* translators: %s: template name. */
                printf( esc_html__( 'Template “%s” saved below.', 'kumarrishikesh12-announcement-offer-bar-popup' ), esc_html( $template_notice ) );
            ?></p></div>
        <?php endif; ?>
    <?php endif; ?>
    <form method="post" action="options.php">
        <?php settings_fields( 'rishii_popup_group' ); ?>
        <input type="hidden" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[form]" value="custom" />
        <input type="hidden" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[editing_design_id]" value="<?php echo esc_attr( $editing_id ); ?>" />
        <p><?php esc_html_e( 'Designs saved here only show on the site when a scheduled offer using them is live — pick one on the Schedule tab.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
        <div id="rishii-custom-image">
            <h2 class="rishii-section-actions"><?php esc_html_e( 'Banner image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
                <button type="button" class="button button-primary rishii-preview-custom-btn"><?php esc_html_e( 'Preview popup', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button>
                <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>" />
            </h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="rishii_image_url"><?php esc_html_e( 'Image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td>
                        <input type="url" id="rishii_image_url" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[image_url]" value="<?php echo esc_attr( $p['image_url'] ); ?>" class="regular-text" placeholder="https://example.com/banner.jpg" />
                        <button type="button" class="button" id="rishii-upload-image"><?php esc_html_e( 'Upload image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button>
                        <button type="button" class="button" id="rishii-remove-image" style="<?php echo ! empty( $p['image_url'] ) ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Remove image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button>
                        <?php if ( ! empty( $p['image_url'] ) ) : ?>
                            <div style="margin-top:10px;"><img id="rishii-image-preview" src="<?php echo esc_url( $p['image_url'] ); ?>" alt="" style="max-width:320px;height:auto;" /></div>
                        <?php else : ?>
                            <div style="margin-top:10px;"><img id="rishii-image-preview" src="" alt="" style="max-width:320px;height:auto;display:none;" /></div>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_image_link"><?php esc_html_e( 'Image link (when clicked)', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="url" id="rishii_image_link" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[image_link]" value="<?php echo esc_attr( $p['image_link'] ); ?>" class="regular-text" placeholder="https://example.com/offer" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_image_alt"><?php esc_html_e( 'Image alt text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="text" id="rishii_image_alt" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[image_alt]" value="<?php echo esc_attr( $p['image_alt'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_image_width_desktop"><?php esc_html_e( 'Desktop width', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="number" id="rishii_image_width_desktop" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[image_width_desktop]" value="<?php echo esc_attr( $p['image_width_desktop'] ?? 480 ); ?>" min="200" max="1000" step="10" class="small-text" /> <?php esc_html_e( 'px', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
                    <p class="description"><?php esc_html_e( 'How wide the popup is on desktop screens. Default 480 px — increase it to show the banner bigger.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_image_width_mobile"><?php esc_html_e( 'Mobile width', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="number" id="rishii_image_width_mobile" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[image_width_mobile]" value="<?php echo esc_attr( $p['image_width_mobile'] ?? 320 ); ?>" min="200" max="800" step="10" class="small-text" /> <?php esc_html_e( 'px', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?>
                    <p class="description"><?php esc_html_e( 'How wide the popup is on phones (screens up to 768 px wide). Default 320 px.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_banner_title"><?php esc_html_e( 'Title', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="text" id="rishii_banner_title" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[banner_title]" value="<?php echo esc_attr( $p['banner_title'] ?? '' ); ?>" class="regular-text" placeholder="🎉 Diwali Special Offer !!!" />
                    <p class="description"><?php esc_html_e( 'Shown above the banner image. Leave empty to show just the image.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_banner_text"><?php esc_html_e( 'Title Below Text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="text" id="rishii_banner_text" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[banner_text]" value="<?php echo esc_attr( $p['banner_text'] ?? '' ); ?>" class="regular-text" placeholder="Flat 50% OFF on all products — Limited Time Only !!!" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_banner_coupon"><?php esc_html_e( 'Coupon code', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="text" id="rishii_banner_coupon" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[banner_coupon]" value="<?php echo esc_attr( $p['banner_coupon'] ?? '' ); ?>" class="regular-text" placeholder="DIWALI100" />
                    <p class="description"><?php esc_html_e( 'Shown below the banner image with a Copy button. Leave empty to use the coupon from the Popup Templates tab instead.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rishii_banner_foot"><?php esc_html_e( 'Button Below Text', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                    <td><input type="text" id="rishii_banner_foot" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[banner_foot]" value="<?php echo esc_attr( $p['banner_foot'] ?? '' ); ?>" class="regular-text" placeholder="Celebrate the season — offer ends soon" /></td>
                </tr>
            </table>
        </div>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Show on mobile device', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th>
                <td><label><input type="checkbox" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[custom_show_mobile]" value="1" <?php checked( $p['custom_show_mobile'] ?? 1, 1 ); ?> /> <?php esc_html_e( 'Show this custom popup on mobile devices', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></td>
            </tr>
            <tr>
                <th scope="row"><label for="rishii_save_as_name"><?php esc_html_e( 'Template Name', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></label></th>
                <td><input type="text" id="rishii_save_as_name" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[save_as_name]" value="<?php echo esc_attr( $editing_name ); ?>" class="regular-text" placeholder="e.g. Diwali Red Popup" />
                <p class="description"><?php esc_html_e( 'Optional: type a name and click Save Changes — this design is stored and can be picked in the Schedule tab, so you can reuse it later without making it again. Leave empty to just update the active custom popup.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
                <p><button type="submit" class="button button-primary" id="rishii-save-template-btn" name="<?php echo esc_attr( RISHII_POPUP_OPTION ); ?>[save_template]" value="1"><?php echo ( '' !== $editing_id ) ? esc_html__( 'Update Template', 'kumarrishikesh12-announcement-offer-bar-popup' ) : esc_html__( 'Save Template', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button></p></td>
            </tr>
        </table>
    </form>
    <div id="rishii-custom-preview" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:100000;align-items:center;justify-content:center;">
        <div id="rishii-custom-preview-box" style="position:relative;background:#fff;border-radius:16px;max-width:480px;width:90%;max-height:90vh;overflow:auto;">
            <button type="button" id="rishii-custom-preview-close" style="position:absolute;top:8px;right:12px;background:transparent;border:0;font-size:24px;cursor:pointer;z-index:2;">&times;</button>
            <div id="rishii-custom-preview-body"></div>
        </div>
    </div>
    <h2><?php esc_html_e( 'Saved templates', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></h2>
    <?php $saved_designs = rishii_get_custom_templates(); ?>
    <?php if ( empty( $saved_designs ) ) : ?>
        <p><?php esc_html_e( 'No saved templates yet.', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></p>
    <?php else : ?>
        <table class="widefat striped">
            <thead><tr><th><?php esc_html_e( 'Template Name', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th><th><?php esc_html_e( 'Type', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th><th><?php esc_html_e( 'Created', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th><th><?php esc_html_e( 'Actions', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></th></tr></thead>
            <tbody>
            <?php foreach ( $saved_designs as $design ) : ?>
                <tr>
                    <td><strong><?php echo esc_html( $design['name'] ?? '' ); ?></strong><?php if ( ! empty( $design['image_url'] ) ) : ?><br /><img src="<?php echo esc_url( $design['image_url'] ); ?>" alt="" style="max-width:120px;height:auto;margin-top:6px;" /><?php endif; ?></td>
                    <td><?php esc_html_e( 'Image', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></td>
                    <td><?php echo esc_html( $design['created'] ?? '' ); ?></td>
                    <td>
                        <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=kumarrishikesh12-announcement-offer-bar-popup&tab=custom&edit_design=' . $design['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                        <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_duplicate_custom_template&id=' . $design['id'] ), 'rishii_duplicate_custom_template' ) ); ?>"><?php esc_html_e( 'Make Duplicate', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                        <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rishii_delete_custom_template&id=' . $design['id'] ), 'rishii_delete_custom_template' ) ); ?>" onclick="return confirm('Delete this saved template?');"><?php esc_html_e( 'Delete', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></a>
                        <button type="button" class="button button-primary rishii-preview-saved-btn" data-design="<?php echo esc_attr( $design['id'] ); ?>"><?php esc_html_e( 'Preview', 'kumarrishikesh12-announcement-offer-bar-popup' ); ?></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php foreach ( $saved_designs as $design ) : ?>
            <?php
            $preview_html = '';
            if ( ! empty( $design['image_url'] ) ) {
                $preview_img = '<img class="rishii-popup-image" src="' . esc_url( $design['image_url'] ) . '" alt="' . esc_attr( $design['image_alt'] ?? 'Offer banner' ) . '" />';
                $preview_img_html = ! empty( $design['image_link'] ) ? '<a href="' . esc_url( $design['image_link'] ) . '">' . $preview_img . '</a>' : $preview_img;
                $bp = $p;
                $bp['banner_title'] = $design['banner_title'] ?? '';
                $bp['banner_text'] = $design['banner_text'] ?? '';
                $bp['banner_coupon'] = $design['banner_coupon'] ?? '';
                $bp['banner_foot'] = $design['banner_foot'] ?? '';
                $preview_html = rishii_banner_popup_html( $bp, $preview_img_html );
            }
            ?>
            <div class="rishii-saved-preview-data" data-design="<?php echo esc_attr( $design['id'] ); ?>" data-width-desktop="<?php echo esc_attr( $design['image_width_desktop'] ?? 480 ); ?>" data-width-mobile="<?php echo esc_attr( $design['image_width_mobile'] ?? 320 ); ?>" style="display:none;">
                <div class="rishii-saved-preview-html"><?php echo $preview_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php
}
