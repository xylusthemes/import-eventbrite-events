<?php
/**
 * Class for Register and manage Events.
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

class Import_Eventbrite_Events_Cpt {

	// The Events Calendar Event Taxonomy
	public $event_slug;

	// Event post type.
	protected $event_posttype;

	// Event post type.
	protected $event_category;

	// Event post type.
	protected $event_tag;

	// Event post type.
	protected $event_collection;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		$this->event_slug     = 'eventbrite-event';
		$this->event_posttype = 'eventbrite_events';
		$this->event_category = 'eventbrite_category';
		$this->event_tag      = 'eventbrite_tag';
		$this->event_collection = 'eventbrite_collection';

		$iee_options       = get_option( IEE_OPTIONS );
		if( iee_is_pro() ){
			$this->event_slug = isset( $iee_options['event_slug'] ) ? $iee_options['event_slug'] : 'eventbrite-event';
		}
		$deactive_ieevents = isset( $iee_options['deactive_ieevents'] ) ? $iee_options['deactive_ieevents'] : 'no';
		if ( $deactive_ieevents != 'yes' ) {
			add_action( 'init', array( $this, 'register_event_post_type' ) );
			add_action( 'init', array( $this, 'register_event_taxonomy' ) );
			add_action( 'add_meta_boxes', array( $this, 'add_event_meta_boxes' ) );
			add_action( 'save_post', array( $this, 'save_event_meta_boxes' ), 10, 2 );

			add_filter( 'manage_eventbrite_events_posts_columns', array( $this, 'eventbrite_events_columns' ), 10, 1 );
			add_action( 'manage_posts_custom_column', array( $this, 'eventbrite_events_columns_data' ), 10, 2 );

			add_filter( 'the_content', array( $this, 'eventbrite_events_meta_before_content' ) );
			if ( iee_is_pro() ) {
				add_filter( 'single_template', array( $this, 'eventbrite_events_single_template' ) );
			}
			add_shortcode( 'eventbrite_events', array( $this, 'eventbrite_events_archive' ) );

			add_action( $this->event_collection . '_add_form_fields', [$this, 'add_collection_fields'] );
			add_action( $this->event_collection . '_edit_form_fields', [$this, 'edit_collection_fields'] );
			add_action( 'created_' . $this->event_collection, [$this, 'save_collection_fields'] );
			add_action( 'edited_' . $this->event_collection, [$this, 'save_collection_fields'] );
		}
	}

	/**
	 * get Events Post type
	 *
	 * @since    1.0.0
	 */
	public function get_event_posttype() {
		return $this->event_posttype;
	}

	/**
	 * get events category taxonomy
	 *
	 * @since    1.0.0
	 */
	public function get_event_categroy_taxonomy() {
		return $this->event_category;
	}

	/**
	 * get events tag taxonomy
	 *
	 * @since    1.0.0
	 */
	public function get_event_tag_taxonomy() {
		return $this->event_tag;
	}

	/**
	 * get events collection taxonomy
	 *
	 * @since    1.0.0
	 */
	public function get_event_collection_taxonomy() {
		return $this->event_collection;
	}

	/**
	 * Register Events Post type
	 *
	 * @since    1.0.0
	 */
	public function register_event_post_type() {

		/*
		 * Event labels
		 */
		$event_labels   = array(
			'name'                  => _x( 'Eventbrite Events', 'Post Type General Name', 'import-eventbrite-events' ),
			'singular_name'         => _x( 'Eventbrite Event', 'Post Type Singular Name', 'import-eventbrite-events' ),
			'menu_name'             => __( 'Eventbrite Events', 'import-eventbrite-events' ),
			'name_admin_bar'        => __( 'Eventbrite Event', 'import-eventbrite-events' ),
			'archives'              => __( 'Event Archives', 'import-eventbrite-events' ),
			'parent_item_colon'     => __( 'Parent Event:', 'import-eventbrite-events' ),
			'all_items'             => __( 'Eventbrite Events', 'import-eventbrite-events' ),
			'add_new_item'          => __( 'Add New Event', 'import-eventbrite-events' ),
			'add_new'               => __( 'Add New', 'import-eventbrite-events' ),
			'new_item'              => __( 'New Event', 'import-eventbrite-events' ),
			'edit_item'             => __( 'Edit Event', 'import-eventbrite-events' ),
			'update_item'           => __( 'Update Event', 'import-eventbrite-events' ),
			'view_item'             => __( 'View Event', 'import-eventbrite-events' ),
			'search_items'          => __( 'Search Event', 'import-eventbrite-events' ),
			'not_found'             => __( 'Not found', 'import-eventbrite-events' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'import-eventbrite-events' ),
			'featured_image'        => __( 'Featured Image', 'import-eventbrite-events' ),
			'set_featured_image'    => __( 'Set featured image', 'import-eventbrite-events' ),
			'remove_featured_image' => __( 'Remove featured image', 'import-eventbrite-events' ),
			'use_featured_image'    => __( 'Use as featured image', 'import-eventbrite-events' ),
			'insert_into_item'      => __( 'Insert into Event', 'import-eventbrite-events' ),
			'uploaded_to_this_item' => __( 'Uploaded to this Event', 'import-eventbrite-events' ),
			'items_list'            => __( 'Event Items list', 'import-eventbrite-events' ),
			'items_list_navigation' => __( 'Event Items list navigation', 'import-eventbrite-events' ),
			'filter_items_list'     => __( 'Filter Event items list', 'import-eventbrite-events' ),
		);
		$rewrite        = array(
			'slug'       => $this->event_slug,
			'with_front' => false,
			'pages'      => true,
			'feeds'      => true,
			'ep_mask'    => EP_NONE,
		);
		$event_cpt_args = array(
			'label'               => __( 'Events', 'import-eventbrite-events' ),
			'description'         => __( 'Post type for Events', 'import-eventbrite-events' ),
			'labels'              => $event_labels,
			'show_in_rest'        => true,
			'supports'            => array( 'title', 'editor', 'excerpt', 'author', 'thumbnail', 'comments', 'revisions' ),
			'taxonomies'          => array( $this->event_category, $this->event_tag, $this->event_collection ),
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 5,
			'menu_icon'           => 'dashicons-calendar',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => true,
			'can_export'          => true,
			'has_archive'         => true,
			'exclude_from_search' => false,
			'publicly_queryable'  => true,
			'rewrite'             => $rewrite,
		);
		register_post_type( $this->event_posttype, $event_cpt_args );
	}


	/**
	 * Register Event tag taxonomy
	 *
	 * @since    1.0.0
	 */
	public function register_event_taxonomy() {

		/* Register the Event Category taxonomy. */
		register_taxonomy(
			$this->event_category, array( $this->event_posttype ), array(
				'labels'            => array(
					'name'           => __( 'Event Categories', 'import-eventbrite-events' ),
					'singular_name'  => __( 'Event Category', 'import-eventbrite-events' ),
					'menu_name'      => __( 'Event Categories', 'import-eventbrite-events' ),
					'name_admin_bar' => __( 'Event Category', 'import-eventbrite-events' ),
					'search_items'   => __( 'Search Categories', 'import-eventbrite-events' ),
					'popular_items'  => __( 'Popular Categories', 'import-eventbrite-events' ),
					'all_items'      => __( 'All Categories', 'import-eventbrite-events' ),
					'edit_item'      => __( 'Edit Category', 'import-eventbrite-events' ),
					'view_item'      => __( 'View Category', 'import-eventbrite-events' ),
					'update_item'    => __( 'Update Category', 'import-eventbrite-events' ),
					'add_new_item'   => __( 'Add New Category', 'import-eventbrite-events' ),
					'new_item_name'  => __( 'New Category Name', 'import-eventbrite-events' ),
				),
				'public'            => true,
				'show_ui'           => true,
				'show_in_nav_menus' => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'query_var'         => true,
			)
		);

		/* Register the event Tag taxonomy. */
		register_taxonomy(
			$this->event_tag,
			array( $this->event_posttype ),
			array(
				'public'            => true,
				'show_ui'           => true,
				'show_in_nav_menus' => true,
				'show_tagcloud'     => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => false,
				'query_var'         => $this->event_tag,
				/* Labels used when displaying taxonomy and terms. */
				'labels'            => array(
					'name'                       => __( 'Event Tags', 'import-eventbrite-events' ),
					'singular_name'              => __( 'Event Tag', 'import-eventbrite-events' ),
					'menu_name'                  => __( 'Event Tags', 'import-eventbrite-events' ),
					'name_admin_bar'             => __( 'Event Tag', 'import-eventbrite-events' ),
					'search_items'               => __( 'Search Tags', 'import-eventbrite-events' ),
					'popular_items'              => __( 'Popular Tags', 'import-eventbrite-events' ),
					'all_items'                  => __( 'All Tags', 'import-eventbrite-events' ),
					'edit_item'                  => __( 'Edit Tag', 'import-eventbrite-events' ),
					'view_item'                  => __( 'View Tag', 'import-eventbrite-events' ),
					'update_item'                => __( 'Update Tag', 'import-eventbrite-events' ),
					'add_new_item'               => __( 'Add New Tag', 'import-eventbrite-events' ),
					'new_item_name'              => __( 'New Tag Name', 'import-eventbrite-events' ),
					'separate_items_with_commas' => __( 'Separate tags with commas', 'import-eventbrite-events' ),
					'add_or_remove_items'        => __( 'Add or remove tags', 'import-eventbrite-events' ),
					'choose_from_most_used'      => __( 'Choose from the most used tags', 'import-eventbrite-events' ),
					'not_found'                  => __( 'No tags found', 'import-eventbrite-events' ),
					'parent_item'                => null,
					'parent_item_colon'          => null,
				),
			)
		);

		register_taxonomy(
			$this->event_collection, array( $this->event_posttype ), array(
				'labels'            => array(
					'name'           => __( 'Event Collections', 'import-eventbrite-events' ),
					'singular_name'  => __( 'Event Collection', 'import-eventbrite-events' ),
					'menu_name'      => __( 'Event Collections', 'import-eventbrite-events' ),
					'name_admin_bar' => __( 'Event Collection', 'import-eventbrite-events' ),
					'search_items'   => __( 'Search Collections', 'import-eventbrite-events' ),
					'popular_items'  => __( 'Popular Collections', 'import-eventbrite-events' ),
					'parent_item'       => __( 'Parent Collection', 'import-eventbrite-events' ),
        			'parent_item_colon' => __( 'Parent Collection:', 'import-eventbrite-events' ),
					'not_found'      => __( 'No Collections found', 'import-eventbrite-events' ),
					'all_items'      => __( 'All Collections', 'import-eventbrite-events' ),
					'edit_item'      => __( 'Edit Collection', 'import-eventbrite-events' ),
					'view_item'      => __( 'View Collection', 'import-eventbrite-events' ),
					'update_item'    => __( 'Update Collection', 'import-eventbrite-events' ),
					'add_new_item'   => __( 'Add New Collection', 'import-eventbrite-events' ),
					'new_item_name'  => __( 'New Collection Name', 'import-eventbrite-events' ),
				),
				'public'            => true,
				'show_ui'           => true,
				'show_in_nav_menus' => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'query_var'         => true,
			)
		);
	}

	public function add_collection_fields() {
		?>
		<div class="form-field">
			<label for="collection_id"><?php esc_attr_e( 'Collection ID', 'import-eventbrite-events' ); ?></label>
			<input type="text" name="collection_id" id="collection_id" />
		</div>

		<div class="form-field">
			<label for="organizer_id"><?php esc_attr_e( 'Organizer ID', 'import-eventbrite-events' ); ?></label>
			<input type="text" name="organizer_id" id="organizer_id" />
		</div>

		<div class="form-field">
			<label for="collection_url"><?php esc_attr_e( 'Collection URL', 'import-eventbrite-events' ); ?></label>
			<input type="text" name="collection_url" id="collection_url" />
		</div>

		<div class="form-field">
			<label for="image_url"><?php esc_attr_e( 'Image URL', 'import-eventbrite-events' ); ?></label>
			<input type="text" name="image_url" id="image_url" />
		</div>
		<?php
	}

	/**
	 * Admin: Edit term fields
	 */
	public function edit_collection_fields( $term ) {

		$collection_id  = get_term_meta( $term->term_id, 'collection_id', true );
		$organizer_id   = get_term_meta( $term->term_id, 'organizer_id', true );
		$collection_url = get_term_meta( $term->term_id, 'collection_url', true );
		$image_url      = get_term_meta( $term->term_id, 'image_url', true );
		?>

		<tr class="form-field">
			<th scope="row"><label for="collection_id"><?php esc_attr_e( 'Collection ID', 'import-eventbrite-events' ); ?></label></th>
			<td><input type="text" name="collection_id" value="<?php echo esc_attr( $collection_id ); ?>"></td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="organizer_id"><?php esc_attr_e( 'Organizer ID', 'import-eventbrite-events' ); ?></label></th>
			<td><input type="text" name="organizer_id" value="<?php echo esc_attr( $organizer_id ); ?>"></td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="collection_url"><?php esc_attr_e( 'Collection URL', 'import-eventbrite-events' ); ?></label></th>
			<td><input type="text" name="collection_url" value="<?php echo esc_attr( $collection_url ); ?>"></td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="image_url"><?php esc_attr_e( 'Image URL', 'import-eventbrite-events' ); ?></label></th>
			<td><input type="text" name="image_url" value="<?php echo esc_attr( $image_url ); ?>"></td>
		</tr>

		<?php
	}

	/**
	 * Save term meta
	 */
	public function save_collection_fields( $term_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing

		if ( isset( $_POST['collection_id'] ) ) {
			update_term_meta( $term_id, 'collection_id', sanitize_text_field( wp_unslash( $_POST['collection_id'] ) ) );
		}

		if ( isset( $_POST['organizer_id'] ) ) {
			update_term_meta( $term_id, 'organizer_id', sanitize_text_field( wp_unslash( $_POST['organizer_id'] ) ) );
		}

		if ( isset( $_POST['collection_url'] ) ) {
			update_term_meta( $term_id, 'collection_url', esc_url_raw( wp_unslash( $_POST['collection_url'] ) ) );
		}

		if ( isset( $_POST['image_url'] ) ) {
			update_term_meta( $term_id, 'image_url', esc_url_raw( wp_unslash( $_POST['image_url'] ) ) );
		}
		
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}


	/*
     *  Add Meta box for team link meta box.
     */
	public function add_event_meta_boxes() {
		add_meta_box(
			'eventbrite_events_metabox',
			__( 'Events Details', 'import-eventbrite-events' ),
			array( $this, 'render_event_meta_boxes' ),
			array( $this->event_posttype ),
			'normal',
			'high'
		);
	}

	/*
     * Event meta box render
     */
	public function render_event_meta_boxes( $post ) {

		// Use nonce for verification
		wp_nonce_field( IEE_PLUGIN_DIR, 'iee_event_metabox_nonce' );

		$start_hour     = get_post_meta( $post->ID, 'event_start_hour', true );
		$start_minute   = get_post_meta( $post->ID, 'event_start_minute', true );
		$start_meridian = get_post_meta( $post->ID, 'event_start_meridian', true );
		$end_hour       = get_post_meta( $post->ID, 'event_end_hour', true );
		$end_minute     = get_post_meta( $post->ID, 'event_end_minute', true );
		$end_meridian   = get_post_meta( $post->ID, 'event_end_meridian', true );

		$fields = [
			'venue_name'     => __( 'Venue', 'import-eventbrite-events' ),
			'venue_address'  => __( 'Address', 'import-eventbrite-events' ),
			'venue_city'     => __( 'City', 'import-eventbrite-events' ),
			'venue_state'    => __( 'State', 'import-eventbrite-events' ),
			'venue_country'  => __( 'Country', 'import-eventbrite-events' ),
			'venue_zipcode'  => __( 'Zipcode', 'import-eventbrite-events' ),
			'venue_lat'      => __( 'Latitude', 'import-eventbrite-events' ),
			'venue_lon'      => __( 'Longitude', 'import-eventbrite-events' ),
			'venue_url'      => __( 'Website', 'import-eventbrite-events' ),
			'organizer_name' => __( 'Organizer Name', 'import-eventbrite-events' ),
			'organizer_email'=> __( 'Email', 'import-eventbrite-events' ),
			'organizer_phone'=> __( 'Phone', 'import-eventbrite-events' ),
			'organizer_url'  => __( 'Website', 'import-eventbrite-events' ),
			'iee_event_link' => __( 'Source Link', 'import-eventbrite-events' ),
		];

		?>

		<div class="iee_form_section">
			<h3><?php esc_attr_e( 'Time & Date', 'import-eventbrite-events' ); ?></h3>
			<hr>
			<div class="iee_form_row">
				<label for="event_start_date"><?php esc_attr_e( 'Start Date & Time', 'import-eventbrite-events' ); ?>:</label>
				<div class="iee_form_input_group">
					<input type="text" name="event_start_date" class="xt_datepicker" id="event_start_date" value="<?php echo esc_attr( get_post_meta( $post->ID, 'event_start_date', true ) ); ?>" /> @ 
					<?php
						$this->generate_dropdown( 'event_start', 'hour', $start_hour );
						$this->generate_dropdown( 'event_start', 'minute', $start_minute );
						$this->generate_dropdown( 'event_start', 'meridian', $start_meridian );
					?>
				</div>
			</div>

			<div class="iee_form_row">
				<label for="event_end_date"><?php esc_attr_e( 'End Date & Time', 'import-eventbrite-events' ); ?>:</label>
				<div class="iee_form_input_group">
					<input type="text" name="event_end_date" class="xt_datepicker" id="event_end_date" value="<?php echo esc_attr( get_post_meta( $post->ID, 'event_end_date', true ) ); ?>" /> @ 
					<?php
						$this->generate_dropdown( 'event_end', 'hour', $end_hour );
						$this->generate_dropdown( 'event_end', 'minute', $end_minute );
						$this->generate_dropdown( 'event_end', 'meridian', $end_meridian );
					?>
				</div>
			</div>
		</div>

		<div class="iee_form_section">
			<h3><?php esc_attr_e( 'Location Details', 'import-eventbrite-events' ); ?></h3>
			<hr>
			<?php
			foreach ( [ 'venue_name', 'venue_address', 'venue_city', 'venue_state', 'venue_country', 'venue_zipcode', 'venue_lat', 'venue_lon', 'venue_url' ] as $field ) {
				?>
				<div class="iee_form_row">
					<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $fields[ $field ] ); ?>:</label>
					<div class="iee_form_input_group">
						<input type="text" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( get_post_meta( $post->ID, $field, true ) ); ?>" />
					</div>
				</div>
				<?php
			}
			?>
		</div>

		<div class="iee_form_section">
			<h3><?php esc_attr_e( 'Organizer Details', 'import-eventbrite-events' ); ?></h3>
			<hr>
			<?php
			foreach ( [ 'organizer_name', 'organizer_email', 'organizer_phone', 'organizer_url' ] as $field ) {
				$type = $field === 'organizer_email' ? 'email' : 'text';
				?>
				<div class="iee_form_row">
					<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $fields[ $field ] ); ?>:</label>
					<div class="iee_form_input_group">
						<input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( get_post_meta( $post->ID, $field, true ) ); ?>" />
					</div>
				</div>
				<?php
			}
			?>
		</div>
		
		<div class="iee_form_section">
			<h3><?php esc_attr_e( 'Event Source Link', 'import-eventbrite-events' ); ?></h3>
			<hr>
			<div class="iee_form_row">
				<label for="event_source_link"><?php echo esc_html( $fields['iee_event_link'] ); ?>:</label>
				<div class="iee_form_input_group">
					<input type="text" name="event_source_link" id="event_source_link" value="<?php echo esc_url( get_post_meta( $post->ID, 'iee_event_link', true ) ); ?>" />
				</div>
			</div>
		</div>

		<div class="iee_form_section">
			<h3><?php esc_attr_e( 'Event Media & Structured Content', 'import-eventbrite-events' ); ?></h3>
			<hr>
			<?php
			$video_meta = get_post_meta( $post->ID, 'iee_featured_video', true );
			$video_url  = ( is_array( $video_meta ) && isset( $video_meta['url'] ) ) ? $video_meta['url'] : '';
			
			$gallery_meta = get_post_meta( $post->ID, 'iee_slider_images', true );
			$gallery_urls = is_array( $gallery_meta ) ? implode( "\n", $gallery_meta ) : '';

			$faqs_meta = get_post_meta( $post->ID, 'iee_event_faqs', true );
			$faqs_text = '';
			if ( is_array( $faqs_meta ) ) {
				foreach ( $faqs_meta as $faq ) {
					if ( isset( $faq['question'] ) && isset( $faq['answer'] ) ) {
						$faqs_text .= $faq['question'] . " | " . $faq['answer'] . "\n";
					}
				}
			}
			?>
			<div class="iee_form_row">
				<label for="iee_featured_video_url"><?php esc_attr_e( 'Promo Video URL', 'import-eventbrite-events' ); ?>:</label>
				<div class="iee_form_input_group">
					<input type="text" name="iee_featured_video_url" id="iee_featured_video_url" value="<?php echo esc_url( $video_url ); ?>" style="width: 100%;" />
				</div>
			</div>
			
			<div class="iee_form_row">
				<label for="iee_slider_images_urls"><?php esc_attr_e( 'Gallery Images URLs', 'import-eventbrite-events' ); ?>:</label>
				<div class="iee_form_input_group">
					<textarea name="iee_slider_images_urls" id="iee_slider_images_urls" rows="5" style="width: 100%;" placeholder="Enter one image URL per line"><?php echo esc_textarea( $gallery_urls ); ?></textarea>
					<span class="description"><?php esc_attr_e( 'Enter one image URL per line.', 'import-eventbrite-events' ); ?></span>
				</div>
			</div>

			<div class="iee_form_row">
				<label for="iee_event_faqs_text"><?php esc_attr_e( 'Event FAQs', 'import-eventbrite-events' ); ?>:</label>
				<div class="iee_form_input_group">
					<textarea name="iee_event_faqs_text" id="iee_event_faqs_text" rows="5" style="width: 100%;" placeholder="Question | Answer"><?php echo esc_textarea( $faqs_text ); ?></textarea>
					<span class="description"><?php esc_attr_e( 'Format: Question | Answer (one FAQ per line)', 'import-eventbrite-events' ); ?></span>
				</div>
			</div>
		</div>

		<?php
	}

	/**
	 * generate dropdowns for event time.
	 */
	function generate_dropdown( $start_end, $type, $selected = '' ) {
		if ( $start_end == '' || $type == '' ) {
			return;
		}
		$select_name = $start_end . '_' . $type;
		if ( $type == 'hour' ) {
			?>
			<select name="<?php echo esc_attr( $select_name ); ?>">
				<option value="01" <?php selected( $selected, '01' ); ?>>01</option>
				<option value="02" <?php selected( $selected, '02' ); ?>>02</option>
				<option value="03" <?php selected( $selected, '03' ); ?>>03</option>
				<option value="04" <?php selected( $selected, '04' ); ?>>04</option>
				<option value="05" <?php selected( $selected, '05' ); ?>>05</option>
				<option value="06" <?php selected( $selected, '06' ); ?>>06</option>
				<option value="07" <?php selected( $selected, '07' ); ?>>07</option>
				<option value="08" <?php selected( $selected, '08' ); ?>>08</option>
				<option value="09" <?php selected( $selected, '09' ); ?>>09</option>
				<option value="10" <?php selected( $selected, '10' ); ?>>10</option>
				<option value="11" <?php selected( $selected, '11' ); ?>>11</option>
				<option value="12" <?php selected( $selected, '12' ); ?>>12</option>
			</select>
			<?php
		} elseif ( $type == 'minute' ) {
			?>
			<select name="<?php echo esc_attr( $select_name ); ?>">
				<option value="00" <?php selected( $selected, '00' ); ?>>00</option>
				<option value="05" <?php selected( $selected, '05' ); ?>>05</option>
				<option value="10" <?php selected( $selected, '10' ); ?>>10</option>
				<option value="15" <?php selected( $selected, '15' ); ?>>15</option>
				<option value="20" <?php selected( $selected, '20' ); ?>>20</option>
				<option value="25" <?php selected( $selected, '25' ); ?>>25</option>
				<option value="30" <?php selected( $selected, '30' ); ?>>30</option>
				<option value="35" <?php selected( $selected, '35' ); ?>>35</option>
				<option value="40" <?php selected( $selected, '40' ); ?>>40</option>
				<option value="45" <?php selected( $selected, '45' ); ?>>45</option>
				<option value="50" <?php selected( $selected, '50' ); ?>>50</option>
				<option value="55" <?php selected( $selected, '55' ); ?>>55</option>
			</select>
			<?php
		} elseif ( $type == 'meridian' ) {
			?>
			<select name="<?php echo esc_attr( $select_name ); ?>">
				<option value="am" <?php selected( $selected, 'am' ); ?>>am</option>
				<option value="pm" <?php selected( $selected, 'pm' ); ?>>pm</option>
			</select>
			<?php
		}
	}

	/**
	 * Save Testimonial meta box Options
	 */
	public function save_event_meta_boxes( $post_id, $post ) {
		// Verify the nonce before proceeding.
		if ( ! isset( $_POST['iee_event_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash ( $_POST['iee_event_metabox_nonce'] ) ), IEE_PLUGIN_DIR ) ) {
			return $post_id;
		}

		// check user capability to edit post
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return $post_id;
		}

		// can't save if auto save or revision
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return $post_id;
		}

		// check if team then save it.
		if ( $post->post_type != $this->event_posttype ) {
			return $post_id;
		}

		// Event Date & time Details
		$allowed_hours     = array();
		for ( $h = 0; $h <= 23; $h++ ) {
			$allowed_hours[] = sprintf( '%02d', $h );
			$allowed_hours[] = (string) $h;
		}
		$allowed_minutes   = array();
		for ( $m = 0; $m <= 59; $m++ ) {
			$allowed_minutes[] = sprintf( '%02d', $m );
			$allowed_minutes[] = (string) $m;
		}
		$allowed_meridians = array( 'am', 'pm' );

		$event_start_date     = isset( $_POST['event_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_start_date'] ) ) : '';
		$event_end_date       = isset( $_POST['event_end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_end_date'] ) ) : '';
		$raw_start_hour       = isset( $_POST['event_start_hour'] ) ? sanitize_text_field( wp_unslash( $_POST['event_start_hour'] ) ) : '';
		$event_start_hour     = in_array( $raw_start_hour, $allowed_hours, true ) ? $raw_start_hour : '12';
		$raw_start_minute     = isset( $_POST['event_start_minute'] ) ? sanitize_text_field( wp_unslash( $_POST['event_start_minute'] ) ) : '';
		$event_start_minute   = in_array( $raw_start_minute, $allowed_minutes, true ) ? $raw_start_minute : '00';
		$raw_start_meridian   = isset( $_POST['event_start_meridian'] ) ? strtolower( sanitize_text_field( wp_unslash( $_POST['event_start_meridian'] ) ) ) : '';
		$event_start_meridian = in_array( $raw_start_meridian, $allowed_meridians, true ) ? $raw_start_meridian : 'am';
		$raw_end_hour         = isset( $_POST['event_end_hour'] ) ? sanitize_text_field( wp_unslash( $_POST['event_end_hour'] ) ) : '';
		$event_end_hour       = in_array( $raw_end_hour, $allowed_hours, true ) ? $raw_end_hour : '12';
		$raw_end_minute       = isset( $_POST['event_end_minute'] ) ? sanitize_text_field( wp_unslash( $_POST['event_end_minute'] ) ) : '';
		$event_end_minute     = in_array( $raw_end_minute, $allowed_minutes, true ) ? $raw_end_minute : '00';
		$raw_end_meridian     = isset( $_POST['event_end_meridian'] ) ? strtolower( sanitize_text_field( wp_unslash( $_POST['event_end_meridian'] ) ) ) : '';
		$event_end_meridian   = in_array( $raw_end_meridian, $allowed_meridians, true ) ? $raw_end_meridian : 'am';

		$start_time = $event_start_date . ' ' . $event_start_hour . ':' . $event_start_minute . ' ' . $event_start_meridian;
		$end_time   = $event_end_date . ' ' . $event_end_hour . ':' . $event_end_minute . ' ' . $event_end_meridian;
		$start_ts   = strtotime( $start_time );
		$end_ts     = strtotime( $end_time );

		// Venue Deatails
		$venue_name    = isset( $_POST['venue_name'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_name'] ) ) : '';
		$venue_address = isset( $_POST['venue_address'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_address'] ) ) : '';
		$venue_city    = isset( $_POST['venue_city'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_city'] ) ) : '';
		$venue_state   = isset( $_POST['venue_state'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_state'] ) ) : '';
		$venue_country = isset( $_POST['venue_country'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_country'] ) ) : '';
		$venue_zipcode = isset( $_POST['venue_zipcode'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_zipcode'] ) ) : '';
		$raw_lat       = isset( $_POST['venue_lat'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_lat'] ) ) : '';
		$venue_lat     = ( '' !== $raw_lat && is_numeric( $raw_lat ) ) ? (string) $raw_lat : '';
		$raw_lon       = isset( $_POST['venue_lon'] ) ? sanitize_text_field( wp_unslash( $_POST['venue_lon'] ) ) : '';
		$venue_lon     = ( '' !== $raw_lon && is_numeric( $raw_lon ) ) ? (string) $raw_lon : '';
		$venue_url     = isset( $_POST['venue_url'] ) ? esc_url_raw( wp_unslash( $_POST['venue_url'] ) ) : '';

		// Oraganizer Deatails
		$organizer_name  = isset( $_POST['organizer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['organizer_name'] ) ) : '';
		$organizer_email = isset( $_POST['organizer_email'] ) ? sanitize_email( wp_unslash( $_POST['organizer_email'] ) ) : '';
		$organizer_phone = isset( $_POST['organizer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['organizer_phone'] ) ) : '';
		$organizer_url   = isset( $_POST['organizer_url'] ) ? esc_url_raw( wp_unslash( $_POST['organizer_url'] ) ) : '';
		
		// Event Source Link
		$event_source_link   = isset( $_POST['event_source_link'] ) ? esc_url_raw( wp_unslash( $_POST['event_source_link'] ) ) : '';

		// Save Event Data
		// Date & Time
		update_post_meta( $post_id, 'event_start_date', $event_start_date );
		update_post_meta( $post_id, 'event_start_hour', $event_start_hour );
		update_post_meta( $post_id, 'event_start_minute', $event_start_minute );
		update_post_meta( $post_id, 'event_start_meridian', $event_start_meridian );
		update_post_meta( $post_id, 'event_end_date', $event_end_date );
		update_post_meta( $post_id, 'event_end_hour', $event_end_hour );


		// Save Media & Structured Content
		if ( isset( $_POST['iee_featured_video_url'] ) ) {
			$video_url = esc_url_raw( wp_unslash( $_POST['iee_featured_video_url'] ) );
			if ( ! empty( $video_url ) ) {
				update_post_meta( $post_id, 'iee_featured_video', array( 'url' => $video_url ) );
			} else {
				delete_post_meta( $post_id, 'iee_featured_video' );
			}
		}

		if ( isset( $_POST['iee_slider_images_urls'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$gallery_text = wp_unslash( $_POST['iee_slider_images_urls'] );
			$gallery_lines = array_filter( array_map( 'trim', explode( "\n", $gallery_text ) ) );
			$gallery_urls = array();
			foreach ( $gallery_lines as $url ) {
				$clean_url = esc_url_raw( $url );
				if ( ! empty( $clean_url ) ) {
					$gallery_urls[] = $clean_url;
				}
			}
			if ( ! empty( $gallery_urls ) ) {
				update_post_meta( $post_id, 'iee_slider_images', $gallery_urls );
			} else {
				delete_post_meta( $post_id, 'iee_slider_images' );
			}
		}

		if ( isset( $_POST['iee_event_faqs_text'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$faqs_text = wp_unslash( $_POST['iee_event_faqs_text'] );
			$faqs_lines = array_filter( array_map( 'trim', explode( "\n", $faqs_text ) ) );
			$faqs_array = array();
			foreach ( $faqs_lines as $line ) {
				$parts = explode( '|', $line, 2 );
				if ( count( $parts ) === 2 ) {
					$faqs_array[] = array(
						'question' => sanitize_text_field( trim( $parts[0] ) ),
						'answer'   => wp_kses_post( trim( $parts[1] ) ),
					);
				}
			}
			if ( ! empty( $faqs_array ) ) {
				update_post_meta( $post_id, 'iee_event_faqs', $faqs_array );
			} else {
				delete_post_meta( $post_id, 'iee_event_faqs' );
			}
		}

		update_post_meta( $post_id, 'event_end_minute', $event_end_minute );
		update_post_meta( $post_id, 'event_end_meridian', $event_end_meridian );
		update_post_meta( $post_id, 'start_ts', $start_ts );
		update_post_meta( $post_id, 'end_ts', $end_ts );

		// Venue
		update_post_meta( $post_id, 'venue_name', $venue_name );
		update_post_meta( $post_id, 'venue_address', $venue_address );
		update_post_meta( $post_id, 'venue_city', $venue_city );
		update_post_meta( $post_id, 'venue_state', $venue_state );
		update_post_meta( $post_id, 'venue_country', $venue_country );
		update_post_meta( $post_id, 'venue_zipcode', $venue_zipcode );
		update_post_meta( $post_id, 'venue_lat', $venue_lat );
		update_post_meta( $post_id, 'venue_lon', $venue_lon );
		update_post_meta( $post_id, 'venue_url', $venue_url );

		// Organizer
		update_post_meta( $post_id, 'organizer_name', $organizer_name );
		update_post_meta( $post_id, 'organizer_email', $organizer_email );
		update_post_meta( $post_id, 'organizer_phone', $organizer_phone );
		update_post_meta( $post_id, 'organizer_url', $organizer_url );
		
		// Event Source Link
		update_post_meta( $post_id, 'iee_event_link', $event_source_link );
	}

	/**
	 * Add column to event listing in admin
	 */
	function eventbrite_events_columns( $cols ) {
		$cols['iee_event_start_date'] = __( 'Start Date', 'import-eventbrite-events' );
		return $cols;
	}

	/**
	 * set column data
	 */
	function eventbrite_events_columns_data( $column, $post_id ) {
		switch ( $column ) {
			case 'iee_event_start_date':
				$start_date = get_post_meta( $post_id, 'event_start_date', true );
				if ( $start_date != '' ) {
					$start_date = strtotime( $start_date );
					echo esc_attr( gmdate( 'F j, Y', $start_date ) );
				} else {
					echo '-';
				}

				break;
		}
	}

	/**
	 * Override the single template to remove the sidebar and provide full-width layout.
	 *
	 * @param string $single Template path
	 * @return string
	 */
	public function eventbrite_events_single_template( $single ) {
		global $post;

		if ( $post->post_type === $this->event_posttype ) {
			// Look for template in pro plugin directory first
			if ( defined( 'IEEPRO_PLUGIN_DIR' ) ) {
				$custom_template = IEEPRO_PLUGIN_DIR . 'templates/single-eventbrite_events.php';
				if ( file_exists( $custom_template ) ) {
					return $custom_template;
				}
			}
		}

		return $single;
	}

	/**
	 * render event information above event content
	 */
	function eventbrite_events_meta_before_content( $content ) {
		global $iee_skip_meta_injection;
		if ( ! empty( $iee_skip_meta_injection ) ) {
			return $content;
		}

		static $is_rendering = false;
		if ( $is_rendering ) {
			return $content;
		}
		if ( is_singular( $this->event_posttype ) ) {
			$iee_ap_options = get_option( IEE_AP_OPTIONS );
			$details_layout = isset( $iee_ap_options['details_layout'] ) ? $iee_ap_options['details_layout'] : 'default';

			// Non-pro users can only use the default layout
			if ( ! iee_is_pro() ) {
				$details_layout = 'default';
			}


			// Pass content for custom layouts
			global $iee_event_content_for_template;
			$iee_event_content_for_template = $content;

			// Traditional PHP templates
			$event_details = $this->eventbrite_events_get_event_meta( get_the_ID(), $details_layout );
			
			if ( $details_layout === 'template2' || $details_layout === 'template3' || $details_layout === 'template4' || $details_layout === 'template5' || $details_layout === 'template6' ) {
				$content = $event_details;
			} else {
				$content = $event_details . $content;
			}
		}
		return $content;
	}

	/**
	 * get meta information for event.
	 */
	function eventbrite_events_get_event_meta( $event_id = '', $layout = 'default' ) {

		ob_start();

		$pro_template_path = defined( 'IEEPRO_PLUGIN_DIR' ) ? IEEPRO_PLUGIN_DIR . 'templates/' : '';

		if ( iee_is_pro() && $layout === 'template2' ) {
			get_iee_template( 'iee-event-meta-2.php', array(), 'import-eventbrite-events', $pro_template_path );
		} elseif ( iee_is_pro() && $layout === 'template3' ) {
			get_iee_template( 'iee-event-meta-3.php', array(), 'import-eventbrite-events', $pro_template_path );
		} elseif ( iee_is_pro() && $layout === 'template4' ) {
			get_iee_template( 'iee-event-meta-4.php', array(), 'import-eventbrite-events', $pro_template_path );
		} elseif ( iee_is_pro() && $layout === 'template5' ) {
			get_iee_template( 'iee-event-meta-5.php', array(), 'import-eventbrite-events', $pro_template_path );
		} elseif ( iee_is_pro() && $layout === 'template6' ) {
			get_iee_template( 'iee-event-meta-6.php', array(), 'import-eventbrite-events', $pro_template_path );
		} else {
			get_iee_template( 'iee-event-meta.php' );
		}

		$event_meta_details = ob_get_contents();
		ob_end_clean();
		return $event_meta_details;
	}

	/**
	 * render events lisiting.
	 */
	public function eventbrite_events_archive( $atts = array() ) {
		// [eventbrite_events layout="style2" col='2' posts_per_page='12' category="cat1,cat2" past_events="yes" order="desc" orderby="" start_date="" end_date="" ]

		$atts = (array) $atts;
		/* integers */
		$max_per_page           = max( 1, (int) apply_filters( 'iee_max_posts_per_page', 100 ) );
		$atts['paged']          = isset( $atts['paged'] ) ? min( 1000, max( 1, absint( $atts['paged'] ) ) ) : 1;
		$atts['posts_per_page'] = ( isset( $atts['posts_per_page'] ) && '' !== $atts['posts_per_page'] ) ? min( $max_per_page, max( 1, absint( $atts['posts_per_page'] ) ) ) : '';
		$atts['col']            = isset( $atts['col'] ) ? min( 6, max( 1, absint( $atts['col'] ) ) ) : 2;

		/* yes/no flags */
		$atts['ajaxpagi']    = ( isset( $atts['ajaxpagi'] ) && $atts['ajaxpagi'] === 'yes' ) ? 'yes' : 'no';
		$atts['past_events'] = ( isset( $atts['past_events'] ) && ( $atts['past_events'] === 'yes' || $atts['past_events'] === true ) ) ? 'yes' : '';

		if ( 'yes' === $atts['ajaxpagi'] && ! wp_doing_ajax() ) {
			wp_enqueue_script( 'iee-ajax-pagi' );
		}
		
		/* custom filters */
		$atts['display_sold_out'] = (isset($atts['display_sold_out']) && in_array(strtolower($atts['display_sold_out']), array('yes', 'no'))) ? strtolower($atts['display_sold_out']) : '';
		$atts['display_online']   = (isset($atts['display_online']) && in_array(strtolower($atts['display_online']), array('yes', 'no'))) ? strtolower($atts['display_online']) : '';

		/* layout whitelist */
		$allowed_layouts = array( 'style1', 'style2', 'style3', 'style4', 'style5', 'style6' );
		$atts['layout'] = (isset($atts['layout']) && in_array($atts['layout'], $allowed_layouts, true)) ? $atts['layout'] : 'style1';

		/* order */
		$atts['order'] = (isset($atts['order']) && strtoupper($atts['order']) === 'DESC') ? 'DESC' : 'ASC';

		/* orderby whitelist */
		$allowed_orderby = array( 'post_title', 'meta_value', 'event_start_date' );
		$atts['orderby'] = (isset($atts['orderby']) && in_array($atts['orderby'], $allowed_orderby, true)) ? $atts['orderby'] : '';
		
		$current_date = current_time( 'timestamp' );
		$ajaxpagi     = isset( $atts['ajaxpagi'] ) ? $atts['ajaxpagi'] : '';
		if ( $ajaxpagi != 'yes' ) {
			$paged        = ( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1 );
			if ( is_front_page() ) {
				$paged = ( get_query_var( 'page' ) ? get_query_var( 'page' ) : 1 );
			}
		}else{
			$paged  = isset( $atts['paged'] ) ? $atts['paged'] : 1;
		}
		$eve_args = array(
			'post_type'   => 'eventbrite_events',
			'post_status' => 'publish',
			'meta_key'    => 'start_ts', //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'paged'       => $paged,
		);

		// posts per page
		if ( isset( $atts['posts_per_page'] ) && $atts['posts_per_page'] != '' && is_numeric( $atts['posts_per_page'] ) ) {
			$eve_args['posts_per_page'] = $atts['posts_per_page'];
		}

		// Past Events
		if ( ( isset( $atts['start_date'] ) && $atts['start_date'] != '' ) || ( isset( $atts['end_date'] ) && $atts['end_date'] != '' ) ) {
			$start_date_str = $end_date_str = '';
			if ( isset( $atts['start_date'] ) && $atts['start_date'] != '' ) {
				try {
					$start_date_str = strtotime( sanitize_text_field( $atts['start_date'] ) );
				} catch ( Exception $e ) {
					$start_date_str = '';
				}
			}
			if ( isset( $atts['end_date'] ) && $atts['end_date'] != '' ) {
				try {
					$end_date_str = strtotime( sanitize_text_field( $atts['end_date'] ) );
				} catch ( Exception $e ) {
					$end_date_str = '';
				}
			}

			if ( $start_date_str != '' && $end_date_str != '' ) {
				$eve_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array(
						'key'     => 'end_ts',
						'compare' => '>=',
						'value'   => $start_date_str,
					),
					array(
						'key'     => 'start_ts',
						'compare' => '<=',
						'value'   => $end_date_str,
					),
				);
			} elseif ( $start_date_str != '' ) {
				$eve_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => 'end_ts',
						'compare' => '>=',
						'value'   => $start_date_str,
					),
				);
			} elseif ( $end_date_str != '' ) {
				$eve_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array(
						'key'     => 'end_ts',
						'compare' => '>=',
						'value'   => strtotime( gmdate( 'Y-m-d' ) ),
					),
					array(
						'key'     => 'start_ts',
						'compare' => '<=',
						'value'   => $end_date_str,
					),
				);
			}
		} else {
			if( isset( $atts['past_events'] ) && $atts['past_events'] === true ){
				$atts['past_events'] = "yes";
			}
			if ( isset( $atts['past_events'] ) && $atts['past_events'] == 'yes' ) {
				$eve_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => 'end_ts',
						'compare' => '<=',
						'value'   => $current_date,
					),
				);
			} else {
				$eve_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => 'end_ts',
						'compare' => '>=',
						'value'   => $current_date,
					),
				);
			}
		}

		// Sold out filter
		if ( $atts['display_sold_out'] != '' ) {
			if ( ! isset( $eve_args['meta_query'] ) ) {
				$eve_args['meta_query'] = array();
			}
			if ( count( $eve_args['meta_query'] ) > 0 && ! isset( $eve_args['meta_query']['relation'] ) ) {
				$eve_args['meta_query']['relation'] = 'AND';
			}
			if ( 'no' === $atts['display_sold_out'] ) {
				$eve_args['meta_query'][] = array(
					'relation' => 'OR',
					array(
						'key'     => 'iee_is_sold_out',
						'value'   => 'no',
						'compare' => '=',
					),
					array(
						'key'     => 'iee_is_sold_out',
						'compare' => 'NOT EXISTS',
					),
				);
			} else {
				$eve_args['meta_query'][] = array(
					'key'     => 'iee_is_sold_out',
					'value'   => 'yes',
					'compare' => '=',
				);
			}
		}

		// Online filter
		if ( $atts['display_online'] != '' ) {
			if ( ! isset( $eve_args['meta_query'] ) ) {
				$eve_args['meta_query'] = array();
			}
			if ( count( $eve_args['meta_query'] ) > 0 && ! isset( $eve_args['meta_query']['relation'] ) ) {
				$eve_args['meta_query']['relation'] = 'AND';
			}
			if ( 'no' === $atts['display_online'] ) {
				$eve_args['meta_query'][] = array(
					'relation' => 'OR',
					array(
						'key'     => 'iee_online_event',
						'value'   => 'no',
						'compare' => '=',
					),
					array(
						'key'     => 'iee_online_event',
						'compare' => 'NOT EXISTS',
					),
				);
			} else {
				$eve_args['meta_query'][] = array(
					'key'     => 'iee_online_event',
					'value'   => 'yes',
					'compare' => '=',
				);
			}
		}

		// Category
		if ( isset( $atts['category'] ) && $atts['category'] != '' ) {
			$categories = explode( ',', $atts['category'] );
			$tax_field  = 'slug';
			if ( is_numeric( implode( '', $categories ) ) ) {
				$tax_field = 'term_id';
			}
			if ( ! empty( $categories ) ) {
				$eve_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => $this->event_category,
						'field'    => $tax_field,
						'terms'    => $categories,
					),
				);
			}
		}

		// Collection
		if ( isset( $atts['collection'] ) && $atts['collection'] != '' ) {
			$collections = explode( ',', $atts['collection'] );
			$tax_field  = 'slug';
			if ( is_numeric( implode( '', $collections ) ) ) {
				$tax_field = 'term_id';
			}
			if ( ! empty( $collections ) ) {
				$eve_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => $this->event_collection,
						'field'    => $tax_field,
						'terms'    => $collections,
					),
				);
			}
		}
		
		// Organizer
		if ( isset( $atts['organizer'] ) && $atts['organizer'] != '' ) {

			$organizers = explode( ',', $atts['organizer'] );

			if ( ! empty( $organizers ) ) {

				$eve_args['meta_query'][] = array(
					'key'     => 'organizer_id',
					'value'   => $organizers,
					'compare' => 'IN',
				);
			}
		}

		// Order by
		if ( isset( $atts['orderby'] ) && $atts['orderby'] != '' ) {
			if ( $atts['orderby'] == 'event_start_date' || $atts['orderby'] == 'event_end_date' ) {
				if ( $atts['orderby'] == 'event_end_date' ) {
					$eve_args['meta_key'] = 'end_ts'; //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				}
				$eve_args['orderby'] = 'meta_value';
			} else {
				$eve_args['orderby'] = sanitize_text_field( $atts['orderby'] );
			}
		} else {
			$eve_args['orderby'] = 'meta_value';
		}

		// Order
		if ( isset( $atts['order'] ) && $atts['order'] != '' ) {
			if ( strtoupper( $atts['order'] ) == 'DESC' || strtoupper( $atts['order'] ) == 'ASC' ) {
				$eve_args['order'] = sanitize_text_field( $atts['order'] );
			}
		} else {
			if( isset( $atts['past_events'] ) && $atts['past_events'] === true ){
				$atts['past_events'] = "yes";
			}
			if ( isset( $atts['past_events'] ) && $atts['past_events'] == 'yes' && $eve_args['orderby'] == 'meta_value' ) {
				$eve_args['order'] = 'DESC';
			} else {
				$eve_args['order'] = 'ASC';
			}
		}

		$col       = 2;
		$css_class = 'col-iee-md-6';
		if ( isset( $atts['col'] ) && $atts['col'] != '' && is_numeric( $atts['col'] ) ) {
			$col = $atts['col'];
			switch ( $col ) {
				case '1':
					$css_class = 'col-iee-md-12';
					break;

				case '2':
					$css_class = 'col-iee-md-6';
					break;

				case '3':
					$css_class = 'col-iee-md-4';
					break;

				case '4':
					$css_class = 'col-iee-md-3';
					break;

				default:
					$css_class = 'col-iee-md-4';
					break;
			}
		}
		$eventbrite_events = new WP_Query( $eve_args );

		$wp_list_events = '';
		/* Start the Loop */
		if ( is_front_page() ) {
			$curr_paged = $paged;
			global $paged;
			$temp_paged = $paged;
			$paged      = $curr_paged;
		}
		$iee_options = get_option( IEE_OPTIONS );
		$accent_color = isset( $iee_options['accent_color'] ) ? $iee_options['accent_color'] : '#039ED7';
		$direct_link = isset( $iee_options['direct_link'] ) ? $iee_options['direct_link'] : 'no';
		if ( ! iee_is_pro() ) {
			$direct_link = 'no';
		}
		ob_start();
		?>
		<div class="iee_archive row_grid" data-paged="<?php echo esc_attr( $paged ); ?>" data-shortcode="<?php echo esc_attr( wp_json_encode($atts, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ); ?>" >
			<?php
			if( isset( $atts['layout'] ) && $atts['layout'] == 'style6' ){
				?>
				<div class="iee6_events-container">
				<?php
			}
			if( isset( $atts['layout'] ) && $atts['layout'] == 'style5' && iee_is_pro() ){	
				?>
				<div class="iee5_main_container">
				<?php
			}
					$template_args              = array();
					$template_args['css_class'] = $css_class;
					$template_args['direct_link'] = $direct_link;

					if ( $eventbrite_events->have_posts() ) :
						while ( $eventbrite_events->have_posts() ) :
							$eventbrite_events->the_post();

							if( isset( $atts['layout'] ) && $atts['layout'] == 'style2' && iee_is_pro() ){
								get_iee_template( 'iee-archive-content2.php', $template_args );
							}elseif( isset( $atts['layout'] ) && $atts['layout'] == 'style3' && iee_is_pro() ){
								get_iee_template( 'iee-archive-content3.php', $template_args );
							}elseif( isset( $atts['layout'] ) && $atts['layout'] == 'style4' && iee_is_pro() ){
								get_iee_template( 'iee-archive-content4.php', $template_args );
							}elseif( isset( $atts['layout'] ) && $atts['layout'] == 'style5' && iee_is_pro() ){
								get_iee_template( 'iee-archive-content5.php', $template_args );
							}elseif( isset( $atts['layout'] ) && $atts['layout'] == 'style6' && iee_is_pro() ){
								get_iee_template( 'iee-archive-content6.php', $template_args );
							}else{
								get_iee_template( 'iee-archive-content.php', $template_args );
							}

						endwhile; // End of the loop.
						
						$iee_ap_options       = get_option( IEE_AP_OPTIONS );
						$eventbrite_optionsap = isset( $iee_ap_options ) ? $iee_ap_options : array();
						$next_event_text      = isset( $eventbrite_optionsap['next_event_text'] ) ? $eventbrite_optionsap['next_event_text'] : 'Next Events';
						$previous_events      = isset( $eventbrite_optionsap['previous_event_text'] ) ? $eventbrite_optionsap['previous_event_text'] : 'Previous Events';

						if ( isset( $atts['ajaxpagi'] ) && $atts['ajaxpagi'] == 'yes' ) {
							if ( $eventbrite_events->max_num_pages > 1 ) { ?>
								<div class="col-iee-md-12">
									<nav class="prev-next-posts">
										<div class="prev-posts-link alignright">
											<?php if($paged < $eventbrite_events->max_num_pages) : ?>
												<a href="#" class="iee-next-page" data-page="<?php echo esc_attr( $paged + 1 ); ?>"><?php echo esc_html( $next_event_text ); ?> &raquo;</a>
											<?php endif; ?>
										</div>
										<div class="next-posts-link alignleft">
											<?php if($paged > 1) : ?>
												<a href="#" class="iee-prev-page" data-page="<?php echo esc_attr( $paged - 1 ); ?>">&laquo; <?php echo esc_html( $previous_events ); ?></a>
											<?php endif; ?>
										</div>
									</nav>
								</div>
								<?php
							}
						}else{
							if ( $eventbrite_events->max_num_pages > 1 ) : // custom pagination
							?>
								<div class="col-iee-md-12">
									<nav class="prev-next-posts">
										<div class="prev-posts-link alignright">
											<?php
											$next_events_link = get_next_posts_link( esc_html( $next_event_text ) . ' &raquo;', $eventbrite_events->max_num_pages );
											if ( $next_events_link ) {
												echo wp_kses_post( $next_events_link );
											}
											?>
										</div>
										<div class="next-posts-link alignleft">
											<?php
											$prev_events_link = get_previous_posts_link( '&laquo; ' . esc_html( $previous_events ) );
											if ( $prev_events_link ) {
												echo wp_kses_post( $prev_events_link );
											}
											?>
										</div>
									</nav>
								</div>
							<?php
							endif;
						}
					else :
						echo esc_html( apply_filters( 'iee_no_events_found_message', esc_html__( 'There are no upcoming Events at this time.', 'import-eventbrite-events' ) ) );
					endif;
					?>
			<?php
			if( isset( $atts['layout'] ) && $atts['layout'] == 'style6' && iee_is_pro() ){
				?>
				</div>
				<?php
			}
			if( isset( $atts['layout'] ) && $atts['layout'] == 'style5' && iee_is_pro() ){	
				?>
				</div>
				<?php
			}
			?>
		</div>
		<style type="text/css">
			.iee_archive .iee_event .event_date{
			    background-color: <?php echo esc_attr( $accent_color ); ?>;
			}
			.iee_archive .iee_event .event_desc .event_title{
			    color: <?php echo esc_attr( $accent_color ); ?>;
			}
			.iee-style4-main-div > div::before {
				background-color: <?php echo esc_attr( $accent_color ); ?>;
      }
			.iee-event-count, .iee-event-meta > div, .iee-event-meta > div i, .iee-event-info h4 a:hover {
				color: <?php echo esc_attr( $accent_color ); ?>;
			}
			.iee-theme-btn{
				background: <?php echo esc_attr( $accent_color ); ?>;
			}
		</style>
		<?php
		do_action( 'iee_after_event_list', $eventbrite_events );
		$wp_list_events = ob_get_contents();
		ob_end_clean();
		wp_reset_postdata();
		if ( is_front_page() ) {
			global $paged;
			$paged = $temp_paged;
		}
		return $wp_list_events;
	}
}
