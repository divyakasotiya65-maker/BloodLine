/** Shared behaviour: the light / dark theme, the side menu, dropdown menus, "are you sure" questions, and protection against double submits. */
(function () {
    'use strict';

    // layouts/theme_head.php has already set the theme. Here it follows the button, other tabs, and the device.
    var root = document.documentElement;
    var themeButtons = document.querySelectorAll('[data-theme-toggle]');
    var deviceDark = window.matchMedia('(prefers-color-scheme: dark)');
    var savedTheme = function () {
        try { return localStorage.getItem('bloodline-theme'); } catch (error) { return null; }
    };
    var showTheme = function (theme) {
        root.dataset.theme = theme;
        themeButtons.forEach(function (button) {
            button.title = theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme';
            button.setAttribute('aria-label', button.title);
        });
    };
    var syncTheme = function () {
        var saved = savedTheme();
        showTheme(saved === 'dark' || saved === 'light' ? saved : (deviceDark.matches ? 'dark' : 'light'));
    };
    themeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem('bloodline-theme', theme); } catch (error) { /* Lasts until the next page. */ }
            showTheme(theme);
        });
    });
    deviceDark.addEventListener('change', syncTheme);
    window.addEventListener('storage', syncTheme);
    syncTheme();

    var openButton = document.getElementById('bl-drawer-open-btn');
    var drawer = document.getElementById('bl-menu-drawer');

    if (openButton && drawer) {
        var closeButton = document.getElementById('bl-drawer-close-btn');

        var setDrawer = function (open) {
            // The scrollbar disappears while the menu is open. Keep its space, so that the page does not jump.
            root.style.setProperty('--bl-scrollbar', (window.innerWidth - root.clientWidth) + 'px');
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

    // <details data-dropdown> opens and closes without a script. This adds what people expect from a menu.
    document.querySelectorAll('[data-dropdown]').forEach(function (menu) {
        var button = menu.querySelector('summary');
        var items = Array.from(menu.querySelectorAll('a, button'));
        var close = function () { menu.open = false; };

        items.forEach(function (item) { item.addEventListener('click', close); });
        document.addEventListener('pointerdown', function (event) {
            if (!menu.contains(event.target)) {
                close();
            }
        });
        menu.addEventListener('focusout', function (event) {
            if (event.relatedTarget && !menu.contains(event.relatedTarget)) {
                close();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.open) {
                close();
                button.focus();
            }
        });
        menu.addEventListener('keydown', function (event) {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
                return;
            }
            event.preventDefault();
            menu.open = true;
            var step = event.key === 'ArrowDown' ? 1 : -1;
            var current = items.indexOf(document.activeElement);
            var next = current < 0 ? (step > 0 ? 0 : items.length - 1) : (current + step + items.length) % items.length;
            items[next].focus();
        });
    });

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
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            syncTheme();
        }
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
