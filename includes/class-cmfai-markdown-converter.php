<?php
/**
 * HTML-to-Markdown converter and AI prompt link builder.
 *
 * @package CopyMarkdownForAi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure-PHP HTML-to-Markdown converter with zero external dependencies.
 */
class CMFAI_Markdown_Converter {

	/**
	 * Converts a WP_Post object into clean Markdown text.
	 *
	 * @param WP_Post $post Target post object.
	 * @return string Markdown output.
	 */
	public static function from_post( WP_Post $post ) {
		$title     = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
		$permalink = get_permalink( $post );
		$published = get_the_date( 'Y-m-d', $post );

		$raw_content = (string) $post->post_content;
		// Remove this plugin's own block/shortcode before rendering content.
		$raw_content = preg_replace( '/<!--\s*wp:copy-markdown-for-ai\/copy-markdown-for-ai\b.*?\/-->/s', '', $raw_content );
		$raw_content = preg_replace( '/\[copy_markdown_for_ai\b[^\]]*\]/', '', $raw_content );

		$rendered_html = do_blocks( $raw_content );
		$rendered_html = wptexturize( $rendered_html );
		$rendered_html = wpautop( $rendered_html );

		$body_md = self::html_to_markdown( $rendered_html );

		$lines = array();
		if ( '' !== $title ) {
			$lines[] = '# ' . $title;
			$lines[] = '';
		}
		if ( $permalink ) {
			$lines[] = 'Source: ' . esc_url_raw( $permalink );
		}
		if ( $published ) {
			$lines[] = 'Published: ' . $published;
		}
		if ( ! empty( $lines ) ) {
			$lines[] = '';
		}
		if ( '' !== $body_md ) {
			$lines[] = $body_md;
		}

		$result = implode( "\n", $lines );
		$result = preg_replace( "/\n{3,}/", "\n\n", $result );

		return trim( (string) $result ) . "\n";
	}

	/**
	 * Converts an HTML fragment into Markdown.
	 *
	 * @param string $html HTML input.
	 * @return string Markdown output.
	 */
	public static function html_to_markdown( $html ) {
		$html = trim( (string) $html );
		if ( '' === $html ) {
			return '';
		}

		if ( ! class_exists( 'DOMDocument' ) ) {
			return trim( wp_strip_all_tags( $html ) );
		}

		$previous = libxml_use_internal_errors( true );
		$dom      = new DOMDocument( '1.0', 'UTF-8' );
		$wrapped  = '<?xml encoding="utf-8" ?><div id="cmfai-root">' . $html . '</div>';
		$dom->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$root = $dom->getElementById( 'cmfai-root' );
		if ( ! $root ) {
			return trim( wp_strip_all_tags( $html ) );
		}

		$md = self::render_children( $root, 0 );
		$md = preg_replace( "/[ \t]+\n/", "\n", $md );
		$md = preg_replace( "/\n{3,}/", "\n\n", $md );

		return trim( (string) $md );
	}

	/**
	 * Renders child DOM nodes into Markdown.
	 *
	 * @param DOMNode $node  Parent node.
	 * @param int     $depth Nesting depth for lists.
	 * @return string
	 */
	private static function render_children( DOMNode $node, $depth ) {
		$out = '';
		foreach ( $node->childNodes as $child ) {
			$out .= self::render_node( $child, $depth );
		}
		return $out;
	}

	/**
	 * Renders a single DOM node into Markdown.
	 *
	 * @param DOMNode $node  DOM node.
	 * @param int     $depth Nesting depth for lists.
	 * @return string
	 */
	private static function render_node( DOMNode $node, $depth ) {
		if ( XML_TEXT_NODE === $node->nodeType ) {
			return preg_replace( '/[ \t\r\n]+/', ' ', $node->nodeValue );
		}

		if ( XML_ELEMENT_NODE !== $node->nodeType ) {
			return '';
		}

		/** @var DOMElement $node */
		$tag = strtolower( $node->tagName );

		if ( in_array( $tag, array( 'script', 'style', 'noscript', 'svg', 'iframe' ), true ) ) {
			return '';
		}

		$class_attr = ' ' . $node->getAttribute( 'class' ) . ' ';
		if ( false !== strpos( $class_attr, ' cmfai-bar ' ) ) {
			return '';
		}

		switch ( $tag ) {
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				$level = (int) substr( $tag, 1 );
				$text  = trim( self::render_children( $node, $depth ) );
				return '' === $text ? '' : "\n\n" . str_repeat( '#', $level ) . ' ' . $text . "\n\n";

			case 'p':
				$text = trim( self::render_children( $node, $depth ) );
				return '' === $text ? '' : "\n\n" . $text . "\n\n";

			case 'br':
				return "  \n";

			case 'hr':
				return "\n\n---\n\n";

			case 'strong':
			case 'b':
				$text = trim( self::render_children( $node, $depth ) );
				return '' === $text ? '' : '**' . $text . '**';

			case 'em':
			case 'i':
				$text = trim( self::render_children( $node, $depth ) );
				return '' === $text ? '' : '*' . $text . '*';

			case 'code':
				if ( $node->parentNode && 'pre' === strtolower( $node->parentNode->nodeName ) ) {
					return $node->textContent;
				}
				$code = trim( $node->textContent );
				if ( '' === $code ) {
					return '';
				}
				$fence = false !== strpos( $code, '`' ) ? '``' : '`';
				return $fence . $code . $fence;

			case 'pre':
				$code = rtrim( $node->textContent, "\r\n" );
				return "\n\n```\n" . $code . "\n```\n\n";

			case 'blockquote':
				$inner = trim( self::render_children( $node, $depth ) );
				if ( '' === $inner ) {
					return '';
				}
				$quoted = preg_replace( '/^/m', '> ', $inner );
				return "\n\n" . $quoted . "\n\n";

			case 'a':
				$href = trim( $node->getAttribute( 'href' ) );
				$text = trim( self::render_children( $node, $depth ) );
				if ( '' === $href ) {
					return $text;
				}
				if ( '' === $text ) {
					$text = $href;
				}
				return '[' . $text . '](' . $href . ')';

			case 'img':
				$src = trim( $node->getAttribute( 'src' ) );
				if ( '' === $src ) {
					return '';
				}
				$alt = trim( $node->getAttribute( 'alt' ) );
				return '![' . $alt . '](' . $src . ')';

			case 'ul':
				return "\n\n" . self::render_list( $node, false, $depth ) . "\n\n";

			case 'ol':
				return "\n\n" . self::render_list( $node, true, $depth ) . "\n\n";

			case 'table':
				return "\n\n" . self::render_table( $node, $depth ) . "\n\n";

			default:
				return self::render_children( $node, $depth );
		}
	}

	/**
	 * Renders an HTML list (`ul` / `ol`) into Markdown.
	 *
	 * @param DOMElement $list    List element.
	 * @param bool       $ordered Whether ordered list.
	 * @param int        $depth   Current nesting depth.
	 * @return string
	 */
	private static function render_list( DOMElement $list, $ordered, $depth ) {
		$lines = array();
		$index = 1;
		$pad   = str_repeat( '  ', $depth );

		foreach ( $list->childNodes as $child ) {
			if ( XML_ELEMENT_NODE !== $child->nodeType || 'li' !== strtolower( $child->nodeName ) ) {
				continue;
			}
			$item   = trim( self::render_children( $child, $depth + 1 ) );
			$prefix = $ordered ? $index . '. ' : '- ';
			if ( '' !== $item ) {
				$lines[] = $pad . $prefix . preg_replace( "/\n+/", "\n" . $pad . '  ', $item );
			}
			++$index;
		}

		return implode( "\n", $lines );
	}

	/**
	 * Renders an HTML table into GitHub Flavored Markdown.
	 *
	 * @param DOMElement $table Table element.
	 * @param int        $depth Nesting depth.
	 * @return string
	 */
	private static function render_table( DOMElement $table, $depth ) {
		$rows = array();
		foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
			$cells = array();
			foreach ( $tr->childNodes as $cell ) {
				if ( XML_ELEMENT_NODE !== $cell->nodeType ) {
					continue;
				}
				$cname = strtolower( $cell->nodeName );
				if ( 'th' !== $cname && 'td' !== $cname ) {
					continue;
				}
				$text    = trim( preg_replace( '/\s+/', ' ', self::render_children( $cell, $depth ) ) );
				$cells[] = str_replace( '|', '\|', $text );
			}
			if ( ! empty( $cells ) ) {
				$rows[] = $cells;
			}
		}

		if ( empty( $rows ) ) {
			return '';
		}

		$col_count = max( array_map( 'count', $rows ) );
		$lines     = array();
		foreach ( $rows as $idx => $cells ) {
			$padded  = array_pad( $cells, $col_count, '' );
			$lines[] = '| ' . implode( ' | ', $padded ) . ' |';
			if ( 0 === $idx ) {
				$lines[] = '| ' . implode( ' | ', array_fill( 0, $col_count, '---' ) ) . ' |';
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * Builds a read-only outbound AI prompt URL for the given provider.
	 *
	 * @param string $provider      Provider slug (`chatgpt`, `claude`, `perplexity`).
	 * @param string $title         Post title.
	 * @param string $url           Post permalink.
	 * @param string $prompt_prefix Prompt instruction prefix.
	 * @return string Safe URL or empty string if unsupported.
	 */
	public static function build_ai_url( $provider, $title, $url, $prompt_prefix = '' ) {
		$prefix = trim( (string) $prompt_prefix );
		if ( '' === $prefix ) {
			$prefix = 'Read and summarize this page so I can ask follow-up questions:';
		}

		$prompt = trim( $prefix . ' ' . $title . ' ' . $url );
		$q      = rawurlencode( $prompt );

		switch ( $provider ) {
			case 'chatgpt':
				return 'https://chatgpt.com/?q=' . $q;
			case 'claude':
				return 'https://claude.ai/new?q=' . $q;
			case 'perplexity':
				return 'https://www.perplexity.ai/search/new?q=' . $q;
			default:
				return '';
		}
	}
}
