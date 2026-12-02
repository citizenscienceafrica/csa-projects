/* CSA Projects: small enhancements. Everything works without this file. */
(function () {
	'use strict';

	// Remember the chosen language across directory pages.
	var KEY = 'csap_lang';
	function store(v) { try { window.localStorage.setItem(KEY, v); } catch (e) {} }
	function read() { try { return window.localStorage.getItem(KEY); } catch (e) { return null; } }

	document.addEventListener('click', function (ev) {
		var a = ev.target.closest && ev.target.closest('[data-csap-lang]');
		if (a) { store(a.getAttribute('data-csap-lang')); }
	});

	var current = document.querySelector('.csap-lang .is-current');
	if (current) {
		var url = new URL(window.location.href);
		var stored = read();
		if (url.searchParams.has('csap_lang')) {
			store(url.searchParams.get('csap_lang'));
		} else if (stored && stored !== current.getAttribute('lang') && /^(en|fr|sw|rn)$/.test(stored) && !document.querySelector('.csap-form .has-error')) {
			url.searchParams.set('csap_lang', stored);
			window.location.replace(url.toString());
			return;
		}
	}

	// Filters apply as soon as a choice changes.
	document.querySelectorAll('[data-csap-autosubmit]').forEach(function (el) {
		el.addEventListener('change', function () {
			var f = el.form;
			if (!f) { return; }
			var pg = f.querySelector('[name="pg"]');
			if (pg) { pg.remove(); }
			f.submit();
		});
	});

	// Type-to-filter for long checkbox lists (countries).
	document.querySelectorAll('[data-csap-filter]').forEach(function (input) {
		var box = document.getElementById(input.getAttribute('data-csap-filter'));
		if (!box) { return; }
		input.addEventListener('input', function () {
			var q = input.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
			box.querySelectorAll('.csap-option').forEach(function (opt) {
				var t = opt.textContent.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
				var checked = opt.querySelector('input').checked;
				opt.hidden = q !== '' && t.indexOf(q) === -1 && !checked;
			});
		});
	});

	// Move focus to the error summary after a failed submission.
	var errors = document.getElementById('csap-errors');
	if (errors) { errors.focus(); }
})();
