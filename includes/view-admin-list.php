<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- endast läsning/filter.
$status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$paged    = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
$per_page = 50;
$total    = PKS_DB::count( $status, $search );
$rows     = PKS_DB::query( $status, $search, $per_page, ( $paged - 1 ) * $per_page );
$pages    = max( 1, (int) ceil( $total / $per_page ) );
$stale    = PKS_DB::count_stale();
$base     = admin_url( 'admin.php?page=' . PKS_Admin::SLUG );
$csv_url  = wp_nonce_url( add_query_arg( array_filter( array( 'action' => 'pks_csv', 'status' => $status, 's' => $search ) ), admin_url( 'admin-post.php' ) ), 'pks_csv' );
$msgs     = array(
	'status'  => 'Status uppdaterad.',
	'resent'  => 'Presentkortet skickades igen till kunden och internt.',
	'note'    => 'Anteckningen sparad.',
	'deleted' => 'Presentkortet raderades.',
);
$errs     = array(
	'status'  => 'Statusen kunde inte ändras. Bara matchade presentkort kan markeras som använda.',
	'mail'    => 'Mejlet kunde inte skickas. Kontrollera e-postinställningarna (SMTP).',
	'missing' => 'Presentkortet finns inte.',
	'delete'  => 'Presentkortet kunde inte raderas. Bara ej matchade presentkort kan raderas.',
);
if ( isset( $_GET['pks_msg'] ) && 'deleted' === sanitize_key( wp_unslash( $_GET['pks_msg'] ) ) ) {
	$code = isset( $_GET['pks_code'] ) ? sanitize_text_field( wp_unslash( $_GET['pks_code'] ) ) : '';
	if ( PKS_DB::is_code_format( $code ) ) {
		$msgs['deleted'] = 'Presentkortet ' . $code . ' raderades.';
	}
}
$filters  = array(
	''           => 'Alla',
	'ej_matchad' => 'Ej matchad',
	'matchad'    => 'Matchad',
	'anvand'     => 'Använd',
);
$hidden = function () use ( $status, $search, $paged ) {
	echo '<input type="hidden" name="r_status" value="' . esc_attr( $status ) . '"><input type="hidden" name="r_s" value="' . esc_attr( $search ) . '"><input type="hidden" name="r_paged" value="' . esc_attr( $paged ) . '">';
};
?>
<div class="wrap pks-admin">
  <h1 class="wp-heading-inline">Presentkort</h1>
  <a href="<?php echo esc_url( $csv_url ); ?>" class="page-title-action">Exportera CSV</a>
  <hr class="wp-header-end">

  <?php if ( '' === PKS_Settings::swish_digits() ) : ?>
  <div class="notice notice-warning"><p><strong>Swishnummer saknas.</strong> Gå till <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . PKS_Admin::SLUG . '-installningar' ) ); ?>">Presentkort › Inställningar</a> och ange ditt Swishnummer.</p></div>
  <?php endif; ?>
  <?php if ( isset( $_GET['pks_msg'], $msgs[ $_GET['pks_msg'] ] ) ) : ?>
  <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msgs[ sanitize_key( $_GET['pks_msg'] ) ] ); ?></p></div>
  <?php endif; ?>
  <?php if ( isset( $_GET['pks_err'], $errs[ $_GET['pks_err'] ] ) ) : ?>
  <div class="notice notice-error is-dismissible"><p><?php echo esc_html( $errs[ sanitize_key( $_GET['pks_err'] ) ] ); ?></p></div>
  <?php endif; ?>
  <?php if ( $stale ) : ?>
  <div class="notice notice-warning"><p><strong><?php echo (int) $stale; ?> presentkort är ej matchade sedan mer än 7 dagar.</strong> Kontrollera Swish/kontoutdraget, följ upp med kunden eller makulera. Raderna är markerade i rött.</p></div>
  <?php endif; ?>

  <p>Avstämning: jämför Swish-betalningarna (meddelande = kod, rätt belopp) med listan och klicka <em>Matchad</em>. Vid inlösen: sök på koden – bara <em>Matchad</em> får användas.</p>

  <ul class="subsubsub">
    <?php
    $links = array();
    foreach ( $filters as $key => $label ) {
    	$url     = '' === $key ? $base : add_query_arg( 'status', $key, $base );
    	$links[] = '<li><a href="' . esc_url( $url ) . '"' . ( $status === $key ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . (int) PKS_DB::count( $key ) . ')</span></a>';
    }
    echo implode( ' | </li>', $links ) . '</li>'; // phpcs:ignore -- escaped above
    ?>
  </ul>

  <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
    <input type="hidden" name="page" value="<?php echo esc_attr( PKS_Admin::SLUG ); ?>">
    <?php if ( $status ) : ?><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>"><?php endif; ?>
    <p class="search-box">
      <label class="screen-reader-text" for="pks-search">Sök presentkort</label>
      <input type="search" id="pks-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Kod, e-post, namn …">
      <input type="submit" class="button" value="Sök">
    </p>
  </form>

  <table class="wp-list-table widefat striped">
    <thead><tr>
      <th scope="col">Kod</th><th scope="col">Belopp</th><th scope="col">Kund</th><th scope="col">Avser</th>
      <th scope="col">Datum</th><th scope="col">Status</th><th scope="col">Mejl</th>
      <th scope="col">Åtgärder</th><th scope="col">Anteckning</th>
    </tr></thead>
    <tbody>
    <?php if ( ! $rows ) : ?>
      <tr><td colspan="9">Inga presentkort hittades.</td></tr>
    <?php endif; ?>
    <?php foreach ( $rows as $r ) : $is_stale = PKS_DB::is_stale( $r ); ?>
      <tr class="<?php echo $is_stale ? 'stale' : ''; ?>">
        <td><span class="code"><?php echo esc_html( $r->code ); ?></span></td>
        <td><?php echo esc_html( PKS_Settings::kr( $r->amount ) ); ?></td>
        <td><?php echo esc_html( $r->namn ); ?><br><a href="mailto:<?php echo esc_attr( $r->email ); ?>"><?php echo esc_html( $r->email ); ?></a><?php echo $r->phone ? '<br>' . esc_html( $r->phone ) : ''; ?></td>
        <td><?php echo esc_html( $r->avser ); ?><?php echo $r->greeting ? '<br><em>”' . esc_html( $r->greeting ) . '”</em>' : ''; ?></td>
        <td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $r->created ) ); ?></td>
        <td><span class="st st-<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( PKS_DB::status_label( $r->status ) ); ?></span>
          <?php if ( $is_stale ) : ?><br><span class="stale-badge">&gt; 7 dagar</span><?php endif; ?></td>
        <td><?php
        if ( (int) $r->mail_sent ) {
        	echo 'Skickat<br><small>' . esc_html( mysql2date( 'Y-m-d H:i', $r->mail_sent_at ) ) . '</small>';
        } elseif ( $r->paid_click_at ) {
        	echo '<span class="mail-no">Misslyckades</span>';
        } else {
        	echo '<small>Ej betalat-klickat</small>';
        }
        ?></td>
        <td>
          <?php
          $transitions = array(
          	'ej_matchad' => array( array( 'matchad', 'Matchad', true, '' ) ),
          	'matchad'    => array( array( 'anvand', 'Använd', true, '' ), array( 'ej_matchad', 'Ej matchad', false, 'Sätta tillbaka till Ej matchad?' ) ),
          	'anvand'     => array( array( 'matchad', 'Ångra använd', false, 'Ångra och sätta tillbaka till Matchad?' ) ),
          );
          foreach ( isset( $transitions[ $r->status ] ) ? $transitions[ $r->status ] : array() as $t ) : ?>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"<?php echo $t[3] ? ' onsubmit="return confirm(\'' . esc_js( $t[3] ) . '\')"' : ''; ?>>
            <input type="hidden" name="action" value="pks_status"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><input type="hidden" name="new_status" value="<?php echo esc_attr( $t[0] ); ?>">
            <?php wp_nonce_field( 'pks_status' ); $hidden(); ?>
            <button type="submit" class="button button-small<?php echo $t[2] ? ' button-primary' : ''; ?>"><?php echo esc_html( $t[1] ); ?></button>
          </form>
          <?php endforeach; ?>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="pks_resend"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
            <?php wp_nonce_field( 'pks_resend' ); $hidden(); ?>
            <button type="submit" class="button button-small" onclick="return confirm('Skicka presentkortet (PDF) igen till kunden och internt?')">Skicka PDF igen</button>
          </form>
          <?php if ( 'ej_matchad' === $r->status ) : ?>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( 'Radera presentkort ' . $r->code . '? Detta går inte att ångra.' ); ?>')">
            <input type="hidden" name="action" value="pks_delete"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
            <?php wp_nonce_field( 'pks_delete_' . (int) $r->id ); $hidden(); ?>
            <button type="submit" class="button button-small button-link-delete" aria-label="<?php echo esc_attr( 'Radera presentkort ' . $r->code ); ?>">Radera</button>
          </form>
          <?php endif; ?>
        </td>
        <td>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="note-form">
            <input type="hidden" name="action" value="pks_note"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
            <?php wp_nonce_field( 'pks_note' ); $hidden(); ?>
            <label class="screen-reader-text" for="note-<?php echo (int) $r->id; ?>">Anteckning för <?php echo esc_attr( $r->code ); ?></label>
            <input type="text" id="note-<?php echo (int) $r->id; ?>" name="note" maxlength="500" value="<?php echo esc_attr( $r->note ); ?>">
            <button type="submit" class="button button-small">Spara</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ( $pages > 1 ) : ?>
  <div class="tablenav bottom"><div class="tablenav-pages">
    <?php
    echo wp_kses_post(
    	paginate_links(
    		array(
    			'base'    => add_query_arg( 'paged', '%#%' ),
    			'format'  => '',
    			'current' => $paged,
    			'total'   => $pages,
    		)
    	)
    );
    ?>
  </div></div>
  <?php endif; ?>
  <p class="description"><?php echo (int) $total; ?> presentkort.</p>
</div>
