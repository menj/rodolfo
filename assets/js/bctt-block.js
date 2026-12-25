(function (blocks, element, blockEditor, components, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType('rodolfo/click-to-tweet', {
		title: __('Click to Tweet', 'rodolfo'),
		description: __('An accented pull-quote your readers can post to X in one click.', 'rodolfo'),
		icon: 'twitter',
		category: 'text',
		attributes: {
			tweet: { type: 'string', default: '' },
			via: { type: 'string', default: '' },
			prompt: { type: 'string', default: '' }
		},
		example: {
			attributes: {
				tweet: __('A quotable line worth sharing.', 'rodolfo')
			}
		},
		edit: function (props) {
			var attrs = props.attributes;
			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __('Tweet settings', 'rodolfo') },
						el(components.TextControl, {
							label: __('Via handle (without @)', 'rodolfo'),
							help: __('Leave empty to use the Theme Options handle.', 'rodolfo'),
							value: attrs.via,
							onChange: function (val) {
								props.setAttributes({ via: val });
							}
						}),
						el(components.TextControl, {
							label: __('Prompt label', 'rodolfo'),
							help: __('The small call-to-action under the quote.', 'rodolfo'),
							value: attrs.prompt,
							onChange: function (val) {
								props.setAttributes({ prompt: val });
							}
						})
					)
				),
				el(
					'blockquote',
					blockEditor.useBlockProps({ className: 'tk-bctt-editor' }),
					el(blockEditor.RichText, {
						tagName: 'p',
						allowedFormats: [],
						placeholder: __('Write the quotable line\u2026', 'rodolfo'),
						value: attrs.tweet,
						onChange: function (val) {
							props.setAttributes({ tweet: val });
						}
					})
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
