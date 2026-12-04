<?php
/**
 * Ajax functions class for WP Event aggregator.
 *
 * @link       http://xylusthemes.com/
 * @since      1.0.0
 *
 * @package    Import_Eventbrite_Events
 * @subpackage Import_Eventbrite_Events/includes
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Import_Eventbrite_Events_Ajax {

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		add_action( 'wp_ajax_iee_load_paged_events',  array( $this, 'iee_load_paged_events_callback' ) );
        add_action( 'wp_ajax_nopriv_iee_load_paged_events',  array( $this, 'iee_load_paged_events_callback' ) );
		add_action( 'wp_ajax_iee_check_live_sold_out',  array( $this, 'iee_check_live_sold_out_callback' ) );
        add_action( 'wp_ajax_nopriv_iee_check_live_sold_out',  array( $this, 'iee_check_live_sold_out_callback' ) );
	}

	public function iee_check_live_sold_out_callback() {
		check_ajax_referer( 'iee_ajax_nonce', 'nonce' );

		if ( empty( $_POST['event_ids'] ) || ! is_array( $_POST['event_ids'] ) ) {
			wp_send_json_error( 'No event IDs provided' );
		}

		$event_ids    = array_slice( array_map( 'absint', wp_unslash( $_POST['event_ids'] ) ), 0, 50 );
		$sold_out_ids = array();

		if ( function_exists( 'iee_live_check_sold_out_status' ) ) {
			foreach ( $event_ids as $post_id ) {
				if ( $post_id <= 0 || 'eventbrite_events' !== get_post_type( $post_id ) ) {
					continue;
				}
				iee_live_check_sold_out_status( $post_id );
				$is_sold_out = get_post_meta( $post_id, 'iee_is_sold_out', true );
				if ( 'yes' === $is_sold_out ) {
					$sold_out_ids[] = $post_id;
				}
			}
		}

		wp_send_json_success( array( 'sold_out_ids' => $sold_out_ids ) );
	}

	public function iee_load_paged_events_callback() {
		// Per-IP transient rate limit (30 requests/minute) using REMOTE_ADDR only.
		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' !== $remote_ip ) {
			$rate_key = 'iee_pagi_rl_' . md5( $remote_ip );
			$hits     = (int) get_transient( $rate_key );
			$max_hits = (int) apply_filters( 'iee_pagination_rate_limit', 30 );
			if ( $max_hits > 0 && $hits >= $max_hits ) {
				wp_send_json_error( 'Rate limit exceeded', 429 );
			}
			set_transient( $rate_key, $hits + 1, MINUTE_IN_SECONDS );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['atts'] ) || ! is_string( $_POST['atts'] ) || empty( $_POST['page'] ) || ! is_scalar( $_POST['page'] ) ) {
			wp_send_json_error( 'Missing params' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_atts = json_decode( wp_unslash( $_POST['atts'] ), true );
		if ( ! is_array( $raw_atts ) ) {
			wp_send_json_error( 'Invalid params' );
		}

		$allowed_atts = array(
			'col',
			'posts_per_page',
			'category',
			'collection',
			'organizer',
			'past_events',
			'display_sold_out',
			'display_online',
			'order',
			'orderby',
			'start_date',
			'end_date',
			'layout',
			'ajaxpagi',
			'paged',
		);

		$atts = array();
		foreach ( $raw_atts as $key => $value ) {
			if ( ! is_string( $key ) || ! in_array( $key, $allowed_atts, true ) || ! is_scalar( $value ) ) {
				continue;
			}

			if ( 'past_events' === $key && is_bool( $value ) ) {
				$atts['past_events'] = $value ? 'yes' : '';
			} else {
				$atts[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		$max_per_page = max( 1, (int) apply_filters( 'iee_max_posts_per_page', 100 ) );
		if ( isset( $atts['posts_per_page'] ) && '' !== $atts['posts_per_page'] ) {
			$atts['posts_per_page'] = min( $max_per_page, max( 1, absint( $atts['posts_per_page'] ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$atts['paged'] = min( 1000, max( 1, absint( wp_unslash( $_POST['page'] ) ) ) );

		$iee = function_exists( 'run_import_eventbrite_events' ) ? run_import_eventbrite_events() : null;
		if ( ! $iee || empty( $iee->cpt ) || ! method_exists( $iee->cpt, 'eventbrite_events_archive' ) ) {
			wp_send_json_error( 'Events handler unavailable' );
		}

		$html = $iee->cpt->eventbrite_events_archive( $atts );

		wp_send_json_success( $html );
	}
}