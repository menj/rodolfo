/**
 * Theme Options → Landing design: the preview follows the Corners select
 * before the form is saved (inc/lobby.php → rodolfo_lx_options_panel()).
 */
(function () {
    'use strict';

    var preview = document.querySelector('.tk-lx-preview');
    var select = document.querySelector('select[name="rodolfo_lx_corners"]');
    if (!preview || !select) { return; }
    select.addEventListener('change', function () { preview.setAttribute('data-corners', select.value); });
})();
