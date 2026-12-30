<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tillägg till tFPDF: teckenavstånd (letter-spacing), rundade rektanglar och radbrytning.
 */
class PKS_TFPDF extends tFPDF {

	/** Bredd på text med teckenavstånd i pt. */
	public function spaced_width( $txt, $spacing_pt ) {
		$n = (int) preg_match_all( '/./us', (string) $txt );
		return $this->GetStringWidth( $txt ) + max( 0, $n - 1 ) * $spacing_pt / $this->k;
	}

	public function spaced_text( $txt, $x, $y, $spacing_pt ) {
		$this->_out( sprintf( 'BT %.3F Tc ET', $spacing_pt ) );
		$this->Text( $x, $y, $txt );
		$this->_out( 'BT 0 Tc ET' );
	}

	public function spaced_text_center( $txt, $y, $spacing_pt, $cx ) {
		$w = $this->spaced_width( $txt, $spacing_pt );
		$this->spaced_text( $txt, $cx - $w / 2, $y, $spacing_pt );
	}

	/** Delar text i rader som får plats i $w mm. Ord bryts aldrig mitt itu. */
	public function wrap_words( $txt, $w ) {
		$words = preg_split( '/\s+/u', trim( (string) $txt ) );
		$lines = array();
		$cur   = '';
		foreach ( $words as $word ) {
			if ( '' === $word ) {
				continue;
			}
			$try = '' === $cur ? $word : $cur . ' ' . $word;
			if ( '' === $cur || $this->GetStringWidth( $try ) <= $w ) {
				$cur = $try;
			} else {
				$lines[] = $cur;
				$cur     = $word;
			}
		}
		if ( '' !== $cur ) {
			$lines[] = $cur;
		}
		return $lines;
	}

	/**
	 * Kortrubrik som ryms i $w mm utan att bryta inne i ett ord.
	 *
	 * @return array{size:float,lh:float,lines:array}
	 */
	public function fit_title( $txt, $family, $style, $w, $h, $max, $min ) {
		$floor = min( $min, 6 );
		for ( $size = $max; $size >= $floor; $size -= 0.5 ) {
			$this->SetFont( $family, $style, $size );
			$lh    = $size * 0.5;
			$lines = $this->wrap_words( $txt, $w );
			$fits  = count( $lines ) * $lh <= $h;
			foreach ( $lines as $line ) {
				if ( $this->GetStringWidth( $line ) > $w ) {
					$fits = false;
					break;
				}
			}
			if ( $fits ) {
				return array( 'size' => $size, 'lh' => $lh, 'lines' => $lines );
			}
		}
		$this->SetFont( $family, $style, $floor );
		return array(
			'size'  => $floor,
			'lh'    => $floor * 0.5,
			'lines' => $this->wrap_words( $txt, $w ),
		);
	}

	/** Delar text i rader som får plats i $w mm. Mycket långa ord bryts per tecken. */
	public function wrap_lines( $txt, $w ) {
		$words = preg_split( '/\s+/u', trim( (string) $txt ) );
		$lines = array();
		$cur   = '';
		foreach ( $words as $word ) {
			while ( $this->GetStringWidth( $word ) > $w ) {
				$chars = preg_split( '//u', $word, -1, PREG_SPLIT_NO_EMPTY );
				$part  = '';
				foreach ( $chars as $c ) {
					if ( $this->GetStringWidth( $part . $c ) > $w ) {
						break;
					}
					$part .= $c;
				}
				if ( '' === $part && ! empty( $chars ) ) {
					$part = $chars[0];
				}
				if ( '' !== $cur ) {
					$lines[] = $cur;
					$cur     = '';
				}
				$lines[] = $part;
				$word    = implode( '', array_slice( $chars, max( 1, count( preg_split( '//u', $part, -1, PREG_SPLIT_NO_EMPTY ) ) ) ) );
			}
			if ( '' === $word ) {
				continue;
			}
			$try = '' === $cur ? $word : $cur . ' ' . $word;
			if ( '' === $cur || $this->GetStringWidth( $try ) <= $w ) {
				$cur = $try;
			} else {
				$lines[] = $cur;
				$cur     = $word;
			}
		}
		if ( '' !== $cur ) {
			$lines[] = $cur;
		}
		return $lines;
	}

	/** Kortar en rad med "…" tills den får plats i $w mm. */
	public function ellipsize( $txt, $w ) {
		if ( $this->GetStringWidth( $txt ) <= $w ) {
			return $txt;
		}
		$chars = preg_split( '//u', rtrim( $txt ), -1, PREG_SPLIT_NO_EMPTY );
		while ( $chars && $this->GetStringWidth( rtrim( implode( '', $chars ) ) . '…' ) > $w ) {
			array_pop( $chars );
		}
		return rtrim( implode( '', $chars ) ) . '…';
	}

	/** En rad: krymper teckenstorleken ner till $min och kortar sedan med "…". Lämnar fonten satt. */
	public function fit_line( $txt, $w, $max, $min ) {
		$size = $max;
		$this->SetFontSize( $size );
		while ( $size > $min && $this->GetStringWidth( $txt ) > $w ) {
			$size -= 0.5;
			$this->SetFontSize( $size );
		}
		return $this->ellipsize( $txt, $w );
	}

	/**
	 * Textblock som måste rymmas i $w x $h mm: provar storlek $max ner till $min, kortar sista raden med "…".
	 *
	 * @return array{size:float,lh:float,lines:array}
	 */
	public function fit_block( $txt, $family, $style, $w, $h, $max, $min ) {
		for ( $size = $max; $size >= $min; $size -= 0.5 ) {
			$this->SetFont( $family, $style, $size );
			$lh    = $size * 0.5;
			$lines = $this->wrap_lines( $txt, $w );
			if ( count( $lines ) * $lh <= $h ) {
				return array( 'size' => $size, 'lh' => $lh, 'lines' => $lines );
			}
		}
		$this->SetFont( $family, $style, $min );
		$lh    = $min * 0.5;
		$max_n = max( 1, (int) floor( $h / $lh ) );
		$lines = $this->wrap_lines( $txt, $w );
		$keep  = array_slice( $lines, 0, $max_n );
		$keep[ $max_n - 1 ] = $this->ellipsize( $keep[ $max_n - 1 ] . ' ' . implode( ' ', array_slice( $lines, $max_n ) ), $w );
		return array( 'size' => $min, 'lh' => $lh, 'lines' => $keep );
	}

	public function rounded_rect( $x, $y, $w, $h, $r, $style = '' ) {
		$k  = $this->k;
		$hp = $this->h;
		$op = ( 'F' === $style ) ? 'f' : ( ( 'FD' === $style || 'DF' === $style ) ? 'B' : 'S' );
		$my = 4 / 3 * ( M_SQRT2 - 1 );
		$this->_out( sprintf( '%.2F %.2F m', ( $x + $r ) * $k, ( $hp - $y ) * $k ) );
		$xc = $x + $w - $r;
		$yc = $y + $r;
		$this->_out( sprintf( '%.2F %.2F l', $xc * $k, ( $hp - $y ) * $k ) );
		$this->arc( $xc + $r * $my, $yc - $r, $xc + $r, $yc - $r * $my, $xc + $r, $yc );
		$xc = $x + $w - $r;
		$yc = $y + $h - $r;
		$this->_out( sprintf( '%.2F %.2F l', ( $x + $w ) * $k, ( $hp - $yc ) * $k ) );
		$this->arc( $xc + $r, $yc + $r * $my, $xc + $r * $my, $yc + $r, $xc, $yc + $r );
		$xc = $x + $r;
		$yc = $y + $h - $r;
		$this->_out( sprintf( '%.2F %.2F l', $xc * $k, ( $hp - ( $y + $h ) ) * $k ) );
		$this->arc( $xc - $r * $my, $yc + $r, $xc - $r, $yc + $r * $my, $xc - $r, $yc );
		$xc = $x + $r;
		$yc = $y + $r;
		$this->_out( sprintf( '%.2F %.2F l', $x * $k, ( $hp - $yc ) * $k ) );
		$this->arc( $xc - $r, $yc - $r * $my, $xc - $r * $my, $yc - $r, $xc, $yc - $r );
		$this->_out( $op );
	}

	private function arc( $x1, $y1, $x2, $y2, $x3, $y3 ) {
		$h = $this->h;
		$this->_out( sprintf( '%.2F %.2F %.2F %.2F %.2F %.2F c', $x1 * $this->k, ( $h - $y1 ) * $this->k, $x2 * $this->k, ( $h - $y2 ) * $this->k, $x3 * $this->k, ( $h - $y3 ) * $this->k ) );
	}
}
