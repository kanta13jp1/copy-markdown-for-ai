import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import './editor.scss';

export default function Edit( { attributes, setAttributes } ) {
	const {
		showDownload = true,
		showChatgpt = true,
		showClaude = true,
		showPerplexity = false,
		copyLabel = 'Copy as Markdown',
	} = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Button Visibility', 'copy-markdown-for-ai' ) }
				>
					<TextControl
						label={ __(
							'Copy Button Label',
							'copy-markdown-for-ai'
						) }
						value={ copyLabel }
						onChange={ ( val ) =>
							setAttributes( { copyLabel: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Show Download .md',
							'copy-markdown-for-ai'
						) }
						checked={ showDownload }
						onChange={ ( val ) =>
							setAttributes( { showDownload: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Show Ask ChatGPT',
							'copy-markdown-for-ai'
						) }
						checked={ showChatgpt }
						onChange={ ( val ) =>
							setAttributes( { showChatgpt: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Show Ask Claude',
							'copy-markdown-for-ai'
						) }
						checked={ showClaude }
						onChange={ ( val ) =>
							setAttributes( { showClaude: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Show Ask Perplexity',
							'copy-markdown-for-ai'
						) }
						checked={ showPerplexity }
						onChange={ ( val ) =>
							setAttributes( { showPerplexity: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<div className="cmfai-bar cmfai-bar--editor">
					<div className="cmfai-bar__actions">
						<span className="cmfai-btn cmfai-btn--primary">
							{ copyLabel ||
								__(
									'Copy as Markdown',
									'copy-markdown-for-ai'
								) }
						</span>
						{ showDownload && (
							<span className="cmfai-btn">
								{ __( 'Download .md', 'copy-markdown-for-ai' ) }
							</span>
						) }
						{ showChatgpt && (
							<span className="cmfai-btn cmfai-btn--ai">
								{ __( 'Ask ChatGPT', 'copy-markdown-for-ai' ) }
							</span>
						) }
						{ showClaude && (
							<span className="cmfai-btn cmfai-btn--ai">
								{ __( 'Ask Claude', 'copy-markdown-for-ai' ) }
							</span>
						) }
						{ showPerplexity && (
							<span className="cmfai-btn cmfai-btn--ai">
								{ __(
									'Ask Perplexity',
									'copy-markdown-for-ai'
								) }
							</span>
						) }
					</div>
				</div>
			</div>
		</>
	);
}
