/**
 * Drag-and-drop ordering for Appearance & Settings sortable lists.
 *
 * The server keeps rendering the same `menu_items[key][order]` payload. This
 * module only reorders rows in the browser and rewrites each row's hidden
 * order input (10, 20, 30, ...) so the existing form submit stores the new
 * top-to-bottom sequence. Keyboard users can focus a handle and press
 * Arrow Up or Arrow Down.
 */
(function () {
    var lists = document.querySelectorAll('[data-sortable]');

    if (!lists.length) {
        return;
    }

    var live = document.querySelector('[data-sortable-live]');
    var dragState = null;

    function itemsOf(list) {
        return Array.prototype.slice.call(list.querySelectorAll('[data-sortable-item]'));
    }

    function handleOf(item) {
        return item.querySelector('[data-sortable-handle]');
    }

    function labelOf(item) {
        var handle = handleOf(item);
        var label = handle ? handle.getAttribute('data-sortable-label') : '';

        return label || 'Item';
    }

    function announce(message) {
        if (!live) {
            return;
        }

        live.textContent = message;
    }

    function syncOrder(list) {
        var items = itemsOf(list);

        items.forEach(function (item, index) {
            var input = item.querySelector('[data-sortable-order]');

            if (input) {
                input.value = String((index + 1) * 10);
            }
        });

        return items;
    }

    function positionMessage(list, item) {
        var items = itemsOf(list);

        return labelOf(item) + ' moved to position ' + (items.indexOf(item) + 1) + ' of ' + items.length + '.';
    }

    function dragAfterElement(list, y) {
        var closest = null;
        var closestOffset = Number.NEGATIVE_INFINITY;

        itemsOf(list).forEach(function (item) {
            if (item === dragState.item) {
                return;
            }

            var box = item.getBoundingClientRect();
            var offset = y - box.top - box.height / 2;

            if (offset < 0 && offset > closestOffset) {
                closestOffset = offset;
                closest = item;
            }
        });

        return closest;
    }

    function wireItem(list, item) {
        var handle = handleOf(item);

        if (!handle) {
            return;
        }

        handle.addEventListener('dragstart', function (event) {
            dragState = { list: list, item: item };
            item.setAttribute('data-dragging', '');

            if (!event.dataTransfer) {
                return;
            }

            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', labelOf(item));

            try {
                event.dataTransfer.setDragImage(item, 20, 20);
            } catch (error) {
                // Some browsers reject drag images for detached nodes; dragging still works.
            }
        });

        handle.addEventListener('dragend', function () {
            item.removeAttribute('data-dragging');
            dragState = null;
            syncOrder(list);
            announce(positionMessage(list, item));
        });

        handle.addEventListener('keydown', function (event) {
            if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') {
                return;
            }

            event.preventDefault();

            var items = itemsOf(list);
            var index = items.indexOf(item);
            var targetIndex = event.key === 'ArrowUp' ? index - 1 : index + 1;

            if (targetIndex < 0 || targetIndex >= items.length) {
                return;
            }

            if (event.key === 'ArrowUp') {
                list.insertBefore(item, items[targetIndex]);
            } else {
                list.insertBefore(item, items[targetIndex].nextElementSibling);
            }

            syncOrder(list);
            handle.focus();
            announce(positionMessage(list, item));
        });
    }

    Array.prototype.forEach.call(lists, function (list) {
        list.addEventListener('dragover', function (event) {
            if (!dragState || dragState.list !== list) {
                return;
            }

            event.preventDefault();

            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }

            var item = dragState.item;
            var after = dragAfterElement(list, event.clientY);

            if (after === null) {
                if (list.lastElementChild !== item) {
                    list.appendChild(item);
                }
            } else if (after !== item && after !== item.nextElementSibling) {
                list.insertBefore(item, after);
            }
        });

        list.addEventListener('drop', function (event) {
            if (dragState && dragState.list === list) {
                event.preventDefault();
            }
        });

        itemsOf(list).forEach(function (item) {
            wireItem(list, item);
        });
    });
})();
