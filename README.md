# WPZOOM AI Connect: MCP Connector for Claude & ChatGPT

Connect Claude, ChatGPT or any MCP app to your WordPress site and edit it by chat: pages, theme settings, design sections and more. New pages start as drafts, and every change can be undone.

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/wpzoom-ai-connect)](https://wordpress.org/plugins/wpzoom-ai-connect/)
[![WordPress Plugin Rating](https://img.shields.io/wordpress/plugin/stars/wpzoom-ai-connect)](https://wordpress.org/plugins/wpzoom-ai-connect/#reviews)
[![Active Installs](https://img.shields.io/wordpress/plugin/installs/wpzoom-ai-connect)](https://wordpress.org/plugins/wpzoom-ai-connect/)
[![Tested up to](https://img.shields.io/wordpress/plugin/tested/wpzoom-ai-connect)](https://wordpress.org/plugins/wpzoom-ai-connect/)
[![PHP](https://img.shields.io/wordpress/plugin/required-php/wpzoom-ai-connect)](https://wordpress.org/plugins/wpzoom-ai-connect/)
[![License](https://img.shields.io/badge/license-GPL--2.0%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

[![WPZOOM AI Connect: edit your WordPress site by chatting with AI](.wordpress-org/banner-1544x500.png)](https://wordpress.org/plugins/wpzoom-ai-connect/)

[Download on WordPress.org](https://wordpress.org/plugins/wpzoom-ai-connect/) &nbsp;·&nbsp; [Documentation](https://www.wpzoom.com/documentation/ai-connect/) &nbsp;·&nbsp; [Add to Claude](https://claude.ai/directory/wpzoom) &nbsp;·&nbsp; [Add to ChatGPT](https://chatgpt.com/plugins/plugin_asdk_app_6aedb19b4eb081919d3c14e622ad8e01) &nbsp;·&nbsp; [Watch the video](https://www.youtube.com/watch?v=sj3ZhG-rFlI) &nbsp;·&nbsp; [Support Forum](https://wordpress.org/support/plugin/wpzoom-ai-connect/)

## Try asking

- "Show me an overview of my site and what you can change."
- "Switch my site to a darker color palette."
- "Rewrite my About page so it sounds clearer. Show me the new text first."
- "Create a Services page with a hero, three services and a pricing section, as a draft."
- "Run a checkup of my site."

## How it works

The plugin registers **WordPress abilities** (the Abilities API in WordPress 6.9+): small, described actions such as "list the theme's settings" or "add these sections to a page". An MCP client discovers them and offers them to your AI as tools. Instead of guessing option names, the assistant sees your theme the way the Customizer does, every setting with its label, choices and current value. Instead of writing HTML, it inserts the design sections your theme ships.

```mermaid
sequenceDiagram
    participant U as You
    participant A as Your AI app<br/>(Claude, ChatGPT, Cursor…)
    participant C as WPZOOM connector<br/>(mcp.wpzoom.com)
    participant S as Your WordPress site<br/>(this plugin)
    U->>A: "Switch my site to a darker palette"
    A->>C: Which tools does this site have?
    C->>S: Reads the site's abilities
    S-->>A: Theme settings, sections, pages…
    A->>U: Proposes the change
    U->>A: Confirms
    A->>C: Runs the tool
    C->>S: Calls the ability as the connected user
    S-->>U: The change is made, and can be undone
```

The plugin ships no transport, no OAuth and no tokens of its own. The connection is an application password you approve on your own site, and the abilities also work with any other MCP client installed on the site: WPVibe, Easy MCP AI, the official MCP Adapter and the WordPress AI client.

## What your AI can do

### Design and theme settings
- **Theme settings**: colors, the global palette, header and footer layout, fonts, the slider and the rest of the Customizer, on themes built on the WPZOOM framework (Inspiro Premium, Foodica and others)
- **Theme Options** of older WPZOOM themes (Tribune, Indigo, Foodica, Academica and more): homepage sections, featured categories, banners
- **Additional CSS** for small visual changes no setting covers. Each change is a labelled block, CSS you wrote is never touched, and you can switch this off

### Pages and sections
- **Design sections** from your theme (hero, services, pricing, FAQ, team, testimonials, contact…), added to a page or used to start a draft
- **100+ free sections** from the WPZOOM catalog on any theme, more with an Inspiro Premium license. They take your site's colors and buttons and your own photos
- **Elementor pages**: read a page's widgets and change their texts, links, images and lists, or move, copy and remove its sections, columns and widgets, saved through Elementor with a revision
- **Starter sites** of Inspiro Starter Sites: browse them, then adapt the imported pages to your business, or build new draft pages with AI-written copy

### Content
- **Portfolio items, forms and recipe cards** with the WPZOOM plugins you use, including editing existing recipe cards
- **SEO fields** of Yoast SEO, Rank Math or SEOPress: title, description, focus keyword, the noindex flag, Yoast SEO Premium's synonyms and related keyphrases, and the SEO and readability scores
- **Site title and tagline**

### Checkups
- **Accessibility check** of a page: missing alt text, empty links, skipped headings, unlabelled fields, low contrast, and more
- **Diagnostics**: license, HTTPS, permalinks, front page, menus, outdated themes and plugins, an old PHP version
- **Available updates**, with what blocks one. You install them yourself, or switch on "Let your AI install updates" (off by default) and the AI installs theme and plugin updates one at a time, putting the old version back if one breaks the site
- **Plugins from WordPress.org**: your AI finds them, and installs one after you confirm if you switch on "Let your AI install plugins" (off by default)
- **Turning a plugin off**, for example one with a security hole, after you confirm and only if you switch on "Let your AI turn plugins off" (off by default)
- **Cache clearing** after every change made through the WPZOOM connector (WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, SiteGround, Kinsta, WP Engine and others)

Writing pages and posts, uploading images and editing menus is plain WordPress work: the WPZOOM connector does it through WordPress's own REST API, as the connected user.

## Built to be safe

- **Drafts first.** New pages start as drafts, and your AI asks before it changes settings or content.
- **Nothing is deleted for good**: content goes to the trash, and changes made through the WPZOOM connector can be undone for 30 days.
- **A limited connection.** The plugin gives the connection a reduced copy of the connected user's permissions, even for an administrator. It can never delete plugins and themes, switch themes, manage users or application passwords, change the Settings screens, edit files or save scripts.
- **Yours to revoke.** The connection is an application password named "WPZOOM AI Connect". Disconnect on the AI Connect screen, or revoke it on your profile, and access ends at once.

The limits are implemented in [`includes/class-wpzoom-ai-scope.php`](includes/class-wpzoom-ai-scope.php).

## Free, with a paid plan for heavy use

The plugin is free, and no ability is held back for a paid plan. The WPZOOM connector includes **200 tool calls a day** for free; each read or change your AI makes on your site is one call. A WPZOOM theme license gives 500 a day, and [AI Connect Plus](https://mcp.wpzoom.com/plan), the All Access Pass and the All Themes Package give 2,000. There are no credits and no fee per change, and you keep using your own Claude, ChatGPT or other AI plan.

The daily number belongs to the WPZOOM connector. If you reach the abilities through another MCP client on your site, that client's own terms apply.

## Installation

### From WordPress.org

1. Go to **Plugins > Add New** in your WordPress admin
2. Search for **WPZOOM AI Connect**
3. Click **Install Now**, then **Activate**

### From GitHub

```bash
cd wp-content/plugins
git clone https://github.com/wpzoom/wpzoom-ai-connect.git
```

The folder must be named `wpzoom-ai-connect`, the plugin's slug on WordPress.org. There's no build step.

## Getting started

1. Open **AI Connect** in your WordPress admin and pick your AI app
2. Add WPZOOM to it: from [Claude's connector directory](https://claude.ai/directory/wpzoom) or [ChatGPT's plugin directory](https://chatgpt.com/plugins/plugin_asdk_app_6aedb19b4eb081919d3c14e622ad8e01), or with the address `https://mcp.wpzoom.com/mcp` in Cursor and other MCP apps
3. Press **Connect this site** and approve the connection
4. Ask your AI: "Show me my site overview"

The [documentation](https://www.wpzoom.com/documentation/ai-connect/) has a step-by-step guide for each AI app.

## For developers

Every ability is a regular WordPress ability, so you can call one without any AI. With an application password:

```bash
curl -u admin:APP_PASSWORD "https://example.com/wp-json/wp-abilities/v1/abilities/wpzoom/diagnose/run"
```

Your own plugin's abilities reach the AI the same way. Register them with the Abilities API, and MCP clients can discover and run them like the plugin's own:

```php
add_action( 'wp_abilities_api_init', function () {
	wp_register_ability(
		'my-plugin/list-events',
		array(
			'label'               => __( 'List events', 'my-plugin' ),
			'description'         => __( 'Upcoming events with their date and place.', 'my-plugin' ),
			'category'            => 'site',
			'input_schema'        => array( 'type' => 'object', 'properties' => array() ),
			'output_schema'       => array( 'type' => 'object' ),
			'execute_callback'    => 'my_plugin_list_events',
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array( 'readonly' => true ),
			),
		)
	);
} );
```

A few hooks of the plugin itself:

| Hook | What it does |
|---|---|
| `wpzoom_ai_connect_clear_cache` (filter) | Return `false` to stop the automatic cache clearing after a change |
| `wpzoom_ai_connect_cleared_cache` (action) | Fires after the caches were cleared, so another cache can clear itself |
| `wpzoom_ai_connect_theme_settings_updated` (action) | Fires after theme settings were changed |
| `wpzoom_ai_connect_ability_post_types` (filter) | Which abilities read or change which post type |
| `WPZOOM_AI_CONNECT_ADMINS` (constant) | In `wp-config.php`: the administrators who see AI Connect, by login, ID or email |

[DEVELOPMENT.md](DEVELOPMENT.md) lists every ability with its permission, explains the authorization fallback and the connection's limits, and describes how a release is built.

## Requirements

- WordPress 6.9 or higher
- PHP 7.4 or higher
- A site served over HTTPS (application passwords need it)
- Claude, ChatGPT or another MCP app

## Security

Please report security problems privately, as described in [SECURITY.md](SECURITY.md), and not in a public issue.

## Contributing

Contributions are welcome. Please open a pull request against `main`:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/my-change`)
3. Commit your changes
4. Push the branch and open a pull request

Releases are deployed to WordPress.org from this repository with GitHub Actions.

## Bugs

Found a bug? [Open an issue](https://github.com/wpzoom/wpzoom-ai-connect/issues).

## Support

This repository is for development and is _not_ a support channel. For help, please use the [support forum](https://wordpress.org/support/plugin/wpzoom-ai-connect/) on WordPress.org, the [documentation](https://www.wpzoom.com/documentation/ai-connect/) or [WPZOOM support](https://www.wpzoom.com/support/).

## License

WPZOOM AI Connect is licensed under the [GPL v2 or later](LICENSE).

---

**Links:** [WordPress.org](https://wordpress.org/plugins/wpzoom-ai-connect/) | [Plugin page](https://www.wpzoom.com/plugins/ai-connect/) | [Documentation](https://www.wpzoom.com/documentation/ai-connect/) | [WPZOOM](https://www.wpzoom.com/)
