// Use the translated legends of the configured form, including optional sections.
function profileNavigation(nav) {
    const form = nav.closest('.tx-femanager');
    const list = nav.querySelector('ul');
    const template = nav.querySelector('template');

    function link(target, heading) {
        if (!target || !heading) return;
        const item = template.content.cloneNode(true);
        const anchor = item.querySelector('a');
        anchor.href = '#' + target.id;
        anchor.querySelector('span').textContent = heading.textContent.trim();
        list.append(item);
    }

    for (const section of form.querySelectorAll('[data-slot="field-section"]')) {
        const legend = section.querySelector('legend');
        const field = section.querySelector('[id^="femanager_field_"]');
        if (!legend || !field) continue;
        section.id ||= field.id.replace('femanager_field_', 'profile-');
        link(section, legend);
    }
    const deletion = form.querySelector('#femanager-delete-title');
    link(deletion, deletion);
    const tokens = document.getElementById('open-data-tokens');
    link(tokens, tokens?.querySelector('h2'));
    nav.hidden = !list.childElementCount;
}

document.querySelectorAll('.member-profile-nav').forEach(profileNavigation);
