/**
 * Block editor: "Hand-drawn mark" in the text toolbar's More menu
 * (inc/marks.php). Wraps the selection in
 * <span class="tk-hand" data-hand="…">, which the front end draws.
 * Choosing the active type again removes the mark.
 */
(function (wp) {
    'use strict';

    if (!wp || !wp.richText || !wp.blockEditor || !wp.element) { return; }

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n ? wp.i18n.__ : function (s) { return s; };
    var Button = wp.blockEditor.RichTextToolbarButton;
    var NAME = 'rodolfo/hand';
    var TYPES = [
        ['underline', __('Hand-drawn underline', 'rodolfo')],
        ['circle', __('Hand-drawn circle', 'rodolfo')],
        ['box', __('Hand-drawn box', 'rodolfo')],
        ['highlight', __('Hand-drawn highlight', 'rodolfo')],
        ['strike', __('Hand-drawn strike through', 'rodolfo')],
        ['cross', __('Hand-drawn cross out', 'rodolfo')],
        ['bracket', __('Hand-drawn brackets', 'rodolfo')]
    ];

    function Edit(props) {
        var current = props.isActive && props.activeAttributes ? props.activeAttributes.type : '';
        return el(Fragment, null, TYPES.map(function (t) {
            return el(Button, {
                key: t[0],
                icon: 'edit',
                title: t[1],
                isActive: current === t[0],
                onClick: function () {
                    var value = wp.richText.removeFormat(props.value, NAME);
                    if (current !== t[0]) {
                        value = wp.richText.applyFormat(value, { type: NAME, attributes: { type: t[0] } });
                    }
                    props.onChange(value);
                }
            });
        }));
    }

    wp.richText.registerFormatType(NAME, {
        title: __('Hand-drawn mark', 'rodolfo'),
        tagName: 'span',
        className: 'tk-hand',
        attributes: { type: 'data-hand' },
        edit: Edit
    });
})(window.wp);
