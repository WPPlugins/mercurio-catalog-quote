<?php
/**
 * Settings: one option, one screen under WooCommerce > Catalog & Quote.
 *
 * @package MercurioCatalogQuote
 */

defined( 'ABSPATH' ) || exit;

final class MCQUOTE_Settings {

	const OPTION = 'mcquote_settings';
	const GROUP  = 'mcquote';
	const PAGE   = 'mcquote';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		// options.php checks manage_options by default; the page itself is gated by manage_woocommerce, so saving uses the same capability.
		add_filter( 'option_page_capability_' . self::GROUP, array( __CLASS__, 'capability' ) );
	}

	/** Capability that options.php requires before it saves this group. */
	public static function capability(): string {
		return 'manage_woocommerce';
	}

	/** @return array<string,int|string> */
	public static function defaults(): array {
		return array(
			'catalog_mode' => 0,
			'hide_prices'  => 0,
			'quote_button' => 1,
			'quote_email'  => '',
		);
	}

	/**
	 * One setting, with defaults applied. An empty enquiry address falls back to the site admin email.
	 *
	 * @return int|string|null
	 */
	public static function get( string $key ) {
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		if ( 'quote_email' === $key && '' === (string) $opts['quote_email'] ) {
			return (string) get_option( 'admin_email' );
		}
		return $opts[ $key ] ?? null;
	}

	/**
	 * Sanitise the posted settings. An invalid enquiry address is dropped with a notice.
	 *
	 * @param mixed $input Posted values.
	 * @return array<string,int|string>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$email = isset( $input['quote_email'] ) ? sanitize_email( wp_unslash( (string) $input['quote_email'] ) ) : '';
		if ( '' !== $email && ! is_email( $email ) ) {
			add_settings_error( self::OPTION, 'mcquote_email', __( 'The enquiry email address is not valid, so the site admin email is used.', 'mercurio-catalog-quote' ) );
			$email = '';
		}
		return array(
			'catalog_mode' => empty( $input['catalog_mode'] ) ? 0 : 1,
			'hide_prices'  => empty( $input['hide_prices'] ) ? 0 : 1,
			'quote_button' => empty( $input['quote_button'] ) ? 0 : 1,
			'quote_email'  => $email,
		);
	}

	public static function menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Catalog & Quote', 'mercurio-catalog-quote' ),
			__( 'Catalog & Quote', 'mercurio-catalog-quote' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
		add_settings_section( 'mcquote_main', __( 'Catalog mode and enquiries', 'mercurio-catalog-quote' ), '__return_false', self::PAGE );
		$fields = array(
			'catalog_mode' => array( __( 'Catalog mode', 'mercurio-catalog-quote' ), __( 'Turn off add-to-cart across the shop.', 'mercurio-catalog-quote' ), __( 'Removes add-to-cart buttons and sends cart and checkout visitors to the shop page.', 'mercurio-catalog-quote' ) ),
			'hide_prices'  => array( __( 'Hide prices', 'mercurio-catalog-quote' ), __( 'Hide product prices everywhere.', 'mercurio-catalog-quote' ), __( 'Works with or without catalog mode.', 'mercurio-catalog-quote' ) ),
			'quote_button' => array( __( 'Request a quote', 'mercurio-catalog-quote' ), __( 'Show the enquiry form on product pages.', 'mercurio-catalog-quote' ), __( 'Enquiries are stored as Quote requests under WooCommerce and emailed to the address below.', 'mercurio-catalog-quote' ) ),
			'quote_email'  => array( __( 'Enquiry email', 'mercurio-catalog-quote' ), '', __( 'Leave empty to use the site admin email.', 'mercurio-catalog-quote' ) ),
		);
		foreach ( $fields as $key => $f ) {
			add_settings_field(
				'mcquote_' . $key,
				$f[0],
				array( __CLASS__, 'field' ),
				self::PAGE,
				'mcquote_main',
				array(
					'key'  => $key,
					'desc' => $f[1],
					'help' => $f[2],
				)
			);
		}
	}

	/** @param array<string,string> $args */
	public static function field( array $args ): void {
		$key  = (string) $args['key'];
		$opts = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$name = self::OPTION . '[' . $key . ']';
		if ( 'quote_email' === $key ) {
			printf(
				'<input type="email" class="regular-text" name="%1$s" value="%2$s" placeholder="%3$s" />',
				esc_attr( $name ),
				esc_attr( (string) $opts[ $key ] ),
				esc_attr( (string) get_option( 'admin_email' ) )
			);
		} else {
			printf(
				'<label><input type="checkbox" name="%1$s" value="1"%2$s /> %3$s</label>',
				esc_attr( $name ),
				checked( 1, (int) $opts[ $key ], false ),
				esc_html( (string) $args['desc'] )
			);
		}
		echo '<p class="description">' . esc_html( (string) $args['help'] ) . '</p>';
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'mercurio-catalog-quote' ) );
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Catalog & Quote', 'mercurio-catalog-quote' ) . '</h1>';
		echo '<form method="post" action="options.php">';
		settings_fields( self::GROUP );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form></div>';
	}
}
