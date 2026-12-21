<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class CP_TimeSlotsBookingPlugin extends CP_TSLOTSBOOK_BaseClass {

    private $menu_parameter = 'cp_timeslotsbooking';
    public $prefix = 'cp_tslotsbooking';
    private $plugin_name = 'WP Time Slots Booking Form';
    private $componentid = 160;
    private $plugin_URL = 'http://wptimeslot.dwbooster.com/';
    private $plugin_download_URL = 'https://wptimeslot.dwbooster.com/download';
    public $table_items = "cptslotsbk_forms";
    public $table_messages = "cptslotsbk_messages";
    public $print_counter = 1;
    private $include_user_data_csv = false;
    public $CP_CFPP_global_templates;
    public $gdpr = null;
    public $availability   = null;
    public $abilities      = null;
    public $ai_slot_finder = null;    
    public $last_purged_ical_count = null;
    private $old_css_placeholder = '/* Styles definition here */';
    private $postURL;
    public $qwizard_result = null;
    
    protected $paid_statuses = array('Pending','Cancelled','Rejected');
    public $shorttag = 'CP_TIME_SLOTS_BOOKING';
    public $blocked_by_admin_indicator = 'BLOCKED@BY.ADMIN';
    

    protected $tags_allowed = array(
                                  'a' => array(
                                      'href' => array(),
                                      'title' => array(),
                                      'target' => array(),
                                      'style' => array(),
                                      'class' => array(),
                                  ),
                                  'br' => array(),
                                  'em' => array(),
                                  'b' => array(),
                                  'strong' => array(),
                                  'img' => array(
                                            'src' => array(),
                                            'width' => array(),
                                            'height' => array(),
                                            'border' => array(),
                                            'style' => array(),
                                            'class' => array(),
                                            ), 
                              );
    

    function _install() {
        global $wpdb;
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        $results = $wpdb->get_results( $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $wpdb->prefix . $this->table_messages ) ) );
        if (!count($results))
        {
            $sql = "CREATE TABLE ".$wpdb->prefix.$this->table_messages." (
                id int(10) NOT NULL AUTO_INCREMENT,
                formid INT NOT NULL,
                time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
                ipaddr VARCHAR(250) DEFAULT '' NOT NULL,
                notifyto VARCHAR(250) DEFAULT '' NOT NULL,
                data mediumtext,
                posted_data mediumtext,
                whoadded VARCHAR(250) DEFAULT '' NOT NULL,
                UNIQUE KEY id (id)
            );";
            $wpdb->query($sql);
        }

        $results = $wpdb->get_results( $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $wpdb->prefix . $this->table_items ) ) );
        if (!count($results))
        {
            $sql = "CREATE TABLE ".$wpdb->prefix.$this->table_items." (
                 id mediumint(9) NOT NULL AUTO_INCREMENT,

                 form_name VARCHAR(250) DEFAULT '' NOT NULL,

                 form_structure mediumtext,

                 calendar_language VARCHAR(250) DEFAULT '' NOT NULL,
                 date_format VARCHAR(250) DEFAULT '' NOT NULL,
                 product_name text,
                 pay_later_label text,

                 defaultstatus VARCHAR(250) DEFAULT '' NOT NULL,
                 defaultpaidstatus VARCHAR(250) DEFAULT '' NOT NULL,

                 fp_from_email VARCHAR(250) DEFAULT '' NOT NULL,
                 fp_destination_emails text,
                 fp_subject text,
                 fp_inc_additional_info VARCHAR(10) DEFAULT '' NOT NULL,
                 fp_return_page VARCHAR(250) DEFAULT '' NOT NULL,
                 fp_message text,
                 fp_emailformat VARCHAR(10) DEFAULT '' NOT NULL,

                 fp_emailtomethod VARCHAR(10) DEFAULT '' NOT NULL,
                 fp_destination_emails_field VARCHAR(200) DEFAULT '' NOT NULL,
                 cu_enable_copy_to_user VARCHAR(10) DEFAULT '' NOT NULL,
                 cu_user_email_field VARCHAR(250) DEFAULT '' NOT NULL,
                 cu_subject text,
                 cu_message text,
                 cu_emailformat VARCHAR(10) DEFAULT '' NOT NULL,
                 fp_emailfrommethod VARCHAR(10) DEFAULT '' NOT NULL,

                 vs_text_maxapp text,
                 vs_text_is_required text,
                 vs_text_is_email text,
                 vs_text_datemmddyyyy text,
                 vs_text_dateddmmyyyy text,
                 vs_text_number text,
                 vs_text_digits text,
                 vs_text_max text,
                 vs_text_min text,
                 vs_text_pageof text,
                 vs_text_submitbtn text,
                 vs_text_previousbtn text,
                 vs_text_nextbtn text,

                 cp_user_access text,
                 cp_user_access_settings text,
                 rep_enable VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_days VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_hour VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_emails text,
                 rep_subject text,
                 rep_emailformat VARCHAR(10) DEFAULT '' NOT NULL,
                 rep_message text,

                 cv_enable_captcha VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_width VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_height VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_chars VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_font VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_min_font_size VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_max_font_size VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_noise VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_noise_length VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_background VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_border VARCHAR(20) DEFAULT '' NOT NULL,
                 cv_text_enter_valid_captcha VARCHAR(200) DEFAULT '' NOT NULL,

                 UNIQUE KEY id (id)
            );";
            $wpdb->query($sql);
        }

        // insert initial data
        $count = $wpdb->get_var(  "SELECT COUNT(id) FROM ".$wpdb->prefix.$this->table_items  );
        if (!$count)
        {
            $this->create_calendar('Form 1', array('id' => 1));
        }
    }

    /**
     * Derives sensible defaults from WordPress Core settings (date format,
     * start of week, and 12h/24h time format) for newly created booking forms.
     *
     * @return array
     */
    public function get_wp_smart_defaults()
    {
        $wp_date_format = (string) get_option('date_format', 'm/d/Y');
        $plugin_date_format = 'mm/dd/yy';
        if (preg_match('/^Y[\-\/\.][mn][\-\/\.][dj]/i', $wp_date_format)) {
            $plugin_date_format = 'yy-mm-dd';
        } else if (preg_match('/^[dj]\.[mn]\.Y/i', $wp_date_format)) {
            $plugin_date_format = 'dd.mm.yy';
        } else if (preg_match('/^[mn]\.[dj]\.Y/i', $wp_date_format)) {
            $plugin_date_format = 'mm.dd.yy';
        } else if (preg_match('/^[dj][\s\/\-]+(m|n|F|M)/i', $wp_date_format)) {
            $plugin_date_format = 'dd/mm/yy';
        }

        $start_of_week = intval(get_option('start_of_week', 0));
        if ($start_of_week < 0 || $start_of_week > 6) {
            $start_of_week = 0;
        }

        $wp_time_format = (string) get_option('time_format', 'g:i a');
        $military_time  = (strpos($wp_time_format, 'H') !== false || strpos($wp_time_format, 'G') !== false) ? 1 : 0;

        $structure = json_decode(CP_TSLOTSBOOK_DEFAULT_form_structure);
        if (is_array($structure) && !empty($structure[0]) && is_array($structure[0])) {
            foreach ($structure[0] as $idx => $field) {
                if (isset($field->ftype) && $field->ftype === 'fslots') {
                    $field->dateFormat    = $plugin_date_format;
                    $field->firstDay      = $start_of_week;
                    $field->militaryTime  = $military_time;
                    $field->showTotalCost = false;
                    $field->prices        = array(
                        (object) array(
                            'name'   => 'default',
                            'price1' => array('0', 0, 0, 0, 0),
                            'price2' => array(0, 0, 0, 0, 0),
                        )
                    );
                    $structure[0][$idx] = $field;
                }
            }
            $form_structure = wp_json_encode($structure);
        } else {
            $form_structure = CP_TSLOTSBOOK_DEFAULT_form_structure;
        }

        return array(
            'date_format'    => $plugin_date_format,
            'first_day'      => $start_of_week,
            'military_time'  => $military_time,
            'form_structure' => $form_structure,
        );
    }

    /**
     * Centralized calendar creation helper used by _install(), Calendars List,
     * and the upcoming Quick Start Wizard.
     *
     * @param string $form_name
     * @param array  $overrides Optional column overrides.
     * @return int Inserted calendar ID (0 on failure).
     */
    public function create_calendar($form_name = '', $overrides = array())
    {
        global $wpdb;

        $form_name = trim((string) $form_name);
        if ($form_name === '') {
            $form_name = __('Booking Form', 'wp-time-slots-booking-form');
        }

        $admin_email = get_the_author_meta('user_email', get_current_user_id());
        if (empty($admin_email)) {
            $admin_email = get_option('admin_email', '');
        }
        if (!defined('CP_TSLOTSBOOK_DEFAULT_fp_from_email')) {
            define('CP_TSLOTSBOOK_DEFAULT_fp_from_email', $admin_email);
        }
        if (!defined('CP_TSLOTSBOOK_DEFAULT_fp_destination_emails')) {
            define('CP_TSLOTSBOOK_DEFAULT_fp_destination_emails', CP_TSLOTSBOOK_DEFAULT_fp_from_email);
        }

        $smart = $this->get_wp_smart_defaults();

        $defaults = array(
            'form_name'                   => $form_name,
            'form_structure'              => $smart['form_structure'],
            'calendar_language'           => '',
            'date_format'                 => $smart['date_format'],
            'product_name'                => 'Booking',
            'pay_later_label'             => 'Pay later',
            'fp_from_email'               => CP_TSLOTSBOOK_DEFAULT_fp_from_email,
            'fp_destination_emails'       => CP_TSLOTSBOOK_DEFAULT_fp_destination_emails,
            'fp_subject'                  => CP_TSLOTSBOOK_DEFAULT_fp_subject,
            'fp_inc_additional_info'      => CP_TSLOTSBOOK_DEFAULT_fp_inc_additional_info,
            'fp_return_page'              => CP_TSLOTSBOOK_DEFAULT_fp_return_page,
            'fp_message'                  => CP_TSLOTSBOOK_DEFAULT_fp_message,
            'fp_emailformat'              => CP_TSLOTSBOOK_DEFAULT_email_format,
            'cu_enable_copy_to_user'      => CP_TSLOTSBOOK_DEFAULT_cu_enable_copy_to_user,
            'cu_user_email_field'         => CP_TSLOTSBOOK_DEFAULT_cu_user_email_field,
            'cu_subject'                  => CP_TSLOTSBOOK_DEFAULT_cu_subject,
            'cu_message'                  => CP_TSLOTSBOOK_DEFAULT_cu_message,
            'cu_emailformat'              => CP_TSLOTSBOOK_DEFAULT_email_format,
            'vs_text_is_required'         => CP_TSLOTSBOOK_DEFAULT_vs_text_is_required,
            'vs_text_maxapp'              => CP_TSLOTSBOOK_DEFAULT_vs_text_maxapp,
            'vs_text_is_email'            => CP_TSLOTSBOOK_DEFAULT_vs_text_is_email,
            'vs_text_datemmddyyyy'        => CP_TSLOTSBOOK_DEFAULT_vs_text_datemmddyyyy,
            'vs_text_dateddmmyyyy'        => CP_TSLOTSBOOK_DEFAULT_vs_text_dateddmmyyyy,
            'vs_text_number'              => CP_TSLOTSBOOK_DEFAULT_vs_text_number,
            'vs_text_digits'              => CP_TSLOTSBOOK_DEFAULT_vs_text_digits,
            'vs_text_max'                 => CP_TSLOTSBOOK_DEFAULT_vs_text_max,
            'vs_text_min'                 => CP_TSLOTSBOOK_DEFAULT_vs_text_min,
            'vs_text_pageof'              => 'Page {0} of {0}',
            'vs_text_submitbtn'           => 'Submit',
            'vs_text_previousbtn'         => 'Previous',
            'vs_text_nextbtn'             => 'Next',
            'rep_enable'                  => 'no',
            'rep_days'                    => '1',
            'rep_hour'                    => '0',
            'rep_emails'                  => '',
            'rep_subject'                 => 'Submissions report...',
            'rep_emailformat'             => 'text',
            'rep_message'                 => 'Attached you will find the data from the form submissions.',
            'cv_enable_captcha'           => CP_TSLOTSBOOK_DEFAULT_cv_enable_captcha,
            'cv_width'                    => CP_TSLOTSBOOK_DEFAULT_cv_width,
            'cv_height'                   => CP_TSLOTSBOOK_DEFAULT_cv_height,
            'cv_chars'                    => CP_TSLOTSBOOK_DEFAULT_cv_chars,
            'cv_font'                     => CP_TSLOTSBOOK_DEFAULT_cv_font,
            'cv_min_font_size'            => CP_TSLOTSBOOK_DEFAULT_cv_min_font_size,
            'cv_max_font_size'            => CP_TSLOTSBOOK_DEFAULT_cv_max_font_size,
            'cv_noise'                    => CP_TSLOTSBOOK_DEFAULT_cv_noise,
            'cv_noise_length'             => CP_TSLOTSBOOK_DEFAULT_cv_noise_length,
            'cv_background'               => CP_TSLOTSBOOK_DEFAULT_cv_background,
            'cv_border'                   => CP_TSLOTSBOOK_DEFAULT_cv_border,
            'cv_text_enter_valid_captcha' => CP_TSLOTSBOOK_DEFAULT_cv_text_enter_valid_captcha,
        );

        $data = array_merge($defaults, is_array($overrides) ? $overrides : array());
        $wpdb->insert($wpdb->prefix . $this->table_items, $data);

        return intval($wpdb->insert_id);
    }

    /**
     * Checks whether any payment gateway add-on is currently active.
     *
     * @return bool
     */
    public function has_active_payment_addon()
    {
        global $cptslotsb_addons_active_list, $cptslotsb_addons_objs_list;

        if (!is_array($cptslotsb_addons_active_list) || empty($cptslotsb_addons_active_list)) {
            return false;
        }

        $payment_pattern = '/(payment|paypal|stripe|authorize|skrill|mollie|ideal|targetpay|sagepay|redsys|square|razorpay|bizum|woo|checkout|paylater|pay_)/i';
        foreach ($cptslotsb_addons_active_list as $addon_id) {
            if (preg_match($payment_pattern, (string) $addon_id)) {
                return true;
            }
            if (is_array($cptslotsb_addons_objs_list) && isset($cptslotsb_addons_objs_list[$addon_id])) {
                $obj = $cptslotsb_addons_objs_list[$addon_id];
                $cat = isset($obj->category) ? (string) $obj->category : '';
                $name = method_exists($obj, 'get_addon_name') ? (string) $obj->get_addon_name() : '';
                if (preg_match($payment_pattern, $cat . ' ' . $name)) {
                    return true;
                }
            }
        }

        return false;
    }


    public function get_status_list()
    {
        $statuses = array('Approved');
        foreach ($this->paid_statuses as $item)
            $statuses[] = $item;
        return $statuses;
    }


    function render_status_box($name, $selected, $displayall = false)
    {
        echo '<select name="'.esc_attr($name).'" id="'.esc_attr($name).'">';
        if ($displayall)
            echo '<option value="-1"'.($selected == '-1'?' selected':'').'>'.__('[All]','wp-time-slots-booking-form').'</option>';
        echo '<option value=""'.($selected == ''?' selected':'').'>'.__('Approved','wp-time-slots-booking-form').'</option>';
        foreach ($this->paid_statuses as $item)
            echo '<option value="'.esc_attr($item).'"'.($selected == $item?' selected':'').'>'.esc_html($this->translate_dynamic($item)).'</option>';
        echo '</select>';
    }


    public function update_status($id, $status)
    {
        global $wpdb;
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }
        $events = $wpdb->get_results( $wpdb->prepare('SELECT * FROM `'.$wpdb->prefix.$this->table_messages.'` WHERE id=%d', $id) );
        if ( empty( $events ) ) {
            return false;
        }
        $posted_data = @unserialize($events[0]->posted_data, array('allowed_classes' => false));
        if (!is_array($posted_data)) {
            $posted_data = array();
        }
        if (isset($posted_data["apps"]) && is_array($posted_data["apps"]))
            $countapps = count($posted_data["apps"]);
        else
            $countapps = 0;
        for($k=0; $k<$countapps; $k++)
             $posted_data["apps"][$k]["cancelled"] = $status;
        $posted_data = serialize($posted_data);
        $updated = $wpdb->update ( $wpdb->prefix.$this->table_messages, array( 'posted_data' => $posted_data ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
        if ( false === $updated ) {
            return false;
        }
        do_action( 'cptslotsb_update_status', $id, $status );
        return true;
    }


    /* Filter for placing the item into the contents */
    public function filter_list($atts) {
        global $wpdb;
        extract( shortcode_atts( array(
	    	'calendar' => '',
	    	'fields' => 'DATE,TIME,email',
	    	'from' => "today",
	    	'to' => "today +30 days",
            'searchfor' => "",
            'paidonly' => "",
            'status' => "-1"
	    ), $atts ) );
     
        if (intval($calendar))
            $this->setId(intval($calendar));
        
        if (!is_admin())
        {
            wp_enqueue_style('cptslots-publicstyle', plugins_url('css/stylepublic.css', __FILE__));
            $former_CSS_feature = get_option('CP_WPTSLOTSBK_CSS', '');
            if ($former_CSS_feature != '' && $former_CSS_feature != $this->old_css_placeholder)
                wp_enqueue_style('cptslots-custompublicstyle', $this->get_site_url( false ).'?cp_cptslotsb_resources=css');
        }

        ob_start();
 
        // calculate dates
        $from = date("Y-m-d",strtotime($from));
        $to = date("Y-m-d",strtotime($to));

        // pre-select time-slots
        $selection = array();
        $list_where  = array();
        $list_params = array();
        if ( intval( $calendar ) > 0 ) {
            $list_where[]  = 'formid = %d';
            $list_params[] = intval( $calendar );
        }
        if ( $searchfor !== '' ) {
            $list_where[]  = 'posted_data LIKE %s';
            $list_params[] = '%' . $wpdb->esc_like( $searchfor ) . '%';
        }
        $list_where[]  = 'time <= %s';
        $list_params[] = date( 'Y-m-d', strtotime( $to . ' +1 day' ) );
        $list_sql      = "SELECT notifyto,posted_data,data FROM `{$wpdb->prefix}{$this->table_messages}` WHERE " . implode( ' AND ', $list_where ) . ' ORDER BY time DESC LIMIT 0,1000';
        $rows          = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ) );
        foreach($rows as $item)
        {
            $data = @unserialize($item->posted_data, array('allowed_classes' => false));
            if (!is_array($data) || empty($data['apps']) || !is_array($data['apps'])) continue;
            if (!$paidonly || !empty($data['paid']))
            {
                foreach($data["apps"] as $app)
                    if ($app["date"] >= $from && $app["date"] <= $to && ($status == '-1' || $status == $app["cancelled"]) )
                        $selection[] = array($app["date"]." ".$app["slot"], $app["date"], $app["slot"], $data, $item->notifyto, $item->data, $app["cancelled"], $app["quantity1"], $app["quantity2"], @$app["quantity3"], @$app["quantity4"], @$app["quantity5"]);
            }
        }

        // order time-slots
        if (!function_exists('appbkfastsortfn'))
        {        
            function appbkfastsortfn($a, $b) { return ($a[0] > $b[0] ? 1 : -1); }
        }
        usort($selection, "appbkfastsortfn" );

        // clean fields IDs
        $fields = explode(",",trim($fields));
        for($j=0; $j<count($fields); $j++)
            $fields[$j] = strtolower(trim($fields[$j]));

        // print table
        for($i=0; $i<count($selection); $i++)
        {
            echo '<div class="cpapp_no_wrap">';
            for($j=0; $j<count($fields); $j++)
            {
                $lstyle = ( $selection[$i][6]!='' ? ' cptslotsb_cancelled' : '' );
                echo '<div class="cptslotsb_field_'.esc_attr($j.$lstyle).'">';
                switch ($fields[$j]) {
                    case 'date':
                        echo esc_html($this->format_date($selection[$i][1]));
                        break;
                    case 'time':
                        echo esc_html($selection[$i][2]);
                        break;
                    case 'email':
                        echo esc_html($selection[$i][4])."&nbsp;";
                        break;
                    case 'quantity':
                        echo esc_html($selection[$i][7]
                             .($selection[$i][8] || $selection[$i][9] || $selection[$i][10]?'/'.$selection[$i][8]:'')
                             .($selection[$i][9] || $selection[$i][10]?'/'.$selection[$i][9]:'')
                             .($selection[$i][10]?'/'.$selection[$i][10]:''));
                        break;                          
                    case 'quantity1':
                        echo esc_html($selection[$i][7])."&nbsp;";
                        break;
                    case 'quantity2':
                        echo esc_html($selection[$i][8])."&nbsp;";
                        break;
                    case 'quantity3':
                        echo esc_html($selection[$i][9])."&nbsp;";
                        break;
                    case 'quantity4':
                        echo esc_html($selection[$i][10])."&nbsp;";
                        break;        
                    case 'quantity5':
                        echo esc_html($selection[$i][11])."&nbsp;";
                        break;    
                    case 'status':    
                    case 'cancelled':
                        if ($selection[$i][6] == '') 
                            echo __('Approved','wp-time-slots-booking-form');
                        else
                            echo esc_html($this->translate_dynamic($selection[$i][6]));
                        echo '&nbsp;';                    
                        break;
                    case 'data':
                        echo esc_html(substr($selection[$i][5],strpos($selection[$i][5],"\n\n")+2));
                        break;
                    case 'paid':
                        echo esc_html((isset($selection[$i][3]['paid']) && $selection[$i][3]['paid']?__('Yes','wp-time-slots-booking-form'):'&nbsp;'));
                        break;
                    default:
                        echo esc_html(($selection[$i][3][$fields[$j]]==''?'&nbsp;':$selection[$i][3][$fields[$j]]));
                }
                echo '</div>';
            }
            echo '</div>';
            echo '<div class="cpapp_break"></div>';
        }

        $buffered_contents = ob_get_contents();
        ob_end_clean();
        return $buffered_contents;
    }


    /* Filter for placing the item into the contents */
    public function filter_content($atts) {
        global $wpdb;
        extract( shortcode_atts( array(
    		                           'id' => '',
    	                        ), $atts ) );
        if ($id != '')
            $this->item = $id;

    	/**
    	 * Filters applied before generate the form,
    	 * is passed as parameter an array with the forms attributes, and return the list of attributes
    	 */
        $atts = apply_filters( 'cptslotsb_pre_form',  $atts );

        ob_start();
        $this->insert_public_item();
        $buffered_contents = ob_get_contents();
        ob_end_clean();

	    /**
	     * Filters applied after generate the form,
	     * is passed as parameter the HTML code of the form with the corresponding <LINK> and <SCRIPT> tags,
	     * and returns the HTML code to includes in the webpage
	     */
	    $buffered_contents = apply_filters( 'cptslotsb_the_form', $buffered_contents,  $this->item );

        return $buffered_contents;
    }


    function insert_public_item() {
        global $wpdb;

        $pageof_label = $this->get_option('vs_text_pageof', 'Page {0} of {0}');
        $pageof_label = ($pageof_label==''?'Page {0} of {0}':$pageof_label);
        $previous_label = $this->get_option('vs_text_previousbtn', 'Previous');
        $previous_label = ($previous_label==''?'Previous':$previous_label);
        $next_label = $this->get_option('vs_text_nextbtn', 'Next');
        $next_label = ($next_label==''?'Next':$next_label);

        $calendar_language = $this->get_option('calendar_language','');
        if ($calendar_language == '') $calendar_language = $this->autodetect_language();
        
        ob_start();  
        ?>
         var cp_tslotsbk_cancel_label = '<?php echo esc_js(trim( __("cancel",'wp-time-slots-booking-form'))); ?>';
         var cp_tslotsbk_cost_label = '<?php echo esc_js(trim( __("Cost",'wp-time-slots-booking-form'))); ?>';
         var cp_tslotsbk_nomore_label = '<?php echo esc_js(trim( __("No more slots available.",'wp-time-slots-booking-form'))); ?>';
         var cp_tslotsbk_pselect_quant = '<?php echo esc_js(trim( __("Please select a quantity",'wp-time-slots-booking-form'))); ?>';
         var cp_tslotsbk_overlapping_label = '<?php echo esc_js( trim( __("Selected time isn't longer available. Please select a different time.",'wp-time-slots-booking-form'))); ?>';
         var cp_tslotsbk_avoid_overlapping = 0;
         var cp_tslotsbk_overbooking_handler<?php echo esc_js($this->print_counter-1); ?> = false;
         function <?php echo esc_js($this->prefix); ?>_pform_doValidate<?php echo '_'.esc_js($this->print_counter); ?>(form)
         {
            $dexQuery = jQuery.noConflict();
            try 
            { 
            document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.cp_ref_page.value = document.location; 
            } 
            catch (e) 
            {
            }
            $dexQuery = jQuery.noConflict();<?php if (!is_admin() && $this->get_option('cv_enable_captcha', CP_TSLOTSBOOK_DEFAULT_cv_enable_captcha) != 'false' && $this->get_option('cv_enable_captcha', CP_TSLOTSBOOK_DEFAULT_cv_enable_captcha) != false) { ?>
            if (!cp_tslotsbk_overbooking_handler<?php echo esc_js($this->print_counter-1); ?>) {
                var $captchaInput = $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?> input[name='hdcaptcha_<?php echo esc_js($this->prefix); ?>_post']:visible");
                var captchaVal = $captchaInput.length ? $captchaInput.val() : (document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.hdcaptcha_<?php echo esc_js($this->prefix); ?>_post ? document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.hdcaptcha_<?php echo esc_js($this->prefix); ?>_post.value : '');
                if (captchaVal == '') { setTimeout( "<?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>()", 100); return false; }
                var ctokenParam = "";
                var ctokenEl = document.getElementById("cptslotsb_ctoken<?php echo '_'.esc_js($this->print_counter); ?>");
                if (ctokenEl && ctokenEl.value) {
                    ctokenParam = "&cptslotsb_ctoken=" + encodeURIComponent(ctokenEl.value);
                }
                var result = $dexQuery.ajax({
                    type: "GET",
                    url: <?php echo wp_json_encode( esc_url_raw( $this->get_site_url() . '/?ps=_' . $this->print_counter . '&' . $this->prefix . '_pform_process=2&' . $this->prefix . '_id=' . $this->item . '&inAdmin=1&hdcaptcha_' . $this->prefix . '_post=' ) ); ?> + encodeURIComponent(captchaVal) + ctokenParam,
                    async: false
                }).responseText;
            }
            if (!cp_tslotsbk_overbooking_handler<?php echo esc_js($this->print_counter-1); ?> && result.indexOf("captchafailed") != -1) {
                if (typeof window.wptsRefreshCaptcha<?php echo '_'.esc_js($this->print_counter); ?> === "function") {
                    window.wptsRefreshCaptcha<?php echo '_'.esc_js($this->print_counter); ?>();
                } else {
                    $dexQuery("img[id='captchaimg<?php echo '_'.esc_js($this->print_counter); ?>'], img.wpts-captcha-img<?php echo '_'.esc_js($this->print_counter); ?>").each(function(){
                        var s = $dexQuery(this).attr('src') || '';
                        $dexQuery(this).attr('src', s.replace(/&t=\d+$/, '') + '&t=' + Date.now());
                    });
                }
                setTimeout( "<?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>()", 100);
                return false;
            } else <?php } ?>
            {
                $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find("[id='hdcaptcha_error<?php echo '_'.esc_js($this->print_counter); ?>']").hide();
                var cpefb_error = 0;
                $dexQuery("#<?php echo esc_js($this->prefix) ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find(".cpefb_error").each(function(index){
                    if ($dexQuery(this).css("display")!="none")
                        cpefb_error++;
                    });
                if (cpefb_error==0)
                {<?php if (!function_exists('is_product') || !is_product()) { /** disable for woocommerce */ ?>
                    if (!cp_tslotsbk_overbooking_handler<?php echo esc_js($this->print_counter-1); ?>)
                    {
                        apptslotsbblink(".pbSubmit:visible");
                        $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find(".avoid_overlapping_before").not(".ignore,.ignorepb").removeClass("avoid_overlapping_before").removeClass("valid").addClass("avoid_overlapping");
                        cp_tslotsbk_avoid_overlapping = 1;
                        try {
                            $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find(".avoid_overlapping").valid();
                        } 
                        catch (e) 
                        { 
                            cp_tslotsbk_avoid_overlapping = 0; 
                        }
                        function check_cp_tslotsbk_avoid_overlapping(){
		                    if (cp_tslotsbk_avoid_overlapping>0)
		                        setTimeout(check_cp_tslotsbk_avoid_overlapping,100);
		                    else
		                    {
                                var cpefb_error = 0;
                                $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find(".cpefb_error").each(function(index){
                                    if ($dexQuery(this).css("display")!="none")
                                        cpefb_error++;    
                                    });
                                if (cpefb_error==0)    
                                {
                                    cp_tslotsbk_overbooking_handler<?php echo esc_js($this->print_counter-1); ?> = true;
                                    if (<?php echo esc_js($this->prefix); ?>_pform_doValidate<?php echo '_'.esc_js($this->print_counter); ?>(form))
                                        document.getElementById("<?php echo esc_js($this->prefix.'_pform_'.($this->print_counter)); ?>").submit();
                                }
		                    }  
		                }
		                check_cp_tslotsbk_avoid_overlapping();
                        return false;
                    }<?php } ?>
                    <?php
                    /**
				     * Action called before insert the data into database.
				     * To the function are passed two parameters: the array with submitted data, and the number of form in the page.
				     */
				    do_action( 'cptslotsb_script_after_validation', $this->print_counter, $this->item );

                    //if (false) {
                    ?>
                    $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find("select").children().each(function(){
	        	    	    $dexQuery(this).val($dexQuery(this).attr("vt"));
	                });
	                $dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find("input:checkbox,input:radio").each(function(){
	        	    	    $dexQuery(this).val($dexQuery(this).attr("vt"));
	                }); <?php
  	                 //  }
	                ?>
	        		$dexQuery("#<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>").find( '.ignore' ).closest( '.fields' ).remove();
	        	}
                if (cpefb_error) return false;
	        	document.getElementById("form_structure<?php echo '_'.esc_js($this->print_counter); ?>").value = '';
	        	document.getElementById("refpage<?php echo '_'.esc_js($this->print_counter); ?>").value = document.location;
                try 
                { 
                    if (document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value != '0')
                        return false; 
                } 
                catch (e) 
                {
                }
                apptslotsbblink(".pbSubmit");
                try { 
                    document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value = '1';	 
                } 
                catch (e) 
                {
                }
                $dexQuery(document).trigger("beforeOnSubmitWPTS",{id:"<?php echo esc_js($this->prefix.'_pform_'.($this->print_counter)); ?>"});
                return true;
            }
         }
         function apptslotsbblink(selector){
             try {
                 $dexQuery = jQuery.noConflict();
                 $dexQuery(selector).fadeOut(1000, function(){
                     $dexQuery(this).fadeIn(1000, function(){
                             try 
                             {
                                 if (document.<?php echo esc_js($this->prefix); ?>_pform<?php echo '_'.esc_js($this->print_counter); ?>.<?php echo esc_js($this->prefix); ?>_pform_status.value != '0')
                                     apptslotsbblink(this);
                             } 
                             catch (e) 
                             {
                             }
                     });
                 });
             } 
             catch (e) 
             {
             }
         }
         function <?php echo esc_js($this->prefix); ?>_cerror<?php echo '_'.esc_js($this->print_counter); ?>(){$dexQuery = jQuery.noConflict();$dexQuery("#hdcaptcha_error<?php echo '_'.esc_js($this->print_counter); ?>").css('top',$dexQuery("#hdcaptcha_<?php echo esc_js($this->prefix); ?>_post<?php echo '_'.esc_js($this->print_counter); ?>").outerHeight());$dexQuery("#hdcaptcha_error<?php echo '_'.esc_js($this->print_counter); ?>").css("display","inline");}        
        <?php
        $buffered_contents = ob_get_contents();
        ob_end_clean();
        
        if (true || CP_TSLOTSBOOK_DEFER_SCRIPTS_LOADING)
        {
            wp_enqueue_style('cptslots-calendarstyle', plugins_url('css/cupertino/calendar.css', __FILE__));
            wp_enqueue_style('cptslots-publicstyle', plugins_url('css/stylepublic.css', __FILE__));
            wp_enqueue_style('cptslots-custompublicstyle', $this->get_site_url( false ).'?cp_cptslotsb_resources=css');

            if ( $calendar_language != '' && file_exists(dirname(  __FILE__  ) .'/js/languages/jquery.ui.datepicker-'.$calendar_language.'.js') )
                wp_enqueue_script($this->prefix.'_language_file', plugins_url('js/languages/jquery.ui.datepicker-'.$calendar_language.'.js', __FILE__), array("jquery","jquery-ui-core","jquery-ui-datepicker","jquery-ui-widget","jquery-ui-position","jquery-ui-tooltip"));

            wp_enqueue_script( $this->prefix.'_builder_script',
               $this->get_site_url( false ).'?cp_cptslotsb_resources=public&nc=1',array("jquery","jquery-ui-core","jquery-ui-datepicker","jquery-ui-widget","jquery-ui-position","jquery-ui-tooltip"), false, true );

            wp_localize_script($this->prefix.'_builder_script', $this->prefix.'_fbuilder_config'.('_'.$this->print_counter), array('obj' =>
            '{"pub":true,"identifier":"'.('_'.$this->print_counter).'","messages": {
            	                	"required": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_is_required', CP_TSLOTSBOOK_DEFAULT_vs_text_is_required))).'",
                                    "minapp": "'.str_replace(array('"'),array('\\"'),__(CP_TSLOTSBOOK_DEFAULT_vs_text_minapp,'wp-time-slots-booking-form')).'",
                                    "maxapp": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_maxapp', CP_TSLOTSBOOK_DEFAULT_vs_text_maxapp))).'",
                                    "language": "'.str_replace(array('"'),array('\\"'),$calendar_language).'",
                                    "date_format": "'.str_replace(array('"'),array('\\"'),$this->get_option('date_format', '')).'",
            	                	"email": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_is_email', CP_TSLOTSBOOK_DEFAULT_vs_text_is_email))).'",
            	                	"datemmddyyyy": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_datemmddyyyy', CP_TSLOTSBOOK_DEFAULT_vs_text_datemmddyyyy))).'",
            	                	"dateddmmyyyy": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_dateddmmyyyy', CP_TSLOTSBOOK_DEFAULT_vs_text_dateddmmyyyy))).'",
            	                	"number": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_number', CP_TSLOTSBOOK_DEFAULT_vs_text_number))).'",
            	                	"digits": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_digits', CP_TSLOTSBOOK_DEFAULT_vs_text_digits))).'",
            	                	"max": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_max', CP_TSLOTSBOOK_DEFAULT_vs_text_max))).'",
            	                	"min": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic($this->get_option('vs_text_min', CP_TSLOTSBOOK_DEFAULT_vs_text_min))).'",
                                    "maxlength": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic('Please enter no more than {0} characters.')).'",
                                    "minlength": "'.str_replace(array('"'),array('\\"'),$this->translate_dynamic('Please enter at least {0} characters.')).'",                                    
    	                    	    "previous": "'.str_replace(array('"'),array('\\"'),$previous_label).'",
    	                    	    "next": "'.str_replace(array('"'),array('\\"'),$next_label).'",
    	                    	    "pageof": "'.str_replace(array('"'),array('\\"'),$pageof_label).'"
            	                }}'
            ));
        }
        else
        {
            wp_enqueue_script( "jquery" );
            wp_enqueue_script( "jquery-ui-core" );
            wp_enqueue_script( "jquery-ui-datepicker" );
            echo '<!--noptimize--><script type="text/javascript">' . $this->clean_sanitize($buffered_contents) . '</script><!--/noptimize-->'; // phpcs:ignore WordPress.Security.EscapeOutput
        }

        // WordPress adds this AFTER the script tag, free of KSES interference
        wp_add_inline_script( $this->prefix.'_builder_script', $buffered_contents, 'before' );


        $button_label = $this->translate_dynamic($this->get_option('vs_text_submitbtn', 'Submit'));
        $button_label = ($button_label==''?'Submit':$button_label);


        // START:: code to load form settings
        $raw_form_str = str_replace("\r"," ",str_replace("\n"," ",$this->cleanJSON($this->translate_json($this->get_option('form_structure', CP_TSLOTSBOOK_DEFAULT_form_structure)))));

        $form_data = json_decode( $raw_form_str );
        if( is_null( $form_data ) ){
        	$json = new JSON;
        	$form_data = $json->unserialize( $raw_form_str );
        }
                
        if (is_admin())
        {
            $max_capacity = $this->check_max_capacity($form_data);                   
            if ($max_capacity > 1)
                echo '<style>.ts_slot_availability {display: block !important; font-size:80%;text-decoration:none; color: #888888}</style>';
        }
        

        if( !is_null( $form_data ) )
        {
        	if( !empty( $form_data[ 0 ] ) )
        	{
        		foreach( $form_data[ 0 ] as $key => $object )
        		{
        			if( isset( $object->isDataSource ) && $object->isDataSource && function_exists( 'mcrypt_encrypt' ) )
        			{
        				$connection = new stdClass();
        				$connection->connection = base64_encode( mcrypt_encrypt( MCRYPT_RIJNDAEL_256, $this->get_option('form_structure', CP_TSLOTSBOOK_DEFAULT_form_structure,$id), serialize( $object->list->database->databaseData ), MCRYPT_MODE_ECB ) );
        				$connection->form = $id;

        				$object->list->database->databaseData = $connection;
        				$form_data[ 0 ][ $key ] = $object;
        				$raw_form_str = json_encode( $form_data );
        			}
        			else if ($object->ftype == 'fcheck' || $object->ftype == 'fradio' || $object->ftype == 'fdropdown')
        			{
        			    for($ki=0; $ki<count($object->choicesVal); $ki++)
        			        $object->choicesVal[$ki] = str_replace('@', CP_TSLOTSBOOK_REP_ARR, $object->choicesVal[$ki]);
        			    $form_data[ 0 ][ $key ] = $object;
        				$raw_form_str = json_encode( $form_data );
        			}
        		}
        	}

            $form_template = '';
        	if( isset( $form_data[ 1 ] ) && isset( $form_data[ 1 ][ 0 ] ) && isset( $form_data[ 1 ][ 0 ]->formtemplate ) )
        	{
        		$templatelist = $this->available_templates();
                $form_template = substr(md5($form_data[ 1 ][ 0 ]->formtemplate),0,10);
        		if( isset( $templatelist[ $form_data[ 1 ][ 0 ]->formtemplate ] ) )
        		print '<link href="'.esc_attr( esc_url( $templatelist[ $form_data[ 1 ][ 0 ]->formtemplate ][ 'file' ] ) ).'" type="text/css" rel="stylesheet" />';
        	}
            
            if (get_option('WPTS_CUSTOM_CSS_'.$this->getId().$form_template) != '') {
                $safe_inline_css = preg_replace( '/<\/style/i', '', $this->clean_sanitize( get_option( 'WPTS_CUSTOM_CSS_' . $this->getId() . $form_template ) ) );
                echo '<style class="wpts_inlinecss_' . intval( $this->getId() ) . '">' . $safe_inline_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
            }                
        }

        $raw_form_str = str_replace('"','&quot;',esc_attr($raw_form_str));
        // END:: code to load form settings

        if ( ! is_admin() && $this->ai_slot_finder && method_exists( $this->ai_slot_finder, 'render_public_bar' ) ) {
            $this->ai_slot_finder->render_public_bar( $this->item, '_' . $this->print_counter );
        }

        if (!defined('CP_AUTH_INCLUDE')) define('CP_AUTH_INCLUDE',true);
        @include dirname( __FILE__ ) . '/cp-public-int.inc.php';
        if (!CP_TSLOTSBOOK_DEFER_SCRIPTS_LOADING)
        {
            // no longer used
        }
        $this->print_counter++;
    }


    /* Code for the admin area */

    public function plugin_page_links($links) {
        $customAdjustments_link = '<a href="'.$this->plugin_URL.'contact-us">'.__('Request custom changes','wp-time-slots-booking-form').'</a>';
    	array_unshift($links, $customAdjustments_link);
        $settings_link = '<a href="admin.php?page='.$this->menu_parameter.'">'.__('Settings','wp-time-slots-booking-form').'</a>';
    	array_unshift($links, $settings_link);
    	$help_link = '<a href="'.$this->plugin_URL.'">'.__('Help','wp-time-slots-booking-form').'</a>';
    	array_unshift($links, $help_link);
    	return $links;
    }


    public function admin_menu() {
        add_options_page($this->plugin_name.' '.__('Options','wp-time-slots-booking-form'), $this->plugin_name, 'manage_options', $this->menu_parameter, array($this, 'settings_page') );
        add_menu_page( $this->plugin_name.' '.__('Options','wp-time-slots-booking-form'), $this->plugin_name, 'read', $this->menu_parameter, array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('General Settings','wp-time-slots-booking-form'), __('General Settings','wp-time-slots-booking-form'), 'manage_options', $this->menu_parameter."_settings", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Add Ons','wp-time-slots-booking-form'), __('Add Ons','wp-time-slots-booking-form'), 'manage_options', $this->menu_parameter."_addons", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Styles Editor' ,'wp-time-slots-booking-form'), __('Styles Editor' ,'wp-time-slots-booking-form').
         ' <span class="apphourbk-new-feature-label">'.
         __('New' ,'wp-time-slots-booking-form').'</span>'
        , 'edit_pages', $this->menu_parameter."_csseditor_page", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Online Demo','wp-time-slots-booking-form'), __('Online Demo','wp-time-slots-booking-form'), 'edit_pages', $this->menu_parameter."_odemo", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('I Need Help','wp-time-slots-booking-form'), __('I Need Help','wp-time-slots-booking-form'), 'edit_pages', $this->menu_parameter."_support", array($this, 'settings_page') );
        add_submenu_page( $this->menu_parameter, __('Upgrade Plugin','wp-time-slots-booking-form'), __('Upgrade Plugin','wp-time-slots-booking-form'), 'edit_pages', $this->menu_parameter."_upgrade", array($this, 'settings_page') );
    }


    function insert_button() {
        global $wpdb;
        $options = '';
        $calendars = $wpdb->get_results( 'SELECT * FROM '.$wpdb->prefix.$this->table_items);
        foreach($calendars as $item)
            $options .= '<option value="'.$item->id.'">'.$item->form_name.'</option>';

        if ( (!defined('ELEMENTOR_MENUS_VERSION') && !defined('ELEMENTOR_PRO_VERSION')) || @$_GET["action"] != 'elementor')
            wp_enqueue_style('wp-jquery-ui-dialog');
        wp_enqueue_script('jquery-ui-dialog');
        wp_enqueue_script( 'cptimeslotsbk_classic_editor', plugins_url('/js/insertpanel.js', __FILE__));

        $forms = array();
        $rows = $wpdb->get_results("SELECT id,form_name FROM ".$wpdb->prefix.$this->table_items." ORDER BY form_name");
        foreach ($rows as $item)
           $forms[] = array (
                            'value' => $item->id,
                            'label' => $item->form_name,
                            );

        wp_localize_script( 'cptimeslotsbk_classic_editor', 'cptimeslotsbk_formsclassic', array(
                            'forms' => $forms,
                            'siteUrl' => get_site_url()
                          ) );

        print '<a href="javascript:cptslotsbk_appointments_fpanel.open()" title="'.__('Insert WP Time Slots Booking Form','wp-time-slots-booking-form').'"><img hspace="5" src="'.plugins_url('/images/cp_form.gif', __FILE__).'" alt="'.__('Insert WP Time Slots Booking Form','wp-time-slots-booking-form').'" /></a>';

    }


    public function settings_page() {
        global $wpdb;
        
        if ($this->get_param("page") == $this->menu_parameter.'_csseditor_page')
            @include_once dirname( __FILE__ ) . '/csseditor.inc.php';           
        else if ($this->get_param("page") == $this->menu_parameter.'_upgrade')
        {
            echo("Redirecting to upgrade page...<script type='text/javascript'>document.location='".esc_js($this->plugin_download_URL)."';</script>");
            exit;
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_odemo')
        {
            echo("Redirecting to demo page...<script type='text/javascript'>document.location='https://wptimeslot.dwbooster.com/home#demos';</script>");
            exit;
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_support')
        {
            echo("Redirecting to upgrade page...<script type='text/javascript'>document.location='https://wptimeslot.dwbooster.com/contact-us';</script>");
            exit;
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_settings')
        {
            @include_once dirname( __FILE__ ) . '/cp-settings.inc.php';
        }
        else if ($this->get_param("page") == $this->menu_parameter.'_addons')
        {
            @include_once dirname( __FILE__ ) . '/cp-addons.inc.php';
        }
        else if ($this->get_param("qwizard") == '1')
        {
            $this->item = intval($this->get_param("cal"));
            @include_once dirname( __FILE__ ) . '/cp-quickstart-wizard.inc.php';
        }
        else if ($this->get_param("cal") || $this->get_param("cal") == '0' || $this->get_param("pwizard") == '1')
        {
            $this->item = intval($this->get_param("cal"));
            if ($this->get_param("schedule") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-schedule.inc.php';
            else if ($this->get_param("list") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-message-list.inc.php';
            else if ($this->get_param("report") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-report.inc.php';
            else if ($this->get_param("addbk") == '1')
                @include_once dirname( __FILE__ ) . '/cp-admin-int-add-booking.inc.php';
            else if ($this->get_param("pwizard") == '1')
                @include_once dirname( __FILE__ ) . '/cp-publish-wizzard.inc.php';
            else
                @include_once dirname( __FILE__ ) . '/cp-admin-int.inc.php';
        }
        else
            @include_once dirname( __FILE__ ) . '/cp-admin-int-list.inc.php';
    }


    function gutenberg_block() {
        global $wpdb;

        wp_enqueue_script( 'cptimeslotsbk_gutenberg_editor', plugins_url('/js/block.js', __FILE__));

        wp_enqueue_style('cptslots-calendarstyle', plugins_url('css/cupertino/calendar.css', __FILE__));
        wp_enqueue_style('cptslots-publicstyle', plugins_url('css/stylepublic.css', __FILE__));
        wp_enqueue_style('cptslots-custompublicstyle', $this->get_site_url( false ).'?cp_cptslotsb_resources=css');

        wp_enqueue_script( $this->prefix.'_builder_script',
               $this->get_site_url( false ).'?cp_cptslotsb_resources=public',array("jquery","jquery-ui-core","jquery-ui-datepicker","jquery-ui-widget","jquery-ui-position","jquery-ui-tooltip"), false, true );

        $forms = array();
        $rows = $wpdb->get_results("SELECT id,form_name FROM ".$wpdb->prefix.$this->table_items." ORDER BY form_name");
        foreach ($rows as $item)
           $forms[] = array (
                            'value' => $item->id,
                            'label' => $item->form_name,
                            );

        wp_localize_script( 'cptimeslotsbk_gutenberg_editor', 'cptimeslots_forms', array(
                            'forms' => $forms,
                            'siteUrl' => get_site_url()
                          ) );
    }


    public function render_form_admin ($atts) {
        global $wpdb;
        
        // 1. Check if formId is set. If not, bail early.
        if ( empty( $atts['formId'] ) ) {
            return __( 'Please select a booking form.', 'wp-time-slots-booking-form' );
        }

        $form_id = intval( $atts['formId'] );

        // 2. Run the query ONCE, and only select the ID to save memory.    
        $table_name = $wpdb->prefix . 'cptslotsbk_forms';
        $myrows = $wpdb->get_results( 
            $wpdb->prepare( "SELECT id FROM {$table_name} WHERE id = %d", $form_id ) 
        );

        // If the form doesn't exist in the DB, bail early.
        if ( empty( $myrows ) ) {
            return __( 'Please select a booking form.', 'wp-time-slots-booking-form' );
        }

        // 3. Determine if we are inside the Gutenberg Editor via the REST API
        $is_gutenberg_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_REQUEST['context'] ) && 'edit' === $_REQUEST['context'];

        // 4. Handle Frontend Output
        if ( ! $is_gutenberg_editor ) {
            return $this->filter_content( array( 'id' => $form_id ) );
        }

        // 5. Handle Editor Output
        $this->setId( $form_id );

        // Prevent PHP warning if instanceId is missing
        $instance_id = ! empty( $atts['instanceId'] ) ? $atts['instanceId'] : wp_rand( 10000, 99999 );
        $escaped_id  = esc_attr( $instance_id );

        // Clean up the form structure string
        $form_structure = esc_attr( $this->get_option( 'form_structure' ) );
        $form_structure = str_replace( array( "\r", "\n" ), '', $form_structure );

        // Use sprintf for a clean, readable HTML template
        return sprintf(
            '<div style="padding: 30px 20px; border: 2px dashed #c3c4c7; background-color: #f6f7f7; border-radius: 8px; text-align: center; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen-Sans, Ubuntu, Cantarell, \'Helvetica Neue\', sans-serif;">
                <span style="font-size: 32px; display: block; margin-bottom: 12px;">✅</span>
                <strong style="font-size: 16px; color: #1d2327; display: block; margin-bottom: 8px;">%1$s</strong>
                <span style="font-size: 14px; color: #50575e;">%2$s</span>
            </div>',
            esc_html__( 'OK, booking form selected. Great!', 'wp-time-slots-booking-form' ),
            esc_html__( 'The time slots booking form will appear here when viewed in the public website.', 'wp-time-slots-booking-form' )
        );
    
        /**
        $is_gutemberg_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_REQUEST['context'] ) && 'edit' === $_REQUEST['context'];
        if (!$is_gutemberg_editor)
            return $this->filter_content (array('id' => $atts["formId"]));
        else if ($atts["formId"])
        {
            $this->setId($atts["formId"]);
            return '<input type="hidden" name="form_structure'.$atts["instanceId"].'" id="form_structure'.$atts["instanceId"].'" value="'.esc_attr($this->get_option('form_structure')).'" /><fieldset class="ahbgutenberg_editor" disabled><div id="fbuilder"><div id="fbuilder_'.$atts["instanceId"].'"><div id="formheader_'.$atts["instanceId"].'"></div><div id="fieldlist_'.$atts["instanceId"].'"></div></div></div></fieldset>';
        }
        else
            return __('Booking form inserted. <b>Save and reload this page</b> to render the booking form.','wp-time-slots-booking-form');
        */
    }


    function insert_adminScripts($hook) {
        $ver = defined('CP_TSLOTSBOOK_VERSION') ? CP_TSLOTSBOOK_VERSION : '1.2.69';

        // Kept global intentionally so the "New" badge on the Styles Editor submenu renders across wp-admin.
        wp_enqueue_style('wpts-genstyle', plugins_url('/css/genstyle.css', __FILE__), array(), $ver);

        $current_page = $this->get_param("page");
        $plugin_pages = array(
            $this->menu_parameter,
            $this->menu_parameter . '_settings',
            $this->menu_parameter . '_addons',
            $this->menu_parameter . '_csseditor_page',
        );

        $is_plugin_page = in_array($current_page, $plugin_pages, true);

        if ($current_page == $this->menu_parameter && $this->get_param("addbk") != '1')
        {
            wp_deregister_script( 'bootstrap-datepicker-js' );
            wp_register_script('bootstrap-datepicker-js', plugins_url('/js/nope.js', __FILE__), array(), $ver);
            wp_deregister_script( 'wpsp_wp_admin_jquery7' );
            wp_register_script('wpsp_wp_admin_jquery7', plugins_url('/js/nope.js', __FILE__), array(), $ver);

            wp_deregister_script( 'tribe-events-bootstrap-datepicker' );
            wp_register_script('tribe-events-bootstrap-datepicker', plugins_url('/js/nope.js', __FILE__), array(), $ver);             
            
            wp_enqueue_script( $this->prefix.'_builder_script', $this->get_site_url( true ).'/?cp_cptslotsb_resources=admin&nc=1', array("jquery","jquery-ui-core","jquery-ui-draggable","jquery-ui-sortable","jquery-ui-tabs","jquery-ui-droppable","jquery-ui-button","jquery-ui-datepicker"), $ver );

            if (isset($_GET["calendarview"]) && $_GET["calendarview"] == '1')
            {
                wp_enqueue_script( 'jquery-ui-dialog' );
                
                wp_enqueue_style('jquery-schedcalstyle', plugins_url('/mv/css/cupertino/calendar.css', __FILE__), array(), $ver);
                wp_enqueue_style('jquery-schedcalstylemv', plugins_url('/mv/css/main.css', __FILE__), array(), $ver);
                
                wp_enqueue_script('cptslots-schedcal-underscore', plugins_url('/mv/js/underscore.js', __FILE__), array(), $ver);  
                wp_enqueue_script('cptslots-schedcal-rrule', plugins_url('/mv/js/rrule.js', __FILE__), array(), $ver);  
                wp_enqueue_script('cptslots-schedcal-common', plugins_url('/mv/js/Common.js', __FILE__), array(), $ver);  
                
                if (file_exists(dirname( __FILE__ ).'/mv/language/multiview_lang_'.$this->mv_autodetect_language().'.js'))
                    $langscript = plugins_url('/mv/language/multiview_lang_'.$this->mv_autodetect_language().'.js', __FILE__);
                else
                    $langscript = plugins_url('/mv/language/multiview_lang_en_GB.js', __FILE__);
       
                wp_enqueue_script('cptslots-schedcal-lang', $langscript, array(), $ver );  
                wp_enqueue_script('cptslots-schedcal-calendar', plugins_url('/mv/js/jquery.calendar.js', __FILE__), array(), $ver);  
                wp_enqueue_script('cptslots-schedcal-alert', plugins_url('/mv/js/jquery.alert.js', __FILE__), array(), $ver);              
                wp_enqueue_script('cptslots-schedcal-multiview', plugins_url('/mv/js/multiview.js', __FILE__), array(), $ver);  
            }

            wp_enqueue_style('jquery-style', plugins_url('/css/cupertino/jquery-ui-1.8.20.custom.css', __FILE__), array(), $ver);
            
            if (isset($_GET["report"]) && $_GET["report"] == '1') 
            {
                wp_enqueue_script('ahbstatschart', plugins_url('js/chart.js', __FILE__), array('jquery'), $ver, true);
            }            
           
            wp_enqueue_style('cptslots-newadminstyle', plugins_url('/css/newadminlayout.css', __FILE__), array(), $ver);
            wp_enqueue_style('cptslots-style', plugins_url('/css/style.css', __FILE__), array('cptslots-newadminstyle'), $ver);

            $calendar_language = $this->get_option('calendar_language','');
            if ($calendar_language == '') $calendar_language = $this->autodetect_language();
            if ($calendar_language != '')
                wp_enqueue_script($this->prefix.'_language_file', plugins_url('js/languages/jquery.ui.datepicker-'.$calendar_language.'.js', __FILE__), array("jquery","jquery-ui-core","jquery-ui-datepicker","jquery-ui-widget","jquery-ui-position","jquery-ui-tooltip"), $ver);
            
            if (isset($_GET["report"]) && $_GET["report"] == '1')
                wp_enqueue_script('cptslots-excanvas', plugins_url('/js/excanvas.min.js', __FILE__), array(), $ver);           
        }

        // Load unified SaaS admin design system & shared JS helpers on all plugin admin screens (including addbk=1)
        if ($is_plugin_page)
        {
            wp_enqueue_style('wpts-admin-ui', plugins_url('/css/wpts-admin-ui.css', __FILE__), array(), $ver);
            wp_enqueue_script('wpts-admin-common', plugins_url('/js/wpts-admin-common.js', __FILE__), array(), $ver, true);
        }

        if( 'post.php' != $hook  && 'post-new.php' != $hook )
            return;
        // space to include some script in the post or page areas if needed
    }

    /**
     * Renders the unified top sub-navigation bar across plugin admin screens.
     *
     * @param string $active_slug Active tab key: 'list' | 'orders' | 'schedule' | 'settings' | 'addons' | 'csseditor'
     */
    public function render_admin_subnav($active_slug = '') {
        $can_manage = current_user_can('manage_options');
        ?>
        <div class="wpts-subnav">
            <div class="wpts-nav-links">
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter)); ?>" class="wpts-nav-link<?php echo ($active_slug === 'list' ? ' active' : ''); ?>">
                    🗓️ <?php esc_html_e('Calendars List', 'wp-time-slots-booking-form'); ?>
                </a>
                <?php if ($can_manage) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter . '&cal=0&list=1')); ?>" class="wpts-nav-link<?php echo ($active_slug === 'orders' ? ' active' : ''); ?>">
                    📋 <?php esc_html_e('All Booking Orders', 'wp-time-slots-booking-form'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter . '&cal=0&schedule=1&calendarview=1')); ?>" class="wpts-nav-link<?php echo ($active_slug === 'schedule' ? ' active' : ''); ?>">
                    🕒 <?php esc_html_e('Master Schedule', 'wp-time-slots-booking-form'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter . '_settings')); ?>" class="wpts-nav-link<?php echo ($active_slug === 'settings' ? ' active' : ''); ?>">
                    ⚙️ <?php esc_html_e('General Settings', 'wp-time-slots-booking-form'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter . '_addons')); ?>" class="wpts-nav-link<?php echo ($active_slug === 'addons' ? ' active' : ''); ?>">
                    🧩 <?php esc_html_e('Add-Ons', 'wp-time-slots-booking-form'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter . '_csseditor_page')); ?>" class="wpts-nav-link<?php echo ($active_slug === 'csseditor' ? ' active' : ''); ?>">
                    🎨 <?php esc_html_e('Styles Editor', 'wp-time-slots-booking-form'); ?>
                </a>
                <?php endif; ?>
            </div>

            <div class="wpts-nav-links">
                <a href="<?php echo esc_url($this->plugin_URL); ?>" target="_blank" rel="noopener noreferrer" class="wpts-nav-link">
                    📖 <?php esc_html_e('Documentation & Help', 'wp-time-slots-booking-form'); ?>
                </a>
            </div>
        </div>
        <?php
    }


    function mv_autodetect_language()
    {
            $basename = '/mv/language/multiview_lang_';
            
            $binfo = str_replace('-','_',get_bloginfo('language'));
            
            $options = array ($binfo,
                              strtolower($binfo),
                              substr(strtolower($binfo),0,2)."_".substr(strtoupper($binfo),strlen(strtoupper($binfo))-2,2),
                              substr(strtolower($binfo),0,2)."_".substr(strtoupper($binfo),0,2),
                              substr(strtolower($binfo),0,2),
                              substr(strtolower($binfo),strlen(strtolower($binfo))-2,2)                      
                              );
            foreach ($options as $option)
            {
                if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                    return $option;
                $option = str_replace ("-","_", $option);    
                if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                    return $option;
            }  
            return '';    
    }


    function autodetect_language() {
        $basename = '/js/languages/jquery.ui.datepicker-';

        $options = array (get_bloginfo('language'),
                          strtolower(get_bloginfo('language')),
                          substr(strtolower(get_bloginfo('language')),0,2)."-".substr(strtoupper(get_bloginfo('language')),strlen(strtoupper(get_bloginfo('language')))-2,2),
                          substr(strtolower(get_bloginfo('language')),0,2),
                          substr(strtolower(get_bloginfo('language')),strlen(strtolower(get_bloginfo('language')))-2,2)
                          );
        foreach ($options as $option)
        {
            if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                return $option;
            $option = str_replace ("-","_", $option);
            if (file_exists(dirname( __FILE__ ).$basename.$option.'.js'))
                return $option;
        }
        return '';
    }

    /* hook for checking posted data for the admin area */
    
   public function data_management_pluginsloaded() {
       
       cptslotsb_loading_add_ons();    
                       
   }
   

    function data_management_loaded() {
        global $wpdb;

        $action = $this->get_param('cp_timeslotsbooking_do_action_loaded');
        if (!$action) return; // go out if the call isn't for this one

        if ($this->get_param('cptimeslotsbk_id')) $this->item = intval($this->get_param('cptimeslotsbk_id'));

        if ($action == "wizard" && current_user_can('manage_options') )
        {
            $this->verify_nonce( sanitize_text_field($_POST["anonce"]), 'cptslotsb_actions_wizard' );
            $shortcode = '[' . $this->shorttag . ' id="' . $this->item . '"]';
            $publishpage = isset($_POST["publishpage"]) ? sanitize_text_field($_POST["publishpage"]) : '';
            $publishpost = isset($_POST["publishpost"]) ? sanitize_text_field($_POST["publishpost"]) : '';
            $whereto = isset($_POST["whereto"]) ? sanitize_text_field($_POST["whereto"]) : '0';
            $posttitle = isset($_POST["posttitle"]) ? sanitize_text_field($_POST["posttitle"]) : 'Booking Form';
            $publishstatus = (isset($_POST["publishstatus"]) && $_POST["publishstatus"] === 'publish') ? 'publish' : 'draft';

            $this->postURL = $this->publish_on( $whereto, $publishpage, $publishpost, $shortcode, $posttitle, $publishstatus );
            return;
        }

        if ($action == "quickstart_wizard" && current_user_can('manage_options') )
        {
            $this->verify_nonce( sanitize_text_field(isset($_POST["anonce"]) ? $_POST["anonce"] : ''), 'cptslotsb_actions_qwizard' );
            $this->qwizard_result = $this->handle_quickstart_wizard_submission();
            return;
        }

        // ...
        echo 'Some unexpected error happened. If you see this error contact the support service at https://wptimeslot.dwbooster.com/contact-us';

        exit();
    }


    private function publish_on($whereto, $publishpage = '', $publishpost = '', $content = '', $posttitle = 'Booking Form', $publishstatus = 'draft')
    {
        global $wpdb;
        $id = '';
        if ($whereto == '0' || $whereto == '1') // new page or post
        {
            // Keep draft content clean so publishing later never leaks a preview notice to visitors.
            $post_content = $content;

            $my_post = array(
              'post_title'   => $posttitle,
              'post_type'    => ($whereto == '0' ? 'page' : 'post'),
              'post_content' => $post_content,
              'post_status'  => $publishstatus
            );

            // Insert the post into the database
            $id = wp_insert_post( $my_post );
        }
        else
        {
            $id = intval($whereto == '2' ? $publishpage : $publishpost);
            $post = get_post( $id );
            if ($post && strpos($post->post_content, $content) === false)
            {
                $my_post = array(
                      'ID'           => $id,
                      'post_content' => $content . $post->post_content,
                  );
                // Update the post into the database
                wp_update_post( $my_post );
            }
        }
        return $id ? get_permalink($id) : admin_url('admin.php?page=' . $this->menu_parameter);
    }


    /**
     * Parses a HH:MM time string into total minutes from midnight (0..1439).
     *
     * @param string $time_str
     * @param int    $fallback_minutes
     * @return int
     */
    private function parse_hhmm_minutes($time_str, $fallback_minutes = 540)
    {
        if (preg_match('/^(\d{1,2}):(\d{2})$/', trim((string) $time_str), $m)) {
            $h = intval($m[1]);
            $min = intval($m[2]);
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return ($h * 60) + $min;
            }
        }
        return intval($fallback_minutes);
    }


    /**
     * Builds a complete, valid form_structure JSON string from Quick Start Wizard inputs.
     *
     * @param array $cfg Sanitized wizard configuration.
     * @return array{json:string, slots_per_day:int, working_days_count:int}
     */
    public function build_quickstart_form_structure($cfg)
    {
        $working_days_in = isset($cfg['working_days']) && is_array($cfg['working_days']) ? $cfg['working_days'] : array(1, 2, 3, 4, 5);
        $working_dates = array(false, false, false, false, false, false, false);
        foreach ($working_days_in as $d) {
            $di = intval($d);
            if ($di >= 0 && $di <= 6) {
                $working_dates[$di] = true;
            }
        }
        if (!in_array(true, $working_dates, true)) {
            $working_dates = array(false, true, true, true, true, true, false);
        }

        $start_min = $this->parse_hhmm_minutes(isset($cfg['start_time']) ? $cfg['start_time'] : '09:00', 9 * 60);
        $end_min   = $this->parse_hhmm_minutes(isset($cfg['end_time']) ? $cfg['end_time'] : '17:00', 17 * 60);
        if ($end_min < $start_min) {
            $end_min = $start_min;
        }

        $duration = max(5, min(480, intval(isset($cfg['slot_duration']) ? $cfg['slot_duration'] : 60)));
        $capacity = max(1, min(500, intval(isset($cfg['capacity']) ? $cfg['capacity'] : 1)));

        $break_enabled = !empty($cfg['break_enabled']);
        $break_start   = $this->parse_hhmm_minutes(isset($cfg['break_start']) ? $cfg['break_start'] : '13:00', 13 * 60);
        $break_end     = $this->parse_hhmm_minutes(isset($cfg['break_end']) ? $cfg['break_end'] : '14:00', 14 * 60);

        $day_slots = array();
        $safety = 0;
        for ($t = $start_min; $t <= $end_min && $t < 1440 && $safety < 200; $t += $duration) {
            $safety++;
            if ($break_enabled && $break_end > $break_start && $t >= $break_start && $t < $break_end) {
                continue;
            }
            $day_slots[] = array(
                'h1'  => intval(floor($t / 60)),
                'm1'  => intval($t % 60),
                'c'   => $capacity,
                'p'   => 0,
                'min' => intval($t),
            );
        }

        if (empty($day_slots)) {
            $day_slots[] = array(
                'h1'  => intval(floor($start_min / 60)),
                'm1'  => intval($start_min % 60),
                'c'   => $capacity,
                'p'   => 0,
                'min' => intval($start_min),
            );
        }

        $slotsavail = array();
        $working_days_count = 0;
        for ($d = 0; $d < 7; $d++) {
            if ($working_dates[$d]) {
                $slotsavail['d' . $d] = $day_slots;
                $working_days_count++;
            } else {
                $slotsavail['d' . $d] = array();
            }
        }

        $max_slots = max(1, min(99, intval(isset($cfg['max_slots']) ? $cfg['max_slots'] : 1)));
        $enable_qty = !empty($cfg['enable_qty']) && $capacity > 1;
        $qty_max = $enable_qty ? max(2, min($capacity, intval(isset($cfg['qty_max']) ? $cfg['qty_max'] : $capacity))) : 1;
        $qty_label = $enable_qty ? sanitize_text_field(isset($cfg['qty_label']) ? $cfg['qty_label'] : __('Guests', 'wp-time-slots-booking-form')) : '';

        $enable_pricing = !empty($cfg['enable_pricing']);
        $unit_price = $enable_pricing ? max(0, floatval(isset($cfg['price']) ? $cfg['price'] : 0)) : 0;
        $price_str = ($unit_price == floor($unit_price)) ? (string) intval($unit_price) : number_format($unit_price, 2, '.', '');

        $price_len = max(5, $max_slots);
        $price1_arr = array();
        $price2_arr = array();
        for ($k = 0; $k < $price_len; $k++) {
            $price1_arr[] = ($k === 0) ? $price_str : ($enable_pricing ? $price_str : 0);
            $price2_arr[] = 0;
        }

        $currency_format = isset($cfg['currency_format']) ? trim(sanitize_text_field($cfg['currency_format'])) : '$ {0}';
        if (strpos($currency_format, '{0}') === false) {
            $currency_format = ($currency_format !== '' ? $currency_format . ' {0}' : '$ {0}');
        }

        $allowed_date_formats = array('mm/dd/yy', 'dd/mm/yy', 'mm.dd.yy', 'dd.mm.yy', 'yy-mm-dd', 'd M, y', 'd MM, y', 'DD, d MM, yy');
        $date_format = isset($cfg['date_format']) && in_array($cfg['date_format'], $allowed_date_formats, true)
            ? $cfg['date_format']
            : 'mm/dd/yy';

        $first_day = max(0, min(6, intval(isset($cfg['first_day']) ? $cfg['first_day'] : 0)));
        $military_time = (isset($cfg['military_time']) && intval($cfg['military_time']) === 0) ? 0 : 1;

        $fields = array();
        $field_index = 0;

        // 1. Time Slots Calendar Field
        $fields[] = array(
            'form_identifier'     => '',
            'name'                => 'fieldname1',
            'shortlabel'          => '',
            'index'               => $field_index++,
            'ftype'               => 'fslots',
            'userhelp'            => '',
            'userhelpTooltip'     => false,
            'csslayout'           => '',
            'title'               => __('Select Date and Time', 'wp-time-slots-booking-form'),
            'slotsavail'          => $slotsavail,
            'slots_special'       => array(),
            'min_quantity'        => 1,
            'max_quantity'        => (string) $max_slots,
            'quantity1'           => $qty_max,
            'quantity1start'      => 0,
            'label1'              => $qty_label,
            'quantity2'           => 1,
            'label2'              => '',
            'prices'              => array(
                array(
                    'name'   => 'default',
                    'price1' => $price1_arr,
                    'price2' => $price2_arr,
                ),
            ),
            'dateFormat'          => $date_format,
            'militaryTime'        => $military_time,
            'showDropdown'        => false,
            'showTotalCost'       => $enable_pricing,
            'showTotalCostFormat' => $currency_format,
            'dropdownRange'       => '-10:+10',
            'working_dates'       => $working_dates,
            'numberOfMonths'      => 1,
            'maxNumberOfApp'      => 0,
            'firstDay'            => $first_day,
            'minDate'             => '0',
            'maxDate'             => '',
            'defaultDate'         => '',
            'invalidDates'        => '',
            'tmpinvalidDates'     => array(),
            'required'            => true,
            'fBuild'              => new stdClass(),
            'tmpinvalidDatestime' => array(),
            'getD'                => new stdClass(),
        );

        // 2. Optional Full Name Field
        if (!empty($cfg['include_name'])) {
            $fields[] = array(
                'form_identifier' => '',
                'name'            => 'fieldname2',
                'shortlabel'      => __('Name', 'wp-time-slots-booking-form'),
                'index'           => $field_index++,
                'ftype'           => 'ftext',
                'userhelp'        => '',
                'userhelpTooltip' => false,
                'csslayout'       => '',
                'title'           => __('Full Name', 'wp-time-slots-booking-form'),
                'predefined'      => '',
                'predefinedClick' => false,
                'required'        => true,
                'size'            => 'medium',
                'minlength'       => '',
                'maxlength'       => '',
                'equalTo'         => '',
                'fBuild'          => new stdClass(),
            );
        }

        // 3. Required Email Field (always named 'email' so confirmation copy works automatically)
        $fields[] = array(
            'form_identifier' => '',
            'name'            => 'email',
            'shortlabel'      => __('Email', 'wp-time-slots-booking-form'),
            'index'           => $field_index++,
            'ftype'           => 'femail',
            'userhelp'        => '',
            'userhelpTooltip' => false,
            'csslayout'       => '',
            'title'           => __('Email', 'wp-time-slots-booking-form'),
            'predefined'      => '',
            'predefinedClick' => false,
            'required'        => true,
            'size'            => 'medium',
            'equalTo'         => '',
            'fBuild'          => new stdClass(),
        );

        // 4. Optional Phone Number Field
        if (!empty($cfg['include_phone'])) {
            $fields[] = array(
                'form_identifier' => '',
                'name'            => 'fieldname3',
                'shortlabel'      => __('Phone', 'wp-time-slots-booking-form'),
                'index'           => $field_index++,
                'ftype'           => 'ftext',
                'userhelp'        => '',
                'userhelpTooltip' => false,
                'csslayout'       => '',
                'title'           => __('Phone Number', 'wp-time-slots-booking-form'),
                'predefined'      => '',
                'predefinedClick' => false,
                'required'        => false,
                'size'            => 'medium',
                'minlength'       => '',
                'maxlength'       => '',
                'equalTo'         => '',
                'fBuild'          => new stdClass(),
            );
        }

        // 5. Optional GDPR / Consent Checkbox
        if (!empty($cfg['include_gdpr'])) {
            $gdpr_url = !empty($cfg['gdpr_url']) ? esc_url_raw($cfg['gdpr_url']) : '';
            $fields[] = array(
                'form_identifier' => '',
                'name'            => 'fieldname4',
                'shortlabel'      => __('Consent', 'wp-time-slots-booking-form'),
                'index'           => $field_index++,
                'ftype'           => 'facceptance',
                'userhelp'        => '',
                'userhelpTooltip' => false,
                'csslayout'       => '',
                'title'           => __('I accept the terms and privacy policy', 'wp-time-slots-booking-form'),
                'value'           => __('I accept', 'wp-time-slots-booking-form'),
                'url'             => $gdpr_url,
                'message'         => '',
                'required'        => true,
                'fBuild'          => new stdClass(),
            );
        }

        $form_template = isset($cfg['form_template']) ? sanitize_text_field($cfg['form_template']) : 'ahb_m4';
        $templates = $this->available_templates();
        if ($form_template !== '' && !isset($templates[$form_template])) {
            $form_template = isset($templates['ahb_m4']) ? 'ahb_m4' : '';
        }

        $form_meta = array(
            array(
                'title'         => '',
                'description'   => '',
                'formlayout'    => 'top_aligned',
                'formtemplate'  => $form_template,
                'evalequations' => 1,
                'autocomplete'  => 1,
            ),
        );

        return array(
            'json'               => wp_json_encode(array($fields, $form_meta)),
            'slots_per_day'      => count($day_slots),
            'working_days_count' => $working_days_count,
        );
    }


    /**
     * Handles Quick Start Wizard form submission: creates/updates calendar,
     * optionally creates a Thank You page, and optionally embeds the shortcode.
     *
     * @return array Summary data for the completion screen.
     */
    private function handle_quickstart_wizard_submission()
    {
        global $wpdb;

        $post = stripslashes_deep($_POST);

        $target_cal_id = isset($post['qw_target_cal']) ? intval($post['qw_target_cal']) : 0;
        $cal_name      = isset($post['qw_cal_name']) ? trim(sanitize_text_field($post['qw_cal_name'])) : '';
        if ($cal_name === '') {
            $cal_name = __('Booking Form', 'wp-time-slots-booking-form');
        }

        $smart = $this->get_wp_smart_defaults();

        $allowed_date_formats = array('mm/dd/yy', 'dd/mm/yy', 'mm.dd.yy', 'dd.mm.yy', 'yy-mm-dd', 'd M, y', 'd MM, y', 'DD, d MM, yy');
        $date_format = (isset($post['qw_date_format']) && in_array($post['qw_date_format'], $allowed_date_formats, true))
            ? $post['qw_date_format']
            : $smart['date_format'];

        $cfg = array(
            'booking_type'    => isset($post['qw_booking_type']) ? sanitize_key($post['qw_booking_type']) : 'appointment_free',
            'working_days'    => isset($post['qw_days']) && is_array($post['qw_days']) ? array_map('intval', $post['qw_days']) : array(1, 2, 3, 4, 5),
            'start_time'      => isset($post['qw_start_time']) ? sanitize_text_field($post['qw_start_time']) : '09:00',
            'end_time'        => isset($post['qw_end_time']) ? sanitize_text_field($post['qw_end_time']) : '17:00',
            'slot_duration'   => isset($post['qw_slot_duration']) ? intval($post['qw_slot_duration']) : 60,
            'break_enabled'   => !empty($post['qw_break_enabled']),
            'break_start'     => isset($post['qw_break_start']) ? sanitize_text_field($post['qw_break_start']) : '13:00',
            'break_end'       => isset($post['qw_break_end']) ? sanitize_text_field($post['qw_break_end']) : '14:00',
            'military_time'   => isset($post['qw_military_time']) ? intval($post['qw_military_time']) : $smart['military_time'],
            'date_format'     => $date_format,
            'first_day'       => isset($post['qw_first_day']) ? intval($post['qw_first_day']) : $smart['first_day'],
            'capacity'        => isset($post['qw_capacity']) ? max(1, intval($post['qw_capacity'])) : 1,
            'max_slots'       => isset($post['qw_max_slots']) ? max(1, intval($post['qw_max_slots'])) : 1,
            'enable_qty'      => !empty($post['qw_enable_qty']),
            'qty_max'         => isset($post['qw_qty_max']) ? intval($post['qw_qty_max']) : 10,
            'qty_label'       => isset($post['qw_qty_label']) ? sanitize_text_field($post['qw_qty_label']) : __('Guests', 'wp-time-slots-booking-form'),
            'enable_pricing'  => !empty($post['qw_enable_pricing']),
            'price'           => isset($post['qw_price']) ? floatval($post['qw_price']) : 0,
            'currency_format' => isset($post['qw_currency_format']) ? sanitize_text_field($post['qw_currency_format']) : '$ {0}',
            'include_name'    => !empty($post['qw_include_name']),
            'include_phone'   => !empty($post['qw_include_phone']),
            'include_gdpr'    => !empty($post['qw_include_gdpr']),
            'gdpr_url'        => isset($post['qw_gdpr_url']) ? esc_url_raw($post['qw_gdpr_url']) : '',
            'form_template'   => isset($post['qw_form_template']) ? sanitize_text_field($post['qw_form_template']) : 'ahb_m4',
        );

        $built = $this->build_quickstart_form_structure($cfg);

        // Emails
        $fallback_email = get_the_author_meta('user_email', get_current_user_id());
        if (empty($fallback_email)) {
            $fallback_email = get_option('admin_email', '');
        }
        $from_email = isset($post['qw_from_email']) ? sanitize_email($post['qw_from_email']) : '';
        if (!is_email($from_email)) {
            $from_email = $fallback_email;
        }
        $dest_raw = isset($post['qw_dest_email']) ? sanitize_text_field($post['qw_dest_email']) : $fallback_email;
        $dest_emails = trim($dest_raw) !== '' ? $dest_raw : $fallback_email;
        $send_user_copy = (!isset($post['qw_send_user_copy']) || $post['qw_send_user_copy'] === 'true') ? 'true' : 'false';

        // Confirmation / Thank You page
        $return_mode = isset($post['qw_return_mode']) ? sanitize_text_field($post['qw_return_mode']) : 'home';
        $return_url  = get_site_url();
        $created_thankyou_url = '';

        if ($return_mode === 'auto_thankyou') {
            $ty_id = wp_insert_post(array(
                'post_title'   => __('Booking Confirmed', 'wp-time-slots-booking-form'),
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_content' => '<p>' . esc_html__('Thank you! Your booking has been received. We have sent a confirmation email with your appointment details.', 'wp-time-slots-booking-form') . '</p>',
            ));
            if ($ty_id && !is_wp_error($ty_id)) {
                $return_url = get_permalink($ty_id);
                $created_thankyou_url = $return_url;
            }
        } else if (strpos($return_mode, 'page_') === 0) {
            $pg_id = intval(substr($return_mode, 5));
            if ($pg_id > 0 && get_permalink($pg_id)) {
                $return_url = get_permalink($pg_id);
            }
        } else if ($return_mode === 'custom' && !empty($post['qw_return_url'])) {
            $return_url = esc_url_raw($post['qw_return_url']);
        }

        $calendar_fields = array(
            'form_name'              => $cal_name,
            'form_structure'         => $built['json'],
            'date_format'            => $date_format,
            'fp_from_email'          => $from_email,
            'fp_destination_emails'  => $dest_emails,
            'fp_return_page'         => $return_url,
            'cu_enable_copy_to_user' => $send_user_copy,
            'cu_user_email_field'    => 'email',
        );

        $cal_id = 0;
        if ($target_cal_id > 0) {
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM " . $wpdb->prefix . $this->table_items . " WHERE id=%d",
                $target_cal_id
            ));
            if ($exists) {
                $wpdb->update(
                    $wpdb->prefix . $this->table_items,
                    $calendar_fields,
                    array('id' => $target_cal_id)
                );
                $cal_id = $target_cal_id;
            }
        }

        if ($cal_id === 0) {
            $cal_id = $this->create_calendar($cal_name, $calendar_fields);
        }

        $this->item = $cal_id;
        $shortcode  = '[' . $this->shorttag . ' id="' . intval($cal_id) . '"]';

        // Publish step
        $publish_mode   = isset($post['qw_publish_mode']) ? sanitize_key($post['qw_publish_mode']) : 'later';
        $publish_status = (isset($post['qw_publish_status']) && $post['qw_publish_status'] === 'publish') ? 'publish' : 'draft';
        $page_title     = isset($post['qw_page_title']) && trim($post['qw_page_title']) !== ''
            ? sanitize_text_field($post['qw_page_title'])
            : $cal_name;
        $existing_page  = isset($post['qw_existing_page']) ? intval($post['qw_existing_page']) : 0;
        $published_url  = '';

        if ($publish_mode === 'new_page') {
            $published_url = $this->publish_on('0', '', '', $shortcode, $page_title, $publish_status);
        } else if ($publish_mode === 'existing_page' && $existing_page > 0) {
            $published_url = $this->publish_on('2', $existing_page, '', $shortcode);
        }

        update_option('cptslotsb_quickstart_completed', '1');

        return array(
            'cal_id'             => intval($cal_id),
            'cal_name'           => $cal_name,
            'shortcode'          => $shortcode,
            'publish_mode'       => $publish_mode,
            'publish_status'     => $publish_status,
            'post_url'           => $published_url,
            'return_url'         => $return_url,
            'thankyou_created'   => ($created_thankyou_url !== ''),
            'slots_per_day'      => intval($built['slots_per_day']),
            'working_days_count' => intval($built['working_days_count']),
            'capacity'           => intval($cfg['capacity']),
            'enable_pricing'     => (bool) $cfg['enable_pricing'],
            'price_display'      => $cfg['enable_pricing'] ? str_replace('{0}', (string) $cfg['price'], $cfg['currency_format']) : __('Free', 'wp-time-slots-booking-form'),
        );
    }


    function print_multiview_format($data)
    {
        // $data[$k]["d"] - date
        // $data[$k]["h1"] - hour
        // $data[$k]["m1"] - minute
        // $data[$k]["info"] - description


        function _js2PhpTime($jsdate){
          if(preg_match('@(\d+)/(\d+)/(\d+)\s+(\d+):(\d+)((am|pm)*)@', $jsdate, $matches)==1){
            if ($matches[6]=="pm")
                if ($matches[4]<12)
                    $matches[4] += 12;
            $ret = mktime($matches[4], $matches[5], 0, $matches[1], $matches[2], $matches[3]);
          }else if(preg_match('@(\d+)/(\d+)/(\d+)@', $jsdate, $matches)==1){
            $ret = mktime(0, 0, 0, $matches[1], $matches[2], $matches[3]);
          }
          return $ret;
        }


        function _php2MySqlTime($phpDate){
            return date("Y-m-d H:i:s", $phpDate);
        }


        function _php2JsTime($phpDate){
            return @date("m/d/Y H:i", $phpDate);
        }


        function _mySql2PhpTime($sqlDate){
            $a1 = explode (" ",$sqlDate);
            $a2 = explode ("-",$a1[0]);
            $a3 = explode (":",$a1[1]);
            $a3[0] = isset($a3[0]) ? intval($a3[0]) : 0;
            $a3[1] = isset($a3[1]) ? intval($a3[1]) : 0;
            $a3[2] = isset($a3[2]) ? intval($a3[2]) : 0;
            $a2[0] = isset($a2[0]) ? intval($a2[0]) : 0;
            $a2[1] = isset($a2[1]) ? intval($a2[1]) : 0;
            $a2[2] = isset($a2[2]) ? intval($a2[2]) : 0;
            $t = mktime( $a3[0], $a3[1], $a3[2], $a2[1], $a2[2], $a2[0] );
            return $t;
        }  

        usort($data, array($this, 'wptsbk_custom_sort') );

        $ret = array();
        $ret['events'] = array();
        $ret["issort"] = true;
        $ret['error'] = null;
        $d1 = _js2PhpTime(sanitize_text_field($_POST["startdate"]));
        $d2 = _js2PhpTime(sanitize_text_field($_POST["enddate"]));
        $d1 = mktime(0, 0, 0,  date("m", $d1), date("d", $d1), date("Y", $d1));
        $d2 = mktime(0, 0, 0, date("m", $d2), date("d", $d2), date("Y", $d2))+24*60*60-1;
        $ret["start"] = _php2JsTime($d1);
        $ret["end"] = _php2JsTime($d2);

        $TIME_SLOT_SIZE = " +30 minutes";

        foreach ($data as $item)
        {
            $datetime = $item["d"]." ".$item["h1"].":".($item["m1"]<10?"0":"").$item["m1"];
            $ev = array(
                $row["id"],
                $item["e"],
                _php2JsTime(_mySql2PhpTime($datetime)),
                _php2JsTime(_mySql2PhpTime( date("Y-m-d H:i",strtotime($datetime.$TIME_SLOT_SIZE)))),
                0, // is  all day event?
                0, // more than one day event
                '',//Recurring event rule,
                '#3CF',
                0,//editable
                '',
                '',//$attends
                $item["info"],
                '',
                1
            );
            $ret['events'][] = $ev;
        }
        echo json_encode($ret);
        exit;
    }


    public function wptsbk_custom_sort($a,$b) {
          return ((($a['d']>$b['d']) ||
                   ($a['d']==$b['d'] && $a['h1']>$b['h1']) ||
                   ($a['d']==$b['d'] && $a['h1']==$b['h1'] && $a['m1']>$b['m1'])) ? 1 : -1);
    }


    function check_current_user_access($calid = '')
    {
        if ( current_user_can('manage_options') ) {
            return true;
        }

        $calid = intval($calid);
        if ($calid <= 0) {
            return false;
        }

        $current_user = wp_get_current_user();
        if ( empty($current_user->ID) ) {
            return false;
        }

        $saved_id = $this->item;
        $this->setId($calid);
        $raw_access = $this->get_option("cp_user_access", "");
        $allowed_users = (is_string($raw_access) && $raw_access !== '')
            ? @unserialize($raw_access, array('allowed_classes' => false))
            : array();
        $this->setId($saved_id);

        return is_array($allowed_users) && in_array(intval($current_user->ID), array_map('intval', $allowed_users), true);
    }


    function check_current_user_settings_access($calid = '')
    {
        if ( current_user_can('manage_options') ) {
            return true;
        }

        $calid = intval($calid);
        if ( $calid <= 0 || ! $this->check_current_user_access($calid) ) {
            return false;
        }

        $saved_id = $this->item;
        $this->setId($calid);
        $can_edit_settings = ( $this->get_option('cp_user_access_settings', '') === 'true' );
        $this->setId($saved_id);

        return $can_edit_settings;
    }
    

    function data_management() {
        global $wpdb;

        load_plugin_textdomain( 'wp-time-slots-booking-form', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );

        add_action( 'wp_ajax_cptslotsb_toggle_ai_reply', array( $this, 'handle_toggle_ai_reply_ajax' ) );
        add_action( 'wp_ajax_cptslotsb_generate_ai_reply', array( $this, 'handle_generate_ai_reply_ajax' ) );
        add_action( 'wp_ajax_cptslotsb_send_reply', array( $this, 'handle_send_reply_ajax' ) );

        if ( is_admin() && get_option( 'cptslotsb_legacy_ical_purged', '' ) === '' ) {
            $this->purge_legacy_public_ical_files();
            update_option( 'cptslotsb_legacy_ical_purged', '1' );
        }      

        if(!empty($_REQUEST['cp_slots_action']) && ($_REQUEST['cp_slots_action'] == 'get_slots' || $_REQUEST['cp_slots_action'] == 'mv') && isset($_SERVER['REQUEST_METHOD']) && 'POST' == $_SERVER['REQUEST_METHOD'])            
        {
            $formid = !empty($_REQUEST['formid']) ? intval( $_REQUEST['formid']) : 0;
            $field = (!empty($_REQUEST['formfield'])?sanitize_key($_REQUEST['formfield']):'');

            $myrows = $wpdb->get_results( $wpdb->prepare("SELECT posted_data,notifyto,data FROM ".$wpdb->prefix.$this->table_messages." where formid=%d", $formid) );
            $tmp2 = array();
            for ($i=0; $i < count($myrows); $i++)
            {
                $data = @unserialize($myrows[$i]->posted_data, array('allowed_classes' => false));
                if (is_array($data) && isset($data["apps"]) && is_array($data["apps"]))
                  for($k=0; $k<count($data["apps"]); $k++)
                    if ( (!isset($data["apps"][$k]["cancelled"]) || $data["apps"][$k]["cancelled"] == '') &&
                        ( !isset($data["apps"][$k]["field"]) || @$data["apps"][$k]["field"] == $field || $field == '')
                        )
                    {
                        $slot = $data["apps"][$k]["slot"];
                        $tmp2[] = array("d"=>$data["apps"][$k]["date"] ,"h1"=>intval(substr($slot,0,2)),"m1"=>intval(substr($slot,3,2)),"quantity1"=>$data["apps"][$k]["quantity1"],"quantity2"=>$data["apps"][$k]["quantity2"],"quantity3"=>@$data["apps"][$k]["quantity3"],"quantity4"=>@$data["apps"][$k]["quantity4"],"quantity5"=>@$data["apps"][$k]["quantity5"]);
                        if ($_REQUEST['cp_slots_action'] == 'mv')
                        {
                            $tmp2[count($tmp2)-1]["info"] = $this->sanitize($myrows[$i]->data);
                            $tmp2[count($tmp2)-1]["e"] = $this->sanitize($myrows[$i]->notifyto);
                        }
                    }
            }
            if ($_REQUEST['cp_slots_action'] == 'mv')
            {
                if (is_admin() && $this->check_current_user_access(intval($formid)))
                    $this->print_multiview_format($tmp2);
                else                  
                    echo 'Authentication required';
            }
            else
                echo json_encode($tmp2); //{type:"all",d:"",h1:8,m1:0,h2:17,m2:0}
		    exit;
        }

    	if( isset( $_REQUEST[ 'cp_cptslotsb_resources' ] ) )
    	{
    		if( $_REQUEST[ 'cp_cptslotsb_resources' ] == 'admin' )
    		{
    			require_once dirname( __FILE__ ).'/js/fbuilder-loader-admin.php';
    		}
            else if( $_REQUEST[ 'cp_cptslotsb_resources' ] == 'css' )
    		{
                $former_CSS_feature = get_option('CP_WPTSLOTSBK_CSS', '');
                if ($former_CSS_feature != '' && $former_CSS_feature != $this->old_css_placeholder)
                {                    
                    // Note: Temporary keep this for existing websites with custom styles added this way.
                    //       Warning for current users added in the admin interface.
    			    $custom_styles = base64_decode(get_option('CP_WPTSLOTSBK_CSS', ''));
                    header("Content-type: text/css");
                    echo $this->clean_sanitize($custom_styles);
                }
    		}
    		else
    		{
    			require_once dirname( __FILE__ ).'/js/fbuilder-loader-public.php';
    		}
    		exit;
    	}

        $this->check_reports();

        if ($this->get_param($this->prefix.'_captcha') == 'captcha' )
        {
            @include_once dirname( __FILE__ ) . '/captcha/captcha.php';
            exit;
        }


        if ($this->get_param($this->prefix.'_csv') && is_admin() && $this->check_current_user_access(intval($this->get_param("cal"))))
        {
            $this->export_csv();
            return;
        }

        
        if (($this->get_param($this->prefix.'_csv2') || $this->get_param($this->prefix.'_csv3')) && is_admin() && $this->check_current_user_access(intval($this->get_param("cal"))))
        {
            $this->export_csv_schedule(array());
            return;
        }
        

        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && $this->get_param($this->prefix.'_post_options') && is_admin() )
        {
            $cal_id  = intval($this->get_param("cal"));
            $post_id = isset($_POST[$this->prefix.'_id']) ? intval($_POST[$this->prefix.'_id']) : $cal_id;

            if ($cal_id <= 0 || $cal_id !== $post_id || !$this->check_current_user_settings_access($cal_id)) {
                wp_die( esc_html__( 'Direct access not allowed.', 'wp-time-slots-booking-form' ), 403 );
            }

            $this->save_options($cal_id);
            return;
        }


        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['CP_WPTSLOTSBK_post_edition'] ) && current_user_can('manage_options') && is_admin() )
        {
            $this->save_edition();
            return;
        }


    	if ( 'POST' != $_SERVER['REQUEST_METHOD'] || ! isset( $_POST[$this->prefix.'_pform_process'] ) )
    	    if ( 'GET' != $_SERVER['REQUEST_METHOD'] || !isset( $_GET['hdcaptcha_'.$this->prefix.'_post'] ) )
    		    return;

        if ($this->get_param($this->prefix.'_id')) $this->item = intval($this->get_param($this->prefix.'_id'));

        $sequence = '';
        if ( isset( $_GET['ps'] ) ) {
            $sequence = sanitize_key( $_GET['ps'] );
        } elseif ( isset( $_POST['cp_pform_psequence'] ) ) {
            $sequence = sanitize_key( $_POST['cp_pform_psequence'] );
        }

        $is_real_post                = ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST[ $this->prefix . '_pform_process' ] ) );
        $is_authorized_admin_booking = ( is_admin() && ( ! function_exists( 'wp_doing_ajax' ) || ! wp_doing_ajax() ) && is_user_logged_in() && $this->check_current_user_access( $this->item ) );
        $captcha_enabled             = ( ! $is_authorized_admin_booking && $this->get_option('cv_enable_captcha', CP_TSLOTSBOOK_DEFAULT_cv_enable_captcha) != 'false' && $this->get_option('cv_enable_captcha', CP_TSLOTSBOOK_DEFAULT_cv_enable_captcha) != false );
        $cookieless_captcha          = ( class_exists( 'CP_TimeSlotsBooking_GDPR' ) && CP_TimeSlotsBooking_GDPR::get_setting( 'captcha_cookieless', '1' ) === '1' );
        $use_cookieless              = $cookieless_captcha;

        $captcha_valid        = true;
        $validated_ctoken     = '';
        $validated_cookie_key = '';

        if ( $captcha_enabled ) {
            $submitted_code = strtolower( trim( (string) $this->get_param( 'hdcaptcha_' . $this->prefix . '_post' ) ) );
            $captcha_valid  = false;

            if ( $use_cookieless ) {
                $raw_ctoken = $is_real_post
                    ? ( isset( $_POST['cptslotsb_ctoken'] ) ? wp_unslash( $_POST['cptslotsb_ctoken'] ) : '' )
                    : ( isset( $_GET['cptslotsb_ctoken'] ) ? wp_unslash( $_GET['cptslotsb_ctoken'] ) : '' );
                $ctoken = sanitize_text_field( (string) $raw_ctoken );

                if ( $submitted_code !== '' && preg_match( '/^[a-f0-9]{16,32}$/', $ctoken ) ) {
                    $stored_hash = get_transient( 'wpts_cap_' . $ctoken );
                    if ( is_string( $stored_hash ) && $stored_hash !== '' && hash_equals( $stored_hash, wp_hash( $submitted_code ) ) ) {
                        $captcha_valid    = true;
                        $validated_ctoken = $ctoken;
                    } else {
                        // Invalidate token immediately on failed guess
                        delete_transient( 'wpts_cap_' . $ctoken );
                    }
                }
            } else {
                if ( function_exists( 'session_start' ) && session_status() === PHP_SESSION_NONE ) {
                    @session_start();
                }
                $session_code   = isset( $_SESSION['rand_code' . $sequence] ) ? strtolower( (string) $_SESSION['rand_code' . $sequence] ) : '';
                $cookie_val     = isset( $_COOKIE['rand_code' . $sequence] ) ? sanitize_key( wp_unslash( $_COOKIE['rand_code' . $sequence] ) ) : '';
                $transient_code = ( $cookie_val !== '' ) ? strtolower( (string) get_transient( 'cpeople-captcha-' . $cookie_val ) ) : '';

                $session_match   = ( $submitted_code !== '' && $session_code !== '' && hash_equals( $session_code, $submitted_code ) );
                $transient_match = ( $submitted_code !== '' && $transient_code !== '' && hash_equals( $transient_code, $submitted_code ) );

                if ( $session_match || $transient_match ) {
                    $captcha_valid        = true;
                    $validated_cookie_key = $cookie_val;
                } else {
                    if ( isset( $_SESSION['rand_code' . $sequence] ) ) {
                        unset( $_SESSION['rand_code' . $sequence] );
                    }
                    if ( $cookie_val !== '' ) {
                        delete_transient( 'cpeople-captcha-' . $cookie_val );
                    }
                }
            }
        }

        if ( ! apply_filters( 'cptslotsb_valid_submission', true ) || ! $captcha_valid ) {
            echo 'captchafailed';
            exit;
        }
        
        // if this isn't the real post (it was the captcha verification) then echo ok and exit
        if ( ! $is_real_post )
        {
            echo 'ok';
            exit;
        }

        // Consume CAPTCHA immediately on real POST so it cannot be reused
        if ( $captcha_enabled ) {
            if ( $use_cookieless ) {
                if ( $validated_ctoken !== '' ) {
                    delete_transient( 'wpts_cap_' . $validated_ctoken );
                }
            } else {
                if ( isset( $_SESSION['rand_code' . $sequence] ) ) {
                    unset( $_SESSION['rand_code' . $sequence] );
                }
                if ( $validated_cookie_key !== '' ) {
                    delete_transient( 'cpeople-captcha-' . $validated_cookie_key );
                    setcookie( 'rand_code' . $sequence, '', time() - 3600, '/', '', is_ssl(), true );
                }
            }
        }

        $my_POST = stripslashes_deep($_POST);

        // get form info
        //---------------------------
        require_once(ABSPATH . "wp-admin" . '/includes/file.php');
        $form_data = json_decode($this->cleanJSON($this->get_option('form_structure', CP_TSLOTSBOOK_DEFAULT_form_structure)));
        $fields = array();

        $apps = $this->extract_appointments($form_data[0], $my_POST, $sequence);
        $price = $this->extract_total_price ($apps);

        $apptext = $this->get_appointments_text ($apps, '', $form_data[0]);
        $excluded_items = array();

        foreach ($form_data[0] as $item)
            if ($item->ftype != 'fslots')
            {
                $fields[$item->name] = $item->title;
                if ($item->ftype == 'fPhone') // join fields for phone fields
                {
                    $my_POST[$item->name.$sequence] = '';
                    for($i=0; $i<=substr_count($item->dformat," "); $i++)
                    {
                        $my_POST[$item->name.$sequence] .= ($my_POST[$item->name.$sequence."_".$i]!=''?($i==0?'':'-').sanitize_text_field($my_POST[$item->name.$sequence."_".$i]):'');
                        unset($my_POST[$item->name.$sequence."_".$i]);
                    }
                }
            }
            else
            {
                $fields[$item->name] = $item->title;
                $_POST[$item->name.$sequence] = $this->get_appointments_text ($apps, $item->name, $form_data[0]);
                $excluded_items[] = $item->name;
            }

        // grab posted data
        //---------------------------
        $buffer = __('Appointments','wp-time-slots-booking-form').":\n".$apptext."\n";
        $params = array();
        $params["final_price"] = $price;
        $params["final_price_short"] = number_format($price,0);
        $params["apps"] = $apps;
        foreach ($apps as $appitem) 
        {   
           $params["app_status_".$appitem["id"]] = $appitem["cancelled"];
           $params["app_price_".$appitem["id"]] = floatval($appitem["price"])+floatval($appitem["services_totalprice"]);
           $params["app_date_".$appitem["id"]] = $this->format_date($appitem["date"]);
           $params["app_slot_".$appitem["id"]] = $this->format12hours($appitem["slot"], !$appitem["military"]);
           $params["app_datetime_".$appitem["id"]] = $this->format_date($appitem["date"]). " ". $this->format12hours($appitem["slot"], !$appitem["military"]);    
           $params["app_quantity1_".$appitem["id"]] = $appitem["quantity1"];
           $params["app_quantity2_".$appitem["id"]] = $appitem["quantity2"];
           $params["app_quantity3_".$appitem["id"]] = $appitem["quantity3"];
           $params["app_quantity4_".$appitem["id"]] = $appitem["quantity4"];
           $params["app_quantity5_".$appitem["id"]] = $appitem["quantity5"];
        }        
        $params["formid"] = $this->item;
        $params["formname"] = $this->get_option('form_name');
        $params["referrer"] = sanitize_text_field($my_POST["refpage".$sequence]);
        foreach ($my_POST as $item => $value)
            if (isset($fields[str_replace($sequence,'',$item)]))
            {
                if (is_array($value))
                {
                    for ($iv=0; $iv<count($value); $iv++)
                        $value[$iv] = str_replace(CP_TSLOTSBOOK_REP_ARR, "@", $value[$iv]);
                }
                else
                    $value = str_replace(CP_TSLOTSBOOK_REP_ARR, "@", $value);
                if (!in_array(str_replace($sequence,'',$item), $excluded_items))
                    $buffer .= $fields[str_replace($sequence,'',$item)] . ": ". $this->filter_allowed_tags(is_array($value)?(implode(", ",$value)):($value)) . "\n\n";
                $params[str_replace($sequence,'',$item)] = $this->filter_allowed_tags($value);
            }

        foreach ($_FILES as $item => $value)
        {
            $item = str_replace( $sequence,'',$item );
	    	if ( isset( $fields[ $item ] ) )
            {
	    		$files_names_arr = array();
	    		$files_links_arr = array();
	    		$files_urls_arr  = array();
	    		for( $f = 0; $f < count( $value[ 'name' ] ); $f++ )
	    		{
	    			if( !empty( $value[ 'name' ][ $f ] ) )
	    			{
	    				$uploaded_file = array(
	    					'name' 		=> $value[ 'name' ][ $f ],
	    					'type' 		=> $value[ 'type' ][ $f ],
	    					'tmp_name' 	=> $value[ 'tmp_name' ][ $f ],
	    					'error' 	=> $value[ 'error' ][ $f ],
	    					'size' 		=> $value[ 'size' ][ $f ],
	    				);
	    				$movefile = wp_handle_upload( $uploaded_file, array( 'test_form' => false ) );
	    				if ( empty( $movefile[ 'error' ] ) )
	    				{
	    					$files_links_arr[] = $params[ $item."_link" ][ $f ] = $movefile["file"];
	    					$files_urls_arr[]  = $params[ $item."_url" ][ $f ] = $movefile["url"];
	    					$files_names_arr[] = $uploaded_file[ 'name' ];

						    /**
						     * Action called when the file is uploaded, the file's data is passed as parameter
						     */
						    do_action( 'cptslotsb_file_uploaded', $movefile );
	    				} 
	    			}
	    		}
	    		$joinned_files_names = implode( ", ", $files_names_arr );
	    		$buffer .= $fields[ $item ] . ": ". $joinned_files_names . "\n\n";
	    		$params[ $item ] = $joinned_files_names;
	    		//$params[ $item."_links"] = implode( ",",  $files_links_arr );
	    		//$params[ $item."_urls"] = implode( ",",  $files_urls_arr );
	    	}
	    }

        $buffer_A = $buffer;

	    /**
	     * Action called before insert the data into database.
	     * To the function is passed an array with submitted data.
	     */
	    do_action_ref_array( 'cptslotsb_process_data_before_insert', array(&$params) );

        // insert into database
        //---------------------------
        $current_user = wp_get_current_user();
        $this->add_field_verify($wpdb->prefix.$this->table_messages, "whoadded");              
        $wpdb->query("ALTER TABLE ".$wpdb->prefix.$this->table_messages." CHANGE `ipaddr` `ipaddr` VARCHAR(250)");
        
        $to = $this->get_option('cu_user_email_field', CP_TSLOTSBOOK_DEFAULT_cu_user_email_field);
        $rows_affected = $wpdb->insert( $wpdb->prefix.$this->table_messages, array( 'formid' => $this->item,
                                                                                    'time' => current_time('mysql'),
                                                                                    'ipaddr' => ( CP_TSLOTSBOOK_DEFAULT_track_IP && class_exists( 'CP_TimeSlotsBooking_GDPR' )
                                                                                        ? CP_TimeSlotsBooking_GDPR::get_processed_ip()
                                                                                        : ( CP_TSLOTSBOOK_DEFAULT_track_IP ? $_SERVER['REMOTE_ADDR'] : '' ) ),
                                                                                    'notifyto' => sanitize_email((@$my_POST[$to.$sequence]?$my_POST[$to.$sequence]:'')),
                                                                                    'posted_data' => serialize($params),
                                                                                    'data' =>$buffer_A,
                                                                                    'whoadded' => "".$current_user->ID
                                                                                   ) );
        if (!$rows_affected)
        {
            echo 'Error saving data! Please try again.';
            exit;
        }

        $myrows = $wpdb->get_results( "SELECT MAX(id) as max_id FROM ".$wpdb->prefix.$this->table_messages );
        $item_number = $myrows[0]->max_id;

	    // Call action for data processing
	    //---------------------------------
	    $params[ 'itemnumber' ] = $item_number;

	    /**
	     * Action called after inserted the data into database.
	     * To the function is passed an array with submitted data.
	     */
	    do_action_ref_array( 'cptslotsb_process_data',  array(&$params) );

        $wpdb->update( $wpdb->prefix.$this->table_messages,
                       array( 'posted_data' => serialize($params) ),
                       array ( 'id' => $item_number),
                       array( '%s' ),
	                   array( '%d' )
                       );

        $this->ready_to_go_reservation($item_number, "", $params);
        $_SESSION[ 'cp_cff_form_data' ] = $item_number;

        if ( $is_authorized_admin_booking )
            return;

        /**
		 * Filters applied to decide if the website should be redirected to the thank you page after submit the form,
		 * pass a boolean as parameter and returns a boolean
		 */
		$redirect = true;
        $redirect = apply_filters( 'cptslotsb_redirect', $redirect );

        if( $redirect )
        {
            $redirect_url = esc_url_raw( $this->replace_tags( $this->translate_permalink( $this->get_option( 'fp_return_page', CP_TSLOTSBOOK_DEFAULT_fp_return_page ) ), $params ) );
            if ( $redirect_url === '' ) {
                $redirect_url = home_url( '/' );
            }
            wp_redirect( $redirect_url );
            exit();
        }
    }

    
    public function replace_tags ($message, $params)
    {
        if (is_array($message))
            $message = implode("",$message);
        $message = str_replace('<'.'%', '%', $message);
        $message = str_replace('%'.'>', '%', $message);        
        foreach ($params as $item => $value)
        {
            $message = str_replace('%'.$item.'%',(is_array($value)?($this->recursive_implode(", ",$value)):($value)),$message);                                                 
        }
        for ($i=0;$i<500;$i++)
        {
            $message = str_replace('<'.'%fieldname'.$i.'%'.'>',"",$message);
            $message = str_replace('%fieldname'.$i.'%',"",$message);
        }
        return $message;
    }


    public function extract_appointments($form,$data,$sequence)
    {
        $apps = array();
        $subid = 0;
        foreach($form as $field)
            if ($field->ftype == 'fslots' && @$data[$field->name.$sequence] != '')
            {
                $apps_text = explode(';',$data[$field->name.$sequence]);
                foreach($apps_text as $app_item_text)
                {
                    $item_split = explode(' ',$app_item_text);
                    $quantity1 = intval($item_split[2]);
                    $quantity2 = intval($item_split[3]);
                    $quantity3 = intval($item_split[4]);
                    $quantity4 = intval($item_split[5]);
                    $quantity5 = intval($item_split[6]);
                    $subid++;
                    $server_side_price = $this->get_slot_price($field,
                                                               $item_split[0] , $item_split[1], intval($item_split[8]),
                                                               $quantity1, $quantity2, $quantity3, $quantity4, $quantity5, count($apps_text)); 
                    $apps[] = array (
                                     'id' => $subid,
                                     'cancelled' => $this->get_option('defaultstatus', ''),
                                     'baseprice' => floatval($server_side_price),
                                     'price' => floatval($server_side_price),
                                     'date' => sanitize_text_field($item_split[0]),
                                     'slot' => sanitize_text_field($item_split[1]),
                                     'quantity1' => $quantity1,
                                     'quantity2' => $quantity2,
                                     'quantity3' => $quantity3,
                                     'quantity4' => $quantity4,
                                     'quantity5' => $quantity5,
                                     'military' => (property_exists($field, 'militaryTime') ? $field->militaryTime : ''),
                                     'field' => $field->name,
                                     'services_totalprice' => 0// floatval(@$data[$field->name.$sequence."_services"])
                                     );
                }
            }
        return $apps;
    }
    
    
    function get_slot_price ($field, $date, $time, $priceindex, $quantity1, $quantity2, $quantity3, $quantity4, $quantity5, $totalslots)
    {   
        $totalslots--;    
        return floatval($field->prices[$priceindex]->price1[$totalslots])*intval($quantity1) + 
               ( property_exists( $field->prices[$priceindex], 'price2') ? floatval($field->prices[$priceindex]->price2[$totalslots])*intval($quantity2) : 0 ) +
               ( property_exists( $field->prices[$priceindex], 'price3') ? floatval($field->prices[$priceindex]->price3[$totalslots])*intval($quantity3) : 0 ) +
               ( property_exists( $field->prices[$priceindex], 'price4') ? floatval($field->prices[$priceindex]->price4[$totalslots])*intval($quantity4) : 0 ) +
               ( property_exists( $field->prices[$priceindex], 'price5') ? floatval($field->prices[$priceindex]->price5[$totalslots])*intval($quantity5) : 0 );
        exit;
    }


    function extract_total_price($apps)
    {
        $userfields = array();
        $price = 0;                
        foreach($apps as $app)
            if (!in_array($app["field"], $userfields))
            {
                $price += floatval($app["price"]);
                $userfields[] = $app["field"];               
            }       
        if (isset($apps[0]) && floatval($apps[0]["services_totalprice"]))
            $price += floatval($apps[0]["services_totalprice"]);       
        return number_format($price,2,'.','');
    }


    public function get_appointments_text($apps, $itemname = '', $formdata = array())
    {
        $text = '';
        foreach($apps as $app)
            if ($itemname == '' || $itemname == $app["field"])        
            {
                $slot = $app["slot"];
                if (@$app["military"] == 0)            
                { 
                    $times[0] = explode(":",$slot);              
                    $slot = ($times[0][0]>12?$times[0][0]-12:$times[0][0]).":".$times[0][1].' '.($times[0][0]>=12?'PM':'AM');                       
                }
                $text .= " - ".$this->format_date($app["date"])." ".$slot.
				    ($app["quantity1"] + $app["quantity2"] + $app["quantity3"] + $app["quantity4"] + $app["quantity5"] > 1 || $app["quantity1"] == 0 ? 
				      " (".(
                      $this->getQuantityLabel("quantity1",$app["field"],$formdata).$app["quantity1"]
                      .($app["quantity2"] || $app["quantity3"] || $app["quantity4"] || $app["quantity5"]?', '.$this->getQuantityLabel("quantity2",$app["field"],$formdata).$app["quantity2"]:'')
                      .($app["quantity3"] || $app["quantity4"] || $app["quantity5"]?', '.$this->getQuantityLabel("quantity3",$app["field"],$formdata).$app["quantity3"]:'')
                      .($app["quantity4"] || $app["quantity5"]?', '.$this->getQuantityLabel("quantity4",$app["field"],$formdata).$app["quantity4"]:'')
                      .($app["quantity5"]?', '.$this->getQuantityLabel("quantity5",$app["field"],$formdata).$app["quantity5"]:'')
                      ).")\n"
					  :
					  "\n");
            }
        return $text;
    }
    
    
    public function getQuantityLabel ($quantity, $field, $form)
    {
        foreach ($form as $item)
            if ($item->ftype == 'fslots' && $item->name == $field)
            {
                $labelfield = str_replace('quantity','label',$quantity);
                return ($item->$labelfield != '' ? $item->$labelfield.': ' : '');
            }
        return '';
    }
    

    function format12hours($time, $is_non_military)
    {
        if ($is_non_military)
        {
            $times = explode(":",$time);
            $time = ($times[0]>12?$times[0]-12:$times[0]).":".$times[1].' '.($times[0]>=12?'PM':'AM');
        }
        return $time;
    }    


    function format_date($date)
    {
        $format = $this->get_option('date_format', 'mm/dd/yy');
        if (!$format) $format = 'mm/dd/yy';
        $format = str_replace('mm', 'm', $format);
        $format = str_replace('dd', 'd', $format);
        $format = str_replace('yy', 'Y', $format);
        $format = str_replace('DD', 'K', $format);
        $format = str_replace('MM', 'Q', $format);
        
        $dconv = date($format, strtotime($date));
        
        $dconv = str_replace('K', ucfirst (__(date('l', strtotime($date)),'wp-time-slots-booking-form')), $dconv);
        $dconv = str_replace('Q', ucfirst (__(date('F', strtotime($date)),'wp-time-slots-booking-form')), $dconv);
        
        return $dconv;
    }


    function ready_to_go_reservation($itemnumber, $payer_email = "", $params = array(), $resendonly = false )
    {

        global $wpdb;

        $myrows = $wpdb->get_results( $wpdb->prepare("SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE id=%d", $itemnumber) );
        if ( empty( $myrows ) )
            return;

        if (!count($params))
            $params = @unserialize($myrows[0]->posted_data, array('allowed_classes' => false));
        if ( ! is_array( $params ) )
            $params = array();
        if ( empty( $params['itemnumber'] ) )
            $params['itemnumber'] = intval( $itemnumber );
        
        $mycalendarrows = $wpdb->get_results( $wpdb->prepare('SELECT * FROM '.$wpdb->prefix.$this->table_items.' WHERE `id`=%d', $myrows[0]->formid) );

        $this->item = $myrows[0]->formid;

        $buffer_A = $myrows[0]->data;
        $buffer = $buffer_A;

        if ('true' == $this->get_option('fp_inc_additional_info', CP_TSLOTSBOOK_DEFAULT_fp_inc_additional_info))
        {
            $buffer .="ADDITIONAL INFORMATION\n"
                  ."*********************************\n";

            $basic_data = '';
            if ( ! empty( $myrows[0]->ipaddr ) ) {
                $basic_data .= "IP: " . $myrows[0]->ipaddr . "\n";
            }
            $basic_data .= "Server Time: " . date( "Y-m-d H:i:s" ) . "\n";

		    /**
		     *	Includes additional information to the email's message,
		     *  are passed two parameters: the basic information, and the IP address
		     */
		    $basic_data = apply_filters( 'cptslotsb_additional_information',  $basic_data, $myrows[0]->ipaddr );
		    $params["additional"] = $basic_data;
		    $buffer .= $basic_data;
        }

        // 1- Send email
        //---------------------------
        $attachments = array();

        $message = str_replace('<'.'%', '%', $this->get_option('fp_message', CP_TSLOTSBOOK_DEFAULT_fp_message));
        $message = str_replace('%'.'>', '%', $message);
        $subject = str_replace('<'.'%', '%', $this->get_option('fp_subject', CP_TSLOTSBOOK_DEFAULT_fp_subject));
        $subject = str_replace('%'.'>', '%', $subject);

        if ('html' == $this->get_option('fp_emailformat', CP_TSLOTSBOOK_DEFAULT_email_format))
            $message = str_replace('%INFO%',str_replace("\n","<br />",str_replace('<','&lt;',$buffer)),$message);
        else
            $message = str_replace('%INFO%',$buffer,$message);
        $subject = $this->get_option('fp_subject', CP_TSLOTSBOOK_DEFAULT_fp_subject);

        // if authorized admin booking and emails not requested, end function here (before generating attachments)
        $is_authorized_admin_ctx = ( is_admin() && ( ! function_exists( 'wp_doing_ajax' ) || ! wp_doing_ajax() ) && is_user_logged_in() && $this->check_current_user_access( $this->item ) );
        if ( $is_authorized_admin_ctx && ! isset( $_POST["sendemails_admin"] ) && ! $resendonly )
            return;

        /**
		 *	Attach or modify attached files,
		 *  Example for adding ical or PDF attachments
		 */
		$attachments = apply_filters( 'cptslotsb_email_attachments',  $attachments, $params, $this->item);
        if ( ! is_array( $attachments ) ) {
            $attachments = array();
        }

        $tmp_dir = untrailingslashit( wp_normalize_path( get_temp_dir() ) );

        try {
            $params["apps"] = $this->get_appointments_text($params["apps"]);
            foreach ($params as $item => $value)
            {
                $message = str_replace('%'.$item.'%',(is_array($value)?(implode(", ",$value)):($value)),$message);
                $subject = str_replace('%'.$item.'%',(is_array($value)?(implode(", ",$value)):($value)),$subject);
                if (strpos($item,"_link") && is_array($value))
                {
                    foreach ($value as $filevalue)
                        $attachments[] = $filevalue;
                }
            }

            $message = str_replace('%itemnumber%',$itemnumber,$message);
            $subject = str_replace('%itemnumber%',$itemnumber,$subject);

            if (!defined('CP_TSLOTSBOOK_DEFAULT_fp_from_email'))
            {
               define('CP_TSLOTSBOOK_DEFAULT_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) );
               define('CP_TSLOTSBOOK_DEFAULT_fp_destination_emails', CP_TSLOTSBOOK_DEFAULT_fp_from_email);            
            }

            $from = $this->get_option('fp_from_email', @CP_TSLOTSBOOK_DEFAULT_fp_from_email);
            $to = explode(",",$this->get_option('fp_destination_emails', @CP_TSLOTSBOOK_DEFAULT_fp_destination_emails));
            if ('html' == $this->get_option('fp_emailformat', CP_TSLOTSBOOK_DEFAULT_email_format)) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";

            $replyto = $myrows[0]->notifyto;
            if ($this->get_option('fp_emailfrommethod', "fixed") == "customer")
                $from_1 = $replyto;
            else
                $from_1 = $from;

            if ($this->get_option('fp_emailtomethod', "fixed") == 'customer')
            {
                $text_addr = $params[$this->get_option('fp_destination_emails_field', "fixed")];
                if (is_array($text_addr))
                    $text_addr = implode(", ",$text_addr);
                $pattern = '/[a-zA-Z0-9_\.\+-]+@[A-Za-z0-9_-]+\.([A-Za-z0-9_-][A-Za-z0-9_]+)/'; //regex for pattern of e-mail address
                preg_match_all($pattern, $text_addr, $matches);
                if (count($matches[0]) > 0)
                    $to = $matches[0];
            }
            $to = array_unique ($to);

            for ($i=0;$i<500;$i++)
            {
                $subject = str_replace('%fieldname'.$i.'%',"",$subject);
                $message = str_replace('%fieldname'.$i.'%',"",$message);
            }

            foreach ($to as $item)
                if (trim($item) != '')
                {
                    if (!strpos($from_1,">"))
                        $from_1 = '"'.$from_1.'" <'.$from_1.'>';
                    wp_mail(trim($item), $subject, $message,
                        "From: ".$from_1."\r\n".
                        ($replyto!=''?"Reply-To: ".$replyto."\r\n":'').
                        $content_type.
                        "X-Mailer: PHP/" . phpversion(), $attachments);
                }

            if ($mycalendarrows[0]->rep_days == 0 && $mycalendarrows[0]->rep_enable == 'yes')
            {
                $this->check_reports(true);
            }

            // 2- Send copy to user
            //---------------------------
            $to = $this->get_option('cu_user_email_field', CP_TSLOTSBOOK_DEFAULT_cu_user_email_field);
            $_POST[$to] = $myrows[0]->notifyto;
            if ((trim($_POST[$to]) != '' || $payer_email != '') && 'true' == $this->get_option('cu_enable_copy_to_user', CP_TSLOTSBOOK_DEFAULT_cu_enable_copy_to_user))
            {
                $message = str_replace('<'.'%', '%', $this->get_option('cu_message', CP_TSLOTSBOOK_DEFAULT_cu_message));
                $message = str_replace('%'.'>', '%', $message);

                $subject = str_replace('<'.'%', '%', $this->get_option('cu_subject', CP_TSLOTSBOOK_DEFAULT_cu_subject));
                $subject = str_replace('%'.'>', '%', $subject);
                if ('html' == $this->get_option('cu_emailformat', CP_TSLOTSBOOK_DEFAULT_email_format))
                    $message = str_replace('%INFO%',str_replace("\n","<br />",str_replace('<','&lt;',$buffer_A)).'</pre>',$message);
                else
                    $message = str_replace('%INFO%',$buffer_A,$message);

                foreach ($params as $item => $value)
                {
                    $message = str_replace('%'.$item.'%',(is_array($value)?(implode(", ",$value)):($value)),$message);
                    $subject = str_replace('%'.$item.'%',(is_array($value)?(implode(", ",$value)):($value)),$subject);
                }

                $message = str_replace('%itemnumber%',$itemnumber,$message);
                $subject = str_replace('%itemnumber%',$itemnumber,$subject);

                for ($i=0;$i<500;$i++)
                {
                    $subject = str_replace('%fieldname'.$i.'%',"",$subject);
                    $message = str_replace('%fieldname'.$i.'%',"",$message);
                }

                if (!strpos($from,">"))
                    $from = '"'.$from.'" <'.$from.'>';
                if ('html' == $this->get_option('cu_emailformat', CP_TSLOTSBOOK_DEFAULT_email_format)) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";
                if ($_POST[$to] != '')
                    wp_mail(sanitize_email(trim($_POST[$to])), $subject, $message,
                            "From: ".$from."\r\n".
                            $content_type.
                            "X-Mailer: PHP/" . phpversion(), $attachments);
                if ($_POST[$to] != $payer_email && $payer_email != '')
                    wp_mail(sanitize_email(trim($payer_email)), $subject, $message,
                            "From: ".$from."\r\n".
                            $content_type.
                            "X-Mailer: PHP/" . phpversion(), $attachments);
            }
        } finally {
            foreach ( $attachments as $item ) {
                if ( is_string( $item ) &&
                     strtolower( pathinfo( $item, PATHINFO_EXTENSION ) ) === 'ics' &&
                     untrailingslashit( wp_normalize_path( dirname( $item ) ) ) === $tmp_dir ) {
                    wp_delete_file( $item );
                }
            }
        }

    }


    /**
     * Remove legacy publicly-stored iCal attachments from wp-content/uploads
     * (Appointment_<id>_<counter>_admin.ics / _c.ics / .ics) and stale orphaned
     * temporary iCal files from the system temp directory.
     *
     * @return int Number of deleted files.
     */
    public function purge_legacy_public_ical_files() {
        $deleted = 0;

        // 1. Purge legacy predictable .ics files in public uploads directories
        $upload_dirs = array();
        $uploads     = wp_upload_dir();
        if ( ! empty( $uploads['basedir'] ) ) {
            $upload_dirs[] = trailingslashit( wp_normalize_path( $uploads['basedir'] ) );
        }
        $default_uploads = trailingslashit( wp_normalize_path( WP_CONTENT_DIR . '/uploads' ) );
        if ( ! in_array( $default_uploads, $upload_dirs, true ) ) {
            $upload_dirs[] = $default_uploads;
        }

        foreach ( $upload_dirs as $dir ) {
            if ( ! is_dir( $dir ) ) {
                continue;
            }
            $matches = glob( $dir . 'Appointment_*.ics' );
            if ( ! is_array( $matches ) ) {
                continue;
            }
            foreach ( $matches as $file ) {
                $base = basename( $file );
                if ( preg_match( '/^Appointment_\d+_\d+(?:_admin|_c)?\.ics$/i', $base ) && is_file( $file ) ) {
                    wp_delete_file( $file );
                    if ( ! file_exists( $file ) ) {
                        $deleted++;
                    }
                }
            }
        }

        // 2. Purge stale orphaned temporary .ics files (> 1 hour old) in system temp dir
        $tmp_dir = trailingslashit( wp_normalize_path( get_temp_dir() ) );
        if ( is_dir( $tmp_dir ) ) {
            $tmp_matches = glob( $tmp_dir . 'appointment-*.ics' );
            if ( is_array( $tmp_matches ) ) {
                $cutoff = time() - HOUR_IN_SECONDS;
                foreach ( $tmp_matches as $file ) {
                    $base = basename( $file );
                    if ( preg_match( '/^appointment-[a-z0-9]{32}(?:-\d+)?\.ics$/i', $base ) && is_file( $file ) ) {
                        $mtime = @filemtime( $file );
                        if ( false !== $mtime && $mtime < $cutoff ) {
                            wp_delete_file( $file );
                            if ( ! file_exists( $file ) ) {
                                $deleted++;
                            }
                        }
                    }
                }
            }
        }

        return $deleted;
    }


    function available_templates(){

    	if( empty( $this->CP_CFPP_global_templates ) )
    	{
    		// Get available designs
    		$tpls_dir = dir( plugin_dir_path( __FILE__ ).'templates' );
    		$this->CP_CFPP_global_templates = array();
    		while( false !== ( $entry = $tpls_dir->read() ) )
    		{
    			if ( $entry != '.' && $entry != '..' && is_dir( $tpls_dir->path.'/'.$entry ) && file_exists( $tpls_dir->path.'/'.$entry.'/config.ini' ) )
    			{
    				if( function_exists('parse_ini_file') && ( $ini_array = parse_ini_file( $tpls_dir->path.'/'.$entry.'/config.ini' ) ) !== false )
    				{
    					if( !empty( $ini_array[ 'file' ] ) ) $ini_array[ 'file' ] = plugins_url( 'templates/'.$entry.'/'.$ini_array[ 'file' ], __FILE__ );
    					if( !empty( $ini_array[ 'thumbnail' ] ) ) $ini_array[ 'thumbnail' ] = plugins_url( 'templates/'.$entry.'/'.$ini_array[ 'thumbnail' ], __FILE__ );
    					$this->CP_CFPP_global_templates[ $ini_array[ 'prefix' ] ] = $ini_array;
    				}
    			}
    		}
    	}

    	return $this->CP_CFPP_global_templates;
    }



    function save_edition()
    {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to modify these settings.', 'wp-time-slots-booking-form' ), 403 );
        }

        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        $this->verify_nonce( $nonce, 'cptslotsb_actions_adminsettings' );

        global $wpdb;

        $my_POST = stripslashes_deep($_POST);
            
        if (isset($my_POST["gotab"]) && @$my_POST["gotab"] == '')
        {
            update_option( 'cp_cptslotsb_rep_enable', sanitize_text_field($my_POST["cp_cptslotsb_rep_enable"]));
            update_option( 'cp_cptslotsb_rep_days', sanitize_text_field($my_POST["cp_cptslotsb_rep_days"]));
            update_option( 'cp_cptslotsb_rep_hour', sanitize_text_field($my_POST["cp_cptslotsb_rep_hour"]));
            update_option( 'cp_cptslotsb_rep_emails', sanitize_text_field($my_POST["cp_cptslotsb_rep_emails"]));
            update_option( 'cp_cptslotsb_fp_from_email', sanitize_text_field($my_POST["cp_cptslotsb_fp_from_email"]));
            update_option( 'cp_cptslotsb_rep_subject', $this->clean_sanitize($my_POST["cp_cptslotsb_rep_subject"]));
            update_option( 'cp_cptslotsb_rep_emailformat', sanitize_text_field($my_POST["cp_cptslotsb_rep_emailformat"]));
            update_option( 'cp_cptslotsb_rep_message', $this->clean_sanitize($my_POST["cp_cptslotsb_rep_message"]));
        }
        else if (@$my_POST["gotab"] == 'fixarea')
        {
            update_option( 'cp_tslotsb_LOAD_SCRIPTS', ($my_POST["ccscriptload"]=="1"?"0":"1") );
            if ( ! empty( $my_POST["cccharsets"] ) )
            {
                $allowed_collations = array( 'utf8_general_ci', 'utf8mb4_unicode_ci', 'latin1_swedish_ci' );
                $target_charset     = sanitize_text_field( $my_POST["cccharsets"] );
                if ( in_array( $target_charset, $allowed_collations, true ) )
                {
                    $tables = array( $wpdb->prefix . $this->table_messages, $wpdb->prefix . $this->table_items );
                    foreach ( $tables as $tab )
                    {
                        $myrows = $wpdb->get_results( "DESCRIBE `{$tab}`" );
                        foreach ( $myrows as $item )
                        {
                            $name = $item->Field;
                            $type = $item->Type;
                            if ( preg_match( '/^[A-Za-z0-9_]+$/', (string) $name ) && ( preg_match( "/^varchar\((\d+)\)$/i", $type, $mat ) || ! strcasecmp( $type, "CHAR" ) || ! strcasecmp( $type, "TEXT" ) || ! strcasecmp( $type, "MEDIUMTEXT" ) ) )
                            {
                                $wpdb->query( "ALTER TABLE `{$tab}` CHANGE `{$name}` `{$name}` {$type} COLLATE `{$target_charset}`" );
                            }
                        }
                    }
                }
            }
        }
        else if ( @$my_POST["gotab"] == 'gdprarea' )
        {
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'You do not have permission to change privacy settings.', 'wp-time-slots-booking-form' ) );
            }

            // Handle one-click utility actions
            if ( ! empty( $my_POST['wpts_gdpr_action'] ) ) {
                $util_action = sanitize_text_field( $my_POST['wpts_gdpr_action'] );
                if ( $util_action === 'purge_legacy_ical' ) {
                    $this->last_purged_ical_count = $this->purge_legacy_public_ical_files();
                    return;
                }
                if ( $this->gdpr ) {
                    if ( $util_action === 'purge_ips_anonymize' ) {
                        $this->gdpr->purge_existing_ips( 'anonymize' );
                    } elseif ( $util_action === 'purge_ips_clear' ) {
                        $this->gdpr->purge_existing_ips( 'none' );
                    } elseif ( $util_action === 'run_retention_now' ) {
                        $this->gdpr->run_retention_cleanup();
                        $this->purge_legacy_public_ical_files();
                    }
                }
                return;
            }

            $allowed_ip_modes = array( 'full', 'anonymize', 'none' );
            $allowed_actions  = array( 'anonymize', 'delete' );
            $allowed_ai_modes = array( 'redact', 'block', 'allow' );

            $ip_mode          = isset( $my_POST['gdpr_ip_mode'] ) && in_array( $my_POST['gdpr_ip_mode'], $allowed_ip_modes, true ) ? $my_POST['gdpr_ip_mode'] : 'anonymize';
            $retention_action = isset( $my_POST['gdpr_retention_action'] ) && in_array( $my_POST['gdpr_retention_action'], $allowed_actions, true ) ? $my_POST['gdpr_retention_action'] : 'anonymize';
            $erasure_action   = isset( $my_POST['gdpr_erasure_action'] ) && in_array( $my_POST['gdpr_erasure_action'], $allowed_actions, true ) ? $my_POST['gdpr_erasure_action'] : 'anonymize';
            $ai_gdpr_mode     = isset( $my_POST['gdpr_ai_mode'] ) && in_array( $my_POST['gdpr_ai_mode'], $allowed_ai_modes, true ) ? $my_POST['gdpr_ai_mode'] : 'redact';

            $gdpr_settings = array(
                'ip_mode'            => $ip_mode,
                'retention_days'     => max( 0, intval( isset( $my_POST['gdpr_retention_days'] ) ? $my_POST['gdpr_retention_days'] : 0 ) ),
                'retention_action'   => $retention_action,
                'erasure_action'     => $erasure_action,
                'delete_uploads'     => ! empty( $my_POST['gdpr_delete_uploads'] ) ? '1' : '0',
                'ai_gdpr_mode'       => $ai_gdpr_mode,
                'captcha_cookieless' => ! empty( $my_POST['gdpr_captcha_cookieless'] ) ? '1' : '0',
            );

            update_option( 'cp_wpts_gdpr_settings', $gdpr_settings );

            if ( $this->gdpr ) {
                $this->gdpr->sync_cron_schedule();
            }
        }
        else if ( @$my_POST["gotab"] == 'mcparea' )
        {
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'You do not have permission to change AI & MCP settings.', 'wp-time-slots-booking-form' ), 403 );
            }

            $mcp_section = isset( $my_POST['wpts_mcp_section'] ) ? sanitize_key( $my_POST['wpts_mcp_section'] ) : 'mcp';

            if ( $mcp_section === 'slot_finder' ) {
                if ( $this->ai_slot_finder && method_exists( $this->ai_slot_finder, 'save_global_settings' ) ) {
                    $this->ai_slot_finder->save_global_settings( array(
                        'daily_limit'       => isset( $my_POST['wpts_aisf_daily_limit'] ) ? intval( $my_POST['wpts_aisf_daily_limit'] ) : 100,
                        'ip_limit'          => isset( $my_POST['wpts_aisf_ip_limit'] ) ? intval( $my_POST['wpts_aisf_ip_limit'] ) : 10,
                        'ip_window_minutes' => isset( $my_POST['wpts_aisf_ip_window'] ) ? intval( $my_POST['wpts_aisf_ip_window'] ) : 10,
                        'cache_minutes'     => isset( $my_POST['wpts_aisf_cache_minutes'] ) ? intval( $my_POST['wpts_aisf_cache_minutes'] ) : 10,
                        'preferred_models'  => isset( $my_POST['wpts_aisf_preferred_models'] ) ? sanitize_text_field( $my_POST['wpts_aisf_preferred_models'] ) : '',
                    ) );
                }
            } else {
                $mcp_enabled      = ! empty( $my_POST['wpts_mcp_enabled'] ) ? '1' : '0';
                $mcp_allow_writes = ( $mcp_enabled === '1' && ! empty( $my_POST['wpts_mcp_allow_writes'] ) ) ? '1' : '0';
                $mcp_redact_pii   = ! empty( $my_POST['wpts_mcp_redact_pii'] ) ? '1' : '0';

                update_option( 'cptslotsb_mcp_enabled', $mcp_enabled );
                update_option( 'cptslotsb_mcp_allow_writes', $mcp_allow_writes );
                update_option( 'cptslotsb_mcp_redact_pii', $mcp_redact_pii );
            }
        }
    }



    function save_options($authorized_id = 0)
    {
        global $wpdb;

        $authorized_id = intval($authorized_id);
        if ($authorized_id <= 0 || !$this->check_current_user_settings_access($authorized_id)) {
            wp_die( esc_html__( 'Direct access not allowed.', 'wp-time-slots-booking-form' ), 403 );
        }

        $this->item = $authorized_id;

        $nonce = isset($_POST["anonce"]) ? sanitize_text_field(wp_unslash($_POST["anonce"])) : '';
        $this->verify_nonce ($nonce, 'cptslotsb_actions_admin_' . $authorized_id);

        $this->add_field_verify($wpdb->prefix.$this->table_items, 'calendar_language');
        $this->add_field_verify($wpdb->prefix.$this->table_items, 'date_format');
        $this->add_field_verify($wpdb->prefix.$this->table_items, 'vs_text_maxapp');
        $this->add_field_verify($wpdb->prefix.$this->table_items, 'defaultstatus');
        $this->add_field_verify($wpdb->prefix.$this->table_items, 'defaultpaidstatus');
        $this->add_field_verify($wpdb->prefix.$this->table_items, 'cp_user_access_settings');

        $my_POST = $_POST;
        if (isset($_POST['form_structure_control']) && ((substr_count($_POST['form_structure_control'],"\\") > 1) || substr_count($_POST['form_structure_control'],"\\\"title\\\":")))
            $my_POST = stripslashes_deep($my_POST);

        $data = array(
                      'form_structure' => $this->clean_sanitize($this->admin_process_json($my_POST['form_structure'])),

                      'vs_text_maxapp' => sanitize_text_field($my_POST['vs_text_maxapp']),
                      'calendar_language' => sanitize_text_field($my_POST['calendar_language']),
                      'date_format' => sanitize_text_field($my_POST['date_format']),
                      'product_name' => sanitize_text_field($my_POST['product_name']),
                      'pay_later_label' => sanitize_text_field($my_POST['pay_later_label']),
                      'fp_from_email' => sanitize_text_field($my_POST['fp_from_email']),
                      'fp_destination_emails' => sanitize_text_field($my_POST['fp_destination_emails']),
                      'fp_subject' => $this->clean_sanitize($my_POST['fp_subject']),
                      'fp_inc_additional_info' => sanitize_text_field($my_POST['fp_inc_additional_info']),
                      'fp_return_page' => sanitize_text_field($my_POST['fp_return_page']),
                      'fp_message' => $this->clean_sanitize($my_POST['fp_message']),
                      'fp_emailformat' => sanitize_text_field($my_POST['fp_emailformat']),

                      'defaultstatus' => sanitize_text_field($my_POST['defaultstatus']),
                      'defaultpaidstatus' => sanitize_text_field($my_POST['defaultpaidstatus']),

                      'fp_emailtomethod' => sanitize_text_field($my_POST['fp_emailtomethod']),
                      'fp_destination_emails_field' => sanitize_text_field($my_POST['fp_destination_emails_field']),

                      'cu_enable_copy_to_user' => sanitize_text_field($my_POST['cu_enable_copy_to_user']),
                      'cu_user_email_field' => sanitize_text_field($my_POST['cu_user_email_field']),
                      'cu_subject' => $this->clean_sanitize($my_POST['cu_subject']),
                      'cu_message' => $this->clean_sanitize($my_POST['cu_message']),
                      'cu_emailformat' => sanitize_text_field($my_POST['cu_emailformat']),
                      'fp_emailfrommethod' => sanitize_text_field($my_POST['fp_emailfrommethod']),

                      'vs_text_is_required' => sanitize_text_field($my_POST['vs_text_is_required']),
                      'vs_text_is_email' => sanitize_text_field($my_POST['vs_text_is_email']),
                      'vs_text_datemmddyyyy' => sanitize_text_field($my_POST['vs_text_datemmddyyyy']),
                      'vs_text_dateddmmyyyy' => sanitize_text_field($my_POST['vs_text_dateddmmyyyy']),
                      'vs_text_number' => sanitize_text_field($my_POST['vs_text_number']),
                      'vs_text_digits' => sanitize_text_field($my_POST['vs_text_digits']),
                      'vs_text_max' => sanitize_text_field($my_POST['vs_text_max']),
                      'vs_text_min' => sanitize_text_field($my_POST['vs_text_min']),
                      'vs_text_pageof' => sanitize_text_field($my_POST['vs_text_pageof']),
                      'vs_text_submitbtn' => sanitize_text_field($my_POST['vs_text_submitbtn']),
                      'vs_text_previousbtn' => sanitize_text_field($my_POST['vs_text_previousbtn']),
                      'vs_text_nextbtn' => sanitize_text_field($my_POST['vs_text_nextbtn']),

                      'rep_enable' => sanitize_text_field($my_POST['rep_enable']),
                      'rep_days' => sanitize_text_field($my_POST['rep_days']),
                      'rep_hour' => sanitize_text_field($my_POST['rep_hour']),
                      'rep_emails' => sanitize_text_field($my_POST['rep_emails']),
                      'rep_subject' => $this->clean_sanitize($my_POST['rep_subject']),
                      'rep_emailformat' => sanitize_text_field($my_POST['rep_emailformat']),
                      'rep_message' => $this->clean_sanitize($my_POST['rep_message']),

                      'cv_enable_captcha' => sanitize_text_field($my_POST['cv_enable_captcha']),
                      'cv_width' => sanitize_text_field($my_POST['cv_width']),
                      'cv_height' => sanitize_text_field($my_POST['cv_height']),
                      'cv_chars' => sanitize_text_field($my_POST['cv_chars']),
                      'cv_font' => sanitize_text_field($my_POST['cv_font']),
                      'cv_min_font_size' => sanitize_text_field($my_POST['cv_min_font_size']),
                      'cv_max_font_size' => sanitize_text_field($my_POST['cv_max_font_size']),
                      'cv_noise' => sanitize_text_field($my_POST['cv_noise']),
                      'cv_noise_length' => sanitize_text_field($my_POST['cv_noise_length']),
                      'cv_background' => str_replace('#','',sanitize_text_field($my_POST['cv_background'])),
                      'cv_border' => str_replace('#','',sanitize_text_field($my_POST['cv_border'])),
                      'cv_text_enter_valid_captcha' => sanitize_text_field($my_POST['cv_text_enter_valid_captcha'])
    	);
        if ( current_user_can('manage_options') ) {
            $raw_access = (!empty($my_POST["cp_user_access"]) && is_array($my_POST["cp_user_access"]))
                ? array_map('intval', $my_POST["cp_user_access"])
                : array();
            $data['cp_user_access'] = serialize($raw_access);
            $data['cp_user_access_settings'] = isset($my_POST["cp_user_access_settings"])
                ? sanitize_text_field($my_POST["cp_user_access_settings"])
                : '';
        }

        $wpdb->update ( $wpdb->prefix.$this->table_items, $data, array( 'id' => $this->item ), null, array( '%d' ) );

        if ( current_user_can( 'manage_options' ) && $this->ai_slot_finder && method_exists( $this->ai_slot_finder, 'save_calendar_settings' ) && isset( $my_POST['wpts_ai_slot_finder_present'] ) ) {
            $aisf_enabled     = ( isset( $my_POST['wpts_ai_slot_finder_enabled'] ) && $my_POST['wpts_ai_slot_finder_enabled'] === '1' );
            $aisf_placeholder = isset( $my_POST['wpts_ai_slot_finder_placeholder'] ) ? sanitize_text_field( $my_POST['wpts_ai_slot_finder_placeholder'] ) : '';
            $this->ai_slot_finder->save_calendar_settings( $this->item, $aisf_enabled, $aisf_placeholder );
        }

        if (isset($my_POST["savepublish"]))
        {
            echo '<script type="text/javascript">document.location="?page=cp_timeslotsbooking&pwizard=1&cal='.esc_js($this->item).'";</script>';
        } else if (isset($my_POST["savereturn"]))
        {
            echo '<script type="text/javascript">document.location="?page=cp_timeslotsbooking&confirm=1";</script>';
        }
    }


    function get_form_field_label ($fieldid, $form)
    {
            foreach($form as $item)
                if ($item->name == $fieldid)
                {
                    if (isset($item->shortlabel) && $item->shortlabel != '')
                        return $item->shortlabel;
                    else
                        return $item->title;
                }
        return $fieldid;
    }


    function generateSafeFileName($filename) {
        $filename = strtolower(strip_tags($filename));
        $filename = str_replace(";","_",$filename);
        $filename = str_replace("#","_",$filename);
        $filename = str_replace(" ","_",$filename);
        $filename = str_replace("'","",$filename);
        $filename = str_replace('"',"",$filename);
        $filename = str_replace("__","_",$filename);
        $filename = str_replace("&","and",$filename);
        $filename = str_replace("/","_",$filename);
        $filename = str_replace("\\","_",$filename);
        $filename = str_replace("?","",$filename);
        return sanitize_file_name($filename);
    }


    function clean_csv_value($value)
    {
        $value = trim($value);
        while (strlen($value) > 1 && in_array($value[0],array('=','@')))
            $value = trim(substr($value, 1));
        return $value;
    }
    
    
    function export_csv ()
    {
        if (!is_admin())
            return;
        global $wpdb;

        $this->item = intval($this->get_param("cal"));

        if ($this->item)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_TSLOTSBOOK_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();

        $csv_where  = array( '1=1' );
        $csv_params = array();
        $csv_search = $this->get_param( "search" );
        if ( $csv_search !== '' ) {
            $like         = '%' . $wpdb->esc_like( $csv_search ) . '%';
            $csv_where[]  = '(data LIKE %s OR posted_data LIKE %s)';
            $csv_params[] = $like;
            $csv_params[] = $like;
        }
        $csv_dfrom = $this->get_param( "dfrom" );
        if ( $csv_dfrom !== '' ) {
            $ts_from = strtotime( $csv_dfrom );
            if ( false !== $ts_from ) {
                $csv_where[]  = '`time` >= %s';
                $csv_params[] = date( 'Y-m-d', $ts_from );
            }
        }
        $csv_dto = $this->get_param( "dto" );
        if ( $csv_dto !== '' ) {
            $ts_to = strtotime( $csv_dto );
            if ( false !== $ts_to ) {
                $csv_where[]  = '`time` <= %s';
                $csv_params[] = date( 'Y-m-d', $ts_to ) . ' 23:59:59';
            }
        }
        if ( $this->item != 0 ) {
            $csv_where[]  = 'formid = %d';
            $csv_params[] = intval( $this->item );
        }

	    $events_sql   = "SELECT * FROM `{$wpdb->prefix}{$this->table_messages}` WHERE " . implode( ' AND ', $csv_where ) . " ORDER BY `time` DESC";
	    $events_query = ! empty( $csv_params ) ? $wpdb->prepare( $events_sql, $csv_params ) : $events_sql;
	    /**
	     * Allows modify the query of messages, passing the query as parameter
	     * returns the new query
	     */
	    $events_query = apply_filters( 'cptslotsb_csv_query', $events_query );
	    $events = $wpdb->get_results( $events_query );

        if ($this->include_user_data_csv)
            $fields = array("ID", "Form ID", "Time", "IP Address", "email");
        else
            $fields = array("ID", "Form", "Time", "email");
        $values = array();
        foreach ($events as $item)
        {
            if ($this->include_user_data_csv)
                $value = array($item->id,$this->get_option('form_name',''), $item->time, $item->ipaddr, $item->notifyto);
            else
                $value = array($item->id,$this->get_option('form_name',''),  $item->time, $item->notifyto);
            if ($item->posted_data) {
                $data = @unserialize($item->posted_data, array('allowed_classes' => false));
                if (!is_array($data)) $data = array();
            } else {
                $data = array();
            }

            $end = count($fields);
            for ($i=0; $i<$end; $i++)
                {  //  if (isset($data[$fields[$i]]) )
                    if (isset($data[$fields[$i]]))
                        $d = $data[$fields[$i]];
                    else if (!isset($value[$i]))
                        $d = "";
                    else
                        $d = $value[$i];
                    if (substr($fields[$i],0,strlen('app_status_')) == 'app_status_')
                    {
                       if (isset($data["apps"]) && isset($data["apps"][ intval( substr($fields[$i],strlen('app_status_'))-1) ]) && isset($data["apps"][ intval( substr($fields[$i],strlen('app_status_'))-1) ]["cancelled"]))
                           $d = $data["apps"][ intval( substr($fields[$i],strlen('app_status_'))-1) ]["cancelled"];
                       if ($d == '')
                           $d = __('Approved','wp-time-slots-booking-form');
                    }
                    $value[$i] = $d;
                    unset($data[$fields[$i]]);
                }

            if (is_array($data)) foreach ($data as $k => $d)
                if ($k != 'apps' && $k != 'itemnumber')
                {
                   $fields[] = $k;
                   if (substr($k,0,strlen('app_status_')) == 'app_status_')
                   {
                       $d = $data["apps"][ intval( substr($k,strlen('app_status_'))-1) ]["cancelled"];
                       if ($d == '')
                           $d = __('Approved','wp-time-slots-booking-form');
                   }
                   $value[] = $d;
                }
            $values[] = $value;
        }

        $filename = $this->generateSafeFileName(strtolower($this->get_option('form_name','export'))).'_'.date("m_d_y");

        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=".$filename.".csv");

        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form));
            if (strpos(" ".$hlabel,"??"))
                $hlabel = $this->get_form_field_label($fields[$i],$form);
            echo $this->clean_sanitize('"'.str_replace('"','""', $this->clean_csv_value($hlabel)).'",');
        }
        echo "\n";
        foreach ($values as $item)
        {
            for ($i=0; $i<$end; $i++)
            {
                if (!isset($item[$i]))
                    $item[$i] = '';
                if (is_array($item[$i]))
                    $item[$i] = implode(',',$item[$i]);
                $tmptr = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $item[$i]);
                if (strpos(" ".$tmptr,"??"))
                    $item[$i] = $tmptr;
                echo $this->clean_sanitize('"'.str_replace('"','""', $this->clean_csv_value($item[$i])).'",');
            }
            echo "\n";
        }

        exit;
    }
    
    
    function export_csv_schedule ($atts)
    {
        if (!is_admin())
            return;
        global $wpdb;
        extract( shortcode_atts( array(
	    	'calendar' => '',
	    	'fields' => 'DATE,TIME,quantity,final_price,paid,email,data,cancelled',
	    	'from' => "today -10 days",
	    	'to' => "today +30 days",
            'paidonly' => "",
            'status' => "-1"
	    ), $atts ) );
        
        if (isset($_REQUEST["dfrom"]) && $_REQUEST["dfrom"] != '') $from = sanitize_text_field($_REQUEST["dfrom"]);        
        if (isset($_REQUEST["dto"]) && $_REQUEST["dto"] != '') $to = sanitize_text_field($_REQUEST["dto"]);     
        if (isset($_REQUEST["status"])) $status = sanitize_text_field($_REQUEST["status"]);  
        if (isset($_REQUEST["paid"])) $paidonly = sanitize_text_field($_REQUEST["paid"]);  
        if ($this->get_param("cal")) $calendar = intval($this->get_param("cal"));        
     
        $this->item = intval($this->get_param("cal"));
     
        ob_start();
        
        // calculate dates
        if ($this->get_option('date_format', 'mm/dd/yy') == 'dd/mm/yy')
        {
            $from = str_replace('/','.',$from);
            $to = str_replace('/','.',$to);
        }

        $from = date("Y-m-d",strtotime($from));
        $to = date("Y-m-d",strtotime($to)). " 23:59:59" ;
        
        $cal_ids  = array();
        $calendar = explode( ",", (string) $calendar );
        foreach ( $calendar as $cal ) {
            $cal_int = intval( trim( $cal ) );
            if ( $cal_int > 0 ) {
                $cal_ids[] = $cal_int;
            }
        }
        
        // pre-select time-slots
        $selection = array();
        if ( ! empty( $cal_ids ) ) {
            $placeholders = implode( ',', array_fill( 0, count( $cal_ids ), '%d' ) );
            $sched_params = array_merge( $cal_ids, array( $to ) );
            $rows         = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT notifyto,posted_data,data,time,formid FROM `{$wpdb->prefix}{$this->table_messages}` WHERE formid IN ({$placeholders}) AND time <= %s ORDER BY time DESC LIMIT 0,90000",
                    $sched_params
                )
            );
        } else {
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT notifyto,posted_data,data,time,formid FROM `{$wpdb->prefix}{$this->table_messages}` WHERE time <= %s ORDER BY time DESC LIMIT 0,90000",
                    $to
                )
            );
        }
        
        // clean fields IDs
        $fields = explode(",",trim($fields));                
        for($j=0; $j<count($fields); $j++)
           $fields[$j] = strtolower(trim($fields[$j]));
       
        foreach($rows as $item)
        {        
            $data = @unserialize($item->posted_data, array('allowed_classes' => false));
            if (!is_array($data) || empty($data['apps']) || !is_array($data['apps'])) continue;
                
            if (!$paidonly || !empty($data['paid']))
            {
                foreach($data["apps"] as $app)
                    if ($app["date"] >= $from && $app["date"] <= $to && ($status == '-1' || $status == $app["cancelled"]) )
                    {          
                        foreach ($data as $fielditemname => $fieldvaluedata)
                             if ($fielditemname != "apps" && !in_array($fielditemname,$fields) && $fieldvaluedata != '')
                                 $fields[] = $fielditemname;
                
                        //$selection[] = array($app["date"]." ".$app["slot"], $app["date"], $app["slot"], $data, $item->notifyto, $item->data, $app["cancelled"], $app["service"], $app["quant"]);
                        $selection[] = array($app["date"]." ".$app["slot"], $app["date"], $app["slot"], $data, $item->notifyto, $item->data, $app["cancelled"], 
                        $app["quantity1"], 
                        $app["quantity2"], 
                        @$app["quantity3"], 
                        @$app["quantity4"], 
                        @$app["quantity5"], // 11
                        $item->formid, // 12
                        $item->time  // 13
                        );
                    }    
            }
        }
        
        

        // order time-slots
        if (!function_exists('appbkfastsortfn'))
        {
            function appbkfastsortfn($a, $b) { return ($a[0] > $b[0] ? 1 : -1); }
        }
        usort($selection, "appbkfastsortfn" );        
        
        $separator =  get_option('CP_WPTS_CSV_SEPARATOR',",");
        if ($separator == '') $separator = ',';       
       
        $fields_exclude = explode(",",trim(get_option('cp_wpts_schcsvexclude',"")));
        for($j=0; $j<count($fields_exclude); $j++)
           $fields_exclude[$j] = strtolower(trim($fields_exclude[$j]));
        
        $fields = array_values(array_diff ($fields, $fields_exclude));

        // print table
        for($i=0; $i<count($selection); $i++)
        {
            for($j=0; $j<count($fields); $j++)
            {        
                if ($j>0) echo esc_html($separator);
                echo '"';             
                switch ($fields[$j]) {
                    case 'date':
                        $value = esc_html($selection[$i][1]);
                        break;
                    case 'time':
                        $value = esc_html($selection[$i][2]);
                        break;
                    case 'email':
                        $value = esc_html($selection[$i][4]);
                        break;  
                    case 'quantity':
                        $value =  esc_html($selection[$i][7]
                             .($selection[$i][8] || $selection[$i][9] || $selection[$i][10]?'/'.$selection[$i][8]:'')
                             .($selection[$i][9] || $selection[$i][10]?'/'.$selection[$i][9]:'')
                             .($selection[$i][10]?'/'.$selection[$i][10]:''));
                        break;    
                    case 'quantity1':
                        $value =  esc_html($selection[$i][7])."&nbsp;";
                        break;
                    case 'quantity2':
                        $value =  esc_html($selection[$i][8])."&nbsp;";
                        break;
                    case 'quantity3':
                        $value =  esc_html($selection[$i][9])."&nbsp;";
                        break;
                    case 'quantity4':
                        $value =  esc_html($selection[$i][10])."&nbsp;";
                        break;   
                    case 'quantity5':
                        $value =  esc_html($selection[$i][11])."&nbsp;";
                        break;   
                    case 'cancelled':
                        if ($selection[$i][6] == '') 
                            $value = __('Approved','wp-time-slots-booking-form');
                        else
                            $value = esc_html($selection[$i][6]);
                        break;                         
                    case 'data':
                        $value = $this->clean_sanitize(substr($selection[$i][5],strpos($selection[$i][5],"\n\n")+2));
                        break;    
                    case 'paid':
                        $value = esc_html((@$selection[$i][3]['paid']?__('Yes','wp-time-slots-booking-form'):''));
                        break;
                    default:
                    {
                        if (isset($selection[$i][3][$fields[$j]]))
                            $value = $this->clean_csv_value($selection[$i][3][$fields[$j]]==''?'':$selection[$i][3][$fields[$j]])."";
                        else
                            $value = '';
                    }
                } 
                $value = str_replace('"','""', $value);
                echo $this->clean_sanitize($this->clean_csv_value($value));
                echo '"';                
            }             
            echo "\n"; 
        }    
        
        $buffered_contents = ob_get_contents();
        ob_end_clean();            
      
        if ($this->item)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_TSLOTSBOOK_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();
            
        $filename = $this->generateSafeFileName(strtolower($this->get_option('form_name','export'))).'_'.date("m_d_y");

        header("Content-type: application/octet-stream");
        header("Content-Disposition: attachment; filename=".$filename.".csv");

        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form));
            echo $this->clean_sanitize('"'.str_replace('"','""', $this->clean_csv_value($hlabel)).'"'.$separator);
        }    
        echo "\n";
        echo $this->clean_sanitize($buffered_contents);

        exit;
    }
    

    public function setId($id)
    {
        $this->item = intval($id);
    }
    

    public function getId() {
        return intval($this->item);
    }        
   
    public function check_max_capacity($form_data)
    {
        $max = 0;
        if( !is_null( $form_data ) )
        	if( !empty( $form_data[ 0 ] ) )
        		foreach( $form_data[ 0 ] as $key => $object )
                    if ($object->ftype == 'fslots')
                    {                        
                        foreach ($object->slotsavail as $item => $value)
                            if (isset($value) && is_array($value) && isset($value[0]))
                                $max = max($max,intval(@$value[0]->c)); 
                        foreach ($object->slots_special as $item => $value)
                            if (isset($value) && is_array($value->slots))
                                $max = max($max,intval(@$value->slots[0]->c));    
                    }
        return $max;                
    }
    

    public function translate_permalink($url)
    {
        $postid = url_to_postid($url);
        if ($postid)
        {
            $newpostid = apply_filters( 'wpml_object_id', $postid, 'post', TRUE );
            if ($newpostid != $postid)
                $url = get_permalink($newpostid);
        }
        return $url;
    }
    
    public function filter_allowed_tags($content)
    {
        //$allowed_tags = wp_kses_allowed_html( 'post' );
        //return  wp_kses( $content, $allowed_tags );
        return  wp_kses( $content, $this->tags_allowed );
    }    
    

    public function translate_dynamic($contents)
    {
        // for db contents added through the form builder & backward compatibility
        return __( $contents, 'wp-time-slots-booking-form' );
    }
    
    
    public function admin_process_json($str)
    {
        $form_data = json_decode($this->cleanJSON($str));

        $form_data[1][0]->title = $this->filter_allowed_tags(($form_data[1][0]->title));
        $form_data[1][0]->description = $this->filter_allowed_tags(($form_data[1][0]->description));

        for ($i=0; $i < count($form_data[0]); $i++)
        {
            if (isset($form_data[0][$i]->title))
                $form_data[0][$i]->title = $this->filter_allowed_tags(($form_data[0][$i]->title));
            $form_data[0][$i]->userhelpTooltip = $this->filter_allowed_tags(($form_data[0][$i]->userhelpTooltip));
            $form_data[0][$i]->userhelp = $this->filter_allowed_tags(($form_data[0][$i]->userhelp));

          //  if (property_exists($form_data[0][$i], 'predefined') && $form_data[0][$i]->predefined != '' && $form_data[0][$i]->ftype != 'fapp')
          //      $form_data[0][$i]->predefined = $this->filter_allowed_tags($form_data[0][$i]->predefined);

            if ($form_data[0][$i]->ftype == 'fCommentArea')
                $form_data[0][$i]->userhelp = $this->filter_allowed_tags(($form_data[0][$i]->userhelp));
            else if ($form_data[0][$i]->ftype == 'fradio' || $form_data[0][$i]->ftype == 'fcheck' || $form_data[0][$i]->ftype == 'fdropdown')
            {
                    for ($j=0; $j < count($form_data[0][$i]->choices); $j++)
                        $form_data[0][$i]->choices[$j] = $this->filter_allowed_tags(($form_data[0][$i]->choices[$j]));
            }
        }
        $str = json_encode($form_data);
        return $str;
    }    
        
    
    public function translate_json($str)
    {
        $form_data = json_decode($this->cleanJSON($str));
        if (is_array($form_data))
        {
            $form_data[1][0]->title = $this->filter_allowed_tags(__($form_data[1][0]->title,'wp-time-slots-booking-form'));
            $form_data[1][0]->description = $this->filter_allowed_tags(__($form_data[1][0]->description,'wp-time-slots-booking-form'));

            for ($i=0; $i < count($form_data[0]); $i++)
            {
                if (property_exists($form_data[0][$i], 'title'))
                    $form_data[0][$i]->title = $this->filter_allowed_tags(__($form_data[0][$i]->title,'wp-time-slots-booking-form'));
                $form_data[0][$i]->userhelpTooltip = $this->filter_allowed_tags(__($form_data[0][$i]->userhelpTooltip,'wp-time-slots-booking-form'));
                $form_data[0][$i]->userhelp = $this->filter_allowed_tags(__($form_data[0][$i]->userhelp,'wp-time-slots-booking-form'));

                $form_data[0][$i]->csslayout = esc_attr(str_replace('"', ' ', sanitize_text_field(__($form_data[0][$i]->csslayout,'wp-time-slots-booking-form'))));

                if (property_exists($form_data[0][$i], 'predefined') && $form_data[0][$i]->predefined != '' && $form_data[0][$i]->ftype != 'fslots')
                    $form_data[0][$i]->predefined = __($form_data[0][$i]->predefined,'wp-time-slots-booking-form');

                if ($form_data[0][$i]->ftype == 'fCommentArea')
                    $form_data[0][$i]->userhelp = $this->filter_allowed_tags(__($form_data[0][$i]->userhelp,'wp-time-slots-booking-form'));
                else if ($form_data[0][$i]->ftype == 'fradio' || $form_data[0][$i]->ftype == 'fcheck' || $form_data[0][$i]->ftype == 'fdropdown')
                {
                        for ($j=0; $j < count($form_data[0][$i]->choices); $j++)
                            $form_data[0][$i]->choices[$j] = $this->filter_allowed_tags(__($form_data[0][$i]->choices[$j],'wp-time-slots-booking-form'));
                }
            }
            $str = json_encode($form_data);
        }
        return $str;
    }


    private function get_records_csv($formid, $form_name = "")
    {
        global $wpdb;

        $saved_item = $this->item;
        $this->item = $formid;

        $last_sent_id = get_option('cp_cptslotsb_last_sent_id_'.$formid, '0');
        $events = $wpdb->get_results(
                             $wpdb->prepare("SELECT * FROM ".$wpdb->prefix.$this->table_messages." WHERE formid=%d AND id>%d ORDER BY id ASC",$formid,$last_sent_id)
                                     );

        if ($wpdb->num_rows <= 0) // if no rows, return empty
        {
            $this->item = $saved_item;
            return '';
        }

        if ($this->item)
        {
            $form = json_decode($this->cleanJSON($this->get_option('form_structure', CP_TSLOTSBOOK_DEFAULT_form_structure)));
            $form = $form[0];
        }
        else
            $form = array();

        $buffer = '';
        if ($this->include_user_data_csv)
            $fields = array("Submission ID", "Form", "Time", "IP Address", "email");
        else
            $fields = array("Submission ID", "Form", "Time", "email");
        $values = array();
        foreach ($events as $item)
        {
            if ($this->include_user_data_csv)
                $value = array($item->id, $form_name, $item->time, $item->ipaddr, $item->notifyto);
            else
                $value = array($item->id, $form_name, $item->time, $item->notifyto);
            $last_sent_id = $item->id;
            if ($item->posted_data) {
                $data = @unserialize($item->posted_data, array('allowed_classes' => false));
                if (!is_array($data)) $data = array();
            } else {
                $data = array();
            }

            $end = count($fields);
            for ($i=0; $i<$end; $i++)
                if (isset($data[$fields[$i]]) ){
                    $value[$i] = $data[$fields[$i]];
                    unset($data[$fields[$i]]);
                }

            if (is_array($data)) foreach ($data as $k => $d)
                if ($k != 'apps' && $k != 'itemnumber')
                {
                   $fields[] = $k;
                   $value[] = $d;
                }
            $values[] = $value;
        }
        update_option('cp_cptslotsb_last_sent_id_'.$formid, $last_sent_id);

        $end = count($fields);
        for ($i=0; $i<$end; $i++)
        {
            $hlabel = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $this->get_form_field_label($fields[$i],$form));
            $buffer .= '"'.str_replace('"','""', $hlabel).'",';
        }
        $buffer .= "\n";
        foreach ($values as $item)
        {
            for ($i=0; $i<$end; $i++)
            {
                if (!isset($item[$i]))
                    $item[$i] = '';
                if (is_array($item[$i]))
                    $item[$i] = implode(',',$item[$i]);
                $item[$i] = $this->iconv("utf-8", "ISO-8859-1//TRANSLIT//IGNORE", $item[$i]);
                $buffer .= '"'.str_replace('"','""', $item[$i]).'",';
            }
            $buffer .= "\n";
        }

        $this->item = $saved_item;
        return $buffer;

    }

    private function check_reports($skip_verification = false) {
        global $wpdb;

        $last_verified = get_option('cp_cptslotsb_last_verified','');
        if ( $skip_verification || $last_verified == '' || $last_verified < date("Y-m-d H:i:s", strtotime("-1 minutes")) )  // verification to don't check too fast to avoid overloading the site
        {
            update_option('cp_cptslotsb_last_verified',date("Y-m-d H:i:s"));
            
            $tmp_dir = ini_get('upload_tmp_dir') ? ini_get('upload_tmp_dir') : sys_get_temp_dir();

            // global reports for all forms
            if (get_option('cp_cptslotsb_rep_enable', 'no') == 'yes' && get_option('cp_cptslotsb_rep_days', '') != '' && get_option('cp_cptslotsb_rep_emails', '') != '' )
            {
                $formid = 0;
                $verify_after = date("Y-m-d H:i:s", strtotime("-".get_option('cp_cptslotsb_rep_days', '')." days"));
                $last_sent = get_option('cp_cptslotsb_last_sent'.$formid, '');
                if ($last_sent == '' || $last_sent < $verify_after)  // check if this form needs to check for a new report
                {
                    update_option('cp_cptslotsb_last_sent'.$formid, date("Y-m-d ".(get_option('cp_cptslotsb_rep_hour', '')<'10'?'0':'').get_option('cp_cptslotsb_rep_hour', '').":00:00"));
                    $text = '';
                    $forms = $wpdb->get_results("SELECT id,fp_from_email,form_name,rep_days,rep_hour,rep_emails,rep_subject,rep_emailformat,rep_message,rep_enable FROM ".$wpdb->prefix.$this->table_items); // " WHERE rep_emails<>'' AND rep_enable='yes'"
                    $attachments = array();
                    foreach ($forms as $form)  // for each form with the reports enabled
                    {
                        $csv = $this->get_records_csv($form->id, $form->form_name);
                        if ($csv != '')
                        {
                            $text = "- ".substr_count($csv,",\n\"").' submissions from '.$form->form_name."\n";
                            $filename = $this->generateSafeFileName(strtolower($form->form_name)).'_'.date("m_d_y");
                            $filename = $tmp_dir . '/'. $filename .'.csv';
                            $handle = fopen($filename, 'w');
                            fwrite($handle,$csv);
                            fclose($handle);
                            $attachments[] = $filename;
                        }
                    }
                    if ('html' == get_option('cp_cptslotsb_rep_emailformat','')) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";
                    if (count($attachments))
                        wp_mail( str_replace(" ","",str_replace(";",",",get_option('cp_cptslotsb_rep_emails',''))), get_option('cp_cptslotsb_rep_subject',''), get_option('cp_cptslotsb_rep_message','')."\n".$text,
                                    "From: \"".get_option('cp_cptslotsb_fp_from_email','')."\" <".get_option('cp_cptslotsb_fp_from_email','').">\r\n".
                                    $content_type.
                                    "X-Mailer: PHP/" . phpversion(),
                                    @$attachments);
                    foreach($attachments as $attacheditem)                
                        @unlink($attacheditem);                                    
                }
            }

            // reports for specific forms
            $forms = $wpdb->get_results("SELECT id,form_name,fp_from_email,rep_days,rep_hour,rep_emails,rep_subject,rep_emailformat,rep_message,rep_enable FROM ".$wpdb->prefix.$this->table_items." WHERE rep_emails<>'' AND rep_enable='yes'");
            foreach ($forms as $form)  // for each form with the reports enabled
            {
                $formid = $form->id;
                $verify_after = date("Y-m-d H:i:s", strtotime("-".$form->rep_days." days"));
                $last_sent = get_option('cp_cptslotsb_last_sent'.$formid, '');
                if ($skip_verification || $last_sent == '' || $last_sent < $verify_after)  // check if this form needs to check for a new report
                {
                    update_option('cp_cptslotsb_last_sent'.$formid, date("Y-m-d ".($form->rep_hour<'10'?'0':'').$form->rep_hour.":00:00"));
                    $csv = $this->get_records_csv($formid, $form->form_name);
                    if ($csv != '')
                    {
                        $filename = $this->generateSafeFileName(strtolower($form->form_name)).'_'.date("m_d_y");
                        $filename = $tmp_dir . '/'. $filename .'.csv';
                        $handle = fopen($filename, 'w');
                        fwrite($handle,$csv);
                        fclose($handle);
                        $attachments = array( $filename );
                        if ('html' == $form->rep_emailformat) $content_type = "Content-Type: text/html; charset=utf-8\n"; else $content_type = "Content-Type: text/plain; charset=utf-8\n";
                        wp_mail( str_replace(" ","",str_replace(";",",",$form->rep_emails)), $form->rep_subject, $form->rep_message,
                                "From: \"".$form->fp_from_email."\" <".$form->fp_from_email.">\r\n".
                                $content_type.
                                "X-Mailer: PHP/" . phpversion(),
                                $attachments);
                        foreach($attachments as $attacheditem)                
                            @unlink($attacheditem);                                
                    }
                }
            } // end foreach
        } // end if
    }  // end check_reports function


    protected function iconv($from, $to, $text)
    {
        $text = trim($text);
        if ( strlen($text) > 1 && (in_array(substr($text,0,1), array('=','@','+'))) )
        {
                $text = chr(9).$text;
        }        
        if (function_exists('iconv'))
            return iconv($from, $to, $text);
        else
            return $text;
    }
    
    /**
     * Advanced Email Deliverability Diagnostic
     * * @param string|null $test_email Optional. If provided, attempts to send a test email.
     * @return array Diagnostic report with status, severity, and actionable advice.
     */
    protected function diagnose_email_health( $from_email, $test_email = null ) {
        $report = [];
        $site_url = get_site_url();
        $domain   = parse_url( $site_url, PHP_URL_HOST );

        // --- CHECK 1: Environment & SMTP ---
        // Does the site use an external SMTP provider?
        $uses_smtp = has_action( 'phpmailer_init' );
        $report['smtp_status'] = [
            'title'    => 'SMTP Configuration',
            'status'   => $uses_smtp ? 'PASS' : 'WARNING',
            'severity' => $uses_smtp ? 'low' : 'high',
            'message'  => $uses_smtp 
                ? "External SMTP service detected." 
                : "Using default PHP mail(). This is unreliable and often blocked by hosts.",
            'fix'      => $uses_smtp ? '' : "Install an SMTP plugin (e.g., WP Mail SMTP, FluentSMTP)."
        ];

        // --- CHECK 2: 'From' Address Alignment ---
        // Does the sending address match the website domain?
        // We simulate a default email to see what headers WP generates.    
        $mail_domain = substr( strrchr( $from_email, "@" ), 1 );
        
        // Check if the domain is strictly equal or a subdomain
        $is_aligned = ( $mail_domain === $domain || strpos( $mail_domain, '.' . $domain ) !== false );
        
        $report['domain_alignment'] = [
            'title'    => 'Domain Alignment',
            'status'   => $is_aligned ? 'PASS' : 'CRITICAL',
            'severity' => $is_aligned ? 'low' : 'critical',
            'message'  => $is_aligned 
                ? "Sending domain ($mail_domain) matches site domain." 
                : "Sending domain ($mail_domain) does NOT match site domain ($domain).",
            'fix'      => $is_aligned ? '' : "Change your 'From' email settings to use an address ending in @$domain."
        ];

        // --- CHECK 3: DNS Records (SPF, DMARC, MX) ---
        // Note: dns_get_record() might fail on some restricted hosting environments.
        if ( function_exists('dns_get_record') ) {
            
            // 3a. SPF Check
            $spf_records = dns_get_record( $domain, DNS_TXT );
            $has_spf = false;
            foreach ( $spf_records as $rec ) {
                if ( isset( $rec['txt'] ) && strpos( $rec['txt'], 'v=spf1' ) !== false ) {
                    $has_spf = true; 
                    break;
                }
            }
            $report['spf'] = [
                'title'    => 'SPF Record',
                'status'   => $has_spf ? 'PASS' : 'FAIL',
                'severity' => $has_spf ? 'low' : 'high',
                'message'  => $has_spf ? "SPF record found." : "Missing SPF record.",
                'fix'      => $has_spf ? '' : "Add a TXT record: v=spf1 include:_spf.google.com ~all (customize for your host)."
            ];

            // 3b. DMARC Check (Critical for Gmail/Yahoo)
            $dmarc_records = dns_get_record( "_dmarc.$domain", DNS_TXT );
            $has_dmarc = false;
            if ( $dmarc_records ) {
                foreach ( $dmarc_records as $rec ) {
                    if ( isset( $rec['txt'] ) && strpos( $rec['txt'], 'v=DMARC1' ) !== false ) {
                        $has_dmarc = true;
                        break;
                    }
                }
            }
            $report['dmarc'] = [
                'title'    => 'DMARC Record',
                'status'   => $has_dmarc ? 'PASS' : 'WARNING',
                'severity' => $has_dmarc ? 'low' : 'medium',
                'message'  => $has_dmarc ? "DMARC record found." : "Missing DMARC record.",
                'fix'      => $has_dmarc ? '' : "Add a basic DMARC TXT record: v=DMARC1; p=none;"
            ];

            // 3c. MX Check (Can the domain receive mail?)
            $mx_records = dns_get_record( $domain, DNS_MX );
            $has_mx = !empty( $mx_records );
            $report['mx'] = [
                'title'    => 'MX Records',
                'status'   => $has_mx ? 'PASS' : 'FAIL',
                'severity' => $has_mx ? 'low' : 'high',
                'message'  => $has_mx ? "MX records valid." : "No MX records found. You cannot receive replies.",
                'fix'      => $has_mx ? '' : "Configure your domain's MX records to point to your email provider."
            ];
        }

        // --- CHECK 4: Actual Transmission Test (Optional) ---
        if ( $test_email ) {
            // Build the custom headers array to force the 'From' address
            $site_name = get_bloginfo('name') ? get_bloginfo('name') : 'WordPress';
            $custom_headers = array(
                'From: ' . $site_name . ' Diagnostic <' . $from_email . '>'
            );

            // Pass the headers as the 4th parameter in wp_mail
            $sent = wp_mail( $test_email, "Test Email from $domain", "If you see this, basic delivery is working.", $custom_headers );
            
            $report['send_test'] = [
                'title'    => 'Transmission Test',
                'status'   => $sent ? 'PASS' : 'FAIL',
                'severity' => $sent ? 'low' : 'critical',
                'message'  => $sent 
                    ? "WordPress attempted to send the email successfully." 
                    : "wp_mail() returned FALSE. The server refused to send the mail.",
                'fix'      => $sent ? "Check your spam folder ($test_email)." : "Contact your hosting provider."
            ];
        }

        return $report;
    }
    

    /**
     * Renders the diagnostic report in a modern Teal/Slate SaaS card format.
     * @param array $diagnostics The array returned from diagnose_email_health()
     */
    protected function render_email_diagnostic_report( $diagnostics ) {
        ?>
        <div class="wpts-diag-card">
            <div class="wpts-diag-header">
                <strong>🩺 <?php esc_html_e('Email Deliverability Diagnostic Results', 'wp-time-slots-booking-form'); ?></strong>
                <span><?php esc_html_e('Server & DNS configuration check', 'wp-time-slots-booking-form'); ?></span>
            </div>
            <table class="wpts-diag-table">
                <thead>
                    <tr>
                        <th style="width:22%;"><?php esc_html_e('Test', 'wp-time-slots-booking-form'); ?></th>
                        <th style="width:14%;"><?php esc_html_e('Status', 'wp-time-slots-booking-form'); ?></th>
                        <th><?php esc_html_e('Details & Recommendations', 'wp-time-slots-booking-form'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $diagnostics as $key => $data ) : 
                        $is_pass     = ($data['status'] === 'PASS');
                        $is_crit     = ($data['severity'] === 'critical');
                        $badge_class = $is_pass ? 'is-pass' : ($is_crit ? 'is-crit' : 'is-warn');
                        $icon        = $is_pass ? '✅' : ($is_crit ? '❌' : '⚠️');
                    ?>
                        <tr>
                            <td class="wpts-diag-test">
                                <?php echo esc_html( $data['title'] ); ?>
                            </td>
                            <td>
                                <span class="wpts-diag-badge <?php echo esc_attr( $badge_class ); ?>">
                                    <?php echo $icon . ' ' . esc_html( $data['status'] ); ?>
                                </span>
                            </td>
                            <td>
                                <div class="wpts-diag-msg"><?php echo esc_html( $data['message'] ); ?></div>
                                <?php if ( ! empty( $data['fix'] ) ) : ?>
                                    <div class="wpts-diag-fix">
                                        <strong>💡 <?php esc_html_e('Next Step:', 'wp-time-slots-booking-form'); ?></strong> <?php echo esc_html( $data['fix'] ); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }


    function codepeople_add_warning_banner($wp_admin_bar)
    {
        if (current_user_can('manage_options') && !empty($_GET["page"]) && in_array($_GET["page"], array('cp_timeslotsbooking_settings','cp_timeslotsbooking'), true))
        {
            if (isset($_POST['codepeople_warning_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['codepeople_warning_nonce'])), __FILE__))
            {         
                set_transient('codepeople_wpts_warning_css', -2, 0);        
            }
            $former_CSS_feature = get_option('CP_WPTSLOTSBK_CSS', '');
            $value = get_transient('codepeople_wpts_warning_css');
            if (intval($value) != -2 && $former_CSS_feature != '' && $former_CSS_feature != $this->old_css_placeholder)
            {
                ?>
                <div id="codepeople-warning-banner" class="wpts-warning-banner">
                    <div class="wpts-warning-banner-text">
                        ⚠️ <strong><?php esc_html_e('Warning:', 'wp-time-slots-booking-form'); ?></strong>
                        <?php esc_html_e('This plugin has legacy custom styles stored in an older format. Please review the updated method in the', 'wp-time-slots-booking-form'); ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=cp_timeslotsbooking_settings')); ?>"><?php esc_html_e('General Settings / Edit Styles', 'wp-time-slots-booking-form'); ?></a>
                        <?php esc_html_e('area.', 'wp-time-slots-booking-form'); ?>
                    </div>
                    <form method="post" class="wpts-warning-banner-form">
                        <button type="submit" class="wpts-warning-dismiss-btn">
                            <?php esc_html_e('OK, understood — dismiss notice', 'wp-time-slots-booking-form'); ?>
                        </button>
                        <input type="hidden" name="codepeople_warning_action" value="not-thanks" />
                        <input type="hidden" name="codepeople_warning_nonce" value="<?php echo esc_attr(wp_create_nonce(__FILE__)); ?>" />
                    </form>
                </div>
                <?php
            }
        }
        return;
    }
    
    
    /**
     * AJAX Handler: Persist AI Reply Assistant Opt-In State (Off / On)
     */
    public function handle_toggle_ai_reply_ajax() {
        check_ajax_referer( 'cptslotsb_reply_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Only site administrators can change this setting.', 'wp-time-slots-booking-form' ), 403 );
        }

        $enabled = ( isset( $_POST['enabled'] ) && intval( $_POST['enabled'] ) === 1 ) ? '1' : '0';
        update_option( 'cptslotsb_ai_reply_enabled', $enabled );

        wp_send_json_success( array( 'enabled' => ( $enabled === '1' ) ) );
    }    
    
    
    /**
     * AJAX Handler for Email Diagnostic
     */
    function handle_email_diagnostic_ajax() {
        // 1. Security Check
        check_ajax_referer('email_diag_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized access.');
        }

        $from_email = sanitize_email($_POST['from_email']);
        $to_email   = sanitize_email($_POST['to_email']);

        if (!is_email($to_email)) {
            wp_send_json_error('Invalid destination email address.');
        }

        // 3. Run the Improved Diagnostic
        // Note: Ensure your diagnose_email_health() function is accessible here
        $results = $this->diagnose_email_health($from_email, $to_email);

        // 5. Capture the HTML output
        ob_start();
        // Use the rendering function we built in the previous step
        $this->render_email_diagnostic_report($results);
        $html_output = ob_get_clean();

        wp_send_json_success(['html' => $html_output]);
    }    
    
    
    /**
     * AJAX Handler: Generate Reply with Free Keyless AI (Pollinations.ai)
     */
    public function handle_generate_ai_reply_ajax() {
        check_ajax_referer( 'cptslotsb_reply_nonce', 'nonce' );

        $cal_id = isset( $_POST['cal_id'] ) ? intval( $_POST['cal_id'] ) : 0;
        $has_access = current_user_can( 'manage_options' ) || ( $cal_id > 0 && method_exists( $this, 'check_current_user_access' ) && $this->check_current_user_access( $cal_id ) );
        if ( ! $has_access ) {
            wp_send_json_error( __( 'Unauthorized access.', 'wp-time-slots-booking-form' ), 403 );
        }
        
        if ( get_option( 'cptslotsb_ai_reply_enabled', '0' ) !== '1' ) {
            wp_send_json_error( __( 'AI Reply Assistant is disabled. Please turn it on first.', 'wp-time-slots-booking-form' ) );
        }

        if ( class_exists( 'CP_TimeSlotsBooking_GDPR' ) ) {
            $ai_gdpr_mode = CP_TimeSlotsBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' );
            if ( $ai_gdpr_mode === 'block' ) {
                wp_send_json_error( __( 'External AI transmission is disabled in GDPR & Privacy Settings.', 'wp-time-slots-booking-form' ) );
            }
        }

        $original_message = isset( $_POST['original_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['original_message'] ) ) : '';
        $instructions     = isset( $_POST['instructions'] ) && trim( $_POST['instructions'] ) !== ''
            ? sanitize_text_field( wp_unslash( $_POST['instructions'] ) )
            : 'Write a polite, helpful, and professional reply regarding their appointment booking.';

        if ( empty( $original_message ) ) {
            wp_send_json_error( __( 'Original booking message is empty.', 'wp-time-slots-booking-form' ) );
        }

        $site_name     = get_bloginfo( 'name' );
        $system_prompt = "You are a helpful customer support and booking assistant for '{$site_name}'. "
                       . "Draft a direct email reply to the customer's booking submission below. "
                       . "Follow the same language used by the customer unless instructed otherwise. "
                       . "Output ONLY the email body text without a 'Subject:' line.";

        $prompt_message = $original_message;
        if ( class_exists( 'CP_TimeSlotsBooking_GDPR' ) && CP_TimeSlotsBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' ) === 'redact' ) {
            $prompt_message = CP_TimeSlotsBooking_GDPR::sanitize_for_ai( $original_message );
        }
        $user_prompt = "Customer Booking Submission:\n{$prompt_message}\n\nAdmin Instructions for Reply:\n{$instructions}";

        $url = 'https://text.pollinations.ai/' . rawurlencode( $system_prompt . "\n\n" . $user_prompt );

        $response = wp_remote_get( $url, array(
            'timeout' => 30,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_site_url(),
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( 'Error connecting to AI service: ' . $response->get_error_message() );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = wp_remote_retrieve_body( $response );

        if ( $status_code !== 200 || empty( trim( $body ) ) ) {
            wp_send_json_error( 'AI service is temporarily busy (HTTP ' . $status_code . '). Please try again.' );
        }

        wp_send_json_success( array( 'reply' => trim( $body ) ) );
    }



    /**
     * AJAX Handler: Send Email Reply & Log it in the Database
     */
    public function handle_send_reply_ajax() {
        global $wpdb;
        check_ajax_referer( 'cptslotsb_reply_nonce', 'nonce' );

        $message_id = isset( $_POST['message_id'] ) ? intval( $_POST['message_id'] ) : 0;
        $subject    = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
        $reply_body = isset( $_POST['reply_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reply_body'] ) ) : '';

        if ( $message_id <= 0 ) {
            wp_send_json_error( __( 'Invalid booking ID.', 'wp-time-slots-booking-form' ), 400 );
        }

        $msg_row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}{$this->table_messages} WHERE id = %d",
            $message_id
        ) );
        if ( ! $msg_row ) {
            wp_send_json_error( __( 'Booking record not found.', 'wp-time-slots-booking-form' ), 404 );
        }

        $form_id    = intval( $msg_row->formid );
        $has_access = current_user_can( 'manage_options' ) || ( $form_id > 0 && method_exists( $this, 'check_current_user_access' ) && $this->check_current_user_access( $form_id ) );
        if ( ! $has_access ) {
            wp_send_json_error( __( 'Unauthorized access.', 'wp-time-slots-booking-form' ), 403 );
        }

        // Prevent replying to admin-blocked slots or GDPR-anonymized records
        $blocked_indicator = isset( $this->blocked_by_admin_indicator ) ? $this->blocked_by_admin_indicator : 'BLOCKED@BY.ADMIN';
        if ( (string) $msg_row->notifyto === $blocked_indicator ) {
            wp_send_json_error( __( 'Cannot reply to an admin-blocked slot.', 'wp-time-slots-booking-form' ), 400 );
        }
        $posted_data = ! empty( $msg_row->posted_data )
            ? @unserialize( $msg_row->posted_data, array( 'allowed_classes' => false ) )
            : array();
        if ( is_array( $posted_data ) && ! empty( $posted_data['gdpr_anonymized'] ) ) {
            wp_send_json_error( __( 'Cannot reply to an anonymized booking.', 'wp-time-slots-booking-form' ), 400 );
        }

        // Strictly derive recipient email from the stored booking record (never client-supplied $_POST['to_email'])
        $to_email = sanitize_email( (string) $msg_row->notifyto );
        if ( ! is_email( $to_email ) ) {
            wp_send_json_error( __( 'This booking does not have a valid recipient email address.', 'wp-time-slots-booking-form' ), 400 );
        }
        if ( empty( $subject ) || empty( $reply_body ) ) {
            wp_send_json_error( __( 'Subject and message body are required.', 'wp-time-slots-booking-form' ), 400 );
        }

        $from_email = sanitize_email( get_option( 'admin_email' ) );
        $from_name  = get_bloginfo( 'name' );

        if ( $form_id > 0 ) {
            $saved_item = $this->getId();
            $this->setId( $form_id );
            $configured_from = trim( $this->get_option( 'fp_from_email', '' ) );
            if ( is_email( $configured_from ) ) {
                $from_email = sanitize_email( $configured_from );
            }
            $configured_name = trim( $this->get_option( 'fp_from_name', '' ) );
            if ( ! empty( $configured_name ) ) {
                $from_name = $configured_name;
            }
            $this->setId( $saved_item );
        }

        $safe_from_name = trim( str_replace( array( "\r", "\n", '"' ), '', wp_strip_all_tags( (string) $from_name ) ) );
        if ( $safe_from_name === '' ) {
            $safe_from_name = $from_email;
        }

        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
            'From: "' . $safe_from_name . '" <' . $from_email . '>',
        );

        $sent = wp_mail( $to_email, $subject, $reply_body, $headers );

        if ( ! $sent ) {
            wp_send_json_error( __( 'wp_mail() failed to send the email. Please check your SMTP settings.', 'wp-time-slots-booking-form' ) );
        }

        // Append reply log to the booking record
        $updated_data = $msg_row->data . "\n--- Replied on " . current_time( 'Y-m-d H:i' ) . " ---\n" . $reply_body . "\n";
        $wpdb->update(
            $wpdb->prefix . $this->table_messages,
            array( 'data' => $updated_data ),
            array( 'id' => $message_id ),
            array( '%s' ),
            array( '%d' )
        );

        wp_send_json_success( __( 'Reply sent successfully!', 'wp-time-slots-booking-form' ) );
    }    
    

} // end class

// WIDGET CODE BELOW
require_once dirname( __FILE__ ).'/cp-widget.inc.php';


// Auxiliar functions
// ******************************************************************


function cptslotsb_cleanJSON ($str)
{
    $str = str_replace('&qquot;','"',$str);
    $str = str_replace('	',' ',$str);
    $str = str_replace("\n",'\n',$str);
    $str = str_replace("\r",'',$str);
    return $str;
}



         

    
?>