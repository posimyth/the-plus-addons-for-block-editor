---
name: woocommerce-blocks
description: Authoritative recipe for building pages with the Nexter Blocks Pro WooCommerce blocks (cart, checkout, thank-you / order-received, single-product, my-account, and the global mini-cart / wishlist / compare / quick-view triggers). Read this BEFORE inspecting a page or adding any WooCommerce block. It tells you which block belongs on which WooCommerce template, the correct insertion order per page, that these blocks render live WooCommerce data only in the right context, and the shared attribute conventions (alignment shape, single-value vs four-side spacing, colour-string backgrounds, typography groups, toggle defaults) every WooCommerce add-tpgb-* ability uses. Always send the EXACT attribute shapes documented here.
---

# Nexter Blocks — WooCommerce blocks (Pro)

This guide is deterministic. Follow it whenever the user wants to build, edit, or recreate any WooCommerce page (cart, checkout, order-received / thank-you, single product, my-account) or add any Nexter WooCommerce block.

## 0. Order of operations (do not skip)

1. `nexter-blocks-pro/get-performance-skill` — already called first this session.
2. `nexter-blocks-pro/get-typography-skill` — if the build sets any non-default font weight or text decoration.
3. **This guide** (`nexter-blocks-pro/get-woocommerce-skill`).
4. `nexter-blocks/inspect-page` — confirm the target `post_id` exists and read its current blocks.
5. `nexter-blocks/add-tpgb-*` — insert blocks **in the page order listed below**, top to bottom, using `position: -1` (append) for a fresh page or an explicit zero-based `position` when inserting between existing blocks.

## 1. Prerequisites — read before building

- **WooCommerce must be active.** Every block below requires it; the `add-tpgb-*` ability will still insert the block, but the front end renders nothing (or an empty wrapper) without WooCommerce.
- **These blocks render live store data only in the correct WooCommerce context.** A Cart Table only fills with rows on the Cart page when the cart has items; Single Product blocks only resolve a product on a single-product template; Order/Thank-You blocks only resolve an order on the `order-received` endpoint. On any other page the editor shows **sample/preview data** (e.g. pricing shows `$100`, review shows "Admin"), and the front end may show nothing.
- **Match the block to its page.** Putting a Billing Address block on the Cart page, or a Cart Table on a normal page, produces an empty or broken section. Use the page map in §2.
- **Do not duplicate WooCommerce's own sections.** When building a custom Checkout, use this set of blocks *instead of* the default `[woocommerce_checkout]` shortcode/output, not in addition to it.

## 2. Page map — which block goes where, in what order

Insert in the order shown (top of page → bottom).

### Cart page
| Order | Block | Ability |
|---|---|---|
| 1 | Cart Table | `nexter-blocks/add-tpgb-cart-table` |
| 2 | Apply Coupon | `nexter-blocks/add-tpgb-apply-coupon` |
| 3 | Free Shipping Progress Bar | `nexter-blocks/add-tpgb-free-shipping-progress-bar` |
| 4 | Cart Total | `nexter-blocks/add-tpgb-cart-total` |

### Checkout page
| Order | Block | Ability |
|---|---|---|
| 1 | Checkout Login | `nexter-blocks/add-tpgb-checkout-login` |
| 2 | Apply Coupon | `nexter-blocks/add-tpgb-apply-coupon` |
| 3 | Billing Address | `nexter-blocks/add-tpgb-billing-address` |
| 4 | Shipping Address | `nexter-blocks/add-tpgb-shipping-address` |
| 5 | Additional Information (order notes) | `nexter-blocks/add-tpgb-additional-information` |
| 6 | Order Review | `nexter-blocks/add-tpgb-order-review` |
| 7 | Payment Method | `nexter-blocks/add-tpgb-payment-method` |

### Order-received / Thank-you page
| Order | Block | Ability |
|---|---|---|
| 1 | Order Confirmation | `nexter-blocks/add-tpgb-order-confirmation` |
| 2 | Order Payment | `nexter-blocks/add-tpgb-order-payment` |
| 3 | Thank You Order Details | `nexter-blocks/add-tpgb-thank-you-order-details` |
| 4 | Thank You Address | `nexter-blocks/add-tpgb-thank-you-address` |

### Single product page
| Order | Block | Ability |
|---|---|---|
| 1 | Single Product Image | `nexter-blocks/add-tpgb-single-product-image` |
| 2 | Single Product Pricing | `nexter-blocks/add-tpgb-single-product-pricing` |
| 3 | Single Product Rating | `nexter-blocks/add-tpgb-single-product-rating` |
| 4 | Single Product Stock | `nexter-blocks/add-tpgb-single-product-stock` |
| 5 | Single Product Meta | `nexter-blocks/add-tpgb-single-product-meta` |
| 6 | Product Add to Cart | `nexter-blocks/add-tpgb-product-add-to-cart` |
| 7 | Single Product Tabs | `nexter-blocks/add-tpgb-single-product-tab` |
| 8 | Single Product Review | `nexter-blocks/add-tpgb-single-product-review` |

Most single-product layouts use a two-column container: image on the left (block 1), the summary (blocks 2–6) on the right, then tabs + reviews (7–8) full-width below. Pass `parent_block_id` to nest each block inside the appropriate container/column you create first.

### My Account page
| Order | Block | Ability |
|---|---|---|
| 1 | My Account | `nexter-blocks/add-tpgb-my-account` |

### Global / header / shop-loop triggers (not page-specific)
These open modals/drawers and can sit in a header, or be repeated per product card in a shop/archive loop. For per-card use, set the relevant `*Hvr` reveal-on-hover toggle (`pkrHvr` / `tbHvr` / `wHvr`).
| Block | Ability |
|---|---|
| Product Mini Cart | `nexter-blocks/add-tpgb-mini-cart` |
| Product Wishlist | `nexter-blocks/add-tpgb-product-wishlist` |
| Product Compare | `nexter-blocks/add-tpgb-product-compare` |
| Product Quick View | `nexter-blocks/add-tpgb-product-quick-view` |

## 3. Shared attribute conventions — send the EXACT shape

Every WooCommerce ability uses the same building blocks. Get these shapes right or the style silently no-ops.

### Core params (every ability)
- `post_id` (required, integer) — target page/post.
- `position` (integer, default `-1` = append) — zero-based insert index.
- `parent_block_id` (string) — block_id of a container/column to nest inside. Build the container first, capture its returned `block_id`, then pass it here.

### Colours
- **Solid colour fields are plain strings**: `"#ff0000"`, `"rgba(0,0,0,.5)"`. This includes most `*Color` / `*Clr` fields AND the string-typed `*Bg` fields that render via a `background-color` rule (badges, overlays, quantity buttons, etc.).
- **Object background fields** (the ones the editor exposes as a full Background control) take a **colour string too** — the ability wraps it into the block's bg object for you. You never hand-build the bg object; just pass the colour.

### Spacing & sizing — two distinct shapes
- **Single-value fields** → pass an **integer of pixels** (e.g. `iconSize: 24`, `colgap: 15`, `headSpace: 20`). These are gaps, widths, heights, icon sizes, single-axis margins, and line spacing. `0` means "skip".
- **Four-side fields** (padding, margin, border-radius) → pass an **object**: `{ "top": "10", "bottom": "10", "left": "20", "right": "20", "unit": "px" }`. Radius accepts the same shape (and `unit` may be `%`).

### Borders
Border fields take `{ "type": "solid", "color": "#ddd", "width": { "top": "1", "right": "1", "bottom": "1", "left": "1", "unit": "px" } }`.

### Box shadows
Shadow fields take `{ "horizontal": 0, "vertical": 4, "blur": 8, "spread": 0, "color": "rgba(0,0,0,.4)", "inset": 0 }`.

### Typography (per section)
Each styled section exposes its own typography group (e.g. `titleTypo`, `priceTypo`, `coBtnTypo`). Per the typography skill, the simplest path is the **top-level** `fontFamily` / `fontType` / `fontWeight` / `textDecoration` params, which apply to every group on the block. For per-group control, pass `<group>Size`, `<group>Weight`, `<group>Decoration`, etc. — see `get-typography-skill`.

### Alignment — two shapes, and they differ by block
Most alignment params are a **bare string** (`"left"` / `"center"` / `"right"`), but a few blocks store alignment as the responsive object `{ "md": "center" }`. Always pass the bare string you want; the ability converts to whichever shape that block needs. Do **not** hand-build `{ "md": ... }` yourself.

### Toggles
Boolean show/hide toggles (e.g. `couHeadToggle`, `gallery`, `reviewToggle`) default to the block's own default (usually `true`) when omitted. Only send them to flip the default — e.g. send `false` to hide a section.

### Enums
String enums are validated against a fixed set (e.g. `cType: count|button`, `gallPosition: top|bottom|left|right`, `imgScale: cover|contain|fill|none|scale-down`). An out-of-range value is ignored, leaving the block default.

### Labels & preview text
Editor-only preview fields (e.g. `spPrice`, `reviewText`, `valueSku`) just change what shows in the editor — the front end always uses live WooCommerce data. Real labels (e.g. `couBtnLab`, `thProduct`, `vcTxt`) are persistent UI text.

## 4. Worked example — a custom Cart page (append, in order)

```json
{ "ability_name": "nexter-blocks/add-tpgb-cart-table",
  "parameters": { "post_id": 42, "position": -1, "thProduct": "Item", "resAlignment": "center" } }
```
```json
{ "ability_name": "nexter-blocks/add-tpgb-apply-coupon",
  "parameters": { "post_id": 42, "position": -1, "couBtnLab": "Apply", "couBtnNBg": "#111111", "couBtnNColor": "#ffffff" } }
```
```json
{ "ability_name": "nexter-blocks/add-tpgb-free-shipping-progress-bar",
  "parameters": { "post_id": 42, "position": -1, "showProgress": true } }
```
```json
{ "ability_name": "nexter-blocks/add-tpgb-cart-total",
  "parameters": { "post_id": 42, "position": -1, "checkTxt": "Proceed to Checkout", "checkNBg": "#111111", "checkNColor": "#ffffff", "checkPad": { "top": "14", "bottom": "14", "left": "28", "right": "28", "unit": "px" } } }
```

## 5. Common mistakes to avoid

- ❌ Building a four-side object for a single-value field (e.g. passing `{top,bottom,left,right}` to `iconSize` or `colgap`). Single-value fields want one integer.
- ❌ Hand-building a background object. Pass a colour string; the ability wraps it.
- ❌ Hand-building `{ "md": "center" }` for alignment. Pass the bare string.
- ❌ Placing a block on the wrong template (Cart Total on a single-product page, Single Product Pricing on the cart). Use the §2 map.
- ❌ Inserting blocks out of order on a fresh page. Append them top-to-bottom in the order in §2.
- ❌ Expecting live data in the editor. The editor shows sample/preview values; real data appears on the live WooCommerce page in the right context.
- ❌ Forgetting WooCommerce must be active — the block renders empty without it.
