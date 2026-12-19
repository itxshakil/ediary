/** The account menu is a native popover; browsers without popovers get a plain click toggle. */
export function initAccountMenu() {
    if ('popover' in HTMLElement.prototype) return;

    const button = document.querySelector('[popovertarget="account-menu"]');
    const menu = document.getElementById('account-menu');
    button?.addEventListener('click', () => {
        button.setAttribute('aria-expanded', String(menu.classList.toggle('is-open')));
    });
}
