/* global wc_enhanced_select_params */
(function ($) {
	'use strict';

	var DROPDOWN_CLASS = 'cbs-admin-select-dropdown';
	var CONTAINER_CLASS = 'cbs-admin-select-container';
	var ALREADY_SELECTED_CLASS = 'cbs-admin-select-already-selected';

	function escapeHtml(value) {
		return String(value == null ? '' : value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function wcSelectLanguage() {
		if (typeof wc_enhanced_select_params === 'undefined') {
			return {};
		}
		var p = wc_enhanced_select_params;
		return {
			language: {
				errorLoading: function () {
					return p.i18n_searching;
				},
				inputTooShort: function (args) {
					var remaining = args.minimum - args.input.length;
					if (remaining === 1) {
						return p.i18n_input_too_short_1;
					}
					return p.i18n_input_too_short_n.replace('%qty%', remaining);
				},
				loadingMore: function () {
					return p.i18n_load_more;
				},
				noResults: function () {
					return p.i18n_no_matches;
				},
				searching: function () {
					return p.i18n_searching;
				}
			}
		};
	}

	function selectPlugin() {
		if ($.fn.selectWoo) {
			return $.fn.selectWoo;
		}
		if ($.fn.select2) {
			return $.fn.select2;
		}
		return null;
	}

	function initOn($el, opts) {
		if (!$el || !$el.length) {
			return;
		}
		if ($.fn.selectWoo) {
			$el.selectWoo(opts);
			$el.addClass('enhanced');
			return;
		}
		if ($.fn.select2) {
			$el.select2(opts);
			$el.addClass('enhanced');
		}
	}

	/**
	 * Grey highlight for options already chosen in a multi-select (dropdown is on body).
	 *
	 * @param {jQuery} $select Enhanced select.
	 * @param {string} dropdownClass Dropdown class passed to Select2.
	 */
	function markAlreadySelected($select, dropdownClass) {
		if (!$select || !$select.length || !$select.data('select2')) {
			return;
		}
		var selected = $select.val() || [];
		if (!Array.isArray(selected)) {
			selected = [selected];
		}
		var selectedStr = selected.map(String);
		var dc = dropdownClass || DROPDOWN_CLASS;
		window.setTimeout(function () {
			var $dropdown = $('.' + dc + '.select2-dropdown:visible').last();
			if (!$dropdown.length) {
				return;
			}
			$dropdown.find('.select2-results__option').each(function () {
				var $li = $(this);
				var data = $li.data('data');
				if (!data || typeof data.id === 'undefined') {
					return;
				}
				if (selectedStr.indexOf(String(data.id)) !== -1) {
					$li.addClass(ALREADY_SELECTED_CLASS);
				} else {
					$li.removeClass(ALREADY_SELECTED_CLASS);
				}
			});
		}, 0);
	}

	/**
	 * Static multi (and multi+tags) on select.cbs-admin-select.
	 *
	 * data-placeholder, data-tags="1", data-dropdown_class, data-mark-selected="1"
	 */
	function enhance(root) {
		if (!$.fn.selectWoo && !$.fn.select2) {
			return;
		}
		var $scope = root ? $(root) : $(document);
		$scope.find('select.cbs-admin-select').filter(':not(.enhanced)').each(function () {
			var $el = $(this);
			var dropdownClass = $el.data('dropdown_class') || DROPDOWN_CLASS;
			var opts = {
				width: '100%',
				placeholder: $el.data('placeholder') || '',
				closeOnSelect: false,
				dropdownCssClass: dropdownClass,
				containerCssClass: CONTAINER_CLASS
			};
			if ($el.attr('data-tags') === '1' || $el.data('tags') === 1 || $el.data('tags') === '1') {
				opts.tags = true;
				opts.tokenSeparators = [','];
			}
			initOn($el, $.extend(opts, wcSelectLanguage()));

			bindMarkSelected($el, dropdownClass);
		});
	}

	function bindMarkSelected($el, dropdownClass) {
		if ($el.attr('data-mark-selected') !== '1' && $el.data('mark-selected') !== 1 && $el.data('mark-selected') !== '1') {
			return;
		}
		var dc = dropdownClass || $el.data('dropdown_class') || DROPDOWN_CLASS;
		$el.off('select2:open.cbscspmark select2:select.cbscspmark select2:unselect.cbscspmark');
		$el.on('select2:open.cbscspmark select2:select.cbscspmark select2:unselect.cbscspmark', function () {
			markAlreadySelected($el, dc);
		});
	}

	/**
	 * Enhance one select.cbs-admin-select (after dynamic DOM rebuild).
	 */
	function enhanceElement($el, extraOpts) {
		var fn = selectPlugin();
		if (!fn || !$el || !$el.length || $el.hasClass('enhanced')) {
			return;
		}
		var dropdownClass =
			(extraOpts && extraOpts.dropdownCssClass) || $el.data('dropdown_class') || DROPDOWN_CLASS;
		var opts = $.extend(
			{
				width: '100%',
				placeholder: $el.data('placeholder') || '',
				closeOnSelect: false,
				dropdownCssClass: dropdownClass,
				containerCssClass: CONTAINER_CLASS
			},
			extraOpts || {}
		);
		if ($el.attr('data-tags') === '1' || $el.data('tags') === 1 || $el.data('tags') === '1') {
			opts.tags = true;
			opts.tokenSeparators = [','];
		}
		initOn($el, $.extend(opts, wcSelectLanguage()));
		bindMarkSelected($el, dropdownClass);
	}

	window.cbsAdminSelects = {
		DROPDOWN_CLASS: DROPDOWN_CLASS,
		CONTAINER_CLASS: CONTAINER_CLASS,
		ALREADY_SELECTED_CLASS: ALREADY_SELECTED_CLASS,
		escapeHtml: escapeHtml,
		wcSelectLanguage: wcSelectLanguage,
		selectPlugin: selectPlugin,
		initOn: initOn,
		markAlreadySelected: markAlreadySelected,
		bindMarkSelected: bindMarkSelected,
		enhanceElement: enhanceElement,
		enhance: enhance
	};
})(jQuery);