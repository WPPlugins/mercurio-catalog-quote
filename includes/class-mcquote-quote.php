<?php
/**
 * Request-a-quote enquiries: a form on product pages, stored as private mcquote_quote posts and emailed to the admin.
 *
 * @package MercurioCatalogQuote
 */

defined( 'ABSPATH' ) || exit;

final class MCQUOTE_Quote {

	const POST_TYPE   = 'mcquote_quote';
	const ACTION      = 'mcquote_quote_submit';
	const NONCE       = 'mcquote_quote_submit';
	const RATE_MAX    = 5;    // enquiries per connection per window
	const RATE_WINDOW = 600;  // seconds

	private static $printed = false;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'print_form' ), 35 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function register_post_type(): void {
		$manage = 'manage_woocommerce';
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Quote requests', 'mercurio-catalog-quote' ),
					'singular_name' => __( 'Quote request', 'mercurio-catalog-quote' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => 'woocommerce',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'supports'            => array( 'title', 'editor' ),
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'edit_posts'          => $manage,
					'edit_others_posts'   => $manage,
					'edit_published_posts' => $manage,
					'edit_private_posts'  => $manage,
					'publish_posts'       => $manage,
					'read_private_posts'  => $manage,
					'delete_posts'        => $manage,
					'delete_others_posts' => $manage,
					'delete_private_posts' => $manage,
					'delete_published_posts' => $manage,
					'create_posts'        => 'do_not_allow',
				),
			)
		);
	}

	/**
	 * Pure check of the sanitised form fields.
	 *
	 * @param array<string,string> $in Keys: name, email, phone, message.
	 * @return array{ok:bool,errors:string[],data:array<string,string>}
	 */
	public static function validate( array $in ): array {
		$errors = array();
		$name   = self::clip( self::one_line( $in['name'] ?? '' ), 120 );
		$email  = trim( (string) ( $in['email'] ?? '' ) );
		$phone  = self::clip( self::one_line( $in['phone'] ?? '' ), 40 );
		$msg    = self::clip( trim( (string) ( $in['message'] ?? '' ) ), 2000 );
		if ( '' === $name ) {
			$errors[] = 'name';
		}
		if ( ! is_email( $email ) ) {
			$errors[] = 'email';
		}
		if ( '' === $msg ) {
			$errors[] = 'message';
		}
		return array(
			'ok'     => empty( $errors ),
			'errors' => $errors,
			'data'   => array( 'name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $msg ),
		);
	}

	/** Collapse CR, LF and tabs so a value can sit in a mail header or a subject line. */
	public static function one_line( $value ): string {
		return trim( (string) preg_replace( '/[\r\n\t]+/', ' ', (string) $value ) );
	}

	public static function clip( string $value, int $max ): string {
		return function_exists( 'mb_substr' ) ? (string) mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/** Product currently being viewed (classic loop, single product, or block context). */
	public static function current_product() {
		global $product;
		if ( $product instanceof WC_Product ) {
			return $product;
		}
		if ( is_singular( 'product' ) ) {
			$p = wc_get_product( get_queried_object_id() );
			return $p instanceof WC_Product ? $p : null;
		}
		return null;
	}

	/** Classic themes: echo the form under the summary. Escaped inside form_html(). */
	public static function print_form(): void {
		echo self::form_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped in form_html().
	}

	/** The enquiry form for the current product, or '' when disabled, already printed, or not a product page. */
	public static function form_html(): string {
		if ( self::$printed || 1 !== (int) MCQUOTE_Settings::get( 'quote_button' ) || ! is_singular( 'product' ) ) {
			return '';
		}
		$product = self::current_product();
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		self::$printed = true;
		$id    = (int) $product->get_id();
		$state = self::status_from_request();
		$msgs  = array(
			'sent'    => array( 'notice', __( 'Thanks. We have your request and will reply by email.', 'mercurio-catalog-quote' ) ),
			'invalid' => array( 'error', __( 'Please check the name, email address and message, then try again.', 'mercurio-catalog-quote' ) ),
			'limit'   => array( 'error', __( 'Too many requests from your connection. Please try again later.', 'mercurio-catalog-quote' ) ),
			'error'   => array( 'error', __( 'Your request could not be saved. Please try again.', 'mercurio-catalog-quote' ) ),
		);
		$html  = '<details class="mcquote-quote"' . ( isset( $msgs[ $state ] ) ? ' open' : '' ) . '>';
		$html .= '<summary class="mcquote-quote__toggle">' . esc_html__( 'Request a quote', 'mercurio-catalog-quote' ) . '</summary>';
		if ( isset( $msgs[ $state ] ) ) {
			$html .= '<p class="mcquote-notice mcquote-notice--' . esc_attr( $msgs[ $state ][0] ) . '">' . esc_html( $msgs[ $state ][1] ) . '</p>';
		}
		$html .= '<form class="mcquote-quote__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$html .= '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" />';
		$html .= '<input type="hidden" name="product_id" value="' . esc_attr( (string) $id ) . '" />';
		$html .= wp_nonce_field( self::NONCE, '_wpnonce', true, false );
		$html .= '<label for="mcquote-name-' . $id . '">' . esc_html__( 'Name', 'mercurio-catalog-quote' ) . ' *</label>';
		$html .= '<input id="mcquote-name-' . $id . '" type="text" name="mcquote_name" autocomplete="name" maxlength="120" required="required" />';
		$html .= '<label for="mcquote-email-' . $id . '">' . esc_html__( 'Email', 'mercurio-catalog-quote' ) . ' *</label>';
		$html .= '<input id="mcquote-email-' . $id . '" type="email" name="mcquote_email" autocomplete="email" maxlength="190" required="required" />';
		$html .= '<label for="mcquote-phone-' . $id . '">' . esc_html__( 'Phone (optional)', 'mercurio-catalog-quote' ) . '</label>';
		$html .= '<input id="mcquote-phone-' . $id . '" type="tel" name="mcquote_phone" autocomplete="tel" maxlength="40" />';
		$html .= '<label for="mcquote-message-' . $id . '">' . esc_html__( 'Message', 'mercurio-catalog-quote' ) . ' *</label>';
		$html .= '<textarea id="mcquote-message-' . $id . '" name="mcquote_message" rows="4" maxlength="2000" required="required"></textarea>';
		$html .= '<div class="mcquote-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'mercurio-catalog-quote' ) . '<input type="text" name="mcquote_website" tabindex="-1" autocomplete="off" /></label></div>';
		$html .= '<p><button type="submit" class="button">' . esc_html__( 'Send request', 'mercurio-catalog-quote' ) . '</button></p>';
		$html .= '</form></details>';
		return $html;
	}

	/** admin-post handler for guests and logged-in users. Always ends in a redirect back to the product. */
	public static function handle(): void {
		$pid   = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked below.
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			self::finish( $pid, 'error' );
		}
		$key = self::rate_key();
		$n   = (int) get_transient( $key );
		if ( $n >= self::RATE_MAX ) {
			self::finish( $pid, 'limit' );
		}
		set_transient( $key, $n + 1, self::RATE_WINDOW );
		$honeypot = isset( $_POST['mcquote_website'] ) ? sanitize_text_field( wp_unslash( $_POST['mcquote_website'] ) ) : '';
		if ( '' !== $honeypot ) {
			self::finish( $pid, 'sent' ); // Honeypot filled: look successful, store nothing.
		}
		$check = self::validate(
			array(
				'name'    => isset( $_POST['mcquote_name'] ) ? sanitize_text_field( wp_unslash( $_POST['mcquote_name'] ) ) : '',
				'email'   => isset( $_POST['mcquote_email'] ) ? sanitize_email( wp_unslash( $_POST['mcquote_email'] ) ) : '',
				'phone'   => isset( $_POST['mcquote_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['mcquote_phone'] ) ) : '',
				'message' => isset( $_POST['mcquote_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mcquote_message'] ) ) : '',
			)
		);
		$product = wc_get_product( $pid );
		if ( ! $check['ok'] || ! $product instanceof WC_Product || 'publish' !== $product->get_status() ) {
			self::finish( $pid, 'invalid' );
		}
		$d       = $check['data'];
		$post_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'private',
				'post_title'   => self::clip( self::one_line( $product->get_name() . ': ' . $d['name'] ), 200 ),
				'post_content' => $d['message'],
			),
			true
		);
		if ( is_wp_error( $post_id ) || 0 === (int) $post_id ) {
			self::finish( $pid, 'error' );
		}
		update_post_meta( $post_id, '_mcquote_email', $d['email'] );
		update_post_meta( $post_id, '_mcquote_name', $d['name'] );
		update_post_meta( $post_id, '_mcquote_phone', $d['phone'] );
		update_post_meta( $post_id, '_mcquote_product_id', $pid );
		$subject = self::one_line( sprintf( /* translators: %s: product name */ __( '[Quote request] %s', 'mercurio-catalog-quote' ), $product->get_name() ) );
		$body    = implode(
			"\n",
			array(
				sprintf( /* translators: %s: product name */ __( 'Product: %s', 'mercurio-catalog-quote' ), $product->get_name() ),
				sprintf( /* translators: %s: URL */ __( 'Page: %s', 'mercurio-catalog-quote' ), get_permalink( $pid ) ),
				sprintf( /* translators: %s: name */ __( 'Name: %s', 'mercurio-catalog-quote' ), $d['name'] ),
				sprintf( /* translators: %s: email */ __( 'Email: %s', 'mercurio-catalog-quote' ), $d['email'] ),
				sprintf( /* translators: %s: phone */ __( 'Phone: %s', 'mercurio-catalog-quote' ), $d['phone'] ),
				'',
				$d['message'],
			)
		);
		$reply   = str_replace( array( '<', '>' ), '', self::one_line( $d['name'] ) );
		wp_mail( MCQUOTE_Settings::get( 'quote_email' ), $subject, $body, array( 'Reply-To: ' . $reply . ' <' . $d['email'] . '>' ) );
		self::finish( $pid, 'sent' );
	}

	/**
	 * Status notice after the redirect. Read from the URL, and shown only when its own nonce verifies,
	 * so a typed or shared link cannot display a fake "sent" notice.
	 */
	private static function status_from_request(): string {
		$state = isset( $_GET['mcquote_quote'] ) ? sanitize_key( wp_unslash( $_GET['mcquote_quote'] ) ) : '';
		$nonce = isset( $_GET['_mcquote_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_mcquote_nonce'] ) ) : '';
		return '' !== $state && wp_verify_nonce( $nonce, 'mcquote_status_' . $state ) ? $state : '';
	}

	/** Redirect back to the product with a status flag and its nonce. Ends the request. */
	private static function finish( int $product_id, string $state ): void {
		$url  = $product_id > 0 ? (string) get_permalink( $product_id ) : '';
		$args = array(
			'mcquote_quote'  => $state,
			'_mcquote_nonce' => wp_create_nonce( 'mcquote_status_' . $state ),
		);
		wp_safe_redirect( add_query_arg( $args, '' !== $url ? $url : home_url( '/' ) ) );
		exit;
	}

	/** Hashed per-connection key: no raw IP is stored. */
	private static function rate_key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'mcquote_rl_' . substr( md5( wp_hash( $ip ) ), 0, 20 );
	}

	/** @param string[] $cols */
	public static function columns( array $cols ): array {
		$out = array();
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['mcquote_email']   = __( 'Email', 'mercurio-catalog-quote' );
				$out['mcquote_product'] = __( 'Product', 'mercurio-catalog-quote' );
			}
		}
		return $out;
	}

	public static function column( string $col, int $post_id ): void {
		if ( 'mcquote_email' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, '_mcquote_email', true ) );
		} elseif ( 'mcquote_product' === $col ) {
			$pid = (int) get_post_meta( $post_id, '_mcquote_product_id', true );
			echo esc_html( $pid ? (string) get_the_title( $pid ) : '' );
		}
	}
}
