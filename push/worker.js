self.addEventListener('push', (event) => {
	let data;
	try {
		data = event.data?.json();
	} catch {
		return;
	}
	if (typeof data?.title !== 'string' || typeof data.body !== 'string') return;
	event.waitUntil(self.registration.showNotification(data.title, {
		body: data.body,
		tag: data.tag,
		data: { url: data.url },
	}));
});

self.addEventListener('notificationclick', (event) => {
	event.notification.close();
	const url = new URL(event.notification.data?.url || self.registration.scope);
	if (url.origin === self.location.origin) event.waitUntil(self.clients.openWindow(url.href));
});
