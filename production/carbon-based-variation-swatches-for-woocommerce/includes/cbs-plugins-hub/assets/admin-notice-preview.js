(function () {
	var data = window.cbshubNoticePreview;
	if (!data || !data.noticeClass || !data.message) {
		return;
	}
	var band = document.querySelector('.cbs-admin-wrap .cbs-admin-plugin-notices');
	if (!band) {
		return;
	}
	var el = document.createElement('div');
	el.className = data.noticeClass;
	var p = document.createElement('p');
	p.textContent = data.message;
	el.appendChild(p);
	band.insertBefore(el, band.firstChild);
})();
