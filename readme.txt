=== Presentkort (Swish & PDF) ===
Contributors: lentzit
Tags: presentkort, swish, gift-card, pdf, email
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sälj digitala presentkort med Swish utan API. Kunden får PDF automatiskt via e-post.

== Description ==

Presentkort (Swish & PDF) är ett lättviktigt WordPress-tillägg från Lentzit AB för att sälja digitala presentkort. Kunden betalar med **Swish** till ett vanligt företagsnummer. Inget Swish-API och inget särskilt Swish-avtal krävs.

När kunden klickar **Jag har betalat** skapas ett A5-presentkort som PDF och skickas automatiskt till kundens e-post, med kopia till webbplatsens interna adress.

= Funktioner =

* Kortkod `[presentkort_swish]` med responsiv köpdialog och live-förhandsvisning.
* Swish-QR på dator och knappen **Öppna Swish** i mobil, med belopp och unik kod förifyllda.
* Automatisk PDF via tFPDF (UTF-8, åäö) utan Imagick eller GD.
* Adminlista för avstämning: Ej matchad → Matchad → Använd, sök, anteckningar, skicka PDF igen och CSV-export.
* Inställningar för kortrubrik, underrubrik, logotyp, belopp, villkor, Swishnummer och e-post.
* Sidcache-vänligt: nonce hämtas färskt via REST när dialogen öppnas.

= Betalning kontrolleras manuellt =

Tillägget har **ingen koppling till Swish API**. PDF:en skickas när kunden själv bekräftar att hen har betalat. Webbplatsägaren måste jämföra inkomna Swish-betalningar (meddelande = presentkortskod, rätt belopp) och sätta status **Matchad** innan kortet löses in. Ej matchade kort äldre än 7 dagar flaggas i admin.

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

PDF:en skickas när kunden klickar **Jag har betalat**. Det är en manuell bekräftelse, inte en automatisk betalningskontroll. Stäm av mot Swish innan du markerar kortet som **Matchad** och innan det löses in.

= Vad händer om kunden klickar betalat utan att swisha? =

Kunden kan få PDF:en, men kortet ligger kvar som **Ej matchad**. Lös bara in kort som är **Matchad** mot en faktisk Swish-betalning med rätt kod och belopp.

= Fungerar tillägget med sidcache? =

Ja. Sidan kan cachas. När köpdialogen öppnas hämtas en färsk nonce via REST.

= Var sparas PDF-filerna? =

PDF:en skapas tillfälligt för e-postutskicket och raderas därefter. Presentkortskoder lagras i databasen, inte som publika filer i mediabiblioteket.

== Screenshots ==

1. Köpsidan via kortkoden `[presentkort_swish]` på dator.
2. Samma köpsida på mobil.
3. Swish-steget med QR-kod, belopp och unik kod.
4. Genererat PDF-presentkort (A5 liggande).
5. Adminlistan **Presentkort → Alla presentkort**.
6. Inställningssidan **Presentkort → Inställningar**.

== Changelog ==

= 1.0.1 =
* Förberedelse inför publik distribution: säkerhetsfil, WordPress.org-readme, licensnoter för tredjepart och utkast till skärmdumpar.
* Integritetspolicyns URL begränsas till http/https.
* Tillfälliga PDF-mappar som hamnar under webbroten får enkla åtkomstspärrar.

= 1.0.0 =
* Första utgåvan.

== Upgrade Notice ==

= 1.0.1 =
Dokumentation, licensnoter och mindre säkerhetshärdning. Betalning stäms fortfarande av manuellt mot Swish.

== Tredjepartskomponenter ==

* tFPDF 1.34 – LGPL (`lib/tfpdf/`)
* Open Sans – Apache License 2.0 (`lib/tfpdf/font/unifont/OpenSans_LICENSE.txt`)
* Montserrat Light – SIL Open Font License 1.1 (`lib/tfpdf/font/unifont/Montserrat_LICENSE.txt`)
* DejaVu Sans Mono Bold – Bitstream Vera / DejaVu-licens (`lib/tfpdf/font/unifont/DejaVu_LICENSE.txt`)
* qrcode-generator 1.4.4 – MIT (`assets/qrcode.js`, `assets/qrcode.LICENSE.txt`)

Dessa licenser är förenliga med GPL-2.0-or-later. Apache 2.0 är förenlig med GPL version 3, som ingår i "or later".
