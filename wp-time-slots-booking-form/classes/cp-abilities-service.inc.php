<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless domain service backing WP Time Slots Booking Form Abilities API (Phase 1 Read-Only + Phase 2 Write).
 *
 * All methods accept structured arrays, never read $_POST/$_GET, never echo or call exit(),
 * and return plain associative arrays or WP_Error objects.
 */
class CP_TimeSlotsBooking_Abilities_Service {

	/** @var CP_TimeSlotsBookingPlugin */
	private $plugin;

	/** @var CP_TimeSlotsBooking_Availability */
	private $availability;

	/** Weekday labels aligned with JS/PHP day index (0=Sunday..6=Saturday). */
	const WEEKDAY_NAMES = array(
		0 => 'Sunday',
		1 => 'Monday',
		2 => 'Tuesday',
		3 => 'Wednesday',
		4 => 'Thursday',
		5 => 'Friday',
		6 => 'Saturday',
	);

	public function __construct(
		CP_TimeSlotsBookingPlugin $plugin,
		CP_TimeSlotsBooking_Availability $availability
	) {
		$this->plugin       = $plugin;
		$this->availability = $availability;
	}

	// =========================================================================
	// Access Control Helpers (used by permission_callback & defense-in-depth)
	// =========================================================================

	/**
	 * Return all calendar IDs the current WordPress user is allowed to access.
	 *
	 * @return int[]
	 */
	public function get_accessible_calendar_ids() {
		global $wpdb;

		if ( ! is_user_logged_in() ) {
			return array();
		}

		$table = $wpdb->prefix . $this->plugin->table_items;

		if ( current_user_can( 'manage_options' ) ) {
			$ids = $wpdb->get_col( "SELECT id FROM {$table} ORDER BY id ASC" );
			return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
		}

		$current_user_id = get_current_user_id();
		if ( $current_user_id <= 0 ) {
			return array();
		}

		$rows = $wpdb->get_results( "SELECT id, cp_user_access FROM {$table} ORDER BY id ASC" );
		$ids  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( empty( $row->cp_user_access ) || ! is_string( $row->cp_user_access ) ) {
					continue;
				}
				$allowed = @unserialize( $row->cp_user_access, array( 'allowed_classes' => false ) );
				if ( is_array( $allowed ) && in_array( $current_user_id, array_map( 'intval', $allowed ), true ) ) {
					$ids[] = intval( $row->id );
				}
			}
		}

		return $ids;
	}

	/**
	 * Whether the current user can access at least one calendar (used during ability discovery).
	 *
	 * @return bool
	 */
	public function can_access_any_calendar() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return ! empty( $this->get_accessible_calendar_ids() );
	}

	/**
	 * Permission helper for admin-only abilities (e.g. creating calendars).
	 *
	 * @return bool
	 */
	public function can_manage_options() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Permission helper for abilities taking an optional or required calendar_id.
	 *
	 * @param mixed $input
	 * @return bool
	 */
	public function can_access_calendar_input( $input = null ) {
		if ( ! is_array( $input ) || empty( $input['calendar_id'] ) ) {
			return $this->can_access_any_calendar();
		}
		return (bool) $this->plugin->check_current_user_access( intval( $input['calendar_id'] ) );
	}

	/**
	 * Permission helper for abilities targeting a specific booking_id.
	 *
	 * @param mixed $input
	 * @return bool
	 */
	public function can_access_booking_input( $input = null ) {
		global $wpdb;

		if ( ! is_array( $input ) || empty( $input['booking_id'] ) ) {
			return $this->can_access_any_calendar();
		}

		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$booking_id = intval( $input['booking_id'] );
		if ( $booking_id <= 0 ) {
			return false;
		}

		$table   = $wpdb->prefix . $this->plugin->table_messages;
		$form_id = $wpdb->get_var( $wpdb->prepare( "SELECT formid FROM {$table} WHERE id = %d", $booking_id ) );
		if ( $form_id === null ) {
			return false;
		}

		return (bool) $this->plugin->check_current_user_access( intval( $form_id ) );
	}

	// =========================================================================
	// Privacy / PII Redaction Helpers
	// =========================================================================

	/**
	 * Determine whether customer PII should be redacted in ability responses.
	 *
	 * Precedence:
	 * 1. Explicit option `cptslotsb_mcp_redact_pii` ('1' or '0') if configured.
	 * 2. Fallback to GDPR `ai_gdpr_mode` setting ('redact' or 'block' => true).
	 * 3. Filterable via `cptslotsb_abilities_redact_pii`.
	 *
	 * @return bool
	 */
	public function should_redact_pii() {
		$explicit = get_option( 'cptslotsb_mcp_redact_pii', null );
		if ( $explicit !== null && $explicit !== '' ) {
			$redact = ( $explicit === '1' || $explicit === true );
		} elseif ( class_exists( 'CP_TimeSlotsBooking_GDPR' ) && method_exists( 'CP_TimeSlotsBooking_GDPR', 'get_setting' ) ) {
			$mode   = CP_TimeSlotsBooking_GDPR::get_setting( 'ai_gdpr_mode', 'redact' );
			$redact = ( $mode !== 'allow' );
		} else {
			$redact = true;
		}

		return (bool) apply_filters( 'cptslotsb_abilities_redact_pii', $redact );
	}

	private function redact_text( $text, $redact ) {
		$text = (string) $text;
		if ( ! $redact || $text === '' ) {
			return $text;
		}
		if ( class_exists( 'CP_TimeSlotsBooking_GDPR' ) && method_exists( 'CP_TimeSlotsBooking_GDPR', 'sanitize_for_ai' ) ) {
			return (string) CP_TimeSlotsBooking_GDPR::sanitize_for_ai( $text );
		}
		// Fallback regex scrubbing if GDPR class is unavailable.
		$text = preg_replace( '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', '[REDACTED_EMAIL]', $text );
		$text = preg_replace( '/\b(?:\d{1,3}\.){3}\d{1,3}\b/', '[REDACTED_IP]', $text );
		$text = preg_replace( '/(?<!\d)(?:\+?\d[\d\s().\-]{7,}\d)(?!\d)/', '[REDACTED_PHONE]', $text );
		return $text;
	}

	private function redact_email( $email, $redact ) {
		$email = (string) $email;
		if ( $email === '' || ! $redact ) {
			return $email;
		}
		return '[REDACTED_EMAIL]';
	}

	// =========================================================================
	// Ability 1: wp-time-slots/list-calendars
	// =========================================================================

	/**
	 * List all booking calendars accessible to the current user.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function list_calendars( $input = array() ) {
		global $wpdb;

		$input          = is_array( $input ) ? $input : array();
		$accessible_ids = $this->get_accessible_calendar_ids();

		if ( empty( $accessible_ids ) ) {
			return array(
				'total'     => 0,
				'calendars' => array(),
			);
		}

		$search = isset( $input['search'] ) ? trim( sanitize_text_field( (string) $input['search'] ) ) : '';

		$items_table    = $wpdb->prefix . $this->plugin->table_items;
		$messages_table = $wpdb->prefix . $this->plugin->table_messages;

		$placeholders = implode( ',', array_fill( 0, count( $accessible_ids ), '%d' ) );
		$sql          = "SELECT * FROM {$items_table} WHERE id IN ({$placeholders})";
		$params       = $accessible_ids;

		if ( $search !== '' ) {
			$sql     .= ' AND form_name LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$sql .= ' ORDER BY id ASC';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		// Fetch booking counts per calendar in a single grouped query.
		$counts_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT formid, COUNT(id) AS total_count FROM {$messages_table} WHERE formid IN ({$placeholders}) GROUP BY formid",
				$accessible_ids
			)
		);
		$counts_map = array();
		if ( is_array( $counts_rows ) ) {
			foreach ( $counts_rows as $cr ) {
				$counts_map[ intval( $cr->formid ) ] = intval( $cr->total_count );
			}
		}

		$calendars = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$cal_id  = intval( $row->id );
				$raw     = ! empty( $row->form_structure ) ? $row->form_structure : CP_TSLOTSBOOK_DEFAULT_form_structure;
				$decoded = json_decode( $this->availability->clean_json_string( $raw ) );
				$fields  = ( is_array( $decoded ) && isset( $decoded[0] ) && is_array( $decoded[0] ) ) ? $decoded[0] : array();

				$fslots_list = $this->availability->get_all_fslots_fields( $fields );
				$primary     = ! empty( $fslots_list ) ? $fslots_list[0] : null;

				$working_days    = array();
				$max_capacity    = 0;
				$pricing_enabled = false;
				$currency_format = '$ {0}';
				$min_slots       = 1;
				$max_slots       = 0;

				if ( $primary ) {
					$wd = $this->availability->normalize_working_dates( isset( $primary->working_dates ) ? $primary->working_dates : null );
					foreach ( $wd as $dow => $is_open ) {
						if ( $is_open && isset( self::WEEKDAY_NAMES[ $dow ] ) ) {
							$working_days[] = self::WEEKDAY_NAMES[ $dow ];
						}
					}

					$slotsavail = $this->availability->normalize_slotsavail( isset( $primary->slotsavail ) ? $primary->slotsavail : null );
					foreach ( $slotsavail as $day_slots ) {
						if ( is_array( $day_slots ) ) {
							foreach ( $day_slots as $s ) {
								$c = intval( is_object( $s ) ? ( isset( $s->c ) ? $s->c : 0 ) : ( isset( $s['c'] ) ? $s['c'] : 0 ) );
								if ( $c > $max_capacity ) {
									$max_capacity = $c;
								}
							}
						}
					}

					$pricing_enabled = ! empty( $primary->showTotalCost );
					$currency_format = isset( $primary->showTotalCostFormat ) ? (string) $primary->showTotalCostFormat : '$ {0}';
					$min_slots       = max( 1, intval( isset( $primary->min_quantity ) ? $primary->min_quantity : 1 ) );
					$max_slots       = intval( isset( $primary->max_quantity ) ? $primary->max_quantity : 0 );
				}

				$default_status = trim( (string) $row->defaultstatus );
				if ( $default_status === '' ) {
					$default_status = 'Approved';
				}

				$calendars[] = array(
					'calendar_id'           => $cal_id,
					'name'                  => (string) $row->form_name,
					'shortcode'             => sprintf( '[%s id="%d"]', $this->plugin->shorttag, $cal_id ),
					'date_format'           => ! empty( $row->date_format ) ? (string) $row->date_format : ( $primary && ! empty( $primary->dateFormat ) ? (string) $primary->dateFormat : 'mm/dd/yy' ),
					'default_status'        => $default_status,
					'working_days'          => $working_days,
					'max_slot_capacity'     => $max_capacity,
					'min_slots_per_booking' => $min_slots,
					'max_slots_per_booking' => $max_slots,
					'pricing_enabled'       => $pricing_enabled,
					'currency_format'       => $currency_format,
					'fslots_fields_count'   => count( $fslots_list ),
					'total_bookings'        => isset( $counts_map[ $cal_id ] ) ? $counts_map[ $cal_id ] : 0,
				);
			}
		}

		return array(
			'total'     => count( $calendars ),
			'calendars' => $calendars,
		);
	}

	// =========================================================================
	// Ability 2: wp-time-slots/get-calendar-config
	// =========================================================================

	/**
	 * Return a clean, structured configuration summary for a single calendar.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function get_calendar_config( $input = array() ) {
		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to access this calendar.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$loaded = $this->availability->load_calendar( $calendar_id );
		if ( is_wp_error( $loaded ) ) {
			return $loaded;
		}

		$row    = $loaded['row'];
		$fields = $loaded['fields'];
		$meta   = $loaded['meta'];

		$schedules   = array();
		$form_fields = array();

		foreach ( $fields as $field ) {
			if ( ! is_object( $field ) || empty( $field->ftype ) ) {
				continue;
			}

			if ( $field->ftype === 'fslots' ) {
				$schedules[] = $this->format_fslots_config( $field );
			} else {
				$entry = array(
					'name'     => isset( $field->name ) ? (string) $field->name : '',
					'type'     => (string) $field->ftype,
					'title'    => isset( $field->title ) ? wp_strip_all_tags( (string) $field->title ) : '',
					'required' => ! empty( $field->required ),
				);
				if ( isset( $field->choices ) && is_array( $field->choices ) ) {
					$entry['choices'] = array_values( array_map( 'wp_strip_all_tags', $field->choices ) );
				}
				$form_fields[] = $entry;
			}
		}

		$default_status = trim( (string) $row->defaultstatus );
		if ( $default_status === '' ) {
			$default_status = 'Approved';
		}

		return array(
			'calendar_id'   => intval( $row->id ),
			'name'          => (string) $row->form_name,
			'shortcode'     => sprintf( '[%s id="%d"]', $this->plugin->shorttag, intval( $row->id ) ),
			'timezone'      => wp_timezone_string(),
			'settings'      => array(
				'date_format'              => ! empty( $row->date_format ) ? (string) $row->date_format : 'mm/dd/yy',
				'calendar_language'        => (string) $row->calendar_language,
				'default_status'           => $default_status,
				'default_paid_status'      => (string) $row->defaultpaidstatus,
				'customer_copy_enabled'    => ( (string) $row->cu_enable_copy_to_user === 'true' ),
				'customer_email_field'     => (string) $row->cu_user_email_field,
				'captcha_enabled'          => ( (string) $row->cv_enable_captcha !== 'false' && ! empty( $row->cv_enable_captcha ) ),
				'scheduled_report_enabled' => ( (string) $row->rep_enable === 'yes' ),
				'form_template'            => isset( $meta->formtemplate ) ? (string) $meta->formtemplate : '',
			),
			'schedules'     => $schedules,
			'form_fields'   => $form_fields,
			'valid_statuses' => $this->plugin->get_status_list(),
		);
	}

	private function format_fslots_config( $field ) {
		$working_dates = $this->availability->normalize_working_dates( isset( $field->working_dates ) ? $field->working_dates : null );
		$slotsavail    = $this->availability->normalize_slotsavail( isset( $field->slotsavail ) ? $field->slotsavail : null );
		$military      = ( ! isset( $field->militaryTime ) || intval( $field->militaryTime ) !== 0 );

		$weekly_schedule = array();
		for ( $dow = 0; $dow < 7; $dow++ ) {
			$key       = 'd' . $dow;
			$raw_slots = isset( $slotsavail[ $key ] ) && is_array( $slotsavail[ $key ] ) ? $slotsavail[ $key ] : array();
			$formatted = array();

			foreach ( $raw_slots as $s ) {
				$h1  = intval( is_object( $s ) ? ( isset( $s->h1 ) ? $s->h1 : 0 ) : ( isset( $s['h1'] ) ? $s['h1'] : 0 ) );
				$m1  = intval( is_object( $s ) ? ( isset( $s->m1 ) ? $s->m1 : 0 ) : ( isset( $s['m1'] ) ? $s['m1'] : 0 ) );
				$cap = max( 0, intval( is_object( $s ) ? ( isset( $s->c ) ? $s->c : 0 ) : ( isset( $s['c'] ) ? $s['c'] : 0 ) ) );
				$p   = intval( is_object( $s ) ? ( isset( $s->p ) ? $s->p : 0 ) : ( isset( $s['p'] ) ? $s['p'] : 0 ) );

				$formatted[] = array(
					'time'         => sprintf( '%02d:%02d', $h1, $m1 ),
					'display_time' => $this->availability->format_slot_time( $h1, $m1, $military ),
					'capacity'     => $cap,
					'price_index'  => $p,
				);
			}

			usort(
				$formatted,
				function ( $a, $b ) {
					return strcmp( $a['time'], $b['time'] );
				}
			);

			$weekly_schedule[] = array(
				'day_of_week' => $dow,
				'day_name'    => self::WEEKDAY_NAMES[ $dow ],
				'is_working'  => (bool) $working_dates[ $dow ],
				'slots'       => $formatted,
			);
		}

		$special_dates = array();
		if ( isset( $field->slots_special ) && is_array( $field->slots_special ) ) {
			foreach ( $field->slots_special as $sp ) {
				if ( ! is_object( $sp ) || empty( $sp->type ) ) {
					continue;
				}
				$sp_slots = array();
				if ( isset( $sp->slots ) && is_array( $sp->slots ) ) {
					foreach ( $sp->slots as $s ) {
						$h1  = intval( is_object( $s ) ? ( isset( $s->h1 ) ? $s->h1 : 0 ) : ( isset( $s['h1'] ) ? $s['h1'] : 0 ) );
						$m1  = intval( is_object( $s ) ? ( isset( $s->m1 ) ? $s->m1 : 0 ) : ( isset( $s['m1'] ) ? $s['m1'] : 0 ) );
						$cap = max( 0, intval( is_object( $s ) ? ( isset( $s->c ) ? $s->c : 0 ) : ( isset( $s['c'] ) ? $s['c'] : 0 ) ) );
						$p   = intval( is_object( $s ) ? ( isset( $s->p ) ? $s->p : 0 ) : ( isset( $s['p'] ) ? $s['p'] : 0 ) );

						$sp_slots[] = array(
							'time'         => sprintf( '%02d:%02d', $h1, $m1 ),
							'display_time' => $this->availability->format_slot_time( $h1, $m1, $military ),
							'capacity'     => $cap,
							'price_index'  => $p,
						);
					}
				}
				$special_dates[] = array(
					'date'  => (string) $sp->type,
					'slots' => $sp_slots,
				);
			}
		}

		$quantity_fields = array();
		for ( $q = 1; $q <= 5; $q++ ) {
			$q_prop = 'quantity' . $q;
			$l_prop = 'label' . $q;
			$max_q  = isset( $field->$q_prop ) ? intval( $field->$q_prop ) : 1;
			if ( $q === 1 || $max_q > 1 ) {
				$quantity_fields[] = array(
					'index'   => $q,
					'label'   => isset( $field->$l_prop ) ? (string) $field->$l_prop : '',
					'max_qty' => $max_q,
					'min_qty' => ( $q === 1 && isset( $field->quantity1start ) ) ? intval( $field->quantity1start ) : ( $q === 1 ? 1 : 0 ),
				);
			}
		}

		$pricing_tiers = array();
		if ( isset( $field->prices ) && is_array( $field->prices ) ) {
			foreach ( $field->prices as $idx => $tier ) {
				if ( ! is_object( $tier ) ) {
					continue;
				}
				$pricing_tiers[] = array(
					'price_index' => intval( $idx ),
					'name'        => isset( $tier->name ) ? (string) $tier->name : 'default',
					'price1'      => isset( $tier->price1 ) && is_array( $tier->price1 ) ? array_map( 'floatval', $tier->price1 ) : array(),
					'price2'      => isset( $tier->price2 ) && is_array( $tier->price2 ) ? array_map( 'floatval', $tier->price2 ) : array(),
					'price3'      => isset( $tier->price3 ) && is_array( $tier->price3 ) ? array_map( 'floatval', $tier->price3 ) : array(),
					'price4'      => isset( $tier->price4 ) && is_array( $tier->price4 ) ? array_map( 'floatval', $tier->price4 ) : array(),
					'price5'      => isset( $tier->price5 ) && is_array( $tier->price5 ) ? array_map( 'floatval', $tier->price5 ) : array(),
				);
			}
		}

		$blackout_map = $this->availability->parse_invalid_dates( isset( $field->invalidDates ) ? (string) $field->invalidDates : '' );

		return array(
			'field_name'            => isset( $field->name ) ? (string) $field->name : 'fieldname1',
			'title'                 => isset( $field->title ) ? wp_strip_all_tags( (string) $field->title ) : '',
			'military_time'         => $military,
			'min_date_rule'         => isset( $field->minDate ) ? (string) $field->minDate : '',
			'max_date_rule'         => isset( $field->maxDate ) ? (string) $field->maxDate : '',
			'min_slots_per_booking' => max( 1, intval( isset( $field->min_quantity ) ? $field->min_quantity : 1 ) ),
			'max_slots_per_booking' => intval( isset( $field->max_quantity ) ? $field->max_quantity : 0 ),
			'pricing_enabled'       => ! empty( $field->showTotalCost ),
			'flat_price'            => ! empty( $field->flatPrice ),
			'currency_format'       => isset( $field->showTotalCostFormat ) ? (string) $field->showTotalCostFormat : '$ {0}',
			'quantity_fields'       => $quantity_fields,
			'pricing_tiers'         => $pricing_tiers,
			'weekly_schedule'       => $weekly_schedule,
			'special_dates'         => $special_dates,
			'blackout_dates'        => array_keys( $blackout_map ),
		);
	}

	// =========================================================================
	// Ability 3: wp-time-slots/get-available-slots
	// =========================================================================

	/**
	 * Query real-time slot availability over a date range.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function get_available_slots( $input = array() ) {
		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to access this calendar.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$today     = current_datetime()->format( 'Y-m-d' );
		$date_from = ! empty( $input['date_from'] ) ? (string) $input['date_from'] : $today;
		$date_to   = ! empty( $input['date_to'] )
			? (string) $input['date_to']
			: current_datetime()->modify( '+7 days' )->format( 'Y-m-d' );

		$args = array(
			'field_name'          => isset( $input['field_name'] ) ? sanitize_key( $input['field_name'] ) : '',
			'quantity'            => isset( $input['quantity'] ) ? max( 1, intval( $input['quantity'] ) ) : 1,
			'include_unavailable' => ! empty( $input['include_unavailable'] ),
			'include_closed_days' => ! empty( $input['include_closed_days'] ),
			'ignore_min_max'      => ! empty( $input['ignore_min_max'] ),
		);

		if ( ! empty( $input['quantities'] ) && is_array( $input['quantities'] ) ) {
			$args['quantities'] = array_map( 'intval', $input['quantities'] );
		}

		return $this->availability->get_availability( $calendar_id, $date_from, $date_to, $args );
	}

	// =========================================================================
	// Ability 4: wp-time-slots/find-next-available-dates
	// =========================================================================

	/**
	 * Find the next N open dates for a calendar starting from a given date.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function find_next_available_dates( $input = array() ) {
		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to access this calendar.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$count = isset( $input['count'] ) ? max( 1, min( 31, intval( $input['count'] ) ) ) : 5;
		$args  = array(
			'field_name'     => isset( $input['field_name'] ) ? sanitize_key( $input['field_name'] ) : '',
			'quantity'       => isset( $input['quantity'] ) ? max( 1, intval( $input['quantity'] ) ) : 1,
			'ignore_min_max' => ! empty( $input['ignore_min_max'] ),
		);

		if ( ! empty( $input['start_date'] ) ) {
			$args['start_date'] = (string) $input['start_date'];
		}
		if ( ! empty( $input['quantities'] ) && is_array( $input['quantities'] ) ) {
			$args['quantities'] = array_map( 'intval', $input['quantities'] );
		}

		return $this->availability->find_next_available_dates( $calendar_id, $count, $args );
	}

	// =========================================================================
	// Ability 5: wp-time-slots/list-bookings
	// =========================================================================

	/**
	 * List and filter bookings with pagination and privacy controls.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function list_bookings( $input = array() ) {
		global $wpdb;

		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( $calendar_id > 0 ) {
			if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
				return new WP_Error(
					'forbidden',
					__( 'You do not have permission to access this calendar.', 'wp-time-slots-booking-form' ),
					array( 'status' => 403 )
				);
			}
			$target_ids = array( $calendar_id );
		} else {
			$target_ids = $this->get_accessible_calendar_ids();
		}

		$limit  = isset( $input['limit'] ) ? max( 1, min( 100, intval( $input['limit'] ) ) ) : 25;
		$offset = isset( $input['offset'] ) ? max( 0, intval( $input['offset'] ) ) : 0;
		$redact = $this->should_redact_pii();

		if ( empty( $target_ids ) ) {
			return array(
				'total'        => 0,
				'limit'        => $limit,
				'offset'       => $offset,
				'has_more'     => false,
				'pii_redacted' => $redact,
				'bookings'     => array(),
			);
		}

		$tz             = wp_timezone();
		$date_from      = ! empty( $input['date_from'] ) ? trim( (string) $input['date_from'] ) : '';
		$date_to        = ! empty( $input['date_to'] ) ? trim( (string) $input['date_to'] ) : '';
		$submitted_from = ! empty( $input['submitted_from'] ) ? trim( (string) $input['submitted_from'] ) : '';
		$submitted_to   = ! empty( $input['submitted_to'] ) ? trim( (string) $input['submitted_to'] ) : '';

		foreach ( array( 'date_from' => $date_from, 'date_to' => $date_to, 'submitted_from' => $submitted_from, 'submitted_to' => $submitted_to ) as $k => $v ) {
			if ( $v !== '' && ! $this->availability->parse_iso_date( $v, $tz ) ) {
				return new WP_Error(
					'invalid_date_format',
					sprintf( __( '%s must be a valid YYYY-MM-DD date.', 'wp-time-slots-booking-form' ), $k ),
					array( 'status' => 400 )
				);
			}
		}

		$status_filter   = isset( $input['status'] ) ? trim( sanitize_text_field( (string) $input['status'] ) ) : 'All';
		$paid_filter     = isset( $input['paid'] ) ? strtolower( trim( (string) $input['paid'] ) ) : 'all';
		$search          = isset( $input['search'] ) ? trim( sanitize_text_field( (string) $input['search'] ) ) : '';
		$include_blocked = ! isset( $input['include_blocked'] ) || (bool) $input['include_blocked'];

		$calendar_names = $this->get_calendar_name_map( $target_ids );

		$table        = $wpdb->prefix . $this->plugin->table_messages;
		$placeholders = implode( ',', array_fill( 0, count( $target_ids ), '%d' ) );
		$where        = array( "formid IN ({$placeholders})" );
		$params       = $target_ids;

		if ( $submitted_from !== '' ) {
			$where[]  = '`time` >= %s';
			$params[] = $submitted_from . ' 00:00:00';
		}
		if ( $submitted_to !== '' ) {
			$where[]  = '`time` <= %s';
			$params[] = $submitted_to . ' 23:59:59';
		}
		if ( $search !== '' ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(data LIKE %s OR posted_data LIKE %s OR notifyto LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		if ( ! $include_blocked ) {
			$where[]  = 'notifyto != %s';
			$params[] = $this->plugin->blocked_by_admin_indicator;
		}

		$sql  = "SELECT id, formid, time, notifyto, data, posted_data, whoadded FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY `time` DESC, id DESC';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		$matched = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$booking = $this->normalize_booking_row( $row, $calendar_names, $redact, false );

				if ( ! $this->booking_matches_filters( $booking, $date_from, $date_to, $status_filter, $paid_filter ) ) {
					continue;
				}

				$matched[] = $booking;
			}
		}

		$total = count( $matched );
		$slice = array_slice( $matched, $offset, $limit );

		return array(
			'total'        => $total,
			'limit'        => $limit,
			'offset'       => $offset,
			'has_more'     => ( $offset + count( $slice ) ) < $total,
			'pii_redacted' => $redact,
			'bookings'     => array_values( $slice ),
		);
	}

	// =========================================================================
	// Ability 6: wp-time-slots/get-booking
	// =========================================================================

	/**
	 * Fetch complete structured details of a single booking by ID.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function get_booking( $input = array() ) {
		global $wpdb;

		$input      = is_array( $input ) ? $input : array();
		$booking_id = isset( $input['booking_id'] ) ? intval( $input['booking_id'] ) : 0;

		if ( $booking_id <= 0 ) {
			return new WP_Error(
				'invalid_booking_id',
				__( 'booking_id must be a positive integer.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$table = $wpdb->prefix . $this->plugin->table_messages;
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, formid, time, notifyto, data, posted_data, whoadded FROM {$table} WHERE id = %d",
				$booking_id
			)
		);

		if ( ! $row ) {
			return new WP_Error(
				'booking_not_found',
				__( 'Booking not found.', 'wp-time-slots-booking-form' ),
				array( 'status' => 404 )
			);
		}

		if ( ! $this->plugin->check_current_user_access( intval( $row->formid ) ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to access this booking.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$redact         = $this->should_redact_pii();
		$calendar_names = $this->get_calendar_name_map( array( intval( $row->formid ) ) );
		$booking        = $this->normalize_booking_row( $row, $calendar_names, $redact, true );

		$booking['pii_redacted'] = $redact;

		return $booking;
	}

	// =========================================================================
	// Ability 7: wp-time-slots/get-booking-stats
	// =========================================================================

	/**
	 * Aggregate booking metrics, status counts, revenue, occupancy, and time series.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function get_booking_stats( $input = array() ) {
		global $wpdb;

		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( $calendar_id > 0 ) {
			if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
				return new WP_Error(
					'forbidden',
					__( 'You do not have permission to access this calendar.', 'wp-time-slots-booking-form' ),
					array( 'status' => 403 )
				);
			}
			$target_ids = array( $calendar_id );
		} else {
			$target_ids = $this->get_accessible_calendar_ids();
		}

		$tz        = wp_timezone();
		$now       = current_datetime();
		$date_from = ! empty( $input['date_from'] ) ? trim( (string) $input['date_from'] ) : $now->modify( '-29 days' )->format( 'Y-m-d' );
		$date_to   = ! empty( $input['date_to'] ) ? trim( (string) $input['date_to'] ) : $now->format( 'Y-m-d' );
		$group_by  = isset( $input['group_by'] ) && in_array( $input['group_by'], array( 'day', 'week', 'month' ), true )
			? $input['group_by']
			: 'day';

		$from_dt = $this->availability->parse_iso_date( $date_from, $tz );
		$to_dt   = $this->availability->parse_iso_date( $date_to, $tz );
		if ( ! $from_dt || ! $to_dt ) {
			return new WP_Error(
				'invalid_date_format',
				__( 'date_from and date_to must be valid YYYY-MM-DD dates.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}
		if ( $to_dt < $from_dt ) {
			return new WP_Error(
				'invalid_date_range',
				__( 'date_to must be on or after date_from.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$include_blocked = ! empty( $input['include_blocked'] );
		$calendar_names  = $this->get_calendar_name_map( $target_ids );

		$total_bookings       = 0;
		$total_slots_booked   = 0;
		$total_seats_booked   = 0;
		$paid_bookings        = 0;
		$unpaid_bookings      = 0;
		$cancelled_bookings   = 0;
		$admin_blocked_count  = 0;
		$total_revenue        = 0.0;
		$paid_revenue         = 0.0;
		$by_status            = array();
		$by_weekday           = array_fill_keys( array_values( self::WEEKDAY_NAMES ), 0 );
		$by_slot_time         = array();
		$by_calendar          = array();
		$series_map           = array();

		if ( ! empty( $target_ids ) ) {
			$table        = $wpdb->prefix . $this->plugin->table_messages;
			$placeholders = implode( ',', array_fill( 0, count( $target_ids ), '%d' ) );
			$rows         = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, formid, time, notifyto, posted_data FROM {$table} WHERE formid IN ({$placeholders})",
					$target_ids
				)
			);

			if ( is_array( $rows ) ) {
				foreach ( $rows as $row ) {
					$is_block = ( (string) $row->notifyto === $this->plugin->blocked_by_admin_indicator );
					if ( $is_block ) {
						$admin_blocked_count++;
						if ( ! $include_blocked ) {
							continue;
						}
					}

					$posted = ! empty( $row->posted_data )
						? @unserialize( $row->posted_data, array( 'allowed_classes' => false ) )
						: array();
					if ( ! is_array( $posted ) || empty( $posted['apps'] ) || ! is_array( $posted['apps'] ) ) {
						continue;
					}

					$matched_apps = array();
					foreach ( $posted['apps'] as $app ) {
						if ( ! is_array( $app ) || empty( $app['date'] ) ) {
							continue;
						}
						$app_date = (string) $app['date'];
						if ( $app_date >= $date_from && $app_date <= $date_to ) {
							$matched_apps[] = $app;
						}
					}

					if ( empty( $matched_apps ) ) {
						continue;
					}

					$total_bookings++;
					$cal_id   = intval( $row->formid );
					$cal_name = isset( $calendar_names[ $cal_id ] ) ? $calendar_names[ $cal_id ] : ( 'Calendar #' . $cal_id );

					$booking_status = $this->resolve_booking_status( $matched_apps );
					if ( ! isset( $by_status[ $booking_status ] ) ) {
						$by_status[ $booking_status ] = 0;
					}
					$by_status[ $booking_status ]++;

					$is_cancelled = in_array( strtolower( $booking_status ), array( 'cancelled', 'cancelled by customer', 'rejected' ), true );
					if ( $is_cancelled ) {
						$cancelled_bookings++;
					}

					$is_paid = ( ! empty( $posted['paid'] ) && (string) $posted['paid'] === '1' );
					if ( $is_paid ) {
						$paid_bookings++;
					} else {
						$unpaid_bookings++;
					}

					$price = isset( $posted['final_price'] ) ? floatval( $posted['final_price'] ) : 0.0;
					if ( ! $is_cancelled ) {
						$total_revenue += $price;
						if ( $is_paid ) {
							$paid_revenue += $price;
						}
					}

					if ( ! isset( $by_calendar[ $cal_id ] ) ) {
						$by_calendar[ $cal_id ] = array(
							'calendar_id'   => $cal_id,
							'calendar_name' => $cal_name,
							'bookings'      => 0,
							'slots'         => 0,
							'seats'         => 0,
							'revenue'       => 0.0,
						);
					}
					$by_calendar[ $cal_id ]['bookings']++;
					if ( ! $is_cancelled ) {
						$by_calendar[ $cal_id ]['revenue'] = round( $by_calendar[ $cal_id ]['revenue'] + $price, 2 );
					}

					$booking_buckets_seen = array();

					foreach ( $matched_apps as $app ) {
						$app_status    = isset( $app['cancelled'] ) && $app['cancelled'] !== '' ? (string) $app['cancelled'] : 'Approved';
						$app_cancelled = in_array( strtolower( $app_status ), array( 'cancelled', 'cancelled by customer', 'rejected' ), true );
						$app_seats     = intval( isset( $app['quantity1'] ) ? $app['quantity1'] : 0 )
							+ intval( isset( $app['quantity2'] ) ? $app['quantity2'] : 0 )
							+ intval( isset( $app['quantity3'] ) ? $app['quantity3'] : 0 )
							+ intval( isset( $app['quantity4'] ) ? $app['quantity4'] : 0 )
							+ intval( isset( $app['quantity5'] ) ? $app['quantity5'] : 0 );
						if ( $app_seats <= 0 ) {
							$app_seats = 1;
						}

						if ( ! $app_cancelled ) {
							$total_slots_booked++;
							$total_seats_booked += $app_seats;
							$by_calendar[ $cal_id ]['slots']++;
							$by_calendar[ $cal_id ]['seats'] += $app_seats;

							$app_dt = $this->availability->parse_iso_date( (string) $app['date'], $tz );
							if ( $app_dt ) {
								$wd_name = self::WEEKDAY_NAMES[ (int) $app_dt->format( 'w' ) ];
								$by_weekday[ $wd_name ]++;
							}

							$slot_t = isset( $app['slot'] ) ? (string) $app['slot'] : '';
							if ( $slot_t !== '' ) {
								if ( ! isset( $by_slot_time[ $slot_t ] ) ) {
									$by_slot_time[ $slot_t ] = 0;
								}
								$by_slot_time[ $slot_t ]++;
							}
						}

						$bucket = $this->date_bucket( (string) $app['date'], $group_by, $tz );
						if ( ! isset( $series_map[ $bucket ] ) ) {
							$series_map[ $bucket ] = array(
								'period'        => $bucket,
								'bookings'      => 0,
								'active_slots'  => 0,
								'active_seats'  => 0,
								'cancellations' => 0,
							);
						}
						if ( ! isset( $booking_buckets_seen[ $bucket ] ) ) {
							$series_map[ $bucket ]['bookings']++;
							$booking_buckets_seen[ $bucket ] = true;
						}
						if ( $app_cancelled ) {
							$series_map[ $bucket ]['cancellations']++;
						} else {
							$series_map[ $bucket ]['active_slots']++;
							$series_map[ $bucket ]['active_seats'] += $app_seats;
						}
					}
				}
			}
		}

		ksort( $series_map );
		arsort( $by_slot_time );
		$top_time_slots = array();
		foreach ( array_slice( $by_slot_time, 0, 10, true ) as $slot_time => $count ) {
			$top_time_slots[] = array(
				'time'           => $slot_time,
				'booked_slots'   => $count,
			);
		}

		// Compute occupancy metrics when querying a single calendar within MAX_RANGE_DAYS.
		$occupancy = null;
		$span_days = (int) $from_dt->diff( $to_dt )->days + 1;
		if ( $calendar_id > 0 && $span_days <= CP_TimeSlotsBooking_Availability::MAX_RANGE_DAYS ) {
			$avail = $this->availability->get_availability(
				$calendar_id,
				$date_from,
				$date_to,
				array(
					'include_unavailable' => true,
					'include_closed_days' => false,
					'ignore_min_max'      => true,
				)
			);
			if ( ! is_wp_error( $avail ) ) {
				$cap_total = 0;
				$cap_used  = 0;
				foreach ( $avail['days'] as $d ) {
					$cap_total += intval( $d['total_capacity'] );
					$cap_used  += intval( $d['used_capacity'] );
				}
				$occupancy = array(
					'total_capacity'    => $cap_total,
					'used_capacity'     => $cap_used,
					'remaining_capacity' => max( 0, $cap_total - $cap_used ),
					'occupancy_percent' => $cap_total > 0 ? round( ( 100 * $cap_used ) / $cap_total, 1 ) : 0.0,
				);
			}
		}

		return array(
			'calendar_id'   => $calendar_id,
			'date_from'     => $date_from,
			'date_to'       => $date_to,
			'group_by'      => $group_by,
			'summary'       => array(
				'total_bookings'        => $total_bookings,
				'active_booked_slots'   => $total_slots_booked,
				'active_booked_seats'   => $total_seats_booked,
				'paid_bookings'         => $paid_bookings,
				'unpaid_bookings'       => $unpaid_bookings,
				'cancelled_bookings'    => $cancelled_bookings,
				'cancellation_rate_pct' => $total_bookings > 0 ? round( ( 100 * $cancelled_bookings ) / $total_bookings, 1 ) : 0.0,
				'admin_blocked_records' => $admin_blocked_count,
				'total_revenue'         => round( $total_revenue, 2 ),
				'paid_revenue'          => round( $paid_revenue, 2 ),
			),
			'occupancy'      => $occupancy,
			'by_status'      => $by_status,
			'by_weekday'     => $by_weekday,
			'top_time_slots' => $top_time_slots,
			'by_calendar'    => array_values( $by_calendar ),
			'time_series'    => array_values( $series_map ),
		);
	}


	// =========================================================================
	// PHASE 2: WRITE ABILITIES
	// =========================================================================

	// =========================================================================
	// Ability 8: wp-time-slots/create-calendar
	// =========================================================================

	/**
	 * Create a new booking calendar using Quick Start schedule generation rules.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function create_calendar( $input = array() ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'forbidden',
				__( 'Administrator permission (manage_options) is required to create calendars.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$input = is_array( $input ) ? $input : array();
		$name  = isset( $input['name'] ) ? trim( sanitize_text_field( (string) $input['name'] ) ) : '';
		if ( $name === '' ) {
			return new WP_Error(
				'invalid_calendar_name',
				__( 'Calendar name is required.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$smart = $this->plugin->get_wp_smart_defaults();

		$start_time = isset( $input['start_time'] ) ? $this->availability->normalize_hhmm( (string) $input['start_time'] ) : '09:00';
		$end_time   = isset( $input['end_time'] ) ? $this->availability->normalize_hhmm( (string) $input['end_time'] ) : '17:00';
		if ( $start_time === '' || $end_time === '' ) {
			return new WP_Error(
				'invalid_time_format',
				__( 'start_time and end_time must be valid HH:MM strings.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}
		if ( $end_time < $start_time ) {
			return new WP_Error(
				'invalid_time_range',
				__( 'end_time must be equal to or later than start_time.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$break_enabled = ! empty( $input['break_enabled'] );
		$break_start   = isset( $input['break_start'] ) ? $this->availability->normalize_hhmm( (string) $input['break_start'] ) : '13:00';
		$break_end     = isset( $input['break_end'] ) ? $this->availability->normalize_hhmm( (string) $input['break_end'] ) : '14:00';
		if ( $break_enabled ) {
			if ( $break_start === '' || $break_end === '' || $break_end <= $break_start ) {
				return new WP_Error(
					'invalid_break_range',
					__( 'When break_enabled is true, break_start and break_end must be valid HH:MM times with break_end > break_start.', 'wp-time-slots-booking-form' ),
					array( 'status' => 400 )
				);
			}
		}

		$working_days = array( 1, 2, 3, 4, 5 );
		if ( isset( $input['working_days'] ) && is_array( $input['working_days'] ) ) {
			$cleaned_days = array();
			foreach ( $input['working_days'] as $d ) {
				$di = intval( $d );
				if ( $di >= 0 && $di <= 6 ) {
					$cleaned_days[] = $di;
				}
			}
			$cleaned_days = array_values( array_unique( $cleaned_days ) );
			if ( empty( $cleaned_days ) ) {
				return new WP_Error(
					'invalid_working_days',
					__( 'working_days must include at least one day index between 0 (Sunday) and 6 (Saturday).', 'wp-time-slots-booking-form' ),
					array( 'status' => 400 )
				);
			}
			$working_days = $cleaned_days;
		}

		$allowed_date_formats = array( 'mm/dd/yy', 'dd/mm/yy', 'mm.dd.yy', 'dd.mm.yy', 'yy-mm-dd', 'd M, y', 'd MM, y', 'DD, d MM, yy' );
		$date_format          = ( ! empty( $input['date_format'] ) && in_array( $input['date_format'], $allowed_date_formats, true ) )
			? (string) $input['date_format']
			: $smart['date_format'];

		$capacity       = isset( $input['capacity'] ) ? max( 1, min( 500, intval( $input['capacity'] ) ) ) : 1;
		$max_slots      = isset( $input['max_slots'] ) ? max( 1, min( 99, intval( $input['max_slots'] ) ) ) : 1;
		$slot_duration  = isset( $input['slot_duration'] ) ? max( 5, min( 480, intval( $input['slot_duration'] ) ) ) : 60;
		$enable_pricing = ! empty( $input['enable_pricing'] );
		$price          = $enable_pricing && isset( $input['price'] ) ? max( 0.0, floatval( $input['price'] ) ) : 0.0;
		$currency_fmt   = isset( $input['currency_format'] ) && trim( (string) $input['currency_format'] ) !== ''
			? sanitize_text_field( (string) $input['currency_format'] )
			: '$ {0}';

		$cfg = array(
			'working_days'    => $working_days,
			'start_time'      => $start_time,
			'end_time'        => $end_time,
			'slot_duration'   => $slot_duration,
			'break_enabled'   => $break_enabled,
			'break_start'     => $break_start,
			'break_end'       => $break_end,
			'military_time'   => isset( $input['military_time'] ) ? ( (bool) $input['military_time'] ? 1 : 0 ) : $smart['military_time'],
			'date_format'     => $date_format,
			'first_day'       => isset( $input['first_day'] ) ? max( 0, min( 6, intval( $input['first_day'] ) ) ) : $smart['first_day'],
			'capacity'        => $capacity,
			'max_slots'       => $max_slots,
			'enable_qty'      => ! empty( $input['enable_qty'] ),
			'qty_max'         => isset( $input['qty_max'] ) ? intval( $input['qty_max'] ) : $capacity,
			'qty_label'       => isset( $input['qty_label'] ) ? sanitize_text_field( (string) $input['qty_label'] ) : __( 'Guests', 'wp-time-slots-booking-form' ),
			'enable_pricing'  => $enable_pricing,
			'price'           => $price,
			'currency_format' => $currency_fmt,
			'include_name'    => isset( $input['include_name'] ) ? (bool) $input['include_name'] : true,
			'include_phone'   => ! empty( $input['include_phone'] ),
			'include_gdpr'    => ! empty( $input['include_gdpr'] ),
			'gdpr_url'        => isset( $input['gdpr_url'] ) ? esc_url_raw( (string) $input['gdpr_url'] ) : '',
			'form_template'   => isset( $input['form_template'] ) ? sanitize_text_field( (string) $input['form_template'] ) : 'ahb_m4',
		);

		$built = $this->plugin->build_quickstart_form_structure( $cfg );

		$overrides = array(
			'form_structure'         => $built['json'],
			'date_format'            => $date_format,
			'cu_enable_copy_to_user' => ( isset( $input['send_user_copy'] ) && ! $input['send_user_copy'] ) ? 'false' : 'true',
			'cu_user_email_field'    => 'email',
		);

		if ( ! empty( $input['from_email'] ) ) {
			$from_email = sanitize_email( (string) $input['from_email'] );
			if ( ! is_email( $from_email ) ) {
				return new WP_Error(
					'invalid_from_email',
					__( 'from_email must be a valid email address.', 'wp-time-slots-booking-form' ),
					array( 'status' => 400 )
				);
			}
			$overrides['fp_from_email'] = $from_email;
		}

		if ( ! empty( $input['destination_emails'] ) ) {
			$overrides['fp_destination_emails'] = sanitize_text_field( (string) $input['destination_emails'] );
		}

		$cal_id = $this->plugin->create_calendar( $name, $overrides );
		if ( $cal_id <= 0 ) {
			return new WP_Error(
				'calendar_create_failed',
				__( 'Failed to create calendar in database.', 'wp-time-slots-booking-form' ),
				array( 'status' => 500 )
			);
		}

		return array(
			'calendar_id'        => intval( $cal_id ),
			'name'               => $name,
			'shortcode'          => sprintf( '[%s id="%d"]', $this->plugin->shorttag, intval( $cal_id ) ),
			'date_format'        => $date_format,
			'slots_per_day'      => intval( $built['slots_per_day'] ),
			'working_days_count' => intval( $built['working_days_count'] ),
			'capacity'           => $capacity,
			'max_slots'          => $max_slots,
			'pricing_enabled'    => $enable_pricing,
			'price'              => round( $price, 2 ),
			'currency_format'    => $currency_fmt,
			'admin_edit_url'     => admin_url( 'admin.php?page=cp_timeslotsbooking&cal=' . intval( $cal_id ) ),
		);
	}

	// =========================================================================
	// Ability 9: wp-time-slots/update-booking-status
	// =========================================================================

	/**
	 * Update the approval/cancellation status of an existing booking.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function update_booking_status( $input = array() ) {
		global $wpdb;

		$input      = is_array( $input ) ? $input : array();
		$booking_id = isset( $input['booking_id'] ) ? intval( $input['booking_id'] ) : 0;
		$raw_status = isset( $input['status'] ) ? trim( sanitize_text_field( (string) $input['status'] ) ) : '';

		if ( $booking_id <= 0 ) {
			return new WP_Error(
				'invalid_booking_id',
				__( 'booking_id must be a positive integer.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$valid_statuses   = $this->plugin->get_status_list();
		$canonical_status = null;
		foreach ( $valid_statuses as $allowed ) {
			if ( strcasecmp( $allowed, $raw_status ) === 0 ) {
				$canonical_status = $allowed;
				break;
			}
		}

		if ( $canonical_status === null ) {
			return new WP_Error(
				'invalid_status',
				sprintf(
					__( 'Invalid status. Allowed values: %s.', 'wp-time-slots-booking-form' ),
					implode( ', ', $valid_statuses )
				),
				array( 'status' => 400 )
			);
		}

		$table = $wpdb->prefix . $this->plugin->table_messages;
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, formid, posted_data FROM {$table} WHERE id = %d", $booking_id )
		);

		if ( ! $row ) {
			return new WP_Error(
				'booking_not_found',
				__( 'Booking not found.', 'wp-time-slots-booking-form' ),
				array( 'status' => 404 )
			);
		}

		$calendar_id = intval( $row->formid );
		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to update this booking.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$posted          = ! empty( $row->posted_data )
			? @unserialize( $row->posted_data, array( 'allowed_classes' => false ) )
			: array();
		$raw_apps        = ( is_array( $posted ) && isset( $posted['apps'] ) && is_array( $posted['apps'] ) ) ? $posted['apps'] : array();
		$previous_status = $this->resolve_booking_status( $raw_apps );

		// In plugin storage, Approved is represented by empty string ''.
		$db_status = ( strcasecmp( $canonical_status, 'Approved' ) === 0 ) ? '' : $canonical_status;

		$saved_id = $this->plugin->getId();
		$this->plugin->setId( $calendar_id );
		try {
			$updated = $this->plugin->update_status( $booking_id, $db_status );
		} finally {
			$this->plugin->setId( $saved_id );
		}

		if ( $updated === false ) {
			return new WP_Error(
				'status_update_failed',
				__( 'Failed to update booking status.', 'wp-time-slots-booking-form' ),
				array( 'status' => 500 )
			);
		}

		return array(
			'booking_id'      => $booking_id,
			'calendar_id'     => $calendar_id,
			'previous_status' => $previous_status,
			'status'          => $canonical_status,
			'changed'         => ( strcasecmp( $previous_status, $canonical_status ) !== 0 ),
			'updated'         => true,
		);
	}

	// =========================================================================
	// Ability 10: wp-time-slots/update-payment-status
	// =========================================================================

	/**
	 * Mark a booking as paid or unpaid with an optional payment audit note.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function update_payment_status( $input = array() ) {
		global $wpdb;

		$input      = is_array( $input ) ? $input : array();
		$booking_id = isset( $input['booking_id'] ) ? intval( $input['booking_id'] ) : 0;

		if ( $booking_id <= 0 ) {
			return new WP_Error(
				'invalid_booking_id',
				__( 'booking_id must be a positive integer.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}
		if ( ! array_key_exists( 'is_paid', $input ) ) {
			return new WP_Error(
				'missing_is_paid',
				__( 'is_paid boolean parameter is required.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$is_paid = (bool) $input['is_paid'];

		$table = $wpdb->prefix . $this->plugin->table_messages;
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, formid, posted_data FROM {$table} WHERE id = %d", $booking_id )
		);

		if ( ! $row ) {
			return new WP_Error(
				'booking_not_found',
				__( 'Booking not found.', 'wp-time-slots-booking-form' ),
				array( 'status' => 404 )
			);
		}

		$calendar_id = intval( $row->formid );
		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to update this booking.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$posted = ! empty( $row->posted_data )
			? @unserialize( $row->posted_data, array( 'allowed_classes' => false ) )
			: array();
		if ( ! is_array( $posted ) ) {
			$posted = array();
		}

		$previous_is_paid = ( ! empty( $posted['paid'] ) && (string) $posted['paid'] === '1' );

		if ( isset( $input['payment_type'] ) && trim( (string) $input['payment_type'] ) !== '' ) {
			$payment_type = sanitize_text_field( (string) $input['payment_type'] );
		} elseif ( $is_paid ) {
			$payment_type = __( 'Manually updated via Abilities API', 'wp-time-slots-booking-form' );
		} else {
			$payment_type = '';
		}

		$posted['paid']         = $is_paid ? '1' : '0';
		$posted['payment_type'] = $payment_type;

		$res = $wpdb->update(
			$table,
			array( 'posted_data' => serialize( $posted ) ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( $res === false ) {
			return new WP_Error(
				'payment_update_failed',
				__( 'Failed to update booking payment status.', 'wp-time-slots-booking-form' ),
				array( 'status' => 500 )
			);
		}

		do_action( 'cptslotsb_update_payment_status', $booking_id, $is_paid, $payment_type );

		return array(
			'booking_id'       => $booking_id,
			'calendar_id'      => $calendar_id,
			'previous_is_paid' => $previous_is_paid,
			'is_paid'          => $is_paid,
			'payment_type'     => $payment_type,
			'changed'          => ( $previous_is_paid !== $is_paid ),
			'updated'          => true,
		);
	}

	// =========================================================================
	// Ability 11: wp-time-slots/create-booking
	// =========================================================================

	/**
	 * Programmatically create a customer booking after server-side capacity validation.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function create_booking( $input = array() ) {
		global $wpdb;

		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to create bookings on this calendar.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$customer_email = isset( $input['customer_email'] ) ? sanitize_email( (string) $input['customer_email'] ) : '';
		if ( ! is_email( $customer_email ) ) {
			return new WP_Error(
				'invalid_customer_email',
				__( 'A valid customer_email address is required.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$raw_slots = ( isset( $input['slots'] ) && is_array( $input['slots'] ) ) ? $input['slots'] : array();
		if ( empty( $raw_slots ) ) {
			return new WP_Error(
				'empty_slots',
				__( 'At least one time slot must be provided in slots.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$loaded = $this->availability->load_calendar( $calendar_id );
		if ( is_wp_error( $loaded ) ) {
			return $loaded;
		}

		$field_name = isset( $input['field_name'] ) ? sanitize_key( (string) $input['field_name'] ) : '';
		$field      = $this->availability->resolve_fslots_field( $loaded['fields'], $field_name );
		if ( is_wp_error( $field ) ) {
			return $field;
		}

		$ignore_min_max     = ! empty( $input['ignore_min_max'] );
		$send_notifications = ! empty( $input['send_notifications'] );

		// Normalize requested slot items & quantities.
		$normalized_slots = array();
		$validation_items = array();
		foreach ( $raw_slots as $s ) {
			if ( ! is_array( $s ) ) {
				return new WP_Error( 'invalid_slot_item', __( 'Each item in slots must be an object with date and time.', 'wp-time-slots-booking-form' ), array( 'status' => 400 ) );
			}
			$d = isset( $s['date'] ) ? trim( (string) $s['date'] ) : '';
			$t = isset( $s['time'] ) ? $this->availability->normalize_hhmm( (string) $s['time'] ) : '';
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || $t === '' ) {
				return new WP_Error( 'invalid_slot_item', __( 'Each slot must specify valid date (YYYY-MM-DD) and time (HH:MM).', 'wp-time-slots-booking-form' ), array( 'status' => 400 ) );
			}

			$quantities = array( 1, 0, 0, 0, 0 );
			if ( ! empty( $s['quantities'] ) && is_array( $s['quantities'] ) ) {
				$quantities = array();
				for ( $qi = 0; $qi < 5; $qi++ ) {
					$quantities[] = isset( $s['quantities'][ $qi ] ) ? max( 0, intval( $s['quantities'][ $qi ] ) ) : 0;
				}
				if ( array_sum( $quantities ) <= 0 ) {
					$quantities = array( 1, 0, 0, 0, 0 );
				}
			} elseif ( isset( $s['quantity'] ) ) {
				$quantities = array( max( 1, intval( $s['quantity'] ) ), 0, 0, 0, 0 );
			}

			$total_q            = array_sum( $quantities );
			$normalized_slots[] = array(
				'date'       => $d,
				'time'       => $t,
				'quantities' => $quantities,
				'quantity'   => $total_q,
			);
			$validation_items[] = array(
				'date'     => $d,
				'time'     => $t,
				'quantity' => $total_q,
			);
		}

		// Sort chronologically (matches browser allUsedSlots sort).
		usort(
			$normalized_slots,
			function ( $a, $b ) {
				return strcmp( $a['date'] . ' ' . $a['time'], $b['date'] . ' ' . $b['time'] );
			}
		);

		// Run real-time server-side capacity & bounds validation.
		$valid = $this->availability->validate_slot_selection(
			$calendar_id,
			$validation_items,
			array(
				'field_name'     => (string) $field->name,
				'ignore_min_max' => $ignore_min_max,
			)
		);
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		// Determine booking status (input override -> calendar default -> Approved).
		$valid_statuses = $this->plugin->get_status_list();
		$db_status      = trim( (string) $loaded['row']->defaultstatus );
		if ( isset( $input['status'] ) && trim( (string) $input['status'] ) !== '' ) {
			$req_status = trim( sanitize_text_field( (string) $input['status'] ) );
			$matched_st = null;
			foreach ( $valid_statuses as $allowed ) {
				if ( strcasecmp( $allowed, $req_status ) === 0 ) {
					$matched_st = $allowed;
					break;
				}
			}
			if ( $matched_st === null ) {
				return new WP_Error(
					'invalid_status',
					sprintf( __( 'Invalid status. Allowed values: %s.', 'wp-time-slots-booking-form' ), implode( ', ', $valid_statuses ) ),
					array( 'status' => 400 )
				);
			}
			$db_status = ( strcasecmp( $matched_st, 'Approved' ) === 0 ) ? '' : $matched_st;
		}

		// Look up price_index for each chosen slot from availability data.
		$slot_meta_map = array();
		$unique_dates  = array_unique( wp_list_pluck( $normalized_slots, 'date' ) );
		foreach ( $unique_dates as $d_str ) {
			$day_avail = $this->availability->get_availability(
				$calendar_id,
				$d_str,
				$d_str,
				array(
					'field_name'          => (string) $field->name,
					'ignore_min_max'      => true,
					'include_unavailable' => true,
					'include_closed_days' => true,
				)
			);
			if ( ! is_wp_error( $day_avail ) ) {
				foreach ( $day_avail['days'] as $day ) {
					foreach ( $day['slots'] as $slot ) {
						$slot_meta_map[ $day['date'] . ' ' . $slot['time'] ] = $slot;
					}
				}
			}
		}

		$military_val = property_exists( $field, 'militaryTime' ) ? $field->militaryTime : 1;
		$apps         = array();
		$total_price  = 0.0;
		$subid        = 0;

		foreach ( $normalized_slots as $idx => $s ) {
			$subid++;
			$key       = $s['date'] . ' ' . $s['time'];
			$p_index   = isset( $slot_meta_map[ $key ]['price_index'] ) ? intval( $slot_meta_map[ $key ]['price_index'] ) : 0;
			$p_calc    = $this->availability->calculate_slot_price( $field, $p_index, $s['quantities'], $idx + 1 );
			$slot_cost = floatval( $p_calc['amount'] );
			$total_price += $slot_cost;

			$apps[] = array(
				'id'                  => $subid,
				'cancelled'           => $db_status,
				'baseprice'           => $slot_cost,
				'price'               => $slot_cost,
				'date'                => $s['date'],
				'slot'                => $s['time'],
				'quantity1'           => intval( $s['quantities'][0] ),
				'quantity2'           => intval( $s['quantities'][1] ),
				'quantity3'           => intval( $s['quantities'][2] ),
				'quantity4'           => intval( $s['quantities'][3] ),
				'quantity5'           => intval( $s['quantities'][4] ),
				'military'            => $military_val,
				'field'               => (string) $field->name,
				'services_totalprice' => 0,
			);
		}

		$price_formatted = number_format( $total_price, 2, '.', '' );
		$customer_name   = isset( $input['customer_name'] ) ? trim( sanitize_text_field( (string) $input['customer_name'] ) ) : '';
		$customer_phone  = isset( $input['customer_phone'] ) ? trim( sanitize_text_field( (string) $input['customer_phone'] ) ) : '';
		$notes           = isset( $input['notes'] ) ? trim( sanitize_textarea_field( (string) $input['notes'] ) ) : '';
		$custom_in       = ( isset( $input['custom_fields'] ) && is_array( $input['custom_fields'] ) ) ? $input['custom_fields'] : array();
		$is_paid         = ! empty( $input['is_paid'] );
		$payment_type    = isset( $input['payment_type'] ) ? trim( sanitize_text_field( (string) $input['payment_type'] ) ) : '';
		if ( $is_paid && $payment_type === '' ) {
			$payment_type = __( 'Created via Abilities API', 'wp-time-slots-booking-form' );
		}

		$saved_item = $this->plugin->getId();
		$this->plugin->setId( $calendar_id );

		try {
			$apptext = $this->plugin->get_appointments_text( $apps, '', $loaded['fields'] );
			$buffer  = __( 'Appointments', 'wp-time-slots-booking-form' ) . ":\n" . $apptext . "\n";

			$params                      = array();
			$params['final_price']       = $price_formatted;
			$params['final_price_short'] = number_format( $total_price, 0 );
			$params['apps']              = $apps;
			foreach ( $apps as $appitem ) {
				$is_non_military                               = ( isset( $appitem['military'] ) && (string) $appitem['military'] === '0' );
				$params[ 'app_status_' . $appitem['id'] ]      = $appitem['cancelled'];
				$params[ 'app_price_' . $appitem['id'] ]       = floatval( $appitem['price'] );
				$params[ 'app_date_' . $appitem['id'] ]        = $this->plugin->format_date( $appitem['date'] );
				$params[ 'app_slot_' . $appitem['id'] ]        = $this->plugin->format12hours( $appitem['slot'], $is_non_military );
				$params[ 'app_datetime_' . $appitem['id'] ]    = $params[ 'app_date_' . $appitem['id'] ] . ' ' . $params[ 'app_slot_' . $appitem['id'] ];
				$params[ 'app_quantity1_' . $appitem['id'] ]   = $appitem['quantity1'];
				$params[ 'app_quantity2_' . $appitem['id'] ]   = $appitem['quantity2'];
				$params[ 'app_quantity3_' . $appitem['id'] ]   = $appitem['quantity3'];
				$params[ 'app_quantity4_' . $appitem['id'] ]   = $appitem['quantity4'];
				$params[ 'app_quantity5_' . $appitem['id'] ]   = $appitem['quantity5'];
			}

			$params['formid']   = $calendar_id;
			$params['formname'] = (string) $loaded['row']->form_name;
			$params['referrer'] = 'wp-abilities-api';

			if ( $is_paid ) {
				$params['paid']         = '1';
				$params['payment_type'] = $payment_type;
			}

			// Map customer_email / customer_name / customer_phone / custom_fields onto configured form fields.
			$email_field_name = ! empty( $loaded['row']->cu_user_email_field ) ? (string) $loaded['row']->cu_user_email_field : 'email';
			$mapped_name      = false;
			$mapped_phone     = false;
			$mapped_email     = false;
			$field_labels     = array();

			foreach ( $loaded['fields'] as $f ) {
				if ( ! is_object( $f ) || empty( $f->name ) || ( isset( $f->ftype ) && $f->ftype === 'fslots' ) ) {
					continue;
				}
				$fname                  = (string) $f->name;
				$ftitle                 = isset( $f->title ) ? wp_strip_all_tags( (string) $f->title ) : $fname;
				$field_labels[ $fname ] = $ftitle;

				if ( $fname === $email_field_name || ( isset( $f->ftype ) && $f->ftype === 'femail' && ! $mapped_email ) ) {
					$params[ $fname ] = $customer_email;
					$buffer          .= $ftitle . ': ' . $customer_email . "\n\n";
					$mapped_email     = true;
					continue;
				}

				if ( isset( $custom_in[ $fname ] ) ) {
					$cval             = is_array( $custom_in[ $fname ] )
						? implode( ', ', array_map( 'sanitize_text_field', $custom_in[ $fname ] ) )
						: sanitize_textarea_field( (string) $custom_in[ $fname ] );
					$params[ $fname ] = $cval;
					$buffer          .= $ftitle . ': ' . $cval . "\n\n";
					unset( $custom_in[ $fname ] );
					continue;
				}

				if ( $customer_name !== '' && ! $mapped_name && preg_match( '/name/i', $ftitle ) ) {
					$params[ $fname ] = $customer_name;
					$buffer          .= $ftitle . ': ' . $customer_name . "\n\n";
					$mapped_name      = true;
					continue;
				}

				if ( $customer_phone !== '' && ! $mapped_phone && ( ( isset( $f->ftype ) && $f->ftype === 'fPhone' ) || preg_match( '/phone|tel|mobile/i', $ftitle ) ) ) {
					$params[ $fname ] = $customer_phone;
					$buffer          .= $ftitle . ': ' . $customer_phone . "\n\n";
					$mapped_phone     = true;
					continue;
				}
			}

			if ( ! $mapped_email ) {
				$params[ $email_field_name ] = $customer_email;
				$buffer                     .= __( 'Email', 'wp-time-slots-booking-form' ) . ': ' . $customer_email . "\n\n";
			}
			if ( $customer_name !== '' && ! $mapped_name ) {
				$params['customer_name'] = $customer_name;
				$buffer                 .= __( 'Name', 'wp-time-slots-booking-form' ) . ': ' . $customer_name . "\n\n";
			}
			if ( $customer_phone !== '' && ! $mapped_phone ) {
				$params['customer_phone'] = $customer_phone;
				$buffer                  .= __( 'Phone', 'wp-time-slots-booking-form' ) . ': ' . $customer_phone . "\n\n";
			}
			if ( $notes !== '' ) {
				$params['notes'] = $notes;
				$buffer         .= __( 'Notes', 'wp-time-slots-booking-form' ) . ': ' . $notes . "\n\n";
			}

			// Append any remaining custom_fields that didn't match a form builder field name.
			foreach ( $custom_in as $ck => $cv ) {
				$clean_k = sanitize_key( (string) $ck );
				if ( $clean_k === '' || isset( $params[ $clean_k ] ) ) {
					continue;
				}
				$clean_v            = is_array( $cv )
					? implode( ', ', array_map( 'sanitize_text_field', $cv ) )
					: sanitize_textarea_field( (string) $cv );
				$params[ $clean_k ] = $clean_v;
				$buffer            .= $clean_k . ': ' . $clean_v . "\n\n";
			}

			do_action_ref_array( 'cptslotsb_process_data_before_insert', array( &$params ) );

			$table = $wpdb->prefix . $this->plugin->table_messages;
			$ok    = $wpdb->insert(
				$table,
				array(
					'formid'      => $calendar_id,
					'time'        => current_time( 'mysql' ),
					'ipaddr'      => '',
					'notifyto'    => $customer_email,
					'posted_data' => serialize( $params ),
					'data'        => $buffer,
					'whoadded'    => (string) get_current_user_id(),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
			);

			if ( ! $ok || empty( $wpdb->insert_id ) ) {
				return new WP_Error(
					'booking_insert_failed',
					__( 'Failed to save booking into the database.', 'wp-time-slots-booking-form' ),
					array( 'status' => 500 )
				);
			}

			$booking_id           = intval( $wpdb->insert_id );
			$params['itemnumber'] = $booking_id;

			do_action_ref_array( 'cptslotsb_process_data', array( &$params ) );

			$wpdb->update(
				$table,
				array( 'posted_data' => serialize( $params ) ),
				array( 'id' => $booking_id ),
				array( '%s' ),
				array( '%d' )
			);

			$notifications_sent = false;
			if ( $send_notifications ) {
				$had_post_to = array_key_exists( $email_field_name, $_POST );
				$old_post_to = $had_post_to ? $_POST[ $email_field_name ] : null;
				try {
					$this->plugin->ready_to_go_reservation( $booking_id, '', $params, true );
					$notifications_sent = true;
				} finally {
					if ( $had_post_to ) {
						$_POST[ $email_field_name ] = $old_post_to;
					} else {
						unset( $_POST[ $email_field_name ] );
					}
				}
			}
		} finally {
			$this->plugin->setId( $saved_item );
		}

		$result = $this->get_booking( array( 'booking_id' => $booking_id ) );
		if ( is_wp_error( $result ) ) {
			return array(
				'booking_id'         => $booking_id,
				'calendar_id'        => $calendar_id,
				'notifications_sent' => $notifications_sent,
				'created'            => true,
			);
		}

		$result['notifications_sent'] = $notifications_sent;
		$result['created']            = true;

		return $result;
	}

	// =========================================================================
	// Ability 12: wp-time-slots/block-time-slots
	// =========================================================================

	/**
	 * Block specific time slots (or entire dates) using the plugin's BLOCKED@BY.ADMIN convention.
	 * Idempotent: slots that are already at 0 remaining capacity are cleanly skipped.
	 *
	 * @param mixed $input
	 * @return array|WP_Error
	 */
	public function block_time_slots( $input = array() ) {
		global $wpdb;

		$input       = is_array( $input ) ? $input : array();
		$calendar_id = isset( $input['calendar_id'] ) ? intval( $input['calendar_id'] ) : 0;

		if ( ! $this->plugin->check_current_user_access( $calendar_id ) ) {
			return new WP_Error(
				'forbidden',
				__( 'You do not have permission to block time slots on this calendar.', 'wp-time-slots-booking-form' ),
				array( 'status' => 403 )
			);
		}

		$raw_slots = ( isset( $input['slots'] ) && is_array( $input['slots'] ) ) ? $input['slots'] : array();
		if ( empty( $raw_slots ) ) {
			return new WP_Error(
				'empty_slots',
				__( 'At least one date or slot entry must be provided.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$loaded = $this->availability->load_calendar( $calendar_id );
		if ( is_wp_error( $loaded ) ) {
			return $loaded;
		}

		$field_name = isset( $input['field_name'] ) ? sanitize_key( (string) $input['field_name'] ) : '';
		$field      = $this->availability->resolve_fslots_field( $loaded['fields'], $field_name );
		if ( is_wp_error( $field ) ) {
			return $field;
		}

		$reason = isset( $input['reason'] ) && trim( (string) $input['reason'] ) !== ''
			? sanitize_text_field( (string) $input['reason'] )
			: __( 'Blocked by administrator', 'wp-time-slots-booking-form' );

		$tz            = wp_timezone();
		$requests      = array();
		$unique_dates  = array();

		foreach ( $raw_slots as $item ) {
			if ( ! is_array( $item ) || empty( $item['date'] ) ) {
				return new WP_Error( 'invalid_slot_item', __( 'Each block entry must include a valid YYYY-MM-DD date.', 'wp-time-slots-booking-form' ), array( 'status' => 400 ) );
			}
			$d = trim( (string) $item['date'] );
			if ( ! $this->availability->parse_iso_date( $d, $tz ) ) {
				return new WP_Error( 'invalid_date_format', sprintf( __( 'Invalid date: %s. Expected YYYY-MM-DD.', 'wp-time-slots-booking-form' ), $d ), array( 'status' => 400 ) );
			}

			$t = '';
			if ( isset( $item['time'] ) && trim( (string) $item['time'] ) !== '' ) {
				$t = $this->availability->normalize_hhmm( (string) $item['time'] );
				if ( $t === '' ) {
					return new WP_Error( 'invalid_time_format', sprintf( __( 'Invalid time: %s. Expected HH:MM.', 'wp-time-slots-booking-form' ), (string) $item['time'] ), array( 'status' => 400 ) );
				}
			}

			$qty = isset( $item['quantity'] ) ? max( 1, intval( $item['quantity'] ) ) : null;

			$requests[]         = array(
				'date'     => $d,
				'time'     => $t,
				'quantity' => $qty,
			);
			$unique_dates[ $d ] = true;
		}

		// Fetch current availability per unique date (bypassing min/max so admins can block any date).
		$day_map = array();
		foreach ( array_keys( $unique_dates ) as $d_str ) {
			$day_avail = $this->availability->get_availability(
				$calendar_id,
				$d_str,
				$d_str,
				array(
					'field_name'          => (string) $field->name,
					'ignore_min_max'      => true,
					'include_unavailable' => true,
					'include_closed_days' => true,
				)
			);
			if ( is_wp_error( $day_avail ) ) {
				return $day_avail;
			}
			if ( ! empty( $day_avail['days'][0] ) ) {
				$day_map[ $d_str ] = $day_avail['days'][0];
			}
		}

		// Track remaining capacity locally so duplicate entries in the same call stay idempotent.
		$remaining_tracker = array();
		foreach ( $day_map as $d_str => $day_info ) {
			foreach ( $day_info['slots'] as $slot ) {
				$remaining_tracker[ $d_str . ' ' . $slot['time'] ] = intval( $slot['remaining'] );
			}
		}

		$to_block = array();
		$skipped  = array();

		foreach ( $requests as $req ) {
			$d = $req['date'];
			if ( ! isset( $day_map[ $d ] ) || empty( $day_map[ $d ]['slots'] ) ) {
				$skipped[] = array(
					'date'   => $d,
					'time'   => $req['time'] !== '' ? $req['time'] : null,
					'reason' => 'no_slots_configured',
				);
				continue;
			}

			// Whole-day block when time is omitted.
			if ( $req['time'] === '' ) {
				$day_blocked_any = false;
				foreach ( $day_map[ $d ]['slots'] as $slot ) {
					$key = $d . ' ' . $slot['time'];
					$rem = isset( $remaining_tracker[ $key ] ) ? $remaining_tracker[ $key ] : 0;
					if ( $rem <= 0 ) {
						$skipped[] = array(
							'date'   => $d,
							'time'   => $slot['time'],
							'reason' => 'already_full',
						);
						continue;
					}
					$consume                   = ( $req['quantity'] !== null ) ? min( $rem, $req['quantity'] ) : $rem;
					$remaining_tracker[ $key ] = $rem - $consume;
					$to_block[]                = array(
						'date'     => $d,
						'time'     => $slot['time'],
						'quantity' => $consume,
					);
					$day_blocked_any = true;
				}
				if ( ! $day_blocked_any && empty( $day_map[ $d ]['slots'] ) ) {
					$skipped[] = array(
						'date'   => $d,
						'time'   => null,
						'reason' => 'already_full',
					);
				}
			} else {
				$key = $d . ' ' . $req['time'];
				if ( ! array_key_exists( $key, $remaining_tracker ) ) {
					$skipped[] = array(
						'date'   => $d,
						'time'   => $req['time'],
						'reason' => 'slot_not_configured',
					);
					continue;
				}
				$rem = $remaining_tracker[ $key ];
				if ( $rem <= 0 ) {
					$skipped[] = array(
						'date'   => $d,
						'time'   => $req['time'],
						'reason' => 'already_full',
					);
					continue;
				}
				$consume                   = ( $req['quantity'] !== null ) ? min( $rem, $req['quantity'] ) : $rem;
				$remaining_tracker[ $key ] = $rem - $consume;
				$to_block[]                = array(
					'date'     => $d,
					'time'     => $req['time'],
					'quantity' => $consume,
				);
			}
		}

		if ( empty( $to_block ) ) {
			return array(
				'booking_id'          => null,
				'calendar_id'         => $calendar_id,
				'calendar_name'       => (string) $loaded['row']->form_name,
				'reason'              => $reason,
				'total_blocked_slots' => 0,
				'blocked_slots'       => array(),
				'skipped_slots'       => $skipped,
			);
		}

		usort(
			$to_block,
			function ( $a, $b ) {
				return strcmp( $a['date'] . ' ' . $a['time'], $b['date'] . ' ' . $b['time'] );
			}
		);

		$military_val = property_exists( $field, 'militaryTime' ) ? $field->militaryTime : 1;
		$apps         = array();
		$subid        = 0;
		foreach ( $to_block as $b ) {
			$subid++;
			$apps[] = array(
				'id'                  => $subid,
				'cancelled'           => '',
				'baseprice'           => 0.0,
				'price'               => 0.0,
				'date'                => $b['date'],
				'slot'                => $b['time'],
				'quantity1'           => intval( $b['quantity'] ),
				'quantity2'           => 0,
				'quantity3'           => 0,
				'quantity4'           => 0,
				'quantity5'           => 0,
				'military'            => $military_val,
				'field'               => (string) $field->name,
				'services_totalprice' => 0,
			);
		}

		$saved_item = $this->plugin->getId();
		$this->plugin->setId( $calendar_id );
		try {
			$apptext = $this->plugin->get_appointments_text( $apps, '', $loaded['fields'] );
			$buffer  = __( 'Appointments', 'wp-time-slots-booking-form' ) . ":\n" . $apptext . "\n"
				. __( 'Admin Block Reason', 'wp-time-slots-booking-form' ) . ': ' . $reason . "\n\n";

			$params                      = array();
			$params['final_price']       = '0.00';
			$params['final_price_short'] = '0';
			$params['apps']              = $apps;
			foreach ( $apps as $appitem ) {
				$is_non_military                             = ( isset( $appitem['military'] ) && (string) $appitem['military'] === '0' );
				$params[ 'app_status_' . $appitem['id'] ]    = '';
				$params[ 'app_price_' . $appitem['id'] ]     = 0;
				$params[ 'app_date_' . $appitem['id'] ]      = $this->plugin->format_date( $appitem['date'] );
				$params[ 'app_slot_' . $appitem['id'] ]      = $this->plugin->format12hours( $appitem['slot'], $is_non_military );
				$params[ 'app_datetime_' . $appitem['id'] ]  = $params[ 'app_date_' . $appitem['id'] ] . ' ' . $params[ 'app_slot_' . $appitem['id'] ];
				$params[ 'app_quantity1_' . $appitem['id'] ] = $appitem['quantity1'];
				$params[ 'app_quantity2_' . $appitem['id'] ] = 0;
				$params[ 'app_quantity3_' . $appitem['id'] ] = 0;
				$params[ 'app_quantity4_' . $appitem['id'] ] = 0;
				$params[ 'app_quantity5_' . $appitem['id'] ] = 0;
			}
			$params['formid']       = $calendar_id;
			$params['formname']     = (string) $loaded['row']->form_name;
			$params['referrer']     = 'wp-abilities-api-block';
			$params['block_reason'] = $reason;

			$table = $wpdb->prefix . $this->plugin->table_messages;
			$ok    = $wpdb->insert(
				$table,
				array(
					'formid'      => $calendar_id,
					'time'        => current_time( 'mysql' ),
					'ipaddr'      => '',
					'notifyto'    => $this->plugin->blocked_by_admin_indicator,
					'posted_data' => serialize( $params ),
					'data'        => $buffer,
					'whoadded'    => (string) get_current_user_id(),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
			);

			if ( ! $ok || empty( $wpdb->insert_id ) ) {
				return new WP_Error(
					'block_insert_failed',
					__( 'Failed to save blocked time slots into the database.', 'wp-time-slots-booking-form' ),
					array( 'status' => 500 )
				);
			}

			$booking_id           = intval( $wpdb->insert_id );
			$params['itemnumber'] = $booking_id;

			$wpdb->update(
				$table,
				array( 'posted_data' => serialize( $params ) ),
				array( 'id' => $booking_id ),
				array( '%s' ),
				array( '%d' )
			);

			do_action( 'cptslotsb_time_slots_blocked', $booking_id, $calendar_id, $to_block, $reason );
		} finally {
			$this->plugin->setId( $saved_item );
		}

		return array(
			'booking_id'          => $booking_id,
			'calendar_id'         => $calendar_id,
			'calendar_name'       => (string) $loaded['row']->form_name,
			'reason'              => $reason,
			'total_blocked_slots' => count( $to_block ),
			'blocked_slots'       => $to_block,
			'skipped_slots'       => $skipped,
		);
	}

	// =========================================================================
	// Internal Normalization Helpers
	// =========================================================================

	private function get_calendar_name_map( array $ids ) {
		global $wpdb;

		if ( empty( $ids ) ) {
			return array();
		}

		$table        = $wpdb->prefix . $this->plugin->table_items;
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT id, form_name FROM {$table} WHERE id IN ({$placeholders})", $ids ) );

		$map = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$map[ intval( $r->id ) ] = (string) $r->form_name;
			}
		}
		return $map;
	}

	private function normalize_booking_row( $row, array $calendar_names, $redact, $include_details = false ) {
		$posted = ! empty( $row->posted_data )
			? @unserialize( $row->posted_data, array( 'allowed_classes' => false ) )
			: array();
		if ( ! is_array( $posted ) ) {
			$posted = array();
		}

		$cal_id        = intval( $row->formid );
		$is_block      = ( (string) $row->notifyto === $this->plugin->blocked_by_admin_indicator );
		$is_anonymized = ! empty( $posted['gdpr_anonymized'] );
		$is_paid       = ( ! empty( $posted['paid'] ) && (string) $posted['paid'] === '1' );

		$raw_apps     = ( isset( $posted['apps'] ) && is_array( $posted['apps'] ) ) ? $posted['apps'] : array();
		$appointments = array();
		foreach ( $raw_apps as $idx => $app ) {
			if ( ! is_array( $app ) ) {
				continue;
			}
			$app_status = ( isset( $app['cancelled'] ) && $app['cancelled'] !== '' ) ? (string) $app['cancelled'] : 'Approved';
			$q1         = isset( $app['quantity1'] ) ? intval( $app['quantity1'] ) : 0;
			$q2         = isset( $app['quantity2'] ) ? intval( $app['quantity2'] ) : 0;
			$q3         = isset( $app['quantity3'] ) ? intval( $app['quantity3'] ) : 0;
			$q4         = isset( $app['quantity4'] ) ? intval( $app['quantity4'] ) : 0;
			$q5         = isset( $app['quantity5'] ) ? intval( $app['quantity5'] ) : 0;

			$appointments[] = array(
				'index'          => isset( $app['id'] ) ? intval( $app['id'] ) : ( $idx + 1 ),
				'date'           => isset( $app['date'] ) ? (string) $app['date'] : '',
				'time'           => isset( $app['slot'] ) ? (string) $app['slot'] : '',
				'status'         => $app_status,
				'field'          => isset( $app['field'] ) ? (string) $app['field'] : '',
				'price'          => isset( $app['price'] ) ? floatval( $app['price'] ) : 0.0,
				'total_quantity' => max( 0, $q1 + $q2 + $q3 + $q4 + $q5 ),
				'quantities'     => array( $q1, $q2, $q3, $q4, $q5 ),
			);
		}

		// Parse reply log entries from `data`.
		$raw_data    = isset( $row->data ) ? (string) $row->data : '';
		$reply_parts = preg_split( '/\n--- Replied on (.*?) ---\n/s', trim( $raw_data ), -1, PREG_SPLIT_DELIM_CAPTURE );
		$base_msg    = isset( $reply_parts[0] ) ? trim( (string) $reply_parts[0] ) : trim( $raw_data );
		$replies     = array();
		if ( is_array( $reply_parts ) && count( $reply_parts ) > 1 ) {
			for ( $r = 1; $r < count( $reply_parts ); $r += 2 ) {
				$replies[] = array(
					'replied_at' => isset( $reply_parts[ $r ] ) ? trim( (string) $reply_parts[ $r ] ) : '',
					'body'       => isset( $reply_parts[ $r + 1 ] ) ? $this->redact_text( trim( (string) $reply_parts[ $r + 1 ] ), $redact ) : '',
				);
			}
		}

		// Extract user-submitted custom fields cleanly (excluding internal keys).
		$internal_keys = array(
			'apps', 'final_price', 'final_price_short', 'formid', 'formname',
			'referrer', 'itemnumber', 'paid', 'payment_type', 'gdpr_anonymized',
			'additional',
		);
		$custom_fields = array();
		foreach ( $posted as $k => $v ) {
			if ( in_array( $k, $internal_keys, true ) ) {
				continue;
			}
			if ( strpos( $k, 'app_' ) === 0 || substr( $k, -5 ) === '_link' || substr( $k, -4 ) === '_url' ) {
				continue;
			}
			if ( is_array( $v ) ) {
				$v = implode( ', ', array_map( 'strval', $v ) );
			}
			$val_str = $this->redact_text( (string) $v, $redact );
			if ( $redact && stripos( $k, 'email' ) !== false ) {
				$val_str = $this->redact_email( (string) $v, true );
			}
			$custom_fields[ $k ] = $val_str;
		}

		$raw_email = ( $is_block || $is_anonymized ) ? '' : (string) $row->notifyto;

		$result = array(
			'booking_id'     => intval( $row->id ),
			'calendar_id'    => $cal_id,
			'calendar_name'  => isset( $calendar_names[ $cal_id ] ) ? $calendar_names[ $cal_id ] : ( isset( $posted['formname'] ) ? (string) $posted['formname'] : '' ),
			'submitted_at'   => (string) $row->time,
			'status'         => $this->resolve_booking_status( $raw_apps ),
			'is_paid'        => $is_paid,
			'payment_type'   => isset( $posted['payment_type'] ) ? (string) $posted['payment_type'] : '',
			'total_price'    => isset( $posted['final_price'] ) ? floatval( $posted['final_price'] ) : 0.0,
			'is_admin_block' => $is_block,
			'is_anonymized'  => $is_anonymized,
			'customer_email' => $this->redact_email( $raw_email, $redact ),
			'appointments'   => $appointments,
			'custom_fields'  => $custom_fields,
			'reply_count'    => count( $replies ),
		);

		if ( $include_details ) {
			$result['summary_text'] = $this->redact_text( $base_msg, $redact );
			$result['replies']      = $replies;
			$result['referrer']     = isset( $posted['referrer'] ) ? (string) $posted['referrer'] : '';
			$result['added_by_uid'] = intval( $row->whoadded );
		}

		return $result;
	}

	private function resolve_booking_status( array $raw_apps ) {
		$status = 'Approved';
		foreach ( $raw_apps as $app ) {
			if ( is_array( $app ) && isset( $app['cancelled'] ) && $app['cancelled'] !== '' ) {
				$status = (string) $app['cancelled'];
			}
		}
		return $status;
	}

	private function booking_matches_filters( array $booking, $date_from, $date_to, $status_filter, $paid_filter ) {
		if ( $status_filter !== '' && strcasecmp( $status_filter, 'All' ) !== 0 ) {
			if ( strcasecmp( $booking['status'], $status_filter ) !== 0 ) {
				return false;
			}
		}

		if ( $paid_filter === 'paid' && ! $booking['is_paid'] ) {
			return false;
		}
		if ( $paid_filter === 'unpaid' && $booking['is_paid'] ) {
			return false;
		}

		if ( $date_from !== '' || $date_to !== '' ) {
			$has_match = false;
			foreach ( $booking['appointments'] as $app ) {
				$d = $app['date'];
				if ( $d === '' ) {
					continue;
				}
				if ( $date_from !== '' && $d < $date_from ) {
					continue;
				}
				if ( $date_to !== '' && $d > $date_to ) {
					continue;
				}
				$has_match = true;
				break;
			}
			if ( ! $has_match ) {
				return false;
			}
		}

		return true;
	}

	private function date_bucket( $iso_date, $group_by, DateTimeZone $tz ) {
		if ( $group_by === 'month' ) {
			return substr( $iso_date, 0, 7 );
		}
		if ( $group_by === 'week' ) {
			$dt = $this->availability->parse_iso_date( $iso_date, $tz );
			return $dt ? $dt->format( 'o-\WW' ) : $iso_date;
		}
		return $iso_date;
	}
}
