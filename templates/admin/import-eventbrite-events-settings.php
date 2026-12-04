<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $iee_events;
$iee_options        = get_option( IEE_OPTIONS );
$eventbrite_options = isset( $iee_options ) ? $iee_options : array();
$iee_google_maps_api_key = get_option( 'iee_google_maps_api_key', array() );

$iee_ap_options       = get_option( IEE_AP_OPTIONS );
$eventbrite_optionsap = isset( $iee_ap_options ) ? $iee_ap_options : array();
?>

<div class="iee-card" style="margin-top:20px;" >
	<div class="iee-content"  aria-expanded="true" style="padding: 10px 20px;">
		<div id="postbox-container-2" class="postbox-container">
			<div class="">
				<div class="iee-app">
					<div class="iee-tabs">
						<div class="tabs-scroller">
							<div class="var-tabs var-tabs--item-horizontal var-tabs--layout-horizontal-padding iee_navbar nav-tab-wrapper">
								<div class="var-tabs__tab-wrap var-tabs--layout-horizontal iee_nav_tabs">
									<a href="javascript:void(0)" class="var-tab var-tab--active iee_tab_link"  data-tab="settings">
										<span class="tab-label"><?php esc_attr_e( 'General Settings', 'import-eventbrite-events' ); ?></span>
									</a>
									<a href="javascript:void(0)" class="var-tab var-tab--inactive iee_tab_link"  data-tab="appearance">
										<span class="tab-label"><?php esc_attr_e( 'Appearance', 'import-eventbrite-events' ); ?></span>
									</a>
									<a href="javascript:void(0)"  class="var-tab var-tab--inactive iee_tab_link" data-tab="google_maps_key" >
										<span class="tab-label"><?php esc_attr_e( 'Google Maps API', 'import-eventbrite-events' ); ?></span>
									</a>
									<?php if( iee_is_pro() ){ ?>
										<a href="javascript:void(0)"  class="var-tab var-tab--inactive iee_tab_link" data-tab="license">
											<span class="tab-label"><?php esc_attr_e( 'License', 'import-eventbrite-events' ); ?></span>
										</a>
									<?php } ?>
								</div>
							</div>
						</div>
					</div>
				</div>
				
				<div id="poststuff">
					<div id="settings" class="iee_tab_content var-tab--active" style="margin-top: 15px;">
						<div class="iee_container">
							<div class="iee_row">
								<form method="post" id="iee_setting_form">

									<div class="iee-inner-main-section iee-new-feature" >
                                        <div class="iee-inner-section-1" >
                                            <span class="iee-title-text">
												<?php esc_attr_e( 'Import Event With Standard API', 'import-eventbrite-events' ); ?>
												<br/>
												<?php esc_attr_e( '(No Private Token Required)', 'import-eventbrite-events' ); ?>
											</span>
                                        </div>
                                        <div class="iee-inner-section-2" >
                                            <?php
                                                $using_standard_api = isset( $eventbrite_options['using_standard_api'] ) ? $eventbrite_options['using_standard_api'] : 'no';
                                            ?>
                                            <input type="checkbox" name="eventbrite[using_standard_api]" value="yes" <?php if( $using_standard_api == 'yes' ) { echo 'checked="checked"'; } ?> />
                                            <span class="iee_small">
                                                <strong><?php esc_attr_e( 'Using "Import Event With Standard API" lets you fetch events directly. No Eventbrite private token is required.', 'import-eventbrite-events' ); ?></strong>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="iee-inner-main-section" >
                                        <div class="eventbrite_or_keyandsecrate">
                                            <span class="iee-title-text" ><?php esc_attr_e( '- OR -', 'import-eventbrite-events' ); ?></span>
                                        </div>
                                    </div> 


									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Eventbrite Private token', 'import-eventbrite-events' ); ?></span> 
										</div>
										<div class="iee-inner-section-2">
											<input class="eventbrite_oauth_token iee_input_w25" name="eventbrite[eventbrite_oauth_token]" type="password" autocomplete="off" value="<?php if ( isset( $eventbrite_options['eventbrite_oauth_token'] ) ) { echo esc_attr( $eventbrite_options['eventbrite_oauth_token'] ); } ?>" />
											<span >
												<?php echo wp_kses_post( 'Insert your eventbrite.com Private token you can get it from <a href="http://www.eventbrite.com/myaccount/apps/" target="_blank">here</a>.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Display ticket option after event', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$enable_ticket_sec = isset( $eventbrite_options['enable_ticket_sec'] ) ? $eventbrite_options['enable_ticket_sec'] : 'no';
											$ticket_model = isset( $eventbrite_options['ticket_model'] ) ? $eventbrite_options['ticket_model'] : '0';
											?>
											<input type="checkbox" class="enable_ticket_sec" name="eventbrite[enable_ticket_sec]" value="yes" <?php if ( $enable_ticket_sec == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span>
												<?php esc_attr_e( 'Check to display ticket option after event.', 'import-eventbrite-events' ); ?>
											</span>
											<?php if(is_ssl()){ ?>
											<div class="iee_small checkout_model_option">
												<input type="radio" name="eventbrite[ticket_model]" value="0" <?php checked( $ticket_model, '0'); ?>>
													<?php esc_attr_e( 'Non-Modal Checkout', 'import-eventbrite-events' ); ?><br/>
												<input type="radio" name="eventbrite[ticket_model]" value="1" <?php checked( $ticket_model, '1'); ?>>
													<?php esc_attr_e( 'Popup Checkout Widget (Display your checkout as a modal popup)', 'import-eventbrite-events' ); ?><br/>
											</div>
											<?php } ?>
										</div>
									</div>
									
									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Update existing events', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$update_eventbrite_events = isset( $eventbrite_options['update_events'] ) ? $eventbrite_options['update_events'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[update_events]" value="yes" <?php if ( $update_eventbrite_events == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to updates existing events.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Automatically Import and Assign Eventbrite Categories', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$eventbritre_category = isset( $eventbrite_options['eventbritre_category'] ) ? $eventbrite_options['eventbritre_category'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[eventbritre_category]" value="yes" <?php if ( $eventbritre_category == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Enable this option to automatically import Eventbrite categories and assign them in events.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Automatically Import and Assign Eventbrite Tags', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$eventbritre_tags = isset( $eventbrite_options['eventbritre_tags'] ) ? $eventbrite_options['eventbritre_tags'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[eventbritre_tags]" value="yes" <?php if ( $eventbritre_tags == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Enable this option to automatically import Eventbrite tags and assign them in events.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>


									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Import Structured Content (Slider Images, Featured Video, FAQs, Lineup)', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$import_structured_content = isset( $eventbrite_options['import_structured_content'] ) ? $eventbrite_options['import_structured_content'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[import_structured_content]" value="yes" <?php if ( $import_structured_content == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Enable this option to import structured content like slider images, featured video, FAQs, and lineup from Eventbrite. This will make an additional API call per event.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Import Promo/Discount Codes', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$import_promo_codes = isset( $eventbrite_options['import_promo_codes'] ) ? $eventbrite_options['import_promo_codes'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[import_promo_codes]" value="yes" <?php if ( $import_promo_codes == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Enable this option to import promo/discount codes from Eventbrite. This will make an additional API call per event.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Import Event Collections', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$import_collections = isset( $eventbrite_options['import_collections'] ) ? $eventbrite_options['import_collections'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[import_collections]" value="yes" <?php if ( $import_collections == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Enable this option to import event collections from Eventbrite. This will make an additional API call per event.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div> <!-- End of import_collections iee-inner-main-section -->

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Enable Live Sold Out Check', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$live_sold_out_check = isset( $eventbrite_options['live_sold_out_check'] ) ? $eventbrite_options['live_sold_out_check'] : 'no';
											$live_sold_out_duration = isset( $eventbrite_options['live_sold_out_duration'] ) ? $eventbrite_options['live_sold_out_duration'] : '30';
											?>
											<input type="checkbox" name="eventbrite[live_sold_out_check]" value="yes" <?php if ( $live_sold_out_check == 'yes' ) { echo 'checked="checked"'; } ?> />
											
											<span style="margin-left: 15px; margin-right: 5px; font-weight: bold;"><?php esc_attr_e( 'Check frequency (in min)', 'import-eventbrite-events' ); ?></span>
											<input type="number" style="width: 70px;" name="eventbrite[live_sold_out_duration]" value="<?php echo esc_attr( $live_sold_out_duration ); ?>" min="1" step="1" />
											
											<div class="iee_small" style="margin-top: 5px; display: block;">
												<?php esc_html_e( 'Enable this option to perform live checks for Sold Out status via Eventbrite API.', 'import-eventbrite-events' ); ?>
											</div>
										</div>
									</div>
									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Move past events in trash', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$move_peit = isset( $eventbrite_options['move_peit'] ) ? $eventbrite_options['move_peit'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[move_peit]" value="yes" <?php if ( $move_peit == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to move past events in the trash, Automatically move events to the trash 24 hours after their end date using wp-cron. This runs once daily in the background.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>
									
									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Skip Trashed Events', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$skip_trash = isset( $eventbrite_options['skip_trash'] ) ? $eventbrite_options['skip_trash'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[skip_trash]" value="yes" <?php if ( $skip_trash == 'yes' ) { echo 'checked="checked"'; } if ( ! iee_is_pro() ) { echo 'disabled="disabled"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to enable skip-the-trash events during importing.', 'import-eventbrite-events' ); ?>
											</span>
											<?php do_action( 'iee_render_pro_notice' ); ?>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Accent Color', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$accent_color = isset( $eventbrite_options['accent_color'] ) ? $eventbrite_options['accent_color'] : '#039ED7';
											?>
											<input class="iee_color_field" type="text" name="eventbrite[accent_color]" value="<?php echo esc_attr( $accent_color ); ?>"/>
											<span class="iee_small">
												<?php esc_attr_e( 'Choose accent color for front-end event grid and event widget.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Direct link to Eventbrite', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$direct_link = isset( $eventbrite_options['direct_link'] ) ? $eventbrite_options['direct_link'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[direct_link]" value="yes" <?php if ( $direct_link == 'yes' ) { echo 'checked="checked"'; } if ( ! iee_is_pro() ) { echo 'disabled="disabled"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to enable direct event link to eventbrite instead of event detail page.', 'import-eventbrite-events' ); ?>
											</span>
											<?php do_action( 'iee_render_pro_notice' ); ?>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Advanced Synchronization', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$advanced_sync = isset( $eventbrite_options['advanced_sync'] ) ? $eventbrite_options['advanced_sync'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[advanced_sync]" value="yes" <?php if ( $advanced_sync == 'yes' ) { echo 'checked="checked"'; } if ( ! iee_is_pro() ) { echo 'disabled="disabled"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to enable advanced synchronization, this will delete events which are removed from Eventbrite. Also, it deletes passed events.', 'import-eventbrite-events' ); ?>
											</span>
											<?php do_action( 'iee_render_pro_notice' ); ?>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Import Small Event Thumbnail', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$small_thumbnail = isset( $eventbrite_options['small_thumbnail'] ) ? $eventbrite_options['small_thumbnail'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[small_thumbnail]" value="yes" <?php if ( $small_thumbnail == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'You can import small thumbnails of events into an event by enabling this option.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Do Not Import Event Image', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$skip_image_import = isset( $eventbrite_options['skip_image_import'] ) ? $eventbrite_options['skip_image_import'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[skip_image_import]" value="yes" <?php if ( $skip_image_import == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to save the Eventbrite source image URL and display it without downloading media as the featured image.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<?php
									$private_events     = isset( $eventbrite_options['private_events'] ) ? $eventbrite_options['private_events'] : 'no';
									$using_standard_api = isset( $eventbrite_options['using_standard_api'] ) ? $eventbrite_options['using_standard_api'] : 'no';
									$disable_section    = ! iee_is_pro() || $using_standard_api == 'yes';
									?>

									<div class="iee-inner-main-section" <?php echo $disable_section ? 'style="opacity:0.5; pointer-events:none;"' : ''; ?>>
										<div class="iee-inner-section-1">
											<span class="iee-title-text"><?php esc_attr_e( 'Import Private Events', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<input type="checkbox" name="eventbrite[private_events]" value="yes"
												<?php 
												if ( $private_events == 'yes' ) { echo 'checked="checked"'; } 
												if ( $disable_section ) { echo 'disabled="disabled"'; } 
												?> 
											/>
											<span class="iee_small">
												<?php esc_attr_e( 'Tick to import Private events, Untick to not import private event.', 'import-eventbrite-events' ); ?>
											</span>
											<?php if ( $disable_section ): ?>
												<div class="iee_notice" style="margin-top:5px; color:#d63638; font-size:13px;">
													<?php esc_html_e( 'This option only works with a eventbrite private token.', 'import-eventbrite-events' ); ?>
												</div>
											<?php endif; ?>
											<?php do_action( 'iee_render_pro_notice' ); ?>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( "Don't Update these data", "import-eventbrite-events" ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$dont_update_sc = isset($eventbrite_options['dont_update'])? $eventbrite_options['dont_update'] : array();
											$sdontupdate = isset( $dont_update_sc['status'] ) ? $dont_update_sc['status'] : 'no';
											$cdontupdate = isset( $dont_update_sc['category'] ) ? $dont_update_sc['category'] : 'no';
											$tdontupdate = isset( $dont_update_sc['tag'] ) ? $dont_update_sc['tag'] : 'no';
											$scdontupdate = isset( $dont_update_sc['structured_content'] ) ? $dont_update_sc['structured_content'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[dont_update][status]" value="yes" <?php checked( $sdontupdate, 'yes' ); disabled( iee_is_pro(), false );?> />
											<span>
												<?php esc_attr_e( 'Status ( Publish, Pending, Draft etc.. )', 'import-eventbrite-events' ); ?>
											</span><br/>
											<input type="checkbox" name="eventbrite[dont_update][category]" value="yes" <?php checked( $cdontupdate, 'yes' ); disabled( iee_is_pro(), false );?> />
											<span>
												<?php esc_attr_e( 'Event category', 'import-eventbrite-events' ); ?>
											</span><br/>
											<input type="checkbox" name="eventbrite[dont_update][tag]" value="yes" <?php checked( $tdontupdate, 'yes' ); disabled( iee_is_pro(), false );?> />
											<span>
												<?php esc_attr_e( 'Event tag', 'import-eventbrite-events' ); ?>
											</span><br/>
											<input type="checkbox" name="eventbrite[dont_update][structured_content]" value="yes" <?php checked( $scdontupdate, 'yes' ); disabled( iee_is_pro(), false );?> />
											<span>
												<?php esc_attr_e( 'Structured Content (Video, Gallery, FAQs)', 'import-eventbrite-events' ); ?>
											</span><br/>
											<span class="iee_small">
												<?php esc_attr_e( "Select data which you don't want to update during existing events update. (This is applicable only if you have checked 'update existing events')", 'import-eventbrite-events' ); ?>
											</span>
											<?php do_action('iee_render_pro_notice'); ?>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e('Event Slug', 'import-eventbrite-events'); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$event_slug = isset($eventbrite_options['event_slug']) ? $eventbrite_options['event_slug'] : 'eventbrite-event';
											?>
											<input type="text" class="iee_input_w25" name="eventbrite[event_slug]" value="<?php if ( $event_slug ) { echo esc_attr( $event_slug ); } ?>" <?php if (!iee_is_pro()) { echo 'disabled="disabled"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e('Slug for the event.', 'import-eventbrite-events'); ?>
											</span>
											<?php do_action('iee_render_pro_notice'); ?>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Event Display Time Format', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$time_format = isset( $eventbrite_options['time_format'] ) ? $eventbrite_options['time_format'] : '12hours';
											?>
											<select name="eventbrite[time_format]" class="iee_input_w25">
												<option value="12hours" <?php selected('12hours', $time_format); ?>><?php esc_attr_e( '12 Hours', 'import-eventbrite-events' );  ?></option>
												<option value="24hours" <?php selected('24hours', $time_format); ?>><?php esc_attr_e( '24 Hours', 'import-eventbrite-events' ); ?></option>						
												<option value="wordpress_default" <?php selected('wordpress_default', $time_format); ?>><?php esc_attr_e( 'WordPress Default', 'import-eventbrite-events' ); ?></option>
											</select>
											<span class="iee_small">
												<?php esc_attr_e( 'Choose event display time format for front-end.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<?php do_action( 'iee_after_eventbrite_settings_section' ); ?> 
									
									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Disable Eventbrite Events', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$deactive_ieevents = isset( $eventbrite_options['deactive_ieevents'] ) ? $eventbrite_options['deactive_ieevents'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[deactive_ieevents]" value="yes" <?php if ( $deactive_ieevents == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to disable inbuilt event management system.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_html_e( 'Delete Settings on Uninstall', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$delete_settings = isset( $eventbrite_options['delete_settings_on_uninstall'] ) ? $eventbrite_options['delete_settings_on_uninstall'] : ( isset( $eventbrite_options['delete_ieedata'] ) ? $eventbrite_options['delete_ieedata'] : 'no' );
											?>
											<input type="checkbox" name="eventbrite[delete_settings_on_uninstall]" value="yes" <?php checked( $delete_settings, 'yes' ); ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Delete Import Eventbrite Events settings, scheduled imports, and import history on uninstall.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_html_e( 'Delete Imported Events on Uninstall', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$delete_events = isset( $eventbrite_options['delete_events_on_uninstall'] ) ? $eventbrite_options['delete_events_on_uninstall'] : 'no';
											?>
											<input type="checkbox" name="eventbrite[delete_events_on_uninstall]" value="yes" <?php checked( $delete_events, 'yes' ); ?> />
											<span class="iee_small">
												<?php esc_html_e( 'Delete imported Eventbrite events (eventbrite_events post type only) on uninstall.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>
									<?php do_action( 'iee_after_settings_section' ); ?>

									<div class="" style="margin-bottom: 5px;">
										<input type="hidden" name="iee_action" value="iee_save_settings" />
										<?php wp_nonce_field( 'iee_setting_form_nonce_action', 'iee_setting_form_nonce' ); ?>
										<input type="submit" class="iee_button" style=""  value="<?php esc_attr_e( 'Save Settings', 'import-eventbrite-events' ); ?>" />
									</div>
								</form>
							</div>
						</div>
					</div>

					<div id="appearance" class="iee_tab_content" style="margin-top: 15px;">
						<div class="iee_container">
							<div class="iee_row">
								<form method="post" id="iee_setting_form">
									<div class="iee-inner-main-section">
										<div class="iee-inner-section-1">
											<span class="iee-title-text"><?php esc_attr_e( 'Single Event Details Layout', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$details_layout = isset( $eventbrite_optionsap['details_layout'] ) ? $eventbrite_optionsap['details_layout'] : 'default';
											$is_pro = iee_is_pro();
											?>
											<select name="eventbrite_ap[details_layout]" id="iee_details_layout" class="iee_input_w25">
												<option value="default" <?php selected( $details_layout, 'default' ); ?>><?php esc_html_e( 'Default Template', 'import-eventbrite-events' ); ?></option>
												<option value="template2" <?php selected( $details_layout, 'template2' ); ?> <?php echo ! $is_pro ? 'disabled' : ''; ?>><?php esc_html_e( 'Template 2 (Sidebar Layout)', 'import-eventbrite-events' ); ?><?php echo ! $is_pro ? ' — Pro' : ''; ?></option>
												<option value="template3" <?php selected( $details_layout, 'template3' ); ?> <?php echo ! $is_pro ? 'disabled' : ''; ?>><?php esc_html_e( 'Template 3 (Modern Grid Layout)', 'import-eventbrite-events' ); ?><?php echo ! $is_pro ? ' — Pro' : ''; ?></option>
												<option value="template4" <?php selected( $details_layout, 'template4' ); ?> <?php echo ! $is_pro ? 'disabled' : ''; ?>><?php esc_html_e( 'Template 4 (Split Screen Layout)', 'import-eventbrite-events' ); ?><?php echo ! $is_pro ? ' — Pro' : ''; ?></option>
												<option value="template5" <?php selected( $details_layout, 'template5' ); ?> <?php echo ! $is_pro ? 'disabled' : ''; ?>><?php esc_html_e( 'Template 5 (Premium Elegant Layout)', 'import-eventbrite-events' ); ?><?php echo ! $is_pro ? ' — Pro' : ''; ?></option>
												<option value="template6" <?php selected( $details_layout, 'template6' ); ?> <?php echo ! $is_pro ? 'disabled' : ''; ?>><?php esc_html_e( 'Template 6 (Modern Immersive Layout)', 'import-eventbrite-events' ); ?><?php echo ! $is_pro ? ' — Pro' : ''; ?></option>
											</select>
											<br/>
											<span class="iee_small">
												<?php esc_attr_e( 'Choose the layout template for the single event details page.', 'import-eventbrite-events' ); ?>
											</span>
											<?php if ( ! $is_pro ) : ?>
											<br/>
											<span class="iee_small" style="color: #e67e22; font-weight: 600;">
												<?php /* translators: %s: upgrade link */ ?>
												🔒 <?php printf( esc_html__( 'Premium templates are available in the Pro version. %s', 'import-eventbrite-events' ), '<a href="https://xylusthemes.com/plugins/import-eventbrite-events/" target="_blank" style="color: #039ED7; font-weight: 700;">' . esc_html__( 'Upgrade to Pro', 'import-eventbrite-events' ) . '</a>' ); ?>
											</span>
											<?php endif; ?>
										</div>
									</div>

									<?php if ( iee_is_pro() ) : ?>
									<div class="iee-inner-main-section" id="iee_sidebar_position_select" style="display: <?php echo $details_layout === 'template2' ? 'flex' : 'none'; ?>;">
										<div class="iee-inner-section-1">
											<span class="iee-title-text"><?php esc_attr_e( 'Sidebar Position', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$sidebar_position = isset( $eventbrite_optionsap['sidebar_position'] ) ? $eventbrite_optionsap['sidebar_position'] : 'right';
											?>
											<select name="eventbrite_ap[sidebar_position]" id="iee_sidebar_position" class="iee_input_w25">
												<option value="right" <?php selected( $sidebar_position, 'right' ); ?>><?php esc_html_e( 'Right Sidebar', 'import-eventbrite-events' ); ?></option>
												<option value="left" <?php selected( $sidebar_position, 'left' ); ?>><?php esc_html_e( 'Left Sidebar', 'import-eventbrite-events' ); ?></option>
											</select>
											<br/>
											<span class="iee_small">
												<?php esc_attr_e( 'Choose whether the sidebar should be on the left or the right side.', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<?php endif; // iee_is_pro() ?>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Ticket Button Text', 'import-eventbrite-events' ); ?></span> 
										</div>
										<div class="iee-inner-section-2">
											<input class="eventbrite_oauth_token iee_input_w25" name="eventbrite_ap[ticket_button_text]" type="text" value="<?php echo esc_html( ! empty( $eventbrite_optionsap['ticket_button_text'] ) ? $eventbrite_optionsap['ticket_button_text'] : __( 'Buy Tickets', 'import-eventbrite-events' ) ); ?>" />
										</div>
									</div>
									
									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Next Events Text', 'import-eventbrite-events' ); ?></span> 
										</div>
										<div class="iee-inner-section-2">
											<input class="eventbrite_oauth_token iee_input_w25" name="eventbrite_ap[next_event_text]" type="text" value="<?php echo esc_html( ! empty( $eventbrite_optionsap['next_event_text'] ) ? $eventbrite_optionsap['next_event_text'] : __( 'Next Events', 'import-eventbrite-events' ) ); ?>" />
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Previous Events Text', 'import-eventbrite-events' ); ?></span> 
										</div>
										<div class="iee-inner-section-2">
											<input class="eventbrite_oauth_token iee_input_w25" name="eventbrite_ap[previous_event_text]" type="text" value="<?php echo esc_html( ! empty( $eventbrite_optionsap['previous_event_text'] ) ? $eventbrite_optionsap['previous_event_text'] : __( 'Previous Events', 'import-eventbrite-events' ) ); ?>" />
										</div>
									</div>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Display Buy Ticket section in Past Event', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<?php
											$sbntb = isset( $eventbrite_optionsap['sbntb'] ) ? $eventbrite_optionsap['sbntb'] : 'no';
											?>
											<input type="checkbox" name="eventbrite_ap[sbntb]" value="yes" <?php if ( $sbntb == 'yes' ) { echo 'checked="checked"'; } ?> />
											<span class="iee_small">
												<?php esc_attr_e( 'Check to enable show to buy ticket section in past event', 'import-eventbrite-events' ); ?>
											</span>
										</div>
									</div>

									<div class="" style="margin-bottom: 5px;">
										<input type="hidden" name="iee_ap_action" value="iee_ap_save_settings" />
										<?php wp_nonce_field( 'iee_ap_setting_form_nonce_action', 'iee_ap_setting_form_nonce' ); ?>
										<input type="submit" class="iee_button" style=""  value="<?php esc_attr_e( 'Save Settings', 'import-eventbrite-events' ); ?>" />
									</div>

								</form>
							</div>
						</div>
					</div>
					
					<div id="google_maps_key" class="iee_tab_content" style="margin-top: 15px;">
						<div class="iee_container">
							<div class="iee_row">
								<form method="post" id="iee_gma_setting_form">
									<?php do_action( 'iee_before_settings_section' ); ?>

									<div class="iee-inner-main-section"  >
										<div class="iee-inner-section-1" >
											<span class="iee-title-text" ><?php esc_attr_e( 'Google Maps API', 'import-eventbrite-events' ); ?></span>
										</div>
										<div class="iee-inner-section-2">
											<input class="iee_google_maps_api_key" name="iee_google_maps_api_key" placeholder="Enter Google Maps API Key Here..." type="password" autocomplete="off" value="<?php echo( ! empty( $iee_google_maps_api_key ) ? esc_attr( $iee_google_maps_api_key ) : '' ); ?>" />
											<span class="iee_check_key"><a href="javascript:void(0)" ><?php esc_attr_e( 'Check Google Maps Key', 'import-eventbrite-events' ); ?></a><span class="iee_loader" id="iee_loader"></span></span>
											<span id="iee_gmap_error_message"></span>
											<span id="iee_gmap_success_message"></span>
											<span class="iee_small">
												<?php
													printf(
														'%s <a href="https://developers.google.com/maps/documentation/embed/get-api-key#create-api-keys" target="_blank">%s</a> / %s',
														esc_attr__( 'Google maps API Key (Required)', 'import-eventbrite-events' ),
														esc_attr__( 'How to get an API Key', 'import-eventbrite-events' ),
														'<a href="https://developers.google.com/maps/documentation/embed/get-api-key#restrict_key" target="_blank">' . esc_attr__( 'Find out more about API Key restrictions', 'import-eventbrite-events' ) . '</a>'
													);
												?>
											</span>
										</div>
									</div>

									<div style="margin-bottom: 5px;">
										<input type="hidden" name="iee_gma_action" value="iee_save_gma_settings" />
										<?php wp_nonce_field( 'iee_gma_setting_form_nonce_action', 'iee_gma_setting_form_nonce' ); ?>
										<input type="submit" class="iee_button xtei_gma_submit_button" style=""  value="<?php esc_attr_e( 'Save Settings', 'import-eventbrite-events' ); ?>" />
									</div>
								</form>
							</div>
						</div>
					</div>

					<?php if( iee_is_pro() ){ ?>
						<div id="license" class="iee_tab_content">
							<?php
								if( class_exists( 'Import_Eventbrite_Events_Pro_Common' ) && method_exists( $iee_events->common_pro, 'iee_licence_page_in_setting' ) ){
									$iee_events->common_pro->iee_licence_page_in_setting(); 
								}else{
									$license_section = sprintf(
										'<h3 class="setting_bar" >Once you have updated the plugin Pro version <a href="%s">%s</a>, you will be able to access this section.</h3>',
										esc_url( admin_url( 'plugins.php?s=import+eventbrite+events+pro' ) ),
										esc_html__( 'Here', 'import-eventbrite-events' )
									);
									echo wp_kses_post( $license_section );
								}
							?>
						</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>
