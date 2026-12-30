<?php
defined( 'ABSPATH' ) || exit;

/**
 * WP-admin: lista med filter/sök, statusknappar, radera (bara ej_matchad), skicka igen,
 * anteckning, CSV-export och inställningar (inkl. kortrubrik, underrubrik och logotyp).
 * Allt kräver manage_options + nonce.
 */
class PKS_Admin {

	const CAP  = 'manage_options';
	const SLUG = 'presentkort-swish';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_pks_status', array( __CLASS__, 'handle_status' ) );
		add_action( 'admin_post_pks_mark_paid', array( __CLASS__, 'handle_mark_paid' ) );
		add_action( 'admin_post_pks_reject', array( __CLASS__, 'handle_reject' ) );
		add_action( 'admin_post_pks_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_pks_resend', array( __CLASS__, 'handle_resend' ) );
		add_action( 'admin_post_pks_note', array( __CLASS__, 'handle_note' ) );
		add_action( 'admin_post_pks_csv', array( __CLASS__, 'handle_csv' ) );
		add_action( 'admin_post_pks_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		$waiting = PKS_DB::count_waiting();
		$stale   = PKS_DB::count_stale();
		$badge   = $waiting ? $waiting : $stale;
		$title   = 'Presentkort' . ( $badge ? ' <span class="awaiting-mod count-' . (int) $badge . '"><span class="pending-count">' . (int) $badge . '</span></span>' : '' );
		add_menu_page( 'Presentkort', $title, self::CAP, self::SLUG, array( __CLASS__, 'page_list' ), 'dashicons-tickets-alt', 58 );
		add_submenu_page( self::SLUG, 'Presentkort', 'Alla presentkort', self::CAP, self::SLUG, array( __CLASS__, 'page_list' ) );
		add_submenu_page( self::SLUG, 'Inställningar – Presentkort', 'Inställningar', self::CAP, self::SLUG . '-installningar', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		wp_register_style( 'pks-admin', false, array(), PKS_VERSION );
		wp_enqueue_style( 'pks-admin' );
		wp_add_inline_style(
			'pks-admin',
			'.pks-admin .code{font-family:ui-monospace,Menlo,Consolas,monospace;font-weight:600;letter-spacing:.04em;white-space:nowrap}
.pks-admin .st{display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;font-weight:600;white-space:nowrap}
.pks-admin .st-ej_matchad{background:#fcf0e3;color:#8a4b08}.pks-admin .st-vantar{background:#e7f0fa;color:#0a4b78}.pks-admin .st-matchad{background:#e6f4ea;color:#1e6b34}.pks-admin .st-anvand{background:#eceff1;color:#3c434a}.pks-admin .st-avvisad{background:#fdecea;color:#8a1c13}
.pks-admin tr.stale td{background:#fff4f4}.pks-admin .stale-badge{display:inline-block;margin-top:3px;background:#b32d2e;color:#fff;border-radius:3px;padding:1px 6px;font-size:11px}
.pks-admin td form{display:inline-block;margin:0 4px 4px 0}.pks-admin .button.button-link-delete{color:#b32d2e;border-color:#dba9a9}.pks-admin .button.button-link-delete:hover{color:#fff;background:#b32d2e;border-color:#b32d2e}.pks-admin .note-form input[type=text]{width:100%;min-width:140px}
.pks-admin .mail-no{color:#b32d2e;font-weight:600}.pks-admin td{vertical-align:top}.pks-admin td:nth-child(1),.pks-admin td:nth-child(2),.pks-admin td:nth-child(5){white-space:nowrap}.pks-admin .subsubsub{float:none;margin:8px 0}
.pks-admin .pks-logo-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.pks-admin .pks-logo-preview{margin-top:8px}.pks-admin .pks-logo-preview img{max-height:64px;max-width:220px;border:1px solid #dcdcde;padding:4px;background:#fff}'
		);

		if ( false !== strpos( (string) $hook, self::SLUG . '-installningar' ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_style(
				'pks-admin',
				'.pks-admin .pks-color-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.pks-admin .pks-contrast{margin:8px 0 0}.pks-admin .pks-contrast-warn{color:#8a4b08;font-weight:600}.pks-admin .pks-contrast-ok{color:#1e6b34}'
			);
			wp_add_inline_script(
				'wp-color-picker',
				self::contrast_script()
			);
		}

		if ( false !== strpos( (string) $hook, self::SLUG . '-installningar' ) && function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
			wp_register_script( 'pks-admin-media', false, array( 'jquery' ), PKS_VERSION, true );
			wp_enqueue_script( 'pks-admin-media' );
			wp_add_inline_script(
				'pks-admin-media',
				"(function($){
  $(function(){
    var frame;
    $('#pks-pick-logo').on('click', function(e){
      e.preventDefault();
      if(frame){ frame.open(); return; }
      frame = wp.media({ title: 'Välj logotyp (PNG eller JPEG)', button: { text: 'Använd som logotyp' }, library: { type: ['image/png','image/jpeg'] }, multiple: false });
      frame.on('select', function(){
        var att = frame.state().get('selection').first().toJSON();
        if(att && att.url){
          $('#logo_url').val(att.url);
          $('#pks-logo-preview').html('<img src=\"' + $('<div>').text(att.url).html() + '\" alt=\"\">');
        }
      });
      frame.open();
    });
    $('#pks-clear-logo').on('click', function(e){
      e.preventDefault();
      $('#logo_url').val('');
      $('#pks-logo-preview').empty();
    });
  });
})(jQuery);"
			);
		}
	}

	/** Live kontrastkontroll i inställningarna. Varnar bara, blockerar inte sparning. */
	private static function contrast_script() {
		return <<<'JS'
(function($){
  function channel(c){ c=c/255; return c<=0.03928 ? c/12.92 : Math.pow((c+0.055)/1.055, 2.4); }
  function luminance(hex){
    hex = String(hex||'').replace('#','');
    if(hex.length===3){ hex = hex[0]+hex[0]+hex[1]+hex[1]+hex[2]+hex[2]; }
    if(!/^[0-9a-fA-F]{6}$/.test(hex)) return null;
    var r=parseInt(hex.slice(0,2),16), g=parseInt(hex.slice(2,4),16), b=parseInt(hex.slice(4,6),16);
    return 0.2126*channel(r)+0.7152*channel(g)+0.0722*channel(b);
  }
  function ratio(a,b){
    var l1=luminance(a), l2=luminance(b);
    if(l1===null || l2===null) return null;
    var hi=Math.max(l1,l2), lo=Math.min(l1,l2);
    return (hi+0.05)/(lo+0.05);
  }
  function paint(id, text, warn){
    var el=document.getElementById(id);
    if(!el) return;
    el.textContent=text;
    el.className='pks-contrast '+(warn?'pks-contrast-warn':'pks-contrast-ok');
  }
  function current(id){
    var input=document.getElementById(id);
    return input ? input.value : '';
  }
  function update(){
    var bg='#f7f4f0';
    var text=ratio(current('color_text'), bg);
    var heading=ratio(current('color_heading'), bg);
    var dot=ratio('#ffffff', current('color_accent'));
    var button=ratio(current('color_button_text'), current('color_button'));
    if(text!==null){
      paint('pks-contrast-text', 'Text mot sidbakgrund: '+text.toFixed(2)+':1.'+(text<4.5?' Varning: kontrasten är under 4,5:1.':' Kontrasten uppfyller 4,5:1.'), text<4.5);
    }
    if(heading!==null){
      var headingWarn = heading<4.5;
      var headingMsg = 'Rubrik mot sidbakgrund: '+heading.toFixed(2)+':1.';
      if(heading<3){ headingMsg += ' Varning: kontrasten är under 3:1 även för stora rubriker.'; }
      else if(heading<4.5){ headingMsg += ' Varning: kontrasten är under 4,5:1. Stora rubriker som Presentkort kräver minst 3:1.'; }
      else { headingMsg += ' Kontrasten uppfyller 4,5:1.'; }
      paint('pks-contrast-heading', headingMsg, headingWarn);
    }
    if(dot!==null){
      paint('pks-contrast-accent', 'Siffra mot punktfärg: '+dot.toFixed(2)+':1.'+(dot<4.5?' Varning: kontrasten är under 4,5:1.':' Kontrasten uppfyller 4,5:1.'), dot<4.5);
    }
    if(button!==null){
      paint('pks-contrast-button', 'Knapptext mot knappfärg: '+button.toFixed(2)+':1.'+(button<4.5?' Varning: kontrasten är under 4,5:1.':' Kontrasten uppfyller 4,5:1.'), button<4.5);
    }
  }
  $(function(){
    $('.pks-color').wpColorPicker({
      change: function(){ setTimeout(update, 0); },
      clear: function(){ setTimeout(update, 0); }
    });
    $('.pks-reset-color').on('click', function(e){
      e.preventDefault();
      var id=$(this).data('target');
      var def=$(this).data('default');
      $('#'+id).wpColorPicker('color', def);
      update();
    });
    $('.pks-color').on('change input', update);
    update();
  });
})(jQuery);
JS;
	}

	private static function guard( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Du har inte behörighet.', 403 );
		}
		check_admin_referer( $action );
	}

	private static function back( $args = array() ) {
		$keep = array();
		foreach ( array( 'status', 's', 'paged' ) as $k ) {
			if ( isset( $_POST[ 'r_' . $k ] ) && '' !== $_POST[ 'r_' . $k ] ) { // phpcs:ignore
				$keep[ $k ] = sanitize_text_field( wp_unslash( $_POST[ 'r_' . $k ] ) ); // phpcs:ignore
			}
		}
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => self::SLUG ), $keep, $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_status() {
		self::guard( 'pks_status' );
		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$status = isset( $_POST['new_status'] ) ? sanitize_key( wp_unslash( $_POST['new_status'] ) ) : '';
		$res    = PKS_DB::set_status( $id, $status );
		self::back( is_wp_error( $res ) ? array( 'pks_err' => 'status' ) : array( 'pks_msg' => 'status' ) );
	}

	public static function handle_delete() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Du har inte behörighet.', 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_admin_referer( 'pks_delete_' . $id );
		$res = PKS_DB::delete_unmatched( $id );
		if ( is_wp_error( $res ) ) {
			self::back( array( 'pks_err' => 'delete' ) );
		}
		self::delete_leftover_pdf( $res->code );
		self::back( array( 'pks_msg' => 'deleted', 'pks_code' => $res->code ) );
	}

	/** Tar bort ev. kvarvarande tillfällig PDF under get_temp_dir() (pks-…). */
	private static function delete_leftover_pdf( $code ) {
		if ( ! PKS_DB::is_code_format( $code ) ) {
			return;
		}
		$name = PKS_PDF::filename( (object) array( 'code' => $code ) );
		foreach ( glob( trailingslashit( get_temp_dir() ) . 'pks-*/' . $name ) ?: array() as $file ) {
			if ( ! is_file( $file ) ) {
				continue;
			}
			wp_delete_file( $file );
			$dir = dirname( $file );
			if ( is_dir( $dir ) ) {
				foreach ( array( 'index.php', '.htaccess' ) as $extra ) {
					$p = trailingslashit( $dir ) . $extra;
					if ( is_file( $p ) ) {
						wp_delete_file( $p );
					}
				}
				@rmdir( $dir ); // phpcs:ignore
			}
		}
	}

	public static function handle_mark_paid() {
		self::guard( 'pks_mark_paid' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$row = PKS_DB::get( $id );
		if ( ! $row ) {
			self::back( array( 'pks_err' => 'missing' ) );
		}
		$already_sent = (int) $row->mail_sent;
		$res          = PKS_DB::mark_paid( $id );
		if ( is_wp_error( $res ) ) {
			self::back( array( 'pks_err' => 'paid' ) );
		}
		$row = PKS_DB::get( $id );
		if ( $already_sent ) {
			self::back( array( 'pks_msg' => 'paid_already' ) );
		}
		if ( ! PKS_DB::claim_send( $row->id ) ) {
			$fresh = PKS_DB::get( $row->id );
			if ( $fresh && (int) $fresh->mail_sent ) {
				self::back( array( 'pks_msg' => 'paid_already' ) );
			}
			self::back( array( 'pks_err' => 'mail' ) );
		}
		$send = PKS_Mailer::send( $row );
		$ok   = ! is_wp_error( $send ) && $send['customer'];
		PKS_DB::finish_send( $row->id, $ok );
		self::back( $ok ? array( 'pks_msg' => 'paid' ) : array( 'pks_err' => 'mail' ) );
	}

	public static function handle_reject() {
		self::guard( 'pks_reject' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$res = PKS_DB::reject( $id );
		self::back( is_wp_error( $res ) ? array( 'pks_err' => 'reject' ) : array( 'pks_msg' => 'rejected' ) );
	}

	public static function handle_resend() {
		self::guard( 'pks_resend' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$row = PKS_DB::get( $id );
		if ( ! $row ) {
			self::back( array( 'pks_err' => 'missing' ) );
		}
		if ( ! (int) $row->mail_sent && ! in_array( $row->status, array( 'matchad', 'anvand' ), true ) ) {
			self::back( array( 'pks_err' => 'unpaid' ) );
		}
		$res = PKS_Mailer::send( $row, true );
		if ( ! is_wp_error( $res ) && $res['customer'] ) {
			PKS_DB::mark_resent( $id );
			self::back( array( 'pks_msg' => 'resent' ) );
		}
		self::back( array( 'pks_err' => 'mail' ) );
	}

	public static function handle_note() {
		self::guard( 'pks_note' );
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$note = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
		PKS_DB::set_note( $id, function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 500 ) : substr( $note, 0, 500 ) );
		self::back( array( 'pks_msg' => 'note' ) );
	}

	/** Skyddar mot skadliga formler i Excel (CSV). */
	private static function csv_cell( $v ) {
		$v = (string) $v;
		if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$v = "'" . $v;
		}
		return $v;
	}

	public static function handle_csv() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Du har inte behörighet.', 403 );
		}
		check_admin_referer( 'pks_csv' );
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$rows   = PKS_DB::query( $status, $search, 0 );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="presentkort-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM så att Excel visar åäö rätt.
		$sep = ';';
		fputcsv( $out, array( 'Kod', 'Belopp', 'E-post', 'Namn', 'Avser', 'Telefon', 'Datum', 'Status', 'Klickat betalat', 'Mejl skickat', 'Anteckning' ), $sep );
		foreach ( $rows as $r ) {
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'csv_cell' ),
					array( $r->code, $r->amount, $r->email, $r->namn, $r->avser, $r->phone, $r->created, PKS_DB::status_label( $r->status ), (string) $r->paid_click_at, $r->mail_sent ? 'ja' : 'nej', $r->note )
				),
				$sep
			);
		}
		fclose( $out ); // phpcs:ignore
		exit;
	}

	public static function handle_settings() {
		self::guard( 'pks_settings' );
		$in  = wp_unslash( $_POST ); // phpcs:ignore
		$new = PKS_Settings::all();

		$card_title           = sanitize_text_field( isset( $in['card_title'] ) ? (string) $in['card_title'] : '' );
		$new['card_title']    = '' !== $card_title ? $card_title : 'PRESENTKORT';
		$new['card_subtitle'] = sanitize_text_field( isset( $in['card_subtitle'] ) ? (string) $in['card_subtitle'] : '' );
		$logo_raw             = trim( isset( $in['logo_url'] ) ? (string) $in['logo_url'] : '' );
		$new['logo_url']      = '' === $logo_raw ? '' : esc_url_raw( $logo_raw, array( 'http', 'https' ) );

		$new['company_name']  = sanitize_text_field( isset( $in['company_name'] ) ? (string) $in['company_name'] : '' );
		$num                  = preg_replace( '/\D/', '', isset( $in['swish_number'] ) ? (string) $in['swish_number'] : '' );
		if ( '' === $num || ( strlen( $num ) >= 8 && strlen( $num ) <= 12 ) ) {
			$new['swish_number'] = $num;
		}
		$prefix               = strtoupper( preg_replace( '/[^A-Za-z]/', '', isset( $in['code_prefix'] ) ? (string) $in['code_prefix'] : '' ) );
		$prefix               = substr( $prefix, 0, 6 );
		$new['code_prefix']   = strlen( $prefix ) >= 2 ? $prefix : 'PK';

		$new['amounts']       = sanitize_text_field( isset( $in['amounts'] ) ? (string) $in['amounts'] : '500, 750, 1000' );
		$min_amount           = isset( $in['min_amount'] ) ? absint( $in['min_amount'] ) : 200;
		$max_amount           = isset( $in['max_amount'] ) ? absint( $in['max_amount'] ) : 5000;
		$new['min_amount']    = max( 1, $min_amount );
		$new['max_amount']    = max( $new['min_amount'], $max_amount );

		$new['default_avser'] = sanitize_text_field( isset( $in['default_avser'] ) ? (string) $in['default_avser'] : '' );
		$new['lead_text']     = sanitize_textarea_field( isset( $in['lead_text'] ) ? (string) $in['lead_text'] : '' );
		$new['terms_text']    = sanitize_textarea_field( isset( $in['terms_text'] ) ? (string) $in['terms_text'] : '' );
		$new['footer_line']   = sanitize_text_field( isset( $in['footer_line'] ) ? (string) $in['footer_line'] : '' );
		$new['contact_info']  = sanitize_text_field( isset( $in['contact_info'] ) ? (string) $in['contact_info'] : '' );

		foreach ( array( 'internal_email', 'from_email' ) as $k ) {
			$raw = trim( isset( $in[ $k ] ) ? (string) $in[ $k ] : '' );
			if ( '' === $raw ) {
				$new[ $k ] = '';
			} else {
				$v = sanitize_email( $raw );
				if ( is_email( $v ) ) {
					$new[ $k ] = $v;
				}
			}
		}
		$new['from_name']           = sanitize_text_field( isset( $in['from_name'] ) ? (string) $in['from_name'] : '' );
		$privacy_raw                = trim( isset( $in['privacy_url'] ) ? (string) $in['privacy_url'] : '' );
		$new['privacy_url']         = '' === $privacy_raw ? '' : esc_url_raw( $privacy_raw, array( 'http', 'https' ) );
		$new['delete_on_uninstall'] = empty( $in['delete_on_uninstall'] ) ? 0 : 1;
		$mode                       = isset( $in['delivery_mode'] ) ? sanitize_key( (string) $in['delivery_mode'] ) : 'manual';
		$new['delivery_mode']       = 'direct' === $mode ? 'direct' : 'manual';
		foreach ( PKS_Settings::color_defaults() as $color_key => $color_default ) {
			$hex               = sanitize_hex_color( isset( $in[ $color_key ] ) ? (string) $in[ $color_key ] : '' );
			$new[ $color_key ] = $hex ? $hex : $color_default;
		}

		update_option( PKS_Settings::OPTION, $new, false );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-installningar&pks_msg=saved' ) );
		exit;
	}

	public static function page_list() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		include PKS_DIR . 'includes/view-admin-list.php';
	}

	public static function page_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$s = PKS_Settings::all();
		?>
<div class="wrap pks-admin">
  <h1>Presentkort – inställningar</h1>
  <?php if ( isset( $_GET['pks_msg'] ) ) : // phpcs:ignore ?>
  <div class="notice notice-success is-dismissible"><p>Inställningarna är sparade.</p></div>
  <?php endif; ?>
  <?php if ( '' === PKS_Settings::swish_digits() ) : ?>
  <div class="notice notice-warning"><p><strong>Swishnummer saknas.</strong> Fyll i ditt företags Swishnummer nedan innan du publicerar kortkoden <code>[presentkort_swish]</code>.</p></div>
  <?php endif; ?>

  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="pks_settings">
    <?php wp_nonce_field( 'pks_settings' ); ?>

    <h2>Utseende</h2>
    <table class="form-table" role="presentation">
      <?php
      $color_fields = array(
      	'color_text'    => array( 'Textfärg', 'Brödtext på köpsidan och i köpdialogen.', 'pks-contrast-text' ),
      	'color_heading' => array( 'Rubrikfärg', 'Rubriker som Presentkort, Betala med Swish och Välj belopp.', 'pks-contrast-heading' ),
      	'color_accent'      => array( 'Punktfärg', 'Numrerade stegcirklar (1, 2, 3) och andra punktmarkörer.', 'pks-contrast-accent' ),
      	'color_button'      => array( 'Knappfärg', 'Primära knappar, konturknappar och vald beloppsram. Hover blir en mörkare nyans.', '' ),
      	'color_button_text' => array( 'Knappens textfärg', 'Text på primära knappar.', 'pks-contrast-button' ),
      );
      $color_defaults = PKS_Settings::color_defaults();
      foreach ( $color_fields as $color_key => $color_meta ) :
      	$color_value = PKS_Settings::color( $color_key );
      	?>
      <tr>
        <th scope="row"><label for="<?php echo esc_attr( $color_key ); ?>"><?php echo esc_html( $color_meta[0] ); ?></label></th>
        <td>
          <div class="pks-color-row">
            <input type="text" class="pks-color" name="<?php echo esc_attr( $color_key ); ?>" id="<?php echo esc_attr( $color_key ); ?>" value="<?php echo esc_attr( $color_value ); ?>" data-default-color="<?php echo esc_attr( $color_defaults[ $color_key ] ); ?>">
            <button type="button" class="button pks-reset-color" data-target="<?php echo esc_attr( $color_key ); ?>" data-default="<?php echo esc_attr( $color_defaults[ $color_key ] ); ?>">Återställ standard</button>
          </div>
          <p class="description"><?php echo esc_html( $color_meta[1] ); ?> Standard: <code><?php echo esc_html( $color_defaults[ $color_key ] ); ?></code>.</p>
          <?php if ( '' !== $color_meta[2] ) : ?>
          <p class="pks-contrast" id="<?php echo esc_attr( $color_meta[2] ); ?>" aria-live="polite"></p>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>

    <h2>Utseende på kortet och i PDF:en</h2>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row"><label for="card_title">Kortrubrik (stor text på kortet)</label></th>
        <td>
          <input name="card_title" id="card_title" class="regular-text" value="<?php echo esc_attr( $s['card_title'] ); ?>" placeholder="PRESENTKORT">
          <p class="description">Visas stort på presentkortets framsida och i PDF:en när ingen egen logotyp är vald. Standard: <code>PRESENTKORT</code>.</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="card_subtitle">Underrubrik på kortet (valfritt)</label></th>
        <td>
          <input name="card_subtitle" id="card_subtitle" class="regular-text" value="<?php echo esc_attr( $s['card_subtitle'] ); ?>" placeholder="t.ex. slogan eller bransch">
          <p class="description">Visas under rubriken eller logotypen. Lämna tomt om ingen underrubrik ska visas.</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="logo_url">Egen logotyp (valfritt)</label></th>
        <td>
          <div class="pks-logo-row">
            <input type="url" name="logo_url" id="logo_url" class="regular-text" value="<?php echo esc_attr( $s['logo_url'] ); ?>" placeholder="https://din-sida.se/wp-content/uploads/logo.png">
            <button type="button" class="button" id="pks-pick-logo">Välj från mediabiblioteket</button>
            <button type="button" class="button" id="pks-clear-logo">Rensa</button>
          </div>
          <div class="pks-logo-preview" id="pks-logo-preview">
            <?php if ( '' !== PKS_Settings::logo_url() ) : ?>
              <img src="<?php echo esc_url( PKS_Settings::logo_url() ); ?>" alt="">
            <?php endif; ?>
          </div>
          <p class="description">PNG eller JPEG från ditt eget mediabibliotek (<code>wp-content/uploads</code>). Om fältet är tomt ritas kortrubriken snyggt typografiskt i stället.</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="footer_line">Sidfot på kort &amp; PDF (valfritt)</label></th>
        <td>
          <input name="footer_line" id="footer_line" class="regular-text" value="<?php echo esc_attr( $s['footer_line'] ); ?>" placeholder="t.ex. Exempelgatan 1 · 010-000 00 00 · din-sida.se">
          <p class="description">Visas längst ner på kortet, i PDF:en och i e-postsignaturen. Lämna tomt för att dölja.</p>
        </td>
      </tr>
    </table>

    <h2>Leveranssätt</h2>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row">När presentkortet skickas</th>
        <td>
          <fieldset>
            <legend class="screen-reader-text">Leveranssätt</legend>
            <label>
              <input type="radio" name="delivery_mode" value="manual" <?php checked( 'manual', PKS_Settings::delivery_mode() ); ?>>
              <strong>Manuell bekräftelse</strong> (standard)
            </label>
            <p class="description">När kunden klickar ”Jag har betalat” markeras ordern som <em>Väntar på bekräftelse</em>. Ingen PDF och inget giltigt presentkort skickas förrän du klickar <em>Markera som betald</em> i adminlistan. Befintliga installationer från 1.0.0 får det här läget tills du själv väljer något annat.</p>
            <label>
              <input type="radio" name="delivery_mode" value="direct" <?php checked( 'direct', PKS_Settings::delivery_mode() ); ?>>
              <strong>Direkt leverans</strong>
            </label>
            <p class="description">Som tidigare: PDF:en skickas när kunden klickar ”Jag har betalat”. Koden gäller ändå inte vid inlösen förrän du har markerat ordern som <em>Matchad</em>.</p>
          </fieldset>
        </td>
      </tr>
    </table>

    <h2>Företag &amp; Swish</h2>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row"><label for="company_name">Företagsnamn</label></th>
        <td>
          <input name="company_name" id="company_name" class="regular-text" value="<?php echo esc_attr( $s['company_name'] ); ?>">
          <p class="description">Används i e-postmeddelanden och PDF-metadata (förifylls med webbplatsens namn).</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="swish_number">Swishnummer</label></th>
        <td>
          <input name="swish_number" id="swish_number" class="regular-text" value="<?php echo esc_attr( $s['swish_number'] ); ?>" placeholder="123 456 7890">
          <?php if ( '' !== PKS_Settings::swish_display() ) : ?>
          <p class="description">Visas för kunden som <strong><?php echo esc_html( PKS_Settings::swish_display() ); ?></strong>.</p>
          <?php else : ?>
          <p class="description">Ange ditt företags 10-siffriga Swishnummer (t.ex. 123 456 7890).</p>
          <?php endif; ?>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="code_prefix">Kodprefix</label></th>
        <td>
          <input name="code_prefix" id="code_prefix" class="small-text" maxlength="6" value="<?php echo esc_attr( $s['code_prefix'] ); ?>" placeholder="PK">
          <p class="description">2–6 bokstäver (A–Z). Exempel på kod: <code><?php echo esc_html( PKS_Settings::code_prefix() ); ?>-ABCD-2345</code>.</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="contact_info">Kontaktuppgift vid fel (valfritt)</label></th>
        <td>
          <input name="contact_info" id="contact_info" class="regular-text" value="<?php echo esc_attr( $s['contact_info'] ); ?>" placeholder="t.ex. hej@din-sida.se eller 010-000 00 00">
          <p class="description">Visas om e-postutskick misslyckas eller om besökaren saknar JavaScript.</p>
        </td>
      </tr>
    </table>

    <h2>Belopp &amp; texter</h2>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row"><label for="amounts">Fasta belopp (kr)</label></th>
        <td>
          <input name="amounts" id="amounts" class="regular-text" value="<?php echo esc_attr( $s['amounts'] ); ?>" placeholder="500, 750, 1000">
          <p class="description">Kommaseparerade belopp som visas som snabbvalsknappar.</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="min_amount">Minsta / högsta belopp (kr)</label></th>
        <td>
          <input type="number" name="min_amount" id="min_amount" class="small-text" min="1" value="<?php echo (int) $s['min_amount']; ?>"> –
          <input type="number" name="max_amount" id="max_amount" class="small-text" min="1" value="<?php echo (int) $s['max_amount']; ?>"> kr
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="default_avser">Exempeltext för "Avser"</label></th>
        <td>
          <input name="default_avser" id="default_avser" class="regular-text" value="<?php echo esc_attr( $s['default_avser'] ); ?>">
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="lead_text">Introduktionstext på sidan</label></th>
        <td>
          <textarea name="lead_text" id="lead_text" rows="3" class="large-text"><?php echo esc_textarea( $s['lead_text'] ); ?></textarea>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="terms_text">Villkorstext</label></th>
        <td>
          <textarea name="terms_text" id="terms_text" rows="3" class="large-text"><?php echo esc_textarea( $s['terms_text'] ); ?></textarea>
          <p class="description">Visas på presentkortssidan, i PDF:en och i kundmejlet.</p>
        </td>
      </tr>
    </table>

    <h2>E-post &amp; integritet</h2>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row"><label for="internal_email">Intern mottagare (kopia)</label></th>
        <td>
          <input type="email" name="internal_email" id="internal_email" class="regular-text" value="<?php echo esc_attr( $s['internal_email'] ); ?>">
          <p class="description">Får en kopia av varje presentkort (PDF bifogad).</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="from_email">Avsändaradress</label></th>
        <td><input type="email" name="from_email" id="from_email" class="regular-text" value="<?php echo esc_attr( $s['from_email'] ); ?>"></td>
      </tr>
      <tr>
        <th scope="row"><label for="from_name">Avsändarnamn</label></th>
        <td><input name="from_name" id="from_name" class="regular-text" value="<?php echo esc_attr( $s['from_name'] ); ?>"></td>
      </tr>
      <tr>
        <th scope="row"><label for="privacy_url">Länk till integritetspolicy</label></th>
        <td>
          <input type="url" name="privacy_url" id="privacy_url" class="regular-text" value="<?php echo esc_attr( $s['privacy_url'] ); ?>">
          <p class="description">Tomt = sidan som är vald under Inställningar › Integritet (visas inte alls om ingen finns).</p>
        </td>
      </tr>
      <tr>
        <th scope="row">Avinstallation</th>
        <td>
          <label><input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( 1, (int) $s['delete_on_uninstall'] ); ?>> Radera alla presentkort och inställningar när tillägget raderas</label>
          <p class="description">Lämna urkryssad så finns koderna kvar även om tillägget tas bort.</p>
        </td>
      </tr>
    </table>

    <?php submit_button( 'Spara inställningar' ); ?>
  </form>

  <h2>Kortkod</h2>
  <p><code>[presentkort_swish]</code> – visar presentkortssektionen, förhandsvisningen och köpdialogen.</p>
  <p>Tillval: <code>rubrik="h2"</code> om temat redan visar sidans H1, <code>brodsmulor="nej"</code> om temat eller SEO-tillägget redan visar brödsmulor.</p>
</div>
		<?php
	}
}
