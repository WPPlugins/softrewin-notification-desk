(() => {
	const form = document.querySelector('.softrewin-push-icon-form');
	if (!form || !window.wp?.media) return;

	const attachmentId = form.querySelector('[name="softrewin_push_icon_id"]');
	const preview = form.querySelector('img');
	const status = form.parentElement.querySelector('[data-icon-status]');
	let frame;

	form.querySelector('[data-icon-action="choose"]').addEventListener('click', () => {
		if (!frame) {
			frame = wp.media({
				title: form.dataset.choose,
				button: { text: form.dataset.choose },
				library: { type: 'image' },
				multiple: false,
			});
			frame.on('select', () => {
				const image = frame.state().get('selection').first()?.toJSON();
				if (!image || !['image/png', 'image/jpeg'].includes(image.mime) || image.width < 512 || image.width !== image.height) {
					status.textContent = form.dataset.invalid;
					return;
				}
				attachmentId.value = image.id;
				preview.src = image.url;
				status.textContent = '';
			});
		}
		frame.open();
	});

	form.querySelector('[data-icon-action="reset"]').addEventListener('click', () => {
		attachmentId.value = '0';
		preview.src = form.dataset.default;
		status.textContent = '';
	});
})();
