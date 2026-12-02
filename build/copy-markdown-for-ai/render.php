<?php
/**
 * Server-side render callback for the Copy Markdown for AI block.
 *
 * @package CopyMarkdownForAi
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cmfai_args = array(
	'show_download'   => isset( $attributes['showDownload'] ) ? (bool) $attributes['showDownload'] : true,
	'show_chatgpt'    => isset( $attributes['showChatgpt'] ) ? (bool) $attributes['showChatgpt'] : true,
	'show_claude'     => isset( $attributes['showClaude'] ) ? (bool) $attributes['showClaude'] : true,
	'show_perplexity' => ! empty( $attributes['showPerplexity'] ),
);

if ( ! empty( $attributes['copyLabel'] ) ) {
	$cmfai_args['copy_label'] = sanitize_text_field( (string) $attributes['copyLabel'] );
}

echo CMFAI_Renderer::render_bar( $cmfai_args, get_block_wrapper_attributes() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wrapper escaped by get_block_wrapper_attributes() and inner markup escaped inside render_bar().
