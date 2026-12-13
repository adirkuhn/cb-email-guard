/* CB Email Guard admin: live address tester. */
(function () {
	'use strict';
	var cfg = window.cbEmailGuardAdmin;
	var input = document.getElementById('cbeg-test-email');
	var context = document.getElementById('cbeg-test-context');
	var out = document.getElementById('cbeg-test-result');
	if (!cfg || !input || !out) { return; }
	var timer, abort;

	function el(tag, cls, text) {
		var node = document.createElement(tag);
		if (cls) { node.className = cls; }
		if (text) { node.textContent = text; }
		return node;
	}

	function render(data) {
		out.textContent = '';
		var head = el('div', 'cbeg-result-head');
		head.appendChild(el('span', 'cbeg-badge cbeg-badge-' + data.status, cfg.labels[data.status] || data.status));
		if (data.reason && cfg.reasons[data.reason]) { head.appendChild(el('span', 'cbeg-reason', cfg.reasons[data.reason])); }
		if (data.rule) { head.appendChild(el('span', 'cbeg-reason', cfg.labels.rule + ' ')).appendChild(el('code', '', data.rule)); }
		out.appendChild(head);
		if (data.message) { out.appendChild(el('p', 'cbeg-preview', cfg.labels.customer + ' ' + data.message)); }
		if (!data.active) { out.appendChild(el('p', 'cbeg-hint', cfg.labels.inactive)); }
	}

	function run() {
		var email = input.value.trim();
		if (!email) { out.textContent = ''; return; }
		if (abort) { abort.abort(); }
		abort = new AbortController();
		fetch(cfg.url, {
			method: 'POST',
			credentials: 'same-origin',
			signal: abort.signal,
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify({ email: email, context: context.value, explain: true })
		}).then(function (r) { return r.json(); }).then(render).catch(function () {});
	}

	input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 250); });
	context.addEventListener('change', run);
})();
