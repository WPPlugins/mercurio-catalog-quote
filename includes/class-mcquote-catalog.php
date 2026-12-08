<?php
/**
 * Catalog mode: no add-to-cart, no cart or checkout, optional price hiding.
 *
 * Each control is closed at the WooCommerce layer (purchasable flag, add-to-cart validation, loop link,
 * price HTML, block render, cart pages), so theme templates cannot bring the buttons back.
 *
 * @package MercurioCatalogQuote
 */

defined( 'ABSPATH' ) || exit;

final class MCQUOTE_Catalog {

	/** Block names whose output is an add-to-cart control or the mini cart. */
	const HIDDEN_BLOCKS = array(
		'woocommerce/add-to-cart-form',
		'woocommerce/add-to-cart-with-options',
		'woocommerce/product-button',
		'woocommerce/mini-cart',
	);

	public static function init(): void {
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'is_purchasable' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 10, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( __CLASS__, 'loop_link' ), 10, 2 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 10, 2 );
		add_filter( 'render_block', array( __CLASS__, 'render_block' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'close_cart_pages' ), 5 );
		add_action( 'widgets_init', array( __CLASS__, 'drop_cart_widget' ), 11 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/**
	 * Is catalog mode on for this product? Pro per-product and per-category rules replace this via the filter.
	 *
	 * @param mixed $product WC_Product or null.
	 */
	public static function applies_to( $product = null ): bool {
		$on = 1 === (int) MCQUOTE_Settings::get( 'catalog_mode' );
		return (bool) apply_filters( 'mcquote_catalog_for_product', $on, $product );
	}

	/** @param mixed $purchasable Core flag. @param mixed $product WC_Product. */
	public static function is_purchasable( $purchasable, $product ) {
		return self::applies_to( $product ) ? false : $purchasable;
	}

	/** @param mixed $passed Core result. @param mixed $product_id Product id. */
	public static function validate_add_to_cart( $passed, $product_id = 0 ) {
		$product = wc_get_product( absint( $product_id ) );
		if ( ! self::applies_to( $product ? $product : null ) ) {
			return $passed;
		}
		if ( function_exists( 'WC' ) && WC()->session ) { // No session outside a shopper request (CLI, REST without cart).
			wc_add_notice( __( 'This shop is a catalogue, so items cannot be added to a cart. Please request a quote instead.', 'mercurio-catalog-quote' ), 'error' );
		}
		return false;
	}

	/** @param string $link Core link markup. @param mixed $product WC_Product. */
	public static function loop_link( $link, $product ) {
		return self::applies_to( $product ) ? '' : $link;
	}

	/** @param string $html Core price markup. @param mixed $product WC_Product. */
	public static function price_html( $html, $product ) {
		$hide = (bool) apply_filters( 'mcquote_hide_price_for_product', 1 === (int) MCQUOTE_Settings::get( 'hide_prices' ), $product );
		return $hide ? '' : $html;
	}

	/**
	 * Block themes: replace add-to-cart blocks with the enquiry form (once per page), drop the mini cart.
	 *
	 * @param string $content Rendered block.
	 * @param array  $block   Parsed block.
	 */
	public static function render_block( $content, $block ) {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( ! in_array( $name, self::HIDDEN_BLOCKS, true ) ) {
			return $content;
		}
		if ( 'woocommerce/mini-cart' === $name ) {
			return self::applies_to( null ) ? '' : $content;
		}
		if ( ! self::applies_to( MCQUOTE_Quote::current_product() ) ) {
			return $content;
		}
		return MCQUOTE_Quote::form_html();
	}

	/** Cart and checkout are closed; thank-you and pay-for-order pages keep working for existing orders. */
	public static function close_cart_pages(): void {
		if ( ! self::applies_to( null ) ) {
			return;
		}
		$closed = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() );
		if ( ! $closed ) {
			return;
		}
		if ( ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) || ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) ) {
			return;
		}
		$target = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '';
		wp_safe_redirect( '' !== $target ? $target : home_url( '/' ), 302 );
		exit;
	}

	/** Classic themes: unregister the core cart widget so it cannot render in a sidebar. */
	public static function drop_cart_widget(): void {
		if ( self::applies_to( null ) && class_exists( 'WC_Widget_Cart' ) ) {
			unregister_widget( 'WC_Widget_Cart' );
		}
	}

	/** @param string[] $classes Body classes. */
	public static function body_class( $classes ) {
		if ( self::applies_to( null ) ) {
			$classes[] = 'mcquote-catalog';
		}
		return $classes;
	}

	public static function styles(): void {
		wp_enqueue_style( 'mcquote-front', MCQUOTE_URL . 'assets/css/front.css', array(), MCQUOTE_VERSION );
	}
}
