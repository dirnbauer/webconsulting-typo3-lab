import { html, nothing } from 'lit';
import Modal from '@typo3/backend/modal.js';
import '@typo3/backend/multi-record-selection.js';
import '@typo3/backend/element/spinner-element.js';
import { SeverityEnum } from '@typo3/backend/enum/severity.js';

const form = document.getElementById('scheduler-advisor');
if (form) {
    const groups = [...form.querySelectorAll('[data-advisor-group]')];
    const createButton = document.querySelector('[data-advisor-create]');
    const reviewButton = document.querySelector('[data-advisor-review]');
    const counter = document.createElement('span');
    counter.setAttribute('aria-live', 'polite');
    createButton.append(' ', counter);

    const boxes = parent => [...parent.querySelectorAll('input[name="jobs[]"]')];
    // Bulk selection only touches rows the filter leaves visible.
    const visible = group => boxes(group).filter(box => !box.closest('tr').hidden);

    const update = () => {
        const count = boxes(form).filter(box => box.checked).length;
        counter.textContent = count ? `(${count})` : '';
        createButton.disabled = !count;
        for (const group of groups) {
            const badge = group.querySelector('[data-advisor-selected]');
            if (!badge) {
                continue;
            }
            const selected = boxes(group).filter(box => box.checked).length;
            badge.hidden = !selected;
            badge.textContent = form.dataset.labelSelected.replace('%d', selected);
            const rows = visible(group);
            const complete = rows.length > 0 && rows.every(box => box.checked);
            group.querySelector('[data-advisor-toggle="check"]').hidden = complete;
            group.querySelector('[data-advisor-toggle="uncheck"]').hidden = !complete;
        }
    };

    const expand = (group, open) => {
        const button = group.querySelector('[data-bs-toggle="collapse"]');
        button.classList.toggle('collapsed', !open);
        button.setAttribute('aria-expanded', String(open));
        group.querySelector('.panel-collapse').classList.toggle('show', open);
    };

    form.addEventListener('change', update);
    form.addEventListener('click', event => {
        const toggle = event.target.closest('[data-advisor-toggle]');
        if (!toggle) {
            return;
        }
        const checked = toggle.dataset.advisorToggle === 'check';
        for (const box of visible(toggle.closest('[data-advisor-group]'))) {
            if (box.checked !== checked) {
                box.checked = checked;
                box.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        // The clicked button is now hidden, so hand the focus to its counterpart.
        toggle.parentElement.querySelector('[data-advisor-toggle]:not([hidden])')?.focus();
    });

    const filter = document.getElementById('advisor-filter');
    let openBeforeFilter = null;
    const applyFilter = () => {
        const words = filter.value.toLowerCase().split(/\s+/).filter(Boolean);
        if (words.length && !openBeforeFilter) {
            openBeforeFilter = new Map(groups.map(group => [group, group.querySelector('.panel-collapse').classList.contains('show')]));
        }
        for (const group of groups) {
            let matches = 0;
            for (const box of boxes(group)) {
                const row = box.closest('tr');
                const text = `${row.textContent} ${box.value}`.toLowerCase();
                row.hidden = !words.every(word => text.includes(word));
                // Core range selection skips disabled boxes. Checked ones must still be submitted.
                box.disabled = row.hidden && !box.checked;
                matches += row.hidden ? 0 : 1;
            }
            group.hidden = words.length > 0 && !matches;
            group.querySelector('[data-advisor-total]').textContent = matches;
            if (openBeforeFilter) {
                expand(group, words.length ? matches > 0 : openBeforeFilter.get(group));
            }
        }
        if (!words.length) {
            openBeforeFilter = null;
        }
        document.getElementById('advisor-no-match').hidden = groups.some(group => !group.hidden);
        update();
    };
    filter.addEventListener('input', applyFilter);

    document.addEventListener('click', event => {
        const link = event.target.closest('[data-advisor-jump]');
        if (!link) {
            return;
        }
        event.preventDefault();
        filter.value = '';
        applyFilter();
        const box = document.getElementById(link.dataset.advisorJump);
        expand(box.closest('[data-advisor-group]'), true);
        box.closest('tr').scrollIntoView({ block: 'center' });
        box.focus({ preventScroll: true });
    });

    // Creating tasks changes the installation, so name the ones that remove data first.
    createButton.addEventListener('click', event => {
        event.preventDefault();
        const { title, content, removes, cancel } = createButton.dataset;
        const label = createButton.title;
        const removing = boxes(form)
            .filter(box => box.checked && box.dataset.advisorRemoves)
            .map(box => box.labels[0].textContent.trim());
        const body = html`<p>${content}</p>${removing.length
            ? html`<p><strong>${removes}</strong></p><ul>${removing.map(name => html`<li>${name}</li>`)}</ul>`
            : nothing}`;
        Modal.confirm(title, body, SeverityEnum.warning, [
            { text: cancel, btnClass: 'btn-default', active: true, trigger: (e, modal) => modal.hideModal() },
            {
                text: label,
                btnClass: 'btn-warning',
                trigger: (e, modal) => {
                    modal.hideModal();
                    const confirmed = document.createElement('input');
                    confirmed.type = 'hidden';
                    confirmed.name = 'confirmed';
                    confirmed.value = '1';
                    form.append(confirmed);
                    form.requestSubmit(createButton);
                },
            },
        ]);
    });

    reviewButton?.addEventListener('click', event => {
        event.preventDefault();
        const { title, content, cancel } = reviewButton.dataset;
        Modal.confirm(title, content, SeverityEnum.info, [
            { text: cancel, btnClass: 'btn-default', active: true, trigger: (e, modal) => modal.hideModal() },
            {
                text: title,
                btnClass: 'btn-info',
                trigger: (e, modal) => {
                    modal.hideModal();
                    form.requestSubmit(reviewButton);
                },
            },
        ]);
    });

    form.addEventListener('submit', ({ submitter }) => {
        // Wait until the browser has read the form data, which includes the clicked button.
        setTimeout(() => {
            for (const button of [createButton, reviewButton]) {
                if (button) {
                    button.disabled = true;
                }
            }
            const spinner = document.createElement('typo3-backend-spinner');
            spinner.setAttribute('size', 'small');
            submitter?.querySelector('.t3js-icon')?.replaceWith(spinner);
        });
    });

    applyFilter();
}
