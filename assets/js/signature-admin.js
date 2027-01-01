/*
 * Theme Options → Signature: the Media Library picker for the hero emblem
 * (inc/signature.php). Fills the address and ID fields, the preview and the
 * alt text when that field is blank.
 */
(function () {
    'use strict';

    function bind(box) {
        var url = box.querySelector('.tk-sg-media-url');
        var id = box.querySelector('.tk-sg-media-id');
        var preview = box.querySelector('.tk-sg-media-preview');
        var img = preview ? preview.querySelector('img') : null;
        var remove = box.querySelector('.tk-sg-media-remove');
        var alt = document.querySelector('input[name="rodolfo_sg_hero_alt"]');
        var frame = null;

        function show(src) {
            if (img) { img.src = src || ''; }
            if (preview) { preview.hidden = !src; }
            if (remove) { remove.hidden = !src; }
        }

        box.querySelector('.tk-sg-media-choose').addEventListener('click', function () {
            if (!window.wp || !wp.media) { url.focus(); return; }
            if (!frame) {
                frame = wp.media({ library: { type: 'image' }, multiple: false });
                frame.on('select', function () {
                    var a = frame.state().get('selection').first().toJSON();
                    url.value = a.url;
                    id.value = a.id;
                    if (alt && !alt.value && a.alt) { alt.value = a.alt; }
                    show(a.url);
                });
            }
            frame.open();
        });

        if (remove) {
            remove.addEventListener('click', function () {
                url.value = '';
                id.value = '0';
                show('');
            });
        }

        url.addEventListener('change', function () {
            id.value = '0';
            show(url.value.trim());
        });
    }

    document.querySelectorAll('[data-tk-sg-media]').forEach(bind);
}());
