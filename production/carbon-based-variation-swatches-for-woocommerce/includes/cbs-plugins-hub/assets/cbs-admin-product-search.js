/* global wc_enhanced_select_params, cbsAdminSelects */
(function ($) {
	'use strict';

	var selects = window.cbsAdminSelects || {};
	var escapeHtml = selects.escapeHtml || function (v) {
		return String(v == null ? '' : v);
	};
	var wcSelectLanguage = selects.wcSelectLanguage || function () {
		return {};
	};
	var initOn = selects.initOn || function ($el, opts) {
		if ($.fn.selectWoo) {
			$el.selectWoo(opts).addClass('enhanced');
		}
	};
	var dropdownDefault = selects.DROPDOWN_CLASS || 'cbs-admin-select-dropdown';

	/**
	 * Title-only product search: multi Select2 on select.cbs-admin-product-search.
	 *
	 * data-action, data-security, data-minimum_input_length, data-exclude, data-dropdown_class.
	 */
	function enhance(root) {
		if (typeof wc_enhanced_select_params === 'undefined' || (!$.fn.selectWoo && !$.fn.select2)) {
			return;
		}
		var $scope = root ? $(root) : $(document);
		$scope.find('select.cbs-admin-product-search').filter(':not(.enhanced)').each(function () {
			var $el = $(this);
			var minLen = parseInt(String($el.data('minimum_input_length') || '2'), 10);
			if (Number.isNaN(minLen) || minLen < 1) {
				minLen = 2;
			}
			var dropdownClass = $el.data('dropdown_class') || dropdownDefault;

			var select2Args = $.extend(
				{
					placeholder: $el.data('placeholder') || '',
					minimumInputLength: minLen,
					width: '100%',
					closeOnSelect: false,
					dropdownCssClass: dropdownClass,
					containerCssClass: selects.CONTAINER_CLASS || 'cbs-admin-select-container',
					escapeMarkup: function (markup) {
						return escapeHtml(markup);
					},
					ajax: {
						url: wc_enhanced_select_params.ajax_url,
						dataType: 'json',
						delay: 250,
						data: function (params) {
							return {
								term: params.term,
								action: $el.data('action'),
								security: $el.data('security'),
								exclude: $el.data('exclude')
							};
						},
						processResults: function (data) {
							var terms = [];
							if (data) {
								$.each(data, function (id, text) {
									terms.push({ id: id, text: text });
								});
							}
							return { results: terms };
						},
						cache: true
					}
				},
				wcSelectLanguage()
			);

			initOn($el, select2Args);
		});
	}

	window.cbshubAdminProductSearch = {
		enhance: enhance
	};
})(jQuery);