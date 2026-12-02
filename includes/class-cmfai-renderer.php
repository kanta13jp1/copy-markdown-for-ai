<?php
/**
 * Action bar renderer, shortcode, and optional auto-insert handler.
 *
 * @package CopyMarkdownForAi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the Copy as Markdown / Ask AI action bar across block, shortcode, and auto-insert.
 */
class CMFAI_Renderer {

	/**
	 * Registers shortcode and auto-insert hooks.
	 */
	public static function init() {
		add_shortcode( 'copy_markdown_for_ai', array( __CLASS__, 'render_shortcode' ) );
		add_filter( 'the_content', array( __CLASS__, 'maybe_auto_insert' ), 20 );
	}

	/**
	 * Ensures frontend style and script are enqueued when rendered outside a manual block.
	 */
	public static function enqueue_frontend_assets() {
		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( 'copy-markdown-for-ai/copy-markdown-for-ai' );
		if ( ! $block_type ) {
			return;
		}
		foreach ( (array) $block_type->style_handles as $style_handle ) {
			wp_enqueue_style( $style_handle );
		}
		foreach ( (array) $block_type->view_script_handles as $script_handle ) {
			wp_enqueue_script( $script_handle );
		}
	}

	/**
	 * Renders the action bar HTML.
	 *
	 * @param array<string, mixed> $args               Display overrides.
	 * @param string               $wrapper_attributes Optional block wrapper attributes string.
	 * @return string Safe HTML output.
	 */
	public static function render_bar( $args = array(), $wrapper_attributes = '' ) {
		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$settings = CMFAI_Settings::get_settings();
		$opts     = wp_parse_args(
			$args,
			array(
				'show_download'   => (bool) $settings['show_download'],
				'show_chatgpt'    => (bool) $settings['show_chatgpt'],
				'show_claude'     => (bool) $settings['show_claude'],
				'show_perplexity' => (bool) $settings['show_perplexity'],
				'copy_label'      => (string) $settings['copy_label'],
				'prompt_prefix'   => (string) $settings['prompt_prefix'],
			)
		);

		$markdown  = CMFAI_Markdown_Converter::from_post( $post );
		$title     = wp_strip_all_tags( get_the_title( $post ) );
		$permalink = (string) get_permalink( $post );
		$filename  = sanitize_file_name( $post->post_name ? $post->post_name : 'post-' . $post->ID ) . '.md';

		$payload_json = wp_json_encode(
			array(
				'markdown'         => $markdown,
				'filename'         => $filename,
				'copiedMessage'    => __( 'Copied Markdown to clipboard.', 'copy-markdown-for-ai' ),
				'copyErrorMessage' => __( 'Copy failed. Please download the .md file instead.', 'copy-markdown-for-ai' ),
				'downloadedMsg'    => __( 'Downloaded Markdown file.', 'copy-markdown-for-ai' ),
			),
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		);

		$providers = array();
		if ( ! empty( $opts['show_chatgpt'] ) ) {
			$providers['chatgpt'] = __( 'Ask ChatGPT', 'copy-markdown-for-ai' );
		}
		if ( ! empty( $opts['show_claude'] ) ) {
			$providers['claude'] = __( 'Ask Claude', 'copy-markdown-for-ai' );
		}
		if ( ! empty( $opts['show_perplexity'] ) ) {
			$providers['perplexity'] = __( 'Ask Perplexity', 'copy-markdown-for-ai' );
		}

		$wrap_attr = '' !== $wrapper_attributes
			? $wrapper_attributes
			: 'class="wp-block-copy-markdown-for-ai-copy-markdown-for-ai"';

		ob_start();
		?>
		<div <?php echo $wrap_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped via get_block_wrapper_attributes() or fixed attribute. ?>>
			<div class="cmfai-bar" role="region" aria-label="<?php esc_attr_e( 'Copy page as Markdown or ask AI', 'copy-markdown-for-ai' ); ?>">
				<div class="cmfai-bar__actions">
					<button type="button" class="cmfai-btn cmfai-btn--primary cmfai-copy-btn">
						<span class="cmfai-btn__icon" aria-hidden="true">&#128203;</span>
						<span class="cmfai-btn__label"><?php echo esc_html( (string) $opts['copy_label'] ); ?></span>
					</button>
					<?php if ( ! empty( $opts['show_download'] ) ) : ?>
						<button type="button" class="cmfai-btn cmfai-download-btn">
							<span class="cmfai-btn__icon" aria-hidden="true">&#8681;</span>
							<span class="cmfai-btn__label"><?php esc_html_e( 'Download .md', 'copy-markdown-for-ai' ); ?></span>
						</button>
					<?php endif; ?>
					<?php foreach ( $providers as $slug => $label ) : ?>
						<?php $ai_url = CMFAI_Markdown_Converter::build_ai_url( $slug, $title, $permalink, (string) $opts['prompt_prefix'] ); ?>
						<?php if ( '' !== $ai_url ) : ?>
							<a
								class="cmfai-btn cmfai-btn--ai"
								href="<?php echo esc_url( $ai_url ); ?>"
								target="_blank"
								rel="noopener noreferrer"
							>
								<span class="cmfai-btn__label"><?php echo esc_html( $label ); ?></span>
							</a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<span class="cmfai-status" role="status" aria-live="polite"></span>
				<script type="application/json" class="cmfai-payload"><?php echo $payload_json ? $payload_json : '{}'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON_HEX_TAG encoded via wp_json_encode. ?></script>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Shortcode handler `[copy_markdown_for_ai]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		$settings = CMFAI_Settings::get_settings();
		$parsed   = shortcode_atts(
			array(
				'show_download'   => $settings['show_download'] ? '1' : '0',
				'show_chatgpt'    => $settings['show_chatgpt'] ? '1' : '0',
				'show_claude'     => $settings['show_claude'] ? '1' : '0',
				'show_perplexity' => $settings['show_perplexity'] ? '1' : '0',
				'copy_label'      => (string) $settings['copy_label'],
			),
			is_array( $atts ) ? $atts : array(),
			'copy_markdown_for_ai'
		);

		self::enqueue_frontend_assets();

		return self::render_bar(
			array(
				'show_download'   => '1' === (string) $parsed['show_download'] || 'true' === strtolower( (string) $parsed['show_download'] ),
				'show_chatgpt'    => '1' === (string) $parsed['show_chatgpt'] || 'true' === strtolower( (string) $parsed['show_chatgpt'] ),
				'show_claude'     => '1' === (string) $parsed['show_claude'] || 'true' === strtolower( (string) $parsed['show_claude'] ),
				'show_perplexity' => '1' === (string) $parsed['show_perplexity'] || 'true' === strtolower( (string) $parsed['show_perplexity'] ),
				'copy_label'      => sanitize_text_field( (string) $parsed['copy_label'] ),
			)
		);
	}

	/**
	 * Auto-inserts the action bar on configured singular post types when not manually placed.
	 *
	 * @param string $content Post content HTML.
	 * @return string
	 */
	public static function maybe_auto_insert( $content ) {
		if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$settings = CMFAI_Settings::get_settings();
		if ( 'disabled' === $settings['auto_insert'] ) {
			return $content;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return $content;
		}

		if ( ! in_array( $post->post_type, (array) $settings['post_types'], true ) ) {
			return $content;
		}

		// Avoid duplicating if the post already embeds the block or shortcode.
		if ( has_block( 'copy-markdown-for-ai/copy-markdown-for-ai', $post ) || has_shortcode( $post->post_content, 'copy_markdown_for_ai' ) ) {
			return $content;
		}

		self::enqueue_frontend_assets();
		$bar = self::render_bar();

		if ( 'bottom' === $settings['auto_insert'] ) {
			return $content . $bar;
		}

		return $bar . $content;
	}
}
