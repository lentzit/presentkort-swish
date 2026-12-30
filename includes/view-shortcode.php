<?php
/**
 * Markup för [presentkort_swish].
 * Variabler från PKS_Shortcode::render_html():
 * $h, $atts, $swish, $priv, $card_title, $card_subtitle, $logo_url,
 * $amounts, $min_amount, $max_amount, $selected_amount, $default_avser,
 * $lead_text, $terms_text, $footer_line, $contact_info, $code_prefix, $manual.
 */
defined( 'ABSPATH' ) || exit;
$terms_lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $terms_text ) ) ) );
?>
<div class="pks-wrap" id="pks-root">
<?php if ( 'nej' !== $atts['brodsmulor'] ) : ?>
<nav class="pks-crumbs" aria-label="Brödsmulor"><ol><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Start</a></li><li aria-current="page">Presentkort</li></ol></nav>
<?php endif; ?>
<section class="pks-gift" aria-labelledby="pks-h">
  <div class="pks-text">
    <p class="pks-eyebrow">Ge bort en uppskattad gåva</p>
    <<?php echo $h; // phpcs:ignore ?> id="pks-h" class="pks-title">Presentkort</<?php echo $h; // phpcs:ignore ?>>
    <p class="pks-lead"><?php echo esc_html( $lead_text ); ?></p>

    <fieldset class="pks-amounts">
      <legend>Välj belopp</legend>
      <div class="pks-amount-grid">
        <?php foreach ( $amounts as $a ) : ?>
        <label class="pks-amount"><input type="radio" name="pks_amount" value="<?php echo esc_attr( $a ); ?>"<?php checked( $selected_amount, $a ); ?>><span class="pks-amt"><?php echo esc_html( PKS_Settings::kr( $a ) ); ?></span></label>
        <?php endforeach; ?>
        <label class="pks-amount pks-amount-free"><input type="radio" name="pks_amount" value="free" id="pks-free-radio"><span class="pks-amt">Valfritt belopp</span>
          <span class="pks-free-wrap"><input type="text" id="pks-free-amount" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="t.ex. 1 200" aria-label="Valfritt belopp i kronor" aria-describedby="pks-free-help"><span aria-hidden="true">kr</span></span>
          <span class="pks-sub" id="pks-free-help">Minst <?php echo esc_html( PKS_Settings::kr( $min_amount ) ); ?>, max <?php echo esc_html( PKS_Settings::kr( $max_amount ) ); ?></span></label>
      </div>
    </fieldset>
    <button type="button" class="pks-btn" id="pks-open" aria-haspopup="dialog">Köp presentkort</button>
    <noscript><p class="pks-small">Du behöver JavaScript för att köpa presentkort här.<?php if ( '' !== $contact_info ) : ?> Kontakta oss gärna: <?php echo esc_html( $contact_info ); ?>.<?php endif; ?></p></noscript>
    <ul class="pks-how">
      <li><span>1</span>Fyll i uppgifterna</li>
      <li><span>2</span>Slutför Swish och bekräfta</li>
      <li><span>3</span><?php echo ! empty( $manual ) ? 'Presentkortet mejlas när betalningen är bekräftad' : 'Presentkortet kommer direkt som PDF till din e-post'; ?></li>
    </ul>
  </div>

  <div class="pks-side">
    <div class="pks-preview" role="img" aria-label="Förhandsvisning av presentkortet">
      <div class="pks-card pks-front" aria-hidden="true">
        <div class="pks-front-inner">
          <?php if ( '' !== $logo_url ) : ?>
            <img class="pks-card-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="">
          <?php else : ?>
            <span class="pks-card-title"><?php echo esc_html( $card_title ); ?></span>
            <span class="pks-card-rule"></span>
          <?php endif; ?>
          <?php if ( '' !== $card_subtitle ) : ?>
            <span class="pks-card-subtitle"><?php echo esc_html( $card_subtitle ); ?></span>
          <?php endif; ?>
        </div>
      </div>
      <div class="pks-card pks-back" aria-hidden="true">
        <p class="pks-cb-row"><span>Avser:</span><span class="pks-line" data-bind="avser"><?php echo esc_html( $default_avser ); ?></span></p>
        <p class="pks-cb-row"><span>Belopp:</span><span class="pks-line" data-bind="belopp"><?php echo esc_html( PKS_Settings::kr( $selected_amount ) ); ?></span></p>
        <p class="pks-cb-row"><span>Kod:</span><span class="pks-line pks-muted">skapas vid köp</span></p>
        <p class="pks-cb-fine">Presentkortet är giltigt i 12 månader från inköpsdatum.</p>
        <?php if ( '' !== $footer_line ) : ?>
        <p class="pks-cb-foot"><?php echo esc_html( $footer_line ); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <div class="pks-terms">
      <h2 class="pks-terms-h">Villkor</h2>
      <ul>
        <?php foreach ( $terms_lines as $line ) : ?>
        <li><?php echo esc_html( $line ); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<dialog id="pks-dialog" class="pks-dialog" aria-labelledby="pks-dlg-h">
  <form id="pks-form" novalidate>
    <div class="pks-dlg-head">
      <h2 id="pks-dlg-h">Köp presentkort</h2>
      <button type="button" class="pks-x" id="pks-close" aria-label="Stäng">×</button>
    </div>
    <ol class="pks-steps">
      <li id="pks-s1l" aria-current="step">1. Uppgifter</li>
      <li id="pks-s2l">2. Swish</li>
      <li id="pks-s3l">3. Klart</li>
    </ol>
    <div id="pks-err-summary" class="pks-err-summary" role="alert" tabindex="-1" hidden></div>

    <div id="pks-step1">
      <div class="pks-f"><label for="pks-avser">Avser <span class="pks-req" aria-hidden="true">*</span></label>
        <input id="pks-avser" name="avser" type="text" required aria-required="true" maxlength="80" value="<?php echo esc_attr( $default_avser ); ?>" aria-describedby="pks-avser-e"><p class="pks-err" id="pks-avser-e"></p></div>
      <div class="pks-f"><label for="pks-belopp">Belopp (kr) <span class="pks-req" aria-hidden="true">*</span></label>
        <input id="pks-belopp" name="belopp" type="text" inputmode="numeric" pattern="[0-9]*" required aria-required="true" maxlength="6" aria-describedby="pks-belopp-e"><p class="pks-err" id="pks-belopp-e"></p></div>
      <div class="pks-f"><label for="pks-namn">Ditt namn <span class="pks-req" aria-hidden="true">*</span></label>
        <input id="pks-namn" name="namn" type="text" required aria-required="true" autocomplete="name" maxlength="80" aria-describedby="pks-namn-e"><p class="pks-err" id="pks-namn-e"></p></div>
      <div class="pks-f"><label for="pks-epost">Din e-post (presentkortet skickas hit) <span class="pks-req" aria-hidden="true">*</span></label>
        <input id="pks-epost" name="epost" type="email" required aria-required="true" autocomplete="email" maxlength="190" aria-describedby="pks-epost-e"><p class="pks-err" id="pks-epost-e"></p></div>
      <div class="pks-f"><label for="pks-tel">Telefon <span class="pks-opt">(valfritt)</span></label>
        <input id="pks-tel" name="tel" type="tel" autocomplete="tel" maxlength="30"></div>
      <div class="pks-f"><label for="pks-halsning">Hälsning på kortet <span class="pks-opt">(valfritt)</span></label>
        <textarea id="pks-halsning" name="halsning" rows="2" maxlength="160" aria-describedby="pks-halsning-h"></textarea><p class="pks-help" id="pks-halsning-h">Max 160 tecken.</p></div>
      <p class="pks-small">Vi använder uppgifterna bara för att skapa och leverera presentkortet.<?php if ( $priv ) : ?> <a href="<?php echo esc_url( $priv ); ?>">Integritetspolicy</a><?php endif; ?></p>
      <div class="pks-hp" aria-hidden="true"><label>Lämna tomt<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="pks-actions"><button type="submit" class="pks-btn" id="pks-submit">Fortsätt till Swish</button></div>
    </div>

    <div id="pks-step2" hidden>
      <h3 id="pks-swish-h" class="pks-h3" tabindex="-1">Betala med Swish</h3>
      <div class="pks-code-box">
        <p class="pks-code-label">Din unika presentkortskod</p>
        <p class="pks-code pks-code-blur" id="pks-sw-code" aria-hidden="true"><?php echo esc_html( $code_prefix ); ?>-····-····</p>
        <p class="pks-sr-only">Koden skickas med e-post när betalningen är bekräftad.</p>
        <p class="pks-code-help">Koden skickas automatiskt med i Swish. Den gäller som presentkort först när betalningen är bekräftad av oss.</p>
      </div>
      <dl class="pks-swish">
        <div><dt>Belopp</dt><dd id="pks-sw-belopp">—</dd></div>
        <div><dt>Swishnummer</dt><dd id="pks-sw-num"><?php echo esc_html( '' !== $swish ? $swish : '—' ); ?></dd></div>
        <div><dt>Meddelande</dt><dd><span id="pks-sw-ref" class="pks-mono pks-code-blur" aria-hidden="true">—</span><span class="pks-sr-only">Koden skickas med e-post när betalningen är bekräftad.</span></dd></div>
      </dl>
      <div class="pks-swish-pay pks-only-mobile">
        <a class="pks-btn pks-btn-swish" href="#" id="pks-sw-open">Öppna Swish</a>
        <p class="pks-small">Belopp och meddelande fylls i automatiskt i Swish-appen.</p>
      </div>
      <div class="pks-swish-pay pks-only-desktop">
        <div class="pks-qr" id="pks-qr" role="img" aria-label="QR-kod för Swish-betalning"></div>
        <p class="pks-small">Skanna med Swish-appen. Belopp och meddelande fylls i automatiskt.</p>
      </div>
      <div class="pks-wait" id="pks-wait" hidden><span class="pks-spinner" aria-hidden="true"></span><p class="pks-wait-t" id="pks-wait-t"><?php echo ! empty( $manual ) ? 'Registrerar din betalning …' : 'Skapar ditt presentkort …'; ?></p></div>
      <div class="pks-actions"><button type="button" class="pks-btn pks-ghost" id="pks-back">Tillbaka</button><button type="button" class="pks-btn" id="pks-done">Jag har betalat</button></div>
    </div>

    <div id="pks-step3" hidden>
      <div class="pks-thanks" id="pks-thanks-sent">
        <p class="pks-check" aria-hidden="true">✓</p>
        <h3 id="pks-thanks-h" class="pks-h3" tabindex="-1">Tack!</h3>
        <p>Presentkortet har skickats som PDF till <strong class="pks-th-mail">din e-post</strong>.</p>
        <p class="pks-small">Koden står på ditt presentkort. Hittar du inte mejlet? Titta i skräpposten.</p>
      </div>
      <div class="pks-thanks" id="pks-thanks-pending" hidden>
        <p class="pks-check" aria-hidden="true">✓</p>
        <h3 id="pks-pending-h" class="pks-h3" tabindex="-1">Väntar på bekräftelse</h3>
        <p>Tack! Vi har tagit emot din bekräftelse. Presentkortet skickas som PDF till <strong class="pks-th-mail">din e-post</strong> när betalningen är kontrollerad.</p>
        <p class="pks-small">Koden gäller inte som presentkort förrän dess. Du behöver inte göra något mer just nu.</p>
      </div>
      <div class="pks-actions"><button type="button" class="pks-btn" id="pks-close2">Stäng</button></div>
    </div>
    <p class="pks-sr-only" aria-live="polite" id="pks-live"></p>
  </form>
</dialog>
</div>
