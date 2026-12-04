<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @link       http://xylusthemes.com
 * @since      1.0.0
 *
 * @package    Import_Eventbrite_Events
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$iee_options     = (array) get_option( 'xtei_eventbrite_options', array() );
$delete_settings = ( ( isset( $iee_options['delete_settings_on_uninstall'] ) && 'yes' === $iee_options['delete_settings_on_uninstall'] ) || ( isset( $iee_options['delete_ieedata'] ) && 'yes' === $iee_options['delete_ieedata'] ) );
$delete_events   = ( isset( $iee_options['delete_events_on_uninstall'] ) && 'yes' === $iee_options['delete_events_on_uninstall'] );

if ( $delete_settings ) {
	// Remove plugin options and transients.
	delete_option( 'xtei_eventbrite_options' );
	delete_option( 'xtei_ap_eventbrite_options' );
	delete_option( 'iee_google_maps_api_key' );
	delete_option( 'iee_cron_args_migrated_v2' );
	delete_option( 'iee_plugin_activated' );
	delete_option( 'xtei_auto_import_options' );

	wp_clear_scheduled_hook( 'iee_delete_past_events_cron' );

	// Remove scheduled imports.
	$scheduled_imports = get_posts(
		array(
			'post_type'      => 'iee_scheduled_import',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $scheduled_imports ) ) {
		foreach ( $scheduled_imports as $import_id ) {
			wp_clear_scheduled_hook( 'iee_run_scheduled_import', array( (int) $import_id ) );
			wp_delete_post( $import_id, true );
		}
	}

	// Remove import history.
	$import_histories = get_posts(
		array(
			'post_type'      => 'iee_import_history',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $import_histories ) ) {
		foreach ( $import_histories as $history_id ) {
			wp_delete_post( $history_id, true );
		}
	}
}

if ( $delete_events ) {
	// Remove ONLY eventbrite_events CPT posts (never third-party calendar CPTs).
	$iee_events_ids = get_posts(
		array(
			'post_type'      => 'eventbrite_events',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $iee_events_ids ) ) {
		foreach ( $iee_events_ids as $event_id ) {
			wp_delete_post( $event_id, true );
		}
	}
}
