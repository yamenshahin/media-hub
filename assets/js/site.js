// Header menu toggle on small screens (markup: header.php).
(() => {
	const toggle = document.querySelector('[data-menu-toggle]');
	const menu = toggle && document.getElementById(toggle.getAttribute('aria-controls'));
	if (!menu) {
		return;
	}

	const setOpen = (open) => {
		toggle.setAttribute('aria-expanded', String(open));
		menu.classList.toggle('hidden', !open);
	};

	toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
			setOpen(false);
			toggle.focus();
		}
	});
})();
