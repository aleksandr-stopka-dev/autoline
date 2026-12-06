const formBody = (() => {
	let loading;

	const loadCaptcha = () => loading ||= new Promise((resolve, reject) => {
		if (window.smartCaptcha) return resolve();
		const script = document.createElement('script');
		script.src = 'https://smartcaptcha.yandexcloud.net/captcha.js';
		script.onload = resolve;
		script.onerror = () => reject(new Error('captcha'));
		document.head.append(script);
		setTimeout(() => reject(new Error('captcha')), 8000);
	});

	const token = async (holder) => {
		await loadCaptcha();
		return new Promise((resolve, reject) => {
			if (!holder.dataset.widget) {
				const id = smartCaptcha.render(holder, {
					sitekey: holder.dataset.sitekey,
					invisible: true,
					hideShield: true,
					hl: 'ru',
					callback: (value) => holder.resolve?.(value),
				});
				holder.dataset.widget = id;
				smartCaptcha.subscribe(id, 'challenge-hidden', () => setTimeout(() => holder.reject?.(new Error('captcha')), 500));
			}
			holder.resolve = resolve;
			holder.reject = reject;
			smartCaptcha.execute(holder.dataset.widget);
		});
	};

	document.addEventListener('focusin', (e) => {
		if (e.target.closest?.('form')?.querySelector('[data-captcha]')) loadCaptcha().catch(() => {});
	});

	return async (form) => {
		const body = new FormData(form);
		body.set('al_t', Math.round(performance.now()));

		const holder = form.querySelector('[data-captcha]');
		if (holder) {
			body.set('smart-token', await token(holder));
			smartCaptcha.reset(holder.dataset.widget);
		}

		return body;
	};
})();

const formSending = (form, on) => {
	form.classList.toggle('is-sending', on);
	form.setAttribute('aria-busy', on ? 'true' : 'false');
	form.querySelectorAll('[type="submit"]').forEach((btn) => {
		btn.classList.toggle('is-loading', on);
		btn.setAttribute('aria-disabled', on ? 'true' : 'false');
	});
};

addEventListener('pageshow', (e) => {
	if (e.persisted) document.querySelectorAll('form.is-sending').forEach((form) => formSending(form, false));
});

const bookingTelText = (href) => {
	const d = href.replace(/\D/g, '');
	return d.length === 11 ? `+${d[0]}\u00A0${d.slice(1, 4)}\u00A0${d.slice(4, 7)}\u2011${d.slice(7, 9)}\u2011${d.slice(9)}` : href.replace('tel:', '');
};

const bookingTel = () => {
	const tel = document.querySelector('a[href^="tel:"]');
	return tel ? { href: tel.getAttribute('href'), text: bookingTelText(tel.getAttribute('href')) } : null;
};

const bookingPhones = (phones) => {
	if (Array.isArray(phones) && phones.length) return phones.map((p) => ({ href: p.href, text: bookingTelText(p.href), operator: p.operator || '', icon: p.icon || '' }));
	const seen = new Set();
	return [...document.querySelectorAll('a[href^="tel:"]')].map((a) => a.getAttribute('href')).filter((href) => !seen.has(href) && seen.add(href)).map((href) => ({ href, text: bookingTelText(href), operator: '', icon: '' }));
};

const bookingContacts = (phones) => {
	const source = document.getElementById('float-sheet');
	if (source) return [...source.querySelectorAll('.msg-sheet__item')].map((item) => item.cloneNode(true));
	return bookingPhones(phones).map((p) => {
		const a = document.createElement('a');
		a.className = 'msg-sheet__item';
		a.href = p.href;
		a.innerHTML = '<span class="msg-sheet__icon msg-sheet__icon--op"></span><span class="msg-sheet__text"><span class="msg-sheet__name nowrap"></span><span class="msg-sheet__handle"></span></span>';
		if (p.icon) {
			const img = document.createElement('img');
			img.src = p.icon;
			img.alt = '';
			img.width = 28;
			img.height = 28;
			a.querySelector('.msg-sheet__icon').append(img);
		}
		a.querySelector('.msg-sheet__name').textContent = p.text;
		a.querySelector('.msg-sheet__handle').textContent = p.operator ? `Позвонить · ${p.operator}` : 'Позвонить';
		return a;
	});
};

const bookingPopup = (title, message, phones) => {
	let dialog = document.querySelector('.booking-pop');
	if (!dialog) {
		dialog = document.createElement('dialog');
		dialog.className = 'review-dialog booking-pop';
		dialog.setAttribute('aria-labelledby', 'booking-pop-title');
		dialog.innerHTML = '<div class="booking-pop__body" data-view="main"><span class="booking-pop__icon" aria-hidden="true"></span><p class="booking-pop__title" id="booking-pop-title"></p><p class="booking-pop__text"></p><div class="booking-pop__actions"><button class="btn btn--primary booking-pop__ok" type="button">Понятно, жду звонка</button><button class="btn btn--outline booking-pop__contact" type="button">Связаться с диспетчером</button></div></div><div class="booking-pop__body booking-pop__body--contacts" data-view="contacts" hidden><p class="booking-pop__title">Как вам удобнее?</p><div class="booking-pop__list"></div><button class="booking-pop__back" type="button">← Назад</button></div>';
		const show = (view) => dialog.querySelectorAll('[data-view]').forEach((el) => { el.hidden = el.dataset.view !== view; });
		dialog.querySelector('.booking-pop__ok').addEventListener('click', () => dialog.close());
		dialog.querySelector('.booking-pop__contact').addEventListener('click', () => {
			show('contacts');
			dialog.querySelector('.booking-pop__list .msg-sheet__item')?.focus();
		});
		dialog.querySelector('.booking-pop__back').addEventListener('click', () => {
			show('main');
			dialog.querySelector('.booking-pop__contact').focus();
		});
		dialog.addEventListener('close', () => show('main'));
		dialog.addEventListener('click', (e) => {
			if (e.target === dialog) dialog.close();
		});
		document.body.append(dialog);
	}
	dialog.querySelector('.booking-pop__title').textContent = title;
	dialog.querySelector('.booking-pop__text').textContent = message;
	const items = bookingContacts(phones);
	dialog.querySelector('.booking-pop__list').replaceChildren(...items);
	dialog.querySelector('.booking-pop__contact').hidden = !items.length;
	dialog.showModal();
	dialog.querySelector('.booking-pop__ok').focus();
};

const bookingNotice = (form, anchor, title, message, compact = false, phones = null) => {
	if (typeof HTMLDialogElement === 'function') {
		bookingPopup(title, message, phones);
		return;
	}
	let box = form.querySelector('.booking-notice');
	if (!box) {
		box = document.createElement('div');
		box.setAttribute('role', 'status');
		anchor ? anchor.before(box) : form.append(box);
	}
	box.className = 'booking-notice' + (compact ? ' booking-notice--compact' : '');
	box.innerHTML = compact ? '<p class="booking-notice__text"></p>' : '<p class="booking-notice__title"></p><p class="booking-notice__text"></p>';
	box.querySelector('.booking-notice__text').textContent = message;
	if (!compact) {
		box.querySelector('.booking-notice__title').textContent = title;
		const tel = bookingTel();
		if (tel) {
			const call = document.createElement('a');
			call.className = 'booking-notice__call';
			call.href = tel.href;
			call.textContent = tel.text ? `Не хотите ждать — позвоните: ${tel.text}` : 'Не хотите ждать — позвоните нам';
			box.append(call);
		}
		box.scrollIntoView({ block: 'center', behavior: 'smooth' });
	}
	box.hidden = false;
};

const phoneMask = (input) => {
	const format = (digits) => {
		if (!digits) return '';
		const d = digits.slice(1);
		let out = '+7';
		if (d.length) out += ' ' + d.slice(0, 3);
		if (d.length > 3) out += ' ' + d.slice(3, 6);
		if (d.length > 6) out += '-' + d.slice(6, 8);
		if (d.length > 8) out += '-' + d.slice(8, 10);
		return out;
	};

	const normalize = (value) => {
		let digits = value.replace(/\D/g, '');
		if (!digits) return '';
		if (digits[0] === '8') digits = '7' + digits.slice(1);
		else if (digits[0] !== '7') digits = '7' + digits;
		return digits.slice(0, 11);
	};

	let before = '';
	input.addEventListener('beforeinput', () => { before = input.value; });

	input.addEventListener('input', (e) => {
		const caret = input.selectionStart ?? input.value.length;
		const raw = input.value.replace(/\D/g, '');
		let digits = normalize(input.value);
		let k = input.value.slice(0, caret).replace(/\D/g, '').length + (digits.length > raw.length ? 1 : 0);

		if (e.inputType === 'deleteContentBackward' && digits === normalize(before) && k > 1) {
			digits = digits.slice(0, k - 1) + digits.slice(k);
			k--;
		}

		const value = digits.length > 1 ? format(digits) : (digits && e.inputType !== 'deleteContentBackward' ? '+7 ' : '');
		input.value = value;

		let pos = value.length;
		if (k > 1 && k < digits.length) {
			for (let i = 0, seen = 0; i < value.length; i++) {
				if (/\d/.test(value[i]) && ++seen === k) { pos = i + 1; break; }
			}
		}
		if (document.activeElement === input) input.setSelectionRange(pos, pos);
	});

	input.addEventListener('focus', () => {
		if (!input.value) input.value = '+7 ';
	});

	input.addEventListener('blur', () => {
		if (normalize(input.value).length <= 1) input.value = '';
	});
};

const datepick = (form, currentRoute) => {
	const root = form.querySelector('[data-datepick]');
	if (!root) return;

	const input = root.querySelector('input[name="date"]');
	const toggle = root.querySelector('.datepick__toggle');
	const pop = root.querySelector('.datepick__pop');
	const grid = root.querySelector('[data-datepick-grid]');
	const monthEl = root.querySelector('[data-datepick-month]');
	const valueEl = root.querySelector('[data-datepick-value]');
	const legend = root.querySelector('[data-datepick-legend]');
	const [prev, next] = root.querySelectorAll('[data-datepick-step]');

	const wd = ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];
	const months = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
	const monthNames = ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];
	const MONTHS_AHEAD = 3;

	const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
	const iso = (d) => [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
	const label = (d) => `${wd[d.getDay()]}, ${d.getDate()} ${months[d.getMonth()]}`;

	const min = parse(input.dataset.min);
	const max = new Date(min.getFullYear(), min.getMonth() + MONTHS_AHEAD + 1, 0);
	const initial = input.value;
	let view = parse(input.value);
	view.setDate(1);

	const runs = () => (currentRoute()?.daysList || []).map(String);
	const isOn = (d) => {
		const list = runs();
		return !list.length || list.includes(String(d.getDay() || 7));
	};
	const departed = (d) => {
		const m = iso(d) === iso(min) && /^(\d{1,2}):(\d{2})/.exec(currentRoute()?.dep || '');
		if (!m) return false;
		const now = new Date();
		return now.getHours() * 60 + now.getMinutes() >= +m[1] * 60 + +m[2];
	};
	const allowed = (d) => d >= min && d <= max && isOn(d) && !departed(d);

	const set = (d) => {
		input.value = iso(d);
		valueEl.textContent = label(d);
		input.dispatchEvent(new Event('change', { bubbles: true }));
	};

	const render = () => {
		monthEl.textContent = `${monthNames[view.getMonth()]} ${view.getFullYear()}`;
		prev.disabled = view <= new Date(min.getFullYear(), min.getMonth(), 1);
		next.disabled = new Date(view.getFullYear(), view.getMonth() + 1, 1) > max;
		legend.hidden = !runs().length || runs().length === 7;

		grid.textContent = '';
		const offset = (view.getDay() + 6) % 7;
		for (let i = 0; i < offset; i++) grid.append(document.createElement('span'));

		const days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
		for (let n = 1; n <= days; n++) {
			const d = new Date(view.getFullYear(), view.getMonth(), n);
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'datepick__day' + (iso(d) === iso(min) ? ' is-today' : '');
			btn.textContent = n;
			btn.dataset.date = iso(d);
			btn.disabled = !allowed(d);
			btn.setAttribute('aria-label', label(d) + (isOn(d) ? '' : ', рейса нет'));
			btn.setAttribute('aria-pressed', String(iso(d) === input.value));
			btn.tabIndex = iso(d) === input.value ? 0 : -1;
			grid.append(btn);
		}
		if (!grid.querySelector('[tabindex="0"]')) grid.querySelector('.datepick__day:not(:disabled)')?.setAttribute('tabindex', '0');
	};

	const open = () => {
		fit();
		view = parse(input.value);
		view.setDate(1);
		render();
		pop.hidden = false;
		toggle.setAttribute('aria-expanded', 'true');
		grid.querySelector('[tabindex="0"]')?.focus();
	};

	const close = (focus = true) => {
		if (pop.hidden) return;
		pop.hidden = true;
		toggle.setAttribute('aria-expanded', 'false');
		if (focus) toggle.focus();
	};

	const fit = () => {
		let d = parse(input.value);
		if (d < min) d = new Date(min);
		for (let i = 0; i < 8 && !(isOn(d) && !departed(d)); i++) d.setDate(d.getDate() + 1);
		if (iso(d) !== input.value || valueEl.textContent !== label(d)) set(d);
		if (!pop.hidden) render();
	};

	toggle.addEventListener('click', () => (pop.hidden ? open() : close()));
	prev.addEventListener('click', () => { view.setMonth(view.getMonth() - 1); render(); });
	next.addEventListener('click', () => { view.setMonth(view.getMonth() + 1); render(); });

	grid.addEventListener('click', (e) => {
		const btn = e.target.closest('.datepick__day');
		if (!btn || btn.disabled) return;
		set(parse(btn.dataset.date));
		close();
	});

	grid.addEventListener('keydown', (e) => {
		const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
		if (!step) return;
		e.preventDefault();
		const d = parse(document.activeElement.dataset.date || input.value);
		do d.setDate(d.getDate() + step); while (d >= min && d <= max && !allowed(d));
		if (d < min || d > max) return;
		if (d.getMonth() !== view.getMonth() || d.getFullYear() !== view.getFullYear()) {
			view = new Date(d.getFullYear(), d.getMonth(), 1);
			render();
		}
		grid.querySelectorAll('.datepick__day').forEach((b) => { b.tabIndex = b.dataset.date === iso(d) ? 0 : -1; });
		grid.querySelector(`[data-date="${iso(d)}"]`)?.focus();
	});

	root.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && !pop.hidden) { e.stopPropagation(); close(); }
	});

	document.addEventListener('click', (e) => {
		if (!root.contains(e.target)) close(false);
	});

	form.addEventListener('change', (e) => {
		if (e.target.name === 'route') fit();
	});

	form.addEventListener('booking:reset', () => {
		input.value = initial;
		fit();
		valueEl.textContent = label(parse(input.value));
	});

	fit();
};

(() => {
	const header = document.querySelector('.header');
	if (!header) return;

	const setHeight = () => document.documentElement.style.setProperty('--header-h', header.offsetHeight + 'px');
	new ResizeObserver(setHeight).observe(header);
	setHeight();

	const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 4);
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();
})();

const SELECT_SEARCH_MIN = 8;
const canHover = window.matchMedia('(hover: hover) and (pointer: fine)');

const customSelect = (select) => {
	const wrap = select.closest('.field__select');
	const field = select.closest('.field');
	const uid = 'sel-' + Math.random().toString(36).slice(2, 8);
	const name = field ? (field.firstChild.textContent || '').trim() : '';

	const button = document.createElement('button');
	button.type = 'button';
	button.className = 'field__input select__button';
	button.id = uid + '-btn';
	button.setAttribute('role', 'combobox');
	button.setAttribute('aria-haspopup', 'listbox');
	button.setAttribute('aria-expanded', 'false');
	button.setAttribute('aria-controls', uid + '-list');
	if (name) button.setAttribute('aria-label', name);
	const valueEl = document.createElement('span');
	valueEl.className = 'select__value';
	button.append(valueEl);

	const pop = document.createElement('div');
	pop.className = 'select__pop';
	pop.hidden = true;
	const list = document.createElement('ul');
	list.className = 'select__list';
	list.id = uid + '-list';
	list.setAttribute('role', 'listbox');
	if (name) list.setAttribute('aria-label', name);
	const search = document.createElement('input');
	search.type = 'search';
	search.className = 'select__search';
	search.placeholder = 'Найти город';
	search.autocomplete = 'off';
	search.setAttribute('aria-label', 'Поиск' + (name ? ': ' + name.toLowerCase() : ''));
	search.setAttribute('aria-controls', list.id);
	search.hidden = true;
	const empty = document.createElement('p');
	empty.className = 'select__empty';
	empty.textContent = 'Ничего не нашлось';
	empty.hidden = true;
	pop.append(search, list, empty);

	select.classList.add('visually-hidden');
	select.tabIndex = -1;
	select.setAttribute('aria-hidden', 'true');
	wrap.classList.add('is-custom');
	wrap.prepend(button);
	wrap.append(pop);

	let active = -1;
	let typed = '';
	let typedTimer;
	const options = () => [...list.children];
	const visible = () => options().filter((li) => !li.hidden);
	const searchable = () => select.options.length > SELECT_SEARCH_MIN;
	const isOpen = () => !pop.hidden;
	const norm = (str) => str.toLowerCase().replace(/ё/g, 'е').trim();

	const render = () => {
		list.textContent = '';
		[...select.options].forEach((opt, i) => {
			const li = document.createElement('li');
			li.className = 'select__option';
			li.id = `${uid}-${i}`;
			li.setAttribute('role', 'option');
			li.setAttribute('aria-selected', String(opt.selected));
			li.dataset.index = i;
			li.dataset.off = opt.disabled ? '1' : '';
			li.hidden = opt.disabled;
			li.textContent = opt.textContent;
			list.append(li);
		});
		valueEl.textContent = select.selectedOptions[0]?.textContent || '';
		button.disabled = select.disabled || select.options.length === 0;
		wrap.classList.toggle('is-single', [...select.options].filter((o) => !o.disabled).length < 2);
		search.hidden = !searchable();
		if (isOpen()) filter();
	};

	const filter = () => {
		const q = searchable() ? norm(search.value) : '';
		options().forEach((li) => { li.hidden = li.dataset.off === '1' || (q !== '' && !norm(li.textContent).includes(q)); });
		const items = visible();
		empty.hidden = items.length > 0;
		if (!items.length) { active = -1; button.removeAttribute('aria-activedescendant'); search.removeAttribute('aria-activedescendant'); return; }
		const cur = items.find((li) => Number(li.dataset.index) === active) ? active : (q ? Number(items[0].dataset.index) : select.selectedIndex);
		setActive(cur);
	};

	const setActive = (i, scroll = true) => {
		const items = options();
		if (!items.length) return;
		active = Math.max(0, Math.min(items.length - 1, i));
		items.forEach((li, n) => li.classList.toggle('is-active', n === active));
		button.setAttribute('aria-activedescendant', items[active].id);
		search.setAttribute('aria-activedescendant', items[active].id);
		const item = items[active];
		if (!scroll) return;
		if (item.offsetTop < list.scrollTop) list.scrollTop = item.offsetTop;
		else if (item.offsetTop + item.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = item.offsetTop + item.offsetHeight - list.clientHeight;
	};

	const move = (step) => {
		const items = visible();
		if (!items.length) return;
		const pos = items.findIndex((li) => Number(li.dataset.index) === active);
		const next = pos < 0 ? 0 : Math.max(0, Math.min(items.length - 1, pos + step));
		setActive(Number(items[next].dataset.index));
	};
	const edge = (last) => {
		const items = visible();
		if (items.length) setActive(Number(items[last ? items.length - 1 : 0].dataset.index));
	};

	const open = (query = '') => {
		if (isOpen() || button.disabled || select.options.length < 2) return;
		pop.hidden = false;
		wrap.classList.add('is-open');
		button.setAttribute('aria-expanded', 'true');
		active = select.selectedIndex;
		search.value = query;
		filter();
		if (searchable() && (query || canHover.matches)) search.focus({ preventScroll: true });
	};

	const close = (refocus = false) => {
		if (!isOpen()) return;
		const hadFocus = pop.contains(document.activeElement);
		pop.hidden = true;
		wrap.classList.remove('is-open');
		button.setAttribute('aria-expanded', 'false');
		button.removeAttribute('aria-activedescendant');
		search.value = '';
		options().forEach((li) => { li.hidden = li.dataset.off === '1'; });
		empty.hidden = true;
		if (refocus || hadFocus) button.focus({ preventScroll: true });
	};

	const choose = (i) => {
		if (i < 0 || i >= select.options.length) return;
		const changed = select.selectedIndex !== i;
		select.selectedIndex = i;
		close(true);
		render();
		if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
	};

	const typeahead = (char) => {
		if (searchable()) {
			if (isOpen()) { search.focus(); search.value += char; filter(); }
			else open(char);
			return;
		}
		clearTimeout(typedTimer);
		typed += char.toLowerCase();
		typedTimer = setTimeout(() => { typed = ''; }, 600);
		const from = isOpen() ? active : select.selectedIndex;
		const opts = [...select.options];
		const order = opts.slice(from + 1).concat(opts.slice(0, from + 1));
		const hit = order.find((o) => o.textContent.toLowerCase().startsWith(typed))
			|| order.find((o) => o.textContent.toLowerCase().startsWith(typed[0]));
		if (!hit) return;
		if (!isOpen()) choose(hit.index);
		else setActive(hit.index);
	};

	button.addEventListener('click', () => (isOpen() ? close() : open()));

	button.addEventListener('keydown', (e) => {
		const closed = !isOpen();
		switch (e.key) {
			case 'ArrowDown':
			case 'ArrowUp':
				e.preventDefault();
				if (closed) open();
				else move(e.key === 'ArrowDown' ? 1 : -1);
				break;
			case 'Home':
			case 'End':
				if (closed) return;
				e.preventDefault();
				edge(e.key === 'End');
				break;
			case 'Enter':
			case ' ':
				e.preventDefault();
				if (closed) open();
				else choose(active);
				break;
			case 'Escape':
				if (closed) return;
				e.preventDefault();
				e.stopPropagation();
				close();
				break;
			case 'Tab':
				if (!closed) choose(active);
				break;
			default:
				if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) typeahead(e.key);
		}
	});

	search.addEventListener('input', filter);
	search.addEventListener('keydown', (e) => {
		switch (e.key) {
			case 'ArrowDown':
			case 'ArrowUp':
				e.preventDefault();
				move(e.key === 'ArrowDown' ? 1 : -1);
				break;
			case 'Enter':
				e.preventDefault();
				if (visible().length) choose(active);
				break;
			case 'Escape':
				e.preventDefault();
				e.stopPropagation();
				close(true);
				break;
			case 'Tab':
				close();
				break;
		}
	});

	list.addEventListener('mousedown', (e) => e.preventDefault());
	list.addEventListener('click', (e) => {
		e.preventDefault();
		const li = e.target.closest('.select__option');
		if (li) choose(Number(li.dataset.index));
		button.focus();
	});
	list.addEventListener('mousemove', (e) => {
		const li = e.target.closest('.select__option');
		if (li && Number(li.dataset.index) !== active) setActive(Number(li.dataset.index), false);
	});

	document.addEventListener('click', (e) => {
		if (!wrap.contains(e.target)) close();
	});

	select.addEventListener('focus', () => button.focus());
	select.addEventListener('change', render);
	select.addEventListener('al:sync', render);
	new MutationObserver(render).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
	select.form?.addEventListener('reset', () => setTimeout(render));

	render();
};

document.querySelectorAll('.field__select select').forEach(customSelect);

document.querySelectorAll('[data-days]').forEach((root) => {
	const track = root.querySelector('[data-days-track]');
	const month = root.querySelector('[data-days-month]');
	const wrap = root.querySelector('[data-days-wrap]');
	const [prev, next] = root.querySelectorAll('[data-days-step]');
	const days = [...track.children];
	let frame;

	const update = () => {
		frame = null;
		const left = track.scrollLeft;
		const first = days.find((d) => d.offsetLeft + d.offsetWidth / 2 >= left) || days[0];
		month.textContent = first.dataset.month;
		prev.disabled = left <= 1;
		next.disabled = left + track.clientWidth >= track.scrollWidth - 1;
		wrap.classList.toggle('can-prev', !prev.disabled);
		wrap.classList.toggle('can-next', !next.disabled);
	};

	root.querySelectorAll('[data-days-step]').forEach((btn) => {
		btn.addEventListener('click', () => {
			track.scrollBy({ left: Number(btn.dataset.daysStep) * track.clientWidth, behavior: 'smooth' });
		});
	});
	track.addEventListener('scroll', () => { frame = frame || requestAnimationFrame(update); }, { passive: true });

	root.closest('form')?.addEventListener('booking:reset', () => track.scrollTo({ left: 0 }));
	update();
});

(() => {
	const pairs = [...document.querySelectorAll('[data-sheet-toggle]')]
		.map((toggle) => ({ toggle, sheet: document.getElementById(toggle.getAttribute('aria-controls')) }))
		.filter((p) => p.sheet);
	if (!pairs.length) return;

	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	const setOpen = (pair, open) => {
		const { sheet, toggle } = pair;
		toggle.setAttribute('aria-expanded', String(open));
		if (open) {
			sheet.classList.remove('is-closing');
			sheet.hidden = false;
			return;
		}
		if (sheet.hidden || sheet.classList.contains('is-closing')) return;
		if (reduced.matches) { sheet.hidden = true; return; }
		sheet.classList.add('is-closing');
		const done = () => {
			if (!sheet.classList.contains('is-closing')) return;
			sheet.classList.remove('is-closing');
			sheet.hidden = true;
		};
		sheet.addEventListener('animationend', done, { once: true });
		setTimeout(done, 250);
	};

	pairs.forEach((pair) => {
		pair.toggle.addEventListener('click', () => {
			const open = pair.sheet.hidden || pair.sheet.classList.contains('is-closing');
			pairs.forEach((p) => setOpen(p, false));
			setOpen(pair, open);
		});
		pair.sheet.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(pair, false); });
	});
	document.addEventListener('click', (e) => {
		pairs.forEach((p) => {
			if (!p.sheet.contains(e.target) && !p.toggle.contains(e.target)) setOpen(p, false);
		});
	});
	document.addEventListener('keydown', (e) => {
		if (e.key !== 'Escape') return;
		pairs.forEach((p) => { if (!p.sheet.hidden && !p.sheet.classList.contains('is-closing')) { setOpen(p, false); p.toggle.focus(); } });
	});
})();

(() => {
	const links = [...document.querySelectorAll('.page__toc a[href^="#"]')];
	if (!links.length || !('IntersectionObserver' in window)) return;

	const byId = new Map(links.map((a) => [a.getAttribute('href').slice(1), a]));
	const observer = new IntersectionObserver((entries) => {
		entries.forEach((entry) => {
			if (!entry.isIntersecting) return;
			links.forEach((a) => a.classList.remove('is-current'));
			byId.get(entry.target.id)?.classList.add('is-current');
		});
	}, { rootMargin: '-30% 0px -60% 0px' });

	byId.forEach((a, id) => {
		const section = document.getElementById(id);
		if (section) observer.observe(section);
	});
})();

(() => {
	const toggle = document.querySelector('[data-menu-toggle]');
	const menu = document.getElementById('mobile-menu');
	if (!toggle || !menu) return;

	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	const isOpen = () => !menu.hidden && !menu.classList.contains('is-closing');
	const setOpen = (open) => {
		toggle.setAttribute('aria-expanded', String(open));
		toggle.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
		document.body.classList.toggle('is-locked', open);
		if (open) {
			menu.classList.remove('is-closing');
			menu.hidden = false;
			return;
		}
		if (menu.hidden || menu.classList.contains('is-closing')) return;
		if (reduced.matches) { menu.hidden = true; return; }
		menu.classList.add('is-closing');
		const done = (e) => {
			if (e && e.target !== menu) return;
			if (!menu.classList.contains('is-closing')) return;
			menu.classList.remove('is-closing');
			menu.hidden = true;
			menu.removeEventListener('animationend', done);
		};
		menu.addEventListener('animationend', done);
		setTimeout(done, 300);
	};

	toggle.addEventListener('click', () => setOpen(!isOpen()));
	document.querySelector('[aria-controls="header-call"]')?.addEventListener('click', () => setOpen(false));

	menu.addEventListener('click', (e) => {
		if (e.target.closest('a')) setOpen(false);
	});

	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && isOpen()) {
			setOpen(false);
			toggle.focus();
		}
	});

	matchMedia('(min-width: 861px)').addEventListener('change', (e) => {
		if (e.matches) setOpen(false);
	});
})();

(() => {
	const form = document.querySelector('[data-booking]');
	if (!form) return;

	const pax = form.querySelector('input[name="pax"]');
	const total = form.querySelector('[data-booking-total]');
	const errorBox = form.querySelector('.booking__error');
	const phoneField = form.querySelector('[data-field="phone"]');
	const phoneInput = phoneField?.querySelector('input');
	const phoneError = phoneField?.querySelector('.field__error');
	const nameField = form.querySelector('[data-field="name"]');
	const nameInput = nameField?.querySelector('input');
	const nameError = nameField?.querySelector('.field__error');
	const setNameError = (message) => {
		if (!nameField) return;
		nameField.classList.toggle('is-error', !!message);
		nameInput.setAttribute('aria-invalid', message ? 'true' : 'false');
		nameError.hidden = !message;
		nameError.textContent = message || '';
	};
	nameInput?.addEventListener('input', () => setNameError(''));
	const corp = form.querySelector('[data-corp]');
	const corpDialog = corp?.querySelector('[data-corp-dialog]');
	if (corpDialog && typeof corpDialog.showModal === 'function') {
		const flag = corp.querySelector('[data-corp-flag]');
		const company = corp.querySelector('[data-corp-company]');
		const label = corp.querySelector('[data-corp-label]');
		const opener = corp.querySelector('[data-corp-open]');
		const reset = corp.querySelector('[data-corp-reset]');
		const input = corpDialog.querySelector('[data-corp-input]');
		const defaultLabel = label.textContent;
		const render = () => {
			const on = flag.value === '1';
			corp.classList.toggle('is-set', on);
			label.textContent = on ? (company.value ? `По счёту: ${company.value}` : 'Оплата по счёту от организации') : defaultLabel;
			reset.hidden = !on;
		};
		const corpField = corpDialog.querySelector('[data-corp-field]');
		const corpError = corpField.querySelector('.field__error');
		const setCorpError = (message) => {
			corpField.classList.toggle('is-error', !!message);
			input.setAttribute('aria-invalid', message ? 'true' : 'false');
			corpError.hidden = !message;
			corpError.textContent = message || '';
		};
		input.addEventListener('input', () => setCorpError(''));
		const save = () => {
			const value = input.value.trim();
			if (value.replace(/[^\p{L}\d]/gu, '').length < 2) {
				setCorpError('Укажите название организации или ИНН');
				input.focus();
				return;
			}
			company.value = value;
			flag.value = '1';
			render();
			corpDialog.close();
			opener.focus();
		};
		opener.addEventListener('click', () => {
			input.value = company.value;
			setCorpError('');
			corpDialog.showModal();
			input.focus();
		});
		corpDialog.querySelector('[data-corp-save]').addEventListener('click', save);
		corpDialog.querySelector('[data-corp-close]').addEventListener('click', () => corpDialog.close());
		corpDialog.addEventListener('click', (e) => {
			if (e.target === corpDialog) corpDialog.close();
		});
		input.addEventListener('keydown', (e) => {
			if (e.key === 'Enter') {
				e.preventDefault();
				save();
			}
		});
		reset.addEventListener('click', () => {
			flag.value = '';
			company.value = '';
			render();
			opener.focus();
		});
	}
	const nbsp = ' ';

	const seatsWord = (n) => (n === 1 ? 'место' : n >= 2 && n <= 4 ? 'места' : 'мест');
	const seatsFor = (route) => {
		const picked = form.querySelector('input[name="date"]:checked, input[name="date"][type="hidden"]');
		if (!picked || !picked.value || !form.dataset.today) return route.seats;
		const days = Math.round((new Date(picked.value) - new Date(form.dataset.today)) / 864e5);
		if (!(days > 0)) return route.seats;
		let hash = 0;
		for (const ch of route.id + '|' + picked.value) hash = (hash * 31 + ch.charCodeAt(0)) | 0;
		return Math.min((days === 1 ? 5 : days === 2 ? 6 : 8) + (Math.abs(hash) % 3) - 1, route.cap || 8);
	};
	const formatPrice = (n) => n.toLocaleString('ru-RU').replace(/\s/g, nbsp) + nbsp + '₽';
	const current = () => {
		const input = form.querySelector('input[name="route"]:checked, input[name="route"][type="hidden"]');
		return input ? JSON.parse(input.dataset.route) : null;
	};

	const update = () => {
		const route = current();
		const count = Math.min(20, Math.max(1, parseInt(pax.value, 10) || 1));
		pax.value = count;

		if (route) {
			form.querySelectorAll('[data-trip]').forEach((el) => {
				el.textContent = route[el.dataset.trip] || '';
			});
			form.querySelectorAll('[data-vehicle-line]').forEach((el) => { el.hidden = !route.vehicle; });
			const more = form.querySelector('[data-trip-url]');
			if (more && route.url) more.href = route.url;
			const seats = seatsFor(route);
			if (seats) {
				form.querySelectorAll('[data-seats-n]').forEach((el) => { el.textContent = seats; });
				form.querySelectorAll('[data-seats-word]').forEach((el) => { el.textContent = seatsWord(seats); });
			}
		}

		const price = route && route.price ? formatPrice(route.price * count) : '';
		const day = form.querySelector('input[name="date"][type="radio"]:checked');

		const parts = day ? [day.dataset.label, price].filter(Boolean) : [price].filter(Boolean);
		total.textContent = 'Забронировать';
		if (parts.length) {
			const meta = document.createElement('span');
			meta.className = 'nowrap';
			meta.textContent = (form.classList.contains('booking--route') ? '' : day ? 'на ' : 'за ') + parts.join(' · ');
			total.append(' ', meta);
		}
	};

	const setPhoneError = (message) => {
		if (!phoneField) return;
		phoneField.classList.toggle('is-error', !!message);
		phoneInput.setAttribute('aria-invalid', message ? 'true' : 'false');
		phoneError.hidden = !message;
		phoneError.textContent = message || '';
	};

	const showError = (message) => {
		errorBox.hidden = !message;
		errorBox.textContent = message || '';
	};

	form.addEventListener('change', (e) => {
		if (['route', 'pax', 'date'].includes(e.target.name)) update();
	});

	datepick(form, current);

	form.querySelectorAll('[data-pax]').forEach((btn) => {
		btn.addEventListener('click', () => {
			pax.value = (parseInt(pax.value, 10) || 1) + parseInt(btn.dataset.pax, 10);
			update();
		});
	});

	const routesData = document.querySelector('[data-book-routes]');
	const routes = routesData ? JSON.parse(routesData.textContent) : [];

	const applySeats = (map) => {
		routes.forEach((r) => { if (map[r.id]) r.seats = map[r.id]; });
		const input = form.querySelector('input[name="route"]');
		if (input?.dataset.route) {
			const route = JSON.parse(input.dataset.route);
			if (map[route.id]) {
				route.seats = map[route.id];
				input.dataset.route = JSON.stringify(route);
			}
		}
		update();
	};

	const seatsReady = () => form.querySelectorAll('[data-seats][data-pending]').forEach((el) => el.removeAttribute('data-pending'));
	if (form.dataset.seatsUrl) {
		fetch(form.dataset.seatsUrl, { credentials: 'same-origin', cache: 'no-store' })
			.then((r) => r.json())
			.then((result) => { if (result.success) applySeats(result.data); })
			.catch(() => {})
			.finally(seatsReady);
	} else {
		seatsReady();
	}

	if (routesData) {
		const routeInput = form.querySelector('input[name="route"]');
		const fromSelect = form.querySelector('[data-book-from]');
		const toSelect = form.querySelector('[data-book-to]');
		const swap = form.querySelector('[data-book-swap]');
		const find = (from, to) => routes.find((r) => r.from === from && r.to === to);

		const remember = (id) => {
			document.cookie = 'al_route=' + id + '; max-age=' + 60 * 24 * 3600 + '; path=/; samesite=lax';
		};

		const select = (route) => {
			fromSelect.value = route.from;
			toSelect.textContent = '';
			routes
				.filter((r) => r.from === route.from)
				.map((r) => r.to)
				.filter((city, i, list) => list.indexOf(city) === i)
				.sort((a, b) => a.localeCompare(b, 'ru'))
				.forEach((city) => toSelect.append(new Option(city, city, false, city === route.to)));

			fromSelect.dispatchEvent(new Event('al:sync'));
			swap.disabled = !find(route.to, route.from);
			routeInput.value = route.id;
			routeInput.dataset.route = JSON.stringify(route);
			routeInput.dispatchEvent(new Event('change', { bubbles: true }));
			remember(route.id);
		};

		fromSelect.addEventListener('change', () => {
			const from = fromSelect.value;
			select(find(from, toSelect.value) || routes.find((r) => r.from === from));
		});
		toSelect.addEventListener('change', () => select(find(fromSelect.value, toSelect.value)));
		swap.addEventListener('click', () => {
			const back = find(toSelect.value, fromSelect.value);
			if (back) select(back);
		});
		form.addEventListener('booking:seats', (e) => {
			const known = routes.find((r) => r.id === e.detail.id);
			if (known) known.seats = e.detail.seats;
		});
		form.addEventListener('booking:reset', () => select(JSON.parse(routeInput.dataset.route)));
	}

	phoneInput?.addEventListener('input', () => setPhoneError(''));
	if (phoneInput) phoneMask(phoneInput);

	form.addEventListener('submit', async (e) => {
		e.preventDefault();
		if (form.classList.contains('is-sending')) return;

		if (phoneInput && phoneInput.value.replace(/\D/g, '').length < 11) {
			setPhoneError('Проверьте номер — не хватает цифр');
			phoneInput.focus();
			return;
		}

		if (nameInput && nameInput.value.trim().replace(/[^\p{L}]/gu, '').length < 2) {
			setNameError('Напишите имя и фамилию');
			nameInput.focus();
			return;
		}

		showError('');
		formSending(form, true);
		let leaving = false;
		try {
			const response = await fetch(form.getAttribute('action'), {
				method: 'POST',
				body: await formBody(form),
				headers: { 'X-Requested-With': 'fetch' },
				credentials: 'same-origin',
			});
			const result = await response.json();

			if (result.success && result.data.duplicate) {
				bookingNotice(form, errorBox, 'Заявка уже у диспетчера', result.data.message, false, result.data.phones);
			} else if (result.success) {
				const routeInput = form.querySelector('input[name="route"]');
				if (routeInput && result.data.seats) {
					const sent = JSON.parse(routeInput.dataset.route);
					sent.seats = result.data.seats;
					routeInput.dataset.route = JSON.stringify(sent);
					form.dispatchEvent(new CustomEvent('booking:seats', { detail: sent }));
				}
				form.dispatchEvent(new CustomEvent('booking:sent', { bubbles: true }));
				if (result.data.redirect) {
					leaving = true;
					location.assign(result.data.redirect);
					return;
				}
				form.reset();
				form.dispatchEvent(new CustomEvent('booking:reset'));
				update();

			} else if (result.data && result.data.field === 'phone') {
				setPhoneError(result.data.message);
			} else if (result.data && result.data.field === 'name' && nameField) {
				setNameError(result.data.message);
				nameInput.focus();
			} else {
				showError(result.data?.message || 'Не удалось отправить заявку. Позвоните нам.');
			}
		} catch (err) {
			showError('Не удалось отправить заявку. Позвоните нам или напишите в мессенджер.');
		} finally {
			if (!leaving) formSending(form, false);
		}
	});

	const skipDeparted = () => {
		const route = current();
		const checked = form.querySelector('input[name="date"][type="radio"]:checked');
		const m = route?.dep && /^(\d{1,2}):(\d{2})/.exec(route.dep);
		if (!m || !checked) return;
		const now = new Date();
		const today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
		if (checked.value !== today || now.getHours() * 60 + now.getMinutes() < +m[1] * 60 + +m[2]) return;
		const label = checked.closest('.booking__day');
		label.classList.add('is-off');
		checked.disabled = true;
		const next = [...form.querySelectorAll('input[name="date"][type="radio"]:not(:disabled)')][0];
		if (next) { next.checked = true; next.dispatchEvent(new Event('change', { bubbles: true })); }
	};
	skipDeparted();

	update();
})();

(() => {
	const reduce = matchMedia('(prefers-reduced-motion: reduce)');
	const duration = () => (reduce.matches ? 0 : 260);

	const animate = (item, opening) => {
		const answer = item.querySelector('.faq__answer, .cityboard__body');
		item._anim?.cancel();
		item._target = opening;
		if (opening) item.open = true;
		const full = answer.scrollHeight + 'px';
		const frames = [
			{ height: '0px', opacity: 0, paddingBottom: '0px' },
			{ height: full, opacity: 1 },
		];
		const anim = answer.animate(opening ? frames : frames.reverse(), { duration: duration(), easing: 'cubic-bezier(.2, .7, .3, 1)' });
		item._anim = anim;
		anim.onfinish = () => {
			item._anim = null;
			if (!opening) item.open = false;
		};
	};

	document.querySelectorAll('.faq__list').forEach((list) => {
		const items = [...list.querySelectorAll('.faq__item')];
		items.forEach((item) => {
			item.querySelector('.faq__question').addEventListener('click', (e) => {
				e.preventDefault();
				const opening = !(item._anim ? item._target : item.open);
				if (opening) {
					items.filter((other) => other !== item && other.open).forEach((other) => animate(other, false));
				}
				animate(item, opening);
			});
		});
	});
})();

(() => {
	const dialog = document.querySelector('[data-review-dialog]');
	const openers = [...document.querySelectorAll('[data-review-open]')];
	if (!dialog || !openers.length || typeof dialog.showModal !== 'function') return;
	let opener = openers[0];

	const form = dialog.querySelector('[data-review-form]');
	const status = form.querySelector('.review-form__status');
	const submit = form.querySelector('[type="submit"]');

	const setError = (name, message) => {
		const field = form.querySelector(`[data-field="${name}"]`);
		if (!field) return;
		const input = field.querySelector('.field__input');
		const error = field.querySelector('.field__error');
		field.classList.toggle('is-error', !!message);
		input.setAttribute('aria-invalid', message ? 'true' : 'false');
		error.hidden = !message;
		error.textContent = message || '';
	};

	const showStatus = (message, isError) => {
		status.hidden = false;
		status.textContent = message;
		status.classList.toggle('is-error', isError);
	};

	openers.forEach((btn) => btn.addEventListener('click', () => {
		opener = btn;
		status.hidden = true;
		dialog.showModal();
		dialog.focus();
		document.body.classList.add('is-locked');
	}));

	dialog.addEventListener('close', () => {
		document.body.classList.remove('is-locked');
		opener.focus();
	});

	dialog.querySelector('[data-review-close]').addEventListener('click', () => dialog.close());

	dialog.addEventListener('click', (e) => {
		if (e.target === dialog) dialog.close();
	});

	form.addEventListener('input', (e) => {
		if (e.target.name) setError(e.target.name, '');
	});

	form.addEventListener('submit', async (e) => {
		e.preventDefault();

		const name = form.elements.name.value.trim();
		const text = form.elements.text.value.trim();
		setError('name', name ? '' : 'Напишите, как вас зовут');
		setError('text', text.length >= 10 ? '' : 'Напишите отзыв — хотя бы пару слов');
		const invalid = form.querySelector('[aria-invalid="true"]');
		if (invalid) {
			invalid.focus();
			return;
		}

		submit.disabled = true;
		try {
			const response = await fetch(form.getAttribute('action'), {
				method: 'POST',
				body: await formBody(form),
				headers: { 'X-Requested-With': 'fetch' },
				credentials: 'same-origin',
			});
			const result = await response.json();

			if (result.success) {
				form.reset();
				showStatus(result.data.message, false);
				form.dispatchEvent(new CustomEvent('review:sent', { bubbles: true }));
			} else if (result.data && result.data.field) {
				setError(result.data.field, result.data.message);
			} else {
				showStatus(result.data?.message || 'Не удалось отправить отзыв.', true);
			}
		} catch (err) {
			showStatus('Не удалось отправить отзыв. Напишите нам в мессенджер.', true);
		} finally {
			submit.disabled = false;
		}
	});
})();

document.querySelectorAll('[data-toggle]').forEach((btn) => {
	const target = document.getElementById(btn.getAttribute('aria-controls'));
	const label = btn.querySelector('[data-toggle-label]');
	if (!target) return;

	btn.addEventListener('click', () => {
		const open = target.classList.toggle('is-open');
		btn.setAttribute('aria-expanded', String(open));
		if (label) label.textContent = open ? btn.dataset.labelOpen : btn.dataset.labelClosed;
	});
});

document.querySelectorAll('[data-clamp]').forEach((body) => {
	const btn = document.querySelector(`[data-clamp-toggle][aria-controls="${body.id}"]`);
	const ref = document.querySelector('[data-clamp-ref]');
	if (!btn) return;
	const label = btn.querySelector('[data-toggle-label]');
	const gap = 18;
	let expanded = false;

	const apply = () => {
		body.classList.remove('is-clamped');
		body.style.removeProperty('--clamp-h');
		const bodyRect = body.getBoundingClientRect();
		const refRect = ref?.getBoundingClientRect();
		const sideBySide = refRect && refRect.left >= bodyRect.right - 1;
		const limit = sideBySide ? Math.max(refRect.bottom - bodyRect.top - 44 - gap, 200) : 320;
		const needed = body.offsetHeight > limit + 80;

		btn.hidden = !needed;
		if (!needed) return;
		if (!expanded) {
			body.style.setProperty('--clamp-h', limit + 'px');
			body.classList.add('is-clamped');
		}
	};

	btn.hidden = false;
	btn.addEventListener('click', () => {
		expanded = !expanded;
		btn.setAttribute('aria-expanded', String(expanded));
		label.textContent = expanded ? 'Свернуть' : 'Читать далее';
		apply();
		if (!expanded) body.scrollIntoView({ block: 'nearest' });
	});

	let width = innerWidth;
	addEventListener('resize', () => {
		if (innerWidth !== width) { width = innerWidth; apply(); }
	});
	document.fonts?.ready.then(apply);
	apply();
});

document.querySelectorAll('[data-directory]').forEach((section) => {
	const finder = document.querySelector('[data-finder]');
	const fromSelect = finder?.querySelector('[data-finder-from]');
	const toSelect = finder?.querySelector('[data-finder-to]');
	const swap = finder?.querySelector('[data-finder-swap]');
	const go = finder?.querySelector('[data-finder-go]');
	const cards = [...section.querySelectorAll('.dcard')];
	const tabs = [...section.querySelectorAll('[data-region]')].filter((el) => el.classList.contains('dir__tab'));
	const status = section.querySelector('[data-dir-status]');
	const empty = section.querySelector('[data-dir-empty]');
	const more = section.querySelector('[data-dir-more]');
	const quick = finder ? [...finder.querySelectorAll('[data-finder-quick]')] : [];
	const reduce = matchMedia('(prefers-reduced-motion: reduce)');
	let region = '';
	let expanded = false;
	let applied = false;

	const plural = (n, one, few, many) => {
		const t = n % 100, o = n % 10;
		return t > 10 && t < 20 ? many : o === 1 ? one : o > 1 && o < 5 ? few : many;
	};

	const matches = (card) => {
		const from = applied ? fromSelect?.value || '' : '';
		const to = applied ? toSelect?.value || '' : '';
		return (!from || card.dataset.from === from) && (!to || card.dataset.to === to) && (!region || card.dataset.region === region);
	};

	const rebuildTo = () => {
		if (!toSelect) return;
		const from = fromSelect.value;
		const keep = toSelect.value;
		const options = [...new Set(cards.filter((c) => !from || c.dataset.from === from).map((c) => c.dataset.to))].sort((a, b) => a.localeCompare(b, 'ru'));
		toSelect.replaceChildren(new Option('Любой город', ''), ...options.map((city) => new Option(city, city)));
		toSelect.value = options.includes(keep) ? keep : '';
	};

	const render = () => {
		const filtering = !!(applied && (fromSelect?.value || toSelect?.value) || region);
		let found = 0;
		cards.forEach((card) => {
			const match = matches(card);
			if (match) found++;
			card.hidden = filtering ? !match : (!expanded && 'more' in card.dataset);
		});
		if (status) status.textContent = filtering ? `Найдено: ${found} ${plural(found, 'рейс', 'рейса', 'рейсов')}` : '';
		if (empty) empty.hidden = !!found;
		if (more) more.hidden = filtering || expanded;
		if (go) go.textContent = filtering ? (found ? `Показать ${found} ${plural(found, 'рейс', 'рейса', 'рейсов')}` : 'Рейсов нет') : 'Показать рейсы';
		quick.forEach((btn) => btn.classList.toggle('is-active', btn.dataset.from === fromSelect?.value && btn.dataset.to === toSelect?.value));
		tabs.forEach((tab) => {
			const on = tab.dataset.region === region;
			tab.classList.toggle('is-active', on);
			tab.setAttribute('aria-pressed', String(on));
		});
	};

	const sync = () => {
		fromSelect?.dispatchEvent(new Event('al:sync'));
		toSelect?.dispatchEvent(new Event('al:sync'));
	};

	const scrollToList = () => section.scrollIntoView({ behavior: reduce.matches ? 'auto' : 'smooth', block: 'start' });

	const remember = () => {
		const card = cards.find((c) => c.dataset.from === fromSelect?.value && c.dataset.to === toSelect?.value);
		if (card?.dataset.id) document.cookie = 'al_route=' + card.dataset.id + '; max-age=' + 60 * 24 * 3600 + '; path=/; samesite=lax';
	};

	fromSelect?.addEventListener('change', () => { applied = true; rebuildTo(); sync(); render(); remember(); });
	toSelect?.addEventListener('change', () => { applied = true; render(); remember(); });

	finder?.addEventListener('submit', (e) => {
		e.preventDefault();
		applied = true;
		render();
		scrollToList();
	});

	swap?.addEventListener('click', () => {
		applied = true;
		const from = fromSelect.value;
		const to = toSelect.value;
		fromSelect.value = to;
		rebuildTo();
		toSelect.value = [...toSelect.options].some((o) => o.value === from) ? from : '';
		sync();
		render();
		remember();
	});

	quick.forEach((btn) => btn.addEventListener('click', () => {
		applied = true;
		fromSelect.value = btn.dataset.from;
		rebuildTo();
		toSelect.value = btn.dataset.to;
		sync();
		render();
		remember();
		scrollToList();
	}));

	tabs.forEach((tab) => tab.addEventListener('click', () => {
		region = tab.dataset.region;
		render();
	}));

	section.querySelector('[data-dir-reset]')?.addEventListener('click', () => {
		region = '';
		applied = false;
		if (fromSelect) { fromSelect.value = ''; rebuildTo(); toSelect.value = ''; }
		sync();
		render();
	});

	more?.addEventListener('click', () => {
		expanded = true;
		more.setAttribute('aria-expanded', 'true');
		render();
	});

	const preset = finder && cards.find((c) => c.dataset.from === finder.dataset.defaultFrom && c.dataset.to === finder.dataset.defaultTo);
	if (preset) {
		fromSelect.value = preset.dataset.from;
		rebuildTo();
		toSelect.value = preset.dataset.to;
		sync();
	}

	render();
});

document.querySelectorAll('[data-lead]').forEach((form) => {
	const phoneField = form.querySelector('[data-field="phone"]');
	const phoneInput = phoneField.querySelector('input');
	const phoneError = phoneField.querySelector('.field__error');
	const status = form.querySelector('.lead-form__status');

	phoneMask(phoneInput);

	const setError = (message) => {
		phoneField.classList.toggle('is-error', !!message);
		phoneError.hidden = !message;
		phoneError.textContent = message || '';
		phoneInput.setAttribute('aria-invalid', message ? 'true' : 'false');
	};

	const show = (message, isError) => {
		status.hidden = false;
		status.textContent = message;
		status.classList.toggle('is-error', isError);
	};

	phoneInput.addEventListener('input', () => setError(''));

	form.addEventListener('submit', async (e) => {
		e.preventDefault();
		if (form.classList.contains('is-sending')) return;

		if (phoneInput.value.replace(/\D/g, '').length < 11) {
			setError('Проверьте номер — не хватает цифр');
			phoneInput.focus();
			return;
		}

		status.hidden = true;
		formSending(form, true);
		let leaving = false;
		try {
			const response = await fetch(form.getAttribute('action'), {
				method: 'POST',
				body: await formBody(form),
				headers: { 'X-Requested-With': 'fetch' },
				credentials: 'same-origin',
			});
			const result = await response.json();

			if (result.success && result.data.duplicate) {
				bookingNotice(form, status, 'Заявка уже у диспетчера', result.data.message, false, result.data.phones);
			} else if (result.success) {
				form.dispatchEvent(new CustomEvent('booking:sent', { bubbles: true }));
				if (result.data.redirect) {
					leaving = true;
					location.assign(result.data.redirect);
					return;
				}
				show(result.data.message, false);
				form.reset();
			} else if (result.data?.field === 'phone') {
				setError(result.data.message);
			} else {
				show(result.data?.message || 'Не удалось отправить заявку. Позвоните нам.', true);
			}
		} catch (err) {
			show('Не удалось отправить заявку. Позвоните нам или напишите в мессенджер.', true);
		} finally {
			if (!leaving) formSending(form, false);
		}
	});
});

(() => {
	const chat = document.querySelector('.float-chat');
	if (!chat) return;

	const update = () => chat.classList.toggle('is-visible', scrollY > innerHeight * 0.3);
	addEventListener('scroll', update, { passive: true });
	update();
})();

(() => {
	const toggles = document.querySelectorAll('[data-tip-toggle]');
	if (!toggles.length) return;

	const close = (btn) => btn.setAttribute('aria-expanded', 'false');
	toggles.forEach((btn) => {
		btn.addEventListener('click', (e) => {
			e.stopPropagation();
			const open = btn.getAttribute('aria-expanded') !== 'true';
			toggles.forEach(close);
			btn.setAttribute('aria-expanded', String(open));
		});
	});
	document.addEventListener('click', () => toggles.forEach(close));
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggles.forEach(close); });

	const fit = (btn) => {
		const pop = btn.nextElementSibling;
		if (!pop) return;
		pop.style.setProperty('--tip-shift', '0px');
		const shift = Math.max(0, 12 - pop.getBoundingClientRect().left);
		pop.style.setProperty('--tip-shift', shift + 'px');
	};
	toggles.forEach((btn) => {
		['mouseenter', 'focus', 'click'].forEach((type) => btn.addEventListener(type, () => fit(btn)));
		btn.parentElement.addEventListener('mouseenter', () => fit(btn));
	});
	addEventListener('resize', () => toggles.forEach(fit), { passive: true });
	toggles.forEach(fit);
})();

document.querySelectorAll('[data-gallery]').forEach((gallery) => {
	const main = gallery.querySelector('[data-gallery-main]');
	const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
	if (!main || !thumbs.length) return;

	const stage = main.parentElement;
	const next = document.createElement('img');
	next.className = 'vehicle__stage-next';
	next.alt = '';
	next.setAttribute('aria-hidden', 'true');
	stage.append(next);

	const cache = new Map();
	const load = (src) => {
		if (!cache.has(src)) {
			cache.set(src, new Promise((resolve) => {
				const img = new Image();
				img.onload = resolve;
				img.onerror = resolve;
				img.src = src;
			}));
		}
		return cache.get(src);
	};
	const preload = () => thumbs.forEach((t) => load(t.dataset.src));
	if ('IntersectionObserver' in window) {
		const io = new IntersectionObserver((entries) => {
			if (entries.some((e) => e.isIntersecting)) { preload(); io.disconnect(); }
		}, { rootMargin: '400px' });
		io.observe(gallery);
	} else {
		preload();
	}

	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	let token = 0;
	thumbs.forEach((thumb) => {
		thumb.addEventListener('click', () => {
			if (thumb.classList.contains('is-active')) return;
			const src = thumb.dataset.src;
			const alt = thumb.dataset.alt || '';
			const mine = ++token;
			thumbs.forEach((t) => {
				t.classList.toggle('is-active', t === thumb);
				t.setAttribute('aria-pressed', String(t === thumb));
			});

			load(src).then(() => {
				if (mine !== token) return;
				if (reduced) { main.src = src; main.alt = alt; return; }
				next.src = src;
				next.getBoundingClientRect();
				next.classList.add('is-in');
				setTimeout(() => {
					if (mine !== token) return;
					main.src = src;
					main.alt = alt;
					next.style.transition = 'none';
					next.classList.remove('is-in');
					next.getBoundingClientRect();
					next.style.transition = '';
				}, 300);
			});
		});
	});
});

(() => {
	const input = document.querySelector('[data-places-search]');
	const cards = document.querySelectorAll('[data-place]');
	const empty = document.querySelector('[data-places-empty]');
	if (!input || !cards.length) return;

	input.addEventListener('input', () => {
		const q = input.value.trim().toLowerCase();
		let shown = 0;
		cards.forEach((c) => {
			const match = !q || c.dataset.place.includes(q);
			c.hidden = !match;
			if (match) shown++;
		});
		if (empty) empty.hidden = shown > 0;
	});
})();

document.querySelectorAll('[data-copy]').forEach((btn) => {
	let timer;
	btn.addEventListener('click', async () => {
		try {
			await navigator.clipboard.writeText(btn.dataset.copy);
		} catch (e) {
			const range = document.createRange();
			range.selectNodeContents(btn.querySelector('.contacts__copy-value'));
			const sel = getSelection();
			sel.removeAllRanges();
			sel.addRange(range);
			return;
		}
		btn.classList.add('is-copied');
		clearTimeout(timer);
		timer = setTimeout(() => btn.classList.remove('is-copied'), 1600);
	});
});

document.querySelectorAll('[data-route-expand]').forEach((btn) => {
	const list = btn.closest('.route-line__nodes');
	const narrow = matchMedia('(max-width: 860px)');
	const sync = () => list.classList.toggle('is-collapsed', narrow.matches && btn.getAttribute('aria-expanded') !== 'true');
	btn.addEventListener('click', () => {
		btn.setAttribute('aria-expanded', 'true');
		sync();
	});
	narrow.addEventListener('change', sync);
	sync();
});

(() => {
	const goal = (name, params) => {
		if (!window.alYm || typeof window.ym !== 'function') return;
		try { window.ym(window.alYm, 'reachGoal', name, params); } catch (e) {}
	};

	const channels = [
		['phone_click', (href) => href.startsWith('tel:')],
		['telegram_click', (href) => /^https?:\/\/(t|telegram)\.me\//i.test(href)],
		['whatsapp_click', (href) => /^https?:\/\/(wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com)\//i.test(href)],
		['max_click', (href) => /^https?:\/\/max\.ru\//i.test(href)],
	];

	document.addEventListener('click', (e) => {
		const link = e.target.closest('a[href]');
		if (!link || link.closest('.footer__dev')) return;
		const href = link.getAttribute('href') || '';
		const hit = channels.find(([, test]) => test(href));
		if (hit) goal(hit[0], { place: link.closest('header, footer, .booking, .float-chat, main')?.className.split(' ')[0] || 'page' });
	}, true);

	document.addEventListener('booking:sent', () => goal('booking_sent', { page: location.pathname }));
	document.addEventListener('review:sent', () => goal('review_sent'));
})();

document.addEventListener('submit', (e) => {
	const consent = e.target.querySelector?.('[data-consent]');
	if (!consent) return;
	const input = consent.querySelector('input');
	const error = consent.querySelector('.consent__error');
	const ok = input.checked;
	consent.classList.toggle('is-error', !ok);
	input.setAttribute('aria-invalid', ok ? 'false' : 'true');
	error.hidden = ok;
	if (ok) return;
	e.preventDefault();
	e.stopImmediatePropagation();
	input.focus();
}, true);

document.addEventListener('change', (e) => {
	const consent = e.target.closest?.('[data-consent]');
	if (!consent || !e.target.checked) return;
	consent.classList.remove('is-error');
	consent.querySelector('.consent__error').hidden = true;
	e.target.setAttribute('aria-invalid', 'false');
});

document.querySelectorAll('[data-picker]').forEach((picker) => {
	const routes = JSON.parse(picker.querySelector('[data-picker-routes]').textContent);
	const from = picker.querySelector('[data-picker-from]');
	const to = picker.querySelector('[data-picker-to]');
	const find = (a, b) => routes.find((r) => r.from === a && r.to === b);

	const fillTo = () => {
		const available = routes.filter((r) => r.from === from.value).map((r) => r.to);
		[...to.options].forEach((option) => {
			option.disabled = !available.includes(option.value);
			option.hidden = option.disabled;
		});
		if (!available.includes(to.value)) to.value = available[0] || '';
	};

	const render = () => {
		[from, to].forEach((el) => el.dispatchEvent(new Event('al:sync')));
		const route = find(from.value, to.value);
		if (!route) return;
		['from', 'to', 'dep', 'arr', 'dur', 'price', 'fromAddr', 'toAddr'].forEach((key) => {
			picker.querySelectorAll('[data-p="' + key + '"]').forEach((el) => { el.textContent = route[key]; });
		});
		picker.querySelectorAll('[data-p-link]').forEach((link) => { link.href = route.url; });
		picker.querySelectorAll('[data-picker-quick]').forEach((chip) => {
			chip.classList.toggle('is-active', chip.dataset.from === route.from && chip.dataset.to === route.to);
		});
	};

	const choose = (a, b) => {
		if (!find(a, b)) return;
		from.value = a;
		fillTo();
		to.value = b;
		render();
	};

	from.addEventListener('change', () => { fillTo(); render(); });
	to.addEventListener('change', render);
	picker.querySelector('[data-picker-swap]')?.addEventListener('click', () => choose(to.value, from.value));
	picker.querySelectorAll('[data-picker-quick]').forEach((chip) => {
		chip.addEventListener('click', () => choose(chip.dataset.from, chip.dataset.to));
	});

	fillTo();
	render();
});
