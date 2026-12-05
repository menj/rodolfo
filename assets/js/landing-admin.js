/**
 * Theme Options → Landing (inc/landing.php → rodolfo_lp_admin_assets()).
 *
 * 1. Colour pickers: WordPress's own wp-color-picker on every .tk-color field.
 * 2. Custom colours: shown only while the Custom scheme is selected.
 * 3. Slide images: opens the Media Library and writes the chosen image's URL,
 *    attachment ID and (when the alt field is empty) its alt text. Typing or
 *    pasting a URL by hand clears the ID, so the front end falls back to that
 *    URL. Without JavaScript the plain URL field still works.
 */
(function ($) {
    'use strict';

    var L = window.tkLandingL10n || { title: 'Choose image', button: 'Use this image' };

    // 1. Colour pickers.
    if ($.fn.wpColorPicker) {
        $('.tk-color').wpColorPicker();
    }

    // 2. Custom colours follow the scheme radio.
    var radios = $('input[name="rodolfo_lp_scheme"]');
    function syncCustom() {
        $('.tk-lp-custom').prop('hidden', radios.filter(':checked').val() !== 'custom');
    }
    radios.on('change', syncCustom);
    syncCustom();

    // 3. Media pickers.
    $('[data-tk-media]').each(function () {
        var box = $(this);
        var url = box.find('.tk-media-url');
        var id = box.find('.tk-media-id');
        var preview = box.find('.tk-media-preview');
        var img = preview.find('img');
        var remove = box.find('.tk-media-remove');
        var frame = null;

        function show(src) {
            img.attr('src', src || '');
            preview.prop('hidden', !src);
            remove.prop('hidden', !src);
        }

        box.find('.tk-media-choose').on('click', function (e) {
            e.preventDefault();
            if (!window.wp || !wp.media) { return; }
            if (!frame) {
                frame = wp.media({
                    title: L.title,
                    button: { text: L.button },
                    library: { type: 'image' },
                    multiple: false
                });
                frame.on('open', function () {
                    var current = parseInt(id.val(), 10);
                    var selection = frame.state().get('selection');
                    selection.reset(current ? [wp.media.attachment(current)] : []);
                });
                frame.on('select', function () {
                    var a = frame.state().get('selection').first().toJSON();
                    url.val(a.url);
                    id.val(a.id);
                    show(a.url);
                    var alt = $('#' + box.data('alt'));
                    if (alt.length && !$.trim(alt.val()) && a.alt) {
                        alt.val(a.alt);
                    }
                });
            }
            frame.open();
        });

        remove.on('click', function (e) {
            e.preventDefault();
            url.val('');
            id.val('0');
            show('');
        });

        // A hand-edited URL is no longer the library image.
        url.on('input', function () {
            id.val('0');
            show($.trim(url.val()));
        });
    });
})(jQuery);
