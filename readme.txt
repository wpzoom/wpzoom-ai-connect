=== WPZOOM AI Connect – MCP Connector for Claude & ChatGPT ===
Contributors: wpzoom
Tags: ai, mcp, claude, chatgpt, connector
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.27.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect Claude or ChatGPT to WordPress over MCP and edit your site by chat: pages, theme settings, design sections and more.

== Description ==

Talk to your WordPress site in plain language. WPZOOM AI Connect links your site to Claude, ChatGPT or any other MCP app, so you ask for changes instead of clicking through the admin: switch the color palette, change the header layout, rewrite the About page, add a team section, create a contact form, or run a checkup. Your assistant reads what the site has, proposes the change, and makes it after you confirm.

**[Plugin page](https://www.wpzoom.com/plugins/ai-connect/)** | **[Documentation](https://www.wpzoom.com/documentation/ai-connect/)** | **[Add to Claude](https://claude.ai/directory/wpzoom)** | **[Add to ChatGPT](https://chatgpt.com/plugins/plugin_asdk_app_6aedb19b4eb081919d3c14e622ad8e01)**

https://www.youtube.com/watch?v=sj3ZhG-rFlI

**Try asking**

* "Show me an overview of my site and what you can change."
* "Switch my site to a darker color palette."
* "Rewrite my About page so it sounds clearer. Show me the new text first."
* "Create a Services page with a hero, three services and a pricing section, as a draft."
* "Run a checkup of my site."

**Made for site owners, built to be safe**

New pages start as drafts, nothing is ever deleted for good, and most changes made through the WPZOOM connector can be undone for 30 days. Changes to settings and content are marked for your AI app, which decides when to ask you first. The connection is an application password you approve on your own site and can revoke any time, and the plugin limits what that connection may do even for administrators: it cannot remove plugins and themes, manage users, change the Settings screens or add scripts (see the FAQ). Installing plugins and updates, and turning plugins off, is not allowed until you switch it on.

**How it works**

The plugin registers **WordPress abilities** (the Abilities API in WordPress 6.9+) that any MCP client can discover: the WPZOOM connector, WPVibe, Easy MCP AI, the official MCP Adapter and the WordPress AI client. Instead of guessing option names, the assistant sees your theme the way the Customizer does: every setting with its label, choices and current value. Instead of writing HTML, it inserts the design sections your theme ships. Everything runs under the permissions of the WordPress user it connects as.

**What runs where**

Everything in the list below is code in this plugin, running on your site. Plain WordPress work, such as writing pages and posts, uploading images and editing menus, is done by the WPZOOM connector (mcp.wpzoom.com) through WordPress's own REST API, as the connected user; there is no code for it in this plugin, and other MCP clients do it through their own tools. The plugin is useful on its own: its abilities work with any MCP client installed on the site, and it limits what the WPZOOM connection may do, even for administrators (see the FAQ).

**What the assistant can do**

* Describe the site: theme, palette, header layout, content, WPZOOM plugins.
* List and change theme settings: colors, global palette, header and footer layout, fonts, slider, and the rest of the Customizer.
* List and change the options in WPZOOM → Theme Options on older WPZOOM themes (Tribune, Indigo, Foodica, Academica and more): homepage sections, featured categories, banners.
* Read and add Additional CSS for small visual changes no setting covers (a hover color, spacing, hiding an element). Each change is a labelled block it can replace or remove, CSS you wrote is never touched, WordPress keeps a revision, and you can switch this off on the AI Connect screen.
* List the theme's design sections (hero, services, pricing, FAQ, team, testimonials, contact…) and add them to a page, or create a draft page from one.
* Add ready-made design sections to any page on any theme: 100+ free sections from the WPZOOM catalog (hero, about, services, pricing, team, FAQ, testimonials, stats, contact, call to action…), more with an Inspiro Premium license. They take your site's colors and buttons and your own photos, and a new page starts as a draft.
* Edit pages built with Elementor: read a page's widgets (Elementor, Elementor Pro and WPZOOM Elementor Addons) and change their texts, links, images and lists, such as team members or pricing features, saved through Elementor with a revision. Move, copy and remove the sections, columns and widgets that are already there.
* Clear the page cache after every change made through the WPZOOM connector (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround, Breeze, Kinsta, WP Engine and others), so visitors see it right away.
* Browse the starter sites of Inspiro Starter Sites (you import the one you pick in WordPress admin), then adapt the imported pages to your business; build new draft pages with AI-written copy.
* Create portfolio items, forms and recipe cards with the WPZOOM plugins you use, and find, read and edit existing recipe cards (details, ingredients, steps, find-and-replace).
* Read and set the Yoast SEO, Rank Math, SEOPress or All in One SEO title, description, focus keyword and noindex flag of a post or page, plus Yoast SEO Premium's synonyms and related keyphrases, and read the SEO and readability scores.
* Check a page for common accessibility problems (missing alt text, empty links, skipped headings, unlabelled fields, missing page language, untitled embeds, low contrast in the theme's colors) and fix them with the tools above.
* Change the site title and tagline. The other Settings stay read-only for the connection.
* Check the license and run theme-aware diagnostics, including outdated themes and plugins and an old PHP version.
* List available theme and plugin updates and what blocks one (a missing license, PHP or WordPress too old). If you switch on "Let your AI install updates" on the AI Connect screen (off by default), it can also install them, one at a time after you confirm: it checks the homepage after each update and puts the previous version back if the update broke the site. WordPress itself is always updated by you.
* Find plugins on WordPress.org. If you switch on "Let your AI install plugins" on the AI Connect screen (off by default), it can also install and activate one after you confirm, and deactivates it again if it breaks your homepage.
* Turn a plugin off, for example one with a security hole. If you switch on "Let your AI turn plugins off" on the AI Connect screen (off by default), it does so after you confirm, checks the homepage, and turns the plugin on again if the site needs it. Nothing is deleted.

**Connect your AI**

1. Install and activate the plugin.
2. Add WPZOOM to your AI app and sign in. In Claude, add WPZOOM from [Claude's connector directory](https://claude.ai/directory/wpzoom); in ChatGPT, install the WPZOOM plugin from [ChatGPT's plugin directory](https://chatgpt.com/plugins/plugin_asdk_app_6aedb19b4eb081919d3c14e622ad8e01). The AI Connect screen has the steps for each.
3. Ask it to pair your site. WordPress asks you to approve the connection; it is stored as an application password you can revoke any time.

Watch the setup, with ChatGPT as the example:

https://www.youtube.com/watch?v=xpPeVSwM1Rc

Already using WPVibe or Easy MCP AI? The abilities show up there too, no extra setup.

Step-by-step guides and answers are in the [documentation](https://www.wpzoom.com/documentation/ai-connect/). Need help? [Contact WPZOOM support](https://www.wpzoom.com/support/).

**Free, with a paid plan for heavy use**

The plugin is free, and no ability is held back for a paid plan: the plans differ only in how many tool calls a day they include. The WPZOOM connector, the service that links your AI app to your site, includes 200 tool calls a day for free. Each time your AI reads or changes something on your site is one call, and the count starts again at midnight UTC. A WPZOOM theme license, the All Access Pass or the All Themes Package raises that to 500 a day. AI Connect Plus ($9 a month or $79 a year, plus tax where it applies) gives 2,000 a day. Today's usage and the plans are on your [WPZOOM AI account](https://mcp.wpzoom.com/plan). There are no credits and no fee per change, and you keep using your own Claude, ChatGPT or other AI plan.

**Themes and plugins**

**Works with these WPZOOM themes and plugins**

* Inspiro Premium, Inspiro Lite, Foodica and the other WPZOOM themes: theme settings, Theme Options, color palettes and design sections.
* Inspiro Starter Sites: browse the starter sites, then adapt the imported pages or build new ones.
* WPZOOM Forms: create forms, change who gets their emails and the messages they show, and read entries if you allow it in WPZOOM Forms.
* WPZOOM Portfolio: create and list portfolio items and put them in categories.
* Recipe Card Blocks: create, find and edit recipe cards.
* WPZOOM Elementor Addons: edit pages built with its widgets and see which widgets and templates it has.
* WPZOOM Social Icons: read your icons and their links, set up a click-to-chat button (WhatsApp, Telegram, Messenger, Viber) and choose where share buttons show.
* WPZOOM Social Feed (Instagram Widget): read your feeds and change how they display.
* WPBruiser: see how much spam it blocked and which forms it protects, and turn protection on for a form.

Plugins that register their own abilities let your AI change their settings only after you switch on write access in that plugin's AI settings.

Theme settings work with WPZOOM themes built on the WPZOOM framework (Inspiro Premium, Foodica and others). Design sections come from the active theme's patterns and from the WPZOOM section catalog, which works on any theme once the site is connected to WPZOOM AI with an email (free) or an Inspiro Premium license. Starter sites and AI-written pages need Inspiro Starter Sites. Content abilities need WPZOOM Portfolio, WPZOOM Forms or Recipe Card Blocks. Elementor page editing needs Elementor; it covers the classic widgets that WPZOOM demos use, while Elementor 4's atomic elements are left to Elementor's own abilities. The SEO abilities need Yoast SEO or Rank Math; with both active, Yoast SEO's fields are used.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate it. There are no settings; Settings → WPZOOM AI Connect shows the status and the connector URL.
3. Application passwords must be available (your site needs HTTPS).

== Frequently Asked Questions ==

= Is AI Connect free? =

Yes. The plugin is free, and the free plan of the WPZOOM connector holds back no ability and includes 200 tool calls a day, which covers ordinary editing. A tool call is one read or one change your AI makes on your site; the count starts again at midnight UTC. If you work on a site all day, a WPZOOM theme license, the All Access Pass or the All Themes Package gives 500 calls a day, and AI Connect Plus ($9 a month or $79 a year) gives 2,000. You see today's usage and can upgrade on your [WPZOOM AI account](https://mcp.wpzoom.com/plan). When the day's calls are used up, your AI tells you and your site stays as it is; work continues the next day or after you upgrade. The daily number belongs to the WPZOOM connector: if you reach the abilities through another MCP plugin on your site, that plugin's own terms apply.

= Does the AI get full access to my site? =

No. The connection is an application password named "WPZOOM AI Connect" for the WordPress user who approved it, and this plugin gives requests made with it a reduced copy of that user's permissions. Through it the AI can work on content (posts, pages, media, menus), the theme's design settings and the abilities listed on the status page. It can never delete plugins or themes, install or switch themes, create, edit or delete users, add or remove application passwords, change the Settings screens, edit theme or plugin files, save unfiltered HTML or scripts or use XML-RPC, and it reaches only WordPress core's REST API, the Abilities API and oEmbed. The one kind of code it may add is Additional CSS, under WordPress's own edit_css permission, and you can switch that off on the AI Connect screen. There (Settings tab) you can also keep the AI away from the design, menus, the site title or deleting, make posts, pages or media read-only, and protect single pages it may read but not change. It updates themes and plugins, or installs a plugin from WordPress.org, only if you switch on "Let your AI install updates" or "Let your AI install plugins" there, and turns a plugin off only with "Let your AI turn plugins off" (all off by default). New pages and posts default to drafts. The AI can move a post or page to the trash when you ask, never delete it for good, and undo brings it back. Your own sessions and your other application passwords are not affected. Disconnect any time from the AI Connect screen or under Users → Profile → Application Passwords.

= Can the AI install, update or remove plugins and themes? =

It can never delete plugins or themes, install or switch themes, import demo content, manage users or save JavaScript or PHP, and the connection's permissions exclude all of that even when the connected user is an administrator.

Installing plugins is off by default. If you switch on "Let your AI install plugins" on the AI Connect screen (Settings tab), the AI can install and activate plugins from WordPress.org, one at a time and after you confirm, or activate one you already have. It can't install from a link or a file, or install plugins made to run code or manage files. It loads your homepage afterwards and deactivates the plugin if it broke the site.

Updates are off by default: the AI lists which updates are available and you install them in Dashboard → Updates. If you switch on "Let your AI install updates" on the AI Connect screen (Settings tab), the AI can install theme and plugin updates too, one at a time and after you confirm, through WordPress's own updater. After each update it loads your homepage, and if the update broke the site the previous version is put back automatically. It never updates WordPress itself. Switch it off again at any time.

Turning plugins off is not allowed by default either. If you switch on "Let your AI turn plugins off" (Settings tab), the AI can deactivate one plugin at a time after you confirm, and activate it again later. It loads your homepage afterwards and turns the plugin on again if the site breaks without it. The plugin's files and settings stay. Security, login and activity log plugins, and plugins another plugin needs, can only be turned off by you on the Plugins screen.

= Does this send my content to WPZOOM? =

The abilities run on your site. AI features that generate content (demo generation, page building) call ai.wpzoom.com, the same service the WPZOOM themes already use.

= What does the WPZOOM connector keep? =

Your sign-in email, the address of each site you connect, its application password (encrypted), and the changes the AI made (30 days, for undo). To find and fix problems it also logs each request, without its content: the time, the site, the AI app, the tool used, whether it worked and the error if not, plus the plugin, WordPress and PHP versions and the active theme. These logs are kept for 90 days. It also keeps your plan and, if you link one, your WPZOOM license key (encrypted). If you subscribe to AI Connect Plus, the payment is handled by Stripe: the connector keeps the subscription's status and Stripe's customer and subscription numbers, never your card details.

= How is AI Connect different from WPVibe, Easy MCP AI or the MCP Adapter? =

Those plugins turn your site into an MCP server for the abilities that WordPress and your plugins register. AI Connect works alongside them: its abilities show up in them too, with no extra setup. What it adds is knowledge of WPZOOM themes and plugins (theme settings, design sections, starter sites, forms, portfolios and recipes), the WPZOOM connector that you add from Claude's or ChatGPT's own directory, so there is no address or key to paste, and a connection that stays limited even for administrators (see the FAQ above). Use whichever fits your setup, or both.

= Which AI assistants work? =

Any MCP client: [Claude](https://claude.ai/directory/wpzoom) (web, desktop, Claude Code), [ChatGPT](https://chatgpt.com/plugins/plugin_asdk_app_6aedb19b4eb081919d3c14e622ad8e01), Cursor and others, through the WPZOOM connector or another MCP plugin on your site. The [documentation](https://www.wpzoom.com/documentation/ai-connect/) has a guide for each.

= I build sites for clients. Can I keep AI Connect to myself? =

Yes. On the AI Connect screen's Settings tab, choose which administrators see AI Connect. The others don't get its menu, its screen or its notices. They still see the plugin on the Plugins screen, and each connection stays listed on the connected user's profile, so the site owner can always remove it. To set this up on many sites, add `define( 'WPZOOM_AI_CONNECT_ADMINS', 'your-login' );` to wp-config.php (logins, user IDs or emails, separated by commas).

== External services ==

This plugin works with two WPZOOM services. Nothing is sent to either until you use the feature that needs it.

* **WPZOOM connector** ([mcp.wpzoom.com](https://mcp.wpzoom.com/)): the service that WPZOOM in Claude's and ChatGPT's directories connects to, and the address you add in Cursor or another MCP app. When you press "Connect this site", WordPress asks you to approve an application password for your user, and it is sent to the connector, which stores it encrypted and uses it to call this site's abilities when your AI asks. Connecting lets the connector act on this site as your user, within the limits described in the FAQ, until you disconnect. With each request it tells this site which WPZOOM account (sign-in email) the connection belongs to; the plugin saves it with your user and shows it on its screen, so you know which email to use in your AI app. The connector keeps your sign-in email, each connected site's address, the changes the AI made (30 days) and a request log without content (90 days). It counts the tool calls your account makes each day and stops at your plan's daily number (200 on the free plan). A paid plan, AI Connect Plus, is offered on the connector's own account page and paid through Stripe there; this plugin sends nothing to Stripe. The links to your account pages (SEO, Vibe-code, Site report, Activity) carry this site's address, so they open on the right site; nothing is sent until you click one. "Check my site", on the AI Connect screen and in the deactivation survey, sends this site's address when you press it: the connector asks for the site's public REST API index and answers what it got. It keeps the answer without the address.
* **WPZOOM AI** (ai.wpzoom.com): AI page building and the free AI registration (your email and a 6-digit code) run through the Inspiro Starter Sites plugin's AI client, only when you ask for them. This plugin sends two things there, each only when you press its button: when you deactivate it, a short survey asks why, and "Submit & Deactivate" sends your answers with the plugin, WordPress and PHP versions, your language, your theme, how far setup got, how long the plugin was installed and, if you pressed "Check my site", its result ("Skip & Deactivate" sends nothing); and "Share feedback" on the AI Connect screen sends your message with the plugin and WordPress versions. Your email (and, in the survey, your site address) is included only when you tick the box that allows a reply.

[Terms](https://www.wpzoom.com/terms-and-conditions/) · [Privacy policy](https://www.wpzoom.com/privacy-policy/)

== Screenshots ==

1. Ask in Claude, ChatGPT or any MCP app, and AI Connect makes the change on your WordPress site. New pages start as drafts.
2. Works with the plugins you use: Elementor, Yoast SEO, Rank Math, All in One SEO, WooCommerce, WP Rocket and other page caches, WPCode, and any plugin that adds WordPress abilities.
3. Free to start: 200 tool calls a day on the free plan, 2,000 with AI Connect Plus. No credits and no fee per change; you use your own Claude, ChatGPT or other AI plan.
4. Built to be safe: drafts first, undo for 30 days, and a connection that can't delete anything for good, manage users or add scripts.
5. Get started: pick your AI app, connect the site, then copy a first thing to ask.
6. What your AI can do on this site, with a request to try for each.
7. Site checkup: what is worth fixing. Your AI can fix most of it for you.
8. Settings: choose which content your AI may read or edit.

== Changelog ==

= 0.27.0 =
* New: your AI can turn a plugin off and on again, for example one with a security hole (AI Connect > Settings, off by default)

= 0.26.1 =
* Improved: updates of inactive themes and plugins install faster

= 0.26.0 =
* New: your AI can move, copy and remove sections, columns and widgets on Elementor pages
* New: Roadmap link to see planned features and vote for ideas (AI Connect screen)

= 0.25.0 =
* New: All in One SEO support for SEO titles, descriptions, keyphrases and noindex

= 0.24.0 =
* New: SEOPress support for SEO titles, descriptions, keywords and noindex
* Fixed: clearing a Rank Math focus keyword and its extra keywords together left one behind

= 0.23.0 =
* New: WooCommerce section for what your AI may do with products and orders (AI Connect → Settings)
* New: your AI sends you a link to open orders, products and other content to it, with one click

= 0.22.0 =
* New: "Check my site" finds what blocks the connection and how to fix it (AI Connect → Connect this site)
* New: choose what your AI may change, and protect single pages from it (AI Connect → Settings)
* New: SEO and Vibe-code pages that show what they do and how to start (AI Connect menu)

= 0.21.1 =
* Improved: stricter checks on what the AI connection can do

= 0.21.0 =
* New: links to SEO, Vibe-code, your site report and activity (AI Connect → What it can do)
* New: SEO in the AI Connect menu, and a link to your account

= 0.20.0 =
* New: your AI can move posts and pages to the trash, and bring them back
* Improved: edits and undo leave the rest of a page's code exactly as it was
* Improved: "Watch the video" opens the new setup tutorial
* Fixed: embeds removed from a page when your AI edited another part of it

= 0.19.0 =
* New: let your AI install plugins from WordPress.org (AI Connect → Settings, off by default)

= 0.18.0 =
* New: "Add to Claude" and "Add to ChatGPT" buttons right after you connect the site
* Improved: the review request shows once, on the AI Connect screen, after your AI first uses the site
* Improved: no AI Connect notices on the Dashboard and Plugins screens

= 0.17.0 =
* New: install the Custom Features add-on with one click from your WPZOOM AI account
* Fixed: form fields your AI made without a width

= 0.16.0 =
* New: keyphrase synonyms and related keyphrases (Yoast SEO Premium)
* New: your AI can read a post's SEO and readability scores
* Fixed: apostrophes in Yoast SEO titles saved with a backslash

= 0.15.1 =
* Improved: turn on AI updates in one click from your sites page on mcp.wpzoom.com

= 0.15.0 =
* New: let your AI install theme and plugin updates (AI Connect → Settings, off by default)

= 0.14.1 =
* Fixes & improvements

= 0.14.0 =
* New: link to your site report
* Local sites are flagged before you try to connect
* Other plugins' notices are hidden on the AI Connect screen
* Fixes & improvements

= 0.13.0 =
* New: the AI Connect screen is split into tabs (Get started, What it can do, Site checkup, Settings and Developers), so there is less scrolling. It opens on Get started until your AI has used the site, then on What it can do.
* New: every card under What it can do has an example prompt you can copy.
* New: a "Watch the video" button next to "How it works" while setup isn't finished.
* New: Settings tab, "Who sees AI Connect": keep the menu, the screen and its notices to the administrators you choose, for example when you build a site for a client. The `WPZOOM_AI_CONNECT_ADMINS` constant in wp-config.php sets the same list by login, user ID or email.
* New: a short notice on the Dashboard and Plugins screens two days after installing when the site isn't connected yet, saying where setup stopped and how to finish it.
* New: once you have used AI Connect for a while, a notice asks whether you'd like to rate it on WordPress.org. "Maybe later" hides it for 30 days.
* New: a "Share feedback" button on the AI Connect screen: tell us in a sentence what your AI should do next. Anonymous unless you ask for a reply.
* Improved: Site checkup lists every check, not only the ones to fix.
* Improved: the new AI Connect icon on the screen.

= 0.12.6 =
* Improved: WPZOOM is now in Claude's connector directory and in ChatGPT's plugin directory. The guides on the AI Connect screen have an "Add to Claude" and an "Add to ChatGPT" button, so there is no address to paste. Adding it by address is still explained under each guide.

= 0.12.5 =
* Changed: the plugin is now listed as "WPZOOM AI Connect – MCP Connector for Claude & ChatGPT", so it is easier to find when you search for MCP. Nothing changes on your site or in your connection.

= 0.12.4 =
* Improved: the AI Connect screen shows which WPZOOM account (email) your site is connected to, and tells you to sign in with that email when you add WPZOOM to Claude or ChatGPT. It doesn't have to match your Claude or ChatGPT login.

= 0.12.3 =
* Improved: every message the plugin shows or sends to your AI app can now be translated: the site check, theme settings, accessibility check, updates list, recipes, SEO, Elementor, forms and starter-site messages, plus the names and descriptions of what the AI can do.

= 0.12.2 =
* Improved: after you connect your site, the AI Connect screen says whether an AI has used it yet. Until one does, it shows the one remaining step: adding WPZOOM to Claude, ChatGPT or another AI app.
* Fixed: installing the plugin from another plugin's or a theme's setup screen (such as Inspiro Starter Sites) no longer jumps to the AI Connect welcome screen in the middle of that setup.
* Fixed: "Clear the page cache" and "Change Theme Options" were always refused through the connection, because they check the Settings permission, which the connection only has for reading. They work now; Settings themselves stay read-only.

= 0.12.1 =
* Security: WooCommerce's own AI abilities (query orders, update an order's status, add order notes, create, update and delete products) now follow your choice on the AI Connect screen. Before, they answered the connection even while orders were closed, because they check permissions in their own way. Orders stay closed unless you open them; Orders can now be set on the AI Connect screen too.
* Changed: WooCommerce products are readable through the connection by default (they are the public catalog), so an AI can list, search and discuss them right away; editing them still needs your choice on the AI Connect screen, and orders, coupons and customer data stay closed. Close products there if you prefer.

= 0.12.0 =
* New: the WPZOOM section catalog works on every theme. wpzoom/list-sections and wpzoom/insert-sections no longer need the Inspiro Starter Sites plugin: the plugin fetches the catalog from ai.wpzoom.com itself and renders the sections, with the site's colors (from theme.json on block themes), the theme's own buttons on block themes, photos from the site's Media Library and a neutral placeholder image when it has none (named in the result, so your AI asks you for photos). Premium sections still need an Inspiro Premium license; sections that need a plugin or published posts say so.
* New: wpzoom/connect-ai, wpzoom/verify-ai-code and wpzoom/ai-status work without Inspiro Starter Sites too (the connection is shared with it). The first catalog request on an unconnected site answers with the next step instead of an error.
* Changed: with Inspiro Starter Sites active, the catalog abilities keep using its code, cache and stylesheet.
* New: check a published page for common accessibility problems: missing alt text, empty or unclear links, skipped headings, unlabelled fields, missing page language, untitled embeds, and low contrast in the theme's own color settings, in colors set on blocks and in Elementor widgets. Each finding says where it is, how to fix it and which tool makes the change; the check itself changes nothing. An automated check finds common problems; it does not cover everything a person with a screen reader or keyboard would meet.
* Improved: theme settings on GeneratePress, Astra, Kadence, Blocksy, OceanWP, Neve, Hello Elementor, Twenty Twenty-Five and other themes: range sliders (logo width, sizes) are described as numbers with their limits, and a theme's cached stylesheet is refreshed after a change, so the front end shows it at once. The README lists what works on each theme.
* Fixed: theme settings whose ids contain brackets (GeneratePress, Astra, OceanWP) can now be changed through the connection; the abilities routed as DELETE read their input from the request body as well as the URL.

= 0.11.0 =
* New: change the site title and tagline through the connection (the AI asks for it often). The other Settings screens stay read-only for the connection, as before.

= 0.10.0 =
* New: read and set the Yoast SEO or Rank Math title, meta description, focus keyword and noindex flag of a post or page. Template variables are kept, titles over 60 characters and descriptions over 160 are flagged, and fields that were not passed are left alone. Canonical URLs, social previews and schema are not covered.

= 0.9.0 =
* New: choose on the AI Connect screen what your AI may do with each custom post type: no access, read, or read and edit. WordPress enforces your choice for the WPZOOM AI Connect connection. Posts and pages are not affected.
* Changed: custom post types are now closed to the connection until you open them, because some hold private data such as form entries or orders. WPZOOM's own types (portfolio, slideshow, recipes, forms and Elementor templates) stay open unless you close them. If your AI edits other custom post types built with Elementor, open them on the AI Connect screen.

= 0.8.0 =
* New: read and add Additional CSS (Customizer, or Site Editor styles on block themes). The AI adds small changes as labelled blocks it can replace or remove; CSS you wrote is not touched and WordPress keeps a revision of every change.
* CSS the Customizer would reject is refused, as are markup and @import. Writing needs WordPress's edit_css permission (administrators on a single site; nobody when DISALLOW_UNFILTERED_HTML is set).
* New: a switch on the AI Connect screen to stop the WPZOOM AI Connect connection changing Additional CSS. It is on by default.

= 0.7.3 =
* Security: requests made with the WPZOOM AI Connect application password now get a reduced copy of the user's permissions. They cannot install, update, activate or delete plugins and themes, manage users or application passwords, change the Settings screens, edit files or save unfiltered HTML, and they reach only WordPress core's REST API, the Abilities API and oEmbed (no XML-RPC). Your own sessions and other application passwords are unchanged.
* The readme now says which work is done by this plugin and which by the WPZOOM connector through WordPress's own REST API.

= 0.7.2 =
* Changed: the AI no longer imports starter sites. It lists them and links to the Inspiro Starter Sites screen, where you import the one you pick; then it can adapt the pages.
* Security: text, textarea and rich-text fields written to Elementor pages keep only the HTML a post may contain (no scripts, event handlers or iframes).
* Security: block markup sent for a portfolio item or recipe is filtered like post content.
* Security: creating a portfolio category also needs the taxonomy's manage_terms capability.

= 0.7.1 =
* Fixed: a missing translator comment, and notes on the cache plugins' own hooks the plugin calls (Plugin Check).

= 0.7.0 =
* Changed: the AI no longer updates themes or plugins. It can still list available updates and what blocks one; you install them in Dashboard → Updates.
* Removed: adding or reading Additional CSS. Change the look with theme settings, or edit Additional CSS in the Customizer or Site Editor yourself. CSS added earlier stays where it is.
* Security: theme settings and WPZOOM Theme Options that hold code (header and footer scripts, ad codes, custom CSS) are no longer listed or changed.
* Security: creating portfolio items, forms and recipes checks the capabilities of their own post types, including permission to publish and to create categories.
* Security: reading or editing a recipe or an Elementor page checks permission to edit that post.
* Security: available updates list themes only for users who can update themes, and plugins only for users who can update plugins.
* The status screen escapes all of its output when it is shown.

= 0.6.2 =
* Security: importing a starter site no longer installs or activates plugins. Plugins a demo needs that are not active are listed, so you can install them from the dashboard first.
* Security: a background job's status is shown only to the user who started it, or to an administrator.
* Security: the WPZOOM AI status (connected email, remaining generations) is limited to administrators.
* Security: creating a portfolio item or recipe with an image from a URL also needs permission to upload files.

= 0.6.1 =
* Responses to the WPZOOM connector name the plugin, WordPress and PHP versions, so errors can be traced to a version.

= 0.6.0 =
* New: edit pages built with Elementor. List Elementor pages and templates, read a page as a list of widgets with their content fields, and change texts, links, images, galleries and lists (team members, pricing features, slides). Saved through Elementor with a revision; the previous values are returned so the change can be undone.
* New: the page cache is cleared after each change made through the WPZOOM connector, and a "clear cache" ability (optionally regenerating Elementor CSS) is available when a change does not show. Turn the automatic clearing off with the wpzoom_ai_connect_clear_cache filter.

= 0.5.1 =
* WPZOOM themes with built-in AI abilities (theme settings, Theme Options) now provide those themselves; the plugin keeps its own copies for themes that don't.

= 0.5.0 =
* New: list available theme and plugin updates, with the reason when one cannot be installed (missing WPZOOM license, PHP or WordPress too old).
* New: update one theme or plugin. Active plugins are reactivated, the homepage is checked, and the previous version is restored if the update broke the site.
* The checkup flags updates for the active theme and plugins, and PHP versions without security support.

= 0.4.1 =
* Copies downloaded from wpzoom.com now receive updates in Dashboard → Updates until the plugin is available on WordPress.org.

= 0.4.0 =
* New: read and add Additional CSS in labelled changes that can be replaced or removed (classic and block themes).
* New: list and change WPZOOM → Theme Options on older WPZOOM themes.
* New: list, read and edit existing Recipe Card Blocks recipes.

= 0.3.5 =
* On Inspiro Premium, the AI's list-demos and import-demo tools no longer offer the Inspiro Starter Sites demos; they point the user to the theme's Demo Importer.

= 0.3.4 =
* With Inspiro Premium active, the welcome screen points at the theme's own Demo Importer instead of the Inspiro Starter Sites demos, which that plugin hides on Premium.

= 0.3.3 =
* The welcome screen's "Browse starter sites" button opened a broken address; it now opens the Import Demo page.

= 0.3.2 =
* The welcome screen's ChatGPT guide now says what is true: adding WPZOOM as a custom MCP server works on every paid ChatGPT plan, Plus included, not only Business and Enterprise.

= 0.3.1 =
* Theme-setting updates and demo imports are marked destructive in their ability annotations, so AI clients confirm before running them.
* The starter-sites list no longer carries a purchase link.

= 0.3.0 =
* New welcome screen (AI Connect in the admin menu): pick your AI, connect this site in one click, prompts to try, what your AI can do here, checkups worth fixing.
* Connections are shown and can be disconnected from the page.

= 0.2.0 =
* Starter sites, design-section catalog, portfolio, forms, recipes, license status and diagnostics.
* Settings → WPZOOM AI Connect status page.
* Fallback for hosts that strip the Authorization header.

= 0.1.0 =
* First release: site overview, theme settings, patterns.
