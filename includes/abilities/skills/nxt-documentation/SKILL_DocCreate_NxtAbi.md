---
name: nexter-doc-post-creator-pro
description: >
  Use this skill whenever you need to create a new Nexter Blocks (free or pro)
  documentation post in WordPress while the Pro plugin is active. Triggers on
  any request like "create a doc post for [block name]", "write a Nexter doc
  page", "build a documentation post", "create a tutorial post for [block]",
  or any request to publish a structured how-to guide for a Nexter Blocks
  feature. Same workflow as the free `nexter-doc-post-creator` skill, with two
  pro-only differences: the Table of Contents section uses the real
  `add-tpgb-table-content` ability (no manual editor step), and pro-only
  blocks get a `(PRO)` badge in the post title plus an extra Required Setup
  item. Workflow: research the block via the Nexter Blocks MCP abilities →
  plan content → create the post → build every section in the correct order
  using ONLY Nexter Blocks abilities (never Elementor or other plugin blocks)
  → leave image placeholders ready for manual upload. Never skip or reorder
  sections.
---

# Nexter Doc Post Creator (Pro)

A skill for building fully structured Nexter Blocks documentation posts in WordPress.
Every post must follow the canonical section order, use only Nexter Blocks abilities,
and never include header/footer (those come from the theme builder site-wide).

> **Tool-name convention.** Every block-creation call goes through a real
> WP Abilities API ability registered by these plugins. Canonical names look
> like `nexter-blocks/add-tpgb-<block>`. MCP clients see them surfaced as
> `nexter-blocks-add-tpgb-<block>` (the slash is rewritten on the bridge).
> Both forms refer to the same ability — pick whichever your MCP client
> shows in its tool catalogue.

---

## 🚨 CRITICAL — How Nexter blocks render (read before building anything)

Nexter blocks (`tpgb/*`) are **dynamic blocks that render from their SAVED block
HTML** — the visible text/markup lives in the block's inner HTML, and the render
callback simply re-emits it. It is **not** rebuilt from attributes alone. This has
two hard consequences you must respect on **every** page or post, not just doc posts:

1. **Build and nest ONLY with `nexter-blocks/add-tpgb-*` abilities.** To nest, create
   the parent (e.g. `add-tpgb-container`) first, then add each child by passing the
   parent's returned `block_id` as the child's `parent_block_id`. This writes correct,
   fully-renderable markup — building the parent then its children one call at a time is
   reliable and is the intended path.

2. **NEVER create, rebuild, or edit a page that contains Nexter blocks with a generic
   page-builder tool** — including `assemble-page`, `patch-tree`, `html-to-builder`,
   `write-builder-content`, `read-builder-content` → re-write, or `place-widget /
   place-section / place-container`. Those tools normalise the tree into
   attribute-only, self-closing blocks with **no inner HTML**, which strips the very
   markup Nexter blocks render from. The result: containers still show but every
   heading/button/paragraph inside them renders **blank**. If a Nexter block seems to
   be "missing" or a container looks empty, do **not** reach for these tools — that is
   what breaks the page.

3. **A missing block is a toggle, not a bug.** If an `add-tpgb-*` call reports the block
   is not registered (e.g. `tpgb/tp-button`), the block is switched off under
   **Nexter → Blocks**. Tell the user to enable it, or use the registered counterpart
   (e.g. `tpgb/tp-button-core`). Never fall back to a generic builder tool.

4. **Always finish with `nexter-blocks/verify-page`** (`post_id`). It re-parses the saved
   tree and lists any Nexter block that renders blank. If `ok` is false, rebuild each
   listed block with its `add-tpgb-*` ability — never with the tools in rule 2.

---

## Inputs

| Input | Required? | Behaviour if missing |
|---|---|---|
| `block_name` | ✅ Yes | Ask the user before doing anything else. Do not proceed without it |
| `live_block_url` | Optional | If provided → add CTA button (Section 5). If not provided → skip Section 5 entirely |
| `youtube_url` | Optional | If provided → add video block (Section 7). If not provided → skip Section 7 entirely |
| `post_status` | Optional | Default: `draft`. Only set to `publish` if user explicitly says so |
| `extra_context` | Optional | Any specific points or features the user wants highlighted |

The skill auto-detects whether the documented block is pro-only (lives in the pro plugin's `add-tpgb-*` ability set) and applies the `(PRO)` badge accordingly.

---

## Phase 1 — Research the Block via the Nexter Blocks Abilities

**This phase is mandatory. Never write any content before completing it.**

### Step 1.1 — Read the target block's ability schema

Every Nexter Blocks block ships with a real MCP ability — its `input_schema`
already documents every setting the block supports. Read that schema instead
of guessing.

```
tool: sprout-wordpress → sprout-bridge-inspect-tool
  tool_name: "nexter-blocks-add-tpgb-[block_slug]"
```

`[block_slug]` is the block's filename minus the `add-tpgb-` prefix
(e.g. `accordion`, `pro-paragraph`, `heading-title`, `messagebox`,
`testimonials`, `advanced-buttons`, `anything-carousel`, `cta-banner`,
`lottiefiles`, `popup-builder`, `scroll-sequence`, `timeline`). If you are
not sure which slug to use, list all Nexter Blocks abilities first:

```
tool: sprout-wordpress → sprout-bridge-discover-tools
  category: "nexter-blocks"
```

Read the full ability description and `input_schema`. Extract and note:
- Core purpose of the block (from the `description` field)
- Every input the ability exposes, grouped by tab where the editor uses tabs (Content, Style, Advanced)
- Sub-sections or feature groups within those tabs
- PRO-only features inside a free block (mark these clearly with PRO label)
- Whether the **block itself** is pro-only (its ability file lives in the pro plugin) — drives the `(PRO)` badge on the post title and the extra Required Setup item
- Whether the block has a **child / inner** ability (`accordion`+`accordion-inner`, `anything-carousel`+`anything-slide`, `switcher`+`switch-inner`, `tabs-tours`+`tab-item`, `timeline`+`timeline-inner`, `container`+`container-inner`, `row`+`column`). If yes, document the parent-child relationship in Section 10.
- Special toggles, selectors, column options, dynamic content abilities, external integrations (WooCommerce, Mailchimp, reCAPTCHA, Google Place ID, Facebook page token, Spline scene URL, LottieFiles URL)

> If the schema is thin, also fetch the live block's rendered markup from a
> staging page via `nexter-blocks/inspect-page` to see how the settings
> surface in the DOM.

### Step 1.2 — Plan the Dynamic Content Sections

Based on what you learned, decide the **dynamic middle sections** for this specific block. These sit between Required Setup (Section 6) and the Styling section (Section 11). Examples:

- "How to Use the [Block Name] Block?" — general usage walkthrough
- Named sections per major tab or feature group (e.g. "Content Settings", "Layout Options", "Title")
- Any block-specific feature rich enough to deserve its own section
- For blocks with **child / inner items** — a section explaining how to add inner items (e.g. "Adding Slides to the Carousel")
- For blocks with **external integrations** — a section listing the credentials / settings the user needs (Mailchimp API key, Google Place ID, Spline scene URL, etc.)

Write your planned section list before moving to Phase 2.

---

## Phase 2 — Create the WordPress Post Shell

Append `(PRO)` to the title for pro-only blocks.

```
tool: sprout-wordpress → sprout-create-post
  title:   "How to add [block name] in WordPress?"        ← free block
  title:   "How to add [block name] (PRO) in WordPress?"  ← pro-only block
  status:  draft   ← always draft unless user explicitly says publish
  content: ""      ← empty, all content is added block by block in Phase 3
```

Save the returned `post_id`. Every ability call in Phase 3 uses this ID.

---

## Phase 3 — Build the Post Section by Section

Add every section **in the exact order listed below**.
Mandatory sections are always added. Optional sections (5 and 7) are only added when the relevant input was provided by the user.

---

### SECTION 1 — Breadcrumb *(mandatory)*

Add a Nexter Blocks Pro Paragraph as the breadcrumb navigation line.

```
tool: nexter-blocks/add-tpgb-pro-paragraph
  post_id:   [post_id]
  showTitle: false
  content:   "Home / Documents / Nexter Blocks / [Block Name]"
  alignment: "left"
```

Styling: small font (12–13px), muted grey colour. Purely navigational text, no bold.

---

### SECTION 2 — Key Takeaways *(mandatory)*

Add a Nexter Blocks Message Box with exactly 3 bullet takeaways based on your Phase 1 research.

```
tool: nexter-blocks/add-tpgb-messagebox
  post_id:           [post_id]
  title:             "Key Takeaways"
  enableDescription: true
  description:       "• [Takeaway 1]\n• [Takeaway 2]\n• [Takeaway 3]"
  showIcon:          true
  iconClass:         "fas fa-info-circle"
  showDismiss:       false
  showArrow:         false
```

Rules for writing takeaways:
- Each = one concrete thing the user can DO with this block
- Written as action-oriented sentences ("Nexter Blocks enables you to…")
- No repeating the title. No filler.

---

### SECTION 3 — Table of Contents *(mandatory)*

> ✅ **Pro upgrade.** Unlike the free skill (which leaves a manual placeholder
> for the TOC), pro ships the `add-tpgb-table-content` ability. Use it
> directly — no manual editor step required.

```
tool: nexter-blocks/add-tpgb-table-content
  post_id:      [post_id]
  title:        "Table of Contents"
  showTitle:    true
  titleTag:     "h2"
  headings:     ["h2", "h3"]   ← include H2 and H3 only
  listType:     "ul"
  smoothScroll: true
  stickyTOC:    false
  styleType:    "style-1"
```

The block auto-builds its list from the page's own headings — no link maintenance required.

---

### SECTION 4 — Intro Paragraphs *(mandatory)*

Add two short paragraphs using the Nexter Blocks Pro Paragraph block.

- **Paragraph 1:** What the default WordPress block does and its limitations.
- **Paragraph 2:** How the Nexter Blocks version solves those limitations. For pro-only blocks, call out that this is a PRO feature.

```
tool: nexter-blocks/add-tpgb-pro-paragraph
  post_id:   [post_id]
  showTitle: false
  content:   "[Paragraph text]"
```

Call this ability twice — once per paragraph.

---

### SECTION 5 — Live Block Link CTA Button *(optional)*

**Skip this section entirely if `live_block_url` was not provided. Do not add any placeholder.**

If `live_block_url` was provided, add a centred CTA button:

```
tool: nexter-blocks/add-tpgb-button
  post_id:    [post_id]
  styleType:  "style-1"
  btnText:    "LIVE BLOCK LINK"
  linkUrl:    [live_block_url]
  linkTarget: "_blank"
  alignment:  "center"
```

Brand style — must always match exactly. Pass these via the matching
style attributes documented in the ability's `input_schema`:
- Background: `var(--nxt-global-color-1)` — primary brand colour
- Text colour: `var(--nxt-global-color-8)` — white
- Border radius: `5px`
- Width: `75%`
- Alignment: centre
- Opens in new tab (`_blank`)

---

### SECTION 6 — Required Setup *(mandatory)*

```
tool: nexter-blocks/add-tpgb-heading
  post_id: [post_id]
  title:   "Required Setup"
  tTag:    "h2"
```

For **free** blocks (exactly 3 items):

```
tool: nexter-blocks/add-tpgb-stylist-list
  post_id: [post_id]
  items:
    - text: "Make sure the default WordPress Block editor is active."
      iconType: "fontawesome"
      icon:     "fas fa-check"
    - text: "You need to have the Nexter Blocks plugin installed and activated."
      iconType: "fontawesome"
      icon:     "fas fa-check"
    - text: "Make sure the [Block Name] block is activated — go to Nexter → Blocks → search for [Block Name] and turn on the toggle."
      iconType: "fontawesome"
      icon:     "fas fa-check"
```

For **pro** blocks (exactly 4 items — add the Pro requirement as the third item):

```
tool: nexter-blocks/add-tpgb-stylist-list
  post_id: [post_id]
  items:
    - text: "Make sure the default WordPress Block editor is active."
    - text: "You need to have the Nexter Blocks plugin installed and activated."
    - text: "You need the Nexter Blocks Pro plugin installed and activated to access this block."
    - text: "Make sure the [Block Name] block is activated — go to Nexter → Blocks → search for [Block Name] and turn on the toggle."
```

For blocks with **external integrations**, append one more item naming the integration (Mailchimp API key, reCAPTCHA keys, Google Place ID, Spline `.splinecode` URL, Lottie `.json` URL, WooCommerce data, etc.).

---

### SECTION 7 — Learn via Video Tutorial *(optional)*

**Skip this section entirely if `youtube_url` was not provided. Do not add any placeholder.**

If `youtube_url` was provided:

```
tool: nexter-blocks/add-tpgb-heading
  post_id: [post_id]
  title:   "Learn via Video Tutorial"
  tTag:    "h2"
```

```
tool: nexter-blocks/add-tpgb-video
  post_id:   [post_id]
  videoType: "youtube"
  youtubeId: "[extract the 11-char video ID from youtube_url]"
  autoPlay:  false
  loop:      false
  muted:     false
  controls:  true
```

---

### SECTION 8 — How to Activate the Block *(mandatory)*

```
tool: nexter-blocks/add-tpgb-heading
  post_id: [post_id]
  title:   "How to Activate the [Block Name] Block?"
  tTag:    "h2"
```

```
tool: nexter-blocks/add-tpgb-stylist-list
  post_id: [post_id]
  items:
    - text: "Go to Nexter → Blocks"
      iconType: "fontawesome"
      icon:     "fas fa-arrow-right"
    - text: "Search the block name and turn on the toggle."
      iconType: "fontawesome"
      icon:     "fas fa-arrow-right"
```

Add an image placeholder — screenshot is uploaded manually after post creation:

```
tool: nexter-blocks/add-tpgb-image
  post_id:       [post_id]
  imageUrl:      ""
  imageId:       0
  imageSize:     "large"
  captionType:   "custom"
  customCaption: "[Block Name] activation screenshot"
  alignment:     "center"
```

---

### SECTION 9 — Key Features *(mandatory)*

```
tool: nexter-blocks/add-tpgb-heading
  post_id: [post_id]
  title:   "Key Features"
  tTag:    "h2"
```

```
tool: nexter-blocks/add-tpgb-stylist-list
  post_id: [post_id]
  items:
    - text: "[Feature Name] – [One sentence: what it does]"
      iconType: "fontawesome"
      icon:     "fas fa-star"
    # ... 3–6 items total, sourced from the Phase 1 schema research
```

Format per item: **Feature Name** – one sentence describing what it enables.
Base this entirely on what the ability schema returned. Never invent features.
For **pro-only features inside a free block**, append `(PRO)` to the item.

---

### SECTION 10 — Dynamic Content Sections *(mandatory, minimum 2 sections)*

This is the block-specific body. Use the section plan from Phase 1 Step 1.2.
Repeat the pattern below for each planned section:

**1. H2 heading**
```
tool: nexter-blocks/add-tpgb-heading
  post_id: [post_id]
  title:   "[Section Title]"
  tTag:    "h2"
```

**2. Body paragraphs** — one Pro Paragraph per paragraph
```
tool: nexter-blocks/add-tpgb-pro-paragraph
  post_id:   [post_id]
  showTitle: false
  content:   "[Paragraph text — HTML allowed for <strong>, <a>, <code>]"
```

Writing rules for body text:
- Bold every UI term: setting names, toggle names, tab names, button labels
- Introduce with em dash: **Drop Cap** – enables you to set…
- Language pattern: "From the **X** section, you can…" / "By enabling the **Y** toggle, you can…"
- Keep paragraphs to 1–3 sentences
- PRO-only features inside a free block: end the sentence with `(PRO)`

**3. Image placeholder** — add after any section covering UI settings
```
tool: nexter-blocks/add-tpgb-image
  post_id:       [post_id]
  imageUrl:      ""
  imageId:       0
  imageSize:     "full"
  captionType:   "custom"
  customCaption: "[Section name] settings screenshot"
  alignment:     "center"
```

**4. Accordion** — use instead of separate paragraphs when a feature has multiple distinct sub-options. Create the parent first, capture its `block_id`, then add one inner item per row:

```
tool: nexter-blocks/add-tpgb-accordion
  post_id: [post_id]
  ... parent attrs (styleType, firstActive, etc.)
```

```
tool: nexter-blocks/add-tpgb-accordion-inner
  post_id:         [post_id]
  parent_block_id: [accordion block_id from previous call]
  accordion_items:
    - title:       "[Sub-feature name]"
      contentType: "content"
      desc:        "[Description HTML]"
```

**5. Child / inner block walkthrough** — for blocks that have inner items (carousel, switcher, tabs-tours, timeline), include a short section explaining the parent-child relationship:

> *"The [Block Name] block is made of two abilities: the **parent** [Block Name] block and the **inner** [Inner Block Name] block. Add the parent first, then add one inner item per [slide / tab / row / event] inside it. Each inner item carries its own content; styling lives on the parent."*

---

### SECTION 11 — How to Style the Block *(mandatory)*

```
tool: nexter-blocks/add-tpgb-heading
  post_id: [post_id]
  title:   "How to Style [Block Name] Block in WordPress?"
  tTag:    "h2"
```

Add intro paragraph:
```
tool: nexter-blocks/add-tpgb-pro-paragraph
  post_id:   [post_id]
  showTitle: false
  content:   "You'll find all the styling options for the [Block Name] block under the Style tab."
```

For each style group the block has (Typography, Text Colour, Spacing, Shadow, etc.) add one short paragraph with the group name bolded:
```
tool: nexter-blocks/add-tpgb-pro-paragraph
  post_id:   [post_id]
  showTitle: false
  content:   "<strong>[Group Name]</strong> – From here you can manage [what you can control]."
```

Add one image placeholder for the Style tab:
```
tool: nexter-blocks/add-tpgb-image
  post_id:       [post_id]
  imageUrl:      ""
  imageId:       0
  imageSize:     "full"
  captionType:   "custom"
  customCaption: "[Block Name] style tab screenshot"
  alignment:     "center"
```

Always end the post with this fixed closing line:
```
tool: nexter-blocks/add-tpgb-pro-paragraph
  post_id:   [post_id]
  showTitle: false
  content:   'Advanced options remain common for all our blocks. <a href="https://nexterwp.com/docs/add-advanced-tab-in-wordpress/" target="_blank">View Advanced tab tutorial.</a>'
```

---

## Phase 3.5 — Verify the render *(mandatory, never skip)*

> ℹ️ **Persistence note.** Every `nexter-blocks/add-tpgb-*` call writes the updated block
> markup straight to the database as part of that call, so the blocks are already saved
> after each add. A page rendering blank is almost never an "unsaved changes" problem —
> it is caused by a generic builder tool stripping the inner HTML (see the CRITICAL section).

After the build (and any status transition to `publish`), confirm every Nexter block
carries content:

```
tool: nexter-blocks/verify-page
  post_id: [post_id]
```

- If `ok` is `true` → every Nexter block carries content; the page is safe.
- If `ok` is `false` → each block listed in `blank_blocks` has nothing to render. Each item has a `reason`: `no_saved_markup` (a content-driven block saved with no inner HTML), `empty_container` (a wrapper block with no children) or `unregistered` (the block is switched off). Blocks that render from their attributes are not flagged just because they have no inner HTML.
  For `unregistered`, enable the block under Nexter → Blocks. For `no_saved_markup` and `empty_container`, rebuild each one with its `nexter-blocks/add-tpgb-*` ability (into the
  correct `parent_block_id`), then run `verify-page` again. Never repair a blank block with
  `assemble-page` / `patch-tree` / `html-to-builder` / `write-builder-content`.

---

## Phase 4 — Final Checks & Report

Verify before reporting done:

- [ ] Breadcrumb is the very first block
- [ ] Key Takeaways is second
- [ ] Table of Contents (real `add-tpgb-table-content` block) is third
- [ ] Two intro paragraphs present
- [ ] CTA button present only if `live_block_url` was provided; fully absent if not
- [ ] Required Setup has 3 items for free blocks, 4 items for pro blocks, +1 per external integration
- [ ] Video block present only if `youtube_url` was provided; fully absent if not
- [ ] Activation section has an image placeholder
- [ ] Key Features has 3–6 items
- [ ] At least 2 dynamic content sections present
- [ ] For blocks with child/inner abilities — at least one section covers the parent-child relationship
- [ ] Every content section covering UI settings has an image placeholder
- [ ] Style section present and ends with the Advanced tab link
- [ ] Every block-creation call used a real `nexter-blocks/add-tpgb-*` ability (no invented tool names)
- [ ] No generic page-builder tool (`assemble-page`, `patch-tree`, `html-to-builder`, `write-builder-content`, `place-widget`/`place-section`/`place-container`) was used to build or edit this page
- [ ] `nexter-blocks/verify-page` returned `ok: true` (no blank blocks)
- [ ] No Elementor (`tpae-*`) abilities used anywhere
- [ ] No header or footer blocks added
- [ ] Pro-only blocks have `(PRO)` in the post title; pro-only features inside a free block have `(PRO)` tagged on each feature line

**Report back to the user with:**
- Post ID and WordPress admin edit URL
- Which optional sections were included (CTA / video) and which were skipped
- Full list of every image placeholder that needs a manual screenshot uploaded
- Any PRO-only features mentioned in the content
- Any external integrations the user must configure before the live block works (Mailchimp API key, reCAPTCHA keys, Spline/Lottie URLs, social tokens, WooCommerce data, popup template IDs)

---

## Hard Rules — Never Break

| Rule | Detail |
|---|---|
| **Only Nexter Blocks abilities** | Use only `nexter-blocks/add-tpgb-*` abilities (or their bridged `nexter-blocks-add-tpgb-*` form). Never use `tpae-*` Elementor abilities, never invent `sprout-add-*` tool names |
| **Never use generic builders** | Nexter blocks render from their SAVED HTML. NEVER build/rebuild/edit a Nexter page with `assemble-page`, `patch-tree`, `html-to-builder`, `write-builder-content`, `read-builder-content`→re-write, or `place-widget`/`place-section`/`place-container` — they strip inner HTML and every Nexter block renders blank |
| **Missing block = toggle** | If an `add-tpgb-*` call says a block is not registered, it is switched off under Nexter → Blocks. Ask the user to enable it or use the registered counterpart — never fall back to a generic builder |
| **Verify at the end** | Always finish with `nexter-blocks/verify-page`. If `ok` is false, rebuild the listed `blank_blocks` with `add-tpgb-*` and verify again |
| **No header / footer** | Theme builder handles these site-wide. Never add them inside a post |
| **Fixed section order** | Breadcrumb → Key Takeaways → TOC → Intro → CTA (if url) → Required Setup → Video (if url) → Activation → Key Features → Dynamic Sections → Styling |
| **Research first** | Always complete Phase 1 by reading the target ability's `input_schema` via `sprout-bridge-inspect-tool` before writing anything. Never invent block features |
| **Optional sections** | CTA and Video are added ONLY when the URL is provided. Never substitute a placeholder |
| **Image placeholders** | Always add an empty image block wherever a screenshot belongs. Never skip these |
| **H2 for all sections** | Section headings are always H2 (`tTag: "h2"`). Use H3 only for sub-topics within a section |
| **Bold all UI terms** | Every setting name, toggle, tab name, button label in copy must be bold |
| **Brand CTA style** | `--nxt-global-color-1` bg, `--nxt-global-color-8` text, 75% width, 5px radius, centre-aligned |
| **Draft by default** | Always `draft` unless user explicitly requests `publish` |
| **PRO labelling** | Pro-only blocks get `(PRO)` in the post title and an extra Required Setup item. Pro-only features inside a free block get `(PRO)` on the matching feature line / paragraph |
| **Child / inner blocks** | When the documented block has inner items (accordion-inner, anything-slide, switch-inner, tab-item, timeline-inner), always insert the parent first, capture its `block_id`, and pass it as `parent_block_id` on every child call. Never orphan child blocks |
| **Real TOC** | Use `add-tpgb-table-content`. Do not insert a placeholder paragraph the way the free skill does |
