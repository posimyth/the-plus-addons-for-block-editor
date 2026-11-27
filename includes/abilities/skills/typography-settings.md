---
name: typography-fix
description: Authoritative recipe for applying fontWeight and textDecoration on every Nexter Blocks (free + pro) typographic block. Read this BEFORE adding any block that needs a non-default font weight or any text decoration. Every typography-bearing add-tpgb-* ability accepts fontWeight and textDecoration as top-level parameters — pass them directly. A typography group is only built when it is switched on (enableTypography, one enable<Group>Typo per group, or a …TypoSize input on the few Free blocks that have no switch), and with no group built the top-level params are silently ignored. Pro blocks additionally accept per-group <prefix>Weight / <prefix>Decoration (e.g. titleTypoWeight, descTypoDecoration) for fine-grained control; setting any of them builds that group. The settings raw override is deep-merged, so you only pass the keys that change. Always pass the EXACT structure documented here — do not invent keys like `weight` or place fontWeight outside fontFamily.
---

# Typography — fontWeight & textDecoration (Pro)

This guide is deterministic. Follow it whenever the user asks for a non-default font weight (anything other than 400 / Regular) or any text decoration on a Nexter Blocks (free or pro) block.

## Background

Each Nexter Blocks block stores typography under one or more per-element camelCase attribute keys: `tTypo`, `titleTypo`, `texTyp`, `contentTypo`, `numTypo`, `priceTypo`, `subtitleTypo`, etc. Inside that object:

- `fontFamily` is a nested object — **fontWeight lives inside fontFamily**, NOT as a sibling.
- `textDecoration` is a sibling of `fontFamily` directly under the typo key.

The single most common AI mistake is putting `weight` or `fontWeight` at the wrong level. The correct shape is fixed — see the reference below and never deviate.

---

## Decision tree — pick the lowest-numbered path that applies

### Path 1 (preferred, default) — top-level params on the block

**Every typography-bearing `add-tpgb-*` ability accepts these as proper top-level parameters:**

| Parameter | Purpose |
|---|---|
| `fontFamily` | Google Fonts family name (or empty to inherit). |
| `fontType` | Google Fonts category — `sans-serif`, `serif`, `display`, `handwriting`, `monospace`. |
| `customFont` | Non-Google font name. Overrides fontFamily. |
| `fontWeight` | `"100"`–`"900"` as a string. Embedded inside every typo group's `fontFamily.fontWeight`. |
| `textDecoration` | `none` / `underline` / `overline` / `line-through`. Stamped onto every typo group as a sibling of `fontFamily`. |

**Switch the group on first (Free blocks).** A typography group is only built when it is switched on. If no group is built, the top-level `fontFamily` / `fontType` / `customFont` / `fontWeight` / `textDecoration` are silently ignored: the call succeeds, but no font rule reaches the front end.

- **Single-group blocks** (heading, button, button-core): pass `enableTypography: true`. Blockquote has `enableTypography` for the quote and `enableAuthorTypo` for the author.
- **Multi-group blocks:** pass one `enable<Group>Typo` per group you want styled (for example `enableTitleTypo`, `enablePriceTypo`). A size such as `titleTypoSize` is optional: with none, only the font-size rule is left out. The exact switch for every group is in the Free table below; a few are irregular (breadcrumbs `enableTypo`, data-table `enableHeaderTypo` / `enableBodyTypo`, post-content `enableTextTypo`, progress-tracker `enablePercentageTypo`).
- **Free blocks with no switch** (social-icons, stylist-list, switcher, tabs-tours, team-listing, testimonials, video): a group is built when its `…TypoSize` input is set to a size greater than 0 (the input names are in the table). On testimonials the `readTypo` group also needs `readBtnTypoSize` to be something other than 14.
- **Presets:** on a Free block that takes a button preset, the preset styles the button, so the button's own typography switch is ignored when the preset is passed: `add-tpgb-button` and `add-tpgb-button-core` (`buttonPreset`; the whole button is preset-styled), `add-tpgb-flipbox` (`backButtonPreset`, `backBtnTypo`), `add-tpgb-form-block` (`buttonPreset`, `btnTypo`), `add-tpgb-post-listing` (`buttonPreset`, `butTypo`) and `add-tpgb-infobox` (`ctaButtonPreset`, `cBtnTypo`, which then takes the preset's typography). The other typography groups on those blocks are unaffected.
- **Pro blocks** build a group from the per-group inputs in Path 1b (any of them, or the enable flag, builds that group).

For multi-group blocks the top-level value is applied uniformly to every group that is built. That's almost always what the user wants. Use Path 1b or Path 2 only when groups must differ.

**Example — heading bold + underline:**
```json
{
  "ability_name": "nexter-blocks/add-tpgb-heading",
  "parameters": {
    "post_id": 123,
    "title": "Our Mission",
    "tTag": "h1",
    "enableTypography": true,
    "fontFamily": "Poppins",
    "fontType": "sans-serif",
    "fontWeight": "700",
    "textDecoration": "underline"
  }
}
```

**Example — pricing-table title + price bold:**
```json
{
  "ability_name": "nexter-blocks/add-tpgb-pricing-table",
  "parameters": {
    "post_id": 123,
    "enableTitleTypo": true,
    "titleTypoSize": 24,
    "enablePriceTypo": true,
    "priceTypoSize": 40,
    "fontFamily": "Inter",
    "fontType": "sans-serif",
    "fontWeight": "700"
  }
}
```

→ `titleTypo` and `priceTypo` (the two groups that are switched on) get Inter 700. A group left switched off is not created and keeps the block's default. Without any `enable…Typo` input this call would save fine but style nothing.

### Path 1b (PRO blocks only) — per-group `<prefix>Weight` and `<prefix>Decoration`

Pro abilities that use the `tpgbp_mcp_typo_attr` pattern (most of them — cta-banner, timeline, process-steps, social-feed, expand, coupon-code, animated-service-boxes, dynamic-category, mailchimp, etc.) also expose per-group typography fields:

| Param shape | Example |
|---|---|
| `<prefix>Size` | `titleTypoSize: 32` |
| `<prefix>Weight` | `titleTypoWeight: "700"` |
| `<prefix>Style` | `descTypoStyle: "italic"` |
| `<prefix>Transform` | `subtitleTypoTransform: "uppercase"` |
| `<prefix>Decoration` | `descTypoDecoration: "underline"` |
| `<prefix>Height` + `<prefix>HeightUnit` | `titleTypoHeight: "1.2"` |
| `<prefix>Spacing` + `<prefix>SpacingUnit` | `descTypoSpacing: "-0.5"` |
| `<prefix>Preset` | `titleTypoPreset: "1"` |
| `enable<Prefix>` | `enableTitleTypo: true` |

Setting **any** of these (the enable flag, a size above 0, a preset, weight, style, transform, decoration, height or spacing) builds that group on its own; you do not need the enable flag as well. Use these when groups must differ. Per-group params override the shared top-level fontWeight/textDecoration.

**Example — cta-banner with title 700 bold, descTypo 300 italic underline:**
```json
{
  "ability_name": "nexter-blocks/add-tpgb-cta-banner",
  "parameters": {
    "post_id": 123,
    "fontFamily": "Inter",
    "fontType": "sans-serif",
    "titleTypoWeight": "700",
    "descTypoWeight": "300",
    "descTypoStyle": "italic",
    "descTypoDecoration": "underline"
  }
}
```

All abilities (Free and Pro) register under the `nexter-blocks/` namespace. `nexter-blocks-pro/...` is not a valid ability name.

### Path 2 — `settings` raw override (different settings per group; Free and Pro blocks)

When a block needs per-group differences and has no per-group `<prefix>Weight` params (every Free block), pass the groups that differ through the `settings` raw override. Keys are preserved in camelCase, so `settings.titleTypo` stays `titleTypo` and Nexter Blocks reads it. This works on Pro blocks too.

`settings` is **deep-merged** into the block after every typed input has been applied. Only the keys you name change; everything the ability already built for that group (size, family, other values) stays. Lists and plain values you send replace the existing value.

- **Group already built** (switched on with its `enable…Typo` / `enableTypography` input, built by a Free block's `…TypoSize` input, or built by a Pro per-group input): a **partial** object is enough, for example `{ "titleTypo": { "fontFamily": { "fontWeight": "700" } } }`.
- **Group not built** (nothing switched it on): the object must include `"openTypography": 1`. Without it the value is saved but the group stays off, so it produces no CSS at all, and nothing warns you.
- When unsure, include `"openTypography": 1`. It is correct in both cases.

**Example 1 — compact: pricing-table title 700 + price 900 (groups switched on, partial overrides):**
```json
{
  "ability_name": "nexter-blocks/add-tpgb-pricing-table",
  "parameters": {
    "post_id": 123,
    "enableTitleTypo": true,
    "titleTypoSize": 24,
    "enablePriceTypo": true,
    "priceTypoSize": 40,
    "fontFamily": "Poppins",
    "fontType": "sans-serif",
    "fontWeight": "400",
    "settings": {
      "titleTypo": { "fontFamily": { "fontWeight": "700" } },
      "priceTypo": { "fontFamily": { "fontWeight": "900" }, "textDecoration": "underline" }
    }
  }
}
```

→ Title: Poppins 700 at 24px. Price: Poppins 900, underlined, 40px. The size and family come from the typed inputs; `settings` changes only what it names.

**Example 2 — full objects (always valid, even when the groups are not switched on):**
```json
{
  "ability_name": "nexter-blocks/add-tpgb-pricing-table",
  "parameters": {
    "post_id": 123,
    "fontFamily": "Poppins",
    "fontType": "sans-serif",
    "settings": {
      "titleTypo": {
        "openTypography": 1,
        "size": { "md": "", "unit": "px" }, "height": "", "spacing": "",
        "fontFamily": { "family": "Poppins", "type": "sans-serif", "customFont": "", "fontWeight": "700" }
      },
      "priceTypo": {
        "openTypography": 1,
        "size": { "md": "", "unit": "px" }, "height": "", "spacing": "",
        "fontFamily": { "family": "Poppins", "type": "sans-serif", "customFont": "", "fontWeight": "900" },
        "textDecoration": "underline"
      }
    }
  }
}
```

---

## tTypo structure — the only shape you should ever output

```json
{
  "<typoKey>": {
    "openTypography": 1,
    "size": { "md": "<size or ''>", "unit": "px" },
    "height": "",
    "spacing": "",
    "fontFamily": {
      "family": "<fontFamily value>",
      "type": "<sans-serif | serif | display | handwriting | monospace>",
      "customFont": "",
      "fontWeight": "<100..900 as string>"
    },
    "textDecoration": "<'' | none | underline | overline | line-through>"
  }
}
```

### fontWeight values
| Value | Meaning |
|---|---|
| `"100"` | Thin |
| `"200"` | Extra Light |
| `"300"` | Light |
| `"400"` | Regular (default — omit if 400) |
| `"500"` | Medium |
| `"600"` | Semi Bold |
| `"700"` | Bold |
| `"800"` | Extra Bold |
| `"900"` | Black |

Always pass `fontWeight` as a **string** inside `fontFamily`. Do not put it at the `tTypo` level. Do not name the key `weight` or `font-weight` — only `fontWeight`.

### textDecoration values
`""` (inherit), `"none"`, `"underline"`, `"overline"`, `"line-through"`.

`textDecoration` is a sibling of `fontFamily` inside the typo key. Never nest it inside `fontFamily`.

---

## Per-block typo key reference

### Free blocks

Each row lists the typography keys the ability builds, with the input that switches that group on in brackets: an `enable…` boolean, or, on the blocks with no switch, a size input that must be greater than 0. Use the key exactly as written under `settings`. A group marked "switch ignored when … is set" belongs to a button: when that button preset is passed, the preset styles the button and the switch has no effect (see Path 1).

| Block ability | Typo key (switch input) |
| --- | --- |
| `add-tpgb-heading` | `tTypo` (`enableTypography`) |
| `add-tpgb-heading-title` | `titleTypo` (`enableTitleTypo`), `subTitleTypo` (`enableSubTitleTypo`), `extraTitleTypo` (`enableExtraTitleTypo`) |
| `add-tpgb-pro-paragraph` | `textTypo` (`enableTextTypo`), `titleTypo` (`enableTitleTypo`), `dcapTypo` (`enableDropCapTypo`) |
| `add-tpgb-button` | `texTyp` (`enableTypography`; switch ignored when `buttonPreset` is set) |
| `add-tpgb-button-core` | `bTypo` (`enableTypography`; switch ignored when `buttonPreset` is set) |
| `add-tpgb-accordion` | `titleTypo` (`enableTitleTypo`), `descTypo` (`enableDescTypo`) |
| `add-tpgb-blockquote` | `typography` (`enableTypography`), `authorTypo` (`enableAuthorTypo`) |
| `add-tpgb-breadcrumbs` | `bredTypo` (`enableTypo`) |
| `add-tpgb-countdown` | `counterTypo` (`enableCounterTypo`), `labelTypo` (`enableLabelTypo`), `expiryMsgTypo` (`enableExpiryTypo`) |
| `add-tpgb-dark-mode` | `beforeTypo` (`enableBeforeTypo`), `afterTypo` (`enableAfterTypo`) |
| `add-tpgb-data-table` | `ThTypo` (`enableHeaderTypo`), `TBTypo` (`enableBodyTypo`), `BtnTypo` (`enableBtnTypo`) |
| `add-tpgb-flipbox` | `titleTypo` (`enableTitleTypo`), `descTypo` (`enableDescTypo`), `backBtnTypo` (`enableBackBtnTypo`; switch ignored when `backButtonPreset` is set) |
| `add-tpgb-form-block` | `lblTypo` (`enableLabelTypo`), `inpTypo` (`enableInputTypo`), `btnTypo` (`enableButtonTypo`; switch ignored when `buttonPreset` is set), `chkRadTxtTypo` (`enableCheckboxRadioTypo`), `selTypo` (`enableSelectTypo`), `descTypo` (`enableDescTypo`), `sucTypo` (`enableSuccessTypo`) |
| `add-tpgb-image` | `icapTypo` (`enableCaptionTypo`) |
| `add-tpgb-infobox` | `cBtnTypo` (`enableCtaBtnTypo`; switch ignored when `ctaButtonPreset` is set), `titleTypo` (`enableTitleTypo`), `descTypo` (`enableDescTypo`), `textIconTypo` (`enableTextIconTypo`), `pinTextTypo` (`enablePinTypo`) |
| `add-tpgb-interactive-circle-info` | `iTitleTypo` (`enableIconTitleTypo`), `cTitleTypo` (`enableContentTitleTypo`), `cDescTypo` (`enableContentDescTypo`), `btnTypo` (`enableBtnTypo`) |
| `add-tpgb-messagebox` | `titleTypo` (`enableTitleTypo`), `descTypo` (`enableDescTypo`) |
| `add-tpgb-navigation-builder` | `menuTypo` (`enableMenuTypo`), `submenuTypo` (`enableSubmenuTypo`) |
| `add-tpgb-number-counter` | `titleTypo` (`enableTitleTypo` or `titleTypoSize` > 0), `digitTypo` (`enableDigitTypo` or `digitTypoSize` > 0), `symbolTypo` (`enableSymbolTypo`) |
| `add-tpgb-post-author` | `nameTypo` (`enableNameTypo`), `roleTypo` (`enableRoleTypo`), `bioTypo` (`enableBioTypo`) |
| `add-tpgb-post-comment` | `commTypo` (`enableCommentTypo`), `userTypo` (`enableUserTypo`), `metaTypo` (`enableMetaTypo`), `replyTypo` (`enableReplyTypo`), `fieldTypo` (`enableFieldTypo`), `btnTypo` (`enableBtnTypo`) |
| `add-tpgb-post-content` | `contentTypo` (`enableTextTypo`) |
| `add-tpgb-post-listing` | `titleTypo` (`enableTitleTypo`), `excerptTypo` (`enableExcerptTypo`), `postMetaTypo` (`enablePostMetaTypo`), `postCategoryTypo` (`enablePostCategoryTypo`), `butTypo` (`enableButtonTypo`; switch ignored when `buttonPreset` is set) |
| `add-tpgb-post-meta` | `metaTypo` (`enableMetaTypo`), `labelTypo` (`enableLabelTypo`) |
| `add-tpgb-post-title` | `titleTypo` (`enableTitleTypo`), `prePostTypo` (`enablePrePostTypo`) |
| `add-tpgb-pricing-list` | `titleTypo` (`enableTitleTypo`), `tagTypo` (`enableTagTypo`), `priceTypo` (`enablePriceTypo`), `descTypo` (`enableDescTypo`) |
| `add-tpgb-pricing-table` | `ctaTypo` (`enableCtaTypo`), `titleTypo` (`enableTitleTypo`), `subTitleTypo` (`enableSubTitleTypo`), `priceTypo` (`enablePriceTypo`), `postfixTypo` (`enablePostfixTypo`), `prevPriceTypo` (`enablePrevPriceTypo`), `wysiwygTypo` (`enableWysiwygTypo`), `listContentTypo` (`enableListContentTypo`) |
| `add-tpgb-progress-bar` | `titleTypo` (`enableTitleTypo`), `subTitleTypo` (`enableSubTitleTypo`), `numTypo` (`enableNumberTypo`), `numPrePostTypo` (`enablePrePostTypo`) |
| `add-tpgb-progress-tracker` | `texTypo` (`enablePercentageTypo`), `pinTypo` (`enablePinTypo`) |
| `add-tpgb-search-bar` | `inputTypo` (`enableInputTypo`), `labelTypo` (`enableLabelTypo`), `btnTypo` (`enableBtnTypo`), `titleTypo` (`enableTitleTypo`), `contentTypo` (`enableContentTypo`), `errorTypo` (`enableErrorTypo`) |
| `add-tpgb-social-icons` | `titleTypo` (`titleTypoSize` > 0) |
| `add-tpgb-stylist-list` | `toggleTypo` (`toggleTypoSize` > 0), `textTypo` (`textTypoSize` > 0), `pinTypo` (`pinTypoSize` > 0) |
| `add-tpgb-switcher` | `label1Typo` (`label1TypoSize` > 0), `label2Typo` (`label2TypoSize` > 0), `desc1Typo` (`desc1TypoSize` > 0), `desc2Typo` (`desc2TypoSize` > 0) |
| `add-tpgb-tabs-tours` | `titleTypo` (`titleTypoSize` > 0), `descTypo` (`descTypoSize` > 0) |
| `add-tpgb-team-listing` | `TitleTypo` (`titleTypoSize` > 0), `TextTypo` (`designationTypoSize` > 0) |
| `add-tpgb-testimonials` | `readTypo` (`readBtnTypoSize` > 0 and not 14), `titleTypo` (`titleTypoSize` > 0), `AuthortitleTypo` (`authorTitleTypoSize` > 0), `DesTypo` (`desigTypoSize` > 0), `contentTypo` (`contentTypoSize` > 0) |
| `add-tpgb-video` | `VideoTitleTypo` (`videoTitleTypoSize` > 0), `VideoDescTypo` (`videoDescTypoSize` > 0) |

If a block is not in this table (and not in the Pro table below), its ability does not build a typography group.

### Pro-only blocks
Most pro blocks accept per-group `<prefix>Weight` / `<prefix>Decoration` (see Path 1b). Listed below by base key — to control weight on `titleTypo`, pass `titleTypoWeight`.

| Block ability | Typo key(s) |
|---|---|
| `add-tpgb-heading-animation` | `textTypo`, `animTypo` |
| `add-tpgb-adv-typo` | `textTypo` |
| `add-tpgb-cta-banner` | `titleTypo`, `subtitleTypo`, `descTypo` |
| `add-tpgb-process-steps` | `titleTypo`, `descTypo`, `counterTypo` (the counter only shows when `displayCounter` is true) |
| `add-tpgb-social-reviews` | `UnnameTypo`, `UnMsgTypo`, `UnPostOnTypo`, `UnTimeTypo` |
| `add-tpgb-timeline` | `TypoTitle`, `TypoCon` |
| `add-tpgb-animated-service-boxes` | `titleTypo`, `subTtlTypo`, `descTypo`, `listTypo` |
| `add-tpgb-coupon-code` | `cCodeTypo`, `titleTypo`, `descTypo`, `buttonTypo`, `frontTypo`, `backTitleTypo`, `backDescTypo`, `copyBtnTypo`, `visitBtnTypo` |
| `add-tpgb-expand` | `titleTypo`, `descTypo`, `toggleBtnTypo`, `extraBtnTypo` |
| `add-tpgb-before-after` | `labelTypo` |
| `add-tpgb-circle-menu` | `textTypo`, `tooltipTypo` |
| `add-tpgb-advanced-buttons` | `textTypo` |
| `add-tpgb-lottiefiles` | `HTypo`, `DTypo` |
| `add-tpgb-audio-player` | `titleTypo`, `artistTypo` |
| `add-tpgb-carousel-remote` | `btnTypo`, `totipTypo`, `noTypo`, `actnoTypo` |
| `add-tpgb-mailchimp` | `fieldTypo`, `btnTypo`, `msgTypo` |
| `add-tpgb-social-feed` | `titleTypo`, `descTypo`, `nameTypo`, `timeTypo` |
| `add-tpgb-dynamic-category` | `titleTypo`, `countTypo`, `descTypo` |
| `add-tpgb-hotspot` | `textTypo` |
| `add-tpgb-login-register` | `formlaTypo`, `formbtnTypo` |
| `add-tpgb-mobile-menu` | `menuTexTypo` |
| `add-tpgb-mouse-cursor` | `textTypo` |
| `add-tpgb-post-navigation` | `navTypo`, `titleTypo`, `potitleTypo`, `polabelTypo` |
| `add-tpgb-scroll-navigation` | `totipTypo`, `navtxtTypo` |
| `add-tpgb-social-sharing` | `titleTypo` |
| `add-tpgb-product-listing` | `titleTypo` |

If a block is not in these tables, its ability does not build a typography group.

---

## Common AI mistakes — do not do any of these

```json
// ❌ weight outside fontFamily
"tTypo": { "fontFamily": {...}, "weight": "700" }

// ❌ wrong key name
"tTypo": { "fontFamily": {...}, "font-weight": "700" }

// ❌ fontWeight at the wrong level inside tTypo
"tTypo": { "fontFamily": {...}, "fontWeight": "700" }

// ❌ textDecoration inside fontFamily
"tTypo": { "fontFamily": { ..., "textDecoration": "underline" } }

// ❌ partial object for a group that is not built, with no "openTypography": 1
//    (it is saved, but the group stays off: no CSS and no warning)
"settings": { "tTypo": { "fontFamily": { "fontWeight": "700" } } }

// ❌ top-level font params on a Free block with no group switched on
//    (no enableTypography, no enable<Group>Typo, no …TypoSize)
//    (the call succeeds and nothing is styled)
{ "post_id": 123, "fontFamily": "Inter", "fontWeight": "700" }
```

When you write a typography object yourself, use the shape in the "tTypo structure" reference above. A partial object (only the keys that change) is fine for a group that is already built, because `settings` is deep-merged. For a group that is not built, switch it on first or include `"openTypography": 1`.

---

## When to apply this skill

- The user asks for a specific font weight (e.g. "bold", "300", "700").
- The user asks for text decoration (underline, strikethrough, overline).
- You are building from an image / URL and the design uses non-default weights.

## When this skill is NOT needed

- The user only specified `fontFamily` and the default 400 Regular weight is fine — pass `fontFamily` alone.
- The block already uses a global typography preset (`typoGlobalPreset`) — the preset owns weight & decoration.
