# Presentkort (Swish & PDF)

Ett lättviktigt, säkert och tillgängligt WordPress-tillägg för att sälja digitala presentkort med **Swish** (vanligt företagsnummer, inget Swish-API eller avtal krävs) och automatisk **PDF-leverans via e-post**.

Utvecklat av **[Lentzit AB](https://lentzit.se)** · Licens: **GPL-2.0-or-later**

---

## Funktioner

- **Enkel kortkod:** `[presentkort_swish]` visar en komplett, responsiv presentkortssida med live-förhandsvisning av kortet och en tillgänglig 3-stegs köpdialog (`<dialog>`).
- **Anpassningsbart kort & PDF utan kod:**
  - **Kortrubrik** (standard: `PRESENTKORT`) – ritas stort och snyggt typografiskt på kortet och i PDF:en.
  - **Underrubrik** (valfritt) – t.ex. bransch eller slogan.
  - **Egen logotyp** (valfritt) – väljs direkt från WordPress mediabibliotek (PNG/JPEG); ersätter textrubriken på kortet och i PDF:en.
  - **Egna belopp, kodprefix, introduktionstext, villkor och sidfot.**
- **Swish utan API-krångel:** Genererar automatiskt en Swish-QR-kod på dator och en *"Öppna Swish"*-knapp i mobilen där både belopp och unik kod (`PK-XXXX-XXXX`) är förifyllda.
- **Automatisk PDF (A5 liggande):** Byggs i ren PHP med **tFPDF** (fullt UTF-8-stöd för svenska tecken) – kräver varken Imagick eller GD.
- **Adminlista & avstämning:** Under **Presentkort → Alla presentkort** ser du alla beställningar, kan söka och filtrera, stämma av betalningar (*Ej matchad* → *Matchad* → *Använd*), lägga till anteckningar, skicka om PDF:en och exportera CSV till Excel.
- **Sidcache-vänligt:** Ingen gammal nonce i cachad HTML – dialogen hämtar automatiskt en färsk nonce via REST API när kunden öppnar den.
- **Säkerhet som standard:** Prepared SQL, nonces, capability checks (`manage_options`), rate limiting, honeypot, SSRF-säker logotyphantering i PDF, skydd mot skadliga Excel-formler i CSV samt strikt XSS-escaping.

---

## Installation

1. Ladda ner `presentkort-swish-1.0.3.zip` från [Releases](https://github.com/lentzit/presentkort-swish/releases).
2. Gå till **Tillägg → Lägg till nytt → Ladda upp tillägg** i WordPress och välj `.zip`-filen.
3. Aktivera **Presentkort (Swish & PDF)**.
4. Gå till **Presentkort → Inställningar** och fyll i ditt **Swishnummer** samt övriga uppgifter.

### Krav
- WordPress **6.0** eller senare
- PHP **7.4** eller senare (testat på PHP 8.1/8.2)
- Fungerande e-postutskick i WordPress (ett SMTP-tillägg rekommenderas starkt för bästa leveranssäkerhet)

---

## Snabbstart

Skapa en sida (t.ex. `/presentkort/`) och lägg in kortkoden:

```text
[presentkort_swish]
```

### Valfria attribut

| Attribut | Standard | Beskrivning |
|---|---|---|
| `rubrik` | `h1` | Sätt `rubrik="h2"` om ditt tema redan skriver ut sidans H1-rubrik. |
| `brodsmulor` | `ja` | Sätt `brodsmulor="nej"` om ditt tema eller SEO-tillägg redan visar brödsmulor. |

Exempel:
```text
[presentkort_swish rubrik="h2" brodsmulor="nej"]
```

---

## Så fungerar flödet

1. **Kunden väljer belopp och fyller i uppgifter:** Vad presentkortet avser, belopp, namn, e-post, valfritt telefonnummer och valfri hälsning (max 160 tecken).
2. **Servern skapar ordern och koden:** En kryptografiskt slumpad kod (`PK-XXXX-XXXX`, utan förväxlingsbara tecken som `0/O/1/I/L`) sparas i databasen med status *Ej matchad*. Kunden betalar med Swish via QR-kod (dator) eller *"Öppna Swish"* (mobil) – belopp och kod fylls i automatiskt.
3. **Bekräftelse:** När kunden klickar *"Jag har betalat"* beror leveransen på **Leveranssätt**. Standard är **Manuell bekräftelse**: ordern blir *Väntar på bekräftelse*, kunden får ingen PDF och koden gäller inte. Butiken får ett mejl med belopp, kod och Swish-meddelande. **Direkt leverans** skickar PDF:en direkt, som i 1.0.0. Betalningen kontrolleras **inte** automatiskt mot Swish – det finns inget API.
4. **Avstämning & inlösen i WP-admin:** I manuellt läge: jämför Swish och klicka **Markera som betald**. Då skickas PDF:en och status blir *Matchad*. **Avvisa** stoppar ordern utan PDF. I direktläge: klicka **Matchad** innan inlösen. Endast *Matchade* presentkort kan markeras som **Använd**.

---

## Inställningar

Under **Presentkort → Inställningar** styr du allt utan att röra kod:

- **Utseende:** Textfärg, rubrikfärg, punktfärg, knappfärg och knappens textfärg med WordPress färgväljare, återställning till standard och live WCAG-kontrastkontroll. Knappfärgen används på primära knappar, konturknappar och den valda beloppsramen. Text-, rubrik- och punktfärgerna används på köpsidan, i köpdialogen och i PDF:en.
- **Utseende på kortet och i PDF:en:** Kortrubrik (standard `PRESENTKORT`), valfri underrubrik, valfri egen logotyp (PNG/JPEG från mediabiblioteket) och valfri sidfot.
- **Leveranssätt:** *Manuell bekräftelse* (standard, även vid uppgradering från 1.0.0) eller *Direkt leverans*.
- **Företag & Swish:** Företagsnamn, Swishnummer, kodprefix (2–6 bokstäver, standard `PK`) och kontaktuppgift vid fel.
- **Belopp & texter:** Fasta snabbvalsbelopp, min/max-belopp, exempeltext för *"Avser"*, introduktionstext och villkorstext.
- **E-post & integritet:** Intern kopia-adress, avsändaradress/namn, länk till integritetspolicy samt val om data ska rensas vid avinstallation.

---

## Sidcache (WP Fastest Cache, LiteSpeed, WP Rocket m.fl.)

Sidan med `[presentkort_swish]` kan cachas helt som vanligt:
- Ingen nonce skrivs ut i den cachade HTML-koden.
- När kunden öppnar köpdialogen hämtas en färsk nonce från `GET /wp-json/presentkort-swish/v1/session` (skickas med `Cache-Control: no-store`).
- Töm sidcachen efter att du har ändrat inställningar eller publicerat kortkoden.

---

## Skärmdumpar

Utkast med påhittade demodata (företag **Exempelföretaget AB**, Swish **123 456 7890**). Filerna ligger i [`.wordpress-org/`](.wordpress-org/) och är avsedda för granskning innan WordPress.org-publicering.

**1. Köpsidan via kortkoden på dator**

![Köpsidan via kortkoden på dator](.wordpress-org/screenshot-1.png)

**2. Köpsidan på mobil**

![Köpsidan på mobil](.wordpress-org/screenshot-2.png)

**3. Swish-steget med QR-kod**

![Swish-steget med QR-kod](.wordpress-org/screenshot-3.png)

**4. Kundens steg *Väntar på bekräftelse***

![Kundens steg Väntar på bekräftelse](.wordpress-org/screenshot-4.png)

**5. Genererat PDF-presentkort**

![Genererat PDF-presentkort](.wordpress-org/screenshot-5.png)

**6. Adminlistan med väntande order och **Markera som betald****

![Adminlistan med väntande order och Markera som betald](.wordpress-org/screenshot-6.png)

**7. Inställningen **Leveranssätt****

![Inställningen Leveranssätt](.wordpress-org/screenshot-7.png)

**8. Inställningen **Utseende** med färgväljare och kontrastkontroll**

![Inställningen Utseende med färgväljare och kontrastkontroll](.wordpress-org/screenshot-8.png)


---

## Tredjepartskomponenter

- **tFPDF 1.34** – LGPL. Källkod i `lib/tfpdf/`, licens i [`lib/tfpdf/LICENSE`](lib/tfpdf/LICENSE).
- **Open Sans** – Apache License 2.0. Licens: [`lib/tfpdf/font/unifont/OpenSans_LICENSE.txt`](lib/tfpdf/font/unifont/OpenSans_LICENSE.txt).
- **Montserrat Light** – SIL Open Font License 1.1. Licens: [`lib/tfpdf/font/unifont/Montserrat_LICENSE.txt`](lib/tfpdf/font/unifont/Montserrat_LICENSE.txt).
- **DejaVu Sans Mono Bold** – Bitstream Vera-licens och DejaVu-ändringar i public domain. Licens: [`lib/tfpdf/font/unifont/DejaVu_LICENSE.txt`](lib/tfpdf/font/unifont/DejaVu_LICENSE.txt).
- **qrcode-generator 1.4.4** av Kazuhiko Arase – MIT. Källkod i `assets/qrcode.js`, licens i [`assets/qrcode.LICENSE.txt`](assets/qrcode.LICENSE.txt).

Alla ovanstående licenser är förenliga med tilläggets **GPL-2.0-or-later**. Apache 2.0 är förenlig med GPL version 3, som omfattas av "or later". Open Sans får inte distribueras under GPL i sig, men får följa med i ett GPL-tillägg när Apache-licensen och upphovsrättsnotisen följer med.

---

## Licens & författare

- **Författare:** [Lentzit AB](https://lentzit.se)
- **Licens:** GNU General Public License v2.0 or later ([LICENSE](LICENSE))
