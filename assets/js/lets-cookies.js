/*!
 * Lets Cookies — banner e consentimento (LGPD).
 * Sem dependências. Nada de terceiros é carregado antes da escolha do visitante.
 */
(function (window, document) {
	'use strict';

	var cfg = window.LetsCookiesConfig;
	if (!cfg) {
		return;
	}

	var CATS = ['functional', 'analytics', 'embedded', 'marketing'];
	var T = cfg.texts || {};
	var U = cfg.ui || { close: 'Fechar', view_cookies: 'Ver cookies', col_cookie: 'Cookie', col_provider: 'Provedor', col_purpose: 'Finalidade', col_duration: 'Prazo' };
	U.embed_allowed = U.embed_allowed || 'Autorizados individualmente: %s.';
	U.embed_clear = U.embed_clear || 'Remover autorizações individuais';
	var enabled = cfg.categories
		.filter(function (c) { return !c.required; })
		.map(function (c) { return c.key; });

	var state = null;       // Escolha válida atual (ou null).
	var bannerEl = null;
	var prefsEl = null;
	var floatEl = null;
	var lastFocus = null;

	/* ---------- Estado e cookie ---------- */

	function uuid() {
		if (window.crypto && window.crypto.randomUUID) {
			return window.crypto.randomUUID();
		}
		var b = new Uint8Array(16);
		window.crypto.getRandomValues(b);
		b[6] = (b[6] & 0x0f) | 0x40;
		b[8] = (b[8] & 0x3f) | 0x80;
		var h = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
		return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
	}

	function readState() {
		var m = document.cookie.match(new RegExp('(?:^|; )' + cfg.cookieName + '=([^;]*)'));
		if (!m) {
			return null;
		}
		try {
			var s = JSON.parse(decodeURIComponent(m[1]));
			// Política nova = pedir consentimento de novo.
			if (!s || s.v !== cfg.version || !s.c || !s.id) {
				return null;
			}
			return s;
		} catch (e) {
			return null;
		}
	}

	/*
	 * Pré-visualização (link "Ver como visitante" do painel): mostra o aviso como
	 * para quem nunca escolheu, sem gravar a escolha nem criar registro.
	 */
	var PREVIEW = /[?&]lets-cookies-preview=1(&|$)/.test(window.location.search);

	function writeState(s) {
		if (PREVIEW) {
			return;
		}
		var value = encodeURIComponent(JSON.stringify(s));
		var secure = window.location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = cfg.cookieName + '=' + value + '; Max-Age=' + (cfg.cookieDays * 86400) + '; Path=/; SameSite=Lax' + secure;
	}

	function granted(cat) {
		return !!(state && state.c && state.c[cat] === true);
	}

	/* Escolha geral feita (g: 0 = só autorizou um conteúdo específico). */
	function hasChoice() {
		return !!(state && state.g !== 0);
	}

	/* Provedor de conteúdo incorporado autorizado individualmente. */
	function providerAllowed(svc) {
		return !!(state && state.p && svc && state.p.indexOf(svc) !== -1);
	}

	/* ---------- Ativação do que foi autorizado ---------- */

	function activateScripts() {
		var nodes = document.querySelectorAll('script[type="text/plain"][data-lets-category]');
		Array.prototype.forEach.call(nodes, function (old) {
			var cat = old.getAttribute('data-lets-category');
			if (!granted(cat) || old.getAttribute('data-lets-done')) {
				return;
			}
			old.setAttribute('data-lets-done', '1');
			var s = document.createElement('script');
			Array.prototype.forEach.call(old.attributes, function (a) {
				if (a.name !== 'type' && a.name.indexOf('data-lets-') !== 0) {
					s.setAttribute(a.name, a.value);
				}
			});
			if (old.getAttribute('data-lets-type')) {
				s.type = old.getAttribute('data-lets-type');
			}
			var src = old.getAttribute('data-lets-src');
			if (src) {
				/* Sem async/defer no original, mantém a ordem entre os scripts liberados. */
				s.async = old.hasAttribute('async');
				s.src = src;
			} else {
				s.text = old.text;
			}
			old.parentNode.insertBefore(s, old.nextSibling);
		});
		/* Pixels em imagem. */
		Array.prototype.forEach.call(document.querySelectorAll('img[data-lets-category][data-lets-src]'), function (img) {
			if (granted(img.getAttribute('data-lets-category'))) {
				img.src = img.getAttribute('data-lets-src');
				img.removeAttribute('data-lets-src');
			}
		});
	}

	function updateConsentMode() {
		var g = function (b) { return b ? 'granted' : 'denied'; };
		if (typeof window.gtag === 'function') {
			window.gtag('consent', 'update', {
				analytics_storage: g(granted('analytics')),
				ad_storage: g(granted('marketing')),
				ad_user_data: g(granted('marketing')),
				ad_personalization: g(granted('marketing')),
				functionality_storage: g(granted('functional') || granted('embedded'))
			});
		}
		/* Evento para gatilhos do Tag Manager. */
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push({ event: 'lets_cookies_consent', lets_cookies: { functional: granted('functional'), analytics: granted('analytics'), embedded: granted('embedded'), marketing: granted('marketing') } });
	}

	/* O Clarity só existe depois que o script é ativado, por isso vem depois. */
	function updateClarity() {
		var g = function (b) { return b ? 'granted' : 'denied'; };
		if (typeof window.clarity === 'function') {
			window.clarity('consentv2', {
				analytics_Storage: g(granted('analytics')),
				ad_Storage: g(granted('marketing'))
			});
		}
	}

	function loadEmbed(box) {
		var tpl = box.querySelector('template');
		if (!tpl) {
			return;
		}
		var frame = tpl.content ? tpl.content.querySelector('iframe') : null;
		if (!frame) {
			return;
		}
		var src = frame.getAttribute('data-lets-src') || '';
		if (!/^(https?:)?\/\//i.test(src)) {
			return; // Só endereços da web: nada de javascript: ou data:.
		}
		frame = frame.cloneNode(true);
		frame.src = src;
		frame.removeAttribute('data-lets-src');
		box.innerHTML = '';
		box.appendChild(frame);
		box.classList.add('is-loaded');
		box.classList.remove('is-pending');
	}

	function loadPendingEmbeds() {
		Array.prototype.forEach.call(document.querySelectorAll('.lets-ck-embed:not(.is-loaded)'), function (box) {
			if (providerAllowed(box.getAttribute('data-lets-service'))) {
				loadEmbed(box);
			} else if (granted('embedded') && (!cfg.clickToLoad || box.classList.contains('is-pending'))) {
				// Com "carregar só no clique", só abre o conteúdo que o visitante clicou antes de autorizar.
				loadEmbed(box);
			}
		});
	}

	/* Cookies próprios que as ferramentas conhecidas gravam neste domínio. */
	var KNOWN = {
		analytics: [/^_ga($|_)/, /^_gid$/, /^_gat/, /^_clck$/, /^_clsk$/, /^_hj/],
		marketing: [/^_gcl_/, /^_fb[pc]$/, /^__trf\.src$/, /^rdtrk$/, /^_ttp$/, /^_tt_enable_cookie$/, /^ttcsid/, /^_uet[a-z]+$/, /^li_fat_id$/]
	};

	/* Nomes listados no painel para a categoria; <ID> e * valem por qualquer trecho. */
	function listedCookies(cat) {
		var out = [];
		cfg.categories.forEach(function (c) {
			if (c.key !== cat) {
				return;
			}
			(c.cookies || []).forEach(function (ck) {
				var parts = String(ck.name || '').trim().split(/<[^>]*>|\*/);
				if (parts.join('').length < 3) {
					return; // Nome curto ou genérico demais para apagar com segurança.
				}
				out.push(new RegExp('^' + parts.map(function (p) { return p.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('.*') + '$'));
			});
		});
		return out;
	}

	/*
	 * Apaga os cookies próprios das categorias não autorizadas (os de terceiros
	 * não são acessíveis). Não toca no que também é necessário ou autorizado.
	 */
	function clearDeniedCookies() {
		var hit = function (list, name) { return list.some(function (re) { return re.test(name); }); };
		var keep = listedCookies('necessary');
		var drop = [];
		CATS.forEach(function (cat) {
			if (granted(cat)) {
				keep = keep.concat(listedCookies(cat));
			} else {
				drop = drop.concat(KNOWN[cat] || [], listedCookies(cat));
			}
		});
		var labels = window.location.hostname.split('.');
		var domains = [''];
		labels.forEach(function (x, i) { domains.push('; Domain=' + labels.slice(i).join('.')); });
		document.cookie.split('; ').forEach(function (c) {
			var name = c.split('=')[0];
			if (name && name !== cfg.cookieName && hit(drop, name) && !hit(keep, name)) {
				domains.forEach(function (d) { document.cookie = name + '=; Max-Age=0; Path=/' + d; });
			}
		});
	}

	/* ---------- Registro ---------- */

	/*
	 * O registro comprova o consentimento (Guia ANPD, pág. 19). Até o servidor
	 * confirmar, a escolha fica marcada como pendente (l: 0) e é reenviada na
	 * próxima página, para nenhuma escolha ficar sem registro por falha de rede.
	 */
	function log(action, source, provider) {
		if (PREVIEW || !cfg.restUrl || !window.fetch) {
			return;
		}
		var choices = {};
		CATS.forEach(function (c) { choices[c] = granted(c); });
		state.a = action;
		state.s = source;
		state.r = provider || '';
		state.l = 0;
		writeState(state);
		var current = state;
		try {
			window.fetch(cfg.restUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'omit',
				keepalive: true,
				body: JSON.stringify({
					consent_id: state.id,
					version: cfg.version,
					notice: cfg.notice,
					action: action,
					source: source,
					provider: provider || '',
					choices: choices
				})
			}).then(function (res) {
				// 2xx: registrado. 400: corpo recusado, não adianta reenviar.
				// 429 ou erro de servidor: fica pendente para a próxima página.
				if (current !== state) {
					return;
				}
				if (res && (res.ok || res.status === 400)) {
					state.l = 1;
					writeState(state);
				}
			}).catch(function () {});
		} catch (e) { /* o registro nunca bloqueia a navegação */ }
	}

	/* ---------- Salvar escolha ---------- */

	function save(choices, action, source) {
		var prev = state;
		var hadChoice = hasChoice();
		var prevProviders = prev && prev.p ? prev.p : [];
		var providers = action === 'reject_all' ? [] : prevProviders;
		var revoked = !!(prev && (CATS.some(function (c) { return prev.c[c] && !choices[c]; }) || providers.length < prevProviders.length));
		state = {
			v: cfg.version,
			id: prev && prev.id ? prev.id : uuid(),
			c: choices,
			p: providers,
			g: 1,
			k: 1, // Conferir os cookies de novo na próxima página.
			t: Date.now()
		};
		writeState(state);
		// Depois da primeira escolha: personalizar vira "alterou"; tirar o que estava autorizado e
		// ficar sem nada vira "revogou". Aceitar/Rejeitar todos mantêm o nome do botão clicado.
		var nothing = !CATS.some(function (c) { return choices[c]; }) && !providers.length;
		if (hadChoice && revoked && nothing) {
			action = 'revoke';
		} else if (hadChoice && action === 'custom') {
			action = 'update';
		}
		log(action, source);
		closePrefs();
		hideBanner();
		showFloating();
		updateConsentMode();
		activateScripts();
		updateClarity();
		loadPendingEmbeds();
		clearDeniedCookies();
		document.dispatchEvent(new CustomEvent('lets_cookies_consent', { detail: { choices: choices, action: action } }));
		// Scripts já executados não podem ser desligados: recarregar garante que parem.
		if (revoked) {
			window.setTimeout(function () { window.location.reload(); }, 300);
		}
	}

	function all(value) {
		var c = {};
		CATS.forEach(function (k) { c[k] = value && enabled.indexOf(k) !== -1; });
		return c;
	}

	/* ---------- Interface ---------- */

	function el(tag, attrs, text) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'className') {
				node.className = attrs[k];
			} else {
				node.setAttribute(k, attrs[k]);
			}
		});
		if (text) {
			node.textContent = text;
		}
		return node;
	}

	function buttons(onCustomize) {
		var row = el('div', { className: 'lets-ck-actions' });
		var reject = el('button', { type: 'button', className: 'lets-ck-btn', 'data-lets-action': 'reject' }, T.reject_all);
		var custom = el('button', { type: 'button', className: 'lets-ck-btn', 'data-lets-action': 'customize' }, onCustomize ? T.customize : T.save);
		var accept = el('button', { type: 'button', className: 'lets-ck-btn', 'data-lets-action': 'accept' }, T.accept_all);
		var source = onCustomize ? 'banner' : 'panel';
		reject.addEventListener('click', function () { save(all(false), 'reject_all', source); });
		accept.addEventListener('click', function () { save(all(true), 'accept_all', source); });
		custom.addEventListener('click', onCustomize || saveFromPrefs);
		row.appendChild(reject);
		row.appendChild(custom);
		row.appendChild(accept);
		return row;
	}

	function links() {
		var p = el('p', { className: 'lets-ck-links' });
		if (cfg.policyUrl) {
			p.appendChild(el('a', { href: cfg.policyUrl }, T.policy_link));
		}
		// Link para exercer direitos já no 1º nível (Guia ANPD, pág. 31).
		// Sem canal próprio configurado, aponta para a Política.
		var rights = cfg.rightsUrl || cfg.policyUrl;
		if (rights) {
			if (p.childNodes.length) {
				p.appendChild(document.createTextNode(' · '));
			}
			p.appendChild(el('a', { href: rights }, T.rights_link));
		}
		return p;
	}

	// Como bloquear pelo navegador (Guia ANPD, pág. 32).
	function browserHelp() {
		var wrap = el('div', { className: 'lets-ck-browser' });
		wrap.appendChild(el('p', {}, T.browser_info));
		var list = (cfg.browserLinks || []).filter(function (b) { return /^https:\/\//.test(b.url); });
		if (list.length) {
			var ul = el('ul', { className: 'lets-ck-browser-links' });
			list.forEach(function (b) {
				var li = el('li');
				li.appendChild(el('a', { href: b.url, target: '_blank', rel: 'noopener noreferrer' }, b.name));
				ul.appendChild(li);
			});
			wrap.appendChild(ul);
		}
		return wrap;
	}

	function showBanner() {
		if (bannerEl) {
			bannerEl.hidden = false;
			return;
		}
		bannerEl = el('div', { className: 'lets-ck-banner lets-ck-pos-' + cfg.position, role: 'region', 'aria-labelledby': 'lets-ck-banner-title', 'aria-describedby': 'lets-ck-banner-text' });
		bannerEl.appendChild(el('p', { className: 'lets-ck-title', id: 'lets-ck-banner-title' }, T.title));
		bannerEl.appendChild(el('p', { className: 'lets-ck-text', id: 'lets-ck-banner-text' }, T.message));
		bannerEl.appendChild(links());
		bannerEl.appendChild(buttons(function () { openPrefs(); }));
		// No início da página: quem navega pelo teclado ou por leitor de tela
		// encontra o aviso antes do conteúdo, e não só depois do rodapé.
		document.body.insertBefore(bannerEl, document.body.firstChild);
	}

	function hideBanner() {
		if (bannerEl) {
			bannerEl.hidden = true;
		}
	}

	function buildPrefs() {
		var overlay = el('div', { className: 'lets-ck-overlay' });
		var dialog = el('div', { className: 'lets-ck-prefs', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'lets-ck-prefs-title' });
		var close = el('button', { type: 'button', className: 'lets-ck-close', 'aria-label': U.close }, '×');
		close.addEventListener('click', closePrefs);
		dialog.appendChild(close);
		dialog.appendChild(el('h2', { id: 'lets-ck-prefs-title', className: 'lets-ck-title' }, T.prefs_title));
		dialog.appendChild(el('p', { className: 'lets-ck-text' }, T.prefs_intro));

		cfg.categories.forEach(function (cat) {
			var box = el('div', { className: 'lets-ck-cat' });
			var head = el('div', { className: 'lets-ck-cat-head' });
			var id = 'lets-ck-cat-' + cat.key;
			if (cat.required) {
				head.appendChild(el('span', { className: 'lets-ck-cat-name' }, cat.label));
				head.appendChild(el('span', { className: 'lets-ck-always' }, T.always_active));
			} else {
				var label = el('label', { 'for': id, className: 'lets-ck-cat-name' }, cat.label);
				var input = el('input', { type: 'checkbox', id: id, role: 'switch', 'data-lets-cat': cat.key, className: 'lets-ck-switch', 'aria-describedby': id + '-desc' });
				head.appendChild(label);
				head.appendChild(input);
			}
			box.appendChild(head);
			box.appendChild(el('p', { className: 'lets-ck-cat-desc', id: 'lets-ck-cat-' + cat.key + '-desc' }, cat.description));
			if (cat.tools && cat.tools.length) {
				box.appendChild(el('p', { className: 'lets-ck-cat-tools' }, (U.tools || 'Ferramentas: %s.').replace('%s', cat.tools.join(', '))));
			}
			if (cat.cookies && cat.cookies.length) {
				var det = el('details', { className: 'lets-ck-cookies' });
				det.appendChild(el('summary', {}, U.view_cookies + ' (' + cat.cookies.length + ')'));
				var table = el('table');
				var thead = el('tr');
				[U.col_cookie, U.col_provider, U.col_purpose, U.col_duration].forEach(function (h) { thead.appendChild(el('th', { scope: 'col' }, h)); });
				table.appendChild(thead);
				cat.cookies.forEach(function (ck) {
					var tr = el('tr');
					[ck.name, ck.provider, ck.purpose, ck.duration].forEach(function (v) { tr.appendChild(el('td', {}, v)); });
					table.appendChild(tr);
				});
				det.appendChild(table);
				box.appendChild(det);
			}
			dialog.appendChild(box);
		});

		dialog.appendChild(el('div', { className: 'lets-ck-individual' }));
		dialog.appendChild(browserHelp());
		dialog.appendChild(links());
		dialog.appendChild(el('p', { className: 'lets-ck-receipt', 'aria-live': 'polite' }));
		dialog.appendChild(buttons(null));
		overlay.appendChild(dialog);

		overlay.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				closePrefs();
			} else if (e.key === 'Tab') {
				trapFocus(e, dialog);
			}
		});
		return overlay;
	}

	function trapFocus(e, root) {
		var f = root.querySelectorAll('button, [href], input, summary');
		if (!f.length) {
			return;
		}
		var first = f[0];
		var last = f[f.length - 1];
		if (e.shiftKey && document.activeElement === first) {
			e.preventDefault();
			last.focus();
		} else if (!e.shiftKey && document.activeElement === last) {
			e.preventDefault();
			first.focus();
		}
	}

	function openPrefs(focusCat) {
		lastFocus = document.activeElement;
		if (!prefsEl) {
			prefsEl = buildPrefs();
			document.body.appendChild(prefsEl);
		}
		// Seletores sempre refletem a escolha atual; sem escolha, tudo desligado.
		Array.prototype.forEach.call(prefsEl.querySelectorAll('input[data-lets-cat]'), function (i) {
			i.checked = granted(i.getAttribute('data-lets-cat'));
		});
		showReceipt();
		showIndividual();
		prefsEl.hidden = false;
		document.documentElement.classList.add('lets-ck-open');
		var target = focusCat ? prefsEl.querySelector('input[data-lets-cat="' + focusCat + '"]') : null;
		(target || prefsEl.querySelector('.lets-ck-close')).focus();
	}

	// Código e data da escolha atual, para o visitante pedir comprovação
	// ou exercer direitos (LGPD, arts. 8º e 18).
	function showReceipt() {
		var box = prefsEl && prefsEl.querySelector('.lets-ck-receipt');
		if (!box) {
			return;
		}
		box.textContent = '';
		if (!state || !state.id || !U.your_code) {
			box.hidden = true;
			return;
		}
		var text = U.your_code.replace('%s', state.id);
		if (state.t && U.choice_date) {
			try {
				text += ' ' + U.choice_date.replace('%s', new Date(state.t).toLocaleString(document.documentElement.lang || undefined));
			} catch (e) { /* data fica de fora */ }
		}
		box.textContent = text;
		box.hidden = false;
	}

	function closePrefs() {
		if (!prefsEl || prefsEl.hidden) {
			return;
		}
		prefsEl.hidden = true;
		document.documentElement.classList.remove('lets-ck-open');
		if (lastFocus && lastFocus.focus) {
			lastFocus.focus();
		}
	}

	function saveFromPrefs() {
		var c = all(false);
		Array.prototype.forEach.call(prefsEl.querySelectorAll('input[data-lets-cat]'), function (i) {
			c[i.getAttribute('data-lets-cat')] = i.checked;
		});
		save(c, 'custom', 'panel');
	}

	/*
	 * Autorização de um conteúdo específico: libera só aquele provedor, sem
	 * mexer nas categorias. Sem escolha geral ainda, o aviso continua na tela.
	 */
	function allowProvider(svc) {
		if (!svc || !/^[a-z0-9_-]{1,40}$/.test(svc)) {
			return;
		}
		if (!state) {
			state = { v: cfg.version, id: uuid(), c: all(false), p: [], g: 0, t: Date.now() };
		}
		state.p = (state.p || []).filter(function (x) { return x !== svc; }).concat([svc]);
		writeState(state);
		log('embed_allow', 'embed', svc);
		loadPendingEmbeds();
	}

	function providerName(svc) {
		return (cfg.embedNames && cfg.embedNames[svc]) || svc;
	}

	/* Lista dos provedores autorizados um a um, no painel, com opção de remover. */
	function showIndividual() {
		var box = prefsEl && prefsEl.querySelector('.lets-ck-individual');
		if (!box) {
			return;
		}
		box.textContent = '';
		var list = state && state.p ? state.p : [];
		box.hidden = !list.length || !U.embed_allowed;
		if (box.hidden) {
			return;
		}
		box.appendChild(el('p', {}, U.embed_allowed.replace('%s', list.map(providerName).join(', '))));
		var clear = el('button', { type: 'button', className: 'lets-ck-link-btn' }, U.embed_clear);
		clear.addEventListener('click', clearProviders);
		box.appendChild(clear);
	}

	function clearProviders() {
		if (!state || !state.p || !state.p.length) {
			return;
		}
		state.p = [];
		writeState(state);
		var any = CATS.some(function (c) { return granted(c); });
		log(hasChoice() && any ? 'update' : 'revoke', 'panel');
		closePrefs();
		window.setTimeout(function () { window.location.reload(); }, 300);
	}

	function showFloating() {
		if (!cfg.showFloating) {
			return;
		}
		if (!floatEl) {
			floatEl = el('button', { type: 'button', className: 'lets-ck-float', 'aria-label': T.floating_label, title: T.floating_label });
			floatEl.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5Zm-4.5 9a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm3 5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Zm6-1a1 1 0 1 1 0 2 1 1 0 0 1 0-2ZM9 6.5a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z"/></svg>';
			floatEl.addEventListener('click', function () { openPrefs(); });
			document.body.appendChild(floatEl);
		}
		floatEl.hidden = false;
	}

	/* ---------- Eventos globais ---------- */

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t || !t.closest) {
			return;
		}
		// Links "Preferências de cookies" em qualquer lugar do site.
		var opener = t.closest('.lets-cookies-open, a[href$="#lets-cookies"], a[href$="#preferencias-de-cookies"]');
		if (opener) {
			e.preventDefault();
			openPrefs();
			return;
		}
		// Botão "Carregar conteúdo" dos conteúdos incorporados.
		var btn = t.closest('.lets-ck-embed__btn');
		if (btn) {
			var box = btn.closest('.lets-ck-embed');
			var svc = box.getAttribute('data-lets-service');
			if (granted('embedded') || providerAllowed(svc)) {
				loadEmbed(box);
			} else {
				allowProvider(svc);
			}
		}
	});

	/* API pública mínima, para o tema e para testes. */
	window.LetsCookies = {
		open: openPrefs,
		granted: granted,
		getState: function () { return state; }
	};

	/* ---------- Início ---------- */

	function showPreviewBadge() {
		var b = el('div', { className: 'lets-ck-preview', role: 'status' }, 'Pré-visualização do Lets Cookies: as escolhas não são gravadas nem registradas.');
		b.style.cssText = 'position:fixed;top:0;left:50%;transform:translateX(-50%);z-index:2147483647;background:#1d2327;color:#fff;font:13px/1.4 sans-serif;padding:6px 12px;border-radius:0 0 6px 6px';
		document.body.appendChild(b);
	}

	function start() {
		if (PREVIEW) {
			state = null;
			showPreviewBadge();
			showBanner();
			return;
		}
		state = readState();
		// A ferramenta que ainda rodava na página anterior pode ter regravado o cookie: limpa mais uma vez.
		if (state && state.k) {
			clearDeniedCookies();
			delete state.k;
			writeState(state);
		}
		if (state && state.l === 0) {
			log(state.a || 'custom', state.s || 'panel', state.r || ''); // Registro que não chegou ao servidor.
		}
		if (hasChoice()) {
			updateConsentMode();
			activateScripts();
			loadPendingEmbeds();
			updateClarity();
			showFloating();
		} else {
			loadPendingEmbeds(); // Conteúdos autorizados um a um.
			showBanner();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})(window, document);
