<?php
defined( 'ABSPATH' ) || exit;

/**
 * Inställningar, standardvärden och hjälpfunktioner för Presentkort (Swish & PDF).
 */
class PKS_Settings {

	const OPTION = 'pks_settings';

	public static function defaults() {
		$site_name   = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '';
		$admin_email = function_exists( 'get_option' ) ? (string) get_option( 'admin_email', '' ) : '';

		return array(
			'card_title'          => 'PRESENTKORT',
			'card_subtitle'       => '',
			'logo_url'            => '',
			'company_name'        => $site_name,
			'swish_number'        => '',
			'code_prefix'         => 'PK',
			'amounts'             => '500, 750, 1000',
			'min_amount'          => 200,
			'max_amount'          => 5000,
			'default_avser'       => 'Valfri vara eller tjänst',
			'lead_text'           => 'Välj ett belopp eller skriv ett eget och betala enkelt med Swish. Presentkortet gäller i 12 månader från inköpsdatum.',
			'terms_text'          => 'Presentkortet är giltigt i 12 månader från inköpsdatum och kan inte lösas in mot kontanter.',
			'footer_line'         => '',
			'contact_info'        => '',
			'internal_email'      => $admin_email,
			'from_email'          => $admin_email,
			'from_name'           => $site_name,
			'privacy_url'         => '',
			'delete_on_uninstall' => 0,
			'delivery_mode'       => 'manual',
			'color_text'          => '#1c1c1c',
			'color_heading'       => '#1c1c1c',
			'color_accent'        => '#7a5c3c',
			'color_button'        => '#7a5c3c',
			'color_button_text'   => '#ffffff',
		);
	}

	/** Standardfärger från köpsidans CSS. */
	public static function color_defaults() {
		return array(
			'color_text'        => '#1c1c1c',
			'color_heading'     => '#1c1c1c',
			'color_accent'      => '#7a5c3c',
			'color_button'      => '#7a5c3c',
			'color_button_text' => '#ffffff',
		);
	}

	/** Mörkare nyans av knappfärgen för hover. Standardknappen behåller #5f4630. */
	public static function button_hover_color() {
		$hex = self::color( 'color_button' );
		if ( '#7a5c3c' === strtolower( $hex ) ) {
			return '#5f4630';
		}
		$rgb = self::color_rgb( 'color_button' );
		$out = '#';
		foreach ( $rgb as $channel ) {
			$out .= str_pad( dechex( (int) round( $channel * 0.78 ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	/** Hexfärg, eller standardvärdet om värdet saknas eller är ogiltigt. */
	public static function color( $key ) {
		$defaults = self::color_defaults();
		$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '#1c1c1c';
		$hex      = sanitize_hex_color( (string) self::get( $key ) );
		return $hex ? $hex : $default;
	}

	/** RGB-trippel för PDF. */
	public static function color_rgb( $key ) {
		$hex = ltrim( self::color( $key ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/** CSS-variabler för köpsidan, scopade till #pks-root. */
	public static function color_css() {
		return sprintf(
			'#pks-root{--pks-text:%1$s;--pks-heading:%2$s;--pks-dot:%3$s;--pks-btn:%4$s;--pks-btn-text:%5$s;--pks-btn-hover:%6$s;}',
			self::color( 'color_text' ),
			self::color( 'color_heading' ),
			self::color( 'color_accent' ),
			self::color( 'color_button' ),
			self::color( 'color_button_text' ),
			self::button_hover_color()
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Saknad nyckel från 1.0.0 betyder att butiken inte valt leveranssätt.
	 * Säker migrering: manuell bekräftelse, så ingen giltig PDF skickas innan betalningen är kontrollerad.
	 */
	public static function maybe_migrate_delivery_mode() {
		$saved = get_option( self::OPTION, null );
		if ( ! is_array( $saved ) || isset( $saved['delivery_mode'] ) ) {
			return;
		}
		$saved['delivery_mode'] = 'manual';
		update_option( self::OPTION, $saved, false );
	}

	public static function delivery_mode() {
		$mode = (string) self::get( 'delivery_mode' );
		return 'direct' === $mode ? 'direct' : 'manual';
	}

	public static function manual_delivery() {
		return 'manual' === self::delivery_mode();
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/** Stor rubrik på kortet och i PDF:en (standard: PRESENTKORT). */
	public static function card_title() {
		$title = trim( (string) self::get( 'card_title' ) );
		return '' !== $title ? $title : 'PRESENTKORT';
	}

	/** Valfri underrubrik på kortet och i PDF:en. */
	public static function card_subtitle() {
		return trim( (string) self::get( 'card_subtitle' ) );
	}

	/** Valfri HTTPS-URL till egen logotyp (visas på kortet/PDF:en om ifylld). */
	public static function logo_url() {
		$url = trim( (string) self::get( 'logo_url' ) );
		if ( '' === $url ) {
			return '';
		}
		if ( 0 === strpos( $url, 'https://' ) || 0 === strpos( $url, 'http://' ) ) {
			return esc_url_raw( $url, array( 'http', 'https' ) );
		}
		return '';
	}

	/**
	 * Löser upp logo_url till en lokal filväg under wp-content/uploads (SSRF-skydd för PDF).
	 * Returnerar filväg om giltig lokal PNG/JPEG, annars tom sträng.
	 */
	public static function local_logo_path() {
		$url = self::logo_url();
		if ( '' === $url || ! function_exists( 'wp_upload_dir' ) ) {
			return '';
		}
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) ) {
			return '';
		}

		$clean_url = strtok( $url, '?#' );
		$base_url  = rtrim( (string) $uploads['baseurl'], '/' );
		// Tillåt både http och https för samma värd i lokala/staging-miljöer.
		$base_no_scheme  = preg_replace( '#^https?://#i', '', $base_url );
		$clean_no_scheme = preg_replace( '#^https?://#i', '', (string) $clean_url );

		if ( 0 !== strpos( $clean_no_scheme, $base_no_scheme . '/' ) ) {
			return '';
		}

		$rel      = ltrim( substr( $clean_no_scheme, strlen( $base_no_scheme ) ), '/' );
		$rel      = rawurldecode( $rel );
		$base_dir = realpath( (string) $uploads['basedir'] );
		if ( false === $base_dir ) {
			return '';
		}

		$candidate = realpath( $base_dir . DIRECTORY_SEPARATOR . $rel );
		if ( false === $candidate || 0 !== strpos( $candidate, $base_dir . DIRECTORY_SEPARATOR ) || ! is_file( $candidate ) || ! is_readable( $candidate ) ) {
			return '';
		}

		$info = @getimagesize( $candidate ); // phpcs:ignore
		if ( ! is_array( $info ) || empty( $info[0] ) || empty( $info[1] ) ) {
			return '';
		}
		if ( ! in_array( $info[2], array( IMAGETYPE_PNG, IMAGETYPE_JPEG ), true ) ) {
			return '';
		}
		return $candidate;
	}

	/** Företagsnamn för e-post, PDF-metadata m.m. */
	public static function company_name() {
		$name = trim( (string) self::get( 'company_name' ) );
		if ( '' === $name && function_exists( 'get_bloginfo' ) ) {
			$name = trim( (string) get_bloginfo( 'name' ) );
		}
		return $name;
	}

	/** Kodprefix (2–6 versaler A–Z), standard PK. */
	public static function code_prefix() {
		$raw = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) self::get( 'code_prefix' ) ) );
		$raw = substr( $raw, 0, 6 );
		return strlen( $raw ) >= 2 ? $raw : 'PK';
	}

	/** Fasta belopp (kr) som visas som snabbvalsknappar. */
	public static function amounts() {
		$raw   = (string) self::get( 'amounts' );
		$parts = preg_split( '/[\s,;]+/', $raw );
		$out   = array();
		if ( is_array( $parts ) ) {
			foreach ( $parts as $p ) {
				$n = (int) preg_replace( '/\D/', '', (string) $p );
				if ( $n >= 1 && $n <= 999999 ) {
					$out[] = $n;
				}
			}
		}
		$out = array_values( array_unique( $out ) );
		sort( $out, SORT_NUMERIC );
		return $out ? array_slice( $out, 0, 6 ) : array( 500, 750, 1000 );
	}

	public static function min_amount() {
		$min = (int) self::get( 'min_amount' );
		return $min >= 1 ? $min : 200;
	}

	public static function max_amount() {
		$min = self::min_amount();
		$max = (int) self::get( 'max_amount' );
		return $max >= $min ? $max : max( $min, 5000 );
	}

	public static function default_avser() {
		$v = trim( (string) self::get( 'default_avser' ) );
		return '' !== $v ? $v : 'Valfri vara eller tjänst';
	}

	public static function lead_text() {
		$v = trim( (string) self::get( 'lead_text' ) );
		$legacy = 'Välj ett belopp eller skriv ett eget och betala enkelt med Swish. Du får presentkortet direkt som PDF via e-post, redo att skriva ut eller skicka vidare. Presentkortet gäller i 12 månader från inköpsdatum.';
		if ( '' === $v || $v === $legacy || $v === self::defaults()['lead_text'] ) {
			if ( self::manual_delivery() ) {
				return 'Välj ett belopp eller skriv ett eget och betala med Swish. När betalningen är bekräftad skickas presentkortet som PDF till din e-post. Presentkortet gäller i 12 månader från inköpsdatum.';
			}
			return 'Välj ett belopp eller skriv ett eget och betala enkelt med Swish. Du får presentkortet direkt som PDF via e-post, redo att skriva ut eller skicka vidare. Presentkortet gäller i 12 månader från inköpsdatum.';
		}
		return $v;
	}

	/** Swishnummer som rena siffror, t.ex. 1234567890. */
	public static function swish_digits() {
		return preg_replace( '/\D/', '', (string) self::get( 'swish_number' ) );
	}

	/** Swishnummer för visning, t.ex. 123 456 7890. */
	public static function swish_display() {
		$d = self::swish_digits();
		if ( 10 === strlen( $d ) ) {
			return substr( $d, 0, 3 ) . ' ' . substr( $d, 3, 3 ) . ' ' . substr( $d, 6 );
		}
		return $d;
	}

	public static function privacy_url() {
		$url = trim( (string) self::get( 'privacy_url' ) );
		if ( '' === $url && function_exists( 'get_privacy_policy_url' ) ) {
			$url = (string) get_privacy_policy_url();
		}
		if ( '' === $url ) {
			return '';
		}
		return esc_url_raw( $url, array( 'http', 'https' ) );
	}

	/** Belopp för visning: 1000 -> "1 000 kr". */
	public static function kr( $amount ) {
		return number_format( (int) $amount, 0, ',', ' ' ) . ' kr';
	}

	/** Swish betalningslänk (fungerar både som QR-innehåll och som länk i mobilen). */
	public static function swish_url( $amount, $code ) {
		return 'https://app.swish.nu/1/p/sw/?sw=' . rawurlencode( self::swish_digits() )
			. '&amt=' . rawurlencode( number_format( (int) $amount, 2, '.', '' ) )
			. '&msg=' . rawurlencode( $code );
	}

	/** Villkor – samma text på sidan, i PDF:en och i mejlet. */
	public static function terms_text() {
		$text = trim( (string) self::get( 'terms_text' ) );
		if ( '' === $text ) {
			$text = self::defaults()['terms_text'];
		}
		return (string) apply_filters( 'pks_terms_text', $text );
	}

	/** Valfri sidfot för kort, PDF och e-post (t.ex. adress, telefon eller webbplats). */
	public static function footer_line() {
		return trim( (string) self::get( 'footer_line' ) );
	}

	/** Valfri kontaktuppgift som visas vid tekniskt fel eller utan JavaScript. */
	public static function contact_info() {
		return trim( (string) self::get( 'contact_info' ) );
	}
}
