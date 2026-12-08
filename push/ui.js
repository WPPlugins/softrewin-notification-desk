(() => {
	const panel = document.getElementById('softrewin-panel-push');
	if (!panel) return;

	const status = panel.querySelector('.softrewin-push-status');
	const fieldset = panel.querySelector('.softrewin-push-controls');
	const channel = panel.querySelector('#softrewin-push-channel');
	const name = panel.querySelector('#softrewin-device-name');
	const devices = panel.querySelector('.softrewin-push-devices');
	const testHelp = panel.querySelector('#softrewin-push-test-help');
	const buttons = Object.fromEntries(Array.from(panel.querySelectorAll('button[data-push]'), (button) => [button.dataset.push, button]));
	const message = (key) => panel.querySelector('[data-push-text="' + key + '"]').textContent;
	let registration;
	let subscription;
	let localId;
	let state;
	let started = false;

	function suggestedDeviceName() {
		const device = [navigator.userAgentData?.platform, navigator.platform, navigator.userAgent].filter(Boolean).join(' ');
		if (/iPhone|iPod/i.test(device)) return 'iPhone';
		if (/iPad/i.test(device) || (/Mac/i.test(navigator.platform) && navigator.maxTouchPoints > 1)) return 'iPad';
		if (/Android/i.test(device)) return 'Android';
		if (/CrOS|Chrome OS/i.test(device)) return 'Chromebook';
		if (/Windows|Win32|Win64/i.test(device)) return 'Windows';
		if (/Mac/i.test(device)) return 'Mac';
		if (/Linux/i.test(device)) return 'Linux';
		return message('this-device');
	}

	function currentDevice() {
		return state?.devices.find((device) => device.id === localId);
	}

	function syncRenameButton() {
		const saved = currentDevice();
		const label = name.value.trim();
		buttons.rename.disabled = !saved || !label || saved.name === label;
	}

	name.value = suggestedDeviceName();
	name.addEventListener('input', syncRenameButton);

	function show(key) {
		status.textContent = message(key);
	}

	async function request(data) {
		const headers = { 'X-WP-Nonce': panel.dataset.nonce };
		if (data) headers['Content-Type'] = 'application/json';
		const response = await fetch(panel.dataset.api, {
			method: data ? 'POST' : 'GET',
			headers,
			credentials: 'same-origin',
			body: data ? JSON.stringify(data) : undefined,
		});
		if (!response.ok) throw new Error('Push API request failed');
		return response.json();
	}

	async function subscriptionId(value) {
		const hash = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(value.endpoint));
		return Array.from(new Uint8Array(hash), (byte) => byte.toString(16).padStart(2, '0')).join('');
	}

	function applicationKey(encoded) {
		const withPadding = encoded.padEnd(Math.ceil(encoded.length / 4) * 4, '=');
		return Uint8Array.from(atob(withPadding.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0));
	}

	function render() {
		const registeredHere = !!currentDevice();
		channel.value = state.channel;
		fieldset.disabled = false;
		buttons.subscribe.disabled = !registration || window.Notification?.permission === 'denied';
		buttons.subscribe.hidden = registeredHere;
		buttons.test.disabled = !registeredHere;
		testHelp.hidden = registeredHere;
		buttons.unsubscribe.hidden = !registeredHere;
		buttons.rename.hidden = !registeredHere;
		syncRenameButton();
		devices.replaceChildren();
		for (const device of state.devices) {
			if (device.id === localId) continue;
			const row = document.createElement('li');
			const label = document.createElement('span');
			label.textContent = device.name;
			const remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'button';
			remove.textContent = message('remove');
			remove.addEventListener('click', () => perform(async () => {
				state = await request({ action: 'unsubscribe', id: device.id });
				return 'saved';
			}));
			row.append(label, remove);
			devices.append(row);
		}
	}

	async function perform(action) {
		fieldset.disabled = true;
		try {
			show(await action());
		} catch {
			show(window.Notification?.permission === 'denied' ? 'denied' : 'error');
		} finally {
			render();
		}
	}

	function waitForActive(value) {
		if (value.active) return Promise.resolve();
		return new Promise((resolve, reject) => {
			const worker = value.installing || value.waiting;
			if (!worker) {
				reject(new Error('Worker unavailable'));
				return;
			}
			const timer = setTimeout(() => {
				worker.removeEventListener('statechange', onChange);
				reject(new Error('Worker activation timed out'));
			}, 8000);
			function onChange() {
				if (worker.state !== 'activated' && worker.state !== 'redundant') return;
				clearTimeout(timer);
				worker.removeEventListener('statechange', onChange);
				if (worker.state === 'activated') resolve();
				else reject(new Error('Worker became redundant'));
			}
			worker.addEventListener('statechange', onChange);
			onChange();
		});
	}

	async function initialize() {
		if (started || panel.hidden) return;
		started = true;
		show('loading');
		try {
			state = await request();
			if (!state.available) {
				show('unavailable');
				render();
				return;
			}
			if (!window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
				show('unsupported');
				render();
				return;
			}
			const existing = (await navigator.serviceWorker.getRegistrations()).find((candidate) => candidate.scope === panel.dataset.scope);
			const worker = existing?.active || existing?.waiting || existing?.installing;
			if (worker && worker.scriptURL !== panel.dataset.worker) throw new Error('Worker scope in use');

			const candidate = await navigator.serviceWorker.register(panel.dataset.worker, { scope: panel.dataset.scope });
			await waitForActive(candidate);
			registration = candidate;
			subscription = await registration.pushManager.getSubscription();
			localId = subscription ? await subscriptionId(subscription) : null;
			const saved = currentDevice();
			if (saved) name.value = saved.name;
			show(saved ? 'active' : Notification.permission === 'denied' ? 'denied' : 'ready');
			render();
		} catch {
			show('unavailable');
			if (state) render();
		}
	}

	buttons.subscribe.addEventListener('click', () => perform(async () => {
		subscription = subscription || await registration.pushManager.subscribe({
			userVisibleOnly: true,
			applicationServerKey: applicationKey(state.publicKey),
		});
		localId = await subscriptionId(subscription);
		state = await request({ action: 'subscribe', subscription: subscription.toJSON(), name: name.value.trim() || suggestedDeviceName() });
		name.value = currentDevice()?.name || suggestedDeviceName();
		return 'active';
	}));

	buttons.rename.addEventListener('click', () => perform(async () => {
		state = await request({ action: 'rename', id: localId, name: name.value.trim() });
		name.value = currentDevice().name;
		return 'renamed';
	}));

	buttons.unsubscribe.addEventListener('click', () => perform(async () => {
		state = await request({ action: 'unsubscribe', id: localId });
		if (subscription) await subscription.unsubscribe();
		subscription = null;
		localId = null;
		name.value = suggestedDeviceName();
		return 'ready';
	}));

	buttons.test.addEventListener('click', () => perform(async () => {
		state = await request({ action: 'test', id: localId });
		return 'test';
	}));

	buttons.channel.addEventListener('click', () => perform(async () => {
		state = await request({ action: 'channel', channel: channel.value });
		return 'saved';
	}));

	new MutationObserver(initialize).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
	if (panel.getAttribute('role') === 'tabpanel') initialize();
})();
