// Автоматический прогон тест-кейсов против сервера (Node.js 18+).
// Запуск: node run-tests.js [host]  -> результаты в results.json
const fs = require('fs');
const path = require('path');
const cases = require('./cases');

const HOST = process.argv[2] || 'http://k-kizima.xn--80ahdri7a.site/api';
const vars = {admin_password: process.env.SNT_ADMIN_PASSWORD || ''};
if (!vars.admin_password) console.log('Внимание: не задана переменная окружения SNT_ADMIN_PASSWORD — вход администратора не пройдёт.');

const subst = s => typeof s === 'string' ? s.replace(/\{\{(\w+)\}\}/g, (_, k) => vars[k] ?? '') : s;
const deep = o => JSON.parse(JSON.stringify(o), (k, v) => subst(v));
// В отчёт пароль администратора не попадает: он заменяется звёздочками.
const mask = o => JSON.parse(JSON.stringify(o), (k, v) => typeof v === 'string'
  ? v.replace(/\{\{(\w+)\}\}/g, (_, n) => n === 'admin_password' ? '********' : (vars[n] ?? '')) : v);
const pick = (obj, p) => p.split('.').reduce((a, k) => a == null ? a : a[k], obj);

(async () => {
  const results = [];
  for (const c of cases) {
    const url = HOST + subst(c.path);
    const headers = {};
    let body;
    if (c.token) headers.Authorization = 'Bearer ' + (vars[c.token] || '');
    if (c.json) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(deep(c.json));
    } else if (c.form) {
      body = new FormData();
      for (const [k, v] of Object.entries(c.form)) {
        if (typeof v === 'object') {
          const buf = fs.readFileSync(path.join(__dirname, v.file));
          body.append(k, new Blob([buf]), path.basename(v.file));
        } else body.append(k, subst(v));
      }
    }
    const res = await fetch(url, {method: c.method, headers, body});
    const text = await res.text();
    let json = null;
    try { json = text ? JSON.parse(text) : null; } catch (e) {}
    for (const [name, p] of Object.entries(c.save || {})) {
      if (res.status === c.expect && json) vars[name] = pick(json, p);
    }
    const ok = res.status === c.expect;
    results.push({...c, url: url.replace(HOST, '{host}'), sentJson: c.json ? mask(c.json) : undefined,
      sentForm: c.form ? mask(c.form) : undefined, status: res.status, response: json ?? text, ok});
    console.log(`${ok ? 'OK  ' : 'FAIL'} ${res.status} (ожид. ${c.expect}) ${c.method} ${c.path} — ${c.name}`);
    if (!ok) console.log('     ', text.slice(0, 400));
  }
  fs.writeFileSync(path.join(__dirname, 'results.json'), JSON.stringify(results, null, 2));
  const failed = results.filter(r => !r.ok).length;
  console.log(`\nВсего: ${results.length}, успешно: ${results.length - failed}, ошибок: ${failed}`);
})();
