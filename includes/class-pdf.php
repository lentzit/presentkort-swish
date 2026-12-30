<?php
defined( 'ABSPATH' ) || exit;

/**
 * PDF i A5 liggande på EN sida: vänster panel med konfigurerbar kortrubrik (eller lokal logotyp) + valfri underrubrik,
 * höger panel med presentkortets uppgifter, hälsning, villkor och valfri sidfot.
 * Ren PHP via tFPDF (UTF-8, åäö). Kräver varken Imagick eller GD.
 */
class PKS_PDF {

	const COPPER = array( 122, 92, 60 );   // #7a5c3c
	const VALUE  = array( 95, 70, 48 );    // #5f4630
	const INK    = array( 28, 28, 28 );    // #1c1c1c
	const LINE   = array( 136, 136, 136 ); // #888
	const MUTED  = array( 85, 85, 85 );    // #555
	const TERMS  = array( 102, 102, 102 ); // #666
	const SAND   = array( 210, 195, 180 ); // #d2c3b4
	const CREAM  = array( 247, 244, 240 ); // #f7f4f0

	private static function load_lib() {
		if ( ! class_exists( 'tFPDF' ) ) {
			if ( ! defined( 'FPDF_FONTPATH' ) ) {
				define( 'FPDF_FONTPATH', PKS_DIR . 'lib/tfpdf/font/' );
			}
			require_once PKS_DIR . 'lib/tfpdf/tfpdf.php';
		}
		if ( ! class_exists( 'TTFontFile' ) ) {
			require_once PKS_DIR . 'lib/tfpdf/font/unifont/ttfonts.php';
		}
		if ( ! class_exists( 'PKS_TFPDF' ) ) {
			require_once PKS_DIR . 'includes/class-tfpdf-ext.php';
		}
	}

	/** Datum på svenska: "25 november 2026". */
	public static function date_sv( DateTimeImmutable $d ) {
		$months = array( 1 => 'januari', 'februari', 'mars', 'april', 'maj', 'juni', 'juli', 'augusti', 'september', 'oktober', 'november', 'december' );
		return (int) $d->format( 'j' ) . ' ' . $months[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' );
	}

	/** Inköpsdatum och giltigt t.o.m. (+1 år) från orderns lokala tid. */
	public static function dates( $row ) {
		$tz       = wp_timezone();
		$purchase = new DateTimeImmutable( $row->created, $tz );
		$valid    = $purchase->modify( '+1 year' );
		return array( $purchase, $valid );
	}

	/**
	 * Skapar PDF:en (en sida, A5 liggande) och returnerar den som rå binärsträng.
	 */
	public static function render( $row ) {
		self::load_lib();
		list( $purchase, $valid ) = self::dates( $row );

		$company  = PKS_Settings::company_name();
		$title    = PKS_Settings::card_title();
		$subtitle = PKS_Settings::card_subtitle();
		$logo     = PKS_Settings::local_logo_path();
		$ink      = PKS_Settings::color_rgb( 'color_text' );
		$heading  = PKS_Settings::color_rgb( 'color_heading' );

		$pdf = new PKS_TFPDF( 'L', 'mm', 'A5' ); // 210 x 148 mm.
		$pdf->SetAutoPageBreak( false );
		$pdf->SetMargins( 0, 0, 0 );
		$pdf->SetTitle( 'Presentkort ' . $row->code, true );
		$pdf->SetAuthor( '' !== $company ? $company : 'Presentkort', true );
		$pdf->SetCreator( 'Presentkort (Swish & PDF) – Lentzit AB', true );
		$pdf->AddFont( 'OpenSans', '', 'OpenSans-Regular.ttf', true );
		$pdf->AddFont( 'OpenSans', 'B', 'OpenSans-Semibold.ttf', true );
		$pdf->AddFont( 'OpenSans', 'I', 'OpenSans-Italic.ttf', true );
		$pdf->AddFont( 'MontserratLight', '', 'Montserrat-Light.ttf', true );
		$pdf->AddFont( 'Mono', 'B', 'DejaVuSansMono-Bold.ttf', true );
		$pdf->AddPage();

		$H     = 148;
		$panel = 84; // Vänster panel ca 40 %.
		$cx    = $panel / 2;

		// ---------- Vänster panel: varm bakgrund + ram + logotyp eller typografisk kortrubrik ----------
		$pdf->SetFillColor( ...self::CREAM );
		$pdf->Rect( 0, 0, $panel, $H, 'F' );
		$pdf->SetDrawColor( ...self::SAND );
		$pdf->SetLineWidth( 0.3 );
		$pdf->Rect( 8, 8, $panel - 16, $H - 16, 'S' );

		$has_logo = false;
		if ( '' !== $logo ) {
			$info = @getimagesize( $logo ); // phpcs:ignore
			if ( is_array( $info ) && ! empty( $info[0] ) && ! empty( $info[1] ) ) {
				$max_w = 58;
				$max_h = '' !== $subtitle ? 76 : 92;
				$scale = min( $max_w / $info[0], $max_h / $info[1] );
				$img_w = $info[0] * $scale;
				$img_h = $info[1] * $scale;
				$img_x = $cx - $img_w / 2;
				$img_y = ( $H - $img_h - ( '' !== $subtitle ? 14 : 0 ) ) / 2;
				$pdf->Image( $logo, $img_x, $img_y, $img_w, $img_h );
				$has_logo = true;

				if ( '' !== $subtitle ) {
					$sub_y = $img_y + $img_h + 10;
					$pdf->SetFont( 'OpenSans', '', 8.5 );
					$pdf->SetTextColor( ...self::COPPER );
					$sub_fit = $pdf->fit_line( $subtitle, 60, 8.5, 6.5 );
					$pdf->Text( $cx - $pdf->GetStringWidth( $sub_fit ) / 2, $sub_y, $sub_fit );
				}
			}
		}

		if ( ! $has_logo ) {
			// Typografisk kortrubrik (standard: "PRESENTKORT").
			$max_w   = 62;
			$fit     = $pdf->fit_title( $title, 'MontserratLight', '', $max_w, 46, 18, 10 );
			$lines   = $fit['lines'];
			$lh      = max( $fit['lh'] * 1.15, 6.5 );
			$block_h = count( $lines ) * $lh;
			$extra_h = '' !== $subtitle ? 14 : 0;
			$start_y = ( $H - $block_h - $extra_h ) / 2 + $lh * 0.72;

			$pdf->SetFont( 'MontserratLight', '', $fit['size'] );
			$pdf->SetTextColor( ...$heading );
			$spacing = 1 === count( $lines ) ? min( $fit['size'] * 0.14, 2.2 ) : 0;
			foreach ( $lines as $idx => $line ) {
				$ly = $start_y + $idx * $lh;
				if ( $spacing > 0 && $pdf->spaced_width( $line, $spacing ) <= $max_w ) {
					$pdf->spaced_text_center( $line, $ly, $spacing, $cx );
				} else {
					$pdf->Text( $cx - $pdf->GetStringWidth( $line ) / 2, $ly, $line );
				}
			}

			$rule_y = $start_y + ( count( $lines ) - 1 ) * $lh + 5.5;
			$pdf->SetDrawColor( ...self::COPPER );
			$pdf->SetLineWidth( 0.35 );
			$pdf->Line( $cx - 14, $rule_y, $cx + 14, $rule_y );

			if ( '' !== $subtitle ) {
				$pdf->SetFont( 'OpenSans', '', 8.5 );
				$pdf->SetTextColor( ...self::COPPER );
				$sub_fit = $pdf->fit_block( $subtitle, 'OpenSans', '', 60, 18, 8.5, 6.5 );
				$sy      = $rule_y + 7;
				foreach ( $sub_fit['lines'] as $sline ) {
					$pdf->Text( $cx - $pdf->GetStringWidth( $sline ) / 2, $sy, $sline );
					$sy += $sub_fit['lh'];
				}
			}
		}

		// Diskret företagsnamn längst ner i vänsterpanel om det finns och skiljer sig från rubriken.
		if ( '' !== $company && mb_strtolower( $company, 'UTF-8' ) !== mb_strtolower( $title, 'UTF-8' ) ) {
			$pdf->SetFont( 'OpenSans', '', 7.2 );
			$pdf->SetTextColor( ...self::COPPER );
			$comp_txt = $pdf->fit_line( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $company, 'UTF-8' ) : strtoupper( $company ), 60, 7.2, 5.5 );
			$pdf->Text( $cx - $pdf->GetStringWidth( $comp_txt ) / 2, 134, $comp_txt );
		} elseif ( $has_logo ) {
			$pdf->SetFont( 'OpenSans', '', 7.5 );
			$pdf->SetTextColor( ...self::COPPER );
			$pdf->spaced_text_center( 'PRESENTKORT', 134, 7.5 * 0.35, $cx );
		}

		// Vertikal avdelare mellan panelerna.
		$pdf->SetDrawColor( ...self::SAND );
		$pdf->SetLineWidth( 0.3 );
		$pdf->Line( $panel, 0, $panel, $H );

		// ---------- Höger panel: uppgifter ----------
		$x  = $panel + 12;
		$xr = 210 - 14;
		$pdf->SetFont( 'MontserratLight', '', 17 );
		$pdf->SetTextColor( ...self::COPPER );
		$pdf->spaced_text( 'PRESENTKORT', $x, 21, 17 * 0.2 );

		$rows = array(
			array( 'Avser:', $row->avser, 'text' ),
			array( 'Belopp:', PKS_Settings::kr( $row->amount ), 'text' ),
			array( 'Inköpsdatum:', self::date_sv( $purchase ), 'text' ),
			array( 'Giltigt t.o.m.:', self::date_sv( $valid ), 'text' ),
			array( 'Kod:', $row->code, 'code' ),
		);
		$y  = 34;
		$vx = $x + 27;
		foreach ( $rows as $r ) {
			$pdf->SetFont( 'OpenSans', '', 9.5 );
			$pdf->SetTextColor( ...$ink );
			$pdf->Text( $x, $y, $r[0] );
			if ( 'code' === $r[2] ) {
				$pdf->SetFont( 'Mono', 'B', 12 );
				$pdf->SetTextColor( ...self::VALUE );
				$pdf->spaced_text( $r[1], $vx, $y - 1, 12 * 0.08 );
			} else {
				$pdf->SetFont( 'OpenSans', 'B', 10 );
				$pdf->SetTextColor( ...self::VALUE );
				$pdf->Text( $vx, $y - 1, $pdf->fit_line( $r[1], $xr - $vx, 10, 7 ) );
			}
			$pdf->SetDrawColor( ...self::LINE );
			$pdf->SetLineWidth( 0.25 );
			$pdf->Line( $vx, $y + 1.1, $xr, $y + 1.1 );
			$y += 10.5;
		}

		$pdf->SetFont( 'OpenSans', '', 7.5 );
		$pdf->SetTextColor( ...self::MUTED );
		$pdf->Text( $x, $y - 4, 'Presentkortet är giltigt i 12 månader från inköpsdatum. Uppge koden vid inlösen.' );
		$y += 1.5;

		// Villkor och sidfot har fasta platser längst ner; hälsningen får plats emellan.
		$terms_y  = 118;
		$greeting = trim( (string) $row->greeting );
		if ( '' !== $greeting ) {
			$box_w = $xr - $x;
			$max_h = $terms_y - 4 - $y;
			$fit   = $pdf->fit_block( $greeting, 'OpenSans', 'I', $box_w - 10, $max_h - 11, 10, 7 );
			$box_h = max( 17, 11 + count( $fit['lines'] ) * $fit['lh'] + 1.5 );
			$pdf->SetFillColor( ...self::CREAM );
			$pdf->SetDrawColor( ...self::SAND );
			$pdf->SetLineWidth( 0.3 );
			$pdf->rounded_rect( $x, $y, $box_w, $box_h, 2, 'DF' );
			$pdf->SetFont( 'OpenSans', '', 6.5 );
			$pdf->SetTextColor( ...self::COPPER );
			$pdf->spaced_text( 'HÄLSNING', $x + 5, $y + 6, 6.5 * 0.2 );
			$pdf->SetFont( 'OpenSans', 'I', $fit['size'] );
			$pdf->SetTextColor( 61, 61, 61 );
			$ly = $y + 6 + $fit['lh'] + 1.2;
			foreach ( $fit['lines'] as $line ) {
				$pdf->Text( $x + 5, $ly, $line );
				$ly += $fit['lh'];
			}
			$y += $box_h + 4;
		}

		$pdf->SetFont( 'OpenSans', '', 6.8 );
		$pdf->SetTextColor( ...self::TERMS );
		$pdf->SetXY( $x, max( $y, $terms_y ) );
		$pdf->MultiCell( $xr - $x, 3.3, PKS_Settings::terms_text(), 0, 'L' );

		$foot = PKS_Settings::footer_line();
		if ( '' !== $foot ) {
			$pdf->SetFont( 'OpenSans', '', 7 );
			$pdf->SetTextColor( ...self::COPPER );
			$foot_fit = $pdf->fit_line( $foot, $xr - $x, 7, 5.5 );
			$pdf->Text( $x, 136, $foot_fit );
		}

		return $pdf->Output( 'S' );
	}

	/** Filnamn som kunden ser i mejlet. */
	public static function filename( $row ) {
		return 'Presentkort-' . $row->code . '.pdf';
	}
}
