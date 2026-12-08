(function () {
	var cfg = window.cbshubAdminPersist || {};
	var wrap = document.querySelector('.cbs-admin-wrap');
	if (!wrap) {
		return;
	}

	function allowedTab(key) {
		if (!key) {
			return '';
		}
		if (cfg.aliases && cfg.aliases[key]) {
			key = cfg.aliases[key];
		}
		if (cfg.tabs && cfg.tabs.indexOf(key) !== -1) {
			return key;
		}
		return '';
	}

	function settingsForms() {
		if (cfg.formSelector) {
			try {
				var named = document.querySelector(cfg.formSelector);
				if (named) {
					return [named];
				}
			} catch (e) {}
		}
		return Array.prototype.slice.call(
			wrap.querySelectorAll('form[action*="options.php"], form[action*="admin-post.php"]')
		);
	}

	function ensureField(form, name) {
		var el = form.querySelector('input[name="' + name + '"]');
		if (el) {
			return el;
		}
		el = document.createElement('input');
		el.type = 'hidden';
		el.name = name;
		form.appendChild(el);
		return el;
	}

	function allowedId(id) {
		if (!id) {
			return false;
		}
		if (cfg.idPrefix && String(id).indexOf(cfg.idPrefix) !== 0) {
			return false;
		}
		return true;
	}

	function disclosureNodes() {
		return wrap.querySelectorAll(
			'details.cbs-admin-disclosure, details[class*="-disclosure-details"]'
		);
	}

	function collectOpen(form) {
		var open = [];
		disclosureNodes().forEach(function (el) {
			if (el.open && allowedId(el.id)) {
				open.push(el.id);
			}
		});
		settingsForms().forEach(function (target) {
			ensureField(target, cfg.fieldDisclosures || 'cbshub_open_disclosures').value =
				open.join(',');
		});
		try {
			if (cfg.storagePrefix) {
				localStorage.setItem(
					cfg.storagePrefix + '_disclosures',
					JSON.stringify(open)
				);
			}
		} catch (e) {}
		return open;
	}

	function setTab(key, form, opts) {
		key = allowedTab(key);
		if (!key) {
			return;
		}
		opts = opts || {};
		document.documentElement.setAttribute('data-cbs-tab', key);
		wrap.querySelectorAll('.cbs-admin-tab').forEach(function (panel) {
			panel.classList.toggle(
				'cbs-admin-tab-active',
				panel.getAttribute('data-cbs-tab-panel') === key
			);
		});
		wrap.querySelectorAll('.cbs-admin-nav [data-tab]').forEach(function (a) {
			a.classList.toggle('nav-tab-active', a.getAttribute('data-tab') === key);
		});
		settingsForms().forEach(function (target) {
			ensureField(target, cfg.fieldTab || 'cbshub_active_tab').value = key;
		});
		if (opts.syncUrl !== false) {
			try {
				if (window.history && typeof window.history.replaceState === 'function') {
					var url = new URL(window.location.href);
					url.searchParams.set('tab', key);
					url.searchParams.delete('settings-updated');
					window.history.replaceState({}, '', url.pathname + url.search + url.hash);
				}
			} catch (e3) {}
		}
	}

	function decorateNavHrefs() {
		wrap.querySelectorAll('.cbs-admin-nav [data-tab]').forEach(function (a) {
			var key = allowedTab(a.getAttribute('data-tab'));
			if (!key) {
				return;
			}
			try {
				var href = new URL(window.location.href);
				href.searchParams.set('tab', key);
				href.searchParams.delete('settings-updated');
				a.setAttribute('href', href.pathname + href.search + href.hash);
			} catch (eHref) {}
		});
	}

	var forms = settingsForms();
	var form = forms.length ? forms[0] : null;
	var current =
		document.documentElement.getAttribute('data-cbs-tab') ||
		cfg.defaultTab ||
		'';
	if (current) {
		forms.forEach(function (target) {
			ensureField(target, cfg.fieldTab || 'cbshub_active_tab').value = current;
		});
	}
	var urlHasTab = false;
	try {
		var bootTab = new URLSearchParams(window.location.search).get('tab');
		urlHasTab = !!(bootTab && allowedTab(bootTab));
	} catch (eBoot) {}
	decorateNavHrefs();
	if (current) {
		setTab(current, form, { syncUrl: urlHasTab });
	}

	var params = new URLSearchParams(window.location.search);
	// After Save, PHP already applied GET disclosures (absent = none open).
	// Do not reopen from a stale localStorage snapshot.
	var trustServer = params.has('settings-updated') || params.has('disclosures');
	if (!trustServer) {
		try {
			var storageKey = cfg.storagePrefix ? cfg.storagePrefix + '_disclosures' : '';
			var raw = storageKey ? localStorage.getItem(storageKey) : null;
			if (raw !== null) {
				var stored = JSON.parse(raw);
				if (Array.isArray(stored)) {
					var openSet = {};
					stored.forEach(function (id) {
						openSet[id] = true;
					});
					disclosureNodes().forEach(function (el) {
						if (!allowedId(el.id)) {
							return;
						}
						el.open = !!openSet[el.id];
					});
				}
			}
		} catch (e4) {}
	}
	collectOpen(form);

	forms.forEach(function (target) {
		target.addEventListener(
			'submit',
			function () {
				collectOpen(target);
				var tab = allowedTab(document.documentElement.getAttribute('data-cbs-tab') || '');
				if (tab) {
					ensureField(target, cfg.fieldTab || 'cbshub_active_tab').value = tab;
				}
			},
			true
		);
	});
	disclosureNodes().forEach(function (el) {
		el.addEventListener('toggle', function () {
			collectOpen(form);
		});
	});

	document.addEventListener(
		'click',
		function (e) {
			var a =
				e.target && e.target.closest
					? e.target.closest('.cbs-admin-nav [data-tab]')
					: null;
			if (!a || !wrap.contains(a)) {
				return;
			}
			if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
				return;
			}
			var key = a.getAttribute('data-tab');
			if (!allowedTab(key)) {
				return;
			}
			e.preventDefault();
			setTab(key, form);
		},
		true
	);
})();
