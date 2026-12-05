/**
 * Carbon Based Studio — customer licence activation / updates admin JS (hub).
 *
 * Localize as window.cbshubLicenseSettings from CBSHUB_Plugins_Hub_License_Settings.
 */
(function ($) {
	'use strict';

	var cfg = window.cbshubLicenseSettings || {};

	function sel(suffix) {
		return '#' + (cfg.idPrefix || '') + suffix;
	}

	function noticeBand() {
		return $(cfg.noticeBandSelector || '.cbs-admin-plugin-notices');
	}

	function ajaxNoticeClass() {
		return cfg.ajaxNoticeClass || 'cbs-license-ajax-notice';
	}

	function dismissNotice($notice) {
		$notice.fadeTo(100, 0, function () {
			$(this).slideUp(100, function () {
				$(this).remove();
			});
		});
	}

	function clearAjaxNotices() {
		noticeBand()
			.find('.' + ajaxNoticeClass())
			.remove();
	}

	function showNotice(message, type, options) {
		options = options || {};
		var $band = noticeBand();
		if (!$band.length) {
			return;
		}

		var noticeType = 'notice-success';
		if (type === 'error') {
			noticeType = 'notice-error';
		} else if (type === 'warning') {
			noticeType = 'notice-warning';
		}
		clearAjaxNotices();

		var $notice = $(
			'<div class="notice inline cbs-admin-plugin-notice is-dismissible ' +
				ajaxNoticeClass() +
				' ' +
				noticeType +
				'">' +
				'<p><strong></strong></p>' +
				'<button type="button" class="notice-dismiss">' +
					'<span class="screen-reader-text">' +
					(cfg.dismissLabel || 'Dismiss') +
					'</span>' +
				'</button>' +
			'</div>'
		);
		var $strong = $notice.find('strong');
		if (options.renewUrl) {
			$strong.empty().append(document.createTextNode(message + ' '));
			$strong.append(
				$('<a></a>')
					.attr({
						href: options.renewUrl,
						target: '_blank',
						rel: 'noopener noreferrer'
					})
					.text(cfg.renewLabel || 'Renew licence')
			);
		} else {
			$strong.text(message);
		}
		$band.prepend($notice);
	}

	function showUpdatingNotice() {
		var $band = noticeBand();
		if (!$band.length) {
			return;
		}

		clearAjaxNotices();

		var $notice = $(
			'<div class="notice inline cbs-admin-plugin-notice notice-warning ' +
				ajaxNoticeClass() +
				' cbs-license-update-notice">' +
				'<p class="cbs-license-update-notice__text">' +
					'<span class="cbs-inline-spinner is-active" aria-hidden="true"></span>' +
					'<strong></strong>' +
				'</p>' +
			'</div>'
		);
		$notice.find('strong').text(cfg.updatingLabel || 'Updating…');
		$band.prepend($notice);
	}

	function refreshUpdateState(force) {
		return $.post(cfg.ajaxUrl || '', {
			action: cfg.ajaxAction || '',
			nonce: cfg.nonce || '',
			force: force ? 1 : 0
		});
	}

	function updateInstalledVersion(version) {
		if (!version) {
			return;
		}
		$(sel('-license-installed-version')).text(version);
		$('.cbsic-page-header__version, .cbs-admin-page-header__version').text('v' + version);
	}

	/** WordPress update-plugin success returns newVersion as "Version 1.2.3". */
	function parseWpVersionLabel(label) {
		if (!label || typeof label !== 'string') {
			return '';
		}
		var match = label.match(/(\d+(?:\.\d+)*)/);
		return match ? match[1] : label;
	}

	function updateLicenseStatus(data) {
		if (!data || !data.licenseStatus) {
			return;
		}

		var $label = $(sel('-license-status-label'));
		if (!$label.length) {
			return;
		}

		$label
			.removeClass(function (index, className) {
				return (className.match(/(^|\s)cbs-license-settings__status-text--\S+/g) || []).join(' ');
			})
			.addClass('cbs-license-settings__status-text--' + data.licenseStatus);

		if (data.licenseLabel) {
			$label.text(data.licenseLabel);
		}

		var $renewRow = $(sel('-license-renew-row'));
		if (data.licenseStatus === 'expired' && data.renewUrl) {
			if (!$renewRow.length) {
				$label.closest('td').append(
					$('<p class="cbs-license-settings__renew"></p>')
						.attr('id', (cfg.idPrefix || '') + '-license-renew-row')
						.append(
							$('<a class="button button-secondary"></a>')
								.attr({
									href: data.renewUrl,
									target: '_blank',
									rel: 'noopener noreferrer'
								})
								.text(cfg.renewLabel || 'Renew licence')
						)
				);
			} else {
				$renewRow.find('a').attr('href', data.renewUrl);
				$renewRow.show();
			}
		} else if ($renewRow.length) {
			$renewRow.remove();
		}
	}

	function renderUpdateState(data) {
		if (!data) {
			return;
		}

		updateInstalledVersion(data.installed || '');
		updateLicenseStatus(data);

		var $updateActions = $(sel('-license-update-actions'));
		$updateActions.empty().removeAttr('hidden');

		if (data.available && data.canUpdatePlugins && data.upgradeLabel) {
			$updateActions.append(
				$('<button type="button" class="button button-primary"></button>')
					.attr('id', (cfg.idPrefix || '') + '-run-plugin-update')
					.text(data.upgradeLabel)
			);
		} else if (data.available && data.noPermissionMessage) {
			$updateActions.append($('<p class="description"></p>').text(data.noPermissionMessage));
		}
	}

	function applyPostUpdateState(updateResponse, refreshResponse) {
		var installedFromUpdate = parseWpVersionLabel(updateResponse && updateResponse.newVersion);

		if (refreshResponse && refreshResponse.success && refreshResponse.data) {
			if (installedFromUpdate) {
				refreshResponse.data.installed = installedFromUpdate;
			}
			renderUpdateState(refreshResponse.data);
			return;
		}

		if (installedFromUpdate) {
			renderUpdateState({
				installed: installedFromUpdate,
				latest: null,
				available: false,
				canUpdatePlugins: cfg.canUpdatePlugins
			});
		}
	}

	function extractUpdateError(response) {
		if (response && response.errorMessage) {
			return response.errorMessage;
		}
		if (response && response.data && response.data.errorMessage) {
			return response.data.errorMessage;
		}
		return cfg.updateFailedLabel || 'Update failed.';
	}

	/**
	 * Run update-plugin via wp.updates.ajax (core updates.js).
	 *
	 * Do not call wp.updates.updatePlugin() here: that helper only sets up UI on
	 * plugins.php / plugin-install.php and throws on other admin screens before
	 * the AJAX request is sent (see WordPress wp-admin/js/updates.js).
	 */
	function runPluginUpdate() {
		if (!cfg.canUpdatePlugins || !cfg.pluginFile) {
			return $.Deferred().reject({ errorMessage: cfg.updateFailedLabel || 'Update failed.' }).promise();
		}

		if (!window.wp || !wp.updates || typeof wp.updates.ajax !== 'function') {
			return $.Deferred().reject({ errorMessage: cfg.updateFailedLabel || 'Update failed.' }).promise();
		}

		if (wp.updates.ajaxLocked) {
			return $.Deferred()
				.reject({
					errorMessage:
						cfg.updateInProgressLabel ||
						'Another update is already in progress. Please wait and try again.'
				})
				.promise();
		}

		var dfd = $.Deferred();
		var pluginFile = cfg.pluginFile;
		var slug = cfg.pluginSlug || pluginFile.split('/')[0];
		var timeoutMs = parseInt(cfg.updateTimeoutMs, 10) || 120000;
		var timeoutId;
		var settled = false;

		function finishResolve(response) {
			if (settled) {
				return;
			}
			settled = true;
			if (timeoutId) {
				clearTimeout(timeoutId);
			}
			dfd.resolve(response);
		}

		function finishReject(response) {
			if (settled) {
				return;
			}
			settled = true;
			if (timeoutId) {
				clearTimeout(timeoutId);
			}
			dfd.reject({
				errorMessage: extractUpdateError(response)
			});
		}

		timeoutId = setTimeout(function () {
			finishReject({
				errorMessage:
					cfg.updateTimeoutLabel ||
					'Update timed out. Check Plugins > Installed Plugins or try again.'
			});
		}, timeoutMs);

		$(document).trigger('wp-plugin-updating', {
			plugin: pluginFile,
			slug: slug
		});

		var request = wp.updates.ajax('update-plugin', {
			plugin: pluginFile,
			slug: slug
		});

		if (!request || typeof request.done !== 'function') {
			finishReject({ errorMessage: cfg.updateFailedLabel || 'Update failed.' });
			return dfd.promise();
		}

		request.done(function (response) {
			$(document).trigger('wp-plugin-update-success', response);
			finishResolve(response);
		});

		request.fail(function (response) {
			$(document).trigger('wp-plugin-update-error', response);
			finishReject(response);
		});

		return dfd.promise();
	}

	$(document).on('click', (cfg.noticeBandSelector || '.cbs-admin-plugin-notices') + ' .notice-dismiss', function (event) {
		event.preventDefault();
		dismissNotice($(this).closest('.notice'));
	});

	$(document).on('click', sel('-run-plugin-update'), function (event) {
		event.preventDefault();

		var $btn = $(this);
		if ($btn.prop('disabled') || $btn.attr('aria-busy') === 'true') {
			return;
		}

		$btn.prop('disabled', true).attr('aria-busy', 'true');
		$(sel('-license-update-actions')).attr('hidden', 'hidden');
		showUpdatingNotice();

		runPluginUpdate()
			.done(function (updateResponse) {
				showNotice(cfg.updatedLabel || 'Updated!', 'success');
				applyPostUpdateState(updateResponse, null);

				return refreshUpdateState(true).then(function (refreshResponse) {
					applyPostUpdateState(updateResponse, refreshResponse);
					return refreshResponse;
				});
			})
			.fail(function (response) {
				$(sel('-license-update-actions')).removeAttr('hidden');
				var message =
					response && response.errorMessage
						? response.errorMessage
						: cfg.updateFailedLabel || 'Update failed.';
				showNotice(message, 'error');
			})
			.always(function () {
				var $currentBtn = $(sel('-run-plugin-update'));
				if ($currentBtn.length) {
					$currentBtn.prop('disabled', false).attr('aria-busy', 'false');
				}
			});
	});

	$(document).on('click', sel('-check-updates'), function (event) {
		event.preventDefault();

		var $btn = $(this);
		var $spinner = $(sel('-check-updates-spinner'));

		if ($btn.prop('disabled')) {
			return;
		}

		$btn.prop('disabled', true).attr('aria-busy', 'true');
		$spinner.addClass('is-active');

		refreshUpdateState(true)
			.done(function (response) {
				if (response && response.success && response.data) {
					showNotice(response.data.message || '', response.data.type || 'success', {
						renewUrl: response.data.renewUrl || ''
					});
					renderUpdateState(response.data);
					return;
				}

				var message =
					response && response.data && response.data.message
						? response.data.message
						: cfg.checkFailedLabel || 'Update check failed.';
				showNotice(message, 'error');
			})
			.fail(function () {
				showNotice(cfg.checkFailedLabel || 'Update check failed.', 'error');
			})
			.always(function () {
				$btn.prop('disabled', false).attr('aria-busy', 'false');
				$spinner.removeClass('is-active');
			});
	});
})(jQuery);
