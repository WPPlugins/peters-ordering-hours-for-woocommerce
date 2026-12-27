<?php
/**
 * Plugin Name: Peter's Ordering Hours for WooCommerce
 * Description: Restricts WooCommerce ordering to your weekly opening hours and shows customers when ordering reopens.
 * Version: 1.0.0
 * Author: Peter Stavrou
 * Author URI: https://peterstavrou.com
 * License: GPL-2.0-or-later
 * Text Domain: peters-ordering-hours-for-woocommerce
 * Requires Plugins: woocommerce
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * WC requires at least: 9.9
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

final class Store_Ordering_Hours {

	const OPTION_NAME = 'store_ordering_hours_settings';
	private $settings_page_hook = '';

	private $day_names = array(
		'monday'    => 'Monday',
		'tuesday'   => 'Tuesday',
		'wednesday' => 'Wednesday',
		'thursday'  => 'Thursday',
		'friday'    => 'Friday',
		'saturday'  => 'Saturday',
		'sunday'    => 'Sunday',
	);

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_settings_link' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'wp_body_open', array( $this, 'render_closed_notice' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_closed_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_closed_scripts' ) );
		add_filter( 'body_class', array( $this, 'add_closed_body_class' ) );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'prevent_product_purchase_when_closed' ), 20, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'prevent_product_purchase_when_closed' ), 20, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'prevent_add_to_cart_when_closed' ), 20, 1 );
		add_action( 'woocommerce_checkout_validate_order_before_payment', array( $this, 'prevent_checkout_when_closed' ), 10, 2 );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'prevent_classic_checkout_when_closed' ), 10, 2 );
		add_filter( 'woocommerce_order_button_html', array( $this, 'disable_classic_checkout_button' ) );
		add_action( 'wp', array( $this, 'replace_classic_cart_checkout_button' ) );
	}

	/**
	 * Adds the settings screen under WooCommerce.
	 */
	public function add_settings_page() {
		$this->settings_page_hook = add_submenu_page(
			'woocommerce',
			__( 'Ordering Hours', 'peters-ordering-hours-for-woocommerce' ),
			__( 'Ordering Hours', 'peters-ordering-hours-for-woocommerce' ),
			'manage_woocommerce',
			'peters-ordering-hours-for-woocommerce',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Adds a direct link to the settings screen on the Plugins page.
	 *
	 * @param string[] $plugin_action_links Plugin action links.
	 * @return string[]
	 */
	public function add_plugin_settings_link( $plugin_action_links ) {
		array_unshift( $plugin_action_links, '<a href="' . esc_url( admin_url( 'admin.php?page=peters-ordering-hours-for-woocommerce' ) ) . '">' . esc_html__( 'Settings', 'peters-ordering-hours-for-woocommerce' ) . '</a>' );

		return $plugin_action_links;
	}

	/**
	 * Adds the special-date controls to the settings screen.
	 *
	 * @param string $admin_page Current wp-admin page hook.
	 */
	public function enqueue_admin_scripts( $admin_page ) {
		if ( $this->settings_page_hook !== $admin_page ) {
			return;
		}

		wp_enqueue_script(
			'ordering-hours-for-woocommerce-admin',
			plugins_url( 'assets/ordering-hours-for-woocommerce-admin.js', __FILE__ ),
			array(),
			'1.0.0',
			true
		);
	}

	/**
	 * Registers the weekly ordering-hours settings.
	 */
	public function register_settings() {
		register_setting(
			'store_ordering_hours',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Renders the wp-admin settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings = $this->get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Ordering Hours', 'peters-ordering-hours-for-woocommerce' ); ?></h1>
			<?php settings_errors( self::OPTION_NAME ); ?>
			<form action="options.php" method="post">
				<?php settings_fields( 'store_ordering_hours' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Restrict online ordering', 'peters-ordering-hours-for-woocommerce' ); ?></th>
						<td>
							<label for="ordering-hours-for-woocommerce-enabled">
								<input id="ordering-hours-for-woocommerce-enabled" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enabled]" type="checkbox" value="1" <?php checked( 1, $settings['enabled'] ); ?>>
								<?php esc_html_e( 'Accept orders only during the hours below.', 'peters-ordering-hours-for-woocommerce' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Weekly ordering hours', 'peters-ordering-hours-for-woocommerce' ); ?></h2>
				<p><?php
				printf(
					wp_kses(
						/* translators: %s: WordPress General Settings URL. */
						__( 'Times use the WordPress site timezone set in <a href="%s">Settings &gt; General</a>. Leave both time fields empty to leave ordering unrestricted for that day.', 'peters-ordering-hours-for-woocommerce' ),
						array( 'a' => array( 'href' => array() ) )
					),
					esc_url( admin_url( 'options-general.php' ) )
				);
				?></p>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Day', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Closed', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Open time', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Close time', 'peters-ordering-hours-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $this->day_names as $day_key => $day_name ) : ?>
							<tr>
								<td><?php echo esc_html( $day_name ); ?></td>
								<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[hours][<?php echo esc_attr( $day_key ); ?>][closed]" type="checkbox" value="1" <?php checked( 1, $settings['hours'][ $day_key ]['closed'] ); ?>></td>
								<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[hours][<?php echo esc_attr( $day_key ); ?>][open]" type="time" value="<?php echo esc_attr( $settings['hours'][ $day_key ]['open'] ); ?>"></td>
								<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[hours][<?php echo esc_attr( $day_key ); ?>][close]" type="time" value="<?php echo esc_attr( $settings['hours'][ $day_key ]['close'] ); ?>"></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'Banner appearance', 'peters-ordering-hours-for-woocommerce' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ordering-hours-for-woocommerce-banner-background-color"><?php esc_html_e( 'Background colour', 'peters-ordering-hours-for-woocommerce' ); ?></label></th>
						<td><input id="ordering-hours-for-woocommerce-banner-background-color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[banner_background_color]" type="color" value="<?php echo esc_attr( $settings['banner_background_color'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ordering-hours-for-woocommerce-banner-text-color"><?php esc_html_e( 'Text colour', 'peters-ordering-hours-for-woocommerce' ); ?></label></th>
						<td><input id="ordering-hours-for-woocommerce-banner-text-color" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[banner_text_color]" type="color" value="<?php echo esc_attr( $settings['banner_text_color'] ); ?>"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Custom dates', 'peters-ordering-hours-for-woocommerce' ); ?></h2>
				<p><?php esc_html_e( 'Use a custom date to close for a public holiday or set different hours for a specific day. A custom date overrides the weekly schedule.', 'peters-ordering-hours-for-woocommerce' ); ?></p>
				<table class="widefat striped" id="ordering-hours-for-woocommerce-special-dates">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Closed', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Open time', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Close time', 'peters-ordering-hours-for-woocommerce' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'peters-ordering-hours-for-woocommerce' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $settings['special_dates'] as $special_date_index => $special_date ) : ?>
							<?php $this->render_special_date_row( $special_date_index, $special_date ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><button id="ordering-hours-for-woocommerce-add-special-date" type="button" class="button"><?php esc_html_e( 'Add custom date', 'peters-ordering-hours-for-woocommerce' ); ?></button></p>
				<template id="ordering-hours-for-woocommerce-special-date-template"><?php $this->render_special_date_row( '__index__', array( 'date' => '', 'closed' => 0, 'open' => '', 'close' => '' ) ); ?></template>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders one custom-date settings row.
	 *
	 * @param string|int $special_date_index Settings array index.
	 * @param array      $special_date Custom date settings.
	 */
	private function render_special_date_row( $special_date_index, $special_date ) {
		?>
		<tr>
			<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[special_dates][<?php echo esc_attr( $special_date_index ); ?>][date]" type="date" value="<?php echo esc_attr( $special_date['date'] ); ?>"></td>
			<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[special_dates][<?php echo esc_attr( $special_date_index ); ?>][closed]" type="checkbox" value="1" <?php checked( 1, $special_date['closed'] ); ?>></td>
			<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[special_dates][<?php echo esc_attr( $special_date_index ); ?>][open]" type="time" value="<?php echo esc_attr( $special_date['open'] ); ?>"></td>
			<td><input name="<?php echo esc_attr( self::OPTION_NAME ); ?>[special_dates][<?php echo esc_attr( $special_date_index ); ?>][close]" type="time" value="<?php echo esc_attr( $special_date['close'] ); ?>"></td>
			<td><button type="button" class="button-link-delete ordering-hours-for-woocommerce-remove-special-date"><?php esc_html_e( 'Remove', 'peters-ordering-hours-for-woocommerce' ); ?></button></td>
		</tr>
		<?php
	}

	/**
	 * Validates and saves the ordering-hours settings.
	 *
	 * @param array $submitted_settings Submitted option values.
	 * @return array
	 */
	public function sanitize_settings( $submitted_settings ) {
		$default_settings = $this->get_default_settings();
		$existing_settings = $this->get_settings();
		$sanitized_settings = array(
			'enabled'                 => empty( $submitted_settings['enabled'] ) ? 0 : 1,
			'banner_background_color' => $this->sanitize_color( isset( $submitted_settings['banner_background_color'] ) ? $submitted_settings['banner_background_color'] : '', $default_settings['banner_background_color'] ),
			'banner_text_color'       => $this->sanitize_color( isset( $submitted_settings['banner_text_color'] ) ? $submitted_settings['banner_text_color'] : '', $default_settings['banner_text_color'] ),
			'hours'                   => array(),
			'special_dates'           => array(),
		);

		foreach ( $this->day_names as $day_key => $day_name ) {
			$submitted_day = isset( $submitted_settings['hours'][ $day_key ] ) ? $submitted_settings['hours'][ $day_key ] : array();
			$opening_time = $this->sanitize_time( isset( $submitted_day['open'] ) ? $submitted_day['open'] : '', null );
			$closing_time = $this->sanitize_time( isset( $submitted_day['close'] ) ? $submitted_day['close'] : '', null );
			$is_closed = empty( $submitted_day['closed'] ) ? 0 : 1;

			if ( ! $is_closed && ( null === $opening_time || null === $closing_time || ( ( '' !== $opening_time || '' !== $closing_time ) && ( '' === $opening_time || '' === $closing_time || $opening_time >= $closing_time ) ) ) ) {
				add_settings_error(
					self::OPTION_NAME,
					'invalid-ordering-hours',
					sprintf(
						/* translators: %s: day of the week. */
						__( '%s needs both an opening and closing time, with closing after opening.', 'peters-ordering-hours-for-woocommerce' ),
						$day_name
					),
					'error'
				);
				$sanitized_settings['hours'][ $day_key ] = $existing_settings['hours'][ $day_key ];
				continue;
			}

			$opening_time = null === $opening_time ? '' : $opening_time;
			$closing_time = null === $closing_time ? '' : $closing_time;

			$sanitized_settings['hours'][ $day_key ] = array(
				'closed' => $is_closed,
				'open'   => $opening_time,
				'close'  => $closing_time,
			);
		}

		if ( ! empty( $submitted_settings['special_dates'] ) && is_array( $submitted_settings['special_dates'] ) ) {
			foreach ( $submitted_settings['special_dates'] as $submitted_special_date ) {
				$special_date = $this->sanitize_special_date( $submitted_special_date );

				if ( false === $special_date ) {
					$sanitized_settings['special_dates'] = $existing_settings['special_dates'];
					break;
				}

				if ( $special_date ) {
					$sanitized_settings['special_dates'][] = $special_date;
				}
			}
		}

		return $sanitized_settings;
	}

	/**
	 * Adds a site-wide notice while ordering is closed.
	 */
	public function render_closed_notice() {
		if ( ! $this->should_restrict_ordering() || $this->is_currently_open() ) {
			return;
		}

		printf(
			'<div class="ordering-hours-for-woocommerce-notice" role="status"><div class="ordering-hours-for-woocommerce-notice__content">%s</div></div>',
			esc_html( $this->get_closed_message() )
		);
	}

	/**
	 * Adds styling for the closed notice and non-standard purchase buttons.
	 */
	public function enqueue_closed_styles() {
		if ( ! $this->should_restrict_ordering() || $this->is_currently_open() ) {
			return;
		}

		$settings = $this->get_settings();
		wp_register_style( 'peters-ordering-hours-for-woocommerce', false, array(), '1.0.0' );
		wp_enqueue_style( 'peters-ordering-hours-for-woocommerce' );
		wp_add_inline_style(
			'peters-ordering-hours-for-woocommerce',
			sprintf(
				'.ordering-hours-for-woocommerce-notice { background: %s; color: %s; display: block; padding: 12px 24px; position: relative; text-align: center; z-index: 100001; }
			.ordering-hours-for-woocommerce-notice__content { margin: 0 auto; max-width: 1200px; }
			body.ordering-hours-for-woocommerce-closed #header-outer { margin-top: 48px; }
			.ordering-hours-for-woocommerce-closed .single_add_to_cart_button,
			.ordering-hours-for-woocommerce-closed .add_to_cart_button { display: none !important; }
			.ordering-hours-for-woocommerce-closed .wc-block-components-express-payment { opacity: 0.55; pointer-events: none; }
			@media only screen and (max-width: 600px) { body.ordering-hours-for-woocommerce-closed #header-outer { margin-top: 64px; } }',
				$settings['banner_background_color'],
				$settings['banner_text_color']
			)
		);
	}

	/**
	 * Adds client-side disabling for WooCommerce Cart and Checkout blocks.
	 */
	public function enqueue_closed_scripts() {
		if ( is_admin() || ! $this->should_restrict_ordering() || $this->is_currently_open() ) {
			return;
		}

		wp_enqueue_script(
			'peters-ordering-hours-for-woocommerce',
			plugins_url( 'assets/ordering-hours-for-woocommerce.js', __FILE__ ),
			array(),
			'1.2.0',
			true
		);
	}

	/**
	 * Adds a body class for closed-store styling.
	 *
	 * @param string[] $classes Existing body classes.
	 * @return string[]
	 */
	public function add_closed_body_class( $classes ) {
		if ( $this->should_restrict_ordering() && ! $this->is_currently_open() ) {
			$classes[] = 'ordering-hours-for-woocommerce-closed';
		}

		return $classes;
	}

	/**
	 * Prevents standard WooCommerce product purchase controls while closed.
	 *
	 * @param bool       $is_purchasable Whether the product is purchasable.
	 * @param WC_Product $product Product object.
	 * @return bool
	 */
	public function prevent_product_purchase_when_closed( $is_purchasable, $product ) {
		if ( $this->should_restrict_ordering() && ! $this->is_currently_open() ) {
			return false;
		}

		return $is_purchasable;
	}

	/**
	 * Prevents add-to-cart requests while closed.
	 *
	 * @param bool $passed_validation Whether the add-to-cart request is valid.
	 * @return bool
	 */
	public function prevent_add_to_cart_when_closed( $passed_validation ) {
		if ( ! $passed_validation || ! $this->should_restrict_ordering() || $this->is_currently_open() ) {
			return $passed_validation;
		}

		wc_add_notice( $this->get_closed_message(), 'error' );
		return false;
	}

	/**
	 * Prevents checkout for both shortcode and Checkout block flows.
	 *
	 * @param WC_Order $order Order being checked out.
	 * @param WP_Error $validation_errors Checkout validation errors.
	 */
	public function prevent_checkout_when_closed( $order, $validation_errors ) {
		if ( $this->should_restrict_ordering() && ! $this->is_currently_open() ) {
			$validation_errors->add( 'store_ordering_hours_closed', $this->get_closed_message() );
		}
	}

	public function prevent_classic_checkout_when_closed( $checkout_data, $validation_errors ) {
		$this->prevent_checkout_when_closed( null, $validation_errors );
	}

	/**
	 * Disables the Place order button on shortcode checkout while closed.
	 *
	 * @param string $button_html Checkout button HTML.
	 * @return string
	 */
	public function disable_classic_checkout_button( $button_html ) {
		if ( ! $this->should_restrict_ordering() || $this->is_currently_open() ) {
			return $button_html;
		}

		return sprintf(
			'<button type="button" class="button alt" disabled aria-disabled="true">%s</button>',
			esc_html__( 'Ordering is closed', 'peters-ordering-hours-for-woocommerce' )
		);
	}

	/**
	 * Replaces the classic Cart checkout button while closed.
	 */
	public function replace_classic_cart_checkout_button() {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! $this->should_restrict_ordering() || $this->is_currently_open() ) {
			return;
		}

		remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
		add_action( 'woocommerce_proceed_to_checkout', array( $this, 'render_disabled_cart_checkout_button' ), 20 );
	}

	/**
	 * Renders the disabled classic Cart checkout button.
	 */
	public function render_disabled_cart_checkout_button() {
		printf(
			'<button type="button" class="checkout-button button alt wc-forward" disabled aria-disabled="true">%s</button>',
			esc_html__( 'Ordering is closed', 'peters-ordering-hours-for-woocommerce' )
		);
	}

	/**
	 * Gets the saved settings merged with the default weekly schedule.
	 *
	 * @return array
	 */
	private function get_settings() {
		$default_settings = $this->get_default_settings();
		$saved_settings = get_option( self::OPTION_NAME, array() );
		$settings = array(
			'enabled'                 => empty( $saved_settings['enabled'] ) ? 0 : 1,
			'banner_background_color' => $this->sanitize_color( isset( $saved_settings['banner_background_color'] ) ? $saved_settings['banner_background_color'] : '', $default_settings['banner_background_color'] ),
			'banner_text_color'       => $this->sanitize_color( isset( $saved_settings['banner_text_color'] ) ? $saved_settings['banner_text_color'] : '', $default_settings['banner_text_color'] ),
			'hours'                   => array(),
			'special_dates'           => empty( $saved_settings['special_dates'] ) || ! is_array( $saved_settings['special_dates'] ) ? array() : $saved_settings['special_dates'],
		);

		foreach ( $this->day_names as $day_key => $day_name ) {
			$saved_day = isset( $saved_settings['hours'][ $day_key ] ) ? $saved_settings['hours'][ $day_key ] : array();
			$settings['hours'][ $day_key ] = wp_parse_args( $saved_day, $default_settings['hours'][ $day_key ] );
		}

		return $settings;
	}

	/**
	 * Gets the initial schedule supplied for this store.
	 *
	 * @return array
	 */
	private function get_default_settings() {
		$empty_day = array(
			'closed' => 0,
			'open'   => '',
			'close'  => '',
		);

		return array(
			'enabled'                 => 0,
			'banner_background_color' => '#1f2937',
			'banner_text_color'       => '#ffffff',
			'hours'                   => array(
				'monday'    => $empty_day,
				'tuesday'   => $empty_day,
				'wednesday' => $empty_day,
				'thursday'  => $empty_day,
				'friday'    => $empty_day,
				'saturday'  => $empty_day,
				'sunday'    => $empty_day,
			),
		);
	}

	/**
	 * Validates a browser time input.
	 *
	 * @param string $time_value Submitted time.
	 * @param string $fallback_value Safe fallback time.
	 * @return string
	 */
	private function sanitize_time( $time_value, $fallback_value ) {
		$time_value = sanitize_text_field( $time_value );

		if ( '' === $time_value ) {
			return '';
		}

		if ( ! preg_match( '/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time_value ) ) {
			return $fallback_value;
		}

		return $time_value;
	}

	/**
	 * Validates a hex colour submitted from the settings page.
	 *
	 * @param string $color_value Submitted colour.
	 * @param string $fallback_value Safe fallback colour.
	 * @return string
	 */
	private function sanitize_color( $color_value, $fallback_value ) {
		$sanitized_color = sanitize_hex_color( $color_value );

		return $sanitized_color ? $sanitized_color : $fallback_value;
	}

	/**
	 * Checks whether ordering restrictions are active.
	 *
	 * @return bool
	 */
	private function should_restrict_ordering() {
		$settings = $this->get_settings();
		return 1 === $settings['enabled'];
	}

	/**
	 * Checks whether the store is currently within its configured opening hours.
	 *
	 * @return bool
	 */
	private function is_currently_open() {
		$settings = $this->get_settings();
		$current_date_time = current_datetime();
		$today_hours = $this->get_hours_for_date( $current_date_time, $settings );

		if ( 1 === (int) $today_hours['closed'] ) {
			return false;
		}

		if ( '' === $today_hours['open'] && '' === $today_hours['close'] ) {
			return true;
		}

		$current_time = $current_date_time->format( 'H:i' );
		return $current_time >= $today_hours['open'] && $current_time < $today_hours['close'];
	}

	/**
	 * Gets the customer-facing closed message with the next opening time.
	 *
	 * @return string
	 */
	private function get_closed_message() {
		$next_opening_date_time = $this->get_next_opening_date_time();

		if ( ! $next_opening_date_time ) {
			return __( 'Online ordering is currently closed.', 'peters-ordering-hours-for-woocommerce' );
		}

		return sprintf(
			/* translators: %s: next opening day and time. */
			__( 'Online ordering is currently closed. We reopen %s.', 'peters-ordering-hours-for-woocommerce' ),
			$next_opening_date_time->format( 'l \a\t g:i a' )
		);
	}

	/**
	 * Finds the next scheduled opening time within the next week.
	 *
	 * @return DateTimeImmutable|null
	 */
	private function get_next_opening_date_time() {
		$settings = $this->get_settings();
		$current_date_time = current_datetime();

		for ( $days_ahead = 0; $days_ahead <= 7; $days_ahead++ ) {
			$candidate_date_time = $current_date_time->modify( '+' . $days_ahead . ' days' );
			$candidate_hours = $this->get_hours_for_date( $candidate_date_time, $settings );

			if ( 1 === (int) $candidate_hours['closed'] ) {
				continue;
			}

			if ( '' === $candidate_hours['open'] && '' === $candidate_hours['close'] ) {
				$candidate_opening_date_time = $candidate_date_time->setTime( 0, 0 );

				if ( $candidate_opening_date_time > $current_date_time ) {
					return $candidate_opening_date_time;
				}

				continue;
			}

			list( $opening_hour, $opening_minute ) = array_map( 'intval', explode( ':', $candidate_hours['open'] ) );
			$candidate_opening_date_time = $candidate_date_time->setTime( $opening_hour, $opening_minute );

			if ( $candidate_opening_date_time > $current_date_time ) {
				return $candidate_opening_date_time;
			}
		}

		return null;
	}

	/**
	 * Gets the applicable hours for a date, including custom exceptions.
	 *
	 * @param DateTimeImmutable $date_time Date to check.
	 * @param array             $settings Saved plugin settings.
	 * @return array
	 */
	private function get_hours_for_date( $date_time, $settings ) {
		$date_value = $date_time->format( 'Y-m-d' );

		foreach ( $settings['special_dates'] as $special_date ) {
			if ( $date_value === $special_date['date'] ) {
				return $special_date;
			}
		}

		return $settings['hours'][ strtolower( $date_time->format( 'l' ) ) ];
	}

	/**
	 * Validates a custom-date entry.
	 *
	 * @param array $submitted_special_date Submitted custom-date values.
	 * @return array|false
	 */
	private function sanitize_special_date( $submitted_special_date ) {
		$date_value = isset( $submitted_special_date['date'] ) ? sanitize_text_field( $submitted_special_date['date'] ) : '';

		$date_object = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_value );

		if ( ! $date_object || $date_object->format( 'Y-m-d' ) !== $date_value ) {
			add_settings_error( self::OPTION_NAME, 'invalid-special-date', __( 'Each custom date must use a valid date. Custom date changes were not saved.', 'peters-ordering-hours-for-woocommerce' ), 'error' );
			return false;
		}

		$opening_time = $this->sanitize_time( isset( $submitted_special_date['open'] ) ? $submitted_special_date['open'] : '', '' );
		$closing_time = $this->sanitize_time( isset( $submitted_special_date['close'] ) ? $submitted_special_date['close'] : '', '' );
		$is_closed = empty( $submitted_special_date['closed'] ) ? 0 : 1;

		if ( ! $is_closed && ( '' === $opening_time || '' === $closing_time || $opening_time >= $closing_time ) ) {
			add_settings_error( self::OPTION_NAME, 'invalid-special-date-hours', __( 'An open custom date needs an opening time before its closing time. Custom date changes were not saved.', 'peters-ordering-hours-for-woocommerce' ), 'error' );
			return false;
		}

		return array(
			'date'   => $date_value,
			'closed' => $is_closed,
			'open'   => $is_closed ? '' : $opening_time,
			'close'  => $is_closed ? '' : $closing_time,
		);
	}
}

add_action(
	'plugins_loaded',
	function() {
		if ( class_exists( 'WooCommerce' ) ) {
			new Store_Ordering_Hours();
			return;
		}

		add_action(
			'admin_notices',
			function() {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Peter\'s Ordering Hours for WooCommerce requires WooCommerce to be active.', 'peters-ordering-hours-for-woocommerce' ) . '</p></div>';
			}
		);
	}
);