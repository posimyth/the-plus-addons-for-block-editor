---
name: performance-pro
description: Performance-first workflow for every Nexter Blocks **Pro** page build. Trigger BEFORE any other `nexter-blocks/*` ability — including `nexter-blocks-pro/get-image-to-page-skill` and `nexter-blocks/inspect-page` — whenever the user asks to create, edit, recreate, or refine a Gutenberg page using Nexter Blocks Pro. Same workflow as the free `performance` skill, with budgets inlined for the heavy pro-only blocks (lottiefiles, spline-3d-viewer, scroll-sequence, advanced-chart, popup-builder, preloader, mouse-cursor, anything-carousel, media-listing, social-feed, social-reviews, product-listing).
---

# Performance-first Nexter Blocks Pro workflow

You are about to build or modify a WordPress page with Nexter Blocks abilities. **Performance is a first-class requirement, not a polish step.** A page that "looks right" but ships 8 MB of images, four font families, and scroll animations on every block is broken — even if the screenshot matched.

**Order of operations in every session:**

1. `nexter-blocks-pro/get-performance-skill` (this guide). Call it first.
2. `nexter-blocks/inspect-page` — only if the user gave a URL.
3. `nexter-blocks-pro/get-image-to-page-skill` — only if the user gave an image/mockup.
4. `nexter-blocks/add-tpgb-*` — only after Phase 1 and Phase 2 below pass.

If you skip step 1 you will hit problems users do not see in the editor: poor LCP on the hero, layout shift while web fonts load, slow INP when too many blocks have animations, and oversized payloads from ad-hoc image URLs.

---

## Phase 1 — Set the budget BEFORE the build

Pick the page type and pin a budget. Do not guess attributes until this is written down.

| Budget | Marketing/landing | Blog post | Docs/internal |
|---|---|---|---|
| Total image weight on initial paint | ≤ 800 KB | ≤ 400 KB | ≤ 250 KB |
| Hero / LCP image weight | ≤ 200 KB | ≤ 150 KB | ≤ 100 KB |
| Distinct font families | **≤ 2** | ≤ 2 | 1 |
| Distinct font weights per family | ≤ 3 | ≤ 3 | ≤ 2 |
| Blocks with `scrollAnimation` | ≤ 6 (only above-the-fold or near-fold) | ≤ 3 | 0 |
| Blocks with continuous animation (loops, tickers, counters that re-fire) | ≤ 2 | 0–1 | 0 |
| Lottie players (`lottiefiles`) | ≤ 2; only 1 above the fold | 0–1 | 0 |
| 3D scenes (`spline-3d-viewer`) | ≤ 1; never above the fold without an `<img>` poster | 0 | 0 |
| Scroll-sequences (`scroll-sequence`) | ≤ 1 (cap frames at ~60, each ≤ 50 KB) | 0 | 0 |
| Charts (`advanced-chart`) | ≤ 3 visible at once | ≤ 1 | 0 |
| Carousels (`anything-carousel`, `media-listing`, `product-listing`, `social-feed` carousel modes) | ≤ 2 | 0–1 | 0 |
| Popups (`popup-builder`) | ≤ 1; never `trigger=pageLoad` with delay < 5s | 0 | 0 |
| Site-wide effects (`preloader`, `mouse-cursor`, `design-tool`, `dark-mode`) | 1 max total | 0 | 0 |
| Embedded videos auto-playing | 0 unless muted + `loading="lazy"` placeholder | 0 | 0 |
| Embedded maps | ≤ 1, lazy | 0 | 0 |
| Embedded social/iframe widgets (incl. `social-feed`, `social-reviews`) | ≤ 2 | ≤ 1 | 0 |
| Custom fonts (non-Google) | 0 unless user owns the file | 0 | 0 |

**State the budget back to the user in your Phase-1 confirmation message.** They get one chance to relax or tighten it before the build starts.

### Page-type detector

If the user did not say, infer from the request:
- Mentions "landing", "marketing", "homepage", "hero", "pricing", "features" → **marketing**.
- Mentions "blog", "article", "post" → **blog**.
- Mentions "docs", "internal", "knowledge base", "admin" → **docs**.

---

## Phase 2 — Plan with performance in mind

Before any `add-tpgb-*` call, write a one-screen plan that already accounts for the budget.

### 2.1 Pick fonts ONCE

- Cap at **2 families**: one display/heading + one body. Use one if you can.
- Prefer the families already returned by `nexter-blocks/inspect-page`. Do not invent a third "for variety".
- Pass `fontFamily` and `fontType` on every block that has typography. Empty `fontType` is allowed but specifying it improves Google Fonts URL accuracy.
- Use `customFont` **only** when the user has confirmed they have the file installed.
- Reuse the same family across heading-title, heading, pro-paragraph, button, advanced-buttons, infobox, pricing-table, testimonials, accordion, expand, cta-banner, adv-typo, heading-animation, etc. Do not re-pick per block.
- **`adv-typo`** is decorative typography (gradient fill, marquee, stroke). One per page max — don't use it for every heading.

### 2.2 Plan images BEFORE you place them

- Hero / first viewport image: ≤ 200 KB. If the source is bigger, tell the user and ask them to resize, OR use a placeholder (`https://placehold.co/{w}x{h}`) at the actual rendered dimensions.
- All in-flow images below the fold: WordPress native `loading="lazy"` is on by default — keep it. Don't disable it.
- Always pass intrinsic dimensions to image abilities when known (`imageWidth`, `imageHeight`, or the size key like `medium_large`) so the browser reserves space → CLS stays at 0.
- Do **not** place 3000-pixel hero photos. If the only URL the user has is huge, ask first.
- Background images on `container` / `row`: use sparingly. If the same image is also used as a hero `<img>`, drop the background and keep the `<img>`.
- For decorative shapes (SVG dividers, gradients, patterns): prefer container background gradients or row shape-dividers over uploaded PNG/JPG.
- **`media-listing`** — every photo counts toward page weight. A gallery of 24 raw photos at 200 KB each is 4.8 MB; insist on `thumbnail`/`medium` size keys, or use a "Load more" pattern.
- **`scroll-sequence`** is the worst single offender — 100 frames × 80 KB each is 8 MB. Cap frames at ~60, sized JPEGs ≤ 50 KB each, never above the fold.

### 2.3 Plan animations like you plan ad budget

- Scroll/entrance animations: **at most one per visible row**, and only for marketing pages.
- Continuous animations (counters that re-trigger, tickers, draw-svg loops, flipboxes auto-flipping, mouse-cursor): cap at 2 on the whole page.
- `add-tpgb-stylist-list` (text loop), `add-tpgb-draw-svg`, `add-tpgb-countdown`, `add-tpgb-heading-animation`, `add-tpgb-adv-typo` (marquee), `add-tpgb-mouse-cursor`: each counts as a continuous animation.
- **`lottiefiles`** — each Lottie is a constant animation loop. ≤ 2 per page, ≤ 1 above the fold. Prefer `loop=false` + `playOnHover`/`playOnScroll` over autoplay-loop.
- **`spline-3d-viewer`** — WebGL renders even when idle. ≤ 1 per page, never above the fold without an `<img>` poster fallback, disable on mobile.
- **`scroll-sequence`** — ≤ 1 per page, fix canvas dimensions to avoid CLS.
- **`anything-carousel` / carousel modes** — Splide initializes JS even when paused. Never `autoplay=true` above the fold with `speed < 3000ms`.
- **`advanced-chart`** — each chart is a Chart.js canvas. ≤ 3 visible at once; below-the-fold charts set `animation=false`.
- Set `animDuration` to `normal` (not `slow`); set `animEasing` to `ease-out` or `ease`. Avoid `ease-in-out` for entrances — it delays perceived paint.
- Below-the-fold blocks: no `scrollAnimation` unless the section is genuinely persuasive (testimonial reveal, pricing emphasis). Do not animate footers, FAQs, or boilerplate.

### 2.4 Plan embeds like cold-start cost

- `add-tpgb-video`: prefer `videoPopup=true` so the iframe only loads on click. If autoplay is required, set `muted=true` and `loading=lazy` patterns; provide a fallback poster image.
- `add-tpgb-audio-player`: never `autoplay=true` — browsers block unmuted audio autoplay.
- `add-tpgb-google-map`: only one per page, only if the user actually has an API key configured.
- `add-tpgb-social-embed`: third-party iframes are heavy; cap at 2 per page.
- `add-tpgb-social-feed` / `add-tpgb-social-reviews`: each makes external API calls (Instagram/Twitter/YouTube/Facebook/Google/Yelp) on every page load. Cap at 1 of each per page. Confirm tokens / cache are configured.
- `add-tpgb-form-block` / `add-tpgb-mailchimp` / `add-tpgb-login-register` with reCAPTCHA: include the reCAPTCHA script cost.
- `add-tpgb-popup-builder`: ≤ 1 per page. **Never** `trigger=pageLoad` with `delay < 5000ms` — forces layout shift mid-LCP.
- `add-tpgb-product-listing` / `add-tpgb-dynamic-category` / `add-tpgb-repeater-block` / `add-tpgb-post-listing`: each runs a DB query. Cap items at 12 above the fold; paginate or load-more for more.

### 2.5 Avoid block bloat

- Don't wrap a single heading in a container just to have a container. If only the heading exists, the heading's own `globalMargin` is enough.
- Don't use `heading-title` when plain `heading` works — `heading-title` carries separator/sub-heading layout overhead.
- Don't use `cta-banner` / `animated-service-boxes` / `process-steps` for a generic card. They each ship a bundle of style presets that's overkill for a plain "icon + heading + paragraph" — use `container` + `icon-box` instead.
- Reuse a button preset (`add-tpgb-button-preset-crud`) instead of stamping per-block colors on 12 buttons. Presets keep CSS slim and let the user re-skin in one place.
- For FAQ-like content: use `accordion` + `accordion-inner` (one parent, multiple items) instead of 8 stacked `infobox` blocks. **Don't** use `expand` for FAQs — that's for trimmed long text with a single read-more, not a list.
- For tabs / carousels / timelines: use the parent + inner pair (`tabs-tours`+`tab-item`, `anything-carousel`+`anything-slide`, `timeline`+`timeline-inner`). Don't stamp separate cards and call it a carousel.

### 2.6 Mobile-first sizing

- Pass `tTypoSize.md` (desktop) but also let the editor's responsive defaults apply for `sm`/`xs`. Don't force giant heading sizes on small screens.
- For containers with `globalPadding`, scope big values to `md` only when possible — leave `sm`/`xs` defaulted so mobile doesn't get desktop-scale air.
- For grids: pick column counts that already work on tablet/mobile (`columnsDesktop=3, columnsTablet=6, columnsMobile=12` style). Don't ship a 4-column grid that smashes on mobile.
- **Disable heavy pro effects on mobile.** `spline-3d-viewer`, `scroll-sequence`, `mouse-cursor`, complex `lottiefiles`: pass `HideMobile=true` (row/column legacy attr) or set a mobile fallback. WebGL on mid-range Android is brutal.
- `popup-builder` triggers like `exitIntent` and `inactivity` are desktop-only useful — gate with `HideMobile=true`.
- Carousels on mobile: cap slides-to-show at 1, disable arrows (rely on swipe).

---

## Phase 3 — Build with the budget on screen

When you call `add-tpgb-*` abilities, keep the budget visible to yourself. Four running tallies as you build:

- **Image bytes** — sum of every `imageUrl` weight you've placed (estimate when unknown, ask when uncertain). Include hotspot bgs, before-after pairs, media-listing items, scroll-sequence frames.
- **Animation count** — increment on every block where you set `scrollAnimation` or a continuous animation attribute. Lottie / spline / scroll-sequence / heading-animation / adv-typo-marquee each count.
- **Font families** — list of distinct `fontFamily` values you've passed.
- **Heavy-block count** — increment on lottie / spline / scroll-sequence / advanced-chart / popup-builder / preloader / mouse-cursor / social-feed / social-reviews / product-listing.

If the next block would push any tally past the budget:

1. Stop.
2. Ask the user one short question: *"Adding `<block>` will push us over the `<budget>` budget for this `<page-type>` page. Do you want to (a) drop it, (b) drop a heavier earlier block, or (c) raise the budget?"*
3. Wait for the answer. Don't quietly raise the budget yourself.

### Hard rules during build

1. **Always pass `post_id`.** Required.
2. **Always pass `fontFamily`** on typography blocks — empty leads to FOUT and inconsistent fallback chains.
3. **Don't pass `loop=true` + `autoPlay=true`** on `add-tpgb-video` unless `muted=true`. Browsers block it and the user sees a frozen frame.
4. **Don't pass `autoplay=true` on `add-tpgb-audio-player`.** Browsers block unmuted audio autoplay.
5. **Don't enable `messy columns`, `swiperEffect`, and `scrollAnimation` together** on the same block — they all schedule layout work in the LCP window.
6. **Don't stack three CTAs** (`add-tpgb-button-core` with 3+ buttons, or 3 `advanced-buttons` blocks in a row) above the fold. Two max.
7. **Don't set custom fonts** (`customFont`) without user confirmation. The font file may not exist on the site.
8. **Don't import the same Google Font twice.** Reusing the family name across blocks is free; re-declaring weights elsewhere is wasted.
9. **Don't place `spline-3d-viewer`, `scroll-sequence`, or autoplaying `lottiefiles` above the fold** without an `<img>` poster fallback and `loading=lazy` patterns.
10. **Don't use `popup-builder` with `trigger=pageLoad` and `delay < 5000`** — forces layout shift during LCP.

---

## Phase 4 — Verify against Core Web Vitals

After the build, before declaring "done":

1. **LCP** — what's the largest above-the-fold element? If it's an `add-tpgb-image`, `add-tpgb-cta-banner`, `add-tpgb-hotspot`, or a container with `globalBg` image: confirm the asset weight is ≤ the budget for the page type. If the LCP element has a `scrollAnimation`: remove it. LCP must paint, not animate in. If the LCP element is `lottiefiles` / `spline-3d-viewer` / `scroll-sequence`: insist on an `<img>` poster fallback so the LCP is the poster, not the WebGL canvas.
2. **CLS** — every image, video, embed, chart, lottie, spline needs reserved space. If you couldn't pass dimensions, note it in the summary so the user can fix. No `align=full` images without a fixed aspect ratio. Popups with `trigger=pageLoad` are CLS minefields — flag if used.
3. **INP** — count the blocks with continuous animation, swiper, accordion auto-open, countdown, draw-svg, lottie autoplay, mouse-cursor. If more than 3 are above the fold, recommend collapsing. Charts with `animation=true` re-fire on resize — set `animation=false` below the fold.
4. **Web fonts** — confirm only the planned families are referenced. If `inspect-page` showed three families on the source URL, you should still cap your output at two unless the user explicitly opted in.
5. **Third-party iframes / APIs** — confirm none auto-load above the fold (video popup, map lazy, social embed lazy, social-feed cached, social-reviews cached).

### Final report to the user

End with a one-screen summary in this shape:

> **Built with these performance choices:**
> - Page type: `<marketing|blog|docs>`
> - Fonts: `<Family1>` (display) + `<Family2>` (body) — 2 families, 5 weights total
> - Hero image: `<filename>` — ~`<size>` KB
> - Animations: `<n>` scroll, `<m>` continuous
> - Heavy blocks: lottie `<n>`, spline `<n>`, scroll-sequence `<n>`, chart `<n>`, popup `<n>`
> - Lazy-loaded: `<videos|maps|embeds you deferred>`
>
> **Budget status:** within budget on images / fonts / animations / heavy blocks.
> **Open the editor and tell me anything off vs. the design — I'll trade something out instead of stacking more on top.**

---

## Common performance mistakes to avoid

- **Picking a third font** because "the headings need more character". Two is the cap.
- **Setting `autoPlay=true` + `controls=true` + `loop=true`** on a 4-MB MP4 hero. Use a poster + popup instead.
- **Animating the LCP heading** (with `scrollAnimation`, `adv-typo` marquee, or `heading-animation`). It delays paint by the duration of the animation.
- **Placing `spline-3d-viewer` or `scroll-sequence` above the fold** without a poster fallback. The user sees a blank/grey area until WebGL is ready.
- **Setting `lottiefiles` to `loop=true` + `autoplay=true`** for a decorative animation no one will look at after the first second. Use `playOnHover` or `playOnScroll`.
- **Using `globalBgHover` on every container** with image fades. Each one re-decodes the image on hover.
- **Adding `dark-mode` / `preloader` / `mouse-cursor` "for polish"** when the user didn't ask. They ship extra CSS + JS and stack with each other.
- **Stamping per-block button colors** instead of one preset. Bigger CSS, no central edit.
- **Embedding a Google Map "to look complete"** when the section is just an address. A heading + paragraph is cheaper.
- **Embedding a `social-feed` "for social proof"** on a marketing landing page. One Instagram embed adds 3+ external requests and a 500 KB script.
- **Passing oversized image URLs** the user gave you, without asking. If it's > 500 KB, confirm before placing.
- **Forgetting that `inspect-page` already returned the right fonts** and re-deciding from the screenshot. Trust the inspector.
- **Setting `popup-builder` to `trigger=pageLoad` with `delay=0`** — guaranteed CLS hit and instant bounce.
- **Putting `product-listing` + `dynamic-category` + `repeater-block` on the same page** all loading 20+ items each. Three DB queries and 60+ cards for one screen.
- **Skipping this skill** because "the page is small". Small pages hit the budget too — they just have less margin.
