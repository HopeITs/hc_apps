// The board's figures are only on its own pages, so its code is loaded only there.
const page = document.body.dataset.page;
if (page === 'board') import('./board');
if (page === 'study-zone') import('./study-zone');
if (page === 'reports') import('./reports');

// On a phone the menu scrolls sideways: start with the current page in view.
const here = document.querySelector('.nav [aria-current]');
if (here) here.parentElement.scrollLeft = here.offsetLeft - (here.parentElement.clientWidth - here.offsetWidth) / 2;

// Close the account menu with Escape or a press outside it.
const me = document.querySelector('.me');
if (me) {
    document.addEventListener('click', (e) => { if (!me.contains(e.target)) me.open = false; });
    me.addEventListener('keydown', (e) => { if (e.key === 'Escape') { me.open = false; me.querySelector('summary').focus(); } });
}
// One field is edited at a time; opening it puts the cursor in it.
document.querySelectorAll('.val details').forEach((d) => d.addEventListener('toggle', () => { if (d.open) d.querySelector('input:not([type=hidden])').focus(); }));
