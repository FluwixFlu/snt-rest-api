/* СНТ «Рябинка» — общий код страниц: запросы к REST API, авторизация, шапка и подвал */
(function () {
  'use strict';

  // Адрес REST API: корневой .htaccess переадресует запросы в папку api
  var API_BASE = '/api/';
  var TOKEN_KEY = 'snt_token';
  var ROLE_KEY = 'snt_role';
  var MONTHS = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа',
    'сентября', 'октября', 'ноября', 'декабря'];

  var CATEGORY_IMAGES = {
    'Новости': 'static/img/garden.jpg',
    'Собрания': 'static/img/street.jpg',
    'Ремонтные работы': 'static/img/road.jpg',
    'Объявления': 'static/img/power.jpg'
  };

  var LOGO = '<svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true"><rect width="36" height="36" rx="10" fill="#2F6B46"></rect>' +
    '<path d="M11 25c0-8 6-13 14-14-1 8-6 14-14 14zm0 0l7-7" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function parseDate(value) {
    if (!value) return null;
    var m = String(value).match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);
    if (!m) return null;
    return new Date(+m[1], +m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0));
  }

  /** «6 декабря 2026» */
  function dateLong(value) {
    var d = parseDate(value);
    return d ? d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear() : '';
  }

  /** «06.12.2026» */
  function dateShort(value) {
    var d = parseDate(value);
    if (!d) return '';
    return ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + '.' + d.getFullYear();
  }

  function money(value) {
    var n = Math.round(Number(value) * 100) / 100;
    var parts = n.toFixed(n % 1 ? 2 : 0).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    return parts.join(',') + ' ₽';
  }

  function number(value) {
    return String(Math.round(Number(value) * 100) / 100).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  }

  function today() {
    var d = new Date();
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
  }

  function initials(first, last) {
    return ((first || ' ')[0] + (last || ' ')[0]).trim().toUpperCase();
  }

  function postImage(post) {
    if (post.image) return post.image;
    var name = post.category && post.category.name;
    return CATEGORY_IMAGES[name] || 'static/img/garden.jpg';
  }

  /** Текст ошибки из ответа API: {error: {message, errors: {поле: [..] | '..'}}} */
  function errorText(res) {
    var err = res && res.data && res.data.error;
    if (!err) return 'Не удалось выполнить запрос. Проверьте подключение к интернету.';
    var list = [];
    var errors = err.errors || {};
    Object.keys(errors).forEach(function (key) {
      var v = errors[key];
      list = list.concat(Array.isArray(v) ? v : [v]);
    });
    return list.length ? list.join(' ') : (err.message || 'Ошибка ' + err.code);
  }

  /** Ошибки по полям — подсвечивает поля формы с атрибутом name */
  function showFieldErrors(form, res) {
    clearFieldErrors(form);
    var errors = (res && res.data && res.data.error && res.data.error.errors) || {};
    var shown = false;
    Object.keys(errors).forEach(function (key) {
      var alias = { photoFile: 'photo', imageFile: 'image', attachment: 'file' }[key] || key;
      var input = form.querySelector('[name="' + alias + '"]');
      if (!input) return;
      var label = input.closest('.field');
      if (!label) return;
      label.classList.add('invalid');
      var msg = document.createElement('span');
      msg.className = 'err';
      var v = errors[key];
      msg.textContent = Array.isArray(v) ? v.join(' ') : v;
      label.appendChild(msg);
      shown = true;
    });
    return shown;
  }

  function clearFieldErrors(form) {
    form.querySelectorAll('.field.invalid').forEach(function (el) { el.classList.remove('invalid'); });
    form.querySelectorAll('.field .err').forEach(function (el) { el.remove(); });
  }

  /**
   * Запрос к API. body: объект (отправляется как JSON) или FormData.
   * Возвращает {status, ok, data}.
   */
  function api(method, path, body) {
    var headers = { 'Accept': 'application/json' };
    var token = localStorage.getItem(TOKEN_KEY);
    if (token) headers['Authorization'] = 'Bearer ' + token;
    var init = { method: method, headers: headers };
    if (body instanceof FormData) {
      init.body = body;
    } else if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify(body);
    }
    return fetch(API_BASE + path, init).then(function (response) {
      return response.text().then(function (text) {
        var data = null;
        try { data = text ? JSON.parse(text) : null; } catch (e) { data = null; }
        if (response.status === 401 && token && path !== 'login') {
          logoutLocal();
          location.href = 'login.html?expired=1';
        }
        return { status: response.status, ok: response.ok, data: data };
      });
    }, function () {
      return { status: 0, ok: false, data: null };
    });
  }

  function login(token, role) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(ROLE_KEY, role);
  }

  function logoutLocal() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(ROLE_KEY);
  }

  function logout() {
    var done = function () { logoutLocal(); location.href = './'; };
    if (!localStorage.getItem(TOKEN_KEY)) return done();
    api('POST', 'logout').then(done, done);
  }

  function isLogged() { return !!localStorage.getItem(TOKEN_KEY); }
  function role() { return localStorage.getItem(ROLE_KEY); }
  function homeLink() { return role() === 'admin' ? 'admin.html' : 'cabinet.html'; }

  /** Страница только для вошедших; needAdmin — только для правления */
  function requireLogin(needAdmin) {
    if (!isLogged()) { location.replace('login.html'); return false; }
    if (needAdmin && role() !== 'admin') { location.replace('cabinet.html'); return false; }
    return true;
  }

  function toast(text) {
    var el = document.createElement('div');
    el.className = 'toast';
    el.setAttribute('role', 'status');
    el.textContent = text;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 3200);
  }

  /** Публичная шапка */
  function renderPublicHeader(active) {
    var el = document.getElementById('site-header');
    if (!el) return;
    var links = [['./', 'Главная'], ['news.html', 'Новости'], ['about.html', 'О товариществе'], ['about.html#contacts', 'Контакты']];
    var nav = links.map(function (l) {
      return '<a href="' + l[0] + '"' + (l[0] === active ? ' aria-current="page"' : '') + '>' + l[1] + '</a>';
    }).join('');
    var account = isLogged()
      ? '<a class="btn" href="' + homeLink() + '">' + (role() === 'admin' ? 'Панель правления' : 'Личный кабинет') + '</a>'
      : '<a class="btn" href="login.html">Личный кабинет</a>';
    el.className = 'site-header';
    el.innerHTML = '<div class="wrap"><a class="brand" href="./">' + LOGO + '<span>СНТ «Рябинка»</span></a>' +
      '<nav class="site-nav" aria-label="Основное меню">' + nav + '</nav>' + account + '</div>';
  }

  /** Шапка кабинета и панели правления */
  function renderPrivateHeader(title, dark) {
    var el = document.getElementById('site-header');
    if (!el) return;
    el.className = 'site-header' + (dark ? ' dark' : '');
    el.innerHTML = '<div class="wrap"><a class="brand" href="./">' + LOGO + '<span>СНТ «Рябинка»</span></a>' +
      '<span class="muted" style="flex:1 1 auto">' + esc(title) + '</span>' +
      '<div class="userbox"><span class="avatar sm" id="hdr-ava" aria-hidden="true"></span><span class="who" id="hdr-name"></span>' +
      '<button type="button" class="btn ghost" id="hdr-logout"' + (dark ? ' style="color:#FFFFFF"' : '') + '>Выйти</button></div></div>';
    document.getElementById('hdr-logout').addEventListener('click', logout);
  }

  function setHeaderUser(user) {
    var ava = document.getElementById('hdr-ava');
    var name = document.getElementById('hdr-name');
    if (name) name.textContent = user.first_name + ' ' + user.last_name;
    if (ava) setAvatar(ava, user);
  }

  function setAvatar(el, user) {
    if (user.photo) {
      el.style.backgroundImage = 'url("' + user.photo + '")';
      el.textContent = '';
    } else {
      el.style.backgroundImage = '';
      el.textContent = initials(user.first_name, user.last_name);
    }
  }

  function renderFooter() {
    var el = document.getElementById('site-footer');
    if (!el) return;
    el.className = 'site-footer';
    el.innerHTML = '<div class="wrap"><span>© СНТ «Рябинка», ИНН 5044012345</span>' +
      '<span>Московская обл., д. Берёзки · <a href="tel:+79991234567">+7 (999) 123-45-67</a> · ' +
      '<a href="mailto:pravlenie@snt-ryabinka.ru">pravlenie@snt-ryabinka.ru</a></span>' +
      '<span>Фото: Wikimedia Commons (CC0) · <a href="/api/docs">REST API</a></span></div>';
  }

  /** Подсветка пункта бокового меню при прокрутке */
  function trackSidenav() {
    var links = Array.prototype.slice.call(document.querySelectorAll('.sidenav a[href^="#"]'));
    if (!links.length || !('IntersectionObserver' in window)) return;
    var map = {};
    links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting && map[e.target.id]) {
          links.forEach(function (a) { a.classList.remove('active'); });
          map[e.target.id].classList.add('active');
        }
      });
    }, { rootMargin: '-90px 0px -60% 0px' });
    Object.keys(map).forEach(function (id) {
      var s = document.getElementById(id);
      if (s) obs.observe(s);
    });
  }

  window.SNT = {
    api: api, esc: esc, dateLong: dateLong, dateShort: dateShort, money: money, number: number,
    today: today, initials: initials, postImage: postImage, errorText: errorText,
    showFieldErrors: showFieldErrors, clearFieldErrors: clearFieldErrors,
    login: login, logout: logout, isLogged: isLogged, role: role, homeLink: homeLink,
    requireLogin: requireLogin, toast: toast,
    renderPublicHeader: renderPublicHeader, renderPrivateHeader: renderPrivateHeader,
    setHeaderUser: setHeaderUser, setAvatar: setAvatar, renderFooter: renderFooter, trackSidenav: trackSidenav,
    PAYMENT_TYPES: { membership: 'Членский', target: 'Целевой', electricity: 'Электроэнергия' },
    PAYMENT_STATUS: {
      'new': ['Не оплачен', 'amber'], paid: ['Оплачен', 'blue'], confirmed: ['Подтверждён', '']
    },
    APPEAL_STATUS: { 'new': ['Новое', 'amber'], in_work: ['В работе', 'blue'], closed: ['Закрыто', ''] }
  };
})();
