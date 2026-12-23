(() => {
    'use strict';
    const format = (pattern, ...values) => {
        let i = 0;
        return pattern.replace(/%(\d+\$)?d/g, (m, pos) => String(values[pos ? parseInt(pos, 10) - 1 : i++]));
    };
    const store = {
        get(key) { try { return JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { return null; } },
        set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* private mode */ } },
    };

    function init(root) {
        if (root.dataset.ready) {
            return;
        }
        root.dataset.ready = '1';
        root.querySelectorAll('.xmfwb-section').forEach((section) => {
            section.querySelectorAll('.xmfwb-panel').forEach((panel, index) => { panel.hidden = index > 0; });
        });
        const form = root.closest('form');
        const storageKey = root.dataset.storage ? 'xmfwb:' + root.dataset.storage : '';
        const layout = (storageKey && store.get(storageKey)) || {};
        const boxes = (scope) => Array.from(scope.querySelectorAll('td.xmfwb-cell input[name]'));
        let submitting = false;

        // ---------- state display ----------
        // Fields of panel() blocks (e.g. the user table) and own-rights switches.
        const extras = (scope) => Array.from(scope.querySelectorAll('.xmfwb-extra [name]:not([type=hidden]), input[data-own][name]'));
        const dirtyField = (el) => {
            if (el.type === 'checkbox' || el.type === 'radio') {
                return el.checked !== el.defaultChecked;
            }
            if (el.tagName === 'SELECT') {
                return Array.from(el.options).some((o) => o.selected !== o.defaultSelected);
            }
            return el.value !== el.defaultValue;
        };
        const dirtyTotal = () => boxes(root).filter((b) => b.checked !== b.defaultChecked).length + extras(root).filter(dirtyField).length;

        // An item without own rights shows its inherited rights read-only.
        function setOwn(section, itemId, own) {
            section.querySelectorAll('input[data-own="' + itemId + '"]').forEach((t) => { t.checked = own; });
            section.querySelectorAll('td.xmfwb-cell input[name][data-item="' + itemId + '"]').forEach((b) => {
                if (!own) {
                    b.checked = b.defaultChecked;
                }
                b.disabled = !own;
                b.closest('tr').classList.toggle('is-inherited', !own);
            });
        }

        function refresh() {
            let changes = 0;
            root.querySelectorAll('.xmfwb-section').forEach((section) => {
                if (section.classList.contains('xmfwb-extra')) {
                    const changed = extras(section).filter(dirtyField).length;
                    changes += changed;
                    const count = section.querySelector('[data-xmfwb=count]');
                    count.hidden = changed === 0;
                    count.classList.toggle('has-changes', changed > 0);
                    count.textContent = format(changed === 1 ? root.dataset.labelChange : root.dataset.labelChanges, changed);
                    return;
                }
                changes += extras(section).filter(dirtyField).length;
                const all = boxes(section);
                let granted = 0;
                let changed = 0;
                all.forEach((box) => {
                    const dirty = box.checked !== box.defaultChecked;
                    box.parentElement.classList.toggle('is-changed', dirty);
                    granted += box.checked ? 1 : 0;
                    changed += dirty ? 1 : 0;
                });
                changes += changed;
                const count = section.querySelector('[data-xmfwb=count]');
                count.textContent = format(root.dataset.labelGranted, granted, all.length);
                count.classList.toggle('has-changes', changed > 0);
                section.querySelectorAll('table').forEach(updateToggles);
            });
            const bar = root.querySelector('.xmfwb-savebar');
            bar.hidden = changes === 0;
            bar.querySelector('[data-xmfwb=changes]').textContent = format(changes === 1 ? root.dataset.labelChange : root.dataset.labelChanges, changes);
        }

        /** The boxes that a toggle changes: enabled and not filtered out. */
        function isEditable(box) {
            return !box.disabled && !box.closest('tr').hidden && !box.parentElement.hidden;
        }

        function updateToggles(table) {
            table.querySelectorAll('[data-toggle-group]:not([disabled]),[data-toggle-item]').forEach((toggle) => {
                const attr = toggle.dataset.toggleGroup !== undefined ? 'g' : 'i';
                const id = toggle.dataset.toggleGroup !== undefined ? toggle.dataset.toggleGroup : toggle.dataset.toggleItem;
                const all = Array.from(table.querySelectorAll('td.xmfwb-cell input[name][data-' + attr + '="' + id + '"]'));
                const editable = all.filter(isEditable);
                const targets = editable.length ? editable : all;
                const on = targets.filter((b) => b.checked).length;
                toggle.checked = targets.length > 0 && on === targets.length;
                toggle.indeterminate = on > 0 && on < targets.length;
            });
        }

        // ---------- toggles, copy ----------
        root.addEventListener('change', (event) => {
            const t = event.target;
            const table = t.closest('table');
            if (t.dataset.toggleGroup !== undefined || t.dataset.toggleItem !== undefined) {
                const attr = t.dataset.toggleGroup !== undefined ? 'g' : 'i';
                const id = t.dataset.toggleGroup !== undefined ? t.dataset.toggleGroup : t.dataset.toggleItem;
                table.querySelectorAll('td.xmfwb-cell input[name][data-' + attr + '="' + id + '"]').forEach((b) => {
                    if (isEditable(b)) {
                        b.checked = t.checked;
                    }
                });
            } else if (t.dataset.own !== undefined) {
                setOwn(t.closest('.xmfwb-section'), t.dataset.own, t.checked);
            }
            refresh();
            setTimeout(refresh, 0); // after panel scripts (e.g. a matrix toggle) have run
        });
        root.addEventListener('input', (event) => {
            if (event.target.closest('.xmfwb-extra')) {
                refresh();
            }
        });

        // ---------- drag to paint ----------
        let painting = null;
        let suppressClick = false;
        root.addEventListener('pointerdown', (event) => {
            const cell = event.target.closest('td.xmfwb-cell');
            const box = cell && cell.querySelector('input[name]');
            if (!box || box.disabled || event.button !== 0) {
                return;
            }
            event.preventDefault();
            painting = !box.checked;
            box.checked = painting;
            suppressClick = event.target === box;
            refresh();
        });
        root.addEventListener('pointerover', (event) => {
            const cell = event.target.closest('td.xmfwb-cell');
            hot(cell);
            if (painting === null || !cell) {
                return;
            }
            const box = cell.querySelector('input[name]');
            if (box && !box.disabled && box.checked !== painting) {
                box.checked = painting;
                refresh();
            }
        });
        document.addEventListener('pointerup', () => { painting = null; });
        root.addEventListener('keydown', () => { suppressClick = false; });
        root.addEventListener('click', (event) => {
            if (suppressClick && event.target.matches('td.xmfwb-cell input')) {
                event.preventDefault(); // pointerdown already toggled it
            }
            suppressClick = false;
        }, true);
        root.addEventListener('pointerleave', () => hot(null));

        // ---------- crosshair ----------
        let hotCells = [];
        function hot(cell) {
            hotCells.forEach((c) => c.classList.remove('is-hot'));
            hotCells = [];
            if (!cell) {
                return;
            }
            const table = cell.closest('table');
            const index = cell.cellIndex;
            hotCells = Array.from(cell.parentElement.children).filter((c) => c.tagName === 'TD');
            table.querySelectorAll('tbody tr').forEach((row) => {
                if (row.children[index] && row.children[index].tagName === 'TD') {
                    hotCells.push(row.children[index]);
                }
            });
            hotCells.forEach((c) => c.classList.add('is-hot'));
        }

        // ---------- buttons ----------
        root.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (!button) {
                return;
            }
            const action = button.dataset.xmfwb;
            const section = button.closest('.xmfwb-section');
            if (button.dataset.tab !== undefined) {
                section.querySelectorAll('.xmfwb-tab').forEach((tab) => tab.setAttribute('aria-selected', String(tab === button)));
                section.querySelectorAll('.xmfwb-panel').forEach((panel) => { panel.hidden = panel.dataset.panel !== button.dataset.tab; });
            } else if (action === 'flip') {
                const flipped = button.getAttribute('aria-pressed') !== 'true';
                section.querySelectorAll('table').forEach(transpose);
                button.setAttribute('aria-pressed', String(flipped));
                remember(section.dataset.section, 'flipped', flipped);
                applyFilter();
            } else if (action === 'copy') {
                const from = section.querySelector('[data-copy=from]').value;
                const to = section.querySelector('[data-copy=to]').value;
                if (from !== to) {
                    const panel = section.querySelector('.xmfwb-panel:not([hidden])');
                    boxes(panel).filter((b) => b.dataset.g === to && !b.disabled).forEach((b) => {
                        const source = panel.querySelector('input[name][data-g="' + from + '"][data-i="' + b.dataset.i + '"]');
                        if (source) {
                            b.checked = source.checked;
                        }
                    });
                    refresh();
                }
            } else if (action === 'expand' || action === 'collapse') {
                root.querySelectorAll('.xmfwb-section').forEach((s) => { s.open = action === 'expand'; });
            } else if (action === 'discard') {
                event.preventDefault(); // a plain reset button without this script
                root.querySelectorAll('input[data-own]').forEach((t) => setOwn(t.closest('.xmfwb-section'), t.dataset.own, t.defaultChecked));
                boxes(root).forEach((b) => { b.checked = b.defaultChecked; });
                extras(root).forEach((el) => {
                    if (el.type === 'checkbox' || el.type === 'radio') {
                        el.checked = el.defaultChecked;
                    } else if (el.tagName === 'SELECT') {
                        Array.from(el.options).forEach((o) => { o.selected = o.defaultSelected; });
                    } else {
                        el.value = el.defaultValue;
                    }
                });
                refresh();
            }
        });

        // ---------- flip (moves the existing cells, so ticks survive) ----------
        function transpose(table) {
            const rows = Array.from(table.rows).map((row) => Array.from(row.cells));
            const thead = table.tHead;
            const tbody = table.tBodies[0];
            thead.replaceChildren();
            tbody.replaceChildren();
            const columns = rows[0].length;
            for (let c = 0; c < columns; c++) {
                const tr = document.createElement('tr');
                rows.forEach((row, r) => {
                    const cell = row[c];
                    if (c === 0 || r === 0) {
                        cell.setAttribute('scope', c === 0 ? 'col' : 'row');
                    }
                    tr.appendChild(cell);
                });
                (c === 0 ? thead : tbody).appendChild(tr);
            }
            table.classList.toggle('is-flipped');
            const corner = table.querySelector('.xmfwb-corner');
            [corner.textContent, corner.dataset.alt] = [corner.dataset.alt, corner.textContent];
        }

        // ---------- filter ----------
        const filter = root.querySelector('.xmfwb-filter');
        function applyFilter() {
            const query = filter.value.trim().toLowerCase();
            root.querySelectorAll('table').forEach((table) => {
                const flipped = table.classList.contains('is-flipped');
                table.querySelectorAll('.xmfwb-item').forEach((header) => {
                    const hide = query !== '' && !header.dataset.label.includes(query);
                    const id = header.querySelector('[data-toggle-item]').dataset.toggleItem;
                    // Reset what the other orientation may have hidden.
                    header.hidden = flipped && hide;
                    table.querySelectorAll('td.xmfwb-cell[data-i="' + id + '"]').forEach((cell) => { cell.hidden = flipped && hide; });
                    if (!flipped) {
                        header.parentElement.hidden = hide;
                    }
                });
                updateToggles(table);
            });
        }
        filter.addEventListener('input', applyFilter);

        // ---------- remembered layout ----------
        function remember(section, key, value) {
            if (!storageKey) {
                return;
            }
            layout[section] = Object.assign(layout[section] || {}, { [key]: value });
            store.set(storageKey, layout);
        }
        root.querySelectorAll('.xmfwb-section').forEach((section) => {
            const saved = layout[section.dataset.section] || {};
            if (saved.flipped) {
                section.querySelectorAll('table').forEach(transpose);
                const flip = section.querySelector('[data-xmfwb=flip]');
                if (flip) {
                    flip.setAttribute('aria-pressed', 'true');
                }
            }
            if (saved.open === false) {
                section.open = false;
            }
            section.addEventListener('toggle', () => remember(section.dataset.section, 'open', section.open));
        });

        // ---------- leaving with unsaved changes ----------
        if (form) {
            form.addEventListener('submit', () => { submitting = true; });
            // One field for all ticks: PHP drops fields above max_input_vars.
            form.addEventListener('formdata', (event) => {
                const data = event.formData;
                const packed = [];
                new Set(data.keys()).forEach((name) => {
                    const m = /^xmf_perm\[([^\]]+)\]\[([^\]]+)\]\[(\d+)\]\[(\d+)\]$/.exec(name);
                    if (m) {
                        packed.push(m.slice(1).join('|'));
                        data.delete(name);
                    }
                });
                if (data.get('xmf_perm_packed')) {
                    packed.unshift(data.get('xmf_perm_packed')); // another workbench in this form
                }
                data.set('xmf_perm_packed', packed.join(','));
                if (data.has('xmf_perm_end')) {
                    data.delete('xmf_perm_end');
                    data.append('xmf_perm_end', '1');
                }
            });
        }
        window.addEventListener('beforeunload', (event) => {
            if (!submitting && dirtyTotal() > 0) {
                event.preventDefault();
                event.returnValue = root.dataset.labelLeave;
            }
        });

        refresh();
    }

    const start = () => document.querySelectorAll('.xmfwb').forEach(init);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
