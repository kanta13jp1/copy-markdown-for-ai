=== Copy Markdown for AI ===
Contributors: kanta13jp1
Tags: markdown, ai, copy, llm, block
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add lightweight Copy as Markdown, Download .md, and Ask AI buttons (ChatGPT, Claude, Perplexity) to your WordPress posts and pages.

== Description ==

**Copy Markdown for AI** converts your post or page content into clean, AI-ready Markdown directly on your WordPress site and adds a fast, accessible action bar so human visitors and AI workflows can copy or open the page in seconds.

**Features:**

* **Copy as Markdown**: One-click copy to clipboard with post title, canonical URL, publish date, headings, lists, code blocks, links, images, blockquotes, and GFM tables.
* **Download .md**: Instant client-side `.md` file download using the post slug.
* **Ask AI Links**: Pre-filled outbound links for **ChatGPT**, **Claude**, and **Perplexity** (optional) without sending any API requests or requiring API keys.
* **Flexible Placement**: Auto-insert at the top or bottom of Posts/Pages, place the Gutenberg block (`Copy Markdown for AI`), or use the `[copy_markdown_for_ai]` shortcode anywhere.
* **Lightweight & Privacy-Friendly**: Pure PHP `DOMDocument` conversion and zero third-party JS dependencies or tracking cookies.

== Installation ==

1. Upload the `copy-markdown-for-ai` folder to `/wp-content/plugins/` or install the plugin ZIP via **Plugins > Add New > Upload Plugin**.
2. Activate **Copy Markdown for AI** from the **Plugins** screen.
3. Visit **Settings > Copy Markdown for AI** to choose auto-insert position (`Top`, `Bottom`, or `Disabled`), post types, and visible buttons.

== Frequently Asked Questions ==

= Does this plugin require external API keys? =

No. Markdown conversion runs locally in PHP on your WordPress server, and the Ask AI buttons open standard prompt URLs in a new browser tab when clicked by a visitor.

= Can I place the bar manually instead of auto-inserting it? =

Yes. Set **Auto-Insert Position** to **Disabled** in **Settings > Copy Markdown for AI**, then insert the **Copy Markdown for AI** block in the Block Editor or use the `[copy_markdown_for_ai]` shortcode.

= What happens if the plugin already appears as a block or shortcode inside a post? =

Auto-insertion automatically skips posts that already contain the block or shortcode to avoid duplicate action bars.

== Screenshots ==

1. Front-end Copy Markdown for AI action bar displaying Copy as Markdown, Download .md, Ask ChatGPT, and Ask Claude buttons with instant clipboard confirmation.

== Changelog ==

= 0.1.0 =
* Initial MVP release with pure-PHP HTML-to-Markdown conversion, dynamic Gutenberg block, `[copy_markdown_for_ai]` shortcode, Settings API page, Copy/Download `.md` actions, and Ask ChatGPT / Claude / Perplexity links.
