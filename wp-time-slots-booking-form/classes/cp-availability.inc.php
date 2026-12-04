<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless server-side availability calculator for WP Time Slots Booking Form.
 *
 * Replicates the browser-side fslots rules (working_dates, slots_special,
 * invalidDates ranges, minDate/maxDate with @HH:MM and relative hours/days,
 * multi-quantity capacity subtraction, and duration-based blocks `dr`).
 */
class CP_TimeSlotsBooking_Availability {

	/** @var CP_TimeSlotsBookingPlugin */
	private $plugin;

	/** Hard cap on days returned per single range query (protects memory & LLM context). */
	const MAX_RANGE_DAYS = 62;

	/** Maximum days to scan forward when searching for next available dates. */
	const MAX_SCAN_DAYS = 365;

	public function __construct( CP_TimeSlotsBookingPlugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Safely clean raw JSON string using plugin helper or fallback function.
	 *
	 * @param string $raw
	 * @return string
	 */
	public function clean_json_string( $raw ) {
		$raw = (string) $raw;
		if ( method_exists( $this->plugin, 'cleanJSON' ) ) {
			return (string) $this->plugin->cleanJSON( $raw );
		}
		if ( function_exists( 'cptslotsb_cleanJSON' ) ) {
			return (string) cptslotsb_cleanJSON( $raw );
		}
		return $raw;
	}

	/**
	 * Load a calendar DB row and decode its form_structure JSON.
	 *
	 * @param int $calendar_id
	 * @return array{row:object,fields:array,meta:object}|WP_Error
	 */
	public function load_calendar( $calendar_id ) {
		global $wpdb;

		$calendar_id = intval( $calendar_id );
		if ( $calendar_id <= 0 ) {
			return new WP_Error(
				'invalid_calendar_id',
				__( 'Calendar ID must be a positive integer.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$table = $wpdb->prefix . $this->plugin->table_items;
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $calendar_id ) );
		if ( ! $row ) {
			return new WP_Error(
				'calendar_not_found',
				__( 'Calendar not found.', 'wp-time-slots-booking-form' ),
				array( 'status' => 404 )
			);
		}

		$raw     = ! empty( $row->form_structure ) ? $row->form_structure : CP_TSLOTSBOOK_DEFAULT_form_structure;
		$decoded = json_decode( $this->clean_json_string( $raw ) );
		if ( ! is_array( $decoded ) || ! isset( $decoded[0] ) || ! is_array( $decoded[0] ) ) {
			return new WP_Error(
				'invalid_form_structure',
				__( 'Calendar form structure could not be parsed.', 'wp-time-slots-booking-form' ),
				array( 'status' => 500 )
			);
		}

		$meta = ( isset( $decoded[1] ) && is_array( $decoded[1] ) && isset( $decoded[1][0] ) && is_object( $decoded[1][0] ) )
			? $decoded[1][0]
			: new stdClass();

		return array(
			'row'    => $row,
			'fields' => $decoded[0],
			'meta'   => $meta,
		);
	}

	/**
	 * Return all fslots fields from a decoded fields array.
	 *
	 * @param array $fields
	 * @return array
	 */
	public function get_all_fslots_fields( array $fields ) {
		$fslots_fields = array();
		foreach ( $fields as $field ) {
			if ( is_object( $field ) && isset( $field->ftype ) && $field->ftype === 'fslots' ) {
				$fslots_fields[] = $field;
			}
		}
		return $fslots_fields;
	}

	/**
	 * Resolve the target fslots field from a loaded calendar.
	 *
	 * @param array  $fields
	 * @param string $field_name Optional specific fslots field name; defaults to first fslots field.
	 * @return object|WP_Error
	 */
	public function resolve_fslots_field( array $fields, $field_name = '' ) {
		$fslots_fields = $this->get_all_fslots_fields( $fields );

		if ( empty( $fslots_fields ) ) {
			return new WP_Error(
				'no_fslots_field',
				__( 'This calendar does not contain a time slots field.', 'wp-time-slots-booking-form' ),
				array( 'status' => 404 )
			);
		}

		if ( $field_name !== '' ) {
			foreach ( $fslots_fields as $field ) {
				if ( isset( $field->name ) && $field->name === $field_name ) {
					return $field;
				}
			}
			return new WP_Error(
				'fslots_field_not_found',
				__( 'Requested time slots field was not found in this calendar.', 'wp-time-slots-booking-form' ),
				array( 'status' => 404 )
			);
		}

		return $fslots_fields[0];
	}

	/**
	 * Calculate slot availability across a date range [date_from, date_to] (inclusive).
	 *
	 * @param int    $calendar_id
	 * @param string $date_from   YYYY-MM-DD
	 * @param string $date_to     YYYY-MM-DD
	 * @param array  $args {
	 *     @type string                 $field_name          Specific fslots field name (default: first).
	 *     @type int                    $quantity            Total required capacity (default: 1).
	 *     @type int[]                  $quantities          Optional [q1..q5] breakdown for pricing.
	 *     @type bool                   $include_unavailable Include fully booked slots in output (default: false).
	 *     @type bool                   $include_closed_days Include closed/blackout days in `days` array (default: false).
	 *     @type bool                   $ignore_min_max      Bypass minDate/maxDate (admin mode; default: false).
	 *     @type int                    $exclude_booking_id  Optional booking ID to ignore (useful when rescheduling).
	 *     @type DateTimeInterface|null $now                 Reference site time (default: current_datetime()).
	 * }
	 * @return array|WP_Error
	 */
	public function get_availability( $calendar_id, $date_from, $date_to, array $args = array() ) {
		$loaded = $this->load_calendar( $calendar_id );
		if ( is_wp_error( $loaded ) ) {
			return $loaded;
		}

		$field_name = isset( $args['field_name'] ) ? sanitize_key( $args['field_name'] ) : '';
		$field      = $this->resolve_fslots_field( $loaded['fields'], $field_name );
		if ( is_wp_error( $field ) ) {
			return $field;
		}

		$tz      = wp_timezone();
		$from_dt = $this->parse_iso_date( $date_from, $tz );
		$to_dt   = $this->parse_iso_date( $date_to, $tz );
		if ( ! $from_dt || ! $to_dt ) {
			return new WP_Error(
				'invalid_date_format',
				__( 'Dates must be valid YYYY-MM-DD strings.', 'wp-time-slots-booking-form' ),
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

		$span_days = (int) $from_dt->diff( $to_dt )->days + 1;
		if ( $span_days > self::MAX_RANGE_DAYS ) {
			return new WP_Error(
				'date_range_too_large',
				sprintf( __( 'Date range cannot exceed %d days per request.', 'wp-time-slots-booking-form' ), self::MAX_RANGE_DAYS ),
				array( 'status' => 400 )
			);
		}

		$now = ( isset( $args['now'] ) && $args['now'] instanceof DateTimeInterface )
			? DateTimeImmutable::createFromInterface( $args['now'] )->setTimezone( $tz )
			: current_datetime();

		$quantities = $this->normalize_quantities( $args );
		$req_qty    = max( 1, array_sum( $quantities ) );

		$include_unavailable = ! empty( $args['include_unavailable'] );
		$include_closed_days = ! empty( $args['include_closed_days'] );
		$ignore_min_max      = ! empty( $args['ignore_min_max'] );
		$exclude_booking_id  = isset( $args['exclude_booking_id'] ) ? intval( $args['exclude_booking_id'] ) : 0;

		$calendar_row = $loaded['row'];
		$date_format  = $this->resolve_date_format( $calendar_row, $field );

		$min_bound = $ignore_min_max ? null : $this->parse_bound_datetime(
			isset( $field->minDate ) ? (string) $field->minDate : '',
			false,
			$date_format,
			$now,
			$tz
		);
		$max_bound = $ignore_min_max ? null : $this->parse_bound_datetime(
			isset( $field->maxDate ) ? (string) $field->maxDate : '',
			true,
			$date_format,
			$now,
			$tz
		);

		$invalid_dates = $this->parse_invalid_dates( isset( $field->invalidDates ) ? (string) $field->invalidDates : '' );
		$special_map   = $this->index_special_dates( isset( $field->slots_special ) ? $field->slots_special : array() );
		$working_dates = $this->normalize_working_dates( isset( $field->working_dates ) ? $field->working_dates : null );
		$slotsavail    = $this->normalize_slotsavail( isset( $field->slotsavail ) ? $field->slotsavail : null );

		$booked_by_date = $this->load_booked_slots_in_range(
			intval( $calendar_row->id ),
			(string) $field->name,
			$from_dt->format( 'Y-m-d' ),
			$to_dt->format( 'Y-m-d' ),
			$exclude_booking_id
		);

		$days_output     = array();
		$available_total = 0;

		for ( $cursor = $from_dt; $cursor <= $to_dt; $cursor = $cursor->modify( '+1 day' ) ) {
			$day_result = $this->evaluate_day(
				$cursor,
				$field,
				$working_dates,
				$slotsavail,
				$special_map,
				$invalid_dates,
				isset( $booked_by_date[ $cursor->format( 'Y-m-d' ) ] ) ? $booked_by_date[ $cursor->format( 'Y-m-d' ) ] : array(),
				$min_bound,
				$max_bound,
				$quantities,
				$req_qty,
				$include_unavailable
			);

			$available_total += $day_result['available_slots_count'];

			if ( $include_closed_days || $day_result['available_slots_count'] > 0 || ( $include_unavailable && ! empty( $day_result['slots'] ) ) ) {
				$days_output[] = $day_result;
			}
		}

		return array(
			'calendar_id'           => intval( $calendar_row->id ),
			'calendar_name'         => (string) $calendar_row->form_name,
			'field_name'            => (string) $field->name,
			'timezone'              => $tz->getName(),
			'date_from'             => $from_dt->format( 'Y-m-d' ),
			'date_to'               => $to_dt->format( 'Y-m-d' ),
			'requested_quantity'    => $req_qty,
			'min_slots_per_booking' => max( 1, intval( isset( $field->min_quantity ) ? $field->min_quantity : 1 ) ),
			'max_slots_per_booking' => intval( isset( $field->max_quantity ) ? $field->max_quantity : 0 ),
			'military_time'         => ( ! isset( $field->militaryTime ) || intval( $field->militaryTime ) !== 0 ),
			'pricing_enabled'       => ! empty( $field->showTotalCost ),
			'currency_format'       => isset( $field->showTotalCostFormat ) ? (string) $field->showTotalCostFormat : '$ {0}',
			'bounds'                => array(
				'min_datetime' => $min_bound ? $min_bound->format( DATE_ATOM ) : null,
				'max_datetime' => $max_bound ? $max_bound->format( DATE_ATOM ) : null,
			),
			'total_available_slots' => $available_total,
			'days'                  => $days_output,
		);
	}

	/**
	 * Scan forward from a starting date to return the next N dates with at least one open slot.
	 *
	 * @param int   $calendar_id
	 * @param int   $count       Number of open dates to find (1..31).
	 * @param array $args        Same options as get_availability(), plus optional `start_date` (YYYY-MM-DD).
	 * @return array|WP_Error
	 */
	public function find_next_available_dates( $calendar_id, $count = 5, array $args = array() ) {
		$count = max( 1, min( 31, intval( $count ) ) );
		$tz    = wp_timezone();
		$now   = ( isset( $args['now'] ) && $args['now'] instanceof DateTimeInterface )
			? DateTimeImmutable::createFromInterface( $args['now'] )->setTimezone( $tz )
			: current_datetime();

		$start_str = ! empty( $args['start_date'] ) ? (string) $args['start_date'] : $now->format( 'Y-m-d' );
		$start_dt  = $this->parse_iso_date( $start_str, $tz );
		if ( ! $start_dt ) {
			return new WP_Error(
				'invalid_date_format',
				__( 'start_date must be a valid YYYY-MM-DD string.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$found_days = array();
		$scanned    = 0;
		$chunk_size = 31;
		$meta_shell = null;

		while ( count( $found_days ) < $count && $scanned < self::MAX_SCAN_DAYS ) {
			$chunk_start = $start_dt->modify( '+' . $scanned . ' days' );
			$remaining   = min( $chunk_size, self::MAX_SCAN_DAYS - $scanned );
			$chunk_end   = $chunk_start->modify( '+' . ( $remaining - 1 ) . ' days' );

			$chunk_args = array_merge(
				$args,
				array(
					'include_unavailable' => false,
					'include_closed_days' => false,
					'now'                 => $now,
				)
			);

			$res = $this->get_availability(
				$calendar_id,
				$chunk_start->format( 'Y-m-d' ),
				$chunk_end->format( 'Y-m-d' ),
				$chunk_args
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}

			$meta_shell = $res;
			foreach ( $res['days'] as $day ) {
				if ( $day['available_slots_count'] > 0 ) {
					$found_days[] = $day;
					if ( count( $found_days ) >= $count ) {
						break;
					}
				}
			}

			$scanned += $remaining;

			// Stop early if we've passed maxDate.
			if ( ! empty( $res['bounds']['max_datetime'] ) ) {
				$max_dt = new DateTimeImmutable( $res['bounds']['max_datetime'] );
				if ( $chunk_end >= $max_dt ) {
					break;
				}
			}
		}

		$meta_shell['days']                  = $found_days;
		$meta_shell['date_from']             = $start_dt->format( 'Y-m-d' );
		$meta_shell['date_to']               = $start_dt->modify( '+' . max( 0, $scanned - 1 ) . ' days' )->format( 'Y-m-d' );
		$meta_shell['requested_dates_count'] = $count;
		$meta_shell['found_dates_count']     = count( $found_days );
		$meta_shell['total_available_slots'] = array_sum( wp_list_pluck( $found_days, 'available_slots_count' ) );

		return $meta_shell;
	}

	/**
	 * Validate a proposed set of slot selections before inserting a booking.
	 *
	 * @param int   $calendar_id
	 * @param array $selections List of ['date' => 'YYYY-MM-DD', 'time' => 'HH:MM', 'quantity' => int]
	 * @param array $args       Optional overrides (field_name, ignore_min_max, exclude_booking_id, now).
	 * @return true|WP_Error
	 */
	public function validate_slot_selection( $calendar_id, array $selections, array $args = array() ) {
		if ( empty( $selections ) ) {
			return new WP_Error(
				'empty_selection',
				__( 'At least one time slot must be selected.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$grouped  = array();
		$min_date = null;
		$max_date = null;

		foreach ( $selections as $sel ) {
			$d = isset( $sel['date'] ) ? trim( (string) $sel['date'] ) : '';
			$t = isset( $sel['time'] ) ? $this->normalize_hhmm( (string) $sel['time'] ) : '';
			$q = isset( $sel['quantity'] ) ? intval( $sel['quantity'] ) : 1;

			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || $t === '' || $q < 1 ) {
				return new WP_Error(
					'invalid_slot_item',
					__( 'Each slot must specify a valid date (YYYY-MM-DD), time (HH:MM), and positive quantity.', 'wp-time-slots-booking-form' ),
					array( 'status' => 400 )
				);
			}

			$key = $d . ' ' . $t;
			if ( ! isset( $grouped[ $key ] ) ) {
				$grouped[ $key ] = array(
					'date'     => $d,
					'time'     => $t,
					'quantity' => 0,
				);
			}
			$grouped[ $key ]['quantity'] += $q;

			if ( $min_date === null || $d < $min_date ) {
				$min_date = $d;
			}
			if ( $max_date === null || $d > $max_date ) {
				$max_date = $d;
			}
		}

		$tz        = wp_timezone();
		$min_dt    = $this->parse_iso_date( $min_date, $tz );
		$max_dt    = $this->parse_iso_date( $max_date, $tz );
		if ( ! $min_dt || ! $max_dt ) {
			return new WP_Error(
				'invalid_date_format',
				__( 'Each slot must specify a valid YYYY-MM-DD date.', 'wp-time-slots-booking-form' ),
				array( 'status' => 400 )
			);
		}

		$query_args = array_merge(
			$args,
			array(
				'quantity'            => 1,
				'include_unavailable' => true,
				'include_closed_days' => true,
			)
		);

		$slot_index = array();
		$avail      = null;
		$span_days  = (int) $min_dt->diff( $max_dt )->days + 1;

		if ( $span_days <= self::MAX_RANGE_DAYS ) {
			$avail = $this->get_availability( $calendar_id, $min_date, $max_date, $query_args );
			if ( is_wp_error( $avail ) ) {
				return $avail;
			}
			foreach ( $avail['days'] as $day ) {
				foreach ( $day['slots'] as $slot ) {
					$slot_index[ $day['date'] . ' ' . $slot['time'] ] = $slot;
				}
			}
		} else {
			$unique_dates = array_unique( wp_list_pluck( $grouped, 'date' ) );
			foreach ( $unique_dates as $d_str ) {
				$day_avail = $this->get_availability( $calendar_id, $d_str, $d_str, $query_args );
				if ( is_wp_error( $day_avail ) ) {
					return $day_avail;
				}
				if ( $avail === null ) {
					$avail = $day_avail;
				}
				foreach ( $day_avail['days'] as $day ) {
					foreach ( $day['slots'] as $slot ) {
						$slot_index[ $day['date'] . ' ' . $slot['time'] ] = $slot;
					}
				}
			}
		}

		$skip_limits = ! empty( $args['skip_slot_limits'] );
		$slot_count  = count( $selections );
		if ( ! $skip_limits && $slot_count < $avail['min_slots_per_booking'] ) {
			return new WP_Error(
				'below_min_slots',
				sprintf( __( 'Please select at least %d slot(s).', 'wp-time-slots-booking-form' ), $avail['min_slots_per_booking'] ),
				array( 'status' => 400 )
			);
		}
		if ( ! $skip_limits && $avail['max_slots_per_booking'] > 0 && $slot_count > $avail['max_slots_per_booking'] ) {
			return new WP_Error(
				'exceeds_max_slots',
				sprintf( __( 'You may select at most %d slot(s) per booking.', 'wp-time-slots-booking-form' ), $avail['max_slots_per_booking'] ),
				array( 'status' => 400 )
			);
		}

		foreach ( $grouped as $key => $req ) {
			if ( ! isset( $slot_index[ $key ] ) ) {
				return new WP_Error(
					'slot_not_available',
					sprintf( __( 'Time slot %s is not offered or outside booking date bounds.', 'wp-time-slots-booking-form' ), $key ),
					array( 'status' => 409 )
				);
			}
			if ( $slot_index[ $key ]['remaining'] < $req['quantity'] ) {
				return new WP_Error(
					'insufficient_capacity',
					sprintf(
						__( 'Time slot %1$s only has %2$d space(s) remaining (requested %3$d).', 'wp-time-slots-booking-form' ),
						$key,
						$slot_index[ $key ]['remaining'],
						$req['quantity']
					),
					array( 'status' => 409 )
				);
			}
		}

		return true;
	}

	/**
	 * Parse comma-separated MM/DD/YYYY dates and MM/DD/YYYY-MM/DD/YYYY ranges into a ['YYYY-MM-DD' => true] map.
	 *
	 * @param string $raw
	 * @return array<string,bool>
	 */
	public function parse_invalid_dates( $raw ) {
		$map     = array();
		$cleaned = preg_replace( '/\s+/', '', (string) $raw );
		if ( $cleaned === '' ) {
			return $map;
		}

		$tokens = explode( ',', $cleaned );
		foreach ( $tokens as $token ) {
			$parts = explode( '-', $token );
			if ( count( $parts ) === 2 ) {
				$start = $this->parse_us_slash_date( $parts[0] );
				$end   = $this->parse_us_slash_date( $parts[1] );
				if ( $start && $end ) {
					$guard = 0;
					for ( $cur = $start; $cur <= $end && $guard < 1000; $cur = $cur->modify( '+1 day' ) ) {
						$map[ $cur->format( 'Y-m-d' ) ] = true;
						$guard++;
					}
				}
			} else {
				foreach ( $parts as $single ) {
					$dt = $this->parse_us_slash_date( $single );
					if ( $dt ) {
						$map[ $dt->format( 'Y-m-d' ) ] = true;
					}
				}
			}
		}

		ksort( $map );
		return $map;
	}

	/**
	 * Normalize working_dates array (index 0=Sun .. 6=Sat).
	 *
	 * @param mixed $raw
	 * @return bool[]
	 */
	public function normalize_working_dates( $raw ) {
		if ( is_array( $raw ) && count( $raw ) === 7 ) {
			return array_map( 'boolval', $raw );
		}
		return array( true, true, true, true, true, true, true );
	}

	/**
	 * Normalize slotsavail object/array (keys d0..d6).
	 *
	 * @param mixed $raw
	 * @return array
	 */
	public function normalize_slotsavail( $raw ) {
		if ( is_object( $raw ) ) {
			return get_object_vars( $raw );
		}
		if ( is_array( $raw ) ) {
			return $raw;
		}
		$default = array();
		for ( $d = 1; $d <= 5; $d++ ) {
			$default[ 'd' . $d ] = array( (object) array( 'h1' => 8, 'm1' => 0, 'c' => 1, 'p' => 0, 'min' => 480 ) );
		}
		return $default;
	}

	/**
	 * Evaluate a single day's slots, remaining capacity, occupancy, and pricing.
	 */
	private function evaluate_day(
		DateTimeImmutable $date_dt,
		$field,
		array $working_dates,
		array $slotsavail,
		array $special_map,
		array $invalid_dates,
		array $day_booked,
		$min_bound,
		$max_bound,
		array $quantities,
		$req_qty,
		$include_unavailable
	) {
		$date_str   = $date_dt->format( 'Y-m-d' );
		$dow        = (int) $date_dt->format( 'w' );
		$is_special = array_key_exists( $date_str, $special_map );

		$base = array(
			'date'                  => $date_str,
			'day_of_week'           => $dow,
			'is_special_date'       => $is_special,
			'is_closed'             => false,
			'closed_reason'         => null,
			'total_capacity'        => 0,
			'used_capacity'         => 0,
			'occupancy_percent'     => 0,
			'available_slots_count' => 0,
			'slots'                 => array(),
		);

		// 1. Non-working weekday without a special-date override.
		if ( empty( $working_dates[ $dow ] ) && ! $is_special ) {
			$base['is_closed']     = true;
			$base['closed_reason'] = 'non_working_day';
			return $base;
		}

		// 2. invalidDates overrides BOTH working days and special dates (matches JS).
		if ( isset( $invalid_dates[ $date_str ] ) ) {
			$base['is_closed']     = true;
			$base['closed_reason'] = 'blackout_date';
			return $base;
		}

		// 3. Pick slot template list.
		$raw_slots = $is_special
			? $special_map[ $date_str ]
			: ( isset( $slotsavail[ 'd' . $dow ] ) ? $slotsavail[ 'd' . $dow ] : array() );

		if ( empty( $raw_slots ) ) {
			$base['is_closed']     = true;
			$base['closed_reason'] = 'no_slots_configured';
			return $base;
		}

		$slots   = array();
		$total_c = 0;
		foreach ( $raw_slots as $raw ) {
			$h1  = intval( is_object( $raw ) ? ( isset( $raw->h1 ) ? $raw->h1 : 0 ) : ( isset( $raw['h1'] ) ? $raw['h1'] : 0 ) );
			$m1  = intval( is_object( $raw ) ? ( isset( $raw->m1 ) ? $raw->m1 : 0 ) : ( isset( $raw['m1'] ) ? $raw['m1'] : 0 ) );
			$cap = max( 0, intval( is_object( $raw ) ? ( isset( $raw->c ) ? $raw->c : 0 ) : ( isset( $raw['c'] ) ? $raw['c'] : 0 ) ) );
			$p   = intval( is_object( $raw ) ? ( isset( $raw->p ) ? $raw->p : 0 ) : ( isset( $raw['p'] ) ? $raw['p'] : 0 ) );
			$min = ( $h1 * 60 ) + $m1;

			$slots[] = array(
				'h1'        => $h1,
				'm1'        => $m1,
				'min'       => $min,
				'capacity'  => $cap,
				'remaining' => $cap,
				'p'         => $p,
			);
			$total_c += $cap;
		}

		usort(
			$slots,
			function ( $a, $b ) {
				return $a['min'] <=> $b['min'];
			}
		);

		// 4. Subtract booked slots (including `dr` duration blocks).
		$used_c = 0;
		foreach ( $day_booked as $used ) {
			$u_min  = ( intval( $used['h1'] ) * 60 ) + intval( $used['m1'] );
			$u_cap  = intval( $used['quantity1'] )
				+ intval( $used['quantity2'] )
				+ intval( $used['quantity3'] )
				+ intval( $used['quantity4'] )
				+ intval( $used['quantity5'] );
			$has_dr = isset( $used['dr'] );
			$dr_min = $has_dr ? intval( $used['dr'] ) : 0;

			$used_c += $u_cap;

			foreach ( $slots as &$slot ) {
				$matches = ( $slot['min'] === $u_min )
					|| ( $has_dr && $slot['min'] >= $u_min && $slot['min'] <= ( $u_min + $dr_min ) );
				if ( $matches ) {
					$slot['remaining'] = max( 0, $slot['remaining'] - $u_cap );
				}
			}
			unset( $slot );
		}

		// 5. Filter by minDate / maxDate bounds and format output.
		$military        = ( ! isset( $field->militaryTime ) || intval( $field->militaryTime ) !== 0 );
		$currency_format = isset( $field->showTotalCostFormat ) ? (string) $field->showTotalCostFormat : '$ {0}';
		$pricing_enabled = ! empty( $field->showTotalCost );

		$output_slots    = array();
		$available_count = 0;

		foreach ( $slots as $slot ) {
			$slot_dt = $date_dt->setTime( $slot['h1'], $slot['m1'], 0 );

			if ( $min_bound && $slot_dt <= $min_bound ) {
				continue;
			}
			if ( $max_bound && $slot_dt >= $max_bound ) {
				continue;
			}

			$is_available = ( $slot['remaining'] >= $req_qty );
			if ( $is_available ) {
				$available_count++;
			}

			if ( ! $is_available && ! $include_unavailable ) {
				continue;
			}

			$price_info = $this->calculate_slot_price( $field, $slot['p'], $quantities, 1 );
			$time_24    = sprintf( '%02d:%02d', $slot['h1'], $slot['m1'] );

			$output_slots[] = array(
				'time'            => $time_24,
				'display_time'    => $this->format_slot_time( $slot['h1'], $slot['m1'], $military ),
				'datetime'        => $slot_dt->format( DATE_ATOM ),
				'available'       => $is_available,
				'capacity'        => $slot['capacity'],
				'remaining'       => $slot['remaining'],
				'price_index'     => $price_info['price_index'],
				'price_tier'      => $price_info['tier_name'],
				'price'           => $price_info['amount'],
				'formatted_price' => $pricing_enabled
					? str_replace( '{0}', number_format( $price_info['amount'], 2, '.', '' ), $currency_format )
					: null,
			);
		}

		$base['total_capacity']        = $total_c;
		$base['used_capacity']         = $used_c;
		$base['occupancy_percent']     = $total_c > 0 ? min( 100, (int) round( ( 100 * $used_c ) / $total_c ) ) : 0;
		$base['available_slots_count'] = $available_count;
		$base['slots']                 = $output_slots;

		return $base;
	}

	/**
	 * Fetch active booked slots for a calendar/field within [date_from, date_to], grouped by YYYY-MM-DD.
	 */
	private function load_booked_slots_in_range( $calendar_id, $field_name, $date_from, $date_to, $exclude_booking_id = 0 ) {
		global $wpdb;

		$table = $wpdb->prefix . $this->plugin->table_messages;
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, posted_data FROM {$table} WHERE formid = %d",
				$calendar_id
			)
		);

		/**
		 * Statuses that consume slot capacity.
		 * Default `array( '' )` matches core get_slots (Approved only).
		 */
		$blocking_statuses = apply_filters( 'cptslotsb_availability_blocking_statuses', array( '' ), $calendar_id );

		$by_date = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( $exclude_booking_id > 0 && intval( $row->id ) === $exclude_booking_id ) {
					continue;
				}
				if ( empty( $row->posted_data ) ) {
					continue;
				}

				$data = @unserialize( $row->posted_data, array( 'allowed_classes' => false ) );
				if ( ! is_array( $data ) || empty( $data['apps'] ) || ! is_array( $data['apps'] ) ) {
					continue;
				}

				foreach ( $data['apps'] as $app ) {
					if ( ! is_array( $app ) || empty( $app['date'] ) || empty( $app['slot'] ) ) {
						continue;
					}

					$status = isset( $app['cancelled'] ) ? (string) $app['cancelled'] : '';
					if ( ! in_array( $status, $blocking_statuses, true ) ) {
						continue;
					}

					if ( $field_name !== '' && ! empty( $app['field'] ) && $app['field'] !== $field_name ) {
						continue;
					}

					$app_date = (string) $app['date'];
					if ( $app_date < $date_from || $app_date > $date_to ) {
						continue;
					}

					if ( ! preg_match( '/^(\d{1,2}):(\d{2})/', (string) $app['slot'], $m ) ) {
						continue;
					}

					$entry = array(
						'd'         => $app_date,
						'h1'        => intval( $m[1] ),
						'm1'        => intval( $m[2] ),
						'quantity1' => isset( $app['quantity1'] ) ? intval( $app['quantity1'] ) : 0,
						'quantity2' => isset( $app['quantity2'] ) ? intval( $app['quantity2'] ) : 0,
						'quantity3' => isset( $app['quantity3'] ) ? intval( $app['quantity3'] ) : 0,
						'quantity4' => isset( $app['quantity4'] ) ? intval( $app['quantity4'] ) : 0,
						'quantity5' => isset( $app['quantity5'] ) ? intval( $app['quantity5'] ) : 0,
					);
					if ( isset( $app['dr'] ) ) {
						$entry['dr'] = intval( $app['dr'] );
					}

					$by_date[ $app_date ][] = $entry;
				}
			}
		}

		/**
		 * Allow add-ons (Shared Availability, iCal Import, Google Calendar Sync)
		 * to inject or modify booked/blocked slots for the queried window.
		 */
		return apply_filters(
			'cptslotsb_availability_booked_slots',
			$by_date,
			$calendar_id,
			$field_name,
			$date_from,
			$date_to
		);
	}

	/**
	 * Parse minDate or maxDate strings matching 37_fbuilder.fslots.js behavior.
	 */
	private function parse_bound_datetime( $raw, $is_max, $jq_date_format, DateTimeImmutable $now, DateTimeZone $tz ) {
		$raw = trim( (string) $raw );
		if ( $raw === '' ) {
			return null;
		}

		$explicit_time = '';
		if ( strpos( $raw, '@' ) !== false ) {
			list( $raw, $explicit_time ) = explode( '@', $raw, 2 );
			$raw           = trim( $raw );
			$explicit_time = trim( $explicit_time );
		}

		$dt = null;

		if ( strlen( $raw ) < 6 && stripos( $raw, 'h' ) !== false ) {
			$hours   = floatval( str_ireplace( 'h', '', $raw ) );
			$seconds = (int) round( $hours * 3600 );
			$dt      = $now->modify( ( $seconds >= 0 ? '+' : '' ) . $seconds . ' seconds' );
		} elseif ( preg_match( '/^[+-]?\d+$/', $raw ) ) {
			$seconds = intval( $raw ) * 86400;
			$dt      = $now->modify( ( $seconds >= 0 ? '+' : '' ) . $seconds . ' seconds' );
		} elseif ( preg_match( '/^([+-]?\d+\s*[dwmy]\s*)+$/i', $raw ) ) {
			$dt = $now->setTime( $is_max ? 23 : 0, $is_max ? 59 : 0, 0 );
			if ( preg_match_all( '/([+-]?\d+)\s*([dwmy])/i', $raw, $matches, PREG_SET_ORDER ) ) {
				$unit_map = array(
					'd' => 'days',
					'w' => 'weeks',
					'm' => 'months',
					'y' => 'years',
				);
				foreach ( $matches as $m ) {
					$val  = intval( $m[1] );
					$unit = $unit_map[ strtolower( $m[2] ) ];
					$dt   = $dt->modify( ( $val >= 0 ? '+' : '' ) . $val . ' ' . $unit );
				}
			}
		} else {
			$parsed = $this->parse_date_by_jquery_format( $raw, $jq_date_format, $tz );
			if ( ! $parsed ) {
				$parsed = $this->parse_iso_date( $raw, $tz );
			}
			if ( $parsed ) {
				$dt = $is_max
					? $parsed->setTime( 23, 59, 0 )
					: $parsed->setTime( 0, 0, 0 );
			}
		}

		if ( ! $dt ) {
			return null;
		}

		if ( $explicit_time !== '' && preg_match( '/^(\d{1,2}):(\d{2})$/', $explicit_time, $tm ) ) {
			$h = intval( $tm[1] );
			$m = intval( $tm[2] );
			if ( $h >= 0 && $h < 24 && $m >= 0 && $m < 60 ) {
				$dt = $dt->setTime( $h, $m, 0 );
			}
		}

		return $dt;
	}

	/**
	 * Calculate price for a single slot at a given price index and quantity breakdown.
	 */
	public function calculate_slot_price( $field, $price_index, array $quantities, $total_slots = 1 ) {
		$prices = ( isset( $field->prices ) && is_array( $field->prices ) ) ? $field->prices : array();
		if ( $price_index < 0 || $price_index >= count( $prices ) ) {
			$price_index = 0;
		}

		$tier      = isset( $prices[ $price_index ] ) ? $prices[ $price_index ] : null;
		$tier_name = ( is_object( $tier ) && isset( $tier->name ) ) ? (string) $tier->name : 'default';
		$slot_idx  = max( 0, intval( $total_slots ) - 1 );
		$amount    = 0.0;

		if ( is_object( $tier ) ) {
			if ( ! empty( $field->flatPrice ) ) {
				if ( isset( $tier->price1 ) && is_array( $tier->price1 ) && ! empty( $tier->price1 ) ) {
					$idx    = isset( $tier->price1[ $slot_idx ] ) ? $slot_idx : ( count( $tier->price1 ) - 1 );
					$amount = floatval( $tier->price1[ $idx ] );
				}
			} else {
				for ( $q = 1; $q <= 5; $q++ ) {
					$prop = 'price' . $q;
					$unit = 0.0;
					if ( isset( $tier->$prop ) && is_array( $tier->$prop ) && ! empty( $tier->$prop ) ) {
						$idx  = isset( $tier->$prop[ $slot_idx ] ) ? $slot_idx : ( count( $tier->$prop ) - 1 );
						$unit = floatval( $tier->$prop[ $idx ] );
					}
					$qty     = isset( $quantities[ $q - 1 ] ) ? intval( $quantities[ $q - 1 ] ) : 0;
					$amount += $unit * $qty;
				}
			}
		}

		return array(
			'price_index' => $price_index,
			'tier_name'   => $tier_name,
			'amount'      => round( $amount, 2 ),
		);
	}

	private function resolve_date_format( $calendar_row, $field ) {
		if ( ! empty( $calendar_row->date_format ) ) {
			return (string) $calendar_row->date_format;
		}
		return ! empty( $field->dateFormat ) ? (string) $field->dateFormat : 'mm/dd/yy';
	}

	private function normalize_quantities( array $args ) {
		if ( ! empty( $args['quantities'] ) && is_array( $args['quantities'] ) ) {
			$out = array();
			for ( $i = 0; $i < 5; $i++ ) {
				$out[] = isset( $args['quantities'][ $i ] ) ? max( 0, intval( $args['quantities'][ $i ] ) ) : 0;
			}
			if ( array_sum( $out ) > 0 ) {
				return $out;
			}
		}
		$q1 = isset( $args['quantity'] ) ? max( 1, intval( $args['quantity'] ) ) : 1;
		return array( $q1, 0, 0, 0, 0 );
	}

	private function index_special_dates( $raw ) {
		$map = array();
		if ( ! is_array( $raw ) ) {
			return $map;
		}
		foreach ( $raw as $entry ) {
			if ( is_object( $entry ) && ! empty( $entry->type ) ) {
				$map[ (string) $entry->type ] = ( isset( $entry->slots ) && is_array( $entry->slots ) ) ? $entry->slots : array();
			}
		}
		return $map;
	}

	public function parse_iso_date( $str, DateTimeZone $tz ) {
		$str = trim( (string) $str );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $str ) ) {
			return null;
		}
		$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $str, $tz );
		return ( $dt && $dt->format( 'Y-m-d' ) === $str ) ? $dt : null;
	}

	private function parse_us_slash_date( $str ) {
		if ( ! preg_match( '/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $str, $m ) ) {
			return null;
		}
		$month = intval( $m[1] );
		$day   = intval( $m[2] );
		$year  = intval( $m[3] );
		if ( ! checkdate( $month, $day, $year ) ) {
			return null;
		}
		return DateTimeImmutable::createFromFormat(
			'!Y-m-d',
			sprintf( '%04d-%02d-%02d', $year, $month, $day ),
			wp_timezone()
		);
	}

	private function parse_date_by_jquery_format( $date_str, $jq_format, DateTimeZone $tz ) {
		$php_format = strtr(
			(string) $jq_format,
			array(
				'DD' => 'l',
				'D'  => 'D',
				'MM' => 'F',
				'M'  => 'M',
				'yy' => 'Y',
				'y'  => 'y',
				'mm' => 'm',
				'm'  => 'n',
				'dd' => 'd',
				'd'  => 'j',
			)
		);
		$dt = DateTimeImmutable::createFromFormat( '!' . $php_format, $date_str, $tz );
		return $dt ? $dt : null;
	}

	public function normalize_hhmm( $time ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( $time ), $m ) ) {
			return '';
		}
		$h = intval( $m[1] );
		$i = intval( $m[2] );
		if ( $h < 0 || $h > 23 || $i < 0 || $i > 59 ) {
			return '';
		}
		return sprintf( '%02d:%02d', $h, $i );
	}

	public function format_slot_time( $h, $m, $military ) {
		if ( $military ) {
			return sprintf( '%d:%02d', $h, $m );
		}
		$suffix = ( $h >= 12 ) ? ' PM' : ' AM';
		$h12    = $h % 12;
		if ( $h12 === 0 ) {
			$h12 = 12;
		}
		return sprintf( '%d:%02d%s', $h12, $m, $suffix );
	}
}
