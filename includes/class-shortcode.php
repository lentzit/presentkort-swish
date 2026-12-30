<?php
defined( 'ABSPATH' ) || exit;

/**
 * Kortkod [presentkort_swish] – sidsektion, förhandsvisning av kortet och köpdialog.
 * Attribut: rubrik="h1|h2" (standard h1), brodsmulor="ja|nej" (standard ja).
 */
class PKS_Shortcode {

	public static function init() {
		add_shortcode( 'presentkort_swish', array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	private static function register() {
		if ( wp_script_is( 'presentkort-swish', 'registered' ) ) {
			return;
		}
		wp_register_style( 'presentkort-swish', PKS_URL . 'assets/presentkort-swish.css', array(), PKS_VERSION );
		wp_register_script( 'pks-qrcode', PKS_URL . 'assets/qrcode.js', array(), '1.4.4', true );
		wp_register_script( 'presentkort-swish', PKS_URL . 'assets/presentkort-swish.js', array( 'pks-qrcode' ), PKS_VERSION, true );
		wp_localize_script(
			'presentkort-swish',
			'PKSConfig',
			array(
				'rest'          => esc_url_raw( rest_url( PKS_REST::NS . '/' ) ),
				'min'           => PKS_Settings::min_amount(),
				'max'           => PKS_Settings::max_amount(),
				'minLabel'      => PKS_Settings::kr( PKS_Settings::min_amount() ),
				'maxLabel'      => PKS_Settings::kr( PKS_Settings::max_amount() ),
				'defaultAvser'  => PKS_Settings::default_avser(),
			)
		);
	}

	private static function enqueue() {
		self::register();
		wp_enqueue_style( 'presentkort-swish' );
		wp_add_inline_style( 'presentkort-swish', PKS_Settings::color_css() );
		wp_enqueue_script( 'presentkort-swish' );
	}

	/** Laddar CSS/JS i <head> bara på sidor som innehåller kortkoden. */
	public static function maybe_enqueue() {
		$post = get_post();
		if ( is_singular() && $post && has_shortcode( $post->post_content, 'presentkort_swish' ) ) {
			self::enqueue();
		}
	}

	/** Renderar kortkoden (en gång per sida för att behålla unika HTML-id:n). */
	public static function render( $atts = array() ) {
		static $done = false;
		if ( $done && ! apply_filters( 'pks_allow_multiple_renders', false ) ) {
			return '';
		}
		$done = true;
		self::enqueue();

		return self::render_html( $atts );
	}

	/** Bygger HTML-strängen för kortkoden utifrån aktuella inställningar. */
	public static function render_html( $atts = array() ) {
		$atts          = shortcode_atts( array( 'rubrik' => 'h1', 'brodsmulor' => 'ja' ), $atts, 'presentkort_swish' );
		$h             = 'h2' === $atts['rubrik'] ? 'h2' : 'h1';
		$swish         = PKS_Settings::swish_display();
		$priv          = PKS_Settings::privacy_url();
		$card_title    = PKS_Settings::card_title();
		$card_subtitle = PKS_Settings::card_subtitle();
		$logo_url      = PKS_Settings::logo_url();
		$amounts       = PKS_Settings::amounts();
		$min_amount    = PKS_Settings::min_amount();
		$max_amount    = PKS_Settings::max_amount();
		$default_avser = PKS_Settings::default_avser();
		$lead_text     = PKS_Settings::lead_text();
		$terms_text    = PKS_Settings::terms_text();
		$footer_line   = PKS_Settings::footer_line();
		$contact_info  = PKS_Settings::contact_info();
		$code_prefix   = PKS_Settings::code_prefix();
		$manual        = PKS_Settings::manual_delivery();

		// Förvald knapp: sista beloppet i listan (t.ex. 1000 kr).
		$selected_amount = end( $amounts );
		if ( false === $selected_amount ) {
			$selected_amount = 1000;
		}

		ob_start();
		include PKS_DIR . 'includes/view-shortcode.php';
		return ob_get_clean();
	}
}
