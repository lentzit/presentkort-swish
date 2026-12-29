<?php
defined( 'ABSPATH' ) || exit;

/**
 * REST: /wp-json/presentkort-swish/v1/{session,order,paid}
 *
 * Nonce hämtas färskt via GET /session när dialogen öppnas, så att sidan kan cachas
 * helt av sidcache-tillägg (t.ex. WP Fastest Cache / LiteSpeed) utan att nonce blir gammal.
 */
class PKS_REST {

	const NS           = 'presentkort-swish/v1';
	const NONCE_ACTION = 'pks_nonce';

	public static function register_routes() {
		register_rest_route(
			self::NS,
			'/session',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'session' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			self::NS,
			'/order',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'order' ),
				'permission_callback' => array( __CLASS__, 'check_nonce' ),
			)
		);
		register_rest_route(
			self::NS,
			'/paid',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'paid' ),
				'permission_callback' => array( __CLASS__, 'check_nonce' ),
			)
		);
	}

	private static function respond( $data, $status = 200 ) {
		$r = new WP_REST_Response( $data, $status );
		$r->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$r->header( 'X-Robots-Tag', 'noindex' );
		return $r;
	}

	private static function error( $code, $message, $status, $extra = array() ) {
		return new WP_Error( $code, $message, array_merge( array( 'status' => $status ), $extra ) );
	}

	public static function check_nonce( WP_REST_Request $req ) {
		$nonce = $req->get_header( 'x_pks_nonce' );
		if ( ! $nonce ) {
			$nonce = $req->get_param( 'nonce' );
		}
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return self::error( 'pks_bad_nonce', 'Sessionen har gått ut. Ladda om sidan och försök igen.', 403 );
		}
		return true;
	}

	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		return (string) apply_filters( 'pks_client_ip', $ip );
	}

	/** Enkel rate limit per IP med transients. Returnerar true om tillåtet. */
	public static function rate_ok( $bucket, $max, $window ) {
		$max = (int) apply_filters( 'pks_rate_limit', $max, $bucket );
		$key = 'pks_rl_' . $bucket . '_' . substr( hash_hmac( 'sha256', self::client_ip(), wp_salt( 'nonce' ) ), 0, 20 );
		$now = time();
		$st  = get_transient( $key );
		if ( ! is_array( $st ) || $st['until'] <= $now ) {
			$st = array( 'n' => 0, 'until' => $now + $window );
		}
		if ( $st['n'] >= $max ) {
			return false;
		}
		$st['n']++;
		set_transient( $key, $st, max( 1, $st['until'] - $now ) );
		return true;
	}

	private static function too_many() {
		return self::error( 'pks_rate', 'För många försök. Vänta en stund och försök igen.', 429 );
	}

	public static function session( WP_REST_Request $req ) {
		if ( ! self::rate_ok( 'session', 40, 15 * MINUTE_IN_SECONDS ) ) {
			return self::too_many();
		}
		return self::respond( array( 'nonce' => wp_create_nonce( self::NONCE_ACTION ) ) );
	}

	/** Rensar text: inga styrtecken, trimmad, maxlängd. */
	private static function clean( $v, $max, $multiline = false ) {
		$v = is_scalar( $v ) ? (string) $v : '';
		$v = $multiline ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		$v = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v );
		$v = preg_replace( '/\s+/u', ' ', $v );
		$v = trim( (string) $v );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $v, 0, $max, 'UTF-8' );
		}
		return substr( $v, 0, $max );
	}

	/** Validerar steg 1. Returnerar array( data, fel ). */
	public static function validate( WP_REST_Request $req ) {
		$errors  = array();
		$amounts = PKS_Settings::amounts();
		$min     = PKS_Settings::min_amount();
		$max     = PKS_Settings::max_amount();

		$data = array(
			'avser'    => self::clean( $req->get_param( 'avser' ), 80 ),
			'namn'     => self::clean( $req->get_param( 'namn' ), 80 ),
			'email'    => sanitize_email( (string) $req->get_param( 'epost' ) ),
			'phone'    => substr( preg_replace( '/[^0-9+\- ]/', '', (string) $req->get_param( 'tel' ) ), 0, 30 ),
			'greeting' => self::clean( $req->get_param( 'halsning' ), 160, true ),
		);
		$raw_amount     = preg_replace( '/\D/', '', (string) $req->get_param( 'belopp' ) );
		$amount         = ( '' === $raw_amount || strlen( $raw_amount ) > 6 ) ? 0 : (int) $raw_amount;
		$data['amount'] = $amount;

		if ( '' === $data['avser'] ) {
			$errors['avser'] = 'Ange vad presentkortet avser.';
		}
		if ( ! in_array( $amount, $amounts, true ) && ( $amount < $min || $amount > $max ) ) {
			$errors['belopp'] = 'Beloppet måste vara minst ' . PKS_Settings::kr( $min ) . ' och högst ' . PKS_Settings::kr( $max ) . '.';
		}
		if ( '' === $data['namn'] ) {
			$errors['namn'] = 'Ange ditt namn.';
		}
		$raw_email = trim( (string) $req->get_param( 'epost' ) );
		if ( '' === $raw_email ) {
			$errors['epost'] = 'Ange din e-post – dit skickar vi presentkortet.';
		} elseif ( ! is_email( $data['email'] ) || $data['email'] !== $raw_email || strlen( $data['email'] ) > 190 ) {
			$errors['epost'] = 'E-postadressen ser inte rätt ut.';
		}
		return array( $data, $errors );
	}

	public static function order( WP_REST_Request $req ) {
		// Honeypot: riktiga besökare ser aldrig fältet.
		if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
			return self::error( 'pks_spam', 'Något gick fel. Försök igen.', 400 );
		}
		if ( ! self::rate_ok( 'order', 8, 15 * MINUTE_IN_SECONDS ) ) {
			return self::too_many();
		}
		if ( '' === PKS_Settings::swish_digits() ) {
			return self::error( 'pks_no_swish', 'Swishnummer är inte konfigurerat ännu. Kontakta webbplatsens ägare.', 503 );
		}
		list( $data, $errors ) = self::validate( $req );
		if ( $errors ) {
			$msg = 1 === count( $errors ) ? reset( $errors ) : 'Kontrollera ' . count( $errors ) . ' fält: ' . implode( ' ', $errors );
			return self::error( 'pks_invalid', $msg, 400, array( 'fields' => $errors ) );
		}

		// Kunden gick tillbaka från steg 2 och ändrade något: uppdatera samma order och behåll koden.
		$code  = (string) $req->get_param( 'code' );
		$token = (string) $req->get_param( 'token' );
		if ( '' !== $code && '' !== $token ) {
			$row = PKS_DB::get_verified( $code, $token );
			if ( $row && ! $row->paid_click_at && ! (int) $row->mail_sent ) {
				PKS_DB::update_unpaid( $row->id, $data );
				return self::respond( self::order_payload( $code, $token, $data['amount'] ) );
			}
		}

		// Skydd mot massinlägg från många IP: max antal nya ordrar per timme totalt.
		if ( ! self::global_ok() ) {
			return self::too_many();
		}

		$res = PKS_DB::create( $data );
		if ( is_wp_error( $res ) ) {
			return self::error( 'pks_db', 'Beställningen kunde inte sparas. Försök igen om en stund.', 500 );
		}
		return self::respond( self::order_payload( $res['code'], $res['token'], $data['amount'] ) );
	}

	private static function global_ok() {
		$max = (int) apply_filters( 'pks_global_hourly_limit', 120 );
		$key = 'pks_global_' . gmdate( 'YmdH' );
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS + 60 );
		return true;
	}

	private static function order_payload( $code, $token, $amount ) {
		return array(
			'code'          => $code,
			'token'         => $token,
			'amount'        => (int) $amount,
			'amount_label'  => PKS_Settings::kr( $amount ),
			'swish_number'  => PKS_Settings::swish_digits(),
			'swish_display' => PKS_Settings::swish_display(),
			'swish_url'     => PKS_Settings::swish_url( $amount, $code ),
		);
	}

	public static function paid( WP_REST_Request $req ) {
		if ( ! self::rate_ok( 'paid', 10, 15 * MINUTE_IN_SECONDS ) ) {
			return self::too_many();
		}
		$row = PKS_DB::get_verified( (string) $req->get_param( 'code' ), (string) $req->get_param( 'token' ) );
		if ( ! $row ) {
			return self::error( 'pks_not_found', 'Vi hittar inte beställningen. Ladda om sidan och försök igen.', 404 );
		}
		if ( 'avvisad' === $row->status ) {
			return self::error( 'pks_rejected', 'Beställningen är avvisad. Kontakta webbplatsen om du redan har betalat.', 409 );
		}
		if ( PKS_Settings::manual_delivery() ) {
			return self::paid_manual( $row );
		}
		if ( (int) $row->mail_sent ) {
			return self::respond( array( 'ok' => true, 'already' => true, 'pending' => false, 'email' => $row->email, 'code' => $row->code ) );
		}
		if ( ! PKS_DB::claim_send( $row->id ) ) {
			$fresh = PKS_DB::get( $row->id );
			if ( $fresh && (int) $fresh->mail_sent ) {
				return self::respond( array( 'ok' => true, 'already' => true, 'pending' => false, 'email' => $row->email, 'code' => $row->code ) );
			}
			return self::error( 'pks_busy', 'Presentkortet håller på att skickas. Vänta en liten stund.', 409 );
		}
		$row    = PKS_DB::get( $row->id );
		$result = PKS_Mailer::send( $row );
		$ok     = ! is_wp_error( $result ) && $result['customer'];
		PKS_DB::finish_send( $row->id, $ok );
		if ( ! $ok ) {
			$contact = PKS_Settings::contact_info();
			$extra   = '' !== $contact ? ' eller kontakta oss (' . $contact . ')' : ' eller kontakta oss';
			return self::error(
				'pks_mail',
				'Vi kunde inte skicka presentkortet just nu. Försök igen om en stund' . $extra . '. Din kod är ' . $row->code . '.',
				500
			);
		}
		return self::respond( array( 'ok' => true, 'already' => false, 'pending' => false, 'email' => $row->email, 'code' => $row->code ) );
	}

	/** Manuellt läge: markera väntande och avisera butiken. Ingen PDF till kunden. */
	private static function paid_manual( $row ) {
		if ( in_array( $row->status, array( 'matchad', 'anvand' ), true ) || (int) $row->mail_sent ) {
			return self::respond( array( 'ok' => true, 'already' => true, 'pending' => false, 'email' => $row->email ) );
		}
		$already = 'vantar' === $row->status;
		if ( ! $already && ! PKS_DB::mark_waiting( $row->id ) ) {
			$fresh = PKS_DB::get( $row->id );
			if ( $fresh && 'vantar' === $fresh->status ) {
				$already = true;
			} else {
				return self::error( 'pks_busy', 'Beställningen kunde inte uppdateras. Försök igen.', 409 );
			}
		}
		$row = PKS_DB::get( $row->id );
		if ( ! $already ) {
			PKS_Mailer::notify_pending( $row );
		}
		return self::respond(
			array(
				'ok'      => true,
				'already' => $already,
				'pending' => true,
				'email'   => $row->email,
			)
		);
	}
}
