/* CSA Projects: batch import from citizenscience.eu */
(function () {
	'use strict';
	var cfg = window.csapImport;
	var btn = document.getElementById('csap-import-start');
	if (!cfg || !btn) { return; }
	var log = document.getElementById('csap-import-log');
	var prog = document.getElementById('csap-import-progress');
	var bar = prog.querySelector('progress');
	var label = prog.querySelector('span');

	document.querySelectorAll('[data-csap-select]').forEach(function (b) {
		b.addEventListener('click', function () {
			var on = b.getAttribute('data-csap-select') === 'all';
			document.querySelectorAll('.csap-import-id:not(:disabled)').forEach(function (c) { c.checked = on; });
		});
	});

	function fmt(s, a) { var i = 0; return s.replace(/%(\d)\$s/g, function (m, n) { return a[n - 1]; }); }

	btn.addEventListener('click', function () {
		var ids = Array.prototype.map.call(document.querySelectorAll('.csap-import-id:checked:not(:disabled)'), function (c) { return c.value; });
		if (!ids.length) { window.alert(cfg.i18n.none); return; }
		btn.disabled = true;
		prog.hidden = false;
		var total = ids.length, done = 0, created = 0, skipped = 0, failed = 0, size = 5;

		function next() {
			if (!ids.length) {
				label.textContent = fmt(cfg.i18n.done, [created, skipped, failed]);
				var li = document.createElement('li');
				var a = document.createElement('a');
				a.href = cfg.list; a.textContent = cfg.i18n.view;
				li.appendChild(a); log.appendChild(li);
				btn.disabled = false;
				return;
			}
			var batch = ids.splice(0, size);
			var body = new URLSearchParams();
			body.append('action', 'csap_import_batch');
			body.append('nonce', cfg.nonce);
			body.append('images', document.getElementById('csap-import-images').checked ? '1' : '');
			body.append('textpending', document.getElementById('csap-import-textpending').checked ? '1' : '');
			batch.forEach(function (id) { body.append('ids[]', id); });
			label.textContent = cfg.i18n.working;
			fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success) { throw new Error('batch'); }
					res.data.forEach(function (item) {
						var li = document.createElement('li');
						li.textContent = item.result + ': ' + (item.name || item.id) + (item.status ? ' (' + item.status + ')' : '') + (item.message ? ' : ' + item.message : '');
						if (item.edit) {
							var a = document.createElement('a'); a.href = item.edit; a.textContent = ' ✎'; li.appendChild(a);
							var box = document.querySelector('.csap-import-id[value="' + item.id + '"]');
							if (box) { box.checked = false; box.disabled = true; }
						}
						log.appendChild(li);
						if (item.result === 'created') { created++; } else if (item.result === 'skipped') { skipped++; } else { failed++; }
					});
					done += batch.length;
					bar.value = Math.round(done / total * 100);
					next();
				})
				.catch(function () {
					var li = document.createElement('li'); li.textContent = cfg.i18n.error; log.appendChild(li);
					btn.disabled = false;
				});
		}
		next();
	});
})();
