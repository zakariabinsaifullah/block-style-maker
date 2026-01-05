=== Block Style Maker ===
Contributors: binsaifullah
Tags: block style, block editor, gutenberg, style, custom blocks
Requires at least: 6.0
Tested up to: 6.9
Stable tag: 1.0.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create custom block styles for any existing blocks using custom CSS.

== Description ==

Block Style Maker allows you to easily create and apply custom styles to any WordPress block. Instead of hardcoding styles in your theme or using a heavy page builder, you can define lightweight, targeted CSS for specific block types directly from the WordPress dashboard.

**Features:**

*   **Custom Post Type for Styles:** Manage your styles in a dedicated "Block Styles" menu.
*   **Target Specific Blocks:** Select which blocks (e.g., Paragraph, Heading, Image) your custom CSS should apply to.
*   **Scoped CSS:** The plugin automatically generates specific selectors to ensure your styles only apply to the blocks you've chosen.
*   **CSS Editor:** Built-in code editor for writing your CSS.
*   **Performance:** Styles are cached and loaded efficiently.

== Installation ==

1.  Upload the plugin files to the `/wp-content/plugins/block-style-maker` directory, or install the plugin through the WordPress plugins screen directly.
2.  Activate the plugin through the 'Plugins' screen in WordPress.
3.  Go to the new "Block Styles" menu item to create your first style.

== Frequently Asked Questions ==

= How do I target a specific block? =

In the "Block Style" editor, locate the "Target Blocks" setting and select the block types you want to style (e.g., `core/paragraph`). Then, write your CSS in the editor.

= Does this work with custom blocks? =

Yes, it retrieves all registered blocks on your site.

== Screenshots ==

1.  Block Style Maker editor interface.
2.  Selecting target blocks.

== Third Party Resources ==
*   Slim Select (v2.8.2) - https://slimselectjs.com/ - License: MIT. Source code: https://github.com/brianvoe/slim-select

== Changelog ==

= 1.0.1 =
*   Fix: Updated code prefix to avoid conflicts.
*   Fix: Improved data sanitization for CSS input.
*   Fix: Added documentation for bundled resources.

= 1.0.0 =
*   Initial release.
