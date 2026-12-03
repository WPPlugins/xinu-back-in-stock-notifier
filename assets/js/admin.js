(() => {
	const form = document.querySelector('[data-sitetrail-bisn-confirm-delete]');
	if (!form) return;
	form.addEventListener('submit', event => {
		const rowAction = event.submitter?.name === 'row_action';
		const bulkDelete = !rowAction && form.querySelector('[name="bulk_action"]').value === 'delete';
		const hasSelection = form.querySelector('[name="entry[]"]:checked');
		if (bulkDelete && hasSelection && !window.confirm(form.dataset.sitetrailBisnConfirmDelete)) {
			event.preventDefault();
		}
	});
})();
