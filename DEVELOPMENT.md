# Developing WPZOOM AI Connect

Notes for people working on the plugin. For what the plugin does and how to use it, see [README.md](README.md).

Lets AI assistants understand and change a WPZOOM site through the WordPress **Abilities API** (WordPress 6.9+).
Every MCP client that discovers abilities sees them as tools: the WPZOOM connector
(`https://mcp.wpzoom.com/mcp`, a separate service), WPVibe, Easy MCP AI,
the official MCP Adapter and the core AI client. The plugin ships no transport, no OAuth and no tokens: it registers
abilities, and the connectors do the rest. Everything runs as the WordPress user the assistant connects as.

Version 0.2.0 (2026-10-29): 20 abilities. Verified on WordPress 7.1 with Inspiro Premium, Inspiro Lite and Eclipse;
see [Theme coverage](#theme-coverage) for Foodica, Tribune, Indigo, Academica, Astra, GeneratePress and Twenty Twenty-Five.

## Abilities

| Ability | Does | Needs | Permission |
|---|---|---|---|
| `wpzoom/site-overview` | Theme, palette and header state, WPZOOM plugins, content counts, what to call next | | `edit_theme_options` or `edit_pages` |
| `wpzoom/list-theme-settings` | Every Customizer setting the user may change, grouped by section: id, label, type, choices, default, value. Filters `section`, `search` | any theme | `edit_theme_options` |
| `wpzoom/update-theme-settings` | Change several settings at once; validates ids and values first, runs the setting's own sanitizer, returns before/after | any theme | `edit_theme_options` |
| `wpzoom/list-patterns` | The active theme's block patterns (its `patterns/` folder and its own slug prefix, whatever the prefix) plus WPZOOM pattern plugins; template parts and full-page templates are left out | theme with patterns | `edit_pages` |
| `wpzoom/insert-pattern` | Append/prepend a pattern to a page, or create a draft page from it | theme with patterns | `edit_post` / `edit_pages` |
| `wpzoom/list-demos` | Starter sites with id, builder, categories, preview, required plugins; which is imported | Inspiro Starter Sites | `import` |
| `wpzoom/import-demo` | Background import of a starter site (plugins, content, media, widgets, settings, homepage). Requires `confirm: true` | Inspiro Starter Sites | `import` |
| `wpzoom/job-status` | Progress and result of a background job | | `edit_pages` |
| `wpzoom/ai-status` | Whether the site is connected to WPZOOM AI, licensed, how to connect; remaining generations with Starter Sites | | `manage_options` |
| `wpzoom/connect-ai`, `wpzoom/verify-ai-code` | Email registration with ai.wpzoom.com (code by email), shared with Inspiro Starter Sites | | `manage_options` |
| `wpzoom/list-sections` | The WPZOOM section catalog (159 sections, 20 roles; 102 free, 57 with an Inspiro Premium license) from ai.wpzoom.com, with what each needs and whether it is available here | AI connected (or Inspiro Premium) | `edit_pages` |
| `wpzoom/insert-sections` | Add catalog sections with example copy to a page or a new draft, instantly, on any theme: site colors, the theme's buttons on block themes, the site's own photos or a neutral placeholder | AI connected (or Inspiro Premium) | `edit_post` / `edit_pages` |
| `wpzoom/plan-page` | AI plans a page from a description: sections, headlines, briefs. Free | Inspiro Starter Sites, AI connected | `edit_pages` |
| `wpzoom/build-page` | AI writes every section, Pexels photos, draft page created. Background job, one generation | Inspiro Starter Sites, AI connected | `edit_pages` |
| `wpzoom/create-portfolio-item` | Portfolio project with categories, featured image from URL, video | WPZOOM Portfolio | `edit_posts` |
| `wpzoom/create-form` | WPZOOM Forms form from a field list, recipient, embed block, optional append to a page | WPZOOM Forms | `publish_posts` |
| `wpzoom/create-recipe` | Post with a complete Recipe Card block and valid Recipe structured data | Recipe Card Blocks | `edit_posts` |
| `wpzoom/license-status` | Theme license status, meaning, expiry, where to renew | WPZOOM premium theme | `manage_options` |
| `wpzoom/install-addon` | Installs and activates the WPZOOM AI Custom Features add-on (`wpzoom-ai-features`) when the owner clicks Install on mcp.wpzoom.com/features: only from the connector's `/addon/` address (`WPZOOM_AI_CONNECT_ADDON_ORIGIN` for a local connector), only with the SHA-256 it sends. Never offered to the AI; the scope lets this one ability install and activate plugins | | `install_plugins` + `activate_plugins` |
| `wpzoom/diagnose` | Support checks: license, HTTPS, permalinks, front page, slideshow, menus, plugins, demo, cron, app passwords | | `edit_theme_options` |

**Theme settings** come from the Customizer itself: a `WP_Customize_Manager` is bootstrapped and every registered
control with a setting the user may edit is listed (Inspiro Lite: 81 settings in 11 sections). WPZOOM framework
themes register their controls only on the Customizer screen, so their `wpzoom_customizer_data` definition is merged
in as a second source (Inspiro Premium: 302 settings); their font-family selects, whose choices the Customizer builds
in JavaScript, get the standard and popular Google fonts as choices and accept any Google Font name. Astra builds
most of its controls in JavaScript from PHP configuration arrays, so its colors, selects, toggles, sliders, text
and HTML controls are read from those (responsive, spacing, typography-group and builder controls are not). Neve and
Blocksy register their Customizer options only when the manager global exists at theme load, so the plugin boots them
first; Blocksy's React-only settings are described from its option tree, OceanWP's from the type its "headless"
controls keep in their JSON data.
Checkboxes take booleans and are stored the way each theme expects; choices accept the value or its label; colors
take hex, rgba/hsla, a CSS variable such as `var(--accent)` or a keyword; settings whose default is an array
(responsive sizes, color objects) are type `object` and take an object with the same keys; unknown ids come back with
suggestions and nothing is written, and an id the current user may not change says which capability it needs. `base[key]` settings (GeneratePress, Astra) are read back from the stored array, because a
Customizer setting snapshots the array when it is built.

**The section catalog** (`includes/class-wpzoom-ai-catalog.php`, `class-wpzoom-ai-section-renderer.php`,
`class-wpzoom-ai-sections.php`): the 159 sections live on ai.wpzoom.com (`wpzoom-api-key-provider`, route
`services/v1/ai-catalog`) as block markup with sentinels for copy, photos and colors. The plugin fetches the metadata
of every section the site may use (transient `wpzoom_ai_catalog_meta`, 12 h; 1 h on a licensed site that got the
free catalog; `wpzoom_ai_catalog_down` for ten minutes after a failure) and the full markup only of the sections
being inserted (option `wpzoom_ai_catalog_sections`, by catalog version). The proxy wants either a verified Inspiro
Premium license or the site's email registration (option `inspiro_starter_sites_ai_site_key`, shared with Inspiro
Starter Sites); without one it answers `registration_required`, which `wpzoom/list-sections` turns into
`next_step: wpzoom/connect-ai`. Rendering: the demo's example copy, photos from the site's newest Media Library images
by orientation, else one GD-drawn neutral placeholder per orientation (option `wpzoom_ai_catalog_placeholders`,
reported in `placeholders`), demo icons sideloaded once (option `wpzoom_ai_catalog_assets`); the palette from the
theme.json palette (`primary`, `accent`, `brand` or `contrast`), else the theme's button background, else teal; the
theme's own buttons kept on block themes that style `elements.button`. Pages get the meta `_wpzoom_ai_catalog_page`
and a `<style>` on the front end and in the editor with the palette, the button style and the Inspiro preset
colors, spacing and font sizes the active theme lacks. With Inspiro Starter Sites active, the same abilities go
through its `AiPageBuilder` (its cache, its page meta `_inspiro_starter_sites_ai_page`, its stylesheet), so a site
never has two of either. `WPZOOM_AI_CONNECT_AI_TOKEN` and `WPZOOM_AI_CONNECT_AI_ENDPOINT` in `wp-config.php`
override the proxy token and base URL.

**Background jobs** (`includes/class-wpzoom-ai-jobs.php`): demo imports and AI page builds are queued in an option
and run by WP-Cron, spawned at once; `wpzoom/job-status` reports phase, percent, messages and the result. A job
with no progress for 30 minutes is reported as stalled; a job queued for two minutes hints that WP-Cron is off.

**Authorization fallback**: hosts that strip `Authorization` before PHP break application passwords. The connector
also sends `X-WPZOOM-Authorization`; `includes/auth-fallback.php` populates PHP's auth variables from it when core
found none.

**Scope of the connection** (`includes/class-wpzoom-ai-scope.php`): requests authenticated with the "WPZOOM AI
Connect" application password get a permission ceiling through `map_meta_cap` (no install/delete of plugins
and themes, and no updates unless the site owner switches on "Let your AI install updates" on the Settings tab:
option `wpzoom_ai_connect_allow_updates`, off by default, which `wpzoom/install-update` needs; `wpzoom_ai_connect_allow_installs`, off by default, lets `wpzoom/install-plugin` install one WordPress.org plugin; no user or application-password management, no Settings writes, no file editing, no `unfiltered_html`),
may only call `wp/v2` (plugins, themes, users and settings read-only; no application passwords or block directory),
`wp-abilities/v1`, oEmbed and the index, and are refused by XML-RPC. `wpzoom_ai_connect_allowed_route` adjusts the
route rule. The user's own sessions and other application passwords are untouched.

**What a save keeps** (`includes/class-wpzoom-ai-markup.php`): the connection has no `unfiltered_html`, so WordPress
filters what it saves. Markup the filter only rewrites, top-level blocks already on the post, and the version the
connection's last save replaced (an undo) are stored exactly; everything else is stored as filtered.

**Trash** (`includes/class-wpzoom-ai-trash.php`): the connection can move content to the trash, never delete it for good.

## Trying it

Core REST with an application password (read-only abilities are GET with `?input[...]`, the others POST; abilities
annotated `destructive`, such as `wpzoom/update-theme-settings` and `wpzoom/update-theme-options`, must be sent as
DELETE or core answers 405, with the input in the query string: `?input[settings][color-link]=%23ff0000`):

```bash
curl -u admin:APP_PASSWORD "https://example.com/wp-json/wp-abilities/v1/abilities/wpzoom/diagnose/run"
curl -u admin:APP_PASSWORD -X POST -H 'Content-Type: application/json' \
  "https://example.com/wp-json/wp-abilities/v1/abilities/wpzoom/build-page/run" \
  -d '{"input":{"description":"Homepage for a branding studio in Lisbon","page_type":"home"}}'
```

Through **Easy MCP AI**: enable the abilities under its Tools screen; they appear as `wp_ability_wpzoom_*` tools.
Through **WPVibe**: its Worker reads `GET /wp-json/wpvibe/v1/abilities` and runs them; nothing to configure.
Through the **WPZOOM connector**: pair the site; the abilities appear as `wpzoom_*` tools.

**AI Connect** (top-level admin menu, also where activation lands) is the welcome screen for site owners: pick your AI (Claude, ChatGPT, Cursor and others, each with a short guide), connect this site in one click (opens `https://mcp.wpzoom.com/connect?site_url=…&return=…`, which signs the user in, runs the WordPress approval and sends them back), prompts to try that match what the site has, what your AI can do here, checkups worth fixing, and a collapsed "For developers" section with endpoints and the ability list. Connections are the application passwords named "WPZOOM AI Connect" and can be removed from the page. The admin design system is `assets/admin/wpzoom-ai.css` (blue #3496FF and dark #242628 on light grey, from the WPZOOM dashboard Figma); `assets/admin/style-guide.html` shows every element.

## Theme coverage

Tested on 2026-11-11 on WordPress 7.1.4 / PHP 8.4, as an administrator, through `wp eval` and through REST with an
application password named "WPZOOM AI Connect" (so the connection's permission ceiling applied). Every write was
checked against the stored theme mod or option and, for colors, against the front-end CSS, then set back.
"Sections" is `wpzoom/list-patterns` + `wpzoom/insert-pattern` (insert into a new draft page, read back, delete).

| Theme | Site overview | Theme settings list | Theme settings write | Theme Options | Sections | Diagnose |
|---|---|---|---|---|---|---|
| Foodica PRO 5.2.4 | works | works: 255 settings in 43 sections (palette, colors, header, slider, fonts) | works (link color, body font) | works: 112 options in 6 tabs | works: 43 patterns listed and inserted | works, 13 checks |
| Tribune 4.3.4 | works | works: 183 settings in 33 sections | works (link color, body font) | works: 62 options in 4 tabs | works: 1 pattern (homepage template) | works, 13 checks |
| Indigo 1.1.1 | works | works: 209 settings in 38 sections | works (color scheme) | works: 72 options in 4 tabs | n/a: the theme ships no block patterns | works, 13 checks |
| Academica Pro 3.2.0 | works | works: 171 settings in 35 sections | works (link color) | works: 35 options in 3 tabs | n/a: no block patterns | works, 13 checks |
| Eclipse 1.0.14 (Theme Options theme) | works | works: 131 settings in 28 sections | works (link color) | works: 57 options in 4 tabs | n/a: no block patterns | works, 13 checks |
| Astra 4.14.2 | works (not a WPZOOM theme) | partial: 405 settings in 72 sections (colors, layout choices, toggles, sliders, text, copyright HTML); responsive, spacing, typography-group, border, background and header/footer builder controls are not listed | works (accent color) | n/a | n/a: no block patterns | works, 11 checks |
| GeneratePress 3.6.1 | works (not a WPZOOM theme) | works: 142 settings in 16 sections (76 colors, typography, layout) | works (link color) | n/a | n/a: no block patterns | works, 11 checks |
| Twenty Twenty-Five 1.5 | works, says it is a block theme | partial: 6 core settings (site identity, front page); the design lives in the Site Editor's Styles, which no ability reads or writes yet | works (tagline) | n/a | works: 57 of its 98 patterns (template parts and full-page templates are left out) | works, 10 checks |
| OceanWP 4.2.8 | works (not a WPZOOM theme) | works: 2,195 settings in 16 sections (412 colors with hover variants, 178 layout choices, per-device sizes and units); dividers, notes and upsells are left out | works (primary color) | n/a | n/a: no block patterns | works, 11 checks |
| Neve 4.2.19 | works (not a WPZOOM theme) | works: 167 settings in 19 sections (21 colors, 27 typography, 49 choices); responsive values are JSON strings, described as such | works (cover text color) | n/a | works: 11 patterns listed and inserted | works, 11 checks |
| Blocksy 2.1.57 | works (not a WPZOOM theme) | works: 1,297 settings in 41 sections (315 choices, 134 numbers, 77 switches, 612 structured objects such as color sets and spacing, 132 typography) | works (base text color object, hover-effect switch) | n/a | works: 12 patterns listed and inserted | works, 11 checks |
| Kadence 1.6.0 | works (not a WPZOOM theme) | works: 966 settings in 99 sections (colors, layout, header/footer builder parts, typography); 359 are structured objects (responsive sizes, color objects, borders) typed `object` | works as administrator (layout choice, color object); **no through the connection**: Kadence requires `manage_options` for every setting, which the connection has for reading only, and the error says so | n/a | n/a: Kadence's patterns come from the Kadence Blocks plugin, not the theme | works, 11 checks |

- **Foodica, Tribune, Indigo, Academica, Eclipse**: the WPZOOM framework builds these themes' Customizer controls
  only on the Customizer screen, so settings come from the `wpzoom_customizer_data` definition. Writes use the
  definition's sanitizer. The homepage, banner and feed options live in WPZOOM → Theme Options and are reachable
  through `wpzoom/list-theme-options` / `wpzoom/update-theme-options`; code fields (ad codes, scripts) are left out.
  Framework builds after November 2026 ship their own `components/abilities` module, which registers the same four
  abilities first; on such a build the theme's copy answers, and it has to be kept in step with the plugin's classes.
- **Astra**: settings are read from Astra's JavaScript control configurations and written to the `astra-settings`
  option, with Astra's own sanitizers. Global colors appear as `var(--ast-global-color-0)`…`8` and are accepted as
  values. If Astra is set to load its CSS from a file, a write may need Astra's cache refreshed before it shows.
- **GeneratePress**: colors default to its global palette (`var(--accent)` and the like); those values are accepted.
  Writing one setting persists the whole `generate_settings` array with GeneratePress's defaults, as the Customizer
  does. The `global_colors` palette is listed as a color setting but holds an array; change the individual colors.
- **OceanWP**: its React controls are registered as "headless" controls whose real type and choices sit in the
  control's JSON data; the plugin reads them from there. A color control carries two settings (normal and hover),
  listed separately. Decorative controls (dividers, titles, notes, links, upsells) are skipped.
- **Neve**: registers its Customizer modules only when the manager global exists while the theme loads, so the
  plugin boots its loader before `customize_register`. Responsive values (`neve_container_width`, spacing) are JSON
  strings and are listed as text with their keys. Headings, tabs and upsells are skipped.
- **Blocksy**: loads its whole Customizer file only when the manager global exists while the theme loads; the plugin
  includes it, then describes the settings from Blocksy's option tree (its controls are React). Colors are objects
  (`{"default": {"color": "#…"}}`, hover under `hover`), switches store `yes`/`no`, sections follow Blocksy's panels.
- **Kadence**: settings are real Customizer controls, so reads are complete; radio-icon choices are taken from the
  control's `input_attrs`. Most values are objects (`{"size": {"desktop": 200}, "unit": {"desktop": "px"}}`,
  `{"color": "palette3"}`), listed as type `object` with their keys; a plain color or number is refused. Kadence sets
  no sanitizer on most settings, so the plugin's key check is the only validation. Through the WPZOOM AI Connect
  connection every Kadence setting is read-only (see the `manage_options` note above).
- **Twenty Twenty-Five and other block themes**: `wpzoom/list-theme-settings` only has site identity and front page.
  Colors, fonts and layout are Global Styles; until an ability covers them, style changes go through
  `wpzoom/add-custom-css`. The theme's patterns work as on any theme.
- **Section catalog** (`wpzoom/list-sections`, `wpzoom/insert-sections`, from ai.wpzoom.com): works on Inspiro
  Premium through its license. On every other theme it needs the WPZOOM AI email registration (`wpzoom/connect-ai`,
  `wpzoom/verify-ai-code`); the abilities say so instead of reporting the catalog as down.

## Files

- `wpzoom-ai-connect.php`: plugin header, includes, WordPress 6.9 notice.
- `includes/abilities.php`, `includes/abilities-more.php`: ability registration and schemas.
- `includes/class-wpzoom-ai-theme-settings.php`: Customizer-backed settings catalog, reads and writes.
- `includes/class-wpzoom-ai-patterns.php`: theme patterns.
- `includes/class-wpzoom-ai-starter-sites.php`: demos, AI account, the section catalog abilities (through Starter Sites' `AiPageBuilder` when it is active, the plugin's own classes otherwise), plan and build, job handlers.
- `includes/class-wpzoom-ai-catalog.php`: catalog client for ai.wpzoom.com (metadata and section caches, email connection, license, palette and stylesheet helpers). Ported from Inspiro Starter Sites 1.5.1 `components/importer/inc/Ai/Catalog/Catalog.php` and the identity parts of `Ai/AiProxyClient.php`; keep the two in step when the catalog route changes.
- `includes/class-wpzoom-ai-section-renderer.php`: renders one catalog section (sentinels, pruning, buttons, photo ids). Ported from Inspiro Starter Sites 1.5.1 `components/importer/inc/Ai/Catalog/SectionRenderer.php` plus a `rebuild_buttons` switch; keep the two in step.
- `includes/class-wpzoom-ai-sections.php`: the glue for any theme: section index and needs, example copy, photos (site media, placeholders, demo assets), palette from theme.json, the stylesheet with the Inspiro presets, page marking. Ported from the catalog parts of Starter Sites' `Ai/AiPageBuilder.php`.
- `includes/class-wpzoom-ai-content.php`: portfolio items, forms, recipes.
- `includes/class-wpzoom-ai-diagnostics.php`: license status and diagnose.
- `includes/class-wpzoom-ai-jobs.php`: background jobs.
- `includes/class-wpzoom-ai-admin.php`: Settings page. `includes/auth-fallback.php`: header fallback.
- `includes/class-wpzoom-ai-scope.php`: the connection's permission ceiling, route rule and XML-RPC refusal.
- `includes/class-wpzoom-ai-theme-options.php`: the WPZOOM → Theme Options panel through the framework's `option` class.
- `includes/class-wpzoom-ai-recipes.php`: find, read and edit Recipe Card Blocks recipes in post content.
- `includes/class-wpzoom-ai-accessibility.php`: `wpzoom/check-accessibility`. Fetches a published page over HTTP (cache-busting `wpzoom-ai-check=1`; falls back to the rendered content with `partial: true`), parses it with DOMDocument and runs seven checks. `analyze()` takes HTML, so `php bin/check-accessibility-fixture.php` runs the checks on `tests/accessibility-fixture.html` and compares the counts. Contrast pairs come from the WPZOOM framework's color settings (`WPZOOM_AI_Theme_Settings::colors()`) or block-theme global styles.
- `includes/class-wpzoom-ai-seo.php`: the SEO title, meta description, focus keyword and noindex of a post, in Yoast SEO's post meta (through `WPSEO_Meta` when present) or Rank Math's; Yoast wins when both are active.
- `includes/class-wpzoom-ai-updates.php`: available updates, read only and filtered by `update_themes` / `update_plugins`. Nothing is installed or updated (WordPress.org guideline on remote administration).
- `includes/class-wpzoom-ai-css.php`: Additional CSS in labelled blocks (Customizer `custom_css` post, or the block theme's global styles), validated like the Customizer; option `wpzoom_ai_connect_allow_css` (default on) lets the owner stop the connection writing it.
- `includes/class-wpzoom-ai-vibe-code.php`: AI Connect → Vibe-code, shown until the Custom Features add-on is active (its own screen takes over). It only explains and links to mcp.wpzoom.com/features. Never add an install button here: wordpress.org guideline 8 allows installing from our server only when the owner clicks on our domain (`WPZOOM_AI_Addon`).
- `includes/class-wpzoom-ai-seo-page.php`: AI Connect → SEO, the same kind of page for mcp.wpzoom.com/seo. Nothing is read from Google here.
- `includes/class-wpzoom-ai-limits.php`: what the owner keeps the connection away from (option `wpzoom_ai_connect_limits`): the areas design, menus, identity and trash (all deleting, media and terms included), and up to 200 protected pages or posts it may read but not change. `refusal()` answers the request with the reason (`wpzoom_ai_connect_owner_limit`, 403), `denies_cap()` takes the capabilities away, and filters on saving, trashing and post meta refuse a protected post whichever way it got there. Jobs run outside the connection, so `build-page` is refused when it is asked for. `wpzoom/site-overview` tells the AI the limits as `owner_limits`. Posts, pages and media can be read-only through `wpzoom_ai_connect_post_types`.
- `includes/class-wpzoom-ai-post-types.php`: the owner's choice per custom post type (option `wpzoom_ai_connect_post_types`: none, read or edit; closed by default except WPZOOM's own types, and WooCommerce products read-only by default), enforced for the connection through its REST routes and per-post capabilities, and on other plugins' abilities that bypass both (WooCommerce's order and product abilities, `ABILITY_TYPES`, filter `wpzoom_ai_connect_ability_post_types`) by wrapping their permission callback in `wp_register_ability_args`.
- `includes/abilities-site.php`: registers the Additional CSS, Theme Options, recipe, available-updates, cache, Elementor, custom post type list, SEO, site title/tagline and accessibility check abilities.
- `includes/class-wpzoom-ai-elementor-layout.php`: `wpzoom/arrange-elementor-page` (move, duplicate, remove) and the layout tree of `wpzoom/get-elementor-page`. All steps are checked before one save. The layout it replaced is kept 30 days in a transient and its key returned as `undo`, so a request never carries raw elements; for the same reason this save, unlike `update-elementor-page`, is not filtered (`WPZOOM_AI_Elementor::save()`): everything in it was on the page already.
- `includes/run-input.php`: abilities routed as DELETE (destructive and idempotent) take their input from a JSON body too, because PHP cannot carry bracketed setting ids in a query string; the connector sends both.
- `readme.txt`: wordpress.org readme.
- `phpcs.xml.dist`: the coding-standards ruleset (see Coding standards).

## Coding standards

`phpcs.xml.dist` runs the WordPress coding standard (core, docs and extra rules), PHP 7.4+ compatibility and this
plugin's text domain. It needs [PHP_CodeSniffer](https://github.com/PHPCSStandards/PHP_CodeSniffer) with
[WordPress-Coding-Standards](https://github.com/WordPress/WordPress-Coding-Standards) and
[PHPCompatibilityWP](https://github.com/PHPCompatibility/PHPCompatibilityWP) installed (for example through Composer
globally). From the plugin folder:

```bash
phpcs            # report
phpcbf           # fix what can be fixed automatically
```

The admin screen (`includes/class-wpzoom-ai-admin.php`) is one long HTML template; the ruleset leaves its inline PHP
layout alone, because reflowing it changes the markup it prints. Keep `phpcs:ignore` comments for deliberate
exceptions, with a reason after `--`.

## Releases

WordPress.org is the only place the plugin is distributed and updated from (slug `wpzoom-ai-connect`). An early
self-hosted updater (Plugin Update Checker) was removed after 0.7.3; no site had installed that build.

Publishing a GitHub release runs `.github/workflows/deploy.yml` (10up WordPress Plugin Deploy): it commits a
`git archive` of the tag to SVN `trunk` and `tags/<version>`, and `.wordpress-org/` to the SVN `assets` folder.
`.gitattributes` export-ignore keeps development files out of that archive: `README.md`, this file, `bin/`, `.github/`,
`.wordpress-org/`, the icon script and the style guide. Plugin Check rejects hidden files, so never zip the working
directory.

1. Bump `Version:` and `WPZOOM_AI_CONNECT_VERSION` in `wpzoom-ai-connect.php`, `Stable tag:` and the changelog in
   `readme.txt`.
2. `bin/build-release.sh <version>` after tagging builds `dist/wpzoom-ai-connect-<version>.zip` exactly as SVN will
   receive it and checks it; run `wp plugin check` on the unzipped copy.
3. Push the tag and publish a GitHub release for it.

```bash
git tag -a v0.7.4 -m 0.7.4 && git push origin main v0.7.4
bin/build-release.sh 0.7.4
gh release create v0.7.4 --title 0.7.4 --notes-from-tag
```

## Not yet

AI demo generation (the Starter Sites generator is admin-ajax only), Global Styles of block themes (Twenty
Twenty-Five and the like: colors, fonts, layout), Hello Elementor's kit settings, Astra's responsive and grouped
controls, Kadence writes through the connection (its settings need `manage_options`), per-ability metering, an audit
log of what assistants changed.
