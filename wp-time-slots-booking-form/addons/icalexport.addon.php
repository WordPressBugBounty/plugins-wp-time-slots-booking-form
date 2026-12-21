<?php
/*

*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

require_once dirname( __FILE__ ).'/base.addon.php';

if( !class_exists( 'cptslotsb_iCalExport' ) )
{
    class cptslotsb_iCalExport extends cptslotsb_BaseAddon
    {

        /************* ADDON SYSTEM - ATTRIBUTES AND METHODS *************/
		protected $addonID = "addon-iCalExport-20170903";
		protected $name = "iCal Export Addon";
		protected $description;
        protected $default_duration = 15;
        public $category = ' Add-ons included in this plugin version';
        public $help = 'https://wptimeslot.dwbooster.com/blog/2018/12/20/ical-import/';		

		public function get_addon_form_settings( $form_id )
		{
			global $wpdb, $cp_tslotsb_plugin;

            $form_id = intval( $form_id );

            $cp_tslotsb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'attachical');
            $cp_tslotsb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'base_summary');
            $cp_tslotsb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'base_description');
            $cp_tslotsb_plugin->add_field_verify ($wpdb->prefix.$this->form_table, 'default_duration');

			// Insertion in database
			$can_edit_cal = method_exists( $cp_tslotsb_plugin, 'check_current_user_settings_access' )
				? $cp_tslotsb_plugin->check_current_user_settings_access( $form_id )
				: $cp_tslotsb_plugin->check_current_user_access( $form_id );
			if (
				isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] &&
				isset( $_POST['cptslotsb_icalexport_id'], $_POST['anonce'] ) &&
				$form_id > 0 &&
				$can_edit_cal
			) {
				$anonce = sanitize_text_field( wp_unslash( $_POST['anonce'] ) );
				if ( wp_verify_nonce( $anonce, 'cptslotsb_actions_admin_' . $form_id ) ) {
					$raw_observe = isset( $_POST['observe_day_light'] ) ? sanitize_text_field( wp_unslash( $_POST['observe_day_light'] ) ) : 'true';
					$observe_dst = in_array( $raw_observe, array( 'true', 'false' ), true ) ? $raw_observe : 'true';

					$raw_zone    = isset( $_POST['ical_daylight_zone'] ) ? sanitize_text_field( wp_unslash( $_POST['ical_daylight_zone'] ) ) : 'EUROPE';
					$dst_zone    = in_array( $raw_zone, array( 'EUROPE', 'USA' ), true ) ? $raw_zone : 'EUROPE';

					$raw_tz      = isset( $_POST['cal_time_zone_modify'] ) ? sanitize_text_field( wp_unslash( $_POST['cal_time_zone_modify'] ) ) : '';
					$tz_modify   = ( $raw_tz !== '' && preg_match( '/^[+-]?\d{1,2}\s+hours$/', $raw_tz ) ) ? $raw_tz : '';

					$raw_attach  = isset( $_POST['attachical'] ) ? sanitize_text_field( wp_unslash( $_POST['attachical'] ) ) : '0';
					$attachical  = in_array( $raw_attach, array( '0', '1', '2' ), true ) ? $raw_attach : '0';

					$raw_dur     = isset( $_POST['ical_default_duration'] ) ? absint( wp_unslash( $_POST['ical_default_duration'] ) ) : $this->default_duration;
					$duration    = ( $raw_dur > 0 ) ? (string) $raw_dur : (string) $this->default_duration;

					$wpdb->delete( $wpdb->prefix . $this->form_table, array( 'formid' => $form_id ), array( '%d' ) );
					$wpdb->insert(
									$wpdb->prefix . $this->form_table,
									array(
										'formid'               => $form_id,
										'observe_day_light'    => $observe_dst,
										'ical_daylight_zone'   => $dst_zone,
										'cal_time_zone_modify' => $tz_modify,
										'attachical'           => $attachical,
										'base_summary'         => isset( $_POST['base_summary'] ) ? $cp_tslotsb_plugin->clean_sanitize( wp_unslash( $_POST['base_summary'] ) ) : '',
										'base_description'     => isset( $_POST['base_description'] ) ? $cp_tslotsb_plugin->clean_sanitize( wp_unslash( $_POST['base_description'] ) ) : '',
										'default_duration'     => $duration,
									),
									array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
								);
				}
			}

			$rows = $wpdb->get_results(
						$wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->form_table." WHERE formid=%d", $form_id )
					);
			if (!count($rows))
			{
			    $row["observe_day_light"] = "true";
			    $row["ical_daylight_zone"] = "EUROPE";
                $row["cal_time_zone_modify"] = '';
                $row["attachical"] = '';
                $row["base_summary"] = 'Booking for %email%';
                $row["base_description"] = 'Booking for %email%';
                $row["default_duration"] = $this->default_duration;
			} else {
			    $row["observe_day_light"] = $rows[0]->observe_day_light;
			    $row["ical_daylight_zone"] = $rows[0]->ical_daylight_zone;
                $row["cal_time_zone_modify"] = $rows[0]->cal_time_zone_modify;
                $row["attachical"] = $rows[0]->attachical;
                $row["base_summary"] = $rows[0]->base_summary;
                $row["base_description"] = $rows[0]->base_description;
                $row["default_duration"] = $rows[0]->default_duration;
			}
            if (!intval($row["default_duration"]))
                $row["default_duration"] = $this->default_duration;

			?>
			<div id="metabox_basic_settings" class="postbox" >
				<h3 class='hndle' style="padding:5px;"><span><?php echo esc_html( $this->name ); ?></span></h3>
				<div class="inside">
				   <input type="hidden" name="cptslotsb_icalexport_id" value="1" />
                   iCal link:
                   <div style="border:1px dotted black;padding:5px;">
                    <a href="<?php echo esc_url($this->getiCalLink($form_id)); ?>"><?php echo esc_html($this->getiCalLink($form_id)); ?></a>
                   </div>
                   <p>To export the iCal link with Google Calendar on a regular basis, please read the instructions on this Google page:</p>
                   <p><a href="https://support.google.com/calendar/answer/37100?hl=en">https://support.google.com/calendar/answer/37100?hl=en</a></p>
                   <p>This will automatically export the bookings stored in the plugin to the Google Calendar (one way sync).</p>
                   <hr />
                   <table class="form-table">
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal timezone difference vs server time', 'wp-time-slots-booking-form'); ?></th>
                    <td><select name="cal_time_zone_modify">
                          <option value="">- none -</option>
                          <?php for ($i=-23;$i<24; $i++) { ?>
                           <option value="<?php $text = " ".($i<=0?"":"+").$i." hours"; echo esc_attr($text); ?>" <?php if ($row["cal_time_zone_modify"] == sanitize_text_field($text)) echo ' selected'; ?>><?php echo esc_html($text); ?></option>
                          <?php } ?>
                         </select>
                         <br /><em>Note: Current server time is <?php echo esc_html(date("Y-m-d H:i"));?></em>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Observe daylight saving time?', 'wp-time-slots-booking-form'); ?></th>
                    <td><select name="observe_day_light">
                          <option value="true" <?php if ($row["observe_day_light"] == '' || $row["observe_day_light"] == 'true') echo ' selected'; ?>>Yes</option>
                          <option value="false" <?php if ($row["observe_day_light"] == 'false') echo ' selected'; ?>>No</option>
                         </select>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Daylight saving time zone', 'wp-time-slots-booking-form'); ?></th>
                    <td><select name="ical_daylight_zone">
                          <option value="EUROPE" <?php if ($row["ical_daylight_zone"] == '' || $row["ical_daylight_zone"] == 'EUROPE') echo ' selected'; ?>>Europe</option>
                          <option value="USA" <?php if ($row["ical_daylight_zone"] == 'USA') echo ' selected'; ?>>USA</option>
                         </select>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('Attach iCal file to notification emails?', 'wp-time-slots-booking-form'); ?></th>
                    <td><select name="attachical">
                          <option value="0" <?php if ($row["attachical"] == '' || $row["attachical"] == '0') echo ' selected'; ?>>No</option>
                          <option value="1" <?php if ($row["attachical"] == '1') echo ' selected'; ?>>Yes - for all emails (excluding cancelled and rejected items)</option>
                          <option value="2" <?php if ($row["attachical"] == '2') echo ' selected'; ?>>Yes - for approved items only</option>
                         </select>
                         <br />
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal entry summary', 'wp-time-slots-booking-form'); ?></th>
                    <td><textarea name="base_summary" cols="80" rows="5"><?php echo esc_textarea($row["base_summary"]); ?></textarea>
                         <br />
                         <em>* Note: You can get the field IDs/tags from the form builder.</em>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal entry description', 'wp-time-slots-booking-form'); ?></th>
                    <td><textarea name="base_description" cols="80" rows="5"><?php echo esc_textarea($row["base_description"]); ?></textarea>
                         <br />
                         <em>* Note: You can get the field IDs/tags from the form builder.</em>
                    </td>
                    </tr>
                    <tr valign="top">
                    <th scope="row"><?php esc_html_e('iCal event default duration (in minutes)', 'wp-time-slots-booking-form'); ?></th>
                    <td><input type="number" name="ical_default_duration" value="<?php echo esc_attr($row["default_duration"]); ?>" />
                    </td>
                    </tr>
                  </table>
				</div>
			</div>
			<?php
		} // end get_addon_form_settings



		/************************ ADDON CODE *****************************/

        /************************ ATTRIBUTES *****************************/

        private $form_table = 'cptslotsbk_icalexport';
        private $_inserted = false;
        private $temp_files = array();

        /************************ CONSTRUCT *****************************/

        function __construct()
        {
			$this->description = "The add-on adds support for exporting iCal files.";
            // Check if the plugin is active
			if( !$this->addon_is_active() ) return;

			add_action( 'init', array( $this, 'pp_iCalExport_update_status' ), 10, 1 );

            add_filter( 'cptslotsb_email_attachments', array( $this, 'attach_ical_file' ), 10, 3 );

            add_action( 'shutdown', array( $this, 'cleanup_temp_files' ) );

            $this->update_database();

            $passcode = get_option('CPAHB_PASSCODE',"");
            if ($passcode == '')
            {
                $passcode = wp_generate_uuid4();
                update_option( 'CPAHB_PASSCODE', $passcode);
            }

        } // End __construct

        public function cleanup_temp_files()
        {
            foreach ( $this->temp_files as $file_path ) {
                if ( file_exists( $file_path ) ) {
                    wp_delete_file( $file_path );
                }
            }
            $this->temp_files = array();
        }


        		/**
         * Create the database tables
         */
        protected function update_database()
		{
			global $wpdb;
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE IF NOT EXISTS ".$wpdb->prefix.$this->form_table." (
					id mediumint(9) NOT NULL AUTO_INCREMENT,
					formid INT NOT NULL,
					cal_time_zone_modify varchar(255) DEFAULT '' NOT NULL ,
                    observe_day_light varchar(255) DEFAULT '' NOT NULL ,
                    ical_daylight_zone varchar(255) DEFAULT '' NOT NULL ,
                    attachical varchar(10) DEFAULT '' NOT NULL ,
                    base_summary TEXT DEFAULT '' NOT NULL ,
                    base_description TEXT DEFAULT '' NOT NULL ,
					UNIQUE KEY id (id)
				) $charset_collate;";

			$wpdb->query($sql);
		} // end update_database

        /************************ PRIVATE METHODS *****************************/

        private function getiCalLink($form_id)
        {
            global $cp_tslotsb_plugin;
            $form_id = intval( $form_id );
            return $cp_tslotsb_plugin->get_site_url()."?cptslotsb_app=calfeed&id=".$form_id."&verify=".substr(md5($form_id.get_option('CPAHB_PASSCODE',"")),0,10);
        }

        private function get_safe_site_host()
        {
            $host = wp_parse_url( home_url(), PHP_URL_HOST );
            if ( ! is_string( $host ) || $host === '' ) {
                $host = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : 'localhost';
            }
            $host = preg_replace( '/[^A-Za-z0-9\.\-]/', '', $host );
            return ( $host !== '' ) ? $host : 'localhost';
        }

		public function pp_iCalExport_update_status( )
		{
            global $wpdb, $cp_tslotsb_plugin;

            if (!isset($_GET["cptslotsb_app"]) || $_GET["cptslotsb_app"] != 'calfeed')
                return;

            $passcode = (string) get_option( 'CPAHB_PASSCODE', '' );
            $feed_id  = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
            $verify   = isset( $_GET['verify'] ) ? sanitize_text_field( wp_unslash( $_GET['verify'] ) ) : '';
            $expected = substr( md5( $feed_id . $passcode ), 0, 10 );
            if ( $passcode !== '' && isset( $_GET['id'], $_GET['verify'] ) && hash_equals( $expected, $verify ) )
                $this->export_iCal( $feed_id );
            else
                echo 'Access denied - verify value is not correct.';
            exit ();
		}

       	private function export_iCal( $form_id, $date_from = 'today -1 month', $date_to = 'today +10 years')
		{
            global $wpdb, $cp_tslotsb_plugin;

            header("Content-Type: text/calendar; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"events_".gmdate("Y-m-d_H-i-s").".ics\"");

            echo "BEGIN:VCALENDAR\n";
            echo "PRODID:-//CodePeople//WP Time Slots Booking Form for WordPress//EN\n";
            echo "VERSION:2.0\n";

            $icalSettings = $wpdb->get_results(
						$wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->form_table." WHERE formid=%d", $form_id )
					);

            if ( empty( $icalSettings ) ) {
                $default_settings = new stdClass();
                $default_settings->observe_day_light    = 'true';
                $default_settings->ical_daylight_zone   = 'EUROPE';
                $default_settings->cal_time_zone_modify = '';
                $default_settings->attachical           = '0';
                $default_settings->base_summary         = 'Booking for %email%';
                $default_settings->base_description     = 'Booking for %email%';
                $default_settings->default_duration     = $this->default_duration;
                $icalSettings = array( $default_settings );
            }

            $from = date("Y-m-d",strtotime($date_from));
            $to = date("Y-m-d",strtotime($date_to));

            if ( intval( $form_id ) > 0 ) {
                $rows = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT id,time,notifyto,posted_data,data,ipaddr FROM `{$wpdb->prefix}{$cp_tslotsb_plugin->table_messages}` WHERE formid = %d AND time <= %s ORDER BY time DESC LIMIT 0,1000",
                        intval( $form_id ),
                        $to
                    )
                );
            } else {
                $rows = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT id,time,notifyto,posted_data,data,ipaddr FROM `{$wpdb->prefix}{$cp_tslotsb_plugin->table_messages}` WHERE time <= %s ORDER BY time DESC LIMIT 0,1000",
                        $to
                    )
                );
            }

            foreach($rows as $item)
                if ($item->ipaddr != 'remote-ical-file')
                {
                    $data = @unserialize($item->posted_data, array('allowed_classes' => false));
                    if ( ! is_array( $data ) ) $data = array();
                    if ( empty( $data["apps"] ) || ! is_array( $data["apps"] ) ) continue;
                    $ct = 0;
                    foreach($data["apps"] as $app)
                        if ($app["date"] >= $from && $app["date"] <= $to)
                        {
                            $ct++;
                            $time = explode("/", $app["slot"]);
                            $datetime = $app["date"]." ".trim($time[0]);
                            $duration = " +". (intval($icalSettings[0]->default_duration)?$icalSettings[0]->default_duration:$this->default_duration)." minutes";
                            $submissiontime = strtotime($item->time);
                            if ( isset($icalSettings[0]->observe_day_light) && $icalSettings[0]->observe_day_light === 'true' )
                            {
                                $full_date = gmdate("Ymd",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify));
                                $year = substr($full_date,0,4);
                                if (strtoupper($icalSettings[0]->ical_daylight_zone) == 'EUROPE')
                                {
                                    $dst_start = strtotime('last Sunday GMT', strtotime("1 April $year GMT"));
                                    $dst_stop = strtotime('last Sunday GMT', strtotime("1 November $year GMT"));
                                } else { // USA
                                    $dst_start = strtotime('second Sunday GMT', strtotime("1 March $year GMT"));
                                    $dst_stop = strtotime('first Sunday GMT', strtotime("1 November $year GMT"));
                                }
                                if ($full_date >= gmdate("Ymd",$dst_start) && $full_date < gmdate("Ymd",$dst_stop))
                                    $datetime = date("Y-m-d H:i",strtotime($datetime." -1 hour"));
                            }

                            $base_summary = $icalSettings[0]->base_summary;
                            $base_description = $icalSettings[0]->base_description;
                            $base_summary = str_replace('%apps%', $cp_tslotsb_plugin->get_appointments_text($data["apps"]), $base_summary);
                            $base_description = str_replace('%apps%', $cp_tslotsb_plugin->get_appointments_text($data["apps"]), $base_description);
                            foreach ($data as $itemgt => $value)
                            {
                                if ( $itemgt === 'apps' ) continue;
                                $val_str = is_array( $value )
                                    ? ( method_exists( $cp_tslotsb_plugin, 'recursive_implode' ) ? $cp_tslotsb_plugin->recursive_implode( ", ", $value ) : implode( ", ", array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) )
                                    : ( is_scalar( $value ) ? (string) $value : '' );
                                $base_summary = str_replace('%'.$itemgt.'%', $val_str, $base_summary);
                                $base_description = str_replace('%'.$itemgt.'%', $val_str, $base_description);
                            }

                            $base_summary = str_replace( array( "<br>", "<br />", "\r", "\n" ), array( '\n', '\n', '', '\n' ), wp_strip_all_tags( $base_summary ) );
                            $base_description = str_replace( array( "<br>", "<br />", "\r", "\n" ), array( '\n', '\n', '', '\n' ), wp_strip_all_tags( $base_description ) );
                            $site_host = $this->get_safe_site_host();

                            echo "BEGIN:VEVENT\n";
                            echo "DTSTART:".gmdate("Ymd",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify))."T".gmdate("His",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify))."Z\n";
                            echo "DTEND:".gmdate("Ymd",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify.$duration))."T".gmdate("His",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify.$duration))."Z\n";
                            echo "DTSTAMP:".gmdate("Ymd",$submissiontime)."T".gmdate("His",$submissiontime)."Z\n";
                            echo "UID:uid".intval($item->id).'_'.intval($ct)."@".$site_host."\n";
                            echo "DESCRIPTION:".$base_description."\n";
                            echo "LAST-MODIFIED:".gmdate("Ymd",$submissiontime)."T".gmdate("His",$submissiontime)."Z\n";
                            echo "LOCATION:\n";
                            echo "SEQUENCE:0\n";
                            echo "STATUS:CONFIRMED\n";
                            echo "SUMMARY:Booking for ".$base_summary."\n";
                            echo "TRANSP:OPAQUE\n";
                            echo "END:VEVENT\n";
                        }
                }

            echo 'END:VCALENDAR';
            exit ();
		}


        function attach_ical_file( $attachments, $params, $form_id)
        {
            global $wpdb, $cp_tslotsb_plugin;

            $icalSettings = $wpdb->get_results(
						$wpdb->prepare( "SELECT * FROM ".$wpdb->prefix.$this->form_table." WHERE formid=%d", $form_id )
					);

            if ( empty( $icalSettings ) || ( $icalSettings[0]->attachical != '1' && $icalSettings[0]->attachical != '2' ) )
                return $attachments;

            $data = $params;
            if ( empty( $data["apps"] ) || ! is_array( $data["apps"] ) )
                return $attachments;

            $ct = 0;
            foreach($data["apps"] as $app)
            {
                $app_status = isset($app["cancelled"]) ? strtolower($app["cancelled"]) : '';
                if
                  (
                   ($app_status != 'cancelled') &&
                   ($app_status != 'cancelled by customer') &&
                   ($app_status != 'rejected') &&
                   ($icalSettings[0]->attachical != '2' || $app_status == '' || $app_status == 'approved')
                  )
                {
                    $ct++;
                    $time = explode("/", $app["slot"]);
                    $datetime = $app["date"]." ".trim($time[0]);
                    $duration = " +".(intval($icalSettings[0]->default_duration)?$icalSettings[0]->default_duration:$this->default_duration)." minutes";
                    $submissiontime = time();
                    if ( isset($icalSettings[0]->observe_day_light) && $icalSettings[0]->observe_day_light === 'true' )
                    {
                        $full_date = gmdate("Ymd",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify));
                        $year = substr($full_date,0,4);
                        if (strtoupper($icalSettings[0]->ical_daylight_zone) == 'EUROPE')
                        {
                            $dst_start = strtotime('last Sunday GMT', strtotime("1 April $year GMT"));
                            $dst_stop = strtotime('last Sunday GMT', strtotime("1 November $year GMT"));
                        } else { // USA
                            $dst_start = strtotime('second Sunday GMT', strtotime("1 March $year GMT"));
                            $dst_stop = strtotime('first Sunday GMT', strtotime("1 November $year GMT"));
                        }
                        if ($full_date >= gmdate("Ymd",$dst_start) && $full_date < gmdate("Ymd",$dst_stop))
                            $datetime = date("Y-m-d H:i",strtotime($datetime." -1 hour"));
                    }

                    $base_summary = $icalSettings[0]->base_summary;
                    $base_description = $icalSettings[0]->base_description;
                    $base_summary = str_replace('%apps%', $cp_tslotsb_plugin->get_appointments_text($data["apps"]), $base_summary);
                    $base_description = str_replace('%apps%', $cp_tslotsb_plugin->get_appointments_text($data["apps"]), $base_description);
                    foreach ($data as $itemgt => $value)
                    {
                        if ( $itemgt === 'apps' ) continue;
                        $val_str = is_array( $value )
                            ? ( method_exists( $cp_tslotsb_plugin, 'recursive_implode' ) ? $cp_tslotsb_plugin->recursive_implode( ", ", $value ) : implode( ", ", array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) )
                            : ( is_scalar( $value ) ? (string) $value : '' );
                        $base_summary = str_replace('%'.$itemgt.'%', $val_str, $base_summary);
                        $base_description = str_replace('%'.$itemgt.'%', $val_str, $base_description);
                    }

                    $base_summary = str_replace("<br>",'\n',str_replace("<br />",'\n',str_replace("\r",'',str_replace("\n",'\n',wp_strip_all_tags($base_summary))) ));
                    $base_description = str_replace("<br>",'\n',str_replace("<br />",'\n',str_replace("\r",'',str_replace("\n",'\n',wp_strip_all_tags($base_description))) ));

                    $item_num    = isset( $params["itemnumber"] ) ? intval( $params["itemnumber"] ) : 0;
                    $server_name = $this->get_safe_site_host();
                    $http_host   = $server_name;
                    $from_email  = sanitize_email( $cp_tslotsb_plugin->get_option('fp_from_email') );

                    $buffer  = "BEGIN:VCALENDAR\n";
                    $buffer .= "PRODID:-//CodePeople//WP Time Slots Booking Form for WordPress//EN\n";
                    $buffer .= "VERSION:2.0\n";
                    $buffer .= "X-MS-OLK-FORCEINSPECTOROPEN:TRUE\n";

                    $buffer .= "BEGIN:VEVENT\n";
                    $buffer .= "DTSTART:".gmdate("Ymd",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify))."T".gmdate("His",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify))."Z\n";
                    $buffer .= "DTEND:".gmdate("Ymd",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify.$duration))."T".gmdate("His",strtotime($datetime." ".$icalSettings[0]->cal_time_zone_modify.$duration))."Z\n";
                    $buffer .= "DTSTAMP:".gmdate("Ymd",$submissiontime)."T".gmdate("His",$submissiontime)."Z\n";
                    $buffer .= "UID:uid".$item_num.'_'.$ct."@".$server_name."\n";
                    $buffer .= "DESCRIPTION:".$base_description."\n";
                    $buffer .= "LAST-MODIFIED:".gmdate("Ymd",$submissiontime)."T".gmdate("His",$submissiontime)."Z\n";
                    $buffer .= "LOCATION:\n";
                    $buffer .= "SEQUENCE:0\n";
                    $buffer .= "STATUS:CONFIRMED\n";
                    $buffer .= "ORGANIZER;CN=\"".$http_host."\":MAILTO:".$from_email."\r\n";
                    $buffer .= "SUMMARY:".$base_summary."\n";
                    $buffer .= "TRANSP:OPAQUE\n";
                    $buffer .= "END:VEVENT\n";

                    $buffer .= 'END:VCALENDAR';

                    $rand_token = '';
                    if ( function_exists( 'random_bytes' ) ) {
                        try {
                            $rand_token = bin2hex( random_bytes( 16 ) );
                        } catch ( Exception $e ) {
                            $rand_token = '';
                        }
                    }
                    if ( $rand_token === '' ) {
                        $rand_token = strtolower( wp_generate_password( 32, false, false ) );
                    }

                    $tmp_dir   = trailingslashit( get_temp_dir() );
                    $filename1 = sanitize_file_name( 'appointment-' . $rand_token . '.ics' );
                    $file_path = $tmp_dir . wp_unique_filename( $tmp_dir, $filename1 );

                    if ( file_put_contents( $file_path, $buffer ) !== false ) {
                        @chmod( $file_path, 0600 );
                        $this->temp_files[] = $file_path;
                        $attachments[]      = $file_path;
                    }
                }
            }

            return $attachments;
        }



    } // End Class

    // Main add-on code
    $cptslotsb_iCalExport_obj = new cptslotsb_iCalExport();

	// Add addon object to the objects list
	global $cptslotsb_addons_objs_list;
	$cptslotsb_addons_objs_list[ $cptslotsb_iCalExport_obj->get_addon_id() ] = $cptslotsb_iCalExport_obj;
}

