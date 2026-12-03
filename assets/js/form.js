(() => {
	const formSelector = '.sitetrail-bisn-form';
	const refreshes = new Map();

	async function request(box, data) {
		const response = await fetch(box.dataset.endpoint, {
			method: 'POST', credentials: 'same-origin', cache: 'no-store', body: data
		});
		return response.json();
	}

	async function refresh(box) {
		const endpoint = box.dataset.endpoint;
		if (!refreshes.has(endpoint)) {
			const data = new URLSearchParams({action: 'sitetrail_bisn_refresh'});
			refreshes.set(endpoint, request(box, data).finally(() => refreshes.delete(endpoint)));
		}
		const result = await refreshes.get(endpoint);
		if (!result.success) throw new Error();
		box.querySelector('[name="sitetrail_bisn_nonce"]').value = result.data.nonce;
		const email = box.querySelector('[name="sitetrail_bisn_email"]');
		if (!email.value && result.data.email) email.value = result.data.email;
		return result.data.nonce;
	}

	async function submit(box) {
		const fields = box.querySelectorAll('input, select');
		const button = box.querySelector('button');
		const message = box.querySelector('[role="status"]');
		if (button.disabled) return;
		for (const field of fields) {
			if (!field.reportValidity()) return;
		}
		const data = new FormData();
		data.set('action', 'sitetrail_bisn_subscribe');
		for (const field of fields) {
			if (field.type !== 'checkbox' || field.checked) data.set(field.name, field.value);
		}
		button.disabled = true;
		try {
			let result = await request(box, data);
			if (result.data?.code === 'invalid_nonce') {
				data.set('sitetrail_bisn_nonce', await refresh(box));
				result = await request(box, data);
			}
			message.textContent = result.data?.message || box.dataset.error;
			message.dataset.status = result.success ? 'success' : 'error';
			if (result.success) box.querySelector('[name="sitetrail_bisn_email"]').value = '';
		} catch {
			message.textContent = box.dataset.error;
			message.dataset.status = 'error';
		} finally {
			button.disabled = false;
			message.focus();
		}
	}

	function updateCount(box, id) {
		const count = box.querySelector('[data-variation-counts]');
		if (!count) return;
		const label = JSON.parse(count.dataset.variationCounts)[id] || '';
		if (count.textContent !== label) count.textContent = label;
		count.hidden = !label;
	}

	function watchVariations() {
		for (const slot of document.querySelectorAll('.sitetrail-bisn-variations')) {
			const form = slot.closest('form') || slot.parentElement?.querySelector('form') ||
				slot.closest('.product, .wp-block-woocommerce-add-to-cart-with-options')?.querySelector('form');
			if (!form) continue;
			const ids = JSON.parse(slot.dataset.variations);
			const update = () => {
				const id = Number(form.querySelector('input[name="variation_id"]')?.value);
				slot.hidden = !ids.includes(id);
				const field = slot.querySelector('[name="sitetrail_bisn_product_id"]');
				const value = id ? String(id) : '';
				if (field.value !== value) field.value = value;
				updateCount(slot, value);
			};
			form.addEventListener('change', update);
			new MutationObserver(update).observe(form, {subtree: true, childList: true, attributes: true, attributeFilter: ['value']});
			update();
		}
	}

	document.addEventListener('click', event => {
		const button = event.target.closest(formSelector + ' button');
		if (button) submit(button.closest(formSelector));
	});
	document.addEventListener('change', event => {
		if (event.target.matches(formSelector + ' select[name="sitetrail_bisn_product_id"]')) {
			updateCount(event.target.closest(formSelector), event.target.value);
		}
	});
	document.addEventListener('keydown', event => {
		const box = event.target.closest(formSelector);
		if (box && event.key === 'Enter' && event.target.matches('input[type="email"]')) {
			event.preventDefault();
			submit(box);
		}
	});
	function initialise(node) {
		for (const box of node.matches?.(formSelector) ? [node] : (node.querySelectorAll?.(formSelector) || [])) {
			if (box.dataset.prefill === 'yes') refresh(box).catch(() => {});
		}
	}
	initialise(document);
	watchVariations();
	new MutationObserver(changes => {
		for (const change of changes) {
			for (const node of change.addedNodes) initialise(node);
		}
	}).observe(document.body, {subtree: true, childList: true});
})();
