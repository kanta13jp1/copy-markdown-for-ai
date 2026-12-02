<?php
/**
 * Plugin Name:       Copy Markdown for AI
 * Description:       Add lightweight Copy as Markdown, Download .md, and Ask AI buttons to your posts and pages.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Tested up to:      6.8
 * Requires PHP:      7.4
 * Author:            kanta13jp1
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       copy-markdown-for-ai
 *
 * @package CopyMarkdownForAi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CMFAI_VERSION', '0.1.0' );
define( 'CMFAI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once CMFAI_PLUGIN_DIR . 'includes/class-cmfai-markdown-converter.php';
require_once CMFAI_PLUGIN_DIR . 'includes/class-cmfai-settings.php';
require_once CMFAI_PLUGIN_DIR . 'includes/class-cmfai-renderer.php';

/**
 * Registers block metadata and initializes plugin hooks.
 */
function cmfai_plugin_init() {
	if ( function_exists( 'wp_register_block_types_from_metadata_collection' ) ) {
		wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
	} else {
		register_block_type( __DIR__ . '/build/copy-markdown-for-ai' );
	}
}
add_action( 'init', 'cmfai_plugin_init' );

CMFAI_Settings::init();
CMFAI_Renderer::init();
