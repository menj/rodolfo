/**
 * Theme Options → Content: quote style controls (inc/quotes.php).
 *
 * 1. WordPress's colour picker on the custom quote colour field.
 * 2. The custom field shows only while Quote colour is Custom.
 * 3. The preview follows Quote style and Quote colour as they change.
 */
(function ($) {
	'use strict';

	var preview = $('.tk-q-preview');
	if (!preview.length) {
		return;
	}

	var style = $('#rodolfo_quote_style');
	var colour = $('#rodolfo_quote_colour');
	var field = $('#rodolfo_quote_c');
	var custom = $('.tk-q-custom');

	function apply() {
		preview.attr('data-style', style.val() || 'rule');
		var mode = colour.val() || 'accent';
		var value = '';
		if (mode === 'ink') {
			value = '#0f172a';
		} else if (mode === 'custom' && /^#[0-9a-f]{3,6}$/i.test(field.val())) {
			value = field.val();
		}
		preview[0].style.setProperty('--tk-q-c', value || 'var(--tk-q-accent, #3d54d6)');
		custom.prop('hidden', mode !== 'custom');
	}

	if ($.fn.wpColorPicker) {
		field.wpColorPicker({ change: function (e, ui) { field.val(ui.color.toString()); apply(); }, clear: apply });
	}
	style.add(colour).on('change', apply);
	field.on('input change', apply);
	apply();
}(jQuery));
