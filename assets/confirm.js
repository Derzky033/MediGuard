(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var message = event.target.getAttribute('data-confirm');

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-select-all]')) {
            document.querySelectorAll('input[name="ids[]"]').forEach(function (box) {
                box.checked = event.target.checked;
            });
        }
    });
})();