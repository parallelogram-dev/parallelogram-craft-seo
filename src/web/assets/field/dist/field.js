(function (window, document) {
    'use strict';

    var DELAY = 400;
    var POLL = 1500;

    function PSeoField(id) {
        var root = document.getElementById(id);

        if (!root || !window.Craft) {
            return;
        }

        var form = root.closest('form');
        var preview = root.querySelector('[data-p-seo-preview]');
        var error = root.querySelector('[data-p-seo-error]');
        var timer = null;
        var latest = 0;
        var lastState = null;

        function nodes(name) {
            return root.querySelectorAll('[data-p-seo="' + name + '"]');
        }

        function text(name, value) {
            nodes(name).forEach(function (node) {
                node.textContent = value || '';
            });
        }

        function count(name, length, limit, state) {
            nodes(name).forEach(function (node) {
                node.textContent = length + ' / ' + limit;
                node.setAttribute('data-state', state);
            });
        }

        function render(data) {
            text('url', data.url);
            text('title', data.title);
            text('description', data.description);
            text('robots', data.robots);
            text('share-title', data.share.title);
            text('share-description', data.share.description);
            count('title-count', data.titleLength, data.titleLimit, data.titleState);
            count('description-count', data.descriptionLength, data.descriptionLimit, data.descriptionState);
            nodes('image').forEach(function (node) {
                node.style.backgroundImage = data.share.image ? 'url("' + encodeURI(data.share.image) + '")' : '';
                node.toggleAttribute('data-empty', !data.share.image);
            });
            preview.hidden = false;
            error.hidden = true;
        }

        function formData() {
            var data = form ? new FormData(form) : new FormData();

            data.delete('action');
            data.delete('redirect');
            data.set('elementType', root.dataset.elementType || '');
            data.set('elementId', root.dataset.elementId || '');
            data.set('siteId', root.dataset.siteId || '');
            data.set('elementAttributes', root.dataset.elementAttributes || '{}');

            return data;
        }

        function state() {
            return form ? new URLSearchParams(new FormData(form)).toString() : '';
        }

        function refresh() {
            var request = ++latest;

            lastState = state();
            window.Craft.sendActionRequest('POST', 'p-seo/preview', {data: formData()})
                .then(function (response) {
                    if (request === latest) {
                        render(response.data);
                    }
                })
                .catch(function () {
                    if (request === latest) {
                        error.hidden = false;
                    }
                });
        }

        function schedule() {
            window.clearTimeout(timer);
            timer = window.setTimeout(refresh, DELAY);
        }

        var poll = window.setInterval(function () {
            if (!document.body.contains(root)) {
                window.clearInterval(poll);

                return;
            }

            if (state() !== lastState) {
                schedule();
            }
        }, POLL);

        (form || root).addEventListener('input', schedule);
        refresh();
    }

    window.PSeoField = PSeoField;
})(window, document);
