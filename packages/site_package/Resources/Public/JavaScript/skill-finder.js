// The toggle stays mounted while live searches replace the sidebar.
const finderToggle = document.querySelector('.lab-finder__toggle');
if (finderToggle) {
    finderToggle.hidden = false;
    finderToggle.addEventListener('click', () => {
        finderToggle.setAttribute('aria-expanded', String(finderToggle.getAttribute('aria-expanded') !== 'true'));
    });
}
