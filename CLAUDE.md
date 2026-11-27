# Team Cool – nový web

Nový web pro **COOL TEAM s.r.o.** (catering, Cool Pub, pronájem vybavení, Hradec Králové).
Současný web: https://www.cool-team.cz/ – obsah a seznam nedostatků je v `docs/vypis-webu.md`.

## Struktura

- `index.html` – one-page web (obsah sekcí má styly inline)
- `galerie/index.html` – galerie s filtrem podle alb a prohlížečem fotek; data v `galerie/fotky.js`, fotky v `galerie/foto/`
- `zasady-ochrany-osobnich-udaju/index.html` – GDPR + cookies (kotva `#cookies`)
- `poptavka.php` – odeslání poptávkového formuláře e-mailem; nastavení v `config.php` (vzor `config.example.php`, `config.php` není v gitu)
- `assets/site.css`, `assets/site.js` – společné pro všechny stránky: hlavička, mobilní menu, patička, cookie lišta, mapa, formulář
- `assets/fonts/` – Poppins hostovaný lokálně (žádné volání Google Fonts → není potřeba souhlas)
- `assets/foto/` – fotky do sekce Cool Pub
- `tools/pripravit-fotky.py` – převod fotek do galerie (WebP 640 px + 1600 px, generuje `galerie/fotky.js`)
- `robots.txt`, `sitemap.xml`, `.htaccess` (Apache: zakáže přístup k config/docs/tools, kešování)
- `docs/vypis-webu.md` – výpis obsahu současného webu + nápady, co přidat

Bez build kroku. Statické stránky jdou otevřít rovnou; formulář potřebuje PHP:
`php -S 127.0.0.1:8000` (lokálně `mail()` nic neodešle, pokud není nastavený sendmail).

Odkazy mezi stránkami jsou relativní (`galerie/`, `../#kontakt`), aby web fungoval i z podsložky.
Hlavička, patička a cookie lišta jsou ve všech třech HTML souborech zkopírované – při změně upravit všude.

## Značka

- Zelená: **#99D944** (tlačítka, ikony, plochy). Pozor: na bílém nepoužívat jako barvu textu – nečitelné.
  Starý web uvádí theme-color #8BD516 – v `<meta name="theme-color">` je zatím #99D944, rozhodnout.
- Text/odkazy v zelené: **#2F5A0C** (hover #1E3D06)
- Černá: **#111111**, tmavé karty **#1E211B**
- Světlé plochy: **#F3F9EA**, **#F6F9F1**, rámečky **#ECEFE6** / **#D5DBCC**
- Šedé texty: **#3F443A**, na tmavém **#C4C9BE** / **#D3D7CE**
- Písmo: **Poppins** (400/500/600/700), hostované lokálně v `assets/fonts/`
- Nikdy nepoužívat fonty s tečkovanou nebo přeškrtnutou nulou (např. IBM Plex Mono).
- Logo: `logo-dark-text.png` na světlém pozadí, `logo-white-text.png` na tmavém (hero s videem).
- Ikony: jednoduché stroke SVG (24×24, stroke-width 2), žádné emoji.

## Sekce (kotvy)

`#home` (top) · hero s videem · `#onas` · `#catering` · `#cool-pub` · `#nasi-klienti` · `#pronajem` · `#kontakt` · `#nezavazna-poptavka` · patička.
Podstránky: `galerie/` (filtr alb jde i přes URL, např. `galerie/#svatby`) a `zasady-ochrany-osobnich-udaju/`.

## Hero video

`assets/hero.mp4` – sestřih z akcí, zkrácený na 9,3 s (bez závěrečného loga), bez zvuku, H.264 + faststart.
Přehrává se automaticky, ztlumené, ve smyčce; přes něj je tmavá vrstva rgba(10,12,8,0.55).
Při `prefers-reduced-motion` se nepřehrává (zůstane poster).

## Galerie – jak přidat fotky

1. Originály dát do `foto-zdroj/<album>/` (složka není v gitu). Alba: `svatby`, `rauty`, `grill-party`,
   `firemni-akce`, `eventy`, `oslavy`, `stankovy-prodej`, `cool-pub`, `z-akci` (seznam je v `ALBA` ve skriptu).
2. Popisky: z názvu souboru (`01-raut-hotel.jpg` → „Raut hotel“), nebo `popisky.txt` ve složce alba (`soubor.jpg = Popisek`).
3. `python3 tools/pripravit-fotky.py` (vyžaduje Pillow) – přegeneruje `galerie/foto/` a `galerie/fotky.js`.
Filtry se zobrazí jen u alb, která mají fotky (a jen když je alb víc než jedno).

**Teď jsou v galerii (album „Z akcí“) a v sekci Cool Pub jen snímky vytažené z hero videa** – nahradit
skutečnými fotkami (ze současného webu `/img/galerie/fota-2025/`; ze sandboxu nebyl web dostupný).

## Poptávkový formulář

- `poptavka.php` posílá e-mail přes PHP `mail()` na `info@cool-team.cz`, Reply-To = e-mail zákazníka.
- Antispam: honeypot (pole `web`), min. 3 s od načtení stránky, max. 5 poptávek/hod z jedné IP.
- Cloudflare Turnstile: zapnout = tajný klíč do `config.php` + veřejný klíč do `data-sitekey` u `.cf-turnstile` v `index.html`.
- Bez JS formulář funguje taky (PHP přesměruje zpět s `?poptavka=odeslano|chyba`).
- Odesílatel (`from`) musí být adresa na doméně webu (SPF), jinak poptávky padají do spamu – ověřit u hostingu.

## Cookies

`assets/site.js` → `window.CoolConsent`. Kategorie: `externi` (mapa Google – načte se až po souhlasu
nebo po kliknutí „Zobrazit mapu“), `analytika` (zatím nic). Měření později přidat přes
`CoolConsent.on('analytika', fn)` a doplnit nástroj do tabulky v zásadách. Volba je v localStorage `coolteam-cookies-v1`.

## Placeholdery k doplnění (v textu v [hranatých závorkách])

- [XXX] akcí ročně
- [ADRESA PUBU]
- [TELEFON] · [E-MAIL] u Ivana Kavana a Tomáše Valáška
- [Logo klienta] × 6
- [Foto – interiér pubu / terasa / bar] – fotky jsou na současném webu v `/img/galerie/fota-2025/`
- Zásady ochrany osobních údajů: [DATUM ÚČINNOSTI], [ZÁPIS V OBCHODNÍM REJSTŘÍKU], [DOBA] uchování poptávek,
  [NÁZEV POSKYTOVATELE] hostingu a účetní; odstavec o Turnstile smazat, pokud se nezapne. Nechat zkontrolovat právníkem.

## TODO

- [x] Podstránka `galerie/` (alba podle typu akce, lazy loading, WebP)
- [x] Odesílání poptávkového formuláře + antispam (honeypot, časová kontrola, limit na IP, volitelně Turnstile)
- [x] Stránka Zásady ochrany osobních údajů + cookie lišta
- [x] Mobilní hamburger menu (pod 980 px)
- [x] SEO: title/description na „catering Hradec Králové“, strukturovaná data LocalBusiness, OG tagy, sitemap, robots
- [ ] Doplnit skutečné fotky (galerie, Cool Pub) a loga klientů – teď snímky z videa / placeholdery
- [ ] Nasazení: vytvořit `config.php`, ověřit, že hosting má PHP + funkční `mail()`, otestovat doručení poptávky
- [ ] Rozhodnout theme-color (#99D944 vs. #8BD516)
- [ ] Po nasazení: Google Search Console (odeslat sitemap), propojit Google Business profil

## Git

- Po dokončení každého úkolu commitnout a pushnout do `main` (výslovné přání majitele repozitáře).
- Push do `main` spustí `.github/workflows/pages.yml` → nasazení na GitHub Pages (https://maxkunc.github.io/coolteam/).
  Na Pages se nepublikuje `docs/`, `tools/`, `CLAUDE.md`, `*.php`, `.htaccess`. Pages neumí PHP → formulář tam neodesílá.
