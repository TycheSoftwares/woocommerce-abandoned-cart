<?php
/**
 * Class Ts_Upgrade_To_Pro_AC
 *
 * @since 1.0.0
 */
class Ts_Upgrade_To_Pro_AC {

	/**
	 * Plugin name.
	 *
	 * @var string
	 * @access public
	 */
	public static $plugin_name = '';

	/**
	 * Plugin prefix.
	 *
	 * @var string
	 * @access public
	 */
	public static $plugin_prefix = '';

	/**
	 * Plugin folder name.
	 *
	 * @var string
	 * @access public
	 */
	public static $plugin_folder = '';

	/**
	 * Template path.
	 *
	 * @var string
	 * @access public
	 */
	public static $template_base = '';

	/**
	 * Item ID of Trial Version Download.
	 *
	 * @var int
	 * @access public
	 */
	public static $ts_item_id = 695991;

	/**
	 * Option name of Pro Version License.
	 *
	 * @var string
	 * @access public
	 */
	public static $ts_license_key_option_name = 'edd_sample_license_key_ac_woo';

	/**
	 * Initialization of hooks.
	 *
	 * @param string $ts_plugin_name        Name of the Plugin.
	 * @param string $ts_plugin_prefix      Prefix of the Plugin.
	 * @param string $ts_plugin_folder_name Plugin folder name.
	 */
	public function __construct( $ts_plugin_name = '', $ts_plugin_prefix = '', $ts_plugin_folder_name = '' ) {

		self::$plugin_name   = $ts_plugin_name;
		self::$plugin_prefix = $ts_plugin_prefix;

		add_action( 'admin_notices', array( &$this, 'ts_lite_trial_purchase_notices' ) );
		add_action( self::$plugin_prefix . '_after_settings_page_form', array( &$this, 'ts_add_upgrade_to_pro_modal' ) );
		add_action( 'admin_enqueue_scripts', array( &$this, 'ts_custom_notice_style' ) );
		add_action( 'wp_ajax_wcal_dismiss_upgrade_to_pro', array( &$this, 'dismiss_upgrade_to_pro_notice' ) );

		self::$plugin_folder = $ts_plugin_folder_name;
		self::$template_base = $this->ts_get_template_path();
	}

	/**
	 * Called when the dismiss icon is clicked on the notice.
	 */
	public function dismiss_upgrade_to_pro_notice() {
		if ( current_user_can( 'manage_woocommerce' ) && isset( $_POST['security'] ) && ( isset( $_POST['security'] ) && wp_verify_nonce( sanitize_key( $_POST['security'] ), 'tracking_notice' ) ) ) {

			if ( isset( $_POST['upgrade_to_pro_type'] ) ) {
				$type = sanitize_text_field( wp_unslash( $_POST['upgrade_to_pro_type'] ) );
				switch ( $type ) {
					case 'purchase':
						update_option( 'wcal_upgrade_to_pro_notice_dismissed', 'yes' );
						break;
					case 'expired':
						update_option( 'wcal_upgrade_to_pro_notice_expired_dismissed', 'yes' );
						break;
					default:
						break;
				}
			}
			return 'success';
		} else {
			die( 'Security check failed' );
		}
	}

	/**
	 * Register the Dashboard Page which is later hidden but this pages
	 * is used to render the Welcome page.
	 *
	 * @access public
	 * @since  7.7
	 * @return void
	 */
	public function ts_custom_notice_style() {

		global $wpefield_version;

		wp_enqueue_style(
			self::$plugin_prefix . '-custom-notice',
			plugins_url( '/assets/css/ts-upgrade-to-pro.css', __FILE__ ),
			'',
			$wpefield_version
		);
	}

	/**
	 * Checks if Pro is not being used then show notice for purchasing the Trial version of Orddd Pro.
	 * OR to show the notice for the expired license of the trial.
	 *
	 * @hook admin_init
	 * @since 3.23.0
	 */
	public function ts_lite_trial_purchase_notices() {

		$message = '';
		$trial   = get_option( 'wcap_edd_license_download_type', '' ); // If trial license is used then we are storing it as trial as this option.

		if ( 'trial' === $trial ) {
			if ( 'yes' === get_option( 'wcal_upgrade_to_pro_notice_expired_dismissed', '' ) ) {
				return;
			}

			$notice_purchase_or_expired = 'wcal-pro-expired-notice';
			$trial_expired              = get_option( 'wcap_deactivated_due_to_trial_expiry', '' );
			$license_key                = trim( get_option( self::$ts_license_key_option_name, '' ) );
			$renew_link                 = add_query_arg(
				array(
					'edd_license_key' => $license_key,
					'download_id'     => self::$ts_item_id,
				),
				'https://www.tychesoftwares.com/checkout'
			);
			/* translators: %s: Renew Link */
			$message = sprintf( __( 'Your Woo store is losing its WOW factor. Your Abandoned Cart Pro for WooCommerce license has expired. <a href="%s" target="_blank" class="button">Renew Now</a>', 'woocommerce-abandoned-cart' ), $renew_link );
		} else {
			if ( 'yes' === get_option( 'wcal_upgrade_to_pro_notice_dismissed', '' ) ) {
				return;
			}
			$notice_purchase_or_expired = 'wcal-upgrade-to-pro-notice';
			/* translators: %s: AC Trial Version Download page Link */
			$message = sprintf( __( 'Upgrade to the PRO version of Abandoned Cart Pro for WooCommerce plugin for $1! Enjoy all Pro features for 30 days at this insane price. Limited time offer <a href="%s" class="button-primary button button-large" target="_blank"><b>Act now!</b></a>', 'woocommerce-abandoned-cart' ), WCAL_TRIAL_URL );
		}

		$show = isset( $_GET['page'] ) && 'woocommerce_ac_page' === $_GET['page'] ? true : false; // phpcs:ignore

		if ( '' !== $message && $show ) { ?>
			<div class="<?php echo esc_html( $notice_purchase_or_expired ); ?> wcal-message notice is-dismissible">
				<div class="wcal-content">
					<img class="wcal-site-logo" src="<?php echo esc_url( plugins_url( '/assets/images/tyche-logo.png', __FILE__ ) ); ?> ">
					<p><?php echo $message; //phpcs:ignore ?></p>
				</div>
			</div>
				<?php
		}
	}

	/**
	 * Adds a modal to display the Upgrade to Pro content.
	 *
	 * @since 7.7
	 */
	public function ts_add_upgrade_to_pro_modal() {

		if ( doing_action( 'wp_ajax_wcal_pro_section' ) ) {
			ob_start();
			wc_get_template(
				'upgrade-to-pro-page/upgrade-to-pro-modal.php',
				array(
					'ts_plugin_name'                => self::$plugin_name,
					'ts_add_image'                  => plugins_url( '/assets/images/add.png', __FILE__ ),
					'ts_upgrade_to_pro_images_path' => plugins_url( '/assets/images', __FILE__ ),
				),
				self::$plugin_folder,
				self::$template_base
			);
			echo ob_get_clean(); // phpcs:ignore.
		}
	}

	/**
	 * This function returns the template directory path
	 *
	 * @access public
	 * @since 7.7
	 * @return string
	 */
	public function ts_get_template_path() {
		return untrailingslashit( plugin_dir_path( __FILE__ ) ) . '/templates/';
	}
}
