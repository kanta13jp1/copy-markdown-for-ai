<?php
// This file is generated. Do not modify it manually.
return array(
	'copy-markdown-for-ai' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'copy-markdown-for-ai/copy-markdown-for-ai',
		'version' => '0.1.0',
		'title' => 'Copy Markdown for AI',
		'category' => 'widgets',
		'icon' => 'clipboard',
		'description' => 'Add lightweight Copy as Markdown, Download .md, and Ask AI buttons to your posts and pages.',
		'example' => array(
			
		),
		'attributes' => array(
			'showDownload' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showChatgpt' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showClaude' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showPerplexity' => array(
				'type' => 'boolean',
				'default' => false
			),
			'copyLabel' => array(
				'type' => 'string',
				'default' => 'Copy as Markdown'
			)
		),
		'supports' => array(
			'html' => false,
			'spacing' => array(
				'margin' => true
			)
		),
		'textdomain' => 'copy-markdown-for-ai',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php',
		'viewScript' => 'file:./view.js'
	)
);
