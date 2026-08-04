# RequestDesk_Aeo — Frontend Handoff (Jeel)

Scope of this task: **emit AEO JSON-LD structured data on the product page, working on both the Luma and Hyva themes.** Nothing else on the storefront. No visible UI, no JS behavior — just structured data in the page.

The scoring engine, admin grid, and config all live elsewhere in this module and are **off-limits for this task** — you never need to touch anything under `Model/`, `Service/`, `Controller/`, or `view/adminhtml/`.

---

## The seam you build against

All schema logic lives in one theme-agnostic class. Your templates only print what it returns:

`RequestDesk\Aeo\ViewModel\ProductSchema::getJsonLd(): string`

- Returns a ready-to-print JSON-LD string for the current product, or `''` when there's nothing to render (module disabled, no current product, or an internal error — it never throws).
- It emits a **Product** node today. It appends a **FAQPage** node automatically once FAQ pairs exist for the product. **You do not build FAQPage rendering separately** — when the FAQ data source lands later, your existing template starts emitting it with no change. Build once, against `getJsonLd()`.

So every template, on every theme, is the same three lines: get the ViewModel, call `getJsonLd()`, print it inside a `<script type="application/ld+json">` if non-empty.

---

## Luma — reference implementation (already done)

These two files are the working Luma version. Use them as the pattern; adjust placement if you have a reason to.

- `view/frontend/layout/catalog_product_view.xml` — adds the block to the `product.info.main` container with the ViewModel injected as `view_model`.
- `view/frontend/templates/product/schema.phtml` — prints the JSON-LD.

**Verify Luma** (native storefront on port 8000 of the daffodil starter):
1. `bin/magento config:set requestdesk_aeo/general/enabled 1`
2. Open any product page, View Source.
3. Confirm a `<script type="application/ld+json">` block with a `"@type": "Product"` payload.
4. Paste the JSON into the [Schema Markup Validator](https://validator.schema.org/) — zero errors.

---

## Hyva — your build

Hyva is the real work here, because Hyva resets the frontend: it strips Luma's RequireJS/jQuery/Knockout stack and its own layout removes most Luma blocks. Our output is a plain `<script>` tag with **no JS dependency**, and `product.info.main` exists in Hyva too, so the neutral template may render as-is — **but confirm it, don't assume it.**

**Step 1 — check whether it already renders under Hyva.** With a Hyva theme active, open a product page and View Source. If the JSON-LD is there and validates, you may only need to confirm it survives Hyva's block removal and you're done.

**Step 2 — if Hyva strips the block,** add a Hyva-specific layout that re-registers it under Hyva's handle. Create:

- `view/frontend/layout/hyva_default.xml` (or `hyva_catalog_product_view.xml` depending on the Hyva version in use) — re-add the `requestdesk.aeo.product.schema` block to `product.info.main`, same ViewModel argument as the Luma layout.
- If Hyva's fallback needs a theme-local template, mirror `schema.phtml` under the Hyva-compatible path. The body is identical (it's a script tag), so keep it byte-for-byte the same call to `getJsonLd()` — do not fork the logic.

**Step 3 — if the store uses the Hyva compatibility module fallback,** register this module with it so Hyva knows our frontend templates are safe to load. Follow the store's existing Hyva-compat pattern (check `hyva-themes/magento2-theme-module-*` and the `compat-module-fallback` config already present in the project).

Keep both themes pointed at the **same ViewModel**. The only per-theme artifacts should be layout XML and (if unavoidable) a thin template wrapper. No duplicated schema logic.

---

## Acceptance criteria

- [ ] Luma product page source contains valid Product JSON-LD; validates clean.
- [ ] Hyva product page source contains the identical Product JSON-LD; validates clean.
- [ ] Both respect the `requestdesk_aeo/general/enabled` toggle — off means no output.
- [ ] No duplicated schema logic between themes (one ViewModel, thin templates).
- [ ] No console errors on either theme; the script tag is well-formed JSON-LD.
- [ ] Nothing under `Model/`, `Service/`, `Controller/`, `view/adminhtml/` was modified.

---

## Testing notes

- **Luma** runs out of the box on the daffodil starter (port 8000).
- **Hyva** is a paid theme and is **not** in the daffodil starter — you'll need a store with Hyva installed to test it. Check with Brent for which environment to use (the project has an evrig Magento that may have it).
- The daffodil Angular storefront (port 4200) is irrelevant to this task — ignore it.

## Guardrails

- FAQPage activates on its own when FAQ pairs are stored; don't build a second FAQ path.
- If you find yourself editing PHP outside `ViewModel/` or `view/frontend/`, stop — that's not this task.
