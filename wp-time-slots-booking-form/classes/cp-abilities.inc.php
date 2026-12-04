<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress Abilities API & official MCP Adapter registration for WP Time Slots Booking Form.
 *
 * Phase 1 (Read-Only):
 *  - wp-time-slots/list-calendars
 *  - wp-time-slots/get-calendar-config
 *  - wp-time-slots/get-available-slots
 *  - wp-time-slots/find-next-available-dates
 *  - wp-time-slots/list-bookings
 *  - wp-time-slots/get-booking
 *  - wp-time-slots/get-booking-stats
 *
 * Phase 2 (Safe Writes — gated behind cptslotsb_mcp_allow_writes):
 *  - wp-time-slots/create-calendar
 *  - wp-time-slots/update-booking-status
 *  - wp-time-slots/update-payment-status
 *  - wp-time-slots/create-booking
 *  - wp-time-slots/block-time-slots
 */
class CP_TimeSlotsBooking_Abilities {

	const CATEGORY_SLUG = 'wp-time-slots-booking';

	/** @var CP_TimeSlotsBookingPlugin */
	private $plugin;

	/** @var CP_TimeSlotsBooking_Abilities_Service */
	private $service;

	public function __construct(
		CP_TimeSlotsBookingPlugin $plugin,
		CP_TimeSlotsBooking_Abilities_Service $service
	) {
		$this->plugin  = $plugin;
		$this->service = $service;
	}

	/**
	 * Hook into the WordPress Abilities API if running on WordPress 6.9+.
	 */
	public function init() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	/**
	 * Register the plugin's ability category.
	 */
	public function register_categories() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			self::CATEGORY_SLUG,
			array(
				'label'       => __( 'WP Time Slots Booking', 'wp-time-slots-booking-form' ),
				'description' => __( 'Inspect booking calendars, check real-time time slot availability, and query customer appointments and statistics.', 'wp-time-slots-booking-form' ),
			)
		);
	}

	/**
	 * Build shared read-only metadata block respecting site opt-in settings.
	 *
	 * @param string $ability_name
	 * @return array
	 */
	private function get_readonly_meta( $ability_name ) {
		$mcp_enabled = ( get_option( 'cptslotsb_mcp_enabled', '0' ) === '1' );

		$mcp_public   = (bool) apply_filters( 'cptslotsb_abilities_mcp_public', $mcp_enabled, $ability_name, false );
		$show_in_rest = (bool) apply_filters( 'cptslotsb_abilities_show_in_rest', $mcp_enabled, $ability_name, false );

		return array(
			'annotations'  => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
			'show_in_rest' => $show_in_rest,
			'mcp'          => array(
				'public' => $mcp_public,
			),
		);
	}

	/**
	 * Build shared write metadata block requiring BOTH master MCP opt-in AND explicit write opt-in.
	 *
	 * @param string $ability_name
	 * @param bool   $idempotent
	 * @param bool   $destructive
	 * @return array
	 */
	private function get_write_meta( $ability_name, $idempotent = false, $destructive = false ) {
		$mcp_enabled  = ( get_option( 'cptslotsb_mcp_enabled', '0' ) === '1' );
		$write_opt_in = $mcp_enabled && ( get_option( 'cptslotsb_mcp_allow_writes', '0' ) === '1' );

		$mcp_public   = (bool) apply_filters( 'cptslotsb_abilities_mcp_public', $write_opt_in, $ability_name, true );
		$show_in_rest = (bool) apply_filters( 'cptslotsb_abilities_show_in_rest', $write_opt_in, $ability_name, true );

		return array(
			'annotations'  => array(
				'readonly'    => false,
				'destructive' => (bool) $destructive,
				'idempotent'  => (bool) $idempotent,
			),
			'show_in_rest' => $show_in_rest,
			'mcp'          => array(
				'public' => $mcp_public,
			),
		);
	}

	/**
	 * Register all Phase 1 (Read-Only) and Phase 2 (Write) abilities.
	 */
	public function register_abilities() {
		// Phase 1: Read-Only
		$this->register_list_calendars();
		$this->register_get_calendar_config();
		$this->register_get_available_slots();
		$this->register_find_next_available_dates();
		$this->register_list_bookings();
		$this->register_get_booking();
		$this->register_get_booking_stats();

		// Phase 2: Safe Writes
		$this->register_create_calendar();
		$this->register_update_booking_status();
		$this->register_update_payment_status();
		$this->register_create_booking();
		$this->register_block_time_slots();
	}

	private function register_list_calendars() {
		$name = 'wp-time-slots/list-calendars';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'List Booking Calendars', 'wp-time-slots-booking-form' ),
				'description'         => __( 'List all WP Time Slots Booking Form calendars the current user can access, including calendar ID, name, embed shortcode, working days, max slot capacity, pricing mode, and total booking count.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'properties'           => array(
						'search' => array(
							'type'        => 'string',
							'description' => __( 'Optional substring filter matched against calendar names.', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'total'     => array( 'type' => 'integer' ),
						'calendars' => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'calendar_id'           => array( 'type' => 'integer' ),
									'name'                  => array( 'type' => 'string' ),
									'shortcode'             => array( 'type' => 'string' ),
									'date_format'           => array( 'type' => 'string' ),
									'default_status'        => array( 'type' => 'string' ),
									'working_days'          => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
									'max_slot_capacity'     => array( 'type' => 'integer' ),
									'min_slots_per_booking' => array( 'type' => 'integer' ),
									'max_slots_per_booking' => array( 'type' => 'integer' ),
									'pricing_enabled'       => array( 'type' => 'boolean' ),
									'currency_format'       => array( 'type' => 'string' ),
									'fslots_fields_count'   => array( 'type' => 'integer' ),
									'total_bookings'        => array( 'type' => 'integer' ),
								),
							),
						),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_any_calendar' ),
				'execute_callback'    => array( $this->service, 'list_calendars' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_get_calendar_config() {
		$name = 'wp-time-slots/get-calendar-config';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Get Calendar Configuration', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Retrieve the structured configuration of a booking calendar, including weekly working days, configured time slots, special dates, blackout dates, booking bounds, quantity fields, pricing tiers, and form fields.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'calendar_id' ),
					'properties'           => array(
						'calendar_id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The ID of the booking calendar to inspect.', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'calendar_id'    => array( 'type' => 'integer' ),
						'name'           => array( 'type' => 'string' ),
						'shortcode'      => array( 'type' => 'string' ),
						'timezone'       => array( 'type' => 'string' ),
						'settings'       => array( 'type' => 'object' ),
						'schedules'      => array( 'type' => 'array' ),
						'form_fields'    => array( 'type' => 'array' ),
						'valid_statuses' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'get_calendar_config' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_get_available_slots() {
		$name = 'wp-time-slots/get-available-slots';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Get Available Time Slots', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Calculate real-time open time slots, remaining capacity, occupancy percentage, and slot pricing for a booking calendar across a date range (up to 62 days). Respects working days, special dates, blackout dates, minDate/maxDate rules, and existing approved bookings.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'calendar_id' ),
					'properties'           => array(
						'calendar_id'         => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The booking calendar ID.', 'wp-time-slots-booking-form' ),
						),
						'date_from'           => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Start date (YYYY-MM-DD, inclusive). Defaults to today in site timezone.', 'wp-time-slots-booking-form' ),
						),
						'date_to'             => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'End date (YYYY-MM-DD, inclusive, max 62 days from date_from). Defaults to 7 days from today.', 'wp-time-slots-booking-form' ),
						),
						'quantity'            => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'default'     => 1,
							'description' => __( 'Required seat/guest capacity per slot.', 'wp-time-slots-booking-form' ),
						),
						'quantities'          => array(
							'type'        => 'array',
							'maxItems'    => 5,
							'items'       => array( 'type' => 'integer', 'minimum' => 0 ),
							'description' => __( 'Optional breakdown [q1..q5] for multi-tier group pricing (e.g. Adults, Children).', 'wp-time-slots-booking-form' ),
						),
						'field_name'          => array(
							'type'        => 'string',
							'description' => __( 'Optional specific fslots field name when a form contains multiple calendars.', 'wp-time-slots-booking-form' ),
						),
						'include_unavailable' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Include fully booked slots in the response alongside available ones.', 'wp-time-slots-booking-form' ),
						),
						'include_closed_days' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Include closed, blackout, or fully booked days in the days array.', 'wp-time-slots-booking-form' ),
						),
						'ignore_min_max'      => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Bypass public minDate/maxDate restrictions (admin inspection mode).', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'calendar_id'           => array( 'type' => 'integer' ),
						'calendar_name'         => array( 'type' => 'string' ),
						'field_name'            => array( 'type' => 'string' ),
						'timezone'              => array( 'type' => 'string' ),
						'date_from'             => array( 'type' => 'string' ),
						'date_to'               => array( 'type' => 'string' ),
						'requested_quantity'    => array( 'type' => 'integer' ),
						'min_slots_per_booking' => array( 'type' => 'integer' ),
						'max_slots_per_booking' => array( 'type' => 'integer' ),
						'military_time'         => array( 'type' => 'boolean' ),
						'pricing_enabled'       => array( 'type' => 'boolean' ),
						'currency_format'       => array( 'type' => 'string' ),
						'bounds'                => array( 'type' => 'object' ),
						'total_available_slots' => array( 'type' => 'integer' ),
						'days'                  => array( 'type' => 'array' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'get_available_slots' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_find_next_available_dates() {
		$name = 'wp-time-slots/find-next-available-dates';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Find Next Available Dates', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Scan forward from a starting date (up to 365 days) to find the next N open dates that have at least one available time slot for the requested capacity.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'calendar_id' ),
					'properties'           => array(
						'calendar_id'    => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The booking calendar ID.', 'wp-time-slots-booking-form' ),
						),
						'count'          => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 31,
							'default'     => 5,
							'description' => __( 'Number of upcoming open dates to return (1-31).', 'wp-time-slots-booking-form' ),
						),
						'start_date'     => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Date to begin searching from (YYYY-MM-DD). Defaults to today.', 'wp-time-slots-booking-form' ),
						),
						'quantity'       => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'default'     => 1,
							'description' => __( 'Required seat/guest capacity per slot.', 'wp-time-slots-booking-form' ),
						),
						'quantities'     => array(
							'type'     => 'array',
							'maxItems' => 5,
							'items'    => array( 'type' => 'integer', 'minimum' => 0 ),
						),
						'field_name'     => array( 'type' => 'string' ),
						'ignore_min_max' => array( 'type' => 'boolean', 'default' => false ),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'calendar_id'           => array( 'type' => 'integer' ),
						'calendar_name'         => array( 'type' => 'string' ),
						'timezone'              => array( 'type' => 'string' ),
						'date_from'             => array( 'type' => 'string' ),
						'date_to'               => array( 'type' => 'string' ),
						'requested_dates_count' => array( 'type' => 'integer' ),
						'found_dates_count'     => array( 'type' => 'integer' ),
						'total_available_slots' => array( 'type' => 'integer' ),
						'days'                  => array( 'type' => 'array' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'find_next_available_dates' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_list_bookings() {
		$name = 'wp-time-slots/list-bookings';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'List Bookings', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Search and list appointment bookings with optional calendar, appointment date range, submission date range, status, payment state, keyword search, and pagination filters. Respects GDPR PII redaction settings.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'properties'           => array(
						'calendar_id'     => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'default'     => 0,
							'description' => __( 'Optional calendar ID. Use 0 or omit to search across all accessible calendars.', 'wp-time-slots-booking-form' ),
						),
						'date_from'       => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Filter bookings having an appointment on or after YYYY-MM-DD.', 'wp-time-slots-booking-form' ),
						),
						'date_to'         => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Filter bookings having an appointment on or before YYYY-MM-DD.', 'wp-time-slots-booking-form' ),
						),
						'submitted_from'  => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Filter bookings submitted on or after YYYY-MM-DD.', 'wp-time-slots-booking-form' ),
						),
						'submitted_to'    => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Filter bookings submitted on or before YYYY-MM-DD.', 'wp-time-slots-booking-form' ),
						),
						'status'          => array(
							'type'        => 'string',
							'default'     => 'All',
							'description' => __( 'Filter by booking status (e.g. All, Approved, Pending, Cancelled, Rejected).', 'wp-time-slots-booking-form' ),
						),
						'paid'            => array(
							'type'        => 'string',
							'enum'        => array( 'all', 'paid', 'unpaid' ),
							'default'     => 'all',
							'description' => __( 'Filter by payment state.', 'wp-time-slots-booking-form' ),
						),
						'search'          => array(
							'type'        => 'string',
							'description' => __( 'Keyword matched against booking details and submitted fields.', 'wp-time-slots-booking-form' ),
						),
						'include_blocked' => array(
							'type'        => 'boolean',
							'default'     => true,
							'description' => __( 'Whether to include admin-blocked slot records.', 'wp-time-slots-booking-form' ),
						),
						'limit'           => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
							'default' => 25,
						),
						'offset'          => array(
							'type'    => 'integer',
							'minimum' => 0,
							'default' => 0,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'total'        => array( 'type' => 'integer' ),
						'limit'        => array( 'type' => 'integer' ),
						'offset'       => array( 'type' => 'integer' ),
						'has_more'     => array( 'type' => 'boolean' ),
						'pii_redacted' => array( 'type' => 'boolean' ),
						'bookings'     => array( 'type' => 'array' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'list_bookings' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_get_booking() {
		$name = 'wp-time-slots/get-booking';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Get Booking Details', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Retrieve complete details for a single booking by ID, including booked slots, quantities, status, payment info, custom fields, summary text, and email reply log.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'booking_id' ),
					'properties'           => array(
						'booking_id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The numeric booking order ID.', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'booking_id'     => array( 'type' => 'integer' ),
						'calendar_id'    => array( 'type' => 'integer' ),
						'calendar_name'  => array( 'type' => 'string' ),
						'submitted_at'   => array( 'type' => 'string' ),
						'status'         => array( 'type' => 'string' ),
						'is_paid'        => array( 'type' => 'boolean' ),
						'payment_type'   => array( 'type' => 'string' ),
						'total_price'    => array( 'type' => 'number' ),
						'is_admin_block' => array( 'type' => 'boolean' ),
						'is_anonymized'  => array( 'type' => 'boolean' ),
						'customer_email' => array( 'type' => 'string' ),
						'appointments'   => array( 'type' => 'array' ),
						'custom_fields'  => array( 'type' => 'object' ),
						'reply_count'    => array( 'type' => 'integer' ),
						'summary_text'   => array( 'type' => 'string' ),
						'replies'        => array( 'type' => 'array' ),
						'referrer'       => array( 'type' => 'string' ),
						'added_by_uid'   => array( 'type' => 'integer' ),
						'pii_redacted'   => array( 'type' => 'boolean' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_booking_input' ),
				'execute_callback'    => array( $this->service, 'get_booking' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_get_booking_stats() {
		$name = 'wp-time-slots/get-booking-stats';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Get Booking Statistics', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Compute booking analytics over an appointment date range, including totals, status breakdown, cancellation rate, paid/unpaid counts, revenue, occupancy percentage (for single-calendar ranges up to 62 days), busiest weekdays, top time slots, and time-series trends.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'properties'           => array(
						'calendar_id'     => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'default'     => 0,
							'description' => __( 'Optional calendar ID. Omit or use 0 to aggregate across all accessible calendars.', 'wp-time-slots-booking-form' ),
						),
						'date_from'       => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Appointment date range start (YYYY-MM-DD). Defaults to 30 days ago.', 'wp-time-slots-booking-form' ),
						),
						'date_to'         => array(
							'type'        => 'string',
							'pattern'     => '^\d{4}-\d{2}-\d{2}$',
							'description' => __( 'Appointment date range end (YYYY-MM-DD). Defaults to today.', 'wp-time-slots-booking-form' ),
						),
						'group_by'        => array(
							'type'        => 'string',
							'enum'        => array( 'day', 'week', 'month' ),
							'default'     => 'day',
							'description' => __( 'Time-series grouping granularity.', 'wp-time-slots-booking-form' ),
						),
						'include_blocked' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Whether to include admin-blocked slot records in counts.', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'calendar_id'    => array( 'type' => 'integer' ),
						'date_from'      => array( 'type' => 'string' ),
						'date_to'        => array( 'type' => 'string' ),
						'group_by'       => array( 'type' => 'string' ),
						'summary'        => array( 'type' => 'object' ),
						'occupancy'      => array( 'type' => array( 'object', 'null' ) ),
						'by_status'      => array( 'type' => 'object' ),
						'by_weekday'     => array( 'type' => 'object' ),
						'top_time_slots' => array( 'type' => 'array' ),
						'by_calendar'    => array( 'type' => 'array' ),
						'time_series'    => array( 'type' => 'array' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'get_booking_stats' ),
				'meta'                => $this->get_readonly_meta( $name ),
			)
		);
	}

	private function register_create_calendar() {
		$name = 'wp-time-slots/create-calendar';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Create Booking Calendar', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Create a new WP Time Slots Booking Form calendar with generated weekly time slots, optional midday break, seat capacity, pricing, and standard form fields. Returns the new calendar ID and embed shortcode.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'name' ),
					'properties'           => array(
						'name'               => array(
							'type'        => 'string',
							'minLength'   => 1,
							'description' => __( 'Display name for the new booking calendar.', 'wp-time-slots-booking-form' ),
						),
						'working_days'       => array(
							'type'        => 'array',
							'minItems'    => 1,
							'maxItems'    => 7,
							'items'       => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 6 ),
							'default'     => array( 1, 2, 3, 4, 5 ),
							'description' => __( 'Open weekday indices (0=Sunday through 6=Saturday). Defaults to Monday-Friday [1,2,3,4,5].', 'wp-time-slots-booking-form' ),
						),
						'start_time'         => array(
							'type'        => 'string',
							'pattern'     => '^\d{1,2}:\d{2}$',
							'default'     => '09:00',
							'description' => __( 'First daily time slot in 24-hour HH:MM format.', 'wp-time-slots-booking-form' ),
						),
						'end_time'           => array(
							'type'        => 'string',
							'pattern'     => '^\d{1,2}:\d{2}$',
							'default'     => '17:00',
							'description' => __( 'Last daily time slot in 24-hour HH:MM format.', 'wp-time-slots-booking-form' ),
						),
						'slot_duration'      => array(
							'type'        => 'integer',
							'minimum'     => 5,
							'maximum'     => 480,
							'default'     => 60,
							'description' => __( 'Interval between generated slots in minutes (5-480).', 'wp-time-slots-booking-form' ),
						),
						'capacity'           => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 500,
							'default'     => 1,
							'description' => __( 'Maximum seats/people allowed per time slot.', 'wp-time-slots-booking-form' ),
						),
						'max_slots'          => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 99,
							'default'     => 1,
							'description' => __( 'Maximum number of time slots a customer can select in a single booking.', 'wp-time-slots-booking-form' ),
						),
						'break_enabled'      => array( 'type' => 'boolean', 'default' => false ),
						'break_start'        => array( 'type' => 'string', 'pattern' => '^\d{1,2}:\d{2}$', 'default' => '13:00' ),
						'break_end'          => array( 'type' => 'string', 'pattern' => '^\d{1,2}:\d{2}$', 'default' => '14:00' ),
						'enable_qty'         => array( 'type' => 'boolean', 'default' => false ),
						'qty_max'            => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 500 ),
						'qty_label'          => array( 'type' => 'string' ),
						'enable_pricing'     => array( 'type' => 'boolean', 'default' => false ),
						'price'              => array( 'type' => 'number', 'minimum' => 0, 'default' => 0 ),
						'currency_format'    => array( 'type' => 'string', 'default' => '$ {0}' ),
						'include_name'       => array( 'type' => 'boolean', 'default' => true ),
						'include_phone'      => array( 'type' => 'boolean', 'default' => false ),
						'include_gdpr'       => array( 'type' => 'boolean', 'default' => false ),
						'gdpr_url'           => array( 'type' => 'string' ),
						'date_format'        => array(
							'type' => 'string',
							'enum' => array( 'mm/dd/yy', 'dd/mm/yy', 'mm.dd.yy', 'dd.mm.yy', 'yy-mm-dd', 'd M, y', 'd MM, y', 'DD, d MM, yy' ),
						),
						'first_day'          => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 6 ),
						'military_time'      => array( 'type' => 'boolean' ),
						'from_email'         => array( 'type' => 'string' ),
						'destination_emails' => array( 'type' => 'string' ),
						'send_user_copy'     => array( 'type' => 'boolean', 'default' => true ),
						'form_template'      => array( 'type' => 'string', 'default' => 'ahb_m4' ),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'calendar_id'        => array( 'type' => 'integer' ),
						'name'               => array( 'type' => 'string' ),
						'shortcode'          => array( 'type' => 'string' ),
						'date_format'        => array( 'type' => 'string' ),
						'slots_per_day'      => array( 'type' => 'integer' ),
						'working_days_count' => array( 'type' => 'integer' ),
						'capacity'           => array( 'type' => 'integer' ),
						'max_slots'          => array( 'type' => 'integer' ),
						'pricing_enabled'    => array( 'type' => 'boolean' ),
						'price'              => array( 'type' => 'number' ),
						'currency_format'    => array( 'type' => 'string' ),
						'admin_edit_url'     => array( 'type' => 'string' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_manage_options' ),
				'execute_callback'    => array( $this->service, 'create_calendar' ),
				'meta'                => $this->get_write_meta( $name, false, false ),
			)
		);
	}

	private function register_update_booking_status() {
		$name = 'wp-time-slots/update-booking-status';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Update Booking Status', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Change the status of an existing booking (e.g. Approved, Pending, Cancelled, Rejected). Setting a booking to Cancelled or Rejected frees its time slot capacity.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'booking_id', 'status' ),
					'properties'           => array(
						'booking_id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The numeric booking order ID.', 'wp-time-slots-booking-form' ),
						),
						'status'     => array(
							'type'        => 'string',
							'enum'        => $this->plugin->get_status_list(),
							'description' => __( 'Target booking status.', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'booking_id'      => array( 'type' => 'integer' ),
						'calendar_id'     => array( 'type' => 'integer' ),
						'previous_status' => array( 'type' => 'string' ),
						'status'          => array( 'type' => 'string' ),
						'changed'         => array( 'type' => 'boolean' ),
						'updated'         => array( 'type' => 'boolean' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_booking_input' ),
				'execute_callback'    => array( $this->service, 'update_booking_status' ),
				'meta'                => $this->get_write_meta( $name, true, false ),
			)
		);
	}

	private function register_update_payment_status() {
		$name = 'wp-time-slots/update-payment-status';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Update Booking Payment Status', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Mark an existing booking as paid or unpaid with an optional payment method or audit note.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'booking_id', 'is_paid' ),
					'properties'           => array(
						'booking_id'   => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'The numeric booking order ID.', 'wp-time-slots-booking-form' ),
						),
						'is_paid'      => array(
							'type'        => 'boolean',
							'description' => __( 'True to mark the booking as Paid; false to mark as Not Paid.', 'wp-time-slots-booking-form' ),
						),
						'payment_type' => array(
							'type'        => 'string',
							'description' => __( 'Optional payment label or audit note (e.g. "Cash at desk", "Bank transfer #104").', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'booking_id'       => array( 'type' => 'integer' ),
						'calendar_id'      => array( 'type' => 'integer' ),
						'previous_is_paid' => array( 'type' => 'boolean' ),
						'is_paid'          => array( 'type' => 'boolean' ),
						'payment_type'     => array( 'type' => 'string' ),
						'changed'          => array( 'type' => 'boolean' ),
						'updated'          => array( 'type' => 'boolean' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_booking_input' ),
				'execute_callback'    => array( $this->service, 'update_payment_status' ),
				'meta'                => $this->get_write_meta( $name, true, false ),
			)
		);
	}

	private function register_create_booking() {
		$name = 'wp-time-slots/create-booking';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Create Booking', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Create a new customer appointment booking on a calendar after running real-time server-side capacity, working-day, blackout, and min/max date validation. Notification emails are disabled by default unless send_notifications is set to true.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'calendar_id', 'slots', 'customer_email' ),
					'properties'           => array(
						'calendar_id'        => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'Target booking calendar ID.', 'wp-time-slots-booking-form' ),
						),
						'slots'              => array(
							'type'        => 'array',
							'minItems'    => 1,
							'maxItems'    => 50,
							'description' => __( 'One or more date+time slots to book.', 'wp-time-slots-booking-form' ),
							'items'       => array(
								'type'                 => 'object',
								'additionalProperties' => false,
								'required'             => array( 'date', 'time' ),
								'properties'           => array(
									'date'       => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
									'time'       => array( 'type' => 'string', 'pattern' => '^\d{1,2}:\d{2}$' ),
									'quantity'   => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ),
									'quantities' => array(
										'type'     => 'array',
										'maxItems' => 5,
										'items'    => array( 'type' => 'integer', 'minimum' => 0 ),
									),
								),
							),
						),
						'customer_email'     => array(
							'type'        => 'string',
							'format'      => 'email',
							'description' => __( 'Customer email address.', 'wp-time-slots-booking-form' ),
						),
						'customer_name'      => array( 'type' => 'string' ),
						'customer_phone'     => array( 'type' => 'string' ),
						'notes'              => array( 'type' => 'string' ),
						'custom_fields'      => array(
							'type'        => 'object',
							'description' => __( 'Optional key-value map of form builder field names (e.g. fieldname2) to submitted values.', 'wp-time-slots-booking-form' ),
						),
						'field_name'         => array( 'type' => 'string' ),
						'status'             => array(
							'type'        => 'string',
							'enum'        => $this->plugin->get_status_list(),
							'description' => __( 'Optional initial status. Defaults to the calendar default status (Approved).', 'wp-time-slots-booking-form' ),
						),
						'is_paid'            => array( 'type' => 'boolean', 'default' => false ),
						'payment_type'       => array( 'type' => 'string' ),
						'ignore_min_max'     => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Bypass public minDate/maxDate restrictions (admin booking override).', 'wp-time-slots-booking-form' ),
						),
						'send_notifications' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Set to true to dispatch admin notification and customer confirmation emails.', 'wp-time-slots-booking-form' ),
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'booking_id'         => array( 'type' => 'integer' ),
						'calendar_id'        => array( 'type' => 'integer' ),
						'calendar_name'      => array( 'type' => 'string' ),
						'submitted_at'       => array( 'type' => 'string' ),
						'status'             => array( 'type' => 'string' ),
						'is_paid'            => array( 'type' => 'boolean' ),
						'total_price'        => array( 'type' => 'number' ),
						'appointments'       => array( 'type' => 'array' ),
						'notifications_sent' => array( 'type' => 'boolean' ),
						'pii_redacted'       => array( 'type' => 'boolean' ),
						'created'            => array( 'type' => 'boolean' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'create_booking' ),
				'meta'                => $this->get_write_meta( $name, false, false ),
			)
		);
	}

	private function register_block_time_slots() {
		$name = 'wp-time-slots/block-time-slots';

		wp_register_ability(
			$name,
			array(
				'label'               => __( 'Block Time Slots', 'wp-time-slots-booking-form' ),
				'description'         => __( 'Block specific time slots or entire dates on a calendar using the plugin\'s BLOCKED@BY.ADMIN convention so customers cannot book them. Omit time on an entry to block all remaining slots on that date. Already-full slots are safely skipped.', 'wp-time-slots-booking-form' ),
				'category'            => self::CATEGORY_SLUG,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'calendar_id', 'slots' ),
					'properties'           => array(
						'calendar_id' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'Target booking calendar ID.', 'wp-time-slots-booking-form' ),
						),
						'slots'       => array(
							'type'        => 'array',
							'minItems'    => 1,
							'maxItems'    => 100,
							'description' => __( 'List of date (and optional time) entries to block.', 'wp-time-slots-booking-form' ),
							'items'       => array(
								'type'                 => 'object',
								'additionalProperties' => false,
								'required'             => array( 'date' ),
								'properties'           => array(
									'date'     => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
									'time'     => array(
										'type'        => 'string',
										'pattern'     => '^\d{1,2}:\d{2}$',
										'description' => __( 'Optional HH:MM slot time. Omit to block all remaining slots on this date.', 'wp-time-slots-booking-form' ),
									),
									'quantity' => array(
										'type'        => 'integer',
										'minimum'     => 1,
										'description' => __( 'Optional capacity to block. Omit to block all remaining seats in the slot.', 'wp-time-slots-booking-form' ),
									),
								),
							),
						),
						'reason'      => array(
							'type'        => 'string',
							'description' => __( 'Optional note explaining why the slots were blocked (e.g. "Staff training").', 'wp-time-slots-booking-form' ),
						),
						'field_name'  => array( 'type' => 'string' ),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'booking_id'          => array( 'type' => array( 'integer', 'null' ) ),
						'calendar_id'         => array( 'type' => 'integer' ),
						'calendar_name'       => array( 'type' => 'string' ),
						'reason'              => array( 'type' => 'string' ),
						'total_blocked_slots' => array( 'type' => 'integer' ),
						'blocked_slots'       => array( 'type' => 'array' ),
						'skipped_slots'       => array( 'type' => 'array' ),
					),
				),
				'permission_callback' => array( $this->service, 'can_access_calendar_input' ),
				'execute_callback'    => array( $this->service, 'block_time_slots' ),
				'meta'                => $this->get_write_meta( $name, true, false ),
			)
		);
	}
}
