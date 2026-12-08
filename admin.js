(() => {
	const page = document.querySelector('.softrewin-email-settings');
	const tabList = page?.querySelector('[role="tablist"]');
	if (!tabList) return;

	const tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
	const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
	if (!tabs.length || panels.some((panel) => !panel)) return;

	const preferences = page.querySelector('.softrewin-email-preferences');

	function activate(index, { focus = false, updateUrl = false } = {}) {
		tabs.forEach((tab, position) => {
			const active = position === index;
			tab.setAttribute('aria-selected', String(active));
			tab.tabIndex = active ? 0 : -1;
			panels[position].hidden = !active;
		});
		preferences.hidden = !preferences.contains(panels[index]);
		if (focus) tabs[index].focus();
		if (updateUrl) {
			const tabKey = tabs[index].id.replace('softrewin-tab-', '');
			window.history.replaceState(null, '', '#' + tabKey);
		}
	}

	function activateFromUrl() {
		const index = tabs.findIndex((tab) => '#' + tab.id.replace('softrewin-tab-', '') === window.location.hash);
		activate(index < 0 ? 0 : index);
	}

	panels.forEach((panel, index) => {
		panel.setAttribute('role', 'tabpanel');
		panel.setAttribute('aria-labelledby', tabs[index].id);
		panel.tabIndex = 0;
	});
	tabs.forEach((tab, index) => {
		tab.addEventListener('click', () => activate(index, { updateUrl: true }));
		tab.addEventListener('keydown', (event) => {
			const direction = getComputedStyle(tabList).direction === 'rtl' ? -1 : 1;
			let next;
			switch (event.key) {
				case 'ArrowRight': next = (index + direction + tabs.length) % tabs.length; break;
				case 'ArrowLeft': next = (index - direction + tabs.length) % tabs.length; break;
				case 'Home': next = 0; break;
				case 'End': next = tabs.length - 1; break;
				default: return;
			}
			event.preventDefault();
			activate(next, { focus: true, updateUrl: true });
		});
	});

	window.addEventListener('hashchange', activateFromUrl);
	activateFromUrl();
	tabList.hidden = false;
})();
