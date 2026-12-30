# Ändringslogg

Alla väsentliga ändringar i **Presentkort (Swish & PDF)** (`presentkort-swish`) dokumenteras i den här filen.  
Formatet bygger på [Keep a Changelog](https://keepachangelog.com/sv/1.1.0/) och projektet följer [Semantisk versionshantering](https://semver.org/lang/sv/).

## [1.0.4] - 2026-12-30
### Tillagt
- **Knappfärg** och **Knappens textfärg** under Utseende, med färgväljare och **Återställ standard**. Standard är `#7a5c3c` och `#ffffff`.
- Hover och fokus använder en mörkare nyans av knappfärgen. Fokusringen är kvar. Konturknappar som Tillbaka och den valda beloppsramen använder knappfärgen.
- Live kontrastkontroll för knapptext mot knappfärg, med varning under 4,5:1. Sparning blockeras inte.

### Ändrat
- Kortrubriken i sidans förhandsvisning bryts inte mitt i ett ord. Teckenstorleken minskar med kortets bredd (`clamp()` och container-enheter), och `word-break` är avstängt för rubriken.
- PDF-rubriken bryts bara mellan ord. Om ett ord är för brett minskas teckenstorleken i stället för att ordet delas.

### Added
- **Button color** and **Button text color** under Appearance, with the color picker and **Återställ standard**. Defaults are `#7a5c3c` and `#ffffff`.
- Hover uses a darker shade of the button color. The focus ring remains visible. Outline buttons such as Back, and the selected amount border, use the button color.
- Live contrast check for button text against the button color, with a warning below 4.5:1. Saving is never blocked.

### Changed
- The card title in the page preview no longer breaks inside a word. The font size shrinks with the card width, and mid-word breaking is disabled for the title.
- The PDF title wraps only between words. A word that is too wide is scaled down instead of being split.

## [1.0.3] - 2026-12-30
### Tillagt
- Sektionen **Utseende** under Presentkort → Inställningar med Textfärg, Rubrikfärg och Punktfärg, WordPress färgväljare och **Återställ standard**.
- Live kontrastkontroll (WCAG) med svensk varning under 4,5:1, eller 3:1 för stora rubriker. Sparning blockeras inte.
- Rubrikfärg och Textfärg används också i PDF-presentkortet. Standardfärgerna är oförändrade.

### Added
- **Utseende** settings for text, heading and accent colors, using the WordPress color picker and a reset-to-default action.
- Live WCAG contrast checks with a Swedish warning below 4.5:1, or 3:1 for large headings. Saving is never blocked.
- Heading and text colors also apply to the PDF gift card. Default colors are unchanged.

## [1.0.2] - 2026-12-30
### Ändrat
- I köpdialogens Swish-steg suddas presentkortskoden i rutan **Din unika presentkortskod** och i raden **Meddelande** (`filter: blur(6px)`, `user-select: none`). Den synliga koden är `aria-hidden`, med en skärmläsartext om att koden skickas med e-post när betalningen är bekräftad. Swish-QR är oförändrad. Koden visas i klartext i PDF, e-post och adminlistan efter bekräftelse.
- Meningsbytet: ”Den gäller som presentkort först när betalningen är bekräftad av oss.”
- Version 1.0.2.

### Changed
- In the purchase dialog Swish step, the gift card code is blurred in the unique-code box and in the Meddelande row (`filter: blur(6px)`, `user-select: none`). The visible code is `aria-hidden`, with a screen-reader sentence that the code is sent by email when the payment is confirmed. The Swish QR is unchanged. The code is shown in clear text in the PDF, email and admin list after confirmation.
- The sentence now says the code is valid as a gift card only when the payment has been confirmed by us.
- Version 1.0.2.

## [1.0.1] - 2026-12-29
### Tillagt
- Inställningen **Leveranssätt** med **Manuell bekräftelse** (standard) och **Direkt leverans**.
- I manuellt läge markerar ”Jag har betalat” ordern som *Väntar på bekräftelse*. Kunden får ingen PDF och koden gäller inte förrän admin klickar **Markera som betald**. Butiken får ett aviseringsmejl med belopp, kod och Swish-meddelande.
- Adminåtgärderna **Markera som betald** (idempotent, skickar PDF) och **Avvisa**. Statusarna syns och går att filtrera.
- `SECURITY.md`: stödda versioner (1.0.x) och privat sårbarhetsrapportering via GitHub **Report a vulnerability**.
- `readme.txt` i WordPress.org-format, inklusive ärlig FAQ om att Swish-betalning stäms av manuellt (inget Swish-API).
- Tydligare licensfiler för tFPDF (LGPL), Open Sans (full Apache 2.0-text), Montserrat, DejaVu och qrcode.js (MIT).
- Utkast till skärmdumpar under `.wordpress-org/` med påhittade demodata.
- `Tested up to: 7.2` i tilläggets huvud.

### Säkerhet / migrering
- Uppgradering från 1.0.0: om `delivery_mode` saknas sätts **Manuell bekräftelse**. Befintliga order som redan fått PDF lämnas orörda. Koden kan fortfarande bara lösas in när status är *Matchad*.

### Säkerhet
- Integritetspolicyns URL begränsas till `http`/`https` vid visning och sparning (samma regel som för logotyp-URL).
- Om WordPress lägger tillfällig PDF-mapp under webbroten (`get_temp_dir()`-fallback till `wp-content`) skrivs `index.php` och `.htaccess` som enkel åtkomstspärr. PDF:erna lagras fortfarande inte i `uploads` och raderas efter utskick.

### Ändrat
- Version 1.0.1.

## [1.0.0] - 2026-12-21
### Tillagt
- Första utgåvan av **Presentkort (Swish & PDF)** (`presentkort-swish`) av **Lentzit AB**.
- Kortkoden `[presentkort_swish]` med live-förhandsvisning av presentkortet, snabbval för belopp, valfritt belopp och tillgänglig 3-stegs `<dialog>`-köpdialog.
- Inställningsbar **Kortrubrik** (standard: `PRESENTKORT`), valfri **Underrubrik** och valfri **Egen logotyp** (mediabiblioteksväljare eller lokal uploads-URL) som visas på både förhandsvisningen och i den genererade PDF:en.
- Swish-betalning med vanligt företagsnummer utan Swish-API: automatisk QR-kod på dator och direktlänk ("Öppna Swish") i mobilen med förifyllt belopp och unik presentkortskod som meddelande.
- Automatisk A5 liggande PDF-generering i ren PHP via **tFPDF** (fullt UTF-8-stöd för å, ä, ö; kräver varken GD eller Imagick) med SSRF-säker lokal logotyphantering.
- E-postutskick med bifogad PDF till både kund och intern kopia-adress, atomiskt utskickslås så varje order bara skickas en gång samt temporär filrensning utanför webbroten.
- Komplett administrationsvy under **Presentkort** (*Alla presentkort* och *Inställningar*): filter, sök, statusflöde (*Ej matchad* → *Matchad* → *Använd*), varning för ej matchade kort äldre än 7 dagar, anteckningar, återutskick av PDF, säker radering av ej matchade kort och CSV-export skyddad mot skadliga Excel-formler.
- Fullt kompatibelt med sidcache (t.ex. WP Fastest Cache, LiteSpeed Cache, WP Rocket) tack vare färsk nonce-hämtning via `GET /wp-json/presentkort-swish/v1/session` med `Cache-Control: no-store`.
- Rate limiting per IP, globalt timtak, honeypot, CSPRNG-genererade koder (`PREFIX-XXXX-XXXX`) och valfri fullständig avinstallationsrensning via `uninstall.php`.
