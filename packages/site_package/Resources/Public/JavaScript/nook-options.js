(() => {
    'use strict';

    // These are estimates only. Commerce validates, prices and rounds every
    // item on the server. The form only sends selections and quantities.
    for (const options of document.querySelectorAll('.nook [data-options]')) {
        const form = options.closest('form');
        const type = options.dataset.options;
        const estimate = options.querySelector('[data-estimate]');
        const output = estimate.querySelector('output');
        const money = new Intl.NumberFormat(document.documentElement.lang || 'en', {
            style: 'currency', currency: options.dataset.currency,
        });
        const quantity = form.querySelector('.nook-add-row input');
        const choices = options.querySelectorAll('[data-extra]');
        const groups = options.querySelectorAll('[data-option-group]');
        const partAmounts = options.querySelectorAll('[data-part-price] input');
        const bundleAmounts = new Map(Array.from(options.querySelectorAll('[data-bundle-qty]'),
            row => [row.dataset.bundleQty, row]));
        const error = options.dataset.requiredText;

        function selected(control) {
            if (control.disabled) return false;
            if (control.tagName === 'OPTION') return control.selected;
            if (control.type === 'checkbox' || control.type === 'radio') return control.checked;
            return control.value.trim().length > 0;
        }

        function update() {
            const variant = options.querySelector('[data-variant-price]:checked');
            const base = Number(variant?.dataset.variantPrice ?? options.dataset.base);
            let unit = type === 'grouped' ? 0 : base;
            let bundleSelected = false;
            for (const control of choices) {
                const active = selected(control);
                let pieces = Number(control.dataset.qty || 1);
                if (control.closest('[data-option-group="bundle"]')) {
                    const row = bundleAmounts.get(control.value);
                    if (row) {
                        row.hidden = !active;
                        const input = row.querySelector('input');
                        input.disabled = !active;
                        pieces = input.valueAsNumber;
                    }
                    if (active) bundleSelected = true;
                }
                if (!active) continue;
                const extra = Number(control.dataset.extra || 0);
                unit += pieces * (control.dataset.priceType === 'percent' ? base * extra / 100 : extra);
            }

            // Native required covers radio buttons and selects. A required
            // checkbox group means any one of its choices, never all of them.
            for (const group of groups) {
                const first = group.querySelector('select, input:not(:disabled)');
                if (!first) continue;
                const needsCheck = group.dataset.required === '1' && group.dataset.control === 'checkbox'
                    && !group.querySelector('input:checked:not(:disabled)');
                const emptyBundle = group.dataset.optionGroup === 'bundle' && !bundleSelected && group === groups[0];
                first.setCustomValidity(needsCheck || emptyBundle ? error : '');
            }
            if (partAmounts.length) {
                let pieces = 0;
                for (const input of partAmounts) {
                    const count = input.valueAsNumber;
                    pieces += count;
                    unit += Number(input.closest('[data-part-price]').dataset.partPrice) * count;
                }
                partAmounts[0].setCustomValidity(pieces === 0 ? error : '');
            }
            const total = Math.round(unit * 100) * (quantity?.valueAsNumber ?? 1) / 100;
            const ready = Number.isFinite(total) && !form.querySelector('input:invalid, select:invalid, textarea:invalid');
            estimate.hidden = !ready;
            output.value = ready ? money.format(total) : '';
        }

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        window.addEventListener('pageshow', update);
        update();
    }
})();
