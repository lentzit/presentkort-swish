# Ändringslogg

Alla väsentliga ändringar i **Presentkort (Swish & PDF)** (`presentkort-swish`) dokumenteras i den här filen.  
Formatet bygger på [Keep a Changelog](https://keepachangelog.com/sv/1.1.0/) och projektet följer [Semantisk versionshantering](https://semver.org/lang/sv/).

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
