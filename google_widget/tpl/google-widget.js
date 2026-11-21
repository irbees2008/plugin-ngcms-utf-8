(function () {
    'use strict';

    function getCookie(name) {
        var prefix = name + '=';
        var cookies = document.cookie ? document.cookie.split(';') : [];
        for (var index = 0; index < cookies.length; index++) {
            var cookie = cookies[index].trim();
            if (cookie.indexOf(prefix) === 0) {
                return decodeURIComponent(cookie.slice(prefix.length));
            }
        }
        return '';
    }

    function selectedLanguage(source) {
        var parts = getCookie('googtrans').split('/');
        return parts.length >= 3 && parts[2] ? parts[2] : source;
    }

    function writeTranslationCookie(source, target) {
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        var expires = new Date();
        expires.setFullYear(expires.getFullYear() + 1);

        if (source === target) {
            clearTranslationCookie(secure);
            return;
        }

        document.cookie = 'googtrans=' + encodeURIComponent('/' + source + '/' + target)
            + '; expires=' + expires.toUTCString()
            + '; path=/; SameSite=Lax' + secure;
    }

    function clearTranslationCookie(secure) {
        var expiredCookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; SameSite=Lax' + secure;
        document.cookie = expiredCookie;

        var labels = window.location.hostname.split('.');
        for (var index = 0; index < labels.length - 1; index++) {
            document.cookie = expiredCookie + '; domain=.' + labels.slice(index).join('.');
        }
    }

    function markSelected(widget, language) {
        widget.querySelectorAll('[data-google-lang]').forEach(function (button) {
            var selected = button.getAttribute('data-google-lang') === language;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    }

    function initialize() {
        if (window.googleWidgetInitialized) {
            return;
        }
        var widgets = document.querySelectorAll('[data-google-widget]');
        if (!widgets.length) {
            return;
        }
        window.googleWidgetInitialized = true;

        widgets.forEach(function (widget) {
            markSelected(widget, selectedLanguage(widget.getAttribute('data-source-lang')));
        });

        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-google-lang]');
            if (!button) {
                return;
            }
            var widget = button.closest('[data-google-widget]');
            if (!widget) {
                return;
            }

            writeTranslationCookie(widget.getAttribute('data-source-lang'), button.getAttribute('data-google-lang'));
            window.location.reload();
        });

        window.googleWidgetLoaded = function () {
            if (!window.google || !window.google.translate || !window.google.translate.TranslateElement) {
                window.googleWidgetLoading = false;
                return;
            }
            new window.google.translate.TranslateElement({
                pageLanguage: widgets[0].getAttribute('data-source-lang'),
                autoDisplay: false
            }, 'google-widget-native');
        };

        if (window.google && window.google.translate && window.google.translate.TranslateElement) {
            window.googleWidgetLoaded();
            return;
        }
        if (window.googleWidgetLoading) {
            return;
        }
        window.googleWidgetLoading = true;

        var script = document.createElement('script');
        script.src = 'https://translate.google.com/translate_a/element.js?cb=googleWidgetLoaded';
        script.async = true;
        script.onerror = function () {
            window.googleWidgetLoading = false;
        };
        document.head.appendChild(script);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
})();
