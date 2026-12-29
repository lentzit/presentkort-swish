<?php
defined( 'ABSPATH' ) || exit;

/**
 * Skapar PDF och skickar den med wp_mail till kunden och den interna mottagaradressen.
 * PDF:en skrivs till en tillfällig mapp utanför webbroten (get_temp_dir) och raderas direkt efter utskick.
 */
class PKS_Mailer {

	/**
	 * @return array{customer:bool,internal:bool}|WP_Error
	 */
	public static function send( $row, $is_resend = false ) {
		try {
			$pdf = PKS_PDF::render( $row );
		} catch ( Throwable $e ) {
			error_log( 'Presentkort (Swish & PDF): PDF-fel för ' . $row->code . ': ' . $e->getMessage() ); // phpcs:ignore
			return new WP_Error( 'pks_pdf', 'Kunde inte skapa PDF.' );
		}

		$dir = trailingslashit( get_temp_dir() ) . 'pks-' . bin2hex( random_bytes( 8 ) );
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'pks_tmp', 'Kunde inte skapa tillfällig fil.' );
		}
		self::protect_temp_dir( $dir );
		$file = $dir . '/' . PKS_PDF::filename( $row );
		file_put_contents( $file, $pdf ); // phpcs:ignore

		$settings = PKS_Settings::all();
		$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( is_email( $settings['from_email'] ) ) {
			$from_name = '' !== trim( (string) $settings['from_name'] ) ? $settings['from_name'] : PKS_Settings::company_name();
			if ( '' !== $from_name ) {
				$headers[] = sprintf( 'From: %s <%s>', self::header_safe( $from_name ), $settings['from_email'] );
			} else {
				$headers[] = sprintf( 'From: <%s>', $settings['from_email'] );
			}
		}
		$internal = $settings['internal_email'];

		$cust_headers = $headers;
		if ( is_email( $internal ) ) {
			$cust_headers[] = 'Reply-To: ' . $internal;
		}

		$ok_customer = wp_mail( $row->email, self::customer_subject( $row ), self::customer_body( $row ), $cust_headers, array( $file ) );

		$ok_internal = false;
		if ( is_email( $internal ) ) {
			$int_headers   = $headers;
			$int_headers[] = 'Reply-To: ' . $row->email;
			$ok_internal   = wp_mail( $internal, self::internal_subject( $row, $is_resend ), self::internal_body( $row, $ok_customer ), $int_headers, array( $file ) );
		}

		wp_delete_file( $file );
		self::cleanup_temp_dir( $dir );

		if ( ! $ok_customer ) {
			error_log( 'Presentkort (Swish & PDF): wp_mail misslyckades till kund för ' . $row->code ); // phpcs:ignore
		}
		return array( 'customer' => (bool) $ok_customer, 'internal' => (bool) $ok_internal );
	}

	/**
	 * Om WordPress fallback lägger temp under webbroten: spärra kataloglistning och direktåtkomst.
	 */
	private static function protect_temp_dir( $dir ) {
		$real = realpath( $dir );
		$root = realpath( ABSPATH );
		if ( ! $real || ! $root || 0 !== strpos( $real, $root . DIRECTORY_SEPARATOR ) ) {
			return;
		}
		file_put_contents( trailingslashit( $dir ) . 'index.php', "<?php\n// Tyst.\n" ); // phpcs:ignore
		file_put_contents( trailingslashit( $dir ) . '.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
	}

	private static function cleanup_temp_dir( $dir ) {
		foreach ( array( 'index.php', '.htaccess' ) as $extra ) {
			$p = trailingslashit( $dir ) . $extra;
			if ( is_file( $p ) ) {
				wp_delete_file( $p );
			}
		}
		@rmdir( $dir ); // phpcs:ignore
	}

	private static function header_safe( $s ) {
		return trim( preg_replace( '/\s+/', ' ', preg_replace( '/[\r\n<>",;]+/', ' ', (string) $s ) ) );
	}

	public static function customer_subject( $row ) {
		$company = PKS_Settings::company_name();
		if ( '' !== $company ) {
			return 'Ditt presentkort från ' . $company . ' – ' . $row->code;
		}
		return 'Ditt presentkort – ' . $row->code;
	}

	public static function customer_body( $row ) {
		list( $purchase, $valid ) = PKS_PDF::dates( $row );
		$company = PKS_Settings::company_name();
		$footer  = PKS_Settings::footer_line();

		$lines = array(
			'Hej ' . $row->namn . '!',
			'',
			'Tack för ditt köp. Här kommer presentkortet som PDF (bifogad), redo att skriva ut eller skicka vidare.',
			'',
			'Avser: ' . $row->avser,
			'Belopp: ' . PKS_Settings::kr( $row->amount ),
			'Inköpsdatum: ' . PKS_PDF::date_sv( $purchase ),
			'Giltigt t.o.m.: ' . PKS_PDF::date_sv( $valid ),
			'Kod: ' . $row->code,
			'',
			'Uppge koden vid inlösen. ' . PKS_Settings::terms_text(),
			'',
			'Vänliga hälsningar',
		);
		if ( '' !== $company ) {
			$lines[] = $company;
		}
		if ( '' !== $footer ) {
			$lines[] = $footer;
		}
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Aviser butiken om en order som väntar på manuell betalningsbekräftelse.
	 * Ingen PDF och ingen giltig kod skickas till kunden.
	 */
	public static function notify_pending( $row ) {
		$settings = PKS_Settings::all();
		$internal = $settings['internal_email'];
		if ( ! is_email( $internal ) ) {
			return false;
		}
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( is_email( $settings['from_email'] ) ) {
			$from_name = '' !== trim( (string) $settings['from_name'] ) ? $settings['from_name'] : PKS_Settings::company_name();
			$headers[] = '' !== $from_name
				? sprintf( 'From: %s <%s>', self::header_safe( $from_name ), $settings['from_email'] )
				: sprintf( 'From: <%s>', $settings['from_email'] );
		}
		$headers[] = 'Reply-To: ' . $row->email;
		$subject   = 'Väntar på bekräftelse: ' . $row->code . ' – ' . PKS_Settings::kr( $row->amount );
		$body      = implode(
			"\n",
			array(
				'En kund har klickat "Jag har betalat". Presentkortet är inte skickat och koden gäller inte förrän du bekräftar betalningen.',
				'',
				'Belopp: ' . PKS_Settings::kr( $row->amount ),
				'Kod / Swish-meddelande: ' . $row->code,
				'Avser: ' . $row->avser,
				'Namn: ' . $row->namn,
				'E-post: ' . $row->email,
				'Telefon: ' . ( '' !== $row->phone ? $row->phone : '–' ),
				'Beställt: ' . $row->created,
				'',
				'Kontrollera att Swish-betalningen har kommit in med rätt belopp och meddelande, och klicka sedan "Markera som betald":',
				admin_url( 'admin.php?page=' . PKS_Admin::SLUG . '&s=' . rawurlencode( $row->code ) ),
				'',
			)
		);
		return (bool) wp_mail( $internal, $subject, $body, $headers );
	}

	public static function internal_subject( $row, $is_resend ) {
		return ( $is_resend ? 'Skickat igen: ' : 'Nytt presentkort: ' ) . $row->code . ' – ' . PKS_Settings::kr( $row->amount );
	}

	public static function internal_body( $row, $ok_customer ) {
		$lines = array(
			'Ett presentkort har skickats till kunden' . ( $ok_customer ? '.' : ' – men utskicket till kunden MISSLYCKADES. Skicka igen från adminlistan.' ),
			'',
			'Kod (Swish-meddelande): ' . $row->code,
			'Belopp: ' . PKS_Settings::kr( $row->amount ),
			'Avser: ' . $row->avser,
			'Namn: ' . $row->namn,
			'E-post: ' . $row->email,
			'Telefon: ' . ( '' !== $row->phone ? $row->phone : '–' ),
			'Beställt: ' . $row->created,
			'',
			'Status: ' . PKS_DB::status_label( $row->status ),
			'Kontrollera att Swish-betalningen med koden som meddelande och rätt belopp har kommit in, och sätt sedan status "Matchad":',
			admin_url( 'admin.php?page=' . PKS_Admin::SLUG . '&s=' . rawurlencode( $row->code ) ),
		);
		return implode( "\n", $lines ) . "\n";
	}
}
