<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}
delete_option( 'rishii_settings' );
delete_option( 'rishii_popup_settings' );
delete_option( 'rishii_custom_templates' );
delete_option( 'rishii_schedules' );
delete_option( 'rishii_saved_templates' );
delete_option( 'rishii_custom_template_notice' );
delete_option( 'rishii_saved_template_notice' );
// Old "hot_" option names (v3.0.1 and earlier) — removed too, in case
// a site that ran the old version still has them.
delete_option( 'hot_settings' );
delete_option( 'hot_popup_settings' );
delete_option( 'hot_custom_templates' );
delete_option( 'hot_schedules' );
delete_option( 'hot_saved_templates' );
delete_option( 'hot_custom_template_notice' );
delete_option( 'hot_saved_template_notice' );
