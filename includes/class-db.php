<?php
defined( 'ABSPATH' ) || exit;

/**
 * Databastabell för presentkort.
 * status: ej_matchad | vantar | matchad | anvand | avvisad
 * Giltig/inlösbar först när status är matchad.
 */
class PKS_DB {

	const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // 31 tecken, inga 0 O 1 I L.
	const STATUSES = array( 'ej_matchad', 'vantar', 'matchad', 'anvand', 'avvisad' );
	const DELETABLE = array( 'ej_matchad', 'vantar', 'avvisad' );

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'presentkort_swish';
	}

	public static function status_label( $status ) {
		$labels = array(
			'ej_matchad' => 'Ej matchad',
			'vantar'     => 'Väntar på bekräftelse',
			'matchad'    => 'Matchad',
			'anvand'     => 'Använd',
			'avvisad'    => 'Avvisad',
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(20) NOT NULL,
  amount int(10) unsigned NOT NULL,
  avser varchar(80) NOT NULL DEFAULT '',
  namn varchar(80) NOT NULL DEFAULT '',
  email varchar(190) NOT NULL DEFAULT '',
  phone varchar(30) NOT NULL DEFAULT '',
  greeting varchar(160) NOT NULL DEFAULT '',
  created datetime NOT NULL,
  created_gmt datetime NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'ej_matchad',
  token_hash char(64) NOT NULL DEFAULT '',
  paid_click_at datetime NULL DEFAULT NULL,
  mail_sent tinyint(1) NOT NULL DEFAULT 0,
  mail_sent_at datetime NULL DEFAULT NULL,
  mail_lock int(10) unsigned NOT NULL DEFAULT 0,
  status_changed_at datetime NULL DEFAULT NULL,
  note varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  UNIQUE KEY code (code),
  KEY status (status),
  KEY created (created)
) {$charset};";
		dbDelta( $sql );
		update_option( 'pks_db_version', PKS_DB_VERSION, false );
		if ( false === get_option( PKS_Settings::OPTION ) ) {
			add_option( PKS_Settings::OPTION, PKS_Settings::defaults(), '', false );
		} else {
			PKS_Settings::maybe_migrate_delivery_mode();
		}
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pks_db_version' ) !== PKS_DB_VERSION ) {
			self::install();
		} else {
			PKS_Settings::maybe_migrate_delivery_mode();
		}
	}

	/** Koden får lösas in först när betalningen är bekräftad (status matchad). */
	public static function is_redeemable( $row ) {
		return $row && 'matchad' === $row->status;
	}

	/** Slumpar en unik kod PREFIX-XXXX-XXXX med random_int (CSPRNG). */
	public static function generate_code() {
		$a   = self::ALPHABET;
		$max = strlen( $a ) - 1;
		$s   = '';
		for ( $i = 0; $i < 8; $i++ ) {
			$s .= $a[ random_int( 0, $max ) ];
			if ( 3 === $i ) {
				$s .= '-';
			}
		}
		return PKS_Settings::code_prefix() . '-' . $s;
	}

	public static function is_code_format( $code ) {
		return (bool) preg_match( '/^[A-Z]{2,6}-[' . self::ALPHABET . ']{4}-[' . self::ALPHABET . ']{4}$/', (string) $code );
	}

	public static function hash_token( $token ) {
		return hash_hmac( 'sha256', (string) $token, wp_salt( 'auth' ) );
	}

	/**
	 * Skapar en order med unik kod. Returnerar array( 'code' => ..., 'token' => ... ) eller WP_Error.
	 */
	public static function create( array $data ) {
		global $wpdb;
		$token = bin2hex( random_bytes( 24 ) );
		$now   = current_time( 'mysql' );
		$gmt   = current_time( 'mysql', true );
		for ( $try = 0; $try < 10; $try++ ) {
			$code   = self::generate_code();
			$exists = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE code = %s', $code ) ); // phpcs:ignore
			if ( $exists ) {
				continue;
			}
			$ok = $wpdb->insert(
				self::table(),
				array(
					'code'        => $code,
					'amount'      => (int) $data['amount'],
					'avser'       => $data['avser'],
					'namn'        => $data['namn'],
					'email'       => $data['email'],
					'phone'       => $data['phone'],
					'greeting'    => $data['greeting'],
					'created'     => $now,
					'created_gmt' => $gmt,
					'status'      => 'ej_matchad',
					'token_hash'  => self::hash_token( $token ),
				),
				array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
			if ( $ok ) {
				return array( 'code' => $code, 'token' => $token );
			}
		}
		return new WP_Error( 'pks_db', 'Kunde inte spara beställningen.' );
	}

	/** Uppdaterar uppgifter på en order som ännu inte är betald-klickad. */
	public static function update_unpaid( $id, array $data ) {
		global $wpdb;
		return false !== $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table() . ' SET amount = %d, avser = %s, namn = %s, email = %s, phone = %s, greeting = %s WHERE id = %d AND paid_click_at IS NULL AND mail_sent = 0', // phpcs:ignore
				(int) $data['amount'],
				$data['avser'],
				$data['namn'],
				$data['email'],
				$data['phone'],
				$data['greeting'],
				(int) $id
			)
		);
	}

	public static function get_by_code( $code ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE code = %s', $code ) ); // phpcs:ignore
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', (int) $id ) ); // phpcs:ignore
	}

	/** Hämtar order och kontrollerar hemlig token (tidskonstant jämförelse). */
	public static function get_verified( $code, $token ) {
		if ( ! self::is_code_format( $code ) || ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{48}$/', $token ) ) {
			return null;
		}
		$row = self::get_by_code( $code );
		if ( ! $row || ! hash_equals( $row->token_hash, self::hash_token( $token ) ) ) {
			return null;
		}
		return $row;
	}

	/** Atomiskt lås för utskick: lyckas bara en gång samtidigt och aldrig när mejlet redan skickats. */
	public static function claim_send( $id ) {
		global $wpdb;
		$now = time();
		return 1 === (int) $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table() . ' SET paid_click_at = COALESCE(paid_click_at, %s), mail_lock = %d WHERE id = %d AND mail_sent = 0 AND mail_lock < %d', // phpcs:ignore
				current_time( 'mysql' ),
				$now,
				(int) $id,
				$now - 120
			)
		);
	}

	public static function finish_send( $id, $success ) {
		global $wpdb;
		if ( $success ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET mail_sent = 1, mail_sent_at = %s, mail_lock = 0 WHERE id = %d', current_time( 'mysql' ), (int) $id ) ); // phpcs:ignore
		} else {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET mail_lock = 0 WHERE id = %d', (int) $id ) ); // phpcs:ignore
		}
	}

	public static function mark_resent( $id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET mail_sent = 1, mail_sent_at = %s WHERE id = %d', current_time( 'mysql' ), (int) $id ) ); // phpcs:ignore
	}

	/**
	 * Kunden har klickat "Jag har betalat" i manuellt läge.
	 * Idempotent: redan väntande order räknas som lyckad.
	 */
	public static function mark_waiting( $id ) {
		global $wpdb;
		$row = self::get( $id );
		if ( ! $row ) {
			return false;
		}
		if ( 'vantar' === $row->status ) {
			return true;
		}
		if ( 'ej_matchad' !== $row->status || (int) $row->mail_sent ) {
			return false;
		}
		$n = $wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table() . ' SET status = %s, paid_click_at = COALESCE(paid_click_at, %s), status_changed_at = %s WHERE id = %d AND status = %s AND mail_sent = 0', // phpcs:ignore
				'vantar',
				current_time( 'mysql' ),
				current_time( 'mysql' ),
				(int) $id,
				'ej_matchad'
			)
		);
		return 1 === (int) $n || 'vantar' === (string) ( self::get( $id )->status ?? '' );
	}

	/**
	 * Admin bekräftar betalning. Idempotent om ordern redan är matchad eller använd.
	 *
	 * @return true|WP_Error
	 */
	public static function mark_paid( $id ) {
		$row = self::get( $id );
		if ( ! $row ) {
			return new WP_Error( 'pks_paid', 'Presentkortet finns inte.' );
		}
		if ( in_array( $row->status, array( 'matchad', 'anvand' ), true ) ) {
			return true;
		}
		if ( 'vantar' !== $row->status ) {
			return new WP_Error( 'pks_paid', 'Bara order som väntar på bekräftelse kan markeras som betalda.' );
		}
		return self::set_status( $id, 'matchad' );
	}

	/** Avvisa en obetald eller väntande order. Idempotent om redan avvisad. */
	public static function reject( $id ) {
		$row = self::get( $id );
		if ( ! $row ) {
			return new WP_Error( 'pks_reject', 'Presentkortet finns inte.' );
		}
		if ( 'avvisad' === $row->status ) {
			return true;
		}
		if ( ! in_array( $row->status, array( 'ej_matchad', 'vantar' ), true ) ) {
			return new WP_Error( 'pks_reject', 'Bara ej matchade eller väntande order kan avvisas.' );
		}
		return self::set_status( $id, 'avvisad' );
	}

	/** Ändrar status. Regel: "anvand" kräver att koden är "matchad". */
	public static function set_status( $id, $status ) {
		global $wpdb;
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return new WP_Error( 'pks_status', 'Ogiltig status.' );
		}
		$row = self::get( $id );
		if ( ! $row ) {
			return new WP_Error( 'pks_status', 'Presentkortet finns inte.' );
		}
		if ( 'anvand' === $status && ! self::is_redeemable( $row ) ) {
			return new WP_Error( 'pks_status', 'Bara matchade presentkort (betalning bekräftad) kan markeras som använda.' );
		}
		if ( 'matchad' === $status && 'avvisad' === $row->status ) {
			return new WP_Error( 'pks_status', 'Avvisade presentkort kan inte markeras som matchade.' );
		}
		$wpdb->update(
			self::table(),
			array( 'status' => $status, 'status_changed_at' => current_time( 'mysql' ) ),
			array( 'id' => (int) $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
		return true;
	}

	public static function set_note( $id, $note ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'note' => $note ), array( 'id' => (int) $id ), array( '%s' ), array( '%d' ) );
	}

	/** Raderar en order som inte är betald/inlöst. */
	public static function delete_unmatched( $id ) {
		global $wpdb;
		$row = self::get( $id );
		if ( ! $row ) {
			return new WP_Error( 'pks_delete', 'Presentkortet finns inte.' );
		}
		if ( ! in_array( $row->status, self::DELETABLE, true ) ) {
			return new WP_Error( 'pks_delete', 'Bara ej matchade, väntande eller avvisade presentkort kan raderas.' );
		}
		$n = $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . self::table() . ' WHERE id = %d AND status IN (%s, %s, %s)', // phpcs:ignore
				(int) $id,
				'ej_matchad',
				'vantar',
				'avvisad'
			)
		);
		if ( 1 !== (int) $n ) {
			return new WP_Error( 'pks_delete', 'Presentkortet kunde inte raderas.' );
		}
		return $row;
	}

	private static function where( $status, $search ) {
		global $wpdb;
		$where = array( '1=1' );
		if ( in_array( $status, self::STATUSES, true ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $status );
		}
		if ( '' !== $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = $wpdb->prepare( '(code LIKE %s OR email LIKE %s OR namn LIKE %s OR avser LIKE %s)', $like, $like, $like, $like );
		}
		return implode( ' AND ', $where );
	}

	public static function query( $status = '', $search = '', $limit = 50, $offset = 0 ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::table() . ' WHERE ' . self::where( $status, $search ) . ' ORDER BY created DESC, id DESC';
		if ( $limit > 0 ) {
			$sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', (int) $limit, (int) $offset );
		}
		return $wpdb->get_results( $sql ); // phpcs:ignore
	}

	public static function count( $status = '', $search = '' ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE ' . self::where( $status, $search ) ); // phpcs:ignore
	}

	/** Antal ej matchade äldre än X dagar (för markering och menybubbla). */
	public static function count_stale( $days = 7 ) {
		global $wpdb;
		$cut = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status IN ('ej_matchad','vantar') AND created_gmt < %s", $cut ) ); // phpcs:ignore
	}

	public static function count_waiting() {
		return self::count( 'vantar' );
	}

	public static function is_stale( $row, $days = 7 ) {
		return in_array( $row->status, array( 'ej_matchad', 'vantar' ), true ) && strtotime( $row->created_gmt . ' UTC' ) < time() - $days * DAY_IN_SECONDS;
	}
}
