# Comic Book Shop Variation Swatches → Carbon Based Variation Swatches for WooCommerce

Procedure for porting the private Comic Book Shop plugin to a **free WordPress.org** Carbon Based Studio product with **CBS admin branding**, while preserving **storefront contracts** (Gift Cards, Comic Book Shop theme, and any site still on the legacy slug).

**Source of truth (today):** `Plugin Files/Comic Book Shop/Comic Book Shop Variation Swatches/comic-book-shop-variation-swatches/` @ **2.0.10**

**Target workspace:** `Carbon Based Studio Variation Swatches for WooCommerce/production/carbon-based-variation-swatches-for-woocommerce/`

---

## Naming (locked)

| Layer | Value |
|-------|--------|
| Cursor / project folder | `Carbon Based Studio Variation Swatches for WooCommerce` |
| Plugin Name (header + readme title) | `Carbon Based Variation Swatches for WooCommerce` |
| Hub menu label | `Variation Swatches` |
| Install folder + main file + text domain | `carbon-based-variation-swatches-for-woocommerce` |
| GitHub repo | `carbon-based-studio/carbon-based-variation-swatches-for-woocommerce` |
| WordPress.org slug | `carbon-based-variation-swatches-for-woocommerce` (no rename after listing) |
| Code prefix (new) | `cbs_variation_swatches`, class `CBS_Variation_Swatches`, `CBS_VARIATION_SWATCHES_VERSION`, option `cbs_variation_swatches_settings`, page `cbs-variation-swatches` |

See `CBS-ADMIN-BRANDING.md` → **Plugin naming** and `plugin-code-names.mdc`.

---

## Storefront contracts (canonical — WIP 1.0.0.2+)

Defined in `includes/class-cbs-variation-swatches-assets.php` (`CBS_Variation_Swatches_Assets`). Integrations should use these symbols, not legacy Comic Book Shop `cbsvs` / `cbs-av-*`.

| Contract | Value |
|----------|--------|
| Version constant | `CBS_VARIATION_SWATCHES_VERSION` (from hub) |
| Style / script handle | `cbs-variation-swatches` |
| Custom CSS handle | `cbs-variation-swatches-custom` |
| JS global (`wp_localize_script`) | `cbsVariationSwatches` (`endpoint`, `placement`, `preresolved`, `i18n`) |
| CSS variables on `:root` | `--cbs-vs-inactive`, `--cbs-vs-active`, `--cbs-vs-text`, `--cbs-vs-disabled`, `--cbs-vs-font-size` |
| Archive / loop DOM | `.cbs-vs-wrap`, `.cbs-vs-row`, `.cbs-vs-btn`, `.cbs-vs-price`, `.cbs-vs-atc-btn`, … |
| Single product DOM | `.cbs-vs-single-row`, `table.variations.cbs-vs-single-initialized` |
| Admin settings CSS prefix | `cbs-vs-` (hub shell uses shared `cbs-admin-*`) |
| Gift Cards | `CBS_Gift_Cards_Helpers::variation_swatches_style_handle()` + `--cbs-vs-*` in compat CSS |

**Legacy Comic Book Shop plugin:** `CBSVS_VERSION`, handle `cbsvs`, `cbsVS`, `--cbs-av-*`, `.cbs-av-*` — historical only; do not carry into WordPress.org CBS builds.

**Options migration:** On activation, if `cbs_variation_swatches_settings` is empty and `cbsvs_options` exists, copy once (then leave legacy option in place until Comic Book Shop cutover; optional delete in uninstall when user opts in).

**Coexistence:** Only one swatches plugin may be active. If the legacy main file is loaded (`comic-book-shop-variation-swatches/cbsvs-variation-swatches.php`), show an admin notice and do not register front hooks.

---

## Phased delivery

### Phase 1 — Scaffold + parity (this session baseline)

1. Create project folder, `.gitignore` from `Carbon Based Studio/.gitignore.template`, `.cursor/rules/cbs-admin-branding.mdc` pointer.
2. Copy storefront PHP/JS/CSS from CBSVS 2.0.10; move assets under `assets/`.
3. Bootstrap: `declare(strict_types=1)`, ABSPATH, HPOS declare, hub `bootstrap.php` + `cbshub_plugins_hub_register()`, `CBS_VARIATION_SWATCHES_VERSION` from `cbshub_plugins_hub_plugin_version()`.
4. Register submenu under **Carbon Based** (`CBSHUB_PLUGINS_PARENT_SLUG`, fallback `carbon-based-plugins`), not Custom Plugins.
5. Admin: `cbshub_plugins_hub_register_admin_branded_screen()` + Menu Search–style rows (`cbs-vs-setting-row`, panels, tabs: **Locations**, **Appearance**, **Advanced**). UK/NZ copy (colours, behaviour). **Save settings** + hub toast.
6. `readme.txt` only changelog; `Version:` / `Stable tag:` aligned; no `Tested up to` in main PHP (WP.org rule).
7. `Requires Plugins: woocommerce` in header.
8. Dual Local sync (`carbon-based-studio-local`, `comic-book-shop` when folder exists).

### Phase 2 — Structure + quality gate

1. Split monolith into `includes/class-cbs-variation-swatches-plugin.php`, `includes/class-cbs-variation-swatches-frontend.php`, `includes/class-cbs-variation-swatches-admin.php`.
2. Copy CI from Menu Search / Variation Swatches for WooCommerce: `composer.json`, `phpcs.xml.dist`, `phpstan.neon.dist`, `phpunit.xml.dist`, thin `.github/workflows/*`, `tools/php-lint.php`, `tools/publish-github-release.ps1`, `tools/build-wordpress-org-zip.ps1`.
3. `plugin-dir: production/carbon-based-variation-swatches-for-woocommerce` on Plugin Check.
4. `uninstall.php` + Advanced **Remove data on uninstall** (default off).
5. PHPUnit smoke (activation, option migration callback).

### Phase 3 — Comic Book Shop cutover

1. On comic-book-shop Local/staging: deactivate **Comic Book Shop Variation Swatches**, activate **Carbon Based Variation Swatches for WooCommerce**, confirm theme CSS (`user-plugins.css`, `woocommerce-loop.css`, `woocommerce-single.css`) unchanged.
2. Decide production path: keep private repo frozen at 2.0.10 **or** thin “stub” plugin that shows “Install Carbon Based Variation Swatches from WordPress.org” (no duplicate hooks).
3. Update Gift Cards admin help text to drop “Comic Book Shop” once CBS plugin is default on shop.

### Phase 4 — WordPress.org

1. Private GitHub repo → push → six green checks (`wait-github-ci.ps1`).
2. `gh secret list --repo carbon-based-studio/carbon-based-variation-swatches-for-woocommerce` — `SVN_USERNAME` + `SVN_PASSWORD` before first deploy (`CBS-WORDPRESS-ORG-DEPLOY.md`).
3. Screenshots: `Carbon Based Studio Website/tools/capture/` script for settings gallery (810px+ tabs, 20px gutters).
4. `wordpress-org-submissions/assets/carbon-based-variation-swatches-for-woocommerce/` icons/banners.
5. Hub `catalog.php`: **do not** set `in_catalog` true until shop product + guide URLs are live (`check-hub-catalog.ps1`).
6. Readme **More from Carbon Based Studio**: shop URLs only, not `wordpress.org/plugins/…`.

### Phase 5 — Release cut (1.0.0)

1. Collapse WIP changelog; three-part `1.0.0`.
2. Tier C: Bugbot + Security Review (`pre-release-bugbot-security.mdc`).
3. `publish-github-release.ps1` → SVN deploy workflow on release.

---

## CBS admin UI checklist

From `CBS-ADMIN-BRANDING.md` + Variation Swatches for WooCommerce / Menu Search references:

- [ ] `wp-header-end` first inside `.wrap`
- [ ] Teal header + hub logo + `v{CBS_VARIATION_SWATCHES_VERSION}`
- [ ] `cbshub_plugins_hub_register_settings_ui_persist` (`tab=` URL, no localStorage tab)
- [ ] `.{prefix}-settings-shell`, `.{prefix}-panel`, two-column setting rows
- [ ] Colour pickers: panel `overflow: visible`
- [ ] Font size label: `Swatch font size (px)`
- [ ] Information tab / panel for LiteSpeed + shortcode + related-products notes (optional Phase 2)

---

## Local testing matrix

| Site | Plugin folder | Notes |
|------|----------------|--------|
| carbon-based-studio-local | `…/plugins/carbon-based-variation-swatches-for-woocommerce` | Variable products on shop + single; Gift Cards compat toggle |
| comic-book-shop | same slug | Deactivate legacy `comic-book-shop-variation-swatches` first |

**Smoke tests**

1. Shop archive: swatches, price swap, ATC hidden until selection.
2. Single: `.cbs-sp-row`, no flash before `cbs-sp-initialized`.
3. Gift Cards: Advanced → Variation Swatches appearance → amount buttons use `--cbs-vs-*`.
4. Related products (if enabled): preresolved script in footer priority 22.
5. Hub: Save on each tab retains `tab=` in URL.

---

## Related docs

- `CBS-ADMIN-BRANDING.md`, `CBS-PLUGINS-HUB.md`, `CBS-VERSIONING.md`, `CBS-GITHUB-CI.md`, `CBS-GITHUB-RELEASES.md`, `CBS-WORDPRESS-ORG-DEPLOY.md`
- Gift Cards: `class-cbs-gift-cards-helpers.php` → `is_variation_swatches_plugin_active()`