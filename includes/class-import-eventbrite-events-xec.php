<?php
/**
 * Class for Import Events into Xylus Events Calendar (Easy Events Calendar)
 *
 * @link       http://xylusthemes.com/
 * @since      1.0.0
 *
 * @package    Import_Eventbrite_Events
 * @subpackage Import_Eventbrite_Events/includes
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Import_Eventbrite_Events_XEC {

	// Xylus Events Calendar Event Taxonomy
	protected $taxonomy;

	// Xylus Events Calendar tag Taxonomy
	protected $tag_taxonomy;

	// Xylus Events Calendar Event Posttype
	protected $event_posttype;

	// Xylus Events Calendar Venue Taxonomy
	protected $venue_taxonomy;

	// Xylus Events Calendar Organizer Taxonomy
	protected $organizer_taxonomy;

	// Xylus Events Calendar Collection Taxonomy
	protected $collection_taxonomy;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		$this->taxonomy           = 'eec_category';
		$this->tag_taxonomy       = 'eec_tag';
		$this->event_posttype     = 'eec_events';
		$this->venue_taxonomy     = 'eec_venue';
		$this->organizer_taxonomy = 'eec_organizer';
		$this->collection_taxonomy = 'eec_collection';

	}
	/**
	 * Get Posttype and Taxonomy Functions
	 *
	 * @return string
	 */
	public function get_event_posttype() {
		return $this->event_posttype;
	}
	public function get_tag_posttype() {
		return $this->tag_taxonomy;
	}
	public function get_organizer_posttype() {
		return $this->organizer_taxonomy;
	}
	public function get_venue_posttype() {
		return $this->venue_taxonomy;
	}
	public function get_collection_taxonomy() {
		return $this->collection_taxonomy;
	}
	public function get_taxonomy() {
		return $this->taxonomy;
	}

	/**
	 * import event into XEC
	 *
	 * @since    1.0.0
	 * @param  array $centralize_array event array.
	 * @return array
	 */
	public function import_event( $centralize_array, $event_args ) {
		global $iee_events;

		$is_exitsing_event = $iee_events->common->get_event_by_event_id( $this->event_posttype, $centralize_array['ID'] );

		$formated_args = array();
		if ( $is_exitsing_event && is_numeric( $is_exitsing_event ) && $is_exitsing_event > 0 ) {

			$options       = iee_get_import_options( $centralize_array['origin'] );
			$update_events = isset( $options['update_events'] ) ? $options['update_events'] : 'no';
			$skip_trash    = isset( $options['skip_trash'] ) ? $options['skip_trash'] : 'no';
			$post_status   = get_post_status( $is_exitsing_event );
			if ( 'trash' == $post_status && $skip_trash == 'yes' ) {
				return array(
					'status' => 'skip_trash',
					'id'     => $is_exitsing_event,
				);
			}
			if ( 'yes' == $update_events ) {

				$formated_args['post_status'] = $event_args['event_status'];
				$formated_args['post_author'] = isset($event_args['event_author']) ? $event_args['event_author'] : get_current_user_id();
				if ( ! $iee_events->common->iee_is_updatable( 'status' ) ) {
					$formated_args['post_status'] = get_post_status( $is_exitsing_event );
				}

				return $this->update_event( $is_exitsing_event, $centralize_array, $formated_args, $event_args, $is_exitsing_event );
			} else {

				return array(
					'status' => 'skipped',
					'id'     => $is_exitsing_event,
				);
			}
		} else {

			if ( isset( $event_args['event_status'] ) && ! empty( $event_args['event_status'] ) ) {
				$formated_args['post_status'] = $event_args['event_status'];
			}
			$formated_args['post_author'] = isset($event_args['event_author']) ? $event_args['event_author'] : get_current_user_id();

			if ( ! $iee_events->common->iee_is_updatable( 'status' ) ) {
				$formated_args['post_status'] = 'publish'; // Default for new events if not specified
			}

			return $this->create_event( $centralize_array, $formated_args, $event_args, $is_exitsing_event );
		}

	}

	/**
	 * Create New XEC event.
	 *
	 * @since    1.0.0
	 * @param array $centralize_array Event array.
	 * @param array $formated_args Formated arguments for event.
	 * @param array $event_args Event arguments.
	 * @return array
	 */
	public function create_event( $centralize_array = array(), $formated_args = array(), $event_args = array(), $is_exitsing_event = false ) {
		global $iee_events ,$wpdb;
	
		$event_title   = isset( $centralize_array['name'] ) ? $centralize_array['name'] : '';
		$event_content = isset( $centralize_array['description'] ) ? $centralize_array['description'] : '';
		$event_status  = $formated_args['post_status'];
		$event_author  = $formated_args['post_author'];
		$event_content = $iee_events->common->convert_description( $event_content );
		
		$xec_event     = array(
			'post_title'   => $event_title,
			'post_content' => $event_content,
			'post_status'  => $event_status,
			'post_author'  => $event_author,
			'post_type'    => $this->event_posttype,
		);
		
		$new_event_id = wp_insert_post( $xec_event, true );

		if ( $new_event_id && !is_wp_error( $new_event_id ) ) {
			
			//update all metadata
			$allmetas = $this->format_event_args_for_xec( $centralize_array );
			if( !empty( $allmetas ) ){
				foreach( $allmetas as $key => $value ){
					update_post_meta( $new_event_id, $key, $value );
				}
			}

			update_post_meta( $new_event_id, 'iee_event_origin', $event_args['import_origin'] );
			update_post_meta( $new_event_id, 'iee_event_id', $centralize_array['ID'] );

			// Series id
			$series_id   = isset( $centralize_array['series_id'] ) ? $centralize_array['series_id'] : '';			
			if( !empty( $series_id ) ){
				update_post_meta( $new_event_id, 'series_id', $series_id );
			}

			// Discount code
			$discount_code   = isset( $centralize_array['discount_code'] ) ? $centralize_array['discount_code'] : '';
			if( !empty( $discount_code ) ){
				update_post_meta( $new_event_id, 'discount_code', $discount_code );
			}

			// Asign event category.
			$event_args['event_cats'] = $iee_events->common->prepare_eventbrite_category_terms( $centralize_array, $event_args, $this->taxonomy, $is_exitsing_event );
			$iee_cats = isset( $event_args['event_cats'] ) ? $event_args['event_cats'] : array();
			if ( ! empty( $iee_cats ) ) {
				foreach ( $iee_cats as $iee_catk => $iee_catv ) {
					$iee_cats[ $iee_catk ] = (int) $iee_catv;
				}
			}
			if ( ! empty( $iee_cats ) ) {
				if (!($is_exitsing_event && ! $iee_events->common->iee_is_updatable('category') )) {
					wp_set_object_terms( $new_event_id, $iee_cats, $this->taxonomy );
				}
			}

			// Assign Eventbrite tags.
			$options         = iee_get_import_options( $centralize_array['origin'] );
			$is_insert_etags = isset( $options['eventbritre_tags'] ) ? $options['eventbritre_tags'] : 'no';
			$iee_tags        = isset( $event_args['event_tags'] ) && is_array( $event_args['event_tags'] ) ? $event_args['event_tags'] : array();
			$e_tags          = isset( $centralize_array['e_tags'] ) && is_array( $centralize_array['e_tags'] ) ? $centralize_array['e_tags'] : array();

			if ( 'yes' === $is_insert_etags && ! ( $is_exitsing_event && ! $iee_events->common->iee_is_updatable( 'tag' ) ) ) {
				$eventbrite_tag_ids = $iee_events->common->insert_eventbrite_tags_and_assing_into_event( $e_tags, $this->tag_taxonomy );

				if ( ! empty( $eventbrite_tag_ids ) ) {
					$iee_tags = array_merge( $iee_tags, $eventbrite_tag_ids );
				}
			}

			if ( ! empty( $iee_tags ) ) {
				foreach ( $iee_tags as $iee_tagk => $iee_tagv ) {
					$iee_tags[ $iee_tagk ] = (int) $iee_tagv;
				}

				$iee_tags = array_unique( $iee_tags );
			}

			if ( ! empty( $iee_tags ) ) {
				if (!($is_exitsing_event && ! $iee_events->common->iee_is_updatable('tag') )) {
					wp_set_object_terms( $new_event_id, $iee_tags, $this->tag_taxonomy );
				}
			}

			// Assign event collection.
			$collection_ids = isset( $centralize_array['collection_ids'] ) ? $centralize_array['collection_ids'] : array();
			if ( ! empty( $collection_ids ) ) {
				$xec_collection_ids = $this->sync_collections_to_xec( $collection_ids );
				if ( ! empty( $xec_collection_ids ) ) {
					wp_set_object_terms( $new_event_id, $xec_collection_ids, $this->collection_taxonomy );
				}
			}

			// Handle Location/Venue
			if ( array_key_exists( 'location', $centralize_array ) ) {
				$this->get_venue_args( $new_event_id, $centralize_array['location'] );
			}

			// Handle Organizer
			if ( array_key_exists( 'organizer', $centralize_array ) ) {
				$this->get_organizer_args( $new_event_id, $centralize_array['organizer'] );
			}

			$event_featured_image = $centralize_array['image_url'];
			if ( $event_featured_image != '' ) {
				$iee_events->common->iee_set_feature_image_logic( $new_event_id, $event_featured_image, $event_args );
			}

			// Handle Instances
			update_post_meta( $new_event_id, 'event_recurrence_type', 'none' );
			update_post_meta( $new_event_id, 'event_recurrence_interval', 1 );
			update_post_meta( $new_event_id, 'event_recurrence_end_type', 'never' );
			$this->add_occurrence_instance( $new_event_id, $centralize_array );

			do_action( 'iee_after_create_xec_' . $centralize_array['origin'] . '_event', $new_event_id, $formated_args, $centralize_array );
			return array(
				'status' => 'created',
				'id'     => $new_event_id,
			);

		} else {
			return;
		}
	}


	/**
	 * Update XEC event.
	 *
	 * @since 1.0.0
	 * @param int $event_id Post id.
	 * @param array $centralize_array Event array.
	 * @param array $formated_args Formated arguments for event.
	 * @param array $event_args Event arguments.
	 * @return array
	 */
	public function update_event( $event_id, $centralize_array, $formated_args = array(), $event_args = array(), $is_exitsing_event = false ) {
		global $iee_events, $wpdb;

		$event_title   = isset( $centralize_array['name'] ) ? $centralize_array['name'] : '';
		$event_content = isset( $centralize_array['description'] ) ? $centralize_array['description'] : '';
		$event_status  = $formated_args['post_status'];
		$event_author  = $formated_args['post_author'];
		$event_content = $iee_events->common->convert_description( $event_content );
		
		$xec_event     = array(
			'ID'           => $event_id,
			'post_title'   => $event_title,
			'post_content' => $event_content,
			'post_status'  => $event_status,
			'post_author'  => $event_author,
			'post_type'    => $this->event_posttype,
		);
		
		$update_event_id = wp_update_post( $xec_event, true );
		if ( $update_event_id && !is_wp_error( $update_event_id ) ) {

			//update all metadata
			$allmetas = $this->format_event_args_for_xec( $centralize_array );
			if( !empty( $allmetas ) ){
				$series_id      = isset( $centralize_array['series_id'] ) ? $centralize_array['series_id'] : '';
				$current_start  = get_post_meta( $update_event_id, 'start_ts', true );
				$is_date_meta   = array( 'event_start_date', 'event_start_hour', 'event_start_minute', 'event_start_meridian', 'event_end_date', 'event_end_hour', 'event_end_minute', 'event_end_meridian', 'start_ts', 'end_ts' );

				foreach( $allmetas as $key => $value ){
					if ( $iee_events->common->iee_is_updatable( $key ) ) {
						// For series, do not overwrite the main event date if it's already set (prevents last occurrence from winning)
						if ( !empty( $series_id ) && !empty( $current_start ) && in_array( $key, $is_date_meta ) ) {
							continue;
						}
						update_post_meta( $update_event_id, $key, $value );
					}
				}
			}

			update_post_meta( $update_event_id, 'iee_event_origin', $event_args['import_origin'] );
			update_post_meta( $update_event_id, 'iee_event_id', $centralize_array['ID'] );

			// Series id
			$series_id   = isset( $centralize_array['series_id'] ) ? $centralize_array['series_id'] : '';			
			if( !empty( $series_id ) ){
				update_post_meta( $update_event_id, 'series_id', $series_id );
			}

			// Discount code
			$discount_code   = isset( $centralize_array['discount_code'] ) ? $centralize_array['discount_code'] : '';
			if( !empty( $discount_code ) ){
				update_post_meta( $update_event_id, 'discount_code', $discount_code );
			}

			// Asign event category.
			$event_args['event_cats'] = $iee_events->common->prepare_eventbrite_category_terms( $centralize_array, $event_args, $this->taxonomy, $is_exitsing_event );
			$iee_cats = isset( $event_args['event_cats'] ) ? $event_args['event_cats'] : array();
			if ( ! empty( $iee_cats ) ) {
				foreach ( $iee_cats as $iee_catk => $iee_catv ) {
					$iee_cats[ $iee_catk ] = (int) $iee_catv;
				}
			}
			if ( ! empty( $iee_cats ) ) {
				if (!($is_exitsing_event && ! $iee_events->common->iee_is_updatable('category') )) {
					wp_set_object_terms( $update_event_id, $iee_cats, $this->taxonomy );
				}
			}

			// Assign Eventbrite tags.
			$options         = iee_get_import_options( $centralize_array['origin'] );
			$is_insert_etags = isset( $options['eventbritre_tags'] ) ? $options['eventbritre_tags'] : 'no';
			$iee_tags        = isset( $event_args['event_tags'] ) && is_array( $event_args['event_tags'] ) ? $event_args['event_tags'] : array();
			$e_tags          = isset( $centralize_array['e_tags'] ) && is_array( $centralize_array['e_tags'] ) ? $centralize_array['e_tags'] : array();

			if ( 'yes' === $is_insert_etags && ! ( $is_exitsing_event && ! $iee_events->common->iee_is_updatable( 'tag' ) ) ) {
				$eventbrite_tag_ids = $iee_events->common->insert_eventbrite_tags_and_assing_into_event( $e_tags, $this->tag_taxonomy );

				if ( ! empty( $eventbrite_tag_ids ) ) {
					$iee_tags = array_merge( $iee_tags, $eventbrite_tag_ids );
				}
			}

			if ( ! empty( $iee_tags ) ) {
				foreach ( $iee_tags as $iee_tagk => $iee_tagv ) {
					$iee_tags[ $iee_tagk ] = (int) $iee_tagv;
				}

				$iee_tags = array_unique( $iee_tags );
			}

			if ( ! empty( $iee_tags ) ) {
				if (!($is_exitsing_event && ! $iee_events->common->iee_is_updatable('tag') )) {
					wp_set_object_terms( $update_event_id, $iee_tags, $this->tag_taxonomy );
				}
			}

			// Assign event collection.
			$collection_ids = isset( $centralize_array['collection_ids'] ) ? $centralize_array['collection_ids'] : array();
			if ( ! empty( $collection_ids ) ) {
				$xec_collection_ids = $this->sync_collections_to_xec( $collection_ids );
				if ( ! empty( $xec_collection_ids ) ) {
					wp_set_object_terms( $update_event_id, $xec_collection_ids, $this->collection_taxonomy );
				}
			}

			// Handle Location/Venue
			if ( array_key_exists( 'location', $centralize_array ) ) {
				$this->get_venue_args( $update_event_id, $centralize_array['location'] );
			}

			// Handle Organizer
			if ( array_key_exists( 'organizer', $centralize_array ) ) {
				$this->get_organizer_args( $update_event_id, $centralize_array['organizer'] );
			}

			$event_featured_image = $centralize_array['image_url'];
			if ( $event_featured_image != '' ) {
				$iee_events->common->iee_set_feature_image_logic( $update_event_id, $event_featured_image, $event_args );
			} else {
				delete_post_thumbnail( $update_event_id );
			}

			update_post_meta( $update_event_id, 'event_recurrence_type', 'none' );
			update_post_meta( $update_event_id, 'event_recurrence_interval', 1 );
			update_post_meta( $update_event_id, 'event_recurrence_end_type', 'never' );
			$this->add_occurrence_instance( $update_event_id, $centralize_array );

			do_action( 'iee_after_update_xec_' . $centralize_array['origin'] . '_event', $update_event_id, $formated_args, $centralize_array );
			return array(
				'status' => 'updated',
				'id'     => $update_event_id,
			);
		} else {
			return;
		}
	}

	/**
	 * Format events arguments as per XEC
	 *
	 * @since    1.0.0
	 * @param array $centralize_array Event array.
	 * @return array
	 */
	public function format_event_args_for_xec( $centralize_array ) {

		if ( empty( $centralize_array ) ) {
			return;
		}
		$start_time    = $centralize_array['starttime_local'];
		$end_time      = $centralize_array['endtime_local'];
		
		$event_args = array(
			'event_start_date'     => gmdate( 'Y-m-d', $start_time ),
			'event_start_hour'     => gmdate( 'h', $start_time ),
			'event_start_minute'   => gmdate( 'i', $start_time ),
			'event_start_meridian' => gmdate( 'a', $start_time ),
			'event_end_date'       => gmdate( 'Y-m-d', $end_time ),
			'event_end_hour'       => gmdate( 'h', $end_time ),
			'event_end_minute'     => gmdate( 'i', $end_time ),
			'event_end_meridian'   => gmdate( 'a', $end_time ),
			'start_ts'             => $start_time,
			'end_ts'               => $end_time,
			'eec_event_link'       => $centralize_array['url'],
		);

		return $event_args;
	}

	/**
	 * Get organizer args for event.
	 *
	 * @since    1.0.0
	 * @param int   $post_id Event post ID.
	 * @param array $organizer Organizer array.
	 * @return void
	 */
	public function get_organizer_args( $post_id, $organizer ) {

		if ( ! isset( $organizer['ID'] ) && ! isset( $organizer['name'] ) ) {
			return;
		}

		$organizer_name = isset( $organizer['name'] ) ? $organizer['name'] : '';
		if ( empty( $organizer_name ) ) {
			return;
		}

		$term = get_term_by( 'name', $organizer_name, $this->organizer_taxonomy );

		if ( ! $term ) {
			$term = wp_insert_term( $organizer_name, $this->organizer_taxonomy );
			if ( is_wp_error( $term ) ) {
				return;
			}
			$term_id = $term['term_id'];
		} else {
			$term_id = $term->term_id;
		}

		if ( $term_id ) {
			wp_set_object_terms( $post_id, array( (int) $term_id ), $this->organizer_taxonomy );
			
			// Update term meta
			update_term_meta( $term_id, 'organizer_email', isset( $organizer['email'] ) ? $organizer['email'] : '' );
			update_term_meta( $term_id, 'organizer_phone', isset( $organizer['phone'] ) ? $organizer['phone'] : '' );
		}
	}

	/**
	 * Get venue args for event
	 *
	 * @since    1.0.0
	 * @param int   $post_id Event post ID.
	 * @param array $venue Venue array.
	 * @return void
	 */
	public function get_venue_args( $post_id, $venue ) {
		if ( ! isset( $venue['ID'] ) && ! isset( $venue['name'] ) ) {
			return;
		}

		$venue_name = isset( $venue['name'] ) ? $venue['name'] : '';
		if ( empty( $venue_name ) ) {
			return;
		}

		$term = get_term_by( 'name', $venue_name, $this->venue_taxonomy );

		if ( ! $term ) {
			$term = wp_insert_term( $venue_name, $this->venue_taxonomy );
			if ( is_wp_error( $term ) ) {
				return;
			}
			$term_id = $term['term_id'];
		} else {
			$term_id = $term->term_id;
		}

		if ( $term_id ) {
			wp_set_object_terms( $post_id, array( (int) $term_id ), $this->venue_taxonomy );
			
			// Update term meta
			update_term_meta( $term_id, 'venue_full_address', isset( $venue['full_address'] ) ? $venue['full_address'] : (isset($venue['address_1']) ? $venue['address_1'] : '') );
			update_term_meta( $term_id, 'venue_address1', isset( $venue['address_1'] ) ? $venue['address_1'] : '' );
			update_term_meta( $term_id, 'venue_city', isset( $venue['city'] ) ? $venue['city'] : '' );
			update_term_meta( $term_id, 'venue_state', isset( $venue['state'] ) ? $venue['state'] : '' );
			update_term_meta( $term_id, 'venue_country', isset( $venue['country'] ) ? $venue['country'] : '' );
			update_term_meta( $term_id, 'venue_zip', isset( $venue['zip'] ) ? $venue['zip'] : '' );
			update_term_meta( $term_id, 'venue_latitude', isset( $venue['latitude'] ) ? $venue['latitude'] : '' );
			update_term_meta( $term_id, 'venue_longitude', isset( $venue['longitude'] ) ? $venue['longitude'] : '' );
		}
	}

	/**
	 * Add occurrence instance to XEC custom table.
	 *
	 * @since    1.8.0
	 * @param int   $post_id Event post ID.
	 * @param array $centralize_array Event array.
	 * @return void
	 */
	public function add_occurrence_instance( $post_id, $centralize_array ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'eec_event_instances';
		
		$start_time = $centralize_array['starttime_local'];
		$end_time   = $centralize_array['endtime_local'];
		
		$start_dt = gmdate( 'Y-m-d H:i:s', $start_time );
		$end_dt   = gmdate( 'Y-m-d H:i:s', $end_time );
		
		// Check if instance already exists
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table_name} WHERE event_id = %d AND start_date = %s", $post_id, $start_dt ) );
		
		if ( ! $exists ) {
			$wpdb->insert(
				$table_name,
				array(
					'event_id'      => $post_id,
					'start_date'    => $start_dt,
					'end_date'      => $end_dt,
					'is_recurrence' => 1
				),
				array( '%d', '%s', '%s', '%d' )
			);
		}
	}

	/**
	 * Sync collections from eventbrite_collection to eec_collection
	 *
	 * @since 1.0.0
	 * @param array|int $collection_ids Collection term IDs from eventbrite_collection.
	 * @return array Collection term IDs in eec_collection.
	 */
	public function sync_collections_to_xec( $collection_ids ) {
		if ( empty( $collection_ids ) ) {
			return array();
		}

		$collection_ids = (array) $collection_ids;
		$new_collection_ids = array();

		foreach ( $collection_ids as $term_id ) {
			$term = get_term( $term_id, 'eventbrite_collection' );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}

			$collection_id  = get_term_meta( $term_id, 'collection_id', true );
			$organizer_id   = get_term_meta( $term_id, 'organizer_id', true );
			$collection_url = get_term_meta( $term_id, 'collection_url', true );
			$image_url      = get_term_meta( $term_id, 'image_url', true );

			$slug = $term->slug;
			$name = $term->name;
			$description = $term->description;

			$target_term = get_term_by( 'slug', $slug, $this->collection_taxonomy );

			if ( ! $target_term ) {
				$term_result = wp_insert_term( $name, $this->collection_taxonomy, array(
					'slug'        => $slug,
					'description' => $description,
				) );

				if ( is_wp_error( $term_result ) ) {
					continue;
				}

				$new_term_id = $term_result['term_id'];
			} else {
				$new_term_id = $target_term->term_id;
				wp_update_term( $new_term_id, $this->collection_taxonomy, array(
					'description' => $description,
				) );
			}

			update_term_meta( $new_term_id, 'collection_id', $collection_id );
			update_term_meta( $new_term_id, 'organizer_id', $organizer_id );
			update_term_meta( $new_term_id, 'collection_url', $collection_url );
			update_term_meta( $new_term_id, 'image_url', $image_url );

			$new_collection_ids[] = (int) $new_term_id;
		}

		return $new_collection_ids;
	}

}
