<?php
/**
 * Settings API registration and admin page for Copy Markdown for AI.
 *
 * @package CopyMarkdownForAi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages plugin settings using the WordPress Settings API.
 */
class CMFAI_Settings {

	const OPTION_NAME = 'cmfai_settings';
	const PAGE_SLUG   = 'copy-markdown-for-ai';

	/**
	 * Hooks into WordPress admin.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
	}

	/**
	 * Returns default option values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			'auto_insert'     => 'top',
			'post_types'      => array( 'post' ),
			'show_download'   => true,
			'show_chatgpt'    => true,
			'show_claude'     => true,
			'show_perplexity' => false,
			'copy_label'      => __( 'Copy as Markdown', 'copy-markdown-for-ai' ),
			'prompt_prefix'   => 'Read and summarize this page so I can ask follow-up questions:',
		);
	}

	/**
	 * Returns merged sanitized settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitizes user input before saving.
	 *
	 * @param mixed $input Raw option input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$allowed_positions = array( 'disabled', 'top', 'bottom' );
		$auto_insert       = isset( $input['auto_insert'] ) ? sanitize_key( (string) $input['auto_insert'] ) : $defaults['auto_insert'];
		if ( ! in_array( $auto_insert, $allowed_positions, true ) ) {
			$auto_insert = $defaults['auto_insert'];
		}

		$allowed_types = array( 'post', 'page' );
		$post_types    = array();
		if ( isset( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $pt ) {
				$clean_pt = sanitize_key( (string) $pt );
				if ( in_array( $clean_pt, $allowed_types, true ) ) {
					$post_types[] = $clean_pt;
				}
			}
		}

		$copy_label = isset( $input['copy_label'] ) ? sanitize_text_field( (string) $input['copy_label'] ) : $defaults['copy_label'];
		if ( '' === $copy_label ) {
			$copy_label = $defaults['copy_label'];
		}

		$prompt_prefix = isset( $input['prompt_prefix'] ) ? sanitize_text_field( (string) $input['prompt_prefix'] ) : $defaults['prompt_prefix'];

		return array(
			'auto_insert'     => $auto_insert,
			'post_types'      => array_values( array_unique( $post_types ) ),
			'show_download'   => ! empty( $input['show_download'] ),
			'show_chatgpt'    => ! empty( $input['show_chatgpt'] ),
			'show_claude'     => ! empty( $input['show_claude'] ),
			'show_perplexity' => ! empty( $input['show_perplexity'] ),
			'copy_label'      => $copy_label,
			'prompt_prefix'   => $prompt_prefix,
		);
	}

	/**
	 * Registers setting and fields.
	 */
	public static function register_settings() {
		register_setting(
			'cmfai_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		add_settings_section(
			'cmfai_main_section',
			__( 'Display & AI Action Bar Settings', 'copy-markdown-for-ai' ),
			array( __CLASS__, 'render_section_description' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'cmfai_auto_insert',
			__( 'Auto-Insert Position', 'copy-markdown-for-ai' ),
			array( __CLASS__, 'render_auto_insert_field' ),
			self::PAGE_SLUG,
			'cmfai_main_section'
		);

		add_settings_field(
			'cmfai_post_types',
			__( 'Auto-Insert Post Types', 'copy-markdown-for-ai' ),
			array( __CLASS__, 'render_post_types_field' ),
			self::PAGE_SLUG,
			'cmfai_main_section'
		);

		add_settings_field(
			'cmfai_buttons',
			__( 'Visible Buttons', 'copy-markdown-for-ai' ),
			array( __CLASS__, 'render_buttons_field' ),
			self::PAGE_SLUG,
			'cmfai_main_section'
		);

		add_settings_field(
			'cmfai_copy_label',
			__( 'Copy Button Label', 'copy-markdown-for-ai' ),
			array( __CLASS__, 'render_copy_label_field' ),
			self::PAGE_SLUG,
			'cmfai_main_section'
		);

		add_settings_field(
			'cmfai_prompt_prefix',
			__( 'Ask AI Prompt Prefix', 'copy-markdown-for-ai' ),
			array( __CLASS__, 'render_prompt_prefix_field' ),
			self::PAGE_SLUG,
			'cmfai_main_section'
		);
	}

	/**
	 * Adds the options page under Settings.
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'Copy Markdown for AI', 'copy-markdown-for-ai' ),
			__( 'Copy Markdown for AI', 'copy-markdown-for-ai' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Renders section help text.
	 */
	public static function render_section_description() {
		echo '<p>' . esc_html__( 'Configure automatic placement or use the "Copy Markdown for AI" block and [copy_markdown_for_ai] shortcode anywhere.', 'copy-markdown-for-ai' ) . '</p>';
	}

	/**
	 * Renders auto-insert select field.
	 */
	public static function render_auto_insert_field() {
		$settings = self::get_settings();
		$options  = array(
			'top'      => __( 'Top of content (Recommended)', 'copy-markdown-for-ai' ),
			'bottom'   => __( 'Bottom of content', 'copy-markdown-for-ai' ),
			'disabled' => __( 'Disabled (Block / Shortcode only)', 'copy-markdown-for-ai' ),
		);
		echo '<select name="' . esc_attr( self::OPTION_NAME ) . '[auto_insert]">';
		foreach ( $options as $val => $label ) {
			echo '<option value="' . esc_attr( $val ) . '" ' . selected( $settings['auto_insert'], $val, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Renders post type checkboxes.
	 */
	public static function render_post_types_field() {
		$settings = self::get_settings();
		$choices  = array(
			'post' => __( 'Posts', 'copy-markdown-for-ai' ),
			'page' => __( 'Pages', 'copy-markdown-for-ai' ),
		);
		foreach ( $choices as $slug => $label ) {
			$checked = in_array( $slug, (array) $settings['post_types'], true );
			echo '<label style="margin-right:16px;"><input type="checkbox" name="' . esc_attr( self::OPTION_NAME ) . '[post_types][]" value="' . esc_attr( $slug ) . '" ' . checked( $checked, true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
	}

	/**
	 * Renders visible buttons checkboxes.
	 */
	public static function render_buttons_field() {
		$settings = self::get_settings();
		$toggles  = array(
			'show_download'   => __( 'Download .md', 'copy-markdown-for-ai' ),
			'show_chatgpt'    => __( 'Ask ChatGPT', 'copy-markdown-for-ai' ),
			'show_claude'     => __( 'Ask Claude', 'copy-markdown-for-ai' ),
			'show_perplexity' => __( 'Ask Perplexity', 'copy-markdown-for-ai' ),
		);
		foreach ( $toggles as $key => $label ) {
			echo '<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="' . esc_attr( self::OPTION_NAME ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( ! empty( $settings[ $key ] ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
	}

	/**
	 * Renders copy button label text input.
	 */
	public static function render_copy_label_field() {
		$settings = self::get_settings();
		echo '<input type="text" class="regular-text" name="' . esc_attr( self::OPTION_NAME ) . '[copy_label]" value="' . esc_attr( (string) $settings['copy_label'] ) . '" />';
	}

	/**
	 * Renders AI prompt prefix text input.
	 */
	public static function render_prompt_prefix_field() {
		$settings = self::get_settings();
		echo '<input type="text" class="large-text" name="' . esc_attr( self::OPTION_NAME ) . '[prompt_prefix]" value="' . esc_attr( (string) $settings['prompt_prefix'] ) . '" />';
	}

	/**
	 * Renders the full settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'cmfai_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
