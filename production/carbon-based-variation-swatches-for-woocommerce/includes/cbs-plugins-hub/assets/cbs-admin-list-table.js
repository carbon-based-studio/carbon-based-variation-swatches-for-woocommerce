/**
 * CBS list-table pagination: persist per-page by submitting the pager GET form.
 */
(function () {
	document.addEventListener('change', function (e) {
		var sel = e.target && e.target.closest ? e.target.closest('select.cbs-admin-list-per-page__select') : null;
		if (!sel || !sel.form) {
			return;
		}
		var paged = sel.form.querySelector('input[name="paged"], input[name="cbsl_mad_page"]');
		if (paged) {
			paged.value = '1';
		}
		sel.form.submit();
	});
})();
