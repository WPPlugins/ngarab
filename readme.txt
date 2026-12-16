=== (ng)Arab ===
Contributors: khoirulaksara
Donate link: https://paypal.me/gonzsky
Tags: arabic, font, quran, typography, lpmq
Requires at least: 5.8
Tested up to: 7.0
Stable tag: 3.2.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Professional Arabic typography. Display beautiful Arabic text with high-performance fonts, colorization, transliterations, and Gutenberg support.

== Description ==

**(ng)Arab** (pronounced 'Ngarab') is designed for bloggers, scholars, and developers who want to display Arabic text, such as Quranic verses or Hadiths, with high-quality typography.

The plugin utilizes professional Arabic fonts in lightweight WOFF2 format, ensuring maximum legibility and aesthetic appeal for any international project.

* **Gutenberg Ready**: Full support for the Block Editor with a native **(ng)Arab** block.
* **Font Selection**: Choose from 6+ professional Arabic fonts including **LPMQ**, **Amiri**, and **Scheherazade**.
* **Transliteration & Translation**: Add latin reading and meaning labels directly under the Arabic text.
* **Color Customization**: Easily change the color of your Arabic text via a color picker.
* **Copy to Clipboard**: One-click copy button for your visitors to easily copy the Arabic text.
* **Standardized Font**: Lightweight WOFF2 format for lightning-fast performance.
* **Shortcode Helper**: Convenient button in both Classic and Block editors.

== Installation ==

1. Upload the `ngarab` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Use the `[ngarab]` shortcode or the new **editor button** to insert your Arabic text.

== Frequently Asked Questions ==

= How do I use the new features? =
You can use the **(ng)Arab block** in Gutenberg for the best experience. For shortcodes, use: `[ngarab font="lateef" color="#ff0000" trans="Bismillah" trj="Dengan nama Allah" show_copy="1"] Teks Arab [/ngarab]`.

= Where can I change the font and size? =
Navigate to **Settings -> (ng)Arab** in your WordPress dashboard to find all customization options.

== Screenshots ==

1. Arabic text displayed.
2. The settings page for customizing typography and selecting fonts.
3. Shortcode helper button in the editor toolbar.
4. Block editor interface.

== Upgrade Notice ==
= 3.2.0 =
Major performance, security, and WordPress 7.0 compatibility update: conditional asset loading, on-demand Google Fonts, Block API v3 support, and security hardening.

= 3.1.1 =
Tested up to: 7.0

= 3.1.0 =
Arabic Number Conversion & Enhanced RTL Editor. This update adds support for converting Western digits to Arabic numerals and improves the right-to-left editing experience.

= 3.0.0 =
Initial Official Release. This version includes full Gutenberg support, premium typography, and repository-compliant security updates.

== Changelog ==
= 3.2.0 =
* **Performance**: Conditional frontend asset loading — CSS and JS are now loaded only on pages containing the `[ngarab]` shortcode or `(ng)Arab` block, and the clipboard script only loads when the Copy button is enabled.
* **Performance**: Removed render-blocking `@import` Google Fonts from CSS; Google Fonts now load on demand for the active font only (zero external requests when using local LPMQ font) with `font-display: swap`.
* **Performance**: Reused WordPress core's built-in `clipboard` script handle, removed per-request `get_file_data()` and `filemtime()` disk I/O, and restricted admin files/hooks to `is_admin()`.
* **Block Editor**: Upgraded `(ng)Arab` block to Block API v3 (`useBlockProps`) for full WordPress 6.3–7.0 iframed editor compatibility, synced saved defaults into the editor preview, fixed missing `align` and `convertNum` PHP attributes, and added a server-side fallback for legacy `ngarab/main` blocks.
* **Security**: Added strict sanitization for shortcode `size`, `height`, `color`, `align`, and content (`wp_kses_post`), capability checks on the settings page, and `rel="noopener noreferrer"` on external links.
* **Bug Fixes**: Fixed Classic Editor TinyMCE `copy="yes"` vs `show_copy="1"` mismatch (with legacy alias preserved), guarded `wp.i18n` in Classic Editor, fixed rapid double-click on the Copy button, and added `ngarab_convert_numbers` cleanup to `uninstall.php`.

= 3.1.1 =
Tested up to: 7.0

= 3.1.0 =
* **Arabic Number Conversion**: Added feature to convert Western digits (0-9) to Arabic numerals (٠-٩).
* **Text Alignment**: Added option for Left, Center, and Right alignment.
* **Global Settings**: Added a toggle for global number conversion control.
* **Shortcode & Block Support**: New `convert_num` and `align` attributes.
* **Enhanced RTL Editor**: Improved right-to-left support and font styling in the editor modals.
* **Font Update**: Optimized font stacks and set Scheherazade New as the default font.

= 3.0.0 =
* **Initial Official Release**.
* **Gutenberg Ready**: Full support for the Block Editor with a native (ng)Arab block.
* **Classic Editor Support**: Integrated TinyMCE shortcode generator.
* **Premium Typography**: 6+ professional Arabic fonts including LPMQ, Amiri, and Lateef.
* **Advanced Features**: Live transliteration, translation, and color customization.
* **User Experience**: One-click Copy to Clipboard functionality and live font previews.
* **Performance**: Optimized WOFF2 font loading and clean, modular script architecture.
* **Compliance**: 100% WordPress.org guideline compliant code, security, and sanitization.

= 2.0.0 (Internal Release - 2015) =
* **Performance Optimization:** Migrated font assets from .ttf to .woff2 format for significantly faster loading times and smaller file sizes.
* Improved cross-browser compatibility for Arabic script rendering.

= 1.0.0 (Private Release - 2014) =
* Initial private release for internal projects and specific clients.
* Core features for converting Latin text to (ng)Arab characters.
* Basic selection of calligraphy-style fonts.