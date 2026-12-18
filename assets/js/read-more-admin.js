/**
 * Theme Options → Read more (inc/read-more.php → rodolfo_rm_admin_assets()).
 *
 * 1. Colour pickers: WordPress's own wp-color-picker on every .tk-rm-color.
 * 2. Custom colours: shown only while the Custom scheme is selected.
 * 3. Preview: follows the scheme, the custom colours, the label and corners.
 * Without JavaScript every field is visible and saves normally.
 */
(function ($) {
    'use strict';

    var schemes = (window.tkReadMore && window.tkReadMore.schemes) || {};
    var preview = $('#tk-rm-preview');
    var radios = $('input[name="rodolfo_rm_scheme"]');
    var colours = $('.tk-rm-color');

    function scheme() {
        return radios.filter(':checked').val() || 'auto';
    }

    // Values of the selected scheme; Custom reads the pickers, falling back to Light.
    function values() {
        var name = scheme();
        if ('custom' !== name) {
            return schemes[name] || schemes.light || {};
        }
        var out = {};
        colours.each(function () {
            var field = $(this);
            out[field.data('key')] = field.val() || field.data('default-color');
        });
        return out;
    }

    // Preview text lines: dark ink on a light fade, light ink on a dark one.
    function ink(hex) {
        var m = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(hex || '');
        if (!m) {
            return '#111111';
        }
        var h = 3 === m[1].length ? m[1].replace(/./g, '$&$&') : m[1];
        var lum = (parseInt(h.substr(0, 2), 16) * 299 + parseInt(h.substr(2, 2), 16) * 587 + parseInt(h.substr(4, 2), 16) * 114) / 255000;
        return lum < 0.5 ? '#f2f2f2' : '#111111';
    }

    function update() {
        if (!preview.length) {
            return;
        }
        var v = values();
        var el = preview[0];
        el.style.setProperty('--tk-rm-fade', v.fade || '#ffffff');
        el.style.setProperty('--tk-rm-bg', v.bg || '#ffffff');
        el.style.setProperty('--tk-rm-text', v.text || '#111111');
        el.style.setProperty('--tk-rm-border', v.border || '#111111');
        el.style.setProperty('--tk-rm-ink', ink(v.fade));
        var radius = parseInt($('#rodolfo_rm_radius').val(), 10);
        el.style.setProperty('--tk-rm-radius', (isNaN(radius) ? 4 : Math.max(0, Math.min(40, radius))) + 'px');
        var label = $.trim($('#rodolfo_rm_label').val() || '');
        preview.find('.tk-rm-preview-button').text(label || $('#rodolfo_rm_label').attr('placeholder') || '');
    }

    function syncCustom() {
        $('.tk-rm-custom').prop('hidden', 'custom' !== scheme());
    }

    if ($.fn.wpColorPicker) {
        colours.wpColorPicker({
            change: function (event, ui) {
                $(event.target).val(ui.color.toString());
                update();
            },
            clear: function () {
                window.setTimeout(update, 0);
            }
        });
    }

    radios.on('change', function () {
        syncCustom();
        update();
    });
    $('#rodolfo_rm_label, #rodolfo_rm_radius').on('input', update);

    syncCustom();
    update();
}(jQuery));
