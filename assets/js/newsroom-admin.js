/**
 * Theme Options → Newsroom (inc/newsroom.php → rodolfo_nr_options_panel()).
 *
 * WordPress's colour picker on each Newsroom colour, and a preview that
 * follows the colours as they change. A cleared field shows its default.
 */
(function ($) {
	'use strict';

	var preview = $('.tk-nr-preview');

	function paint(input, value) {
		if (!preview.length) {
			return;
		}
		var key = input.data('key');
		var hex = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value || '') ? value : input.data('default-color');
		preview[0].style.setProperty('--p-' + key, hex);
	}

	$('.tk-nr-color').each(function () {
		var input = $(this);
		if ($.fn.wpColorPicker) {
			input.wpColorPicker({
				change: function (e, ui) { paint(input, ui.color.toString()); },
				clear: function () { paint(input, ''); }
			});
		}
		input.on('input change', function () { paint(input, input.val()); });
	});
}(jQuery));
