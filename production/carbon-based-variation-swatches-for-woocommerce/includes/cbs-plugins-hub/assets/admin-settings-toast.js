/**
 * Carbon Based Studio — settings saved toast (options.php redirect).
 */
(function ($) {
	'use strict';

	if (typeof cbshubPluginsHubToast === 'undefined' || !cbshubPluginsHubToast.settingsSaved) {
		return;
	}

	var message = cbshubPluginsHubToast.message || 'Settings saved';
	var $toast = $('<div>', {
		class: 'cbs-admin-toast cbs-admin-toast--success',
		role: 'status',
		'aria-live': 'polite',
		text: message
	});

	$('body').append($toast);

	window.requestAnimationFrame(function () {
		$toast.addClass('is-visible');
	});

	function hideToast() {
		$toast.removeClass('is-visible');
		window.setTimeout(function () {
			$toast.remove();
		}, 320);
	}

	window.setTimeout(hideToast, 4000);
	$toast.on('click', hideToast);

	if (window.history && window.history.replaceState) {
		try {
			var url = new URL(window.location.href);
			if (url.searchParams.has('settings-updated')) {
				url.searchParams.delete('settings-updated');
				window.history.replaceState({}, document.title, url.pathname + url.search + url.hash);
			}
		} catch (e) {
			// Ignore invalid URL environments.
		}
	}
})(jQuery);
