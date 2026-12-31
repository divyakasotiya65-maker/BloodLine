/** Shared behaviour: the slide-out menu, "are you sure" questions, and protection against double submits. */
(function () {
    'use strict';

    var openButton = document.getElementById('bl-drawer-open-btn');
    var drawer = document.getElementById('bl-menu-drawer');

    if (openButton && drawer) {
        var closeButton = document.getElementById('bl-drawer-close-btn');

        var setDrawer = function (open) {
            document.body.classList.toggle('drawer-open', open);
            openButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            (open ? closeButton : openButton).focus();
        };
        openButton.addEventListener('click', function () { setDrawer(true); });
        closeButton.addEventListener('click', function () { setDrawer(false); });
        document.getElementById('bl-drawer-backdrop').addEventListener('click', function () { setDrawer(false); });
        document.addEventListener('keydown', function (event) {
            if (!document.body.classList.contains('drawer-open')) {
                return;
            }
            if (event.key === 'Escape') {
                setDrawer(false);
            } else if (event.key === 'Tab') {
                // Keep the keyboard inside the open menu.
                var items = drawer.querySelectorAll('a, button');
                var edge = event.shiftKey ? items[0] : items[items.length - 1];
                if (document.activeElement === edge) {
                    event.preventDefault();
                    (event.shiftKey ? items[items.length - 1] : items[0]).focus();
                }
            }
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var button = event.submitter;
        var question = (button && button.dataset.confirm) || form.dataset.confirm;
        if (event.defaultPrevented) {
            return;
        }
        if (question && !window.confirm(question)) {
            event.preventDefault();
            return;
        }
        if (form.method === 'post' && button) {
            // After this event, so that the button's own value is still sent.
            window.setTimeout(function () {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }, 0);
        }
    });

    // Coming back with the browser's Back button must not leave a button disabled.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[aria-busy="true"]').forEach(function (button) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
    });

    // On phones these menus scroll sideways: start at the open section.
    document.querySelectorAll('.dash-sidebar .menu-list, .tabs').forEach(function (menu) {
        var active = menu.querySelector('.active');
        if (active && menu.scrollWidth > menu.clientWidth) {
            menu.scrollLeft += active.getBoundingClientRect().left - menu.getBoundingClientRect().left - 12;
        }
    });

    // Fields that are only needed when the login details above them change.
    document.querySelectorAll('[data-needs-current]').forEach(function (form) {
        var box = form.querySelector('[data-current-box]');
        var watched = form.querySelectorAll('[data-login-field]');
        var update = function () {
            var changed = Array.prototype.some.call(watched, function (input) { return input.value !== input.dataset.saved; });
            box.hidden = !changed;
            box.querySelector('input').required = changed;
        };
        watched.forEach(function (input) { input.addEventListener('input', update); });
        update();
    });
}());
