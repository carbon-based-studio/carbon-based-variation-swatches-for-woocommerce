/**
 * Carbon Based dashboard — Support tab copy-to-clipboard.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-cbs-copy-target]');
		if (!button) {
			return;
		}

		var targetId = button.getAttribute('data-cbs-copy-target');
		var field = targetId ? document.getElementById(targetId) : null;
		if (!field) {
			return;
		}

		var text = typeof field.value === 'string' ? field.value : (field.textContent || '');
		var original = button.textContent;
		var copiedLabel = (window.cbshubPluginsHubDashboard && window.cbshubPluginsHubDashboard.copied) ? window.cbshubPluginsHubDashboard.copied : 'Copied';

		function done() {
			button.textContent = copiedLabel;
			window.setTimeout(function () {
				button.textContent = original;
			}, 1600);
		}

		function fallback() {
			if (typeof field.select === 'function') {
				field.focus();
				field.select();
				try {
					document.execCommand('copy');
					done();
				} catch (err) {
					/* Ignore: user can copy from the textarea. */
				}
			}
		}

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(fallback);
			return;
		}

		fallback();
	});
})();
