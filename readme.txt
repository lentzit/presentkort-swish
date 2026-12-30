=== Presentkort (Swish & PDF) ===
Contributors: lentzit
Tags: presentkort, swish, gift-card, pdf, email
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sälj digitala presentkort med Swish utan API. Kunden får PDF automatiskt via e-post.

== Description ==

Presentkort (Swish & PDF) är ett lättviktigt WordPress-tillägg från Lentzit AB för att sälja digitala presentkort. Kunden betalar med **Swish** till ett vanligt företagsnummer. Inget Swish-API och inget särskilt Swish-avtal krävs.

Standardläget **Manuell bekräftelse** skickar ingen PDF förrän butiken har kontrollerat Swish-betalningen. Läget **Direkt leverans** skickar PDF:en när kunden klickar att hen har betalat.

= Funktioner =

* Kortkod `[presentkort_swish]` med responsiv köpdialog och live-förhandsvisning.
* Swish-QR på dator och knappen **Öppna Swish** i mobil, med belopp och unik kod förifyllda.
* Automatisk PDF via tFPDF (UTF-8, åäö) utan Imagick eller GD.
* Leveranssätt: manuell bekräftelse (standard) eller direkt leverans.
* Adminlista för avstämning: Ej matchad, Väntar på bekräftelse, Matchad, Använd, Avvisad. Markera som betald, avvisa, sök, anteckningar, skicka PDF igen och CSV-export.
* Inställningar för kortrubrik, underrubrik, logotyp, belopp, villkor, Swishnummer och e-post.
* Utseende: textfärg, rubrikfärg, punktfärg, knappfärg och knappens textfärg med WordPress färgväljare, återställning och live WCAG-kontrastkontroll.
* Appearance: text, heading, accent, button and button text colors with a WordPress color picker, reset and a live WCAG contrast check.
* Sidcache-vänligt: nonce hämtas färskt via REST när dialogen öppnas.

= Betalning kontrolleras manuellt =

Tillägget har **ingen koppling till Swish API**. I standardläget skickas ingen giltig PDF när kunden klickar **Jag har betalat**. Ordern väntar tills du klickar **Markera som betald**. Koden kan lösas in först när status är **Matchad**.

== Installation ==

1. Ladda upp tillägget under **Tillägg → Lägg till nytt**, eller packa upp mappen `presentkort-swish` till `wp-content/plugins/`.
2. Aktivera **Presentkort (Swish & PDF)**.
3. Gå till **Presentkort → Inställningar** och fyll i Swishnummer, företagsnamn och e-post.
4. Skapa en sida och lägg in kortkoden `[presentkort_swish]`.

Krav: WordPress 6.0+, PHP 7.4+. Ett SMTP-tillägg rekommenderas för tillförlitlig e-post.

== Frequently Asked Questions ==

= Behöver jag Swish API eller ett särskilt avtal? =

Nej. Tillägget använder ett vanligt Swish-nummer för företag eller förening. Kunden swishar beloppet och koden. Tillägget kan inte se om pengarna har kommit in.

= När skickas presentkortet? =

I standardläget **Manuell bekräftelse** skickas PDF:en först när du klickar **Markera som betald** i admin. Kunden ser då att ordern väntar på bekräftelse. I läget **Direkt leverans** skickas PDF:en när kunden klickar **Jag har betalat**. I båda fallen måste du stämma av mot Swish. Koden gäller först när status är **Matchad**.

= Vad händer vid uppgradering från 1.0.0? =

Om leveranssätt saknas väljs **Manuell bekräftelse**. Det är det säkra valet: nya köp skickar inte en giltig PDF innan betalningen är kontrollerad. Order som redan fått PDF i 1.0.0 lämnas som de är.

= Vad händer om kunden klickar betalat utan att swisha? =

I manuellt läge får kunden ingen PDF och koden gäller inte. Du kan **Avvisa** ordern. I direktläge kan kunden få PDF:en, men kortet är inte inlösbart förrän det är **Matchad**.

= Fungerar tillägget med sidcache? =

Ja. Sidan kan cachas. När köpdialogen öppnas hämtas en färsk nonce via REST.

= Var sparas PDF-filerna? =

PDF:en skapas tillfälligt för e-postutskicket och raderas därefter. Presentkortskoder lagras i databasen, inte som publika filer i mediabiblioteket.

== Screenshots ==

1. Köpsidan via kortkoden `[presentkort_swish]` på dator.
2. Samma köpsida på mobil.
3. Swish-steget med QR-kod.
4. Kundens bekräftelse: ordern väntar på bekräftelse.
5. Genererat PDF-presentkort (A5 liggande).
6. Adminlistan med väntande order och **Markera som betald**.
7. Inställningen **Leveranssätt**.
8. Inställningen **Utseende** med färgväljare och kontrastkontroll.

== Changelog ==

= 1.0.4 =
* Ny inställning Knappfärg och Knappens textfärg. Standard är #7a5c3c och vitt. Hover blir en mörkare nyans av knappfärgen, och fokusringen syns. Kortrubriken i förhandsvisningen bryts inte längre mitt i ett ord.
* New Button color and Button text color settings. Defaults stay #7a5c3c and white. Hover is a darker shade of the button color, and the focus ring stays visible. The card title in the preview no longer breaks inside a word.

= 1.0.3 =
* Ny sektion Utseende med Textfärg, Rubrikfärg och Punktfärg. Standardvärdena är samma som tidigare. Kontrastvarning visas i inställningarna utan att blockera sparning.
* New Appearance section with text, heading and accent colors. Defaults match the previous look. Contrast warnings are shown in settings and never block saving.

= 1.0.2 =
* Köpdialogen suddar presentkortskoden i Swish-steget, både i kodrutan och i raden Meddelande. QR-koden fungerar som tidigare. Koden visas i klartext i PDF, e-post och adminlistan efter bekräftelse.
* The purchase dialog blurs the gift card code in the Swish step, both in the code box and in the Meddelande row. The QR code is unchanged. The code is shown in clear text in the PDF, email and admin list after confirmation.
* Texten säger nu att koden gäller först när betalningen är bekräftad av oss.

= 1.0.1 =
* Förberedelse inför publik distribution: säkerhetsfil, WordPress.org-readme, licensnoter för tredjepart och utkast till skärmdumpar.
* Integritetspolicyns URL begränsas till http/https.
* Tillfälliga PDF-mappar som hamnar under webbroten får enkla åtkomstspärrar.
* Leveranssätt: manuell bekräftelse som standard, även vid uppgradering från 1.0.0. PDF och giltig kod skickas först efter **Markera som betald**.

= 1.0.0 =
* Första utgåvan.

== Upgrade Notice ==

= 1.0.4 =
Du kan nu välja knappfärg och knappens textfärg. Kortrubriken på kortet hålls på en rad när den får plats.

= 1.0.3 =
Du kan nu välja text-, rubrik- och punktfärg för köpsidan.

= 1.0.2 =
Presentkortskoden visas suddig i Swish-steget tills betalningen är bekräftad.

= 1.0.1 =
Manuell betalningsbekräftelse är nu standard. Nya köp skickar ingen giltig PDF förrän du markerar ordern som betald.

== Tredjepartskomponenter ==

* tFPDF 1.34 – LGPL (`lib/tfpdf/`)
* Open Sans – Apache License 2.0 (`lib/tfpdf/font/unifont/OpenSans_LICENSE.txt`)
* Montserrat Light – SIL Open Font License 1.1 (`lib/tfpdf/font/unifont/Montserrat_LICENSE.txt`)
* DejaVu Sans Mono Bold – Bitstream Vera / DejaVu-licens (`lib/tfpdf/font/unifont/DejaVu_LICENSE.txt`)
* qrcode-generator 1.4.4 – MIT (`assets/qrcode.js`, `assets/qrcode.LICENSE.txt`)

Dessa licenser är förenliga med GPL-2.0-or-later. Apache 2.0 är förenlig med GPL version 3, som ingår i "or later".
