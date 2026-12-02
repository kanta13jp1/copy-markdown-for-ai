<?php
/**
 * Uninstall cleanup for Copy Markdown for AI.
 *
 * @package CopyMarkdownForAi
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cmfai_settings' );
