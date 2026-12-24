/**
 * Shared table preference controls: rows per page and visible columns.
 * Updates are saved to the signed-in user's preference document and the
 * current page reloads so the server-rendered table picks them up.
 */
(function () {
    var groups = document.querySelectorAll('[data-table-preferences]');

    if (!groups.length) {
        return;
    }

    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function save(url, payload, callback) {
        fetch(url, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
        }).then(function (response) {
            if (response.ok) {
                callback();
            }
        }).catch(function () {});
    }

    function reloadWithoutPerPage() {
        var url = new URL(window.location.href);
        url.searchParams.delete('per_page');
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    Array.prototype.forEach.call(groups, function (group) {
        var key = group.getAttribute('data-table-key');
        var saveUrl = group.getAttribute('data-save-url');
        var perPage = group.querySelector('[data-table-per-page]');
        var columns = group.querySelectorAll('[data-table-column]');

        if (perPage) {
            perPage.addEventListener('change', function () {
                save(saveUrl, { table_per_page: Number(perPage.value) }, reloadWithoutPerPage);
            });
        }

        Array.prototype.forEach.call(columns, function (checkbox) {
            checkbox.addEventListener('change', function () {
                var selected = [];

                Array.prototype.forEach.call(columns, function (input) {
                    if (input.checked) {
                        selected.push(input.value);
                    }
                });

                var payload = {};
                payload[key] = selected;

                save(saveUrl, { table_columns: payload }, function () {
                    window.location.reload();
                });
            });
        });
    });
})();
