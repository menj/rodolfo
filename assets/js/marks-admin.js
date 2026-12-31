/**
 * Theme Options → Content: hand-drawn marks (inc/marks.php).
 * WordPress's colour picker on the custom colour, which shows only while
 * Colour is Custom; the preview recolours and redraws as settings change.
 */
(function ($) {
    'use strict';

    var preview = $('.tk-hd-preview');
    if (!preview.length) { return; }
    var colour = $('#rodolfo_hd_colour');
    var field = $('#rodolfo_hd_c');
    var custom = $('.tk-hd-custom');

    function apply() {
        var mode = colour.val() || 'accent';
        var value = 'var(--tk-hd-accent, #3d54d6)';
        if (mode === 'ink') { value = '#1d2327'; }
        if (mode === 'custom' && /^#[0-9a-f]{3,6}$/i.test(field.val())) { value = field.val(); }
        preview[0].style.setProperty('--tk-hd-preview', value);
        custom.prop('hidden', mode !== 'custom');
        document.dispatchEvent(new Event('tk-hand:redraw'));
    }

    if ($.fn.wpColorPicker) {
        field.wpColorPicker({ change: function (e, ui) { field.val(ui.color.toString()); apply(); }, clear: apply });
    }
    colour.on('change', apply);
    field.on('input change', apply);
    apply();
}(jQuery));
