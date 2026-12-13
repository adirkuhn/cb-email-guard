/* CB Email Guard: live hint under email fields (typo suggestion or refusal). */
(function () {
	'use strict';
	var cfg = window.cbEmailGuard;
	if (!cfg || !window.fetch) { return; }
	var cache = {};
	var lang = document.documentElement.lang || '';

	function hintFor(input) {
		var hint = input._cbegHint;
		if (!hint) {
			hint = document.createElement('div');
			hint.className = 'cbeg-hint';
			hint.id = (input.id || 'cbeg') + '-cbeg';
			hint.setAttribute('aria-live', 'polite');
			var anchor = input.closest('.woocommerce-input-wrapper') || input;
			anchor.insertAdjacentElement('afterend', hint);
			input._cbegHint = hint;
			input.setAttribute('aria-describedby', ((input.getAttribute('aria-describedby') || '') + ' ' + hint.id).trim());
		}
		return hint;
	}

	function show(input, data) {
		var hint = hintFor(input);
		hint.textContent = '';
		hint.className = 'cbeg-hint' + (data.status === 'blocked' ? ' is-blocked' : data.status === 'typo' ? ' is-typo' : '');
		input.toggleAttribute('aria-invalid', data.status === 'blocked');
		if (!data.message) { return; }
		hint.appendChild(document.createTextNode(data.message + ' '));
		if (data.suggestion) {
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'cbeg-use';
			button.textContent = cfg.use + ' ' + data.suggestion;
			button.addEventListener('click', function () {
				input.value = data.suggestion;
				input.dispatchEvent(new Event('change', { bubbles: true }));
				input.focus();
			});
			hint.appendChild(button);
		}
	}

	function check(input, context) {
		var email = input.value.trim();
		if (email.indexOf('@') < 1 || email.indexOf('.', email.indexOf('@')) < 0) { show(input, { status: 'ok' }); return; }
		var key = context + '|' + email.toLowerCase();
		if (cache[key]) { show(input, cache[key]); return; }
		if (input._cbegAbort) { input._cbegAbort.abort(); }
		var abort = input._cbegAbort = new AbortController();
		fetch(cfg.url, {
			method: 'POST',
			credentials: 'same-origin',
			signal: abort.signal,
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify({ email: email, context: context, lang: lang })
		}).then(function (r) { return r.ok ? r.json() : null; }).then(function (data) {
			if (data && typeof data.status === 'string') { cache[key] = data; show(input, data); }
		}).catch(function () {});
	}

	function bind(selector, context) {
		var input = document.querySelector(selector);
		if (!input || input._cbegBound) { return; }
		input._cbegBound = true;
		input.addEventListener('change', function () { check(input, context); });
		input.addEventListener('blur', function () { check(input, context); });
		if (input.value) { check(input, context); }
	}

	function bindAll() {
		Object.keys(cfg.fields).forEach(function (context) { bind(cfg.fields[context], context); });
	}
	bindAll();
	// The checkout re-renders parts of the form; bind again when it does.
	if (window.jQuery) { window.jQuery(document.body).on('updated_checkout init_checkout', bindAll); }
})();
