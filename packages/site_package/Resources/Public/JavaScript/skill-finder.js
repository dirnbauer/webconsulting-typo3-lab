// Skillflow replaces the entire results region after each search. Keep the
// mobile disclosure outside it so focus and open state survive the update.
(() => {
    const finder = document.querySelector('.sf-site [data-skillflow-search]');
    const region = finder?.querySelector('[data-skillflow-search-results]');
    const label = region?.querySelector('.sf-filters__label');
    if (!label) return;
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'sf-filter__button sf-finder-toggle';
    toggle.textContent = label.textContent.trim();
    toggle.setAttribute('aria-expanded', 'false');
    toggle.addEventListener('click', () => {
        toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
    });
    region.before(toggle);
})();
