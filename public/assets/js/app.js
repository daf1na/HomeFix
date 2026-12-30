/*
 * HOMEFIX - JavaScript (AJAX / Fetch API, navigimi, animacione, ndërveprime).
 * Të gjitha kërkesat POST përfshijnë tokenin CSRF (fushë + header X-CSRF-TOKEN).
 */
(() => {
  'use strict';

  // Konfigurimi që vjen nga footer.php (window.HF): base, csrf, përkthimet
  const HF = window.HF || {};
  const csrf = HF.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '';
  const api = (path) => (HF.base || '') + '/api/' + path;
  // Përkthimi i teksteve në JS: HF.i18n vjen nga footer.php; pa përkthim kthehet teksti shqip
  const t = (text) => (HF.i18n && HF.i18n[text]) || text;

  /* ---------- Ndihmës ---------- */
  // Njoftim i shkurtër në cep të ekranit (type: success, danger, ...)
  const toast = (message, type = 'success') => {
    const host = document.getElementById('hfToasts');
    if (!host) { alert(message); return; }
    const el = document.createElement('div');
    el.className = `hf-alert hf-alert-${type} shadow-sm mb-2 py-2 px-3`;
    el.setAttribute('role', 'status');
    el.textContent = message;
    host.appendChild(el);
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 450);
    }, 3800);
  };

  // POST me token CSRF; kthen gjithmonë një objekt { ok, message, ... }
  const postJson = async (url, data) => {
    const body = data instanceof FormData ? data : new URLSearchParams(data);
    if (body instanceof FormData) body.append('_csrf', csrf); else body.set('_csrf', csrf);
    const response = await fetch(url, {
      method: 'POST',
      body,
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      credentials: 'same-origin',
    });
    const json = await response.json().catch(() => ({ ok: false, message: t('Përgjigje e pavlefshme nga serveri.') }));
    if (!response.ok && json.ok === undefined) json.ok = false;
    return json;
  };

  // GET që kthen JSON
  const getJson = async (url) => {
    const response = await fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      credentials: 'same-origin',
    });
    return response.json();
  };

  // Escape për tekstin që futet me innerHTML (ndalon XSS)
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));

  /* ---------- Ballina: zgjedhja e kategorisë te kërkimi ---------- */
  const heroCategoryInput = document.getElementById('heroQ');
  const heroCategoryMenu = document.getElementById('heroCats');
  if (heroCategoryInput && heroCategoryMenu) {
    const heroCategoryItems = Array.from(heroCategoryMenu.querySelectorAll('[data-category-name]'));
    const updateHeroCategoryMenu = () => {
      const query = heroCategoryInput.value.trim().toLocaleLowerCase();
      let shown = 0;
      heroCategoryItems.forEach((item) => {
        const matches = !query || item.dataset.categoryName.toLocaleLowerCase().includes(query);
        item.hidden = !matches;
        shown += matches ? 1 : 0;
      });
      const open = shown > 0 && document.activeElement === heroCategoryInput;
      heroCategoryMenu.classList.toggle('is-open', open);
      heroCategoryInput.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    heroCategoryInput.addEventListener('focus', updateHeroCategoryMenu);
    heroCategoryInput.addEventListener('input', updateHeroCategoryMenu);
    heroCategoryItems.forEach((item) => item.addEventListener('click', () => {
      heroCategoryInput.value = item.dataset.categoryName;
      heroCategoryMenu.classList.remove('is-open');
      heroCategoryInput.setAttribute('aria-expanded', 'false');
      heroCategoryInput.focus();
    }));
    document.addEventListener('click', (event) => {
      if (event.target === heroCategoryInput || heroCategoryMenu.contains(event.target)) return;
      heroCategoryMenu.classList.remove('is-open');
      heroCategoryInput.setAttribute('aria-expanded', 'false');
    });
    heroCategoryInput.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        heroCategoryMenu.classList.remove('is-open');
        heroCategoryInput.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ---------- Zgjedhësi i qytetit ---------- */
  // Çdo select[name="qyteti"] merr një menu me stilin e faqes; select-i origjinal mbetet burimi i vlerës
  document.querySelectorAll('select[name="qyteti"]:not(.hf-city-select-source)').forEach((select) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'hf-city-dropdown';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    select.classList.add('hf-city-select-source');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'hf-city-toggle';
    toggle.setAttribute('aria-haspopup', 'listbox');
    toggle.setAttribute('aria-expanded', 'false');
    const label = document.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || t('Qyteti');
    toggle.setAttribute('aria-label', label);
    toggle.innerHTML = '<span class="hf-city-current"></span><i class="bi bi-chevron-down" aria-hidden="true"></i>';
    wrapper.appendChild(toggle);
    const menu = document.createElement('div');
    menu.className = 'hf-city-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', label);
    wrapper.appendChild(menu);
    const current = toggle.querySelector('.hf-city-current');
    const sync = () => {
      const selected = select.options[select.selectedIndex];
      current.textContent = selected?.textContent.trim() || t('Zgjidhni qytetin');
      menu.querySelectorAll('.hf-city-option').forEach((item) => {
        const active = item.dataset.cityValue === select.value;
        item.classList.toggle('is-selected', active);
        item.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    };
    Array.from(select.options).forEach((option, index) => {
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'hf-city-option';
      item.setAttribute('role', 'option');
      item.dataset.cityValue = option.value;
      item.innerHTML = `${index === 0 ? '' : '<i class="bi bi-geo-alt" aria-hidden="true"></i>'}<span>${escapeHtml(option.textContent.trim())}</span>`;
      item.addEventListener('click', () => {
        select.value = option.value;
        sync();
        toggle.setAttribute('aria-expanded', 'false');
        menu.classList.remove('is-open');
        select.dispatchEvent(new Event('change', { bubbles: true }));
      });
      menu.appendChild(item);
    });
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      document.querySelectorAll('.hf-city-menu.is-open').forEach((other) => other.classList.remove('is-open'));
      document.querySelectorAll('.hf-city-toggle[aria-expanded="true"]').forEach((other) => other.setAttribute('aria-expanded', 'false'));
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      menu.classList.toggle('is-open', open);
    });
    select.addEventListener('change', sync);
    sync();
  });
  document.addEventListener('click', (event) => {
    if (event.target.closest('.hf-city-dropdown')) return;
    document.querySelectorAll('.hf-city-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
    document.querySelectorAll('.hf-city-toggle[aria-expanded="true"]').forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.hf-city-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
    document.querySelectorAll('.hf-city-toggle[aria-expanded="true"]').forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
  });

  /* ---------- Zgjedhësi i kategorisë ---------- */
  // E njëjta menu për select[name="kategoria"] jashtë filtrit të kërkimit; ikona zgjidhet sipas emrit
  const categoryIcons = [
    ['elektr', 'lightning-charge'], ['electric', 'lightning-charge'], ['hidraul', 'droplet-half'], ['plumb', 'droplet-half'], ['piktor', 'brush'], ['paint', 'brush'],
    ['murator', 'bricks'], ['mason', 'bricks'], ['mobil', 'box'], ['furniture', 'box'], ['klimatiz', 'thermometer-sun'], ['air cond', 'thermometer-sun'], ['hvac', 'thermometer-sun'],
    ['renov', 'house-gear'], ['pastrim', 'stars'], ['clean', 'stars'], ['marangoz', 'tree'], ['carpent', 'tree'],
  ];
  document.querySelectorAll('select[name="kategoria"]:not(.hf-category-select-source)').forEach((select) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'hf-category-dropdown hf-category-generic';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    select.classList.add('hf-category-select-source');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'hf-category-toggle';
    toggle.setAttribute('aria-haspopup', 'listbox');
    toggle.setAttribute('aria-expanded', 'false');
    const label = document.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || t('Kategoria');
    toggle.setAttribute('aria-label', label);
    toggle.innerHTML = '<span class="hf-category-current"></span><i class="bi bi-chevron-down" aria-hidden="true"></i>';
    wrapper.appendChild(toggle);
    const menu = document.createElement('div');
    menu.className = 'hf-category-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', label);
    wrapper.appendChild(menu);
    const current = toggle.querySelector('.hf-category-current');
    const sync = () => {
      current.textContent = select.options[select.selectedIndex]?.textContent.trim() || t('Zgjidhni kategorinë');
      menu.querySelectorAll('.hf-category-option').forEach((item) => {
        const active = item.dataset.categoryValue === select.value;
        item.classList.toggle('is-selected', active);
        item.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    };
    Array.from(select.options).forEach((option) => {
      const name = option.textContent.trim().toLowerCase();
      const iconKey = categoryIcons.find(([prefix]) => name.includes(prefix))?.[1];
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'hf-category-option';
      item.setAttribute('role', 'option');
      item.dataset.categoryValue = option.value;
      item.innerHTML = `${iconKey ? `<i class="bi bi-${iconKey}" aria-hidden="true"></i>` : ''}<span>${escapeHtml(option.textContent.trim())}</span>`;
      item.addEventListener('click', () => {
        select.value = option.value;
        sync();
        toggle.setAttribute('aria-expanded', 'false');
        menu.classList.remove('is-open');
        select.dispatchEvent(new Event('change', { bubbles: true }));
      });
      menu.appendChild(item);
    });
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      document.querySelectorAll('.hf-category-menu.is-open').forEach((other) => other.classList.remove('is-open'));
      document.querySelectorAll('.hf-category-toggle[aria-expanded="true"]').forEach((other) => other.setAttribute('aria-expanded', 'false'));
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      menu.classList.toggle('is-open', open);
    });
    select.addEventListener('change', sync);
    sync();
  });
  document.addEventListener('click', (event) => {
    if (event.target.closest('.hf-category-dropdown')) return;
    document.querySelectorAll('.hf-category-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
    document.querySelectorAll('.hf-category-toggle[aria-expanded="true"]').forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.hf-category-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
    document.querySelectorAll('.hf-category-toggle[aria-expanded="true"]').forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
  });

  /* ---------- Navbar: hije kur bëhet scroll ---------- */
  const nav = document.querySelector('.hf-navbar');
  if (nav) {
    const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Animacione hyrëse (IntersectionObserver) ---------- */
  const revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -20px 0px' });
    revealEls.forEach((el, i) => {
      el.style.transitionDelay = `${Math.min(i % 6, 5) * 50}ms`;
      io.observe(el);
    });
    // Siguri: mos lër asnjë element të fshehur pas 600 ms nëse është afër viewport-it
    setTimeout(() => {
      revealEls.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight + 100) el.classList.add('is-visible');
      });
    }, 600);
  } else {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  }

  /* ---------- Konfirmimi i veprimeve ---------- */
  // Kap vetëm formularët me data-confirm (jo butonat)
  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (!form || form.dataset.confirmed === 'yes') return;
    event.preventDefault();
    const overlay = document.createElement('div');
    overlay.className = 'hf-confirm-overlay';
    overlay.innerHTML = `<section class="hf-confirm-box" role="dialog" aria-modal="true"><h2>${escapeHtml(t('Konfirmo veprimin'))}</h2><p>${escapeHtml(form.dataset.confirm || t('Jeni i sigurt?'))}</p><div class="hf-confirm-actions"><button type="button" class="btn btn-hf-outline" data-cancel>${escapeHtml(t('Anulo'))}</button><button type="button" class="btn btn-hf-danger" data-accept>${escapeHtml(t('Vazhdo'))}</button></div></section>`;
    document.body.appendChild(overlay);
    const close = () => overlay.remove();
    overlay.addEventListener('click', (e) => { if (e.target === overlay || e.target.closest('[data-cancel]')) close(); });
    overlay.querySelector('[data-accept]').addEventListener('click', () => { close(); form.dataset.confirmed = 'yes'; form.requestSubmit(); });
  });

  /* ---------- Sidebar mobile ---------- */
  document.querySelectorAll('[data-toggle-sidebar]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const sb = document.getElementById('hfSidebar');
      const bd = document.getElementById('hfSidebarBackdrop');
      const open = sb?.classList.toggle('is-open') ?? false;
      bd?.classList.toggle('is-open', open);
    });
  });

  /* ---------- Shfaq/fshih fjalëkalimin ---------- */
  document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePass);
      if (!input) return;
      const showing = input.type === 'password';
      input.type = showing ? 'text' : 'password';
      const icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !showing);
        icon.classList.toggle('bi-eye-slash', showing);
      } else {
        btn.textContent = showing ? t('Fshih') : t('Shfaq');
      }
    });
  });

  /* ---------- Parapamja e imazhit të ngarkuar ---------- */
  document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      const img = document.getElementById(input.dataset.preview);
      if (!file || !img) return;
      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
        toast(t('Zgjidhni një imazh JPG, PNG ose WEBP.'), 'danger');
        input.value = '';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        toast(t('Imazhi duhet të jetë më i vogël se 2 MB.'), 'danger');
        input.value = '';
        return;
      }
      img.src = URL.createObjectURL(file);
    });
  });

  /* ---------- Formularët: data minimale ---------- */
  document.querySelectorAll('input[type="date"][data-min-today]').forEach((el) => {
    el.min = new Date().toISOString().slice(0, 10);
  });

  /* ---------- Të preferuarit (AJAX) ---------- */
  document.addEventListener('click', async (event) => {
    const btn = event.target.closest('[data-fav-id]');
    if (!btn) return;
    event.preventDefault();
    btn.disabled = true;
    try {
      const data = await postJson(api('preferenca.php'), { action: 'favorite', mjeshtri_id: btn.dataset.favId });
      if (data.redirect) { window.location.href = (HF.base || '') + '/' + data.redirect; return; }
      if (!data.ok) { toast(data.message || t('Ndodhi një gabim.'), 'danger'); return; }
      const active = !!data.active;
      btn.classList.toggle('is-active', active);
      if (btn.classList.contains('btn')) btn.classList.toggle('text-danger', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      const icon = btn.querySelector('i');
      if (icon) icon.className = active ? 'bi bi-heart-fill' : 'bi bi-heart';
      const label = btn.querySelector('[data-fav-label]');
      if (label) label.textContent = active ? t('I preferuar') : t('Preferoj');
      btn.title = active ? t('Hiqe nga të preferuarit') : t('Shto te të preferuarit');
      toast(data.message);
    } catch {
      toast(t('Lidhja me serverin dështoi.'), 'danger');
    } finally {
      btn.disabled = false;
    }
  });

  /* ---------- Njoftimet (zile + badge) ---------- */
  // Lista ngarkohet kur hapet menuja; numri i palexuarve rifreskohet çdo 60 sekonda
  const bell = document.getElementById('hfBell');
  const bellList = document.getElementById('hfBellList');
  const bellDot = document.getElementById('hfBellDot');
  const renderNotifications = (items) => {
    if (!bellList) return;
    if (!items.length) {
      bellList.innerHTML = `<div class="p-4 text-center text-secondary small">${t('Nuk keni njoftime të reja.')}</div>`;
      return;
    }
    bellList.innerHTML = items.map((n) => `
      <a class="hf-notif-item ${Number(n.Lexuar) === 0 ? 'is-unread' : ''}" href="${escapeHtml((HF.base || '') + '/' + (n.Lidhja || 'index.php'))}" data-notif-id="${escapeHtml(n.ID_Njoftimi)}">
        <strong>${escapeHtml(n.Titulli)}</strong>
        <span class="small d-block text-secondary">${escapeHtml(n.Permbajtja || '')}</span>
        <small>${escapeHtml(n.Koha)}</small>
      </a>`).join('');
  };
  const updateDot = (count) => {
    if (!bellDot) return;
    bellDot.textContent = count;
    bellDot.classList.toggle('d-none', Number(count) === 0);
  };
  if (bell) {
    bell.addEventListener('show.bs.dropdown', async () => {
      try {
        const data = await getJson(api('njoftimet.php?action=list'));
        if (data.ok) { renderNotifications(data.items); updateDot(data.unread); }
      } catch { /* heshtim: njoftimet nuk janë kritike */ }
    });
  }
  bellList?.addEventListener('click', (e) => {
    const item = e.target.closest('[data-notif-id]');
    if (!item || !item.classList.contains('is-unread')) return;
    postJson(api('njoftimet.php'), { action: 'mark_one', id: item.dataset.notifId }).catch(() => {});
  });
  document.getElementById('hfMarkRead')?.addEventListener('click', async (e) => {
    e.preventDefault();
    const data = await postJson(api('njoftimet.php'), { action: 'mark_all' });
    if (data.ok) {
      updateDot(0);
      document.querySelectorAll('.hf-notif-item').forEach((el) => el.classList.remove('is-unread'));
    }
  });
  if (bellDot) {
    setInterval(async () => {
      try {
        const data = await getJson(api('njoftimet.php?action=count'));
        if (data.ok) updateDot(data.unread);
      } catch { /* pa efekt */ }
    }, 60000);
  }

  /* ---------- Kërkimi AJAX (faqja kerko.php) ---------- */
  const searchForm = document.getElementById('searchForm');
  const results = document.getElementById('results');
  if (searchForm && results) {
    let timer = null;
    const categorySelect = document.getElementById('fKat');
    const categoryCurrent = searchForm.querySelector('.hf-category-current');
    // Përputh menunë e kategorisë me vlerën e select-it
    const syncCategoryPicker = () => {
      if (!categorySelect || !categoryCurrent) return;
      const selected = categorySelect.options[categorySelect.selectedIndex];
      categoryCurrent.textContent = categorySelect.value === '0' ? t('Të gjitha shërbimet') : (selected?.textContent.trim() || t('Të gjitha shërbimet'));
      searchForm.querySelectorAll('.hf-category-option').forEach((option) => {
        const active = option.dataset.categoryValue === categorySelect.value;
        option.classList.toggle('is-selected', active);
        option.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    };
    syncCategoryPicker();
    searchForm.querySelectorAll('.hf-category-option').forEach((option) => {
      option.addEventListener('click', () => {
        if (!categorySelect) return;
        categorySelect.value = option.dataset.categoryValue || '0';
        syncCategoryPicker();
        categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
    // Dërgon filtrat te api/kerko.php, zëvendëson rezultatet dhe përditëson URL-në
    const runSearch = async (page = 1, clearPrefs = false) => {
      const fd = new FormData(searchForm);
      const params = new URLSearchParams();
      fd.forEach((value, key) => {
        const str = String(value).trim();
        if (str !== '' && str !== '0') params.set(key, str);
      });
      if (page > 1) params.set('page', String(page));
      const apiParams = new URLSearchParams(params);
      if (clearPrefs) apiParams.set('clear', '1');

      results.classList.add('hf-loading');
      try {
        const data = await getJson(api('kerko.php?' + apiParams.toString()));
        if (!data.ok) { toast(data.message || t('Kërkimi dështoi.'), 'danger'); return; }
        results.innerHTML = data.html;
        const countEl = document.getElementById('resultCount');
        const labelEl = document.getElementById('resultLabel');
        if (countEl) countEl.textContent = data.total;
        if (labelEl) labelEl.textContent = data.total === 1 ? t('mjeshtër u gjet') : t('mjeshtra u gjetën');
        const qs = params.toString();
        history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
        results.querySelectorAll('.reveal').forEach((el) => el.classList.add('is-visible'));
        if (clearPrefs) document.getElementById('prefBanner')?.remove();
      } catch {
        toast(t('Kërkimi AJAX dështoi. Provoni përsëri.'), 'danger');
      } finally {
        results.classList.remove('hf-loading');
      }
    };
    // Fushat e tekstit kërkojnë 320 ms pas shkrimit; select-et dhe checkbox-et menjëherë
    searchForm.addEventListener('input', (e) => {
      if (e.target.matches('[data-live]')) {
        clearTimeout(timer);
        timer = setTimeout(() => runSearch(1), 320);
      }
    });
    searchForm.addEventListener('change', (e) => {
      if (e.target === categorySelect) syncCategoryPicker();
      if (e.target.matches('select, input[type="checkbox"]')) runSearch(1);
    });
    searchForm.addEventListener('submit', (e) => { e.preventDefault(); runSearch(1); });
    // Paginimi pa ringarkim të faqes
    results.addEventListener('click', (e) => {
      const link = e.target.closest('[data-page]');
      if (!link || link.closest('.disabled')) return;
      e.preventDefault();
      runSearch(Number(link.dataset.page));
      results.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    // Butoni "Pastro": zbraz filtrat dhe preferencat e ruajtura
    document.getElementById('clearFilters')?.addEventListener('click', () => {
      searchForm.querySelectorAll('input[type="text"], input[type="number"], input:not([type])').forEach((el) => { el.value = ''; });
      searchForm.querySelectorAll('input[type="checkbox"]').forEach((el) => { el.checked = false; });
      searchForm.querySelectorAll('select').forEach((el) => { el.selectedIndex = 0; });
      // Menutë e qytetit dhe kategorisë rifreskojnë tekstin (pa bubbles, që kërkimi të niset vetëm një herë)
      searchForm.querySelectorAll('select').forEach((el) => el.dispatchEvent(new Event('change')));
      syncCategoryPicker();
      runSearch(1, true);
    });
  }

  /* ---------- Mesazhet (AJAX + polling) ---------- */
  const chat = document.getElementById('chatBox');
  if (chat) {
    const withId = Number(chat.dataset.with || 0);
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    let lastId = Number(chat.dataset.last || 0);
    // HTML-ja e një mesazhi (✓ i dërguar, ✓✓ i lexuar)
    const bubble = (m) => {
      const mine = Number(m.ID_Derguesi) === Number(chat.dataset.me);
      const timeLabel = m.KohaFormatuar || m.KrijuarMe;
      return `<div class="hf-bubble ${mine ? 'mine' : 'theirs'}"><p>${escapeHtml(m.Permbajtja)}</p><small>${escapeHtml(timeLabel)}${mine ? (Number(m.Lexuar) === 1 ? ' · ✓✓' : ' · ✓') : ''}</small></div>`;
    };
    // Shton vetëm mesazhet e reja dhe zbret në fund kur duhet
    const appendMessages = (items) => {
      const fresh = items.filter((m) => Number(m.ID_Mesazhi) > lastId);
      if (!fresh.length) return;
      chat.querySelector('[data-chat-empty]')?.remove();
      const atBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 80;
      chat.insertAdjacentHTML('beforeend', fresh.map(bubble).join(''));
      fresh.forEach((m) => { lastId = Math.max(lastId, Number(m.ID_Mesazhi)); });
      if (atBottom || fresh.some((m) => Number(m.ID_Derguesi) === Number(chat.dataset.me))) {
        chat.scrollTop = chat.scrollHeight;
      }
    };
    chat.scrollTop = chat.scrollHeight;
    // Mesazhet e reja kontrollohen çdo 4 sekonda
    const poll = async () => {
      if (!withId) return;
      try {
        const data = await getJson(api(`mesazhet.php?action=poll&with=${withId}&after=${lastId}`));
        if (data.ok) appendMessages(data.items);
      } catch { /* do të provohet sërish */ }
    };
    if (withId) setInterval(poll, 4000);
    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = input.value.trim();
      if (!text) return;
      const btn = form.querySelector('button[type="submit"]');
      btn.disabled = true;
      try {
        const data = await postJson(api('mesazhet.php'), { action: 'send', to: withId, message: text });
        if (data.ok) { input.value = ''; appendMessages(data.items || []); input.focus(); }
        else toast(data.message || t('Mesazhi nuk u dërgua.'), 'danger');
      } catch {
        toast(t('Mesazhi nuk u dërgua. Kontrolloni lidhjen.'), 'danger');
      } finally {
        btn.disabled = false;
      }
    });
    input?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
    });
  }

  /* ---------- Lightbox për galerinë e portofolit ---------- */
  document.addEventListener('click', (e) => {
    const fig = e.target.closest('[data-lightbox-src]');
    if (!fig || !window.bootstrap) return;
    const modalEl = document.getElementById('hfLightbox');
    if (!modalEl) return;
    modalEl.querySelector('#hfLightboxImg').src = fig.dataset.lightboxSrc;
    modalEl.querySelector('#hfLightboxImg').alt = fig.dataset.lightboxTitle || t('Foto e portofolit');
    modalEl.querySelector('#hfLightboxTitle').textContent = fig.dataset.lightboxTitle || '';
    modalEl.querySelector('#hfLightboxDesc').textContent = fig.dataset.lightboxDesc || '';
    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  /* ---------- Zgjedhja e yjeve (vlerësimi) ---------- */
  document.querySelectorAll('.hf-star-input').forEach((wrap) => {
    wrap.querySelectorAll('input').forEach((radio) => radio.addEventListener('change', () => {
      wrap.dataset.value = radio.value;
    }));
  });

  /* ---------- Pëlqimi për cookies ---------- */
  const cookieBanner = document.getElementById('hfCookieBanner');
  cookieBanner?.querySelectorAll('[data-cookie-consent]').forEach((button) => {
    button.addEventListener('click', () => {
      const choice = button.dataset.cookieConsent === 'all' ? 'all' : 'necessary';
      const secure = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = `hf_cookie_consent=${choice}; Max-Age=15552000; Path=/; SameSite=Lax${secure}`;
      cookieBanner.remove();
      if (choice === 'necessary') window.location.reload();
    });
  });

  // Funksione të arritshme nga skriptet e faqeve
  window.HFUI = { toast, postJson, getJson };
})();
