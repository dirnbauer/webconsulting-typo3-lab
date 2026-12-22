// Derive the links from the translated fields enabled for this particular profile.
function profileNavigation(nav) {
    const profile = nav.closest('.tx-femanager');
    const stack = profile.querySelector('.desiderio-form');
    if (!stack) return;
    const list = nav.querySelector('ul');
    const sections = [];
    const icons = {
        title: 'user', firstName: 'user', email: 'phone', telephone: 'phone', address: 'map-pin',
        username: 'lock', password: 'lock', newsletter: 'mail',
    };

    function link(target, heading, icon) {
        if (!target || !heading) return;
        const item = nav.querySelector('[data-link]').content.cloneNode(true);
        const anchor = item.querySelector('a');
        anchor.href = '#' + target.id;
        anchor.prepend(nav.querySelector('[data-symbol="' + icon + '"]').content.cloneNode(true));
        anchor.querySelector('[data-label]').textContent = heading.textContent.trim();
        list.append(item);
        sections.push({target, anchor});
    }

    for (const section of stack.querySelectorAll('[data-slot="field-section"]')) {
        const legend = section.querySelector('legend');
        const field = section.querySelector('[id^="femanager_field_"]');
        if (!legend || !field) continue;
        const key = field.id.slice('femanager_field_'.length);
        section.id ||= 'profile-' + key;
        link(section, legend, icons[key] || 'settings');
    }
    const deletion = stack.querySelector('#femanager-delete-title');
    const tokens = document.getElementById('open-data-tokens');
    // Keep token actions outside the edit form. Account deletion stays last.
    if (tokens) {
        const wrapper = tokens.closest('.od-wrap');
        const danger = deletion?.closest('section');
        if (danger) danger.before(tokens);
        else stack.append(tokens);
        if (wrapper && !wrapper.childElementCount) wrapper.remove();
        link(tokens, tokens.querySelector('h2'), 'database');
    }
    link(deletion, deletion, 'x-circle');
    if (!sections.length) return;
    profile.id = 'profile-overview';
    profile.tabIndex = -1;
    nav.hidden = false;
    stack.append(nav.querySelector('[data-back]').content.cloneNode(true));

    // Match native fragment scrolling, including the theme's sticky header offset.
    let threshold;
    function measure() {
        const padding = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        const margin = parseFloat(getComputedStyle(sections[0].target).scrollMarginTop) || 0;
        threshold = padding + margin + 8;
        update();
    }
    let current;
    function update() {
        let next = sections[0].anchor;
        for (const {target, anchor} of sections) {
            if (target.getBoundingClientRect().top <= threshold) next = anchor;
        }
        if (next === current) return;
        current?.removeAttribute('aria-current');
        next.setAttribute('aria-current', 'location');
        current = next;
    }
    document.addEventListener('scroll', update, {passive: true});
    window.addEventListener('resize', measure);
    new ResizeObserver(measure).observe(stack);
    measure();
    // The token element has moved since the browser first resolved the fragment.
    if (tokens && location.hash === '#' + tokens.id) tokens.scrollIntoView();
}

document.querySelectorAll('.member-profile-nav').forEach(profileNavigation);
