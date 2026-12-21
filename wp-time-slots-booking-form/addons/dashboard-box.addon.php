<?php
/*
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

require_once dirname( __FILE__ ).'/base.addon.php';

if( !class_exists( 'cptslotsb_DashboardWidget' ) )
{
    class cptslotsb_DashboardWidget extends cptslotsb_BaseAddon
    {

        /************* ADDON SYSTEM - ATTRIBUTES AND METHODS *************/
		protected $addonID = "addon-DashboardWidget-20181221";
		protected $name = "Dashboard Widget: Upcoming appointments";
		protected $description;
        protected $max_image_width = 250;
        public $category = ' Add-ons included in this plugin version';
        public $help = 'https://apphourbooking.dwbooster.com/images/articles/dashboard-documentation.png';		

		public function get_addon_form_settings( $form_id )
		{
			global $wpdb;
			// Insertion in database			
			
		} // end get_addon_form_settings



		/************************ ADDON CODE *****************************/

        /************************ ATTRIBUTES *****************************/


        /************************ CONSTRUCT *****************************/

        function __construct()
        {
			$this->description = "The add-on adds a widget to display a list of upcoming appointments in the dashboard welcome page.";
            // Check if the plugin is active
			if( !$this->addon_is_active() ) return;
                      
            add_action('wp_dashboard_setup', array($this, 'add_dashboard_widgets') );
        } // End __construct


        public function add_dashboard_widgets() {
            // Apply capability restriction
            $required_cap = get_option('cpappb_dashboard_capability', 'manage_options');
            if ( current_user_can( $required_cap ) ) {            
                wp_add_dashboard_widget('dashboard_widget', 'WP Time Slots Booking Form: Upcoming appointments', array($this, 'pp_DashboardWidget'));
            }
        }        

        /************************ PRIVATE METHODS *****************************/

	

		/************************ PUBLIC METHODS  *****************************/
        
        
		/**
         * print list
         */
		public function pp_DashboardWidget($atts = array())
		{
            global $wpdb, $cp_tslotsb_plugin;

            $required_cap = get_option( 'cpappb_dashboard_capability', 'manage_options' );
            if ( ! current_user_can( $required_cap ) ) {
                return;
            }

            if ( ! is_array( $atts ) ) {
                $atts = array();
            }
            extract( shortcode_atts( array(
	        	'calendar' => '',
	        	'showdelete' => '0',
                'columnlabels' => 'Time,Data',
	        	'columns' => 'TIME,data',
                'datefrom' => 'today',
                'dateto' => 'today +1 month',
                'paidonly' => "",
                'maxitems' => "10",
                'datelabel' => __('Date', 'wp-time-slots-booking-form'),
                'status' => "-1"
	        ), $atts ) ); 

            $maxitems = max( 1, intval( $maxitems ) );
            $calendar = intval( $calendar );
            
            $buffer = '<div style="font-weight:bold;margin-bottom:3px;">' . esc_html__( 'Next', 'wp-time-slots-booking-form' ) . ' ' . $maxitems . ' ' . esc_html__( 'upcoming appointments:', 'wp-time-slots-booking-form' ) . '</div>';
            wp_enqueue_script( "jquery" );
            
            // calculate dates
            $from = date("Y-m-d",strtotime($datefrom));
            $to = date("Y-m-d",strtotime($dateto));
        
            if ( $calendar > 0 ) {
                $events = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM `{$wpdb->prefix}{$cp_tslotsb_plugin->table_messages}` WHERE formid = %d ORDER BY `time` DESC",
                        $calendar
                    )
                );
            } else {
                $events = $wpdb->get_results(
                    "SELECT * FROM `{$wpdb->prefix}{$cp_tslotsb_plugin->table_messages}` ORDER BY `time` DESC"
                );
            }

            // pre-select time-slots
            $selection = array();            
            foreach($events as $item)
            {        
                $data = @unserialize($item->posted_data, array('allowed_classes' => false));
                if (!is_array($data) || empty($data['apps']) || !is_array($data['apps'])) continue;
                if (!$paidonly || !empty($data['paid']))
                {
                    foreach($data["apps"] as $app)                                       
                        if ($app["date"] >= $from && $app["date"] <= $to && ($status == '-1' || $status == $app["cancelled"]) 
						   && $app["cancelled"] != 'Cancelled' && $app["cancelled"] != 'Cancelled by customer')
                        {                      
                            $selection[] = array($app["date"]." ".$app["slot"], $app["date"], $app["slot"], $data, sanitize_email($item->notifyto), $item->data, $app["cancelled"], (isset($app["service"]) ? $app["service"] : ''), intval($item->id) );
                        }    
                }
            }
        
            // order time-slots
            usort( $selection, function( $a, $b ) {
                return strcmp( (string) $a[0], (string) $b[0] );
            } );        
            
            // clean fields IDs
            $fields = explode(",",trim($columns));
            for($j=0; $j<count($fields); $j++)
                $fields[$j] = strtolower(trim($fields[$j]));            
     
            $columnlabels = explode(",", $columnlabels);
            $columns = explode(",", $columns);

            if ( empty( $selection ) )
            {
                $buffer .= esc_html__( 'No upcoming appointments found', 'wp-time-slots-booking-form' );
                echo $cp_tslotsb_plugin->clean_sanitize($buffer);
                return;
            }
  
            $buffer .= '<style>.cptslotsbtable {  border-collapse: collapse;border-spacing: 0;width: 100%;} .cptslotsbtable .cptslotsbth { padding-left: 8px; text-align: left; border: 1px solid #999; background-color:#BDD7EE; } .cptslotsbtable .cptslotsbth th, .cptslotsbtable td {border: 1px solid #999;text-align: left;padding: 8px;word-break: normal; }.cptslotsbheadermth,.cptslotsbheadermtd{ padding-left: 8px; text-align: left; border: 1px solid #999 !important; background-color:#F8CBAD ;}</style>';            
            

            // list data rows
            $colnum = 0;
            $lastdate = '';
            $printed_one = false;
            for($i=0; $i<count($selection) && $i<$maxitems; $i++)
            {
                $colnum++;
                if ($lastdate != $selection[$i][1])
                {
                    $printed_one = true;
                    if ($lastdate != '') $buffer .= '</table></div>';
                    $lastdate = $selection[$i][1];
                    $buffer .= '<div style="overflow-x:auto;"><table class="cptslotsbtable"><tr>';                    
                    // list header rows
                    $buffer .= '<th class="cptslotsbheadermth">'.esc_html($datelabel).'</th>';
                    $buffer .= '<td class="cptslotsbheadermtd" nowrap>'.esc_html($lastdate).'</td>';
                    $buffer .= '</tr><tr>';
                    $colnum = 0;
                    foreach ($columnlabels as $item)
                    {
                        $colnum++;
                        $buffer .= '<th class="cptslotsbheader'.intval($colnum).' cptslotsbth">'.esc_html(trim($item)).'</th>';
                    }
                    if ($showdelete)
                        $buffer .= '<th class="cptslotsbheader'.intval($colnum++).' cptslotsbth"></th>';
                    $buffer .= '</tr>';                       
                }
                $buffer .= '<tr class="'.($selection[$i][6]!=''?' cptslotsb_cancelled':'').'">';            
                for($j=0; $j<count($fields); $j++)
                {    
                   switch ($fields[$j]) {
                        case 'date':
                            $value = esc_html($selection[$i][1]);
                            break;
                        case 'time':
                            $value = esc_html($selection[$i][2]);
                            break;
                        case 'email':
                            $value = esc_html(sanitize_email($selection[$i][4]))."&nbsp;";
                            break;  
                        case 'service':
                            $value = esc_html($selection[$i][7])."&nbsp;";
                            break;                         
                        case 'cancelled':
                            if ($selection[$i][6] == '') 
                                $value = esc_html__('Approved','wp-time-slots-booking-form');
                            else
                                $value = esc_html($selection[$i][6]);
                            $value .= '&nbsp;';
                            break;                         
                        case 'data':
                            $data_pos = strpos( (string) $selection[$i][5], "\n\n" );
                            $data_str = ( false !== $data_pos ) ? substr( (string) $selection[$i][5], $data_pos + 2 ) : (string) $selection[$i][5];
                            $value = esc_html($data_str);
                            break;    
                        case 'paid':
                            $value = (!empty($selection[$i][3]['paid'])?esc_html__('Yes','wp-time-slots-booking-form'):'&nbsp;');
                            break;
                        default:
                            $field_val = isset($selection[$i][3][$fields[$j]]) ? $selection[$i][3][$fields[$j]] : '';
                            if ( is_array( $field_val ) ) {
                                $field_val = implode( ', ', array_map( 'strval', array_filter( $field_val, 'is_scalar' ) ) );
                            }
                            $value = ($field_val === '' ? '&nbsp;' : esc_html((string) $field_val) . '&nbsp;');
                    }         
                    $buffer .= '<td class="cptslotsbcol'.intval($colnum).'">'.$this->make_links_clickable(trim($value), isset ($selection[$i][3][$fields[$j]]) && is_array(@$selection[$i][3][$fields[$j]]) ).'</td>';                
                }
                if ($showdelete)
                    $buffer .= '<td class="cptslotsbcol'.intval($colnum++).'">[<a href="javascript:cptslotsb_deleteitem('.intval($selection[$i][8]).');">'.esc_html__('delete','wp-time-slots-booking-form').'</a>]</td>';
                $buffer .= '</tr>';               
            }   

            if ($printed_one) $buffer .= '</table></div>';
            
            echo $cp_tslotsb_plugin->clean_sanitize($buffer);            
  
		} // end pp_DashboardWidget


        private function make_links_clickable($text, $is_upload)
        {
            return preg_replace_callback(
                '!(((f|ht)tp(s)?://)[-a-zA-Zа-яА-Я()0-9@:%_+.~#?&;//=]+)!iu',
                function ( $matches ) use ( $is_upload ) {
                    $raw_url = html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' );
                    $url     = esc_url( $raw_url );
                    if ( $url === '' ) {
                        return $matches[0];
                    }
                    $label = $is_upload ? basename( $raw_url ) : $raw_url;
                    return '<a href="' . $url . '" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
                },
                (string) $text
            );
        }


    } // End Class

    // Main add-on code
    $cptslotsb_DashboardWidget_obj = new cptslotsb_DashboardWidget();

	// Add addon object to the objects list
	global $cptslotsb_addons_objs_list;
	$cptslotsb_addons_objs_list[ $cptslotsb_DashboardWidget_obj->get_addon_id() ] = $cptslotsb_DashboardWidget_obj;
}

