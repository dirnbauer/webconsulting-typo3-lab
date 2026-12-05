# Film scratch site design system

Version: 2026.1
Owner: unresolved (scratch site of the skill films)
Reviewed: 2026-12-05
Scope: web (TYPO3 14.3.12 with Desiderio, preset b6G5977cw)

## Main message and brand attitude

- Main message: unresolved: the scratch site has no brand message; the page documents what the theme implements.
- Voice: plain and factual; every statement traces to computed styles or the built CSS.
- Avoid: claims about a brand that the implementation does not carry.

## Logo

- Master asset: none in this site (the theme's default header shows no project logo). Unresolved.

## Color and contrast

- Protected brand role: none separate; brand and action are both `--primary` (#1D1D16).
- Functional roles: ink #0C0C09, muted ink #70705B, canvas #FFFFFF, surface #FFFFFF, focus ring #565649, border #E8E8E3, destructive #DD0116.
- Contrast evidence: ink on canvas 19.59:1; muted ink on canvas 5.05:1; button label on primary 16.94:1; focus ring on canvas 7.44:1; destructive on canvas 5.13:1.
- Decision: the border (1.23:1 on canvas) must never be the only boundary of a control; inputs use `--input` instead.
- Dark scheme: values in `tokens.json` → `dark_scheme`.
- Print conversions: unresolved.

## Typography

- Display and body: JetBrains Mono Variable (headings weight 800; body 16 px / 24 px), self-hosted woff2 from the Vite build.
- Licence and embedding: SIL OFL 1.1 according to the font project; owner to confirm.

## Foundations

- Spacing: 4 px base; scale 4, 8, 12, 16, 24, 32, 48, 64.
- Radius: `--radius` .625rem.
- Control heights: `--d-control-h` 2rem, 2.25rem, 2.5rem.
- Focus: 3 px ring in `--ring`; targets at least 24 px, 44 px preferred.

## Components and TYPO3 Content Blocks

Desiderio's 244 Content Blocks elements on semantic tokens (no raw colours, see the colour scan of the same day). This page is the content element `film/design-system`.

## Imagery and signature

Unresolved: the scratch site has no images. The PDF uses deterministic vector artwork built from the tokens.

## Accessibility and media

Contrast pairs above; headings in order; downloads as plain links; source documents in `details`. PDF/UA not done.

## Sources, generation, and change policy

`tokens.json` and `design.md` in `EXT:film_site/Resources/Public/Documents/DesignSystem/`; the page partial and the PDF are generated from them (`build-styleguide.py`); `audit_design_tokens.py` must pass.

## Creator credit

Built with the typo3-design-system-page skill. (The skill's Webconsulting credit with logo is left out: this is a scratch site, not a client deliverable.)
