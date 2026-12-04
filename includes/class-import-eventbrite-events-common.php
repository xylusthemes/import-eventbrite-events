<?php
/**
 * Common functions class for WP Event aggregator.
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

class Import_Eventbrite_Events_Common {

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'setup_success_messages' ) );
		add_action( 'admin_init', array( $this, 'iee_set_default_options' ) );
		add_action( 'admin_init', array( $this, 'handle_listtable_oprations' ), 99 );
		add_action( 'admin_init', array( $this, 'handle_import_settings_submit' ), 99 );
		add_action( 'admin_init', array( $this, 'handle_ap_settings_submit' ), 99 );
		add_action( 'wp_ajax_iee_render_terms_by_plugin', array( $this, 'iee_render_terms_by_plugin' ) );
		add_action( 'tribe_events_single_event_after_the_meta', array( $this, 'iee_add_tec_ticket_section' ) );
		add_filter( 'the_content', array( $this, 'iee_add_em_add_ticket_section' ), 20 );
		add_action( 'ep_after_single_event_contant', array( $this, 'iee_add_eventprime_add_ticket_section' ) );
		add_filter( 'mc_event_content', array( $this, 'iee_add_my_calendar_ticket_section' ), 10, 4 );
		add_action( 'iee_render_pro_notice', array( $this, 'render_pro_notice' ) );
		add_action( 'admin_init', array( $this, 'iee_check_for_minimum_pro_version' ) );
		add_action( 'admin_init', array( $this, 'iee_redirect_after_activation' ) );
		add_filter( 'post_thumbnail_html', array( $this, 'iee_source_image_thumbnail_html' ), 10, 5 );
		add_action( 'eec_after_event_description', array( $this, 'iee_xec_render_ticket_section' ) );
		add_action( 'admin_init', array( $this, 'migrate_existing_cron_args' ) );
	}

	/**
	 * Convert description conditionally.
	 *
	 * @param string $post_description The post description.
	 * @return string
	 */
	public function convert_description( $post_description ) {
		global $iee_events;

		$post_description = wp_kses_post( (string) $post_description );

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( is_plugin_active( 'classic-editor/classic-editor.php' ) ) {
			return $post_description;
		}

		return $iee_events->htmltblock->convert( $post_description );
	}

	/**
	 * Migrate existing cron args from associative to indexed arrays to fix PHP 8 named parameter issues.
	 *
	 * @since 1.8.2
	 */
	public function migrate_existing_cron_args() {
		if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_option( 'iee_cron_args_migrated_v2' ) ) {
			return;
		}

		$crons = _get_cron_array();
		if ( empty( $crons ) ) {
			return;
		}

		$updated = false;
		foreach ( $crons as $timestamp => $cronhooks ) {
			if ( isset( $cronhooks['iee_run_scheduled_import'] ) ) {
				foreach ( $cronhooks['iee_run_scheduled_import'] as $key => $event ) {
					if ( isset( $event['args']['post_id'] ) ) {
						$post_id = $event['args']['post_id'];
						$new_args = array( (int) $post_id );

						wp_unschedule_event( $timestamp, 'iee_run_scheduled_import', $event['args'] );
						wp_schedule_event( $timestamp, $event['schedule'], 'iee_run_scheduled_import', $new_args );
						$updated = true;
					}
				}
			}
		}

		update_option( 'iee_cron_args_migrated_v2', true );
	}

	/**
	 * Render Import into plugin section at import screen.
	 *
	 * @since    1.0.0
	 * @param string $selected Selected suported plugin.
	 * @param array  $taxonomy_terms Terms of perticular taxonomy.
	 * @return void
	 */
	public function render_import_into_and_taxonomy( $selected = '', $taxonomy_terms = array() ) {

		$active_plugins = $this->get_active_supported_event_plugins();
		?>	
		<div class="iee-inner-main-section event_plugis_wrapper">
			<div class="iee-inner-section-1" >
				<span class="iee-title-text" ><?php esc_attr_e( 'Import into', 'import-eventbrite-events' ); ?></span>
			</div>
			<div class="iee-inner-section-2">
				<select name="event_plugin" class="eventbrite_event_plugin">
					<?php
					if ( ! empty( $active_plugins ) ) {
						foreach ( $active_plugins as $slug => $name ) {
							?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected, $slug ); ?>><?php echo esc_attr( $name ); ?></option>
							<?php
						}
					}
					?>
				</select>
			</div>
		</div>

		<div class="iee-inner-main-section event_cats_wrapper" >
			<div class="iee-inner-section-1" >
				<span class="iee-title-text" ><?php esc_attr_e( 'Event Categories for Event Import', 'import-eventbrite-events' ); ?>
					<span class="iee-tooltip">
						<div>
							<svg viewBox="0 0 20 20" fill="#000" xmlns="http://www.w3.org/2000/svg" class="iee-circle-question-mark">
								<path fill-rule="evenodd" clip-rule="evenodd" d="M1.6665 10.0001C1.6665 5.40008 5.39984 1.66675 9.99984 1.66675C14.5998 1.66675 18.3332 5.40008 18.3332 10.0001C18.3332 14.6001 14.5998 18.3334 9.99984 18.3334C5.39984 18.3334 1.6665 14.6001 1.6665 10.0001ZM10.8332 13.3334V15.0001H9.1665V13.3334H10.8332ZM9.99984 16.6667C6.32484 16.6667 3.33317 13.6751 3.33317 10.0001C3.33317 6.32508 6.32484 3.33341 9.99984 3.33341C13.6748 3.33341 16.6665 6.32508 16.6665 10.0001C16.6665 13.6751 13.6748 16.6667 9.99984 16.6667ZM6.6665 8.33341C6.6665 6.49175 8.15817 5.00008 9.99984 5.00008C11.8415 5.00008 13.3332 6.49175 13.3332 8.33341C13.3332 9.40251 12.6748 9.97785 12.0338 10.538C11.4257 11.0695 10.8332 11.5873 10.8332 12.5001H9.1665C9.1665 10.9824 9.9516 10.3806 10.6419 9.85148C11.1834 9.43642 11.6665 9.06609 11.6665 8.33341C11.6665 7.41675 10.9165 6.66675 9.99984 6.66675C9.08317 6.66675 8.33317 7.41675 8.33317 8.33341H6.6665Z" fill="currentColor"></path>
							</svg>
							<span class="iee-popper">
								<?php esc_attr_e( 'These categories are assign to imported event.', 'import-eventbrite-events' ); ?>
								<div class="iee-popper__arrow"></div>
							</span>
						</div>
					</span>
				</span>
			</div>
			<div class="iee-inner-section-2">
				<?php
				$taxo_cats = $taxo_tags = '';
				if ( ! empty( $taxonomy_terms ) && isset( $taxonomy_terms['cats'] ) ) {
					$taxo_cats = implode( ',', $taxonomy_terms['cats'] );
				}
				if ( ! empty( $taxonomy_terms ) && isset( $taxonomy_terms['tags'] ) ) {
					$taxo_tags = implode( ',', $taxonomy_terms['tags'] );
				}
				?>
				<input type="hidden" id="iee_taxo_cats" value="<?php echo esc_attr( $taxo_cats ); ?>" />
				<input type="hidden" id="iee_taxo_tags" value="<?php echo esc_attr( $taxo_tags ); ?>" />
				<div class="event_taxo_terms_wraper">

				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Make sure every default import setting exists in the database.
	 *
	 * The activation hook only runs `add_option()`, which is a no-op once the
	 * option already exists, so sites installed before a setting was introduced
	 * would otherwise never get it. Only missing keys are filled in, existing
	 * user choices are never overwritten.
	 *
	 * @since 1.0
	 * @return void
	 */
	public function iee_set_default_options() {
		if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved_options = get_option( IEE_OPTIONS );

		if ( ! is_array( $saved_options ) ) {
			$saved_options = array();
		}

		$defaults = iee_default_options();
		$missing  = array_diff_key( $defaults, $saved_options );

		if ( ! empty( $missing ) ) {
			update_option( IEE_OPTIONS, array_merge( $saved_options, $missing ) );
		}
	}

	/**
	 * Redirect after activate the plugin.
	 */
	public function iee_redirect_after_activation() {
		if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_option( 'iee_plugin_activated' ) ) {
			delete_option( 'iee_plugin_activated' );
			wp_safe_redirect( admin_url( 'admin.php?page=eventbrite_event&tab=iee_setup_wizard' ) );
			exit;
		}
	}

	/**
	 * Render Taxonomy Terms based on event import into Selection.
	 *
	 * @since 1.0
	 * @return void
	 */
	public function iee_render_terms_by_plugin() {
		global $iee_events;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}
		check_ajax_referer( 'iee_admin_ajax_nonce', 'nonce' );

		$event_plugin   = isset( $_REQUEST['event_plugin'] ) ? sanitize_key( wp_unslash( $_REQUEST['event_plugin'] ) ) : '';
		$active_plugins = $this->get_active_supported_event_plugins();
		$event_taxonomy = '';
		$taxo_cats      = array();
		$taxo_tags      = array();
		if ( isset( $_REQUEST['taxo_cats'] ) ) {
			$taxo_cats = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['taxo_cats'] ) ) ) );
		}
		if ( isset( $_REQUEST['taxo_tags'] ) ) {
			$taxo_tags = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['taxo_tags'] ) ) ) );
		}

		if ( ! empty( $event_plugin ) && array_key_exists( $event_plugin, $active_plugins ) && isset( $iee_events->$event_plugin ) && method_exists( $iee_events->$event_plugin, 'get_taxonomy' ) ) {
			$event_taxonomy = $iee_events->$event_plugin->get_taxonomy();
		}

		$terms = array();
		if ( '' !== $event_taxonomy ) {
			if ( taxonomy_exists( $event_taxonomy ) ) {
				$terms = get_terms( array( 'taxonomy'   => $event_taxonomy, 'hide_empty' => false, ) );
			}
		}
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
		?>
			<select name="event_cats[]" multiple="multiple">
				<?php foreach ( $terms as $term ) { ?>
					<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php if ( in_array( (int) $term->term_id, $taxo_cats, true ) ) { echo 'selected="selected"'; } ?> >
						<?php echo esc_html( $term->name ); ?>
					</option>
				<?php } ?> 
			</select>
			<?php
		}
		wp_die();
	}

	/**
	 * Get Active supported active plugins.
	 *
	 * @since  1.0.0
	 * @return array
	 */
	public function get_active_supported_event_plugins() {

		$supported_plugins = array();
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		// check The Events Calendar active or not if active add it into array.
		if ( class_exists( 'Tribe__Events__Main' ) ) {
			$supported_plugins['tec'] = __( 'The Events Calendar', 'import-eventbrite-events' );
		}

		// check Events Manager.
		if ( defined( 'EM_VERSION' ) ) {
			$supported_plugins['em'] = __( 'Events Manager', 'import-eventbrite-events' );
		}

		// Check event_organizer.
		if ( defined( 'EVENT_ORGANISER_VER' ) && defined( 'EVENT_ORGANISER_DIR' ) ) {
			$supported_plugins['event_organizer'] = __( 'Event Organiser', 'import-eventbrite-events' );
		}

		// check EventON.
		if ( class_exists( 'EventON' ) ) {
			$supported_plugins['eventon'] = __( 'EventON', 'import-eventbrite-events' );
		}

		// check EventPrime.
		if ( class_exists( 'Eventprime_Event_Calendar_Management_Admin' ) ) {
			$supported_plugins['eventprime'] = __( 'EventPrime', 'import-eventbrite-events' );
		}

		// check All in one Event Calendar
		if ( class_exists( 'Ai1ec_Event' ) ) {
			$supported_plugins['aioec'] = __( 'All in one Event Calendar', 'import-eventbrite-events' );
		}

		// check My Calendar
		if ( is_plugin_active( 'my-calendar/my-calendar.php' ) ) {
			$supported_plugins['my_calendar'] = __( 'My Calendar', 'import-eventbrite-events' );
		}

		// Check EE4
		if ( defined( 'EVENT_ESPRESSO_VERSION' ) && defined( 'EVENT_ESPRESSO_MAIN_FILE' ) ) {
			$supported_plugins['ee4'] = __( 'Event Espresso (EE4)', 'import-eventbrite-events' );
		}
		
		// Check Xylus Events Calendar
		if ( class_exists( 'Xylus_Events_Calendar' ) ) {
			$supported_plugins['xec'] = __( 'Easy Events Calendar', 'import-eventbrite-events' );
		}

		$iee_options       = get_option( IEE_OPTIONS );
		$deactive_ieevents = isset( $iee_options['deactive_ieevents'] ) ? $iee_options['deactive_ieevents'] : 'no';
		if ( $deactive_ieevents != 'yes' ) {
			$supported_plugins['iee'] = __( 'Eventbrite Events', 'import-eventbrite-events' );
		}
		$supported_plugins = apply_filters( 'iee_supported_plugins', $supported_plugins );
		return $supported_plugins;
	}

	/**
	 * Get event image URL.
	 *
	 * @since 1.8.0
	 * @param int    $event_id Event ID.
	 * @param string $fallback Fallback image URL.
	 * @return string Image URL.
	 */
	public function iee_get_event_image_url( $event_id = 0, $fallback = '' ) {
		$event_id = $event_id ? $event_id : get_the_ID();

		if ( ! $event_id ) {
			return $fallback;
		}

		$iee_options       = get_option( IEE_OPTIONS, array() );
		$skip_image_import = isset( $iee_options['skip_image_import'] ) ? $iee_options['skip_image_import'] : 'no';
		
		$source_image_url  = $this->iee_normalize_event_image_url( html_entity_decode( get_post_meta( $event_id, 'iee_event_image_url', true ), ENT_QUOTES, 'UTF-8' ) );

		if ( 'yes' === $skip_image_import && ! empty( $source_image_url ) ) {
			return $source_image_url;
		}

		
		if ( has_post_thumbnail( $event_id ) ) {
			$image_url = wp_get_attachment_image_src( get_post_thumbnail_id( $event_id ), 'full' );
			if ( ! empty( $image_url[0] ) ) {
				return $image_url[0];
			}
		}

		if ( ! empty( $source_image_url ) ) {
			return $source_image_url;
		}

		return $fallback;
	}

	/**
	 * Normalize Eventbrite image URLs before storing or rendering.
	 *
	 * @since 1.8.0
	 * @param string $image_url Image URL.
	 * @return string Image URL.
	 */
	public function iee_normalize_event_image_url( $image_url = '' ) {
		$image_url = trim( (string) $image_url );

		if ( empty( $image_url ) ) {
			return '';
		}

		// HTML entities decode karo pehle (&#038; → &)
		$image_url = html_entity_decode( $image_url, ENT_QUOTES, 'UTF-8' );

		if ( 0 === strpos( $image_url, '//' ) ) {
			$image_url = 'https:' . $image_url;
		}

		if ( preg_match( '#^[a-z][a-z0-9+\-.]*://#i', $image_url ) && ! preg_match( '#^https?://#i', $image_url ) ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $image_url ) ) {
			$image_url = ltrim( $image_url, '/' );
			if ( 0 === strpos( $image_url, 'img.evbuc.com/' ) || 0 === strpos( $image_url, 'cdn.evbuc.com/' ) ) {
				$image_url = 'https://' . $image_url;
			} else {
				$image_url = 'https://img.evbuc.com/' . $image_url;
			}
		}

		return esc_url_raw( $image_url );
	}

	/**
	 * Setup Featured image to events
	 *
	 * @since    1.0.0
	 * @param int    $event_id event id.
	 * @param string $image_url Image URL.
	 * @return int $attachment_id Attachment ID
	 */
	public function setup_featured_image_to_event( $event_id, $image_url = '' ) {
		if ( $image_url == '' ) {
			return;
		}
		$event = get_post( $event_id );
		if ( empty( $event ) ) {
			return;
		}

		$image_url = $this->iee_normalize_event_image_url( $image_url );
		$image_url = esc_url_raw( $image_url );
		if ( empty( $image_url ) || ! wp_http_validate_url( $image_url ) ) {
			return;
		}

		$iee_options       = get_option( IEE_OPTIONS, array() );
		$skip_image_import = isset( $iee_options['skip_image_import'] ) ? $iee_options['skip_image_import'] : 'no';
		if ( 'yes' === $skip_image_import ) {
			$image_url = html_entity_decode( $image_url, ENT_QUOTES, 'UTF-8' );
			$image_url = $this->iee_normalize_event_image_url( $image_url );
			update_post_meta( $event_id, 'iee_event_image_url', $image_url );
			delete_post_thumbnail( $event_id );
			return $image_url;
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$event_title = $event->post_title;

		if ( ! empty( $image_url ) ) {
			$without_ext = false;
			// Set variables for storage, fix file filename for query strings.
			preg_match( '/[^\?]+\.(jpe?g|jpe|gif|png|webp)\b/i', $image_url, $matches );
			if ( ! $matches ) {
				if(strpos($image_url, "https://cdn.evbuc.com") === 0 || strpos($image_url, "https://img.evbuc.com") === 0){
					$without_ext = true;
				}else{
					return new WP_Error( 'image_sideload_failed', __( 'Invalid image URL', 'import-eventbrite-events' ) );
				}
			}
			$small_thumbnail     = isset( $iee_options['small_thumbnail'] ) ? $iee_options['small_thumbnail'] : 'no';
			if( $small_thumbnail == 'yes'){
				$image_url       = str_replace( 'original.', 'logo.', $image_url );
			}

			$args = array(
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'fields'      => 'ids',
				'meta_query'  => array( // @codingStandardsIgnoreLine.
					array(
						'value' => $image_url,
						'key'   => '_iee_attachment_source',
					),
				),
			);

			$id  = 0;
			$ids = get_posts( $args ); // @codingStandardsIgnoreLine.
			if ( $ids ) {
				$id = current( $ids );
			}

			if ( $id && $id > 0 ) {
				set_post_thumbnail( $event_id, $id );
				return $id;
			}

			$file_array         = array();
			$file_array['name'] = $event->ID . '_image';
			if($without_ext === true){
				$file_array['name'] .= '.jpg';
			}else{
				$file_array['name'] .=  '_'.basename( $matches[0] );
			}

			// Download file to temp location.
			$file_array['tmp_name'] = download_url( $image_url );

			// If error storing temporarily, return the error.
			if ( is_wp_error( $file_array['tmp_name'] ) ) {
				return $file_array['tmp_name'];
			}

			// Do the validation and storage stuff.
			$att_id = media_handle_sideload( $file_array, $event_id, $event_title );

			// If error storing permanently, unlink.
			if ( is_wp_error( $att_id ) ) {
				wp_delete_file( $file_array['tmp_name'] );
				return $att_id;
			}

			if ( $att_id ) {
				set_post_thumbnail( $event_id, $att_id );
				update_post_meta( $event_id, 'iee_event_image_url', esc_url_raw( $image_url ) );
			}

			// Save attachment source for future reference.
			update_post_meta( $att_id, '_iee_attachment_source', $image_url );

			return $att_id;
		}
	}

	/**
	 * Display the saved source image URL as featured image HTML when media import is disabled.
	 *
	 * @since 1.8.0
	 * @param string       $html              Post thumbnail HTML.
	 * @param int          $post_id           Post ID.
	 * @param int          $post_thumbnail_id Post thumbnail ID.
	 * @param string|array $size              Requested image size.
	 * @param string|array $attr              Image attributes.
	 * @return string Post thumbnail HTML.
	 */
	public function iee_source_image_thumbnail_html( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
		$iee_options       = get_option( IEE_OPTIONS, array() );
		$skip_image_import = isset( $iee_options['skip_image_import'] ) ? $iee_options['skip_image_import'] : 'no';

		if ( 'yes' !== $skip_image_import ) {
			return $html;
		}

		$source_image_url = $this->iee_normalize_event_image_url( html_entity_decode( get_post_meta( $post_id, 'iee_event_image_url', true ), ENT_QUOTES, 'UTF-8' ) );
		if ( empty( $source_image_url ) ) {
			return $html;
		}

		$attributes = array(
			'src' => esc_url( $source_image_url ),
			'alt' => get_the_title( $post_id ),
		);

		if ( is_array( $attr ) ) {
			$attributes = array_merge( $attributes, $attr );
		}

		$image_html = '<img';
		foreach ( $attributes as $name => $value ) {
			$image_html .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}
		$image_html .= ' />';

		return $image_html;
	}

	public function iee_xec_render_ticket_section( $event_id ) {
		$event_origin = get_post_meta( $event_id, 'iee_event_origin', true );
		if ( $event_origin !== 'eventbrite' ) {
			return;
		}

		$eventbrite_id = get_post_meta( $event_id, 'iee_event_id', true );
		$series_id     = get_post_meta( $event_id, 'series_id', true );

		if ( ! empty( $series_id ) ) {
			$eventbrite_id = $series_id;
		}

		if ( empty( $eventbrite_id ) || ! is_numeric( $eventbrite_id ) ) {
			return;
		}

		if ( $this->iee_should_display_ticket_section( $event_id, $eventbrite_id ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $this->iee_get_ticket_section( $eventbrite_id, $event_id );
		}
	}

	/**
	 * Display Ticket Section after eventbrite events.
	 *
	 * @since 1.0.0
	 */
	public function iee_add_tec_ticket_section() {
		global $iee_events;
		$event_id            = get_the_ID();
		$xt_post_type        = get_post_type();
		$event_origin        = get_post_meta( $event_id, 'iee_event_origin', true );
		$eventbrite_event_id = get_post_meta( $event_id, 'iee_event_id', true );
		if ( $event_id > 0 ) {
			if ( $event_origin == 'eventbrite' ) {
				if ( isset( $iee_events->tec ) && $iee_events->tec->get_event_posttype() == $xt_post_type ) {
					$eventbrite_id = get_post_meta( $event_id, 'iee_event_id', true );
					$series_id  = get_post_meta( $event_id, 'series_id', true );
					if( !empty( $series_id ) ){
						$eventbrite_id = $series_id;
					}
					if ( $eventbrite_id && is_numeric( $eventbrite_id ) && $eventbrite_id > 0 ) {
						if ( $this->iee_should_display_ticket_section( $event_id, $eventbrite_id ) ) {
							$ticket_section = $this->iee_get_ticket_section( $eventbrite_id, $event_id );
							echo $ticket_section; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
					}
				}
			} elseif ( $eventbrite_event_id && $eventbrite_event_id > 0 && is_numeric( $eventbrite_event_id ) ) {
				if ( $this->iee_should_display_ticket_section( $event_id, $eventbrite_event_id ) ) {
					$ticket_section = $this->iee_get_ticket_section( $eventbrite_event_id,$event_id );
					echo $ticket_section; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
		}
	}

	/**
	 * Display Ticket Section after eventbrite events.
	 *
	 * @since 1.0.0
	 */
	public function iee_add_my_calendar_ticket_section( $details = '', $event = array(), $type = '', $time = '' ) {
		global $iee_events;
		$ticket_section = '';
		if ( $type == 'single' ) {
			$event_id     = $event->event_post;
			$eventbrite_id = get_post_meta( $event_id, 'iee_event_id', true );
			$xt_post_type = get_post_type( $event_id );
			$event_origin = get_post_meta( $event_id, 'iee_event_origin', true );
			if ( $event_id > 0 && $event_origin == 'eventbrite' ) {
				if ( isset($iee_events->my_calendar) && $iee_events->my_calendar->get_event_posttype() == $xt_post_type ) {
					$series_id  = get_post_meta( $event_id, 'series_id', true );
					if( !empty( $series_id ) ){
						$eventbrite_id = $series_id;
					}
					if ( $eventbrite_id && $eventbrite_id > 0 && is_numeric( $eventbrite_id ) ) {
						$ticket_section = $this->iee_get_ticket_section( $eventbrite_id, $event_id );
					}
				}
			}
		}
		if ( $this->iee_should_display_ticket_section( $event_id, $eventbrite_id ) ) {
			return $details . $ticket_section;
		} else {
			return $details;
		}
	}

	/**
	 * Get do not update data fields
	 *
	 * @since  1.5.3
	 * @return array
	 */
	public function iee_is_updatable( $field = '' ) {
		if ( empty( $field ) ){ return true; }
		if ( !iee_is_pro() ){ return true; }
		$iee_options = get_option( IEE_OPTIONS, array() );
		$eventbrite_options = isset( $iee_options['dont_update'] ) ? $iee_options['dont_update'] : array();
		if ( isset( $eventbrite_options[$field] ) &&  'yes' == $eventbrite_options[$field] ){
			return false;
		}
		return true;
	}

	/**
	 * Check whether ticket section should be displayed for given eventbrite event.
	 *
	 * The function will return true if the event is upcoming, or if the event is past and the option to display ticket section after event is enabled.
	 *
	 * @param int $event_id The ID of the event.
	 * @param int $eventbrite_id The ID of the eventbrite event.
	 *
	 * @return bool Whether the ticket section should be displayed.
	 */
	public function iee_should_display_ticket_section( $event_id, $eventbrite_id ) {
		if ( empty( $event_id ) || empty( $eventbrite_id ) || ! is_numeric( $eventbrite_id ) ) {
			return false;
		}

		$iee_ap_options = get_option( IEE_AP_OPTIONS );
		$display_after  = isset( $iee_ap_options['sbntb'] ) ? $iee_ap_options['sbntb'] : 'no';
		$end_ts         = get_post_meta( $event_id, 'end_ts', true );
		$current_time   = current_time( 'timestamp' );

		// Always show if event is upcoming.
		if ( $current_time <= $end_ts ) {
			return true;
		}

		// If event is past, show only if option is enabled.
		if ( $display_after === 'yes' ) {
			return true;
		}

		return false;
	}


	/**
	 * Add ticket section to Eventbrite event.
	 *
	 * @since    1.0.0
	 */
	public function iee_add_em_add_ticket_section( $content = '' ) {
		global $iee_events;

		if ( ! is_singular() ) {
			return $content;
		}

		$xt_post_type = get_post_type();
		$event_id     = get_the_ID();
		$event_origin = get_post_meta( $event_id, 'iee_event_origin', true );
		if ( $event_id > 0 && $event_origin == 'eventbrite' ) {
			if ( ( isset($iee_events->em) && $iee_events->em->get_event_posttype() == $xt_post_type ) || ( isset($iee_events->eventprime) && $iee_events->eventprime->get_event_posttype() == $xt_post_type ) || ( isset($iee_events->aioec) && $iee_events->aioec->get_event_posttype() == $xt_post_type ) || ( isset($iee_events->iee) && $iee_events->iee->get_event_posttype() == $xt_post_type ) || ( isset($iee_events->eventon) && $iee_events->eventon->get_event_posttype() == $xt_post_type ) || ( isset($iee_events->xec) && $iee_events->xec->get_event_posttype() == $xt_post_type ) ) {
				$iee_ap_options = get_option( IEE_AP_OPTIONS );
				$details_layout = isset( $iee_ap_options['details_layout'] ) ? $iee_ap_options['details_layout'] : 'default';
				
				// Do not automatically append ticket section if using Elementor or Gutenberg layouts in Pro, 
				// as these layouts have their own dedicated ticket section widget/block.
				if ( iee_is_pro() && ( $details_layout === 'elementor' || $details_layout === 'gutenberg' ) ) {
					return $content;
				}

				$eventbrite_id = get_post_meta( $event_id, 'iee_event_id', true );
				$series_id  = get_post_meta( $event_id, 'series_id', true );
				if( !empty( $series_id ) ){
					$eventbrite_id = $series_id;
				}
				if ( $eventbrite_id && $eventbrite_id > 0 && is_numeric( $eventbrite_id ) ) {			
					if ( $this->iee_should_display_ticket_section( $event_id, $eventbrite_id ) ) {
						$ticket_section = $this->iee_get_ticket_section( $eventbrite_id, $event_id );
						return $content . $ticket_section;
					} else {
						return $content;
					}
				}
			}
		}
		return $content;
	}

	/**
	 * Add ticket section to Eventbrite event.
	 *
	 * @since    1.0.0
	 */
	public function iee_add_eventprime_add_ticket_section() {
		global $iee_events;
		
		$xt_post_type = isset($iee_events->eventprime) ? $iee_events->eventprime->get_event_posttype() : '';
		$event_id     = isset( $_GET['event'] ) ?  esc_attr( sanitize_text_field( wp_unslash( $_GET['event'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$event_origin = get_post_meta( $event_id, 'iee_event_origin', true );
		if ( $event_id > 0 && $event_origin == 'eventbrite' ) {
			if ( ( isset($iee_events->eventprime) && $iee_events->eventprime->get_event_posttype() == $xt_post_type ) ) {
				$eventbrite_id = get_post_meta( $event_id, 'iee_event_id', true );
				$series_id     = get_post_meta( $event_id, 'series_id', true );
				if( !empty( $series_id ) ){
					$eventbrite_id = $series_id;
				}
				if ( $eventbrite_id && $eventbrite_id > 0 && is_numeric( $eventbrite_id ) ) {
					if ( $this->iee_should_display_ticket_section( $event_id, $eventbrite_id ) ) {
						$ticket_section = $this->iee_get_ticket_section( $eventbrite_id, $event_id  );
						echo $ticket_section; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
				}
			}
		}
	}

	/**
	 * Get Ticket Sectoin for eventbrite events.
	 *
	 * @since  1.1.0
	 * @return html
	 */
	public function iee_get_ticket_section( $eventbrite_id = 0, $event_id = 0 ) {
		$options = iee_get_import_options( 'eventbrite' );

		$enable_ticket_sec = isset( $options['enable_ticket_sec'] ) ? $options['enable_ticket_sec'] : 'no';
		$ticket_model = isset( $options['ticket_model'] ) ? $options['ticket_model'] : '0';
		if ( 'yes' != $enable_ticket_sec ) {
			return '';
		}

		if ( $eventbrite_id > 0 ) {
			ob_start();
			if( is_ssl() ){
				if('1'=== $ticket_model ){
					echo iee_model_checkout_markup( $eventbrite_id, $event_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}else{
					echo iee_nonmodel_checkout_markup( $eventbrite_id, $event_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			} else {
				?>
				<div class="eventbrite-ticket-section" style="width:100%; text-align:left;">
					<iframe id="eventbrite-tickets-<?php echo esc_attr( $eventbrite_id ); ?>" src="//www.eventbrite.com/tickets-external?eid=<?php echo esc_attr( $eventbrite_id ); ?>" style="width:100%;height:300px; border: 0px;"></iframe>
				</div>
				<?php
			}
			$ticket = ob_get_clean();
			return $ticket;
		} else {
			return '';
		}

	}

	/**
	 * Check if user has minimum pro version.
	 *
	 * @since    1.6
	 * @return void
	 */
	public function iee_check_for_minimum_pro_version() {
		if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( defined( 'IEEPRO_VERSION' ) ) {
			if ( version_compare( IEEPRO_VERSION, IEE_MIN_PRO_VERSION, '<' ) ) {
				global $iee_warnings;
				$iee_warnings[] = __( 'Your current "Import Eventbrite Pro" add-on is not compatible with the Free plugin. Please Upgrade Pro latest to work event importing Flawlessly.', 'import-eventbrite-events' );
			}
		}
	}

	/**
	 * Format events arguments as per TEC
	 *
	 * @since    1.0.0
	 * @param array $eventbrite_event Eventbrite event.
	 * @return array
	 */
	public function display_import_success_message( $import_data = array(), $import_args = array(), $schedule_post = '', $error_reason = '' ) {
		global $iee_success_msg, $iee_errors;
		if ( ! empty( $iee_errors ) ) {
			return;
		}

		$import_status = $import_ids = array();
		if( !empty( $import_data ) ){
			foreach ( $import_data as $key => $value ) {
				if ( $value['status'] == 'created' ) {
					$import_status['created'][] = $value;
				} elseif ( $value['status'] == 'updated' ) {
					$import_status['updated'][] = $value;
				} elseif ( $value['status'] == 'skipped' ) {
					$import_status['skipped'][] = $value;
				} elseif ( $value['status'] == 'skip_trash' ) {
					$import_status['skip_trash'][] = $value;
				}
				if ( isset( $value['id'] ) ) {
					$import_ids[] = $value['id'];
				}
			}	
		}
		
		$created = $updated = $skipped = $skip_trash = 0;
		$created = isset( $import_status['created'] ) ? count( $import_status['created'] ) : 0;
		$updated = isset( $import_status['updated'] ) ? count( $import_status['updated'] ) : 0;
		$skipped = isset( $import_status['skipped'] ) ? count( $import_status['skipped'] ) : 0;
		$skip_trash = isset( $import_status['skip_trash'] ) ? count( $import_status['skip_trash'] ) : 0;

		$success_message = esc_html__( 'Event(s) are imported successfully.', 'import-eventbrite-events' ) . "<br>";
		if ( $created > 0 ) {
			// translators: %d: Number of events created.
			$success_message .= "<strong>" . sprintf( __( '%d Created', 'import-eventbrite-events' ), $created ) . "</strong><br>";
		}
		if ( $updated > 0 ) {
			// translators: %d: Number of events Updated.
			$success_message .= "<strong>" . sprintf( __( '%d Updated', 'import-eventbrite-events' ), $updated ) . "</strong><br>";
		}
		if ( $skipped > 0 ) {
			// translators: %d: Number of events Skipped.
			$success_message .= "<strong>" . sprintf( __( '%d Skipped (Already exists)', 'import-eventbrite-events' ), $skipped ) . "</strong><br>";
		}
		if ( $skip_trash > 0 ) {
			// translators: %d: Number of events Skipped.
			$success_message .= "<strong>" . sprintf( __( '%d Skipped (Already exists in Trash )', 'import-eventbrite-events' ), $skip_trash ) . "</strong><br>";
		}
		if ( !empty( $error_reason ) ) {
			// translators: %d: Number of events error.
			$success_message .= "<strong>" . sprintf( __( '%d ', 'import-eventbrite-events' ), $error_reason ) . "</strong><br>"; // phpcs:ignore WordPress.WP.I18n.NoEmptyStrings
		}
		$iee_success_msg[]    = $success_message;

		if ( $schedule_post != '' && $schedule_post > 0 ) {
			$temp_title = get_the_title( $schedule_post );
		} else {
			$temp_title = 'Manual Import';
		}
		$nothing_to_import = false;
		if($created == 0 && $updated == 0 && $skipped == 0 && $skip_trash == 0 ){
			$nothing_to_import = true;
		}

		if ( $created > 0 || $updated > 0 || $skipped > 0 || $nothing_to_import) {
			$insert_args = array(
				'post_type'   => 'iee_import_history',
				'post_status' => 'publish',
				'post_title'  => $temp_title . ' - ' . ucfirst( $import_args['import_origin'] ),
			);

			$insert = wp_insert_post( $insert_args, true );
			if ( ! is_wp_error( $insert ) ) {
				update_post_meta( $insert, 'import_origin', $import_args['import_origin'] );
				update_post_meta( $insert, 'created', $created );
				update_post_meta( $insert, 'updated', $updated );
				update_post_meta( $insert, 'skipped', $skipped );
				update_post_meta( $insert, 'skip_trash', $skip_trash );
				update_post_meta( $insert, 'nothing_to_import', $nothing_to_import );
				update_post_meta( $insert, 'error_reason', $error_reason );
				update_post_meta( $insert, 'imported_data', $import_data );
				update_post_meta( $insert, 'import_data', $import_args );
				if ( $schedule_post != '' && $schedule_post > 0 ) {
					update_post_meta( $insert, 'schedule_import_id', $schedule_post );
				}
			}
		}
	}

	/**
	 * Sanitize centralized event data array before storing.
	 *
	 * @param array $centralize_array Centralized event data.
	 * @return array
	 */
	public function sanitize_centralize_array( $centralize_array ) {
		if ( ! is_array( $centralize_array ) ) {
			return array();
		}

		if ( isset( $centralize_array['name'] ) ) {
			$centralize_array['name'] = sanitize_text_field( (string) $centralize_array['name'] );
		}
		if ( isset( $centralize_array['description'] ) ) {
			$centralize_array['description'] = wp_kses_post( (string) $centralize_array['description'] );
		}
		if ( isset( $centralize_array['url'] ) ) {
			$centralize_array['url'] = esc_url_raw( (string) $centralize_array['url'] );
		}
		if ( isset( $centralize_array['image_url'] ) ) {
			$centralize_array['image_url'] = esc_url_raw( (string) $centralize_array['image_url'] );
		}
		if ( isset( $centralize_array['video_url'] ) ) {
			$centralize_array['video_url'] = esc_url_raw( (string) $centralize_array['video_url'] );
		}
		if ( isset( $centralize_array['gallery'] ) && is_array( $centralize_array['gallery'] ) ) {
			$centralize_array['gallery'] = array_values( array_filter( array_map( 'esc_url_raw', $centralize_array['gallery'] ) ) );
		}
		if ( isset( $centralize_array['faqs'] ) && is_array( $centralize_array['faqs'] ) ) {
			foreach ( $centralize_array['faqs'] as $idx => $faq ) {
				if ( is_array( $faq ) ) {
					if ( isset( $faq['question'] ) ) {
						$centralize_array['faqs'][ $idx ]['question'] = sanitize_text_field( (string) $faq['question'] );
					}
					if ( isset( $faq['answer'] ) ) {
						$centralize_array['faqs'][ $idx ]['answer'] = wp_kses_post( (string) $faq['answer'] );
					}
				}
			}
		}

		if ( isset( $centralize_array['organizer'] ) && is_array( $centralize_array['organizer'] ) ) {
			$org = $centralize_array['organizer'];
			if ( isset( $org['name'] ) ) {
				$org['name'] = sanitize_text_field( (string) $org['name'] );
			}
			if ( isset( $org['email'] ) ) {
				$org['email'] = sanitize_email( (string) $org['email'] );
			}
			if ( isset( $org['url'] ) ) {
				$org['url'] = esc_url_raw( (string) $org['url'] );
			}
			if ( isset( $org['phone'] ) ) {
				$org['phone'] = sanitize_text_field( (string) $org['phone'] );
			}
			if ( isset( $org['ID'] ) ) {
				$org['ID'] = sanitize_text_field( (string) $org['ID'] );
			}
			$centralize_array['organizer'] = $org;
		}

		if ( isset( $centralize_array['location'] ) && is_array( $centralize_array['location'] ) ) {
			$loc = $centralize_array['location'];
			foreach ( array( 'ID', 'name', 'full_address', 'address_1', 'address_2', 'city', 'state', 'country', 'zip' ) as $text_key ) {
				if ( isset( $loc[ $text_key ] ) ) {
					$loc[ $text_key ] = sanitize_text_field( (string) $loc[ $text_key ] );
				}
			}
			if ( isset( $loc['url'] ) ) {
				$loc['url'] = esc_url_raw( (string) $loc['url'] );
			}
			foreach ( array( 'lat', 'long' ) as $coord_key ) {
				if ( isset( $loc[ $coord_key ] ) ) {
					$loc[ $coord_key ] = is_numeric( $loc[ $coord_key ] ) ? (string) $loc[ $coord_key ] : '';
				}
			}
			$centralize_array['location'] = $loc;
		}

		return $centralize_array;
	}

	/**
	 * Get Import events into selected destination.
	 *
	 * @since  1.0.0
	 * @return array
	 */
	public function import_events_into( $centralize_array, $event_args ) {
		global $iee_events;
		$import_result     = array();
		$centralize_array  = $this->sanitize_centralize_array( $centralize_array );
		$event_import_into = isset( $event_args['import_into'] ) ? sanitize_key( $event_args['import_into'] ) : 'tec';
		if ( ! empty( $event_import_into ) && isset( $iee_events->$event_import_into ) && method_exists( $iee_events->$event_import_into, 'import_event' ) ) {
			$import_result = $iee_events->$event_import_into->import_event( $centralize_array, $event_args );
		}
		return $import_result;
	}

	/**
	 * Render import Frequency
	 *
	 * @since   1.0.0
	 * @return  void
	 */
	function render_import_frequency( $selected = 'daily' ) {
		?>
		<select name="import_frequency" class="import_frequency" <?php if ( ! iee_is_pro() ) { echo 'disabled="disabled"'; } ?> >
			<option value='hourly' <?php selected( $selected, 'hourly' ); ?>>
				<?php esc_html_e( 'Once Hourly', 'import-eventbrite-events' ); ?>
			</option>
			<option value='twicedaily' <?php selected( $selected, 'twicedaily' ); ?>>
				<?php esc_html_e( 'Twice Daily', 'import-eventbrite-events' ); ?>
			</option>
			<option value="daily" <?php selected( $selected, 'daily' ); ?>>
				<?php esc_html_e( 'Once Daily', 'import-eventbrite-events' ); ?>
			</option>
			<option value="weekly" <?php selected( $selected, 'weekly' ); ?>>
				<?php esc_html_e( 'Once Weekly', 'import-eventbrite-events' ); ?>
			</option>
			<option value="monthly" <?php selected( $selected, 'monthly' ); ?>>
				<?php esc_html_e( 'Once a Month', 'import-eventbrite-events' ); ?>
			</option>
		</select>
		<?php
	}

	/**
	 * Render import type, one time or scheduled
	 *
	 * @since   1.0.0
	 * @return  void
	 */
	function render_import_type() {
		?>
		<select name="import_type" id="import_type" <?php if ( ! iee_is_pro() ) { echo 'disabled="disabled"'; } ?> >
			<option value="onetime" ><?php esc_attr_e( 'One-time Import', 'import-eventbrite-events' ); ?></option>
			<option value="scheduled" <?php if ( ! iee_is_pro() ) { echo 'disabled="disabled"  selected="selected"'; } ?> >
				<?php esc_attr_e( 'Scheduled Import', 'import-eventbrite-events' ); ?>
			</option>
		</select>
		<span class="hide_frequency">
			<?php $this->render_import_frequency(); ?>
		</span>
		<?php do_action( 'iee_render_pro_notice' ); ?>
		<?php
	}

	/**
	 * Clean URL.
	 *
	 * @since 1.0.0
	 */
	function clean_url( $url ) {

		$url = str_replace( '&amp;#038;', '&', $url );
		$url = str_replace( '&#038;', '&', $url );
		return $url;

	}

	/**
	 * Get UTC offset
	 *
	 * @since    1.0.0
	 */
	function get_utc_offset( $datetime ) {
		try {
			$datetime = new DateTime( $datetime );
		} catch ( Exception $e ) {
			return '';
		}

		$timezone = $datetime->getTimezone();
		$offset   = $timezone->getOffset( $datetime ) / 60 / 60;

		if ( $offset >= 0 ) {
			$offset = '+' . $offset;
		}

		return 'UTC' . $offset;
	}

	/**
	 * Render dropdown for Imported event status.
	 *
	 * @since 1.0
	 * @return void
	 */
	function render_eventstatus_input( $selected = 'publish' ) {
		?>
		<div class="iee-inner-main-section event_status_wrapper" >
			<div class="iee-inner-section-1" >
				<span class="iee-title-text" ><?php esc_attr_e( 'Status', 'import-eventbrite-events' ); ?></span>
			</div>
			<div class="iee-inner-section-2">
				<select name="event_status" >
					<option value="publish" <?php selected( $selected, 'publish' ); ?> >
						<?php esc_html_e( 'Published', 'import-eventbrite-events' ); ?>
					</option>
					<option value="pending" <?php selected( $selected, 'pending' ); ?>>
						<?php esc_html_e( 'Pending', 'import-eventbrite-events' ); ?>
					</option>
					<option value="draft" <?php selected( $selected, 'draft' ); ?>>
						<?php esc_html_e( 'Draft', 'import-eventbrite-events' ); ?>
					</option>
				</select>
			</div>
		</div>
		<?php
	}

	/**
	 * remove query string from URL.
	 *
	 * @since 1.0.0
	 */
	function convert_datetime_to_db_datetime( $datetime ) {
		try {
			$datetime = new DateTime( $datetime );
			return $datetime->format( 'Y-m-d H:i:s' );
		} catch ( Exception $e ) {
			return $datetime;
		}
	}

	/**
	 * Check for Existing Event
	 *
	 * @since    1.0.0
	 * @param int $event_id event id.
	 * @return /boolean
	 */
	public function get_event_by_event_id( $post_type, $event_id ) {
		global $wpdb;
		$iee_options       = get_option( IEE_OPTIONS );
		$skip_trash        = isset( $iee_options['skip_trash'] ) ? $iee_options['skip_trash'] : 'no';
		if( $skip_trash === 'yes' ){
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$get_post_id = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT ' . $wpdb->prefix . 'posts.ID FROM ' . $wpdb->prefix . 'posts, ' . $wpdb->prefix . 'postmeta WHERE ' . $wpdb->prefix . 'posts.post_type = %s AND ' . $wpdb->prefix . 'postmeta.post_id = ' . $wpdb->prefix . 'posts.ID AND (' . $wpdb->prefix . 'postmeta.meta_key = %s AND ' . $wpdb->prefix . 'postmeta.meta_value = %s ) LIMIT 1',
					$post_type,
					'iee_event_id',
					$event_id
				)
			);
		}else{
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$get_post_id = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT ' . $wpdb->prefix . 'posts.ID FROM ' . $wpdb->prefix . 'posts, ' . $wpdb->prefix . 'postmeta WHERE ' . $wpdb->prefix . 'posts.post_type = %s AND ' . $wpdb->prefix . 'postmeta.post_id = ' . $wpdb->prefix . 'posts.ID AND ' . $wpdb->prefix . 'posts.post_status != %s AND (' . $wpdb->prefix . 'postmeta.meta_key = %s AND ' . $wpdb->prefix . 'postmeta.meta_value = %s ) LIMIT 1',
					$post_type,
					'trash',
					'iee_event_id',
					$event_id
				)
			);
		}

		if ( !empty( $get_post_id[0] ) ) {
			return $get_post_id[0];
		}
		return false;
	}
	
	/**
	 * Get discount code for eventbrite event.
	 *
	 * @since 1.0.0
	 */
	public function get_event_discount_code( $event_id, $organization_id ) {

		$discount_code          = '';
		$eventbrite_dc_url      = 'https://www.eventbrite.com/e/api/' . $event_id . '/ticket-information?organizationId=' . $organization_id;
		$eventbrite_dc_response = wp_safe_remote_get( $eventbrite_dc_url, array( 'headers' => array( 'Content-Type' => 'application/json' ), 'timeout' => 20 ) );
		if ( ! is_wp_error( $eventbrite_dc_response ) && 200 === wp_remote_retrieve_response_code( $eventbrite_dc_response ) ) {
			$event_d_code  = json_decode( wp_remote_retrieve_body( $eventbrite_dc_response ) );
			if ( is_object( $event_d_code ) ) {
				$discount_code = $event_d_code->appliedPromoCode ?? '';
			}
		}
		return $discount_code;
	}

	/**
	 * Display upgrade to pro notice in form.
	 *
	 * @since 1.0.0
	 */
	public function render_pro_notice() {
		if ( ! iee_is_pro() ) {
		?>
		<div class="iee-blur-filter-cta" >
				<span style="color: red"><?php echo esc_html_e( 'Available in Pro version.', 'import-eventbrite-events' ); ?> </span><a href="<?php echo esc_url(IEE_PLUGIN_BUY_NOW_URL); ?>"><?php echo esc_html_e( 'Upgrade to PRO', 'import-eventbrite-events' ); ?></a>
			</div>
		<?php
		}
	}

	/**
	 * Get Active supported active plugins.
	 *
	 * @since  1.0.0
	 * @return array
	 */
	public function iee_get_country_code( $country ) {
		if ( $country == '' ) {
			return '';
		}

		$countries = array(
			'AF' => 'AFGHANISTAN',
			'AL' => 'ALBANIA',
			'DZ' => 'ALGERIA',
			'AS' => 'AMERICAN SAMOA',
			'AD' => 'ANDORRA',
			'AO' => 'ANGOLA',
			'AI' => 'ANGUILLA',
			'AQ' => 'ANTARCTICA',
			'AG' => 'ANTIGUA AND BARBUDA',
			'AR' => 'ARGENTINA',
			'AM' => 'ARMENIA',
			'AW' => 'ARUBA',
			'AU' => 'AUSTRALIA',
			'AT' => 'AUSTRIA',
			'AZ' => 'AZERBAIJAN',
			'BS' => 'BAHAMAS',
			'BH' => 'BAHRAIN',
			'BD' => 'BANGLADESH',
			'BB' => 'BARBADOS',
			'BY' => 'BELARUS',
			'BE' => 'BELGIUM',
			'BZ' => 'BELIZE',
			'BJ' => 'BENIN',
			'BM' => 'BERMUDA',
			'BT' => 'BHUTAN',
			'BO' => 'BOLIVIA',
			'BA' => 'BOSNIA AND HERZEGOVINA',
			'BW' => 'BOTSWANA',
			'BV' => 'BOUVET ISLAND',
			'BR' => 'BRAZIL',
			'IO' => 'BRITISH INDIAN OCEAN TERRITORY',
			'BN' => 'BRUNEI DARUSSALAM',
			'BG' => 'BULGARIA',
			'BF' => 'BURKINA FASO',
			'BI' => 'BURUNDI',
			'KH' => 'CAMBODIA',
			'CM' => 'CAMEROON',
			'CA' => 'CANADA',
			'CV' => 'CAPE VERDE',
			'KY' => 'CAYMAN ISLANDS',
			'CF' => 'CENTRAL AFRICAN REPUBLIC',
			'TD' => 'CHAD',
			'CL' => 'CHILE',
			'CN' => 'CHINA',
			'CX' => 'CHRISTMAS ISLAND',
			'CC' => 'COCOS (KEELING) ISLANDS',
			'CO' => 'COLOMBIA',
			'KM' => 'COMOROS',
			'CG' => 'CONGO',
			'CD' => 'CONGO, THE DEMOCRATIC REPUBLIC OF THE',
			'CK' => 'COOK ISLANDS',
			'CR' => 'COSTA RICA',
			'CI' => 'COTE D IVOIRE',
			'HR' => 'CROATIA',
			'CU' => 'CUBA',
			'CY' => 'CYPRUS',
			'CZ' => 'CZECH REPUBLIC',
			'DK' => 'DENMARK',
			'DJ' => 'DJIBOUTI',
			'DM' => 'DOMINICA',
			'DO' => 'DOMINICAN REPUBLIC',
			'TP' => 'EAST TIMOR',
			'EC' => 'ECUADOR',
			'EG' => 'EGYPT',
			'SV' => 'EL SALVADOR',
			'GQ' => 'EQUATORIAL GUINEA',
			'ER' => 'ERITREA',
			'EE' => 'ESTONIA',
			'ET' => 'ETHIOPIA',
			'FK' => 'FALKLAND ISLANDS (MALVINAS)',
			'FO' => 'FAROE ISLANDS',
			'FJ' => 'FIJI',
			'FI' => 'FINLAND',
			'FR' => 'FRANCE',
			'GF' => 'FRENCH GUIANA',
			'PF' => 'FRENCH POLYNESIA',
			'TF' => 'FRENCH SOUTHERN TERRITORIES',
			'GA' => 'GABON',
			'GM' => 'GAMBIA',
			'GE' => 'GEORGIA',
			'DE' => 'GERMANY',
			'GH' => 'GHANA',
			'GI' => 'GIBRALTAR',
			'GR' => 'GREECE',
			'GL' => 'GREENLAND',
			'GD' => 'GRENADA',
			'GP' => 'GUADELOUPE',
			'GU' => 'GUAM',
			'GT' => 'GUATEMALA',
			'GN' => 'GUINEA',
			'GW' => 'GUINEA-BISSAU',
			'GY' => 'GUYANA',
			'HT' => 'HAITI',
			'HM' => 'HEARD ISLAND AND MCDONALD ISLANDS',
			'VA' => 'HOLY SEE (VATICAN CITY STATE)',
			'HN' => 'HONDURAS',
			'HK' => 'HONG KONG',
			'HU' => 'HUNGARY',
			'IS' => 'ICELAND',
			'IN' => 'INDIA',
			'ID' => 'INDONESIA',
			'IR' => 'IRAN, ISLAMIC REPUBLIC OF',
			'IQ' => 'IRAQ',
			'IE' => 'IRELAND',
			'IL' => 'ISRAEL',
			'IT' => 'ITALY',
			'JM' => 'JAMAICA',
			'JP' => 'JAPAN',
			'JO' => 'JORDAN',
			'KZ' => 'KAZAKSTAN',
			'KE' => 'KENYA',
			'KI' => 'KIRIBATI',
			'KP' => 'KOREA DEMOCRATIC PEOPLES REPUBLIC OF',
			'KR' => 'KOREA REPUBLIC OF',
			'KW' => 'KUWAIT',
			'KG' => 'KYRGYZSTAN',
			'LA' => 'LAO PEOPLES DEMOCRATIC REPUBLIC',
			'LV' => 'LATVIA',
			'LB' => 'LEBANON',
			'LS' => 'LESOTHO',
			'LR' => 'LIBERIA',
			'LY' => 'LIBYAN ARAB JAMAHIRIYA',
			'LI' => 'LIECHTENSTEIN',
			'LT' => 'LITHUANIA',
			'LU' => 'LUXEMBOURG',
			'MO' => 'MACAU',
			'MK' => 'MACEDONIA, THE FORMER YUGOSLAV REPUBLIC OF',
			'MG' => 'MADAGASCAR',
			'MW' => 'MALAWI',
			'MY' => 'MALAYSIA',
			'MV' => 'MALDIVES',
			'ML' => 'MALI',
			'MT' => 'MALTA',
			'MH' => 'MARSHALL ISLANDS',
			'MQ' => 'MARTINIQUE',
			'MR' => 'MAURITANIA',
			'MU' => 'MAURITIUS',
			'YT' => 'MAYOTTE',
			'MX' => 'MEXICO',
			'FM' => 'MICRONESIA, FEDERATED STATES OF',
			'MD' => 'MOLDOVA, REPUBLIC OF',
			'MC' => 'MONACO',
			'MN' => 'MONGOLIA',
			'MS' => 'MONTSERRAT',
			'MA' => 'MOROCCO',
			'MZ' => 'MOZAMBIQUE',
			'MM' => 'MYANMAR',
			'NA' => 'NAMIBIA',
			'NR' => 'NAURU',
			'NP' => 'NEPAL',
			'NL' => 'NETHERLANDS',
			'AN' => 'NETHERLANDS ANTILLES',
			'NC' => 'NEW CALEDONIA',
			'NZ' => 'NEW ZEALAND',
			'NI' => 'NICARAGUA',
			'NE' => 'NIGER',
			'NG' => 'NIGERIA',
			'NU' => 'NIUE',
			'NF' => 'NORFOLK ISLAND',
			'MP' => 'NORTHERN MARIANA ISLANDS',
			'NO' => 'NORWAY',
			'OM' => 'OMAN',
			'PK' => 'PAKISTAN',
			'PW' => 'PALAU',
			'PS' => 'PALESTINIAN TERRITORY, OCCUPIED',
			'PA' => 'PANAMA',
			'PG' => 'PAPUA NEW GUINEA',
			'PY' => 'PARAGUAY',
			'PE' => 'PERU',
			'PH' => 'PHILIPPINES',
			'PN' => 'PITCAIRN',
			'PL' => 'POLAND',
			'PT' => 'PORTUGAL',
			'PR' => 'PUERTO RICO',
			'QA' => 'QATAR',
			'RE' => 'REUNION',
			'RO' => 'ROMANIA',
			'RU' => 'RUSSIAN FEDERATION',
			'RW' => 'RWANDA',
			'SH' => 'SAINT HELENA',
			'KN' => 'SAINT KITTS AND NEVIS',
			'LC' => 'SAINT LUCIA',
			'PM' => 'SAINT PIERRE AND MIQUELON',
			'VC' => 'SAINT VINCENT AND THE GRENADINES',
			'WS' => 'SAMOA',
			'SM' => 'SAN MARINO',
			'ST' => 'SAO TOME AND PRINCIPE',
			'SA' => 'SAUDI ARABIA',
			'SN' => 'SENEGAL',
			'SC' => 'SEYCHELLES',
			'SL' => 'SIERRA LEONE',
			'SG' => 'SINGAPORE',
			'SK' => 'SLOVAKIA',
			'SI' => 'SLOVENIA',
			'SB' => 'SOLOMON ISLANDS',
			'SO' => 'SOMALIA',
			'ZA' => 'SOUTH AFRICA',
			'GS' => 'SOUTH GEORGIA AND THE SOUTH SANDWICH ISLANDS',
			'ES' => 'SPAIN',
			'LK' => 'SRI LANKA',
			'SD' => 'SUDAN',
			'SR' => 'SURINAME',
			'SJ' => 'SVALBARD AND JAN MAYEN',
			'SZ' => 'SWAZILAND',
			'SE' => 'SWEDEN',
			'CH' => 'SWITZERLAND',
			'SY' => 'SYRIAN ARAB REPUBLIC',
			'TW' => 'TAIWAN, PROVINCE OF CHINA',
			'TJ' => 'TAJIKISTAN',
			'TZ' => 'TANZANIA, UNITED REPUBLIC OF',
			'TH' => 'THAILAND',
			'TG' => 'TOGO',
			'TK' => 'TOKELAU',
			'TO' => 'TONGA',
			'TT' => 'TRINIDAD AND TOBAGO',
			'TN' => 'TUNISIA',
			'TR' => 'TURKEY',
			'TM' => 'TURKMENISTAN',
			'TC' => 'TURKS AND CAICOS ISLANDS',
			'TV' => 'TUVALU',
			'UG' => 'UGANDA',
			'UA' => 'UKRAINE',
			'AE' => 'UNITED ARAB EMIRATES',
			'GB' => 'UNITED KINGDOM',
			'US' => 'UNITED STATES',
			'UM' => 'UNITED STATES MINOR OUTLYING ISLANDS',
			'UY' => 'URUGUAY',
			'UZ' => 'UZBEKISTAN',
			'VU' => 'VANUATU',
			'VE' => 'VENEZUELA',
			'VN' => 'VIET NAM',
			'VG' => 'VIRGIN ISLANDS, BRITISH',
			'VI' => 'VIRGIN ISLANDS, U.S.',
			'WF' => 'WALLIS AND FUTUNA',
			'EH' => 'WESTERN SAHARA',
			'YE' => 'YEMEN',
			'YU' => 'YUGOSLAVIA',
			'ZM' => 'ZAMBIA',
			'ZW' => 'ZIMBABWE',
		);

		foreach ( $countries as $code => $name ) {
			if ( strtoupper( $country ) == $name ) {
				return $code;
			}
		}
		return $country;
	}

	/**
	 * Setup Success messages.
	 *
	 * @since    1.0.0
	 */
	public function setup_success_messages() {
		global $iee_success_msg;
		if ( isset( $_GET['iee_msg'] ) && $_GET['iee_msg'] != '' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			switch ( $_GET['iee_msg'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				case 'import_del':
					$iee_success_msg[] = esc_html__( 'Scheduled import deleted successfully.', 'import-eventbrite-events' );
					break;

				case 'import_dels':
					$iee_success_msg[] = esc_html__( 'Scheduled imports are deleted successfully.', 'import-eventbrite-events' );
					break;

				case 'import_success':
					$iee_success_msg[] = esc_html__( 'Scheduled import has been run successfully.', 'import-eventbrite-events' );
					break;

				case 'history_del':
					$iee_success_msg[] = esc_html__( 'Import history deleted successfully.', 'import-eventbrite-events' );
					break;

				case 'history_dels':
					$iee_success_msg[] = esc_html__( 'Import histories are deleted successfully.', 'import-eventbrite-events' );
					break;

				case 'upgrade_finish':
					$iee_success_msg[] = esc_html__( 'Update has been finish successfully.', 'import-eventbrite-events' );
					break;

				case 'ieesiu_success':
					$iee_success_msg[] = esc_html__( 'Scheduled import has been updated successfully.', 'import-eventbrite-events' );
					break;

				default:
					$iee_success_msg[] = esc_html__( 'Scheduled imports are deleted successfully.', 'import-eventbrite-events' );
					break;
			}
		}
	}

	/**
	 * Delete scheduled import from list table.
	 *
	 * @since    1.0.0
	 */
	public function handle_listtable_oprations() {

		global $iee_success_msg;
		if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_GET['iee_action'] ) && $_GET['iee_action'] == 'iee_simport_delete' && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'iee_delete_import_nonce' ) ) {
			$import_id   = isset( $_GET['import_id'] ) ? absint( wp_unslash( $_GET['import_id'] ) ) : 0;
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'eventbrite_event';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scheduled';
			$wp_redirect = admin_url( 'admin.php?page=' . $page );
			if ( $import_id > 0 && 'iee_scheduled_import' === get_post_type( $import_id ) ) {
				wp_clear_scheduled_hook( 'iee_run_scheduled_import', array( (int) $import_id ) );
				wp_delete_post( $import_id, true );
				$query_args = array(
					'iee_msg' => 'import_del',
					'tab'     => $tab,
				);
				wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
				exit;
			}
		}

		if ( isset( $_GET['iee_action'] ) && $_GET['iee_action'] == 'iee_history_delete' && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'iee_delete_history_nonce' ) ) {
			$history_id  = isset( $_GET['history_id'] ) ? absint( wp_unslash( $_GET['history_id'] ) ) : 0;
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'eventbrite_event';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'history';
			$wp_redirect = admin_url( 'admin.php?page=' . $page );
			if ( $history_id > 0 && 'iee_import_history' === get_post_type( $history_id ) ) {
				wp_delete_post( $history_id, true );
				$query_args = array(
					'iee_msg' => 'history_del',
					'tab'     => $tab,
				);
				wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
				exit;
			}
		}

		if ( isset( $_GET['iee_action'] ) && $_GET['iee_action'] == 'iee_run_import' && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'iee_run_import_nonce' ) ) {
			$import_id   = isset( $_GET['import_id'] ) ? absint( wp_unslash( $_GET['import_id'] ) ) : 0;
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'eventbrite_event';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scheduled';
			$paged       = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 0;
			$wp_redirect = admin_url( 'admin.php?page=' . $page );
			if ( $import_id > 0 && 'iee_scheduled_import' === get_post_type( $import_id ) ) {
				do_action( 'iee_run_scheduled_import', $import_id );
				$query_args = array(
					'iee_msg' => 'import_success',
					'tab'     => $tab,
				);
				if ( $paged > 0 ) {
					$query_args['paged'] = $paged;
				}
				wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
				exit;
			}
		}

		$is_bulk_delete = ( ( isset( $_GET['action'] ) && $_GET['action'] == 'delete' ) || ( isset( $_GET['action2'] ) && $_GET['action2'] == 'delete' ) );

		if ( $is_bulk_delete && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bulk-iee_scheduled_import' ) ) {
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'eventbrite_event';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scheduled';
			$wp_redirect = admin_url( 'admin.php?page=' . $page );
			$delete_ids  = isset( $_REQUEST['iee_scheduled_import'] ) && is_array( $_REQUEST['iee_scheduled_import'] ) ? array_map( 'absint', wp_unslash( $_REQUEST['iee_scheduled_import'] ) ) : array();
			if ( ! empty( $delete_ids ) ) {
				foreach ( $delete_ids as $delete_id ) {
					if ( $delete_id > 0 && 'iee_scheduled_import' === get_post_type( $delete_id ) ) {
						wp_clear_scheduled_hook( 'iee_run_scheduled_import', array( (int) $delete_id ) );
						wp_delete_post( $delete_id, true );
					}
				}
			}
			$query_args = array(
				'iee_msg' => 'import_dels',
				'tab'     => $tab,
			);
			wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
			exit;
		}
		
		// Delete All History Data 
		if ( isset( $_GET['iee_action'] ) && $_GET['iee_action'] == 'iee_all_history_delete' && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'iee_delete_all_history_nonce' ) ) {
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'eventbrite_event';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'history';
			$wp_redirect = admin_url( 'admin.php?page=' . $page );

			$delete_ids  = get_posts( array( 'numberposts' => -1, 'fields' => 'ids', 'post_type' => 'iee_import_history' ) );
			if ( ! empty( $delete_ids ) ) {
				foreach ( $delete_ids as $delete_id ) {
					wp_delete_post( $delete_id, true );
				}
			}
			$query_args = array(
				'iee_msg' => 'history_dels',
				'tab'     => $tab,
			);
			wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
			exit;
		}

		if ( $is_bulk_delete && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bulk-iee_import_histories' ) ) {
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'eventbrite_event';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'history';
			$wp_redirect = admin_url( 'admin.php?page=' . $page );
			$delete_ids  = isset( $_REQUEST['import_history'] ) && is_array( $_REQUEST['import_history'] ) ? array_map( 'absint', wp_unslash( $_REQUEST['import_history'] ) ) : array();
			if ( ! empty( $delete_ids ) ) {
				foreach ( $delete_ids as $delete_id ) {
					if ( $delete_id > 0 && 'iee_import_history' === get_post_type( $delete_id ) ) {
						wp_delete_post( $delete_id, true );
					}
				}
			}
			$query_args = array(
				'iee_msg' => 'history_dels',
				'tab'     => $tab,
			);
			wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
			exit;
		}
	}

	/**
	 * Process insert group form for TEC.
	 *
	 * @since    1.0.0
	 */
	public function handle_import_settings_submit() {
		global $iee_errors, $iee_success_msg, $iee_events;
		if ( isset( $_POST['iee_action'] ) && $_POST['iee_action'] == 'iee_save_settings' && check_admin_referer( 'iee_setting_form_nonce_action', 'iee_setting_form_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$raw_options = isset( $_POST['eventbrite'] ) && is_array( $_POST['eventbrite'] ) ? wp_unslash( $_POST['eventbrite'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$allowed_keys = apply_filters(
				'iee_allowed_setting_keys',
				array_merge(
					array_keys( iee_default_options() ),
					array(
						'default_thumbnail',
						'delete_settings_on_uninstall',
						'delete_events_on_uninstall',
					)
				)
			);

			$iee_options = array();
			foreach ( $raw_options as $key => $value ) {
				$key = sanitize_key( $key );
				if ( ! in_array( $key, $allowed_keys, true ) ) {
					continue;
				}
				if ( 'accent_color' === $key ) {
					$hex                 = sanitize_hex_color( (string) $value );
					$iee_options[ $key ] = $hex ? $hex : '#039ED7';
				} elseif ( 'event_slug' === $key ) {
					$slug                = sanitize_title( (string) $value );
					$iee_options[ $key ] = $slug ? $slug : 'eventbrite-event';
				} elseif ( in_array( $key, array( 'default_thumbnail', 'live_sold_out_duration' ), true ) ) {
					$iee_options[ $key ] = absint( $value );
				} elseif ( is_array( $value ) ) {
					$iee_options[ $key ] = array_map( 'sanitize_text_field', $value );
				} else {
					$iee_options[ $key ] = sanitize_text_field( (string) $value );
				}
			}

			if( iee_is_pro() ){
				$eventbrite_event_slug 	 = isset( $iee_options['event_slug'] ) ? $iee_options['event_slug']  : 'eventbrite-event'; 
				$iee_events->cpt->event_slug = $eventbrite_event_slug;
				$iee_events->cpt->register_event_post_type();
				flush_rewrite_rules();
			}

			$checkbox_keys = array(
				'using_standard_api',
				'enable_ticket_sec',
				'update_events',
				'dont_update',
				'eventbritre_category',
				'eventbritre_tags',
				'import_structured_content',
				'import_promo_codes',
				'import_collections',
				'move_peit',
				'skip_trash',
				'advanced_sync',
				'direct_link',
				'small_thumbnail',
				'skip_image_import',
				'deactive_ieevents',
				'delete_ieedata',
				'delete_settings_on_uninstall',
				'delete_events_on_uninstall',
				'private_events',
			);

			foreach ( $checkbox_keys as $checkbox_key ) {
				if ( ! isset( $iee_options[ $checkbox_key ] ) ) {
					$iee_options[ $checkbox_key ] = 'no';
				}
			}

			$iee_options = array_merge( iee_default_options(), $iee_options );

			if( isset( $iee_options['using_standard_api'] ) && ! empty( $iee_options['using_standard_api'] ) ) {
				if( $iee_options['using_standard_api'] === 'yes' ){
					unset( $iee_options['private_events'] );
				}
			}

			$is_update = update_option( IEE_OPTIONS, $iee_options );
			if ( $is_update ) {
				$iee_success_msg[] = __( 'Import settings has been saved successfully.', 'import-eventbrite-events' );
			}
		}
	}

	/**
	 * Process insert group form for TEC.
	 *
	 * @since    1.0.0
	 */
	public function handle_ap_settings_submit() {
		global $iee_errors, $iee_success_msg, $iee_events;
		if ( isset( $_POST['iee_ap_action'] ) && $_POST['iee_ap_action'] == 'iee_ap_save_settings' && check_admin_referer( 'iee_ap_setting_form_nonce_action', 'iee_ap_setting_form_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$raw_ap_options = isset( $_POST['eventbrite_ap'] ) && is_array( $_POST['eventbrite_ap'] ) ? wp_unslash( $_POST['eventbrite_ap'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$iee_ap_options = array();
			foreach ( $raw_ap_options as $key => $value ) {
				$clean_key = sanitize_key( $key );
				$iee_ap_options[ $clean_key ] = is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : sanitize_text_field( (string) $value );
			}
			$is_update      = update_option( IEE_AP_OPTIONS, $iee_ap_options );
			if ( $is_update ) {
				$iee_success_msg[] = __( 'Appearance settings has been saved successfully.', 'import-eventbrite-events' );
			}else{
				$iee_errors[] = __( 'There are no changes in the appearance settings.', 'import-eventbrite-events' );
			}
		}
	}

	/**
     * Create missing Scheduled Import
     *
     * @param int $post_id Post id.
     */
    public function iee_recreate_missing_schedule_import( $post_id ){
		        
        $si_data           = get_post_meta( $post_id, 'import_eventdata', true );
        $import_frequency  = ( $si_data['import_frequency'] ) ? $si_data['import_frequency'] : 'not_repeat';
        $cron_time         = time() - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
        
        if( $import_frequency !== 'not_repeat' ) {
			wp_clear_scheduled_hook( 'iee_run_scheduled_import', array( (int)$post_id ) );
            $scheduled = wp_schedule_event( $cron_time, $import_frequency, 'iee_run_scheduled_import', array( (int)$post_id ) );
			$status    = get_post_meta( $post_id, '_iee_schedule_status', true );
			$s_status  = !empty( $status ) ? $status : 'active';
			update_post_meta( $post_id, '_iee_schedule_status', $s_status );
        }
    }

	/**
	 * Insert or update TEC custom tables: tec_events and tec_occurrences.
	 *
	 * @param array $centralize_array Centralized event data (with local and UTC timings, timezone, etc.).
	 * @param int   $event_post_id    The WordPress post ID associated with the event.
	 */
	public function sync_event_to_tec_custom_tables( $centralize_array, $event_post_id ) {
		global $wpdb;
	
		$esource_id     = $centralize_array['ID'];
		$start_time     = gmdate( 'Y-m-d H:i:s', $centralize_array['starttime_local'] );
		$end_time       = gmdate( 'Y-m-d H:i:s', $centralize_array['endtime_local'] );
		$start_date_utc = gmdate( 'Y-m-d H:i:s', $centralize_array['startime_utc'] );
		$end_date_utc   = gmdate( 'Y-m-d H:i:s', $centralize_array['endtime_utc'] );
		$timezone       = isset( $centralize_array['timezone'] ) ? $centralize_array['timezone'] : 'UTC';
		$duration       = 0;
		$hash           = sha1( $event_post_id . $duration . $start_time . $end_time . $start_date_utc . $end_date_utc . $timezone );
	
		$tec_events_table      = $wpdb->prefix . 'tec_events';
		$tec_occurrences_table = $wpdb->prefix . 'tec_occurrences';
	
		// Check if event already exists
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$existing_event_id = $wpdb->get_var( $wpdb->prepare( "SELECT event_id FROM $tec_events_table WHERE post_id = %d", $event_post_id ) ); 
	
		$event_data = array(
			'post_id'        => $event_post_id,
			'start_date'     => $start_time,
			'end_date'       => $end_time,
			'timezone'       => $timezone,
			'start_date_utc' => $start_date_utc,
			'end_date_utc'   => $end_date_utc,
		);
	
		$occurrence_data = array(
			'post_id'        => $event_post_id,
			'start_date'     => $start_time,
			'start_date_utc' => $start_date_utc,
			'end_date'       => $end_time,
			'end_date_utc'   => $end_date_utc,
		);
	
		if ( $existing_event_id ) {
			// Update
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->update( $tec_events_table, $event_data, array( 'post_id' => $event_post_id ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->update( $tec_occurrences_table, $occurrence_data, array( 'post_id' => $event_post_id ) );
		} else {
			// Insert
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->insert( $tec_events_table, $event_data );
			$occurrence_data['event_id'] = $wpdb->insert_id;
			$occurrence_data['hash']     = $hash;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->insert( $tec_occurrences_table, $occurrence_data );
		}
	}

	/**
     * Get Plugin array
     *
     * @since 1.1.0
     * @return array
     */
    public function iee_get_xylus_themes_plugins(){
        return array(
            'wp-bulk-delete' => array( 'plugin_name' => esc_html__( 'WP Bulk Delete', 'import-eventbrite-events' ), 'description' => 'Delete posts, pages, comments, users, taxonomy terms and meta fields in bulk with different powerful filters and conditions.' ),
            'wp-event-aggregator' => array( 'plugin_name' => esc_html__( 'WP Event Aggregator', 'import-eventbrite-events' ), 'description' => 'WP Event Aggregator: Easy way to import Facebook Events, Eventbrite events, MeetUp events into your WordPress Event Calendar.' ),
            'import-facebook-events' => array( 'plugin_name' => esc_html__( 'Import Social Events', 'import-eventbrite-events' ), 'description' => 'Import Facebook events into your WordPress website and/or Event Calendar. Nice Display with shortcode & Event widget.' ),
            'import-meetup-events' => array( 'plugin_name' => esc_html__( 'Import Meetup Events', 'import-eventbrite-events' ), 'description' => 'Import Meetup Events allows you to import Meetup (meetup.com) events into your WordPress site effortlessly.' ),
            'event-schema' => array( 'plugin_name' => esc_html__( 'Event Schema / Structured Data', 'import-eventbrite-events' ), 'description' => 'Automatically Google Event Rich Snippet Schema Generator. This plug-in generates complete JSON-LD based schema (structured data for Rich Snippet) for events.' ),
            'wp-smart-import' => array( 'plugin_name' => esc_html__( 'WP Smart Import : Import any XML File to WordPress', 'import-eventbrite-events' ), 'description' => 'The most powerful solution for importing any CSV files to WordPress. Create Posts and Pages any Custom Posttype with content from any CSV file.' ),
        );
    }

	/**
	 * Render Page header Section
	 *
	 * @since 1.1
	 * @return void
	 */
	public function iee_render_common_header( $page_title  ){
		?>
		<div class="iee-header" >
			<div class="iee-container" >
				<div class="iee-header-content" >
					<span style="font-size:18px;"><?php esc_attr_e('Dashboard','import-eventbrite-events'); ?></span>
					<span class="spacer"></span>
					<span class="page-name"><?php echo esc_attr( $page_title ); ?></span></span>
					<div class="header-actions" >
						<span class="round">
							<a href="<?php echo esc_url( 'https://docs.xylusthemes.com/docs/import-eventbrite-events/' ); ?>" target="_blank">
								<svg viewBox="0 0 20 20" fill="#000000" height="20px" xmlns="http://www.w3.org/2000/svg" class="iee-circle-question-mark">
									<path fill-rule="evenodd" clip-rule="evenodd" d="M1.6665 10.0001C1.6665 5.40008 5.39984 1.66675 9.99984 1.66675C14.5998 1.66675 18.3332 5.40008 18.3332 10.0001C18.3332 14.6001 14.5998 18.3334 9.99984 18.3334C5.39984 18.3334 1.6665 14.6001 1.6665 10.0001ZM10.8332 13.3334V15.0001H9.1665V13.3334H10.8332ZM9.99984 16.6667C6.32484 16.6667 3.33317 13.6751 3.33317 10.0001C3.33317 6.32508 6.32484 3.33341 9.99984 3.33341C13.6748 3.33341 16.6665 6.32508 16.6665 10.0001C16.6665 13.6751 13.6748 16.6667 9.99984 16.6667ZM6.6665 8.33341C6.6665 6.49175 8.15817 5.00008 9.99984 5.00008C11.8415 5.00008 13.3332 6.49175 13.3332 8.33341C13.3332 9.40251 12.6748 9.97785 12.0338 10.538C11.4257 11.0695 10.8332 11.5873 10.8332 12.5001H9.1665C9.1665 10.9824 9.9516 10.3806 10.6419 9.85148C11.1834 9.43642 11.6665 9.06609 11.6665 8.33341C11.6665 7.41675 10.9165 6.66675 9.99984 6.66675C9.08317 6.66675 8.33317 7.41675 8.33317 8.33341H6.6665Z" fill="currentColor"></path>
								</svg>
							</a>
						</span>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Page Footer Section
	 *
	 * @since 1.1
	 * @return void
	 */
	public function iee_render_common_footer(){
		?>
			<div id="iee-footer-links" >
				<div class="iee-footer">
					<div><?php esc_attr_e( 'Made with ♥ by the Xylus Themes','import-eventbrite-events'); ?></div>
					<div class="iee-links" >
						<a href="<?php echo esc_url( 'https://xylusthemes.com/support/' ); ?>" target="_blank" ><?php esc_attr_e( 'Support','import-eventbrite-events'); ?></a>
						<span>/</span>
						<a href="<?php echo esc_url( 'https://docs.xylusthemes.com/docs/import-eventbrite-events' ); ?>" target="_blank" ><?php esc_attr_e( 'Docs','import-eventbrite-events'); ?></a>
						<span>/</span>
						<a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=xylus&tab=search&type=term' ) ); ?>" ><?php esc_attr_e( 'Free Plugins','import-eventbrite-events'); ?></a>
					</div>
					<div class="iee-social-links">
						<a href="<?php echo esc_url( 'https://www.facebook.com/xylusinfo/' ); ?>" target="_blank" >
							<svg class="iee-facebook">
								<path fill="currentColor" d="M16 8.05A8.02 8.02 0 0 0 8 0C3.58 0 0 3.6 0 8.05A8 8 0 0 0 6.74 16v-5.61H4.71V8.05h2.03V6.3c0-2.02 1.2-3.15 3-3.15.9 0 1.8.16 1.8.16v1.98h-1c-1 0-1.31.62-1.31 1.27v1.49h2.22l-.35 2.34H9.23V16A8.02 8.02 0 0 0 16 8.05Z"></path>
							</svg>
						</a>
						<a href="<?php echo esc_url( 'https://www.linkedin.com/company/xylus-consultancy-service-xcs-/' ); ?>" target="_blank" >
							<svg class="iee-linkedin">
								<path fill="currentColor" d="M14 1H1.97C1.44 1 1 1.47 1 2.03V14c0 .56.44 1 .97 1H14a1 1 0 0 0 1-1V2.03C15 1.47 14.53 1 14 1ZM5.22 13H3.16V6.34h2.06V13ZM4.19 5.4a1.2 1.2 0 0 1-1.22-1.18C2.97 3.56 3.5 3 4.19 3c.65 0 1.18.56 1.18 1.22 0 .66-.53 1.19-1.18 1.19ZM13 13h-2.1V9.75C10.9 9 10.9 8 9.85 8c-1.1 0-1.25.84-1.25 1.72V13H6.53V6.34H8.5v.91h.03a2.2 2.2 0 0 1 1.97-1.1c2.1 0 2.5 1.41 2.5 3.2V13Z"></path>
							</svg>
						</a>
						<a href="<?php echo esc_url( 'https://x.com/XylusThemes" target="_blank' ); ?>" target="_blank" >
							<svg class="iee-twitter" width="24" height="24" viewBox="0 0 24 24">
								<circle cx="12" cy="12" r="12" fill="currentColor"></circle>
								<g>
									<path d="M13.129 11.076L17.588 6H16.5315L12.658 10.4065L9.5665 6H6L10.676 12.664L6 17.9865H7.0565L11.1445 13.332L14.41 17.9865H17.9765L13.129 11.076ZM11.6815 12.7225L11.207 12.0585L7.4375 6.78H9.0605L12.1035 11.0415L12.576 11.7055L16.531 17.2445H14.908L11.6815 12.7225Z" fill="white"></path>
								</g>
							</svg>
						</a>
						<a href="<?php echo esc_url( 'https://www.youtube.com/@xylussupport7784' ); ?>" target="_blank" >
							<svg class="iee-youtube">
								<path fill="currentColor" d="M16.63 3.9a2.12 2.12 0 0 0-1.5-1.52C13.8 2 8.53 2 8.53 2s-5.32 0-6.66.38c-.71.18-1.3.78-1.49 1.53C0 5.2 0 8.03 0 8.03s0 2.78.37 4.13c.19.75.78 1.3 1.5 1.5C3.2 14 8.51 14 8.51 14s5.28 0 6.62-.34c.71-.2 1.3-.75 1.49-1.5.37-1.35.37-4.13.37-4.13s0-2.81-.37-4.12Zm-9.85 6.66V5.5l4.4 2.53-4.4 2.53Z"></path>
							</svg>
						</a>
					</div>
				</div>
			</div>
		<?php   
	}

	/**
	 * Get Eventbrite Events Counts
	 *
	 * @since 1.5.0
	 * @return array
	 */
	public function iee_get_eventbrite_events_counts() {
		global $wpdb;
	
		// Table names with WordPress prefix
		$posts_table    = $wpdb->prefix . 'posts';
		$postmeta_table = $wpdb->prefix . 'postmeta';
		
		// Current Unix timestamp
		$current_time = current_time( 'timestamp' );
	
		// Single query to get all counts
		$sql = "SELECT 
				COUNT( p.ID ) AS all_posts_count,
				SUM( CASE WHEN pm.meta_value > %d THEN 1 ELSE 0 END ) AS upcoming_events_count,
				SUM( CASE WHEN pm.meta_value <= %d THEN 1 ELSE 0 END ) AS past_events_count
			FROM {$posts_table} AS p
			INNER JOIN {$postmeta_table} AS pm ON p.ID = pm.post_id
			WHERE p.post_type = %s
			AND p.post_status = %s
			AND pm.meta_key = %s";

		$prepared_sql = $wpdb->prepare( $sql, $current_time, $current_time, 'eventbrite_events', 'publish', 'end_ts' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$counts       = $wpdb->get_row( $prepared_sql );
	
		// Return the counts as an array
		return [
			'all'      => intval( $counts->all_posts_count ),
			'upcoming' => intval( $counts->upcoming_events_count ),
			'past'     => intval( $counts->past_events_count ),
		];
	}

	/**
	 * Render Event Feature Image Action
	 *
	 * @since 1.1
	 * @return void
	 */
	public function iee_set_feature_image_logic( $event_id, $image_url, $event_args ){
		global $iee_events;

		$iee_options       = get_option( IEE_OPTIONS, array() );
		$skip_image_import = isset( $iee_options['skip_image_import'] ) ? $iee_options['skip_image_import'] : 'no';

		if ( 'yes' === $skip_image_import ) {
			$iee_events->common->setup_featured_image_to_event( $event_id, $image_url );
			return;
		}
		
		if ( $event_args['import_type'] === 'onetime' && $event_args['import_by'] === 'event_id' ) {
			$iee_events->common->setup_featured_image_to_event( $event_id, $image_url );
		} else {
			if ( class_exists( 'IEE_Event_Image_Scheduler' ) ) {
				IEE_Event_Image_Scheduler::schedule_image_download( $event_id, $image_url, $event_args );
			}
		}
	}

	/**
	 * Sync API collection data
	 */
	public function sync_event_collection( $collections ) {
		global $iee_events;

		if ( empty( $collections ) ) return;

		$taxonomy = $iee_events->cpt->get_event_collection_taxonomy();
		$term_ids = [];

		// Detect multiple collections
		foreach ( $collections as $item ) {

			if ( empty( $item['name'] ) ) continue;

			$name        = sanitize_text_field( $item['name'] );
			$slug        = sanitize_title( $item['slug'] ?? $item['name'] );
			$description = ! empty( $item['summary'] ) ? wp_kses_post( $item['summary'] ) : '';

			$term = get_term_by( 'slug', $slug, $taxonomy );

			if ( ! $term ) {
				$term_result = wp_insert_term( $name, $taxonomy, [ 'slug' => $slug, 'description' => $description ] );

				if ( is_wp_error( $term_result ) ) continue;

				$term_id = $term_result['term_id'];
			} else {
				$term_id = $term->term_id;
				wp_update_term( $term_id, $taxonomy, [ 'description' => $description ] );
			}

			update_term_meta( $term_id, 'image_url', esc_url_raw( $item['image']['original']['url'] ?? '' ) );
			update_term_meta( $term_id, 'collection_url', esc_url_raw( $item['absolute_url'] ?? '' ) );
			update_term_meta( $term_id, 'organizer_id', sanitize_text_field( $item['organizer_id'] ?? '' ) );
			update_term_meta( $term_id, 'collection_id', sanitize_text_field( $item['id'] ?? '' ) );

			$term_ids[] = (int) $term_id;
		}

		// Return single ID if single input
		if ( count( $term_ids ) === 1 ) {
			return $term_ids[0];
		}

		return $term_ids;
	}

	/**
	 * Sync API collection data
	 */

	public function insert_eventbrite_category_and_assing_into_event( $category_name, $taxonomy = '' ) {
		global $iee_events;

		if ( empty( $category_name ) ) {
			return [];
		}

		if ( empty( $taxonomy ) ) {
			$taxonomy = $iee_events->cpt->get_event_categroy_taxonomy();
		}

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return 0;
		}

		$ecat_id = 0;

		// Sanitize name
		$name = sanitize_text_field( $category_name );
		$term = term_exists( $name, $taxonomy );

		if ( $term !== 0 && $term !== null ) {
			if ( is_array( $term ) ) {
				$ecat_id = (int) $term['term_id'];
			} else {
				$ecat_id = (int) $term;
			}
		} else {
			$new_term = wp_insert_term( $name, $taxonomy );
			if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
				$ecat_id = (int) $new_term['term_id'];
			}
		}

		return $ecat_id;
	}

	/**
	 * Add Eventbrite category to the destination category list.
	 *
	 * @since 1.0.0
	 * @param array  $centralize_array  Centralized event data.
	 * @param array  $event_args        Import arguments.
	 * @param string $taxonomy          Destination category taxonomy.
	 * @param bool   $is_existing_event Whether this is updating an existing event.
	 * @return array Category term IDs.
	 */
	public function prepare_eventbrite_category_terms( $centralize_array, $event_args, $taxonomy, $is_existing_event = false ) {
		$category_ids = isset( $event_args['event_cats'] ) && is_array( $event_args['event_cats'] ) ? $event_args['event_cats'] : array();

		if ( empty( $taxonomy ) || ! taxonomy_exists( $taxonomy ) ) {
			return $category_ids;
		}

		if ( $is_existing_event && ! $this->iee_is_updatable( 'category' ) ) {
			return $category_ids;
		}

		$options            = iee_get_import_options( $centralize_array['origin'] );
		$is_insert_category = isset( $options['eventbritre_category'] ) ? $options['eventbritre_category'] : 'no';
		$category_name      = isset( $centralize_array['e_category'] ) ? $centralize_array['e_category'] : '';

		if ( 'yes' === $is_insert_category && ! empty( $category_name ) ) {
			$eventbrite_category_id = $this->insert_eventbrite_category_and_assing_into_event( $category_name, $taxonomy );

			if ( ! empty( $eventbrite_category_id ) ) {
				$category_ids[] = (int) $eventbrite_category_id;
			}
		}

		if ( ! empty( $category_ids ) ) {
			foreach ( $category_ids as $category_key => $category_id ) {
				$category_ids[ $category_key ] = (int) $category_id;
			}
		}

		return array_values( array_unique( $category_ids ) );
	}

	/**
	 * Get Eventbrite organizer tags by event ID.
	 *
	 * @since 1.0.0
	 * @param string $event_id Eventbrite event ID.
	 * @return array Eventbrite tag names.
	 */
	public function get_eventbrite_tags_by_event_id( $event_id ) {
		$event_id = sanitize_text_field( $event_id );

		if ( empty( $event_id ) ) {
			return array();
		}

		$transient_key = 'iee_eventbrite_tags_' . $event_id;
		$cached_tags   = get_transient( $transient_key );

		if ( false !== $cached_tags ) {
			return is_array( $cached_tags ) ? $cached_tags : array();
		}

		$eventbrite_api_url = add_query_arg(
			array(
				'event_ids' => $event_id,
				'expand'    => 'series',
			),
			'https://www.eventbrite.nl/api/v3/destination/events/'
		);

		$response = wp_safe_remote_get(
			$eventbrite_api_url,
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array();
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$tags = array();

		if ( is_array( $body ) && ! empty( $body['events'][0]['tags'] ) && is_array( $body['events'][0]['tags'] ) ) {
			$tags = $this->prepare_eventbrite_tag_names( $body['events'][0]['tags'] );
		}

		set_transient( $transient_key, $tags, HOUR_IN_SECONDS );

		return $tags;
	}

	/**
	 * Prepare Eventbrite tag names from API tag objects.
	 *
	 * @since 1.0.0
	 * @param array $eventbrite_tags Eventbrite tag objects.
	 * @return array Tag names.
	 */
	public function prepare_eventbrite_tag_names( $eventbrite_tags ) {
		if ( empty( $eventbrite_tags ) || ! is_array( $eventbrite_tags ) ) {
			return array();
		}

		$allowed_prefixes = apply_filters( 'iee_eventbrite_tag_prefixes', array( 'OrganizerTag' ) );
		$tag_names        = array();

		foreach ( $eventbrite_tags as $eventbrite_tag ) {
			if ( empty( $eventbrite_tag ) || ! is_array( $eventbrite_tag ) ) {
				continue;
			}

			$prefix = isset( $eventbrite_tag['prefix'] ) ? sanitize_text_field( $eventbrite_tag['prefix'] ) : '';

			if ( ! empty( $allowed_prefixes ) && ! in_array( $prefix, $allowed_prefixes, true ) ) {
				continue;
			}

			$tag_name = isset( $eventbrite_tag['display_name'] ) ? sanitize_text_field( $eventbrite_tag['display_name'] ) : '';

			if ( empty( $tag_name ) && ! empty( $eventbrite_tag['tag'] ) ) {
				$tag_parts = explode( '/', sanitize_text_field( $eventbrite_tag['tag'] ) );
				$tag_name  = end( $tag_parts );
			}

			if ( ! empty( $tag_name ) ) {
				$tag_names[] = $this->normalize_eventbrite_tag_name( $tag_name );
			}
		}

		return array_values( array_unique( $tag_names ) );
	}

	/**
	 * Convert Eventbrite organizer tag values into readable WordPress tag names.
	 *
	 * @since 1.0.0
	 * @param string $tag_name Eventbrite tag name.
	 * @return string Normalized tag name.
	 */
	public function normalize_eventbrite_tag_name( $tag_name ) {
		$tag_name = sanitize_text_field( $tag_name );

		if ( empty( $tag_name ) ) {
			return '';
		}

		$tag_name = preg_replace( '/[_-]+/', ' ', $tag_name );
		$tag_name = preg_replace( '/\s+/', ' ', $tag_name );
		$tag_name = trim( $tag_name );

		if ( function_exists( 'mb_convert_case' ) ) {
			return mb_convert_case( $tag_name, MB_CASE_TITLE, 'UTF-8' );
		}

		return ucwords( strtolower( $tag_name ) );
	}

	/**
	 * Create/update Eventbrite tags and return term IDs.
	 *
	 * @since 1.0.0
	 * @param array  $eventbrite_tags Eventbrite tag names.
	 * @param string $taxonomy Tag taxonomy.
	 * @return array Term IDs.
	 */
	public function insert_eventbrite_tags_and_assing_into_event( $eventbrite_tags, $taxonomy = '' ) {
		global $iee_events;

		if ( empty( $eventbrite_tags ) || ! is_array( $eventbrite_tags ) ) {
			return array();
		}

		if ( empty( $taxonomy ) ) {
			$taxonomy = $iee_events->cpt->get_event_tag_taxonomy();
		}

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$term_ids = array();

		foreach ( $eventbrite_tags as $tag_name ) {
			$raw_name = sanitize_text_field( $tag_name );
			$name     = $this->normalize_eventbrite_tag_name( $raw_name );

			if ( empty( $name ) ) {
				continue;
			}

			$slug = sanitize_title( $name );
			$term = get_term_by( 'slug', $slug, $taxonomy );

			if ( ! $term ) {
				$term = term_exists( $raw_name, $taxonomy );
			}

			if ( $term ) {
				if ( is_array( $term ) ) {
					$term_id = (int) $term['term_id'];
				} else {
					$term_id = (int) $term->term_id;
				}

				wp_update_term( $term_id, $taxonomy, array( 'name' => $name, 'slug' => $slug ) );
			} else {
				$new_term = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );

				if ( is_wp_error( $new_term ) || empty( $new_term['term_id'] ) ) {
					continue;
				}

				$term_id = (int) $new_term['term_id'];
			}

			$term_ids[] = $term_id;
		}

		return array_values( array_unique( $term_ids ) );
	}

	/**
	 * Create and assign Eventbrite tags to an imported event.
	 *
	 * @since 1.0.0
	 * @param int    $event_id          Imported event post ID.
	 * @param array  $centralize_array  Centralized event data.
	 * @param array  $event_args        Import arguments.
	 * @param string $taxonomy          Destination tag taxonomy.
	 * @param bool   $is_existing_event Whether this is updating an existing event.
	 * @return void
	 */
	public function assign_eventbrite_tags_to_event( $event_id, $centralize_array, $event_args, $taxonomy, $is_existing_event = false ) {
		if ( empty( $event_id ) || empty( $taxonomy ) || ! taxonomy_exists( $taxonomy ) ) {
			return;
		}

		if ( $is_existing_event && ! $this->iee_is_updatable( 'tag' ) ) {
			return;
		}

		$options         = iee_get_import_options( $centralize_array['origin'] );
		$is_insert_tags  = isset( $options['eventbritre_tags'] ) ? $options['eventbritre_tags'] : 'no';
		$event_tag_ids   = isset( $event_args['event_tags'] ) && is_array( $event_args['event_tags'] ) ? $event_args['event_tags'] : array();
		$eventbrite_tags = isset( $centralize_array['e_tags'] ) && is_array( $centralize_array['e_tags'] ) ? $centralize_array['e_tags'] : array();

		if ( 'yes' === $is_insert_tags ) {
			$eventbrite_tag_ids = $this->insert_eventbrite_tags_and_assing_into_event( $eventbrite_tags, $taxonomy );

			if ( ! empty( $eventbrite_tag_ids ) ) {
				$event_tag_ids = array_merge( $event_tag_ids, $eventbrite_tag_ids );
			}
		}

		if ( empty( $event_tag_ids ) ) {
			return;
		}

		foreach ( $event_tag_ids as $event_tag_key => $event_tag_id ) {
			$event_tag_ids[ $event_tag_key ] = (int) $event_tag_id;
		}

		wp_set_object_terms( $event_id, array_unique( $event_tag_ids ), $taxonomy );
	}
}


/**
 * Check is pro active or not.
 *
 * @since  1.5.0
 * @return boolean
 */
function iee_is_pro() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( 'import-eventbrite-events-pro/import-eventbrite-events-pro.php' ) ) {
		return true;
	}
	return false;
}


/**
 * Template Functions
 *
 * Template functions specifically created for Event Listings
 *
 * @author      Dharmesh Patel
 * @version     1.5.0
 */

/**
 * Gets and includes template files.
 *
 * @since 1.5.0
 * @param mixed  $template_name
 * @param array  $args (default: array())
 * @param string $template_path (default: '')
 * @param string $default_path (default: '')
 */
function get_iee_template( $template_name, $args = array(), $template_path = 'import-eventbrite-events', $default_path = '' ) {
	if ( $args && is_array( $args ) ) {
		extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	}
	include locate_iee_template( $template_name, $template_path, $default_path );
}

/**
 * Locates a template and return the path for inclusion.
 *
 * This is the load order:
 *
 *      yourtheme       /   $template_path  /   $template_name
 *      yourtheme       /   $template_name
 *      $default_path   /   $template_name
 *
 * @since 1.5.0
 * @param string      $template_name
 * @param string      $template_path (default: 'import-eventbrite-events')
 * @param string|bool $default_path (default: '') False to not load a default
 * @return string
 */
function locate_iee_template( $template_name, $template_path = 'import-eventbrite-events', $default_path = '' ) {
	// Look within passed path within the theme - this is priority
	$template = locate_template(
		array(
			trailingslashit( $template_path ) . $template_name,
			$template_name,
		)
	);
	// Get default template
	if ( ! $template && $default_path !== false ) {
		$default_path = $default_path ? $default_path : IEE_PLUGIN_DIR . '/templates/';
		if ( file_exists( trailingslashit( $default_path ) . $template_name ) ) {
			$template = trailingslashit( $default_path ) . $template_name;
		}
	}
	// Return what we found
	return apply_filters( 'iee_locate_template', $template, $template_name, $template_path );
}

/**
 * Gets template part (for templates in loops).
 *
 * @since 1.0.0
 * @param string      $slug
 * @param string      $name (default: '')
 * @param string      $template_path (default: 'import-eventbrite-events')
 * @param string|bool $default_path (default: '') False to not load a default
 */
function get_iee_template_part( $slug, $name = '', $template_path = 'import-eventbrite-events', $default_path = '' ) {
	$template = '';
	if ( $name ) {
		$template = locate_iee_template( "{$slug}-{$name}.php", $template_path, $default_path );
	}
	// If template file doesn't exist, look in yourtheme/slug.php and yourtheme/import-eventbrite-events/slug.php
	if ( ! $template ) {
		$template = locate_iee_template( "{$slug}.php", $template_path, $default_path );
	}
	if ( $template ) {
		load_template( $template, false );
	}
}

/**
 * Get Batch of in-progress background imports.
 *
 * @return array $batches
 */
function iee_get_inprogress_import(){
	global $wpdb;
	$batch_query = $wpdb->prepare( "SELECT * FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id ASC", '%iee_import_batch_%' );
	if ( is_multisite() ) {
		$batch_query = $wpdb->prepare( "SELECT * FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s ORDER BY meta_id ASC", '%iee_import_batch_%' );
	}
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$batches = $wpdb->get_results( $batch_query );
	return $batches;
}

/**
 * Get Markup for eventbrite non-model checkout.
 *
 * @return string
 */
function iee_nonmodel_checkout_markup( $eventbrite_id, $event_id ){
	$discount_code = get_post_meta( $event_id, 'discount_code', true );
	ob_start();
	?>
	<div id="iee-eventbrite-checkout-widget"></div>
	<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
	<script src="https://www.eventbrite.com/static/widgets/eb_widgets.js"></script>
	<script type="text/javascript">
		var orderCompleteCallback = function() {
			console.log("Order complete!");
		};
		window.EBWidgets.createWidget({
			widgetType: "checkout",
			eventId: "<?php echo esc_attr( $eventbrite_id ); ?>",
			iframeContainerId: "iee-eventbrite-checkout-widget",
			iframeContainerHeight: <?php echo esc_attr( apply_filters('iee_embeded_checkout_height', 530) ); ?>,
			onOrderComplete: orderCompleteCallback,
			promoCode: "<?php echo esc_attr( $discount_code ); ?>"
		});
	</script>
	<?php
	return ob_get_clean();
}

/**
 * Get Markup for eventbrite model checkout.
 *
 * @return string
 */
function iee_model_checkout_markup( $eventbrite_id, $event_id ){
	$discount_code = get_post_meta( $event_id, 'discount_code', true );
	ob_start();
	$iee_ap_options       = get_option( IEE_AP_OPTIONS );
	$eventbrite_optionsap = isset( $iee_ap_options ) ? $iee_ap_options : array();
	$buy_tickets      = isset( $eventbrite_optionsap['ticket_button_text'] ) ? $eventbrite_optionsap['ticket_button_text'] : 'Buy Tickets';
	?>
	<button id="iee-eventbrite-checkout-trigger" type="button">
		<?php echo esc_html( $buy_tickets ); ?>
	</button>
	<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
	<script src="https://www.eventbrite.com/static/widgets/eb_widgets.js"></script>
	<script type="text/javascript">
		var orderCompleteCallback = function() {
			console.log("Order complete!");
		};
		window.EBWidgets.createWidget({
			widgetType: "checkout",
			eventId: "<?php echo esc_attr( $eventbrite_id ); ?>",
			modal: true,
			modalTriggerElementId: "iee-eventbrite-checkout-trigger",
			onOrderComplete: orderCompleteCallback,
			promoCode: "<?php echo esc_attr( $discount_code ); ?>"
		});
	</script>
	<?php
	return ob_get_clean();
}

/**
 * Check and update live sold out status for an event.
 *
 * @param int $post_id
 */
function iee_live_check_sold_out_status( $post_id ) {
	$options = get_option( IEE_OPTIONS );
	if ( empty( $options['live_sold_out_check'] ) || 'yes' !== $options['live_sold_out_check'] ) {
		return;
	}

	$has_tickets = get_post_meta( $post_id, 'iee_has_tickets', true );
	if ( 'no' === $has_tickets ) {
		return; // No tickets, skip API check.
	}

	$is_sold_out = get_post_meta( $post_id, 'iee_is_sold_out', true );
	if ( 'yes' === $is_sold_out ) {
		return; // Already sold out, skip API check.
	}

	$duration = isset( $options['live_sold_out_duration'] ) ? (int) $options['live_sold_out_duration'] : 30;
	if ( $duration < 1 ) {
		$duration = 30;
	}
	$transient_key = 'iee_sold_out_check_' . $post_id;

	if ( false !== get_transient( $transient_key ) ) {
		return; // Still cached
	}

	$eventbrite_id = get_post_meta( $post_id, 'iee_event_id', true );
	if ( ! $eventbrite_id ) {
		set_transient( $transient_key, 'checked', $duration * MINUTE_IN_SECONDS );
		return;
	}

	$token = isset( $options['eventbrite_oauth_token'] ) ? $options['eventbrite_oauth_token'] : '';
	if ( empty( $token ) ) {
		$api_url = 'https://www.eventbrite.com/api/v3/events/' . rawurlencode( (string) $eventbrite_id ) . '/?expand=ticket_availability';
		$response = wp_safe_remote_get( $api_url, array( 'headers' => array( 'Content-Type' => 'application/json' ), 'timeout' => 15 ) );
	} else {
		$api_url = 'https://www.eventbriteapi.com/v3/events/' . rawurlencode( (string) $eventbrite_id ) . '/?expand=ticket_availability';
		$response = wp_safe_remote_get( $api_url, array( 'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ), 'timeout' => 15 ) );
	}

	if ( ! is_wp_error( $response ) ) {
		$response_code = wp_remote_retrieve_response_code( $response );
		if ( 200 === (int) $response_code ) {
			$body = wp_remote_retrieve_body( $response );
			$data = json_decode( $body, true );

			if ( is_array( $data ) && isset( $data['ticket_availability'] ) ) {
				if ( ! empty( $data['ticket_availability']['is_sold_out'] ) ) {
					update_post_meta( $post_id, 'iee_is_sold_out', 'yes' );
				} else {
					update_post_meta( $post_id, 'iee_is_sold_out', 'no' );
				}
			} elseif ( is_array( $data ) && isset( $data['id'] ) ) {
				update_post_meta( $post_id, 'iee_has_tickets', 'no' );
			}
		}
	}

	set_transient( $transient_key, 'checked', $duration * MINUTE_IN_SECONDS );
}

