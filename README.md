# Copy Markdown for AI

Lightweight WordPress plugin that adds **Copy as Markdown**, **Download .md**, and **Ask AI** (`ChatGPT`, `Claude`, `Perplexity`) buttons to posts and pages.

## Features

- **Zero external dependencies**: Pure-PHP `DOMDocument` HTML-to-Markdown conversion (`CMFAI_Markdown_Converter`).
- **Three placement modes**: Auto-insert (`top` / `bottom` / `disabled`), Gutenberg dynamic block (`copy-markdown-for-ai/copy-markdown-for-ai`), and `[copy_markdown_for_ai]` shortcode.
- **WordPress Settings API**: Configurable under **Settings > Copy Markdown for AI** (`cmfai_settings`) with full uninstall cleanup.
- **Accessible UI**: WCAG-conscious contrast, `:focus-visible` outlines, and `aria-live="polite"` status feedback.

## Local Development

```bash
npm install
npm run lint:js
npm run lint:css
npm run build
npm run plugin-zip
```

Preview locally without PHP/Docker using WordPress Playground:

```bash
npx @wp-playground/cli server --port=9400 --mount=.:/wordpress/wp-content/plugins/copy-markdown-for-ai
```

## License

GPL-2.0-or-later
