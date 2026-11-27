# Team Cool – nový web

Nový web pro **COOL TEAM s.r.o.** (catering, Cool Pub, pronájem vybavení, Hradec Králové).
Současný web: https://www.cool-team.cz/ – obsah a seznam nedostatků je v `docs/vypis-webu.md`.

## Struktura

- `index.html` – celý one-page web (statický HTML, styly inline, malý skript na konci)
- `assets/` – logo (dvě verze), hero video, poster videa
- `docs/vypis-webu.md` – výpis obsahu současného webu + nápady, co přidat

Bez build kroku – stačí otevřít `index.html` nebo spustit `npx serve .` / `python3 -m http.server`.

## Značka

- Zelená: **#99D944** (tlačítka, ikony, plochy). Pozor: na bílém nepoužívat jako barvu textu – nečitelné.
  Starý web uvádí theme-color #8BD516 – zatím nepoužito, rozhodnout.
- Text/odkazy v zelené: **#2F5A0C** (hover #1E3D06)
- Černá: **#111111**, tmavé karty **#1E211B**
- Světlé plochy: **#F3F9EA**, **#F6F9F1**, rámečky **#ECEFE6** / **#D5DBCC**
- Šedé texty: **#3F443A**, na tmavém **#C4C9BE** / **#D3D7CE**
- Písmo: **Poppins** (400/500/600/700) z Google Fonts
- Nikdy nepoužívat fonty s tečkovanou nebo přeškrtnutou nulou (např. IBM Plex Mono).
- Logo: `logo-dark-text.png` na světlém pozadí, `logo-white-text.png` na tmavém (hero s videem).
- Ikony: jednoduché stroke SVG (24×24, stroke-width 2), žádné emoji.

## Sekce (kotvy)

`#home` (top) · hero s videem · `#onas` · `#catering` · `#cool-pub` · `#nasi-klienti` · `#pronajem` · `#kontakt` · `#nezavazna-poptavka` · patička.
Galerie je samostatná podstránka `/galerie/` – zatím neexistuje.

## Hero video

`assets/hero.mp4` – sestřih z akcí, zkrácený na 9,3 s (bez závěrečného loga), bez zvuku, H.264 + faststart.
Přehrává se automaticky, ztlumené, ve smyčce; přes něj je tmavá vrstva rgba(10,12,8,0.55).

## Placeholdery k doplnění (v textu v [hranatých závorkách])

- [XXX] akcí ročně
- [ADRESA PUBU]
- [TELEFON] · [E-MAIL] u Ivana Kavana a Tomáše Valáška
- [Logo klienta] × 6
- [Foto – interiér pubu / terasa / bar] – fotky jsou na současném webu v `/img/galerie/fota-2025/`
- [Mapa]

## TODO

- [ ] Podstránka `galerie/` (alba podle typu akce, lazy loading, WebP)
- [ ] Odesílání poptávkového formuláře (zatím jen `preventDefault` + hláška) + antispam (Turnstile/reCAPTCHA)
- [ ] Stránka Zásady ochrany osobních údajů + cookie lišta
- [ ] Mobilní hamburger menu (teď se menu jen zalamuje)
- [ ] SEO: title/description na „catering Hradec Králové“, strukturovaná data LocalBusiness
- [ ] Doplnit skutečné fotky a loga klientů
