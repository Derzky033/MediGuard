(function () {
    'use strict';

    function initLogin() {
        var form = document.querySelector('form.pane');
        var csrfInput = document.getElementById('csrf');
        var errorBox = document.querySelector('.err');

        if (!form || !csrfInput || !errorBox) {
            return;
        }

        fetch('session.php', { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) {
                return response.json();
            })
            .then(function (state) {
                if (state.authenticated) {
                    window.location.replace('dashboard.php');
                    return;
                }

                csrfInput.value = state.csrf;

                if (state.message) {
                    errorBox.textContent = state.message;
                    form.classList.add('shake');
                }
            })
            .catch(function () {
                errorBox.textContent = 'Unable to reach the server. Start Apache and MySQL in XAMPP.';
            });
    }

    function initFormValidation() {
        document.querySelectorAll('form[data-validate]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();
                    form.classList.remove('shake');
                    void form.offsetWidth;
                    form.classList.add('shake');
                }
            });
        });
    }

    function initSessionTimer() {
        var label = document.getElementById('st');

        if (!label) {
            return;
        }

        var remaining = Number(label.dataset.ttl);
        var bar = document.getElementById('sb');

        function draw() {
            label.textContent = 'Session ' + Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0');
            bar.style.width = Math.max(0, remaining / 600 * 100) + '%';
            bar.style.background = remaining < 30 ? 'var(--warn)' : '';
        }

        draw();

        setInterval(function () {
            remaining--;
            draw();

            if (remaining <= 0) {
                window.location.href = 'index.html';
            }
        }, 1000);
    }

    function initCounters() {
        document.querySelectorAll('[data-c]').forEach(function (element) {
            var target = Number(element.dataset.c);
            var current = 0;

            var timer = setInterval(function () {
                current += Math.max(1, Math.ceil(target / 20));

                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }

                element.textContent = current;
            }, 35);
        });
    }

    function initBars() {
        document.querySelectorAll('.bars b').forEach(function (bar) {
            setTimeout(function () {
                bar.style.width = bar.dataset.w + '%';
            }, 60);
        });
    }

    function initPrintButtons() {
        document.querySelectorAll('[data-print]').forEach(function (button) {
            button.onclick = function () {
                window.print();
            };
        });
    }

    initLogin();
    initFormValidation();
    initSessionTimer();
    initCounters();
    initBars();
    initPrintButtons();
})();