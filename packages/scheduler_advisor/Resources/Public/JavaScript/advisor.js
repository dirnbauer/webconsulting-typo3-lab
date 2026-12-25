const form = document.getElementById('scheduler-advisor');
if (form?.querySelector('[data-count]')) {
    const groups = [...form.querySelectorAll('fieldset')].filter(group => group.querySelector('[data-toggle-group]'));
    const boxes = parent => [...parent.querySelectorAll('input[name="jobs[]"]')];
    const update = () => {
        const count = boxes(form).filter(box => box.checked).length;
        form.querySelector('[data-count]').textContent = '(' + count + ')';
        form.querySelector('[value="create"]').disabled = !count;
        for (const group of groups) {
            const toggle = group.querySelector('[data-toggle-group] input');
            const choices = boxes(group);
            toggle.checked = choices.every(box => box.checked);
            toggle.indeterminate = !toggle.checked && choices.some(box => box.checked);
        }
    };
    for (const group of groups) {
        const toggle = group.querySelector('[data-toggle-group]');
        toggle.hidden = false;
        toggle.querySelector('input').addEventListener('change', event => {
            boxes(group).forEach(box => { box.checked = event.target.checked; });
        });
    }
    form.addEventListener('change', update);
    update();
}
