=== Block Styles Manager – Custom CSS Block Styles for Gutenberg ===
Contributors: binsaifullah
Tags: block styles, custom css, gutenberg, block editor, css
Requires at least: 6.0
Tested up to: 7.0
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Custom CSS block styles with Live preview, scoped selectors, import/export. No page builder, no theme editing.

== Description ==

**Block Styles Manager** lets you create custom block styles with your own CSS and apply them to any WordPress block – right from the dashboard, with a live preview. Instead of editing theme files or loading a heavy page builder, you write lightweight, targeted CSS and it shows up as a selectable style in the block editor's **Styles** panel.

Whether you want a gradient button, an outlined heading, a card-style group, or a branded quote, you can build reusable **custom CSS block styles** in minutes and use them across your whole site.

= Why Block Styles Manager? =

* **No page builder, no bloat.** Your CSS loads only where it is needed, and styles are cached for speed.
* **Works with the block editor (Gutenberg).** Add styles to core blocks, third‑party blocks, and custom blocks alike.
* **Beginner friendly, developer ready.** Point‑and‑click for authors; filters, actions, and WP‑CLI for developers.
* **Safe by design.** Every stylesheet is sanitized before it is saved, so custom CSS can't be used to inject scripts.

= Key Features =

* **Custom CSS for any block** – target Paragraph, Heading, Image, Button, Group, Quote, and any registered block.
* **Live preview** – see your custom block style applied to sample blocks in real time as you type.
* **Auto‑generated selectors** – the plugin builds the exact `.is-style-…` selector for each block, with one‑click Copy and Insert.
* **Scope warnings** – get warned when a CSS selector isn't scoped to your style and could leak site‑wide.
* **CSS editor with linting and autocomplete** – a real code editor (CodeMirror) with error highlighting and Ctrl+Space autocomplete.
* **Enable / disable styles** – switch a style off without deleting it.
* **Duplicate styles** – clone a style in one click; its CSS is remapped to the new style automatically.
* **Import / export** – move your block styles between sites with a portable JSON file.
* **Global custom CSS** – a site‑wide CSS box for tweaks that aren't tied to a single block.
* **WP‑CLI support** – `wp blsm list`, `wp blsm export`, and `wp blsm import`.
* **Developer hooks** – `blsm_registered_styles` filter plus `blsm_cache_updated` and `blsm_style_saved` actions.
* **Translation ready** – full text domain support for localization.

= Perfect for =

* Adding **custom CSS to Gutenberg blocks** without touching your theme.
* Building a library of reusable **block style variations** for clients.
* Site owners who want **custom block styling** without a page builder.
* Agencies and freelancers who need portable, exportable styles.

= How it works =

1. Create a new **Block Style** from the dashboard.
2. Choose the block(s) it should apply to and write your CSS.
3. Save – your style appears in the block editor's **Styles** panel, ready to apply to any block.

This plugin gives you the control of custom CSS with the convenience of the block editor: a true **block styles manager** for modern WordPress.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/block-styles-manager` directory, or install the plugin through the **Plugins** screen in WordPress.
2. Activate the plugin through the **Plugins** screen.
3. Go to the new **Block Styles** menu to create your first custom block style.
4. Select your target block(s), write your CSS, watch the live preview, and publish.
5. Open the block editor, select a block, and pick your new style from the **Styles** panel.

== Frequently Asked Questions ==

= How do I add custom CSS to a specific block? =

Create a new Block Style, choose the block type under **Target Blocks**, and write your CSS in the editor. The plugin generates the exact selector (for example `.is-style-your-style`) so your CSS only affects that block style.

= Can I create custom block styles without coding? =

You still write CSS for the look you want, but everything around it is no‑code: selecting blocks, generating selectors, previewing, enabling/disabling, duplicating, and importing/exporting are all point‑and‑click.

= Does it work with any block, including custom and third‑party blocks? =

Yes. The plugin reads every block registered on your site, so you can style core blocks, third‑party blocks, and your own custom blocks.

= Will it slow down my site? =

No. Styles are cached and each style's CSS is only loaded where the block is used. There are no extra front‑end scripts.

= Does it work with block themes and Full Site Editing (FSE)? =

Yes. It works with classic themes and block (FSE) themes, since it registers standard block styles that the editor understands.

= Is the custom CSS safe? =

Yes. All CSS is sanitized before being saved – dangerous functions, protocols, and markup are blocked – and only users who can edit theme options can save styles.

= How is this different from the Customizer's Additional CSS? =

Additional CSS is one global stylesheet. Block Styles Manager creates named, reusable **block style variations** that authors can select per block in the editor, plus an optional global CSS box if you want both.

= Can I move my styles to another site? =

Yes. Use **Import / Export** to download all your styles as a JSON file and import them on another site, or use the WP‑CLI commands `wp blsm export` and `wp blsm import`.

== Screenshots ==

== Third Party Resources ==

* Slim Select (v2.8.2) - https://slimselectjs.com/ - License: MIT. Source code: https://github.com/brianvoe/slim-select

== Changelog ==

= 1.0.0 =
* Initial release.
* Create custom block styles with your own CSS for any registered block.
* Live preview of styles applied to sample blocks.
* Auto‑generated `.is-style-…` selectors with Copy and Insert.
* Advisory scope warnings for selectors that aren't scoped to a style.
* CSS editor with linting and Ctrl+Space autocomplete.
* Enable/disable and duplicate styles.
* Import/export styles as JSON.
* Global custom CSS on a Settings screen.
* WP‑CLI commands: `wp blsm list`, `wp blsm export`, `wp blsm import`.
* Developer hooks: `blsm_registered_styles` filter, `blsm_cache_updated` and `blsm_style_saved` actions.

== Upgrade Notice ==

= 1.0.0 =
Initial release of Block Styles Manager.
