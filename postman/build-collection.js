// Сборка Postman-коллекции (формат v2.1) из cases.js
// Запуск: node build-collection.js
const fs = require('fs');
const path = require('path');
const cases = require('./cases');

const HOST = 'http://k-kizima.xn--80ahdri7a.site/api';
const folders = {};

function testScript(c) {
  const lines = [
    `pm.test("Статус-код ${c.expect}", function () { pm.response.to.have.status(${c.expect}); });`,
  ];
  if (c.expect !== 204) {
    lines.push('pm.test("Ответ в формате JSON", function () { pm.response.to.be.json; });');
  }
  if (c.expect >= 400) {
    lines.push(`pm.test("Тело содержит error.code = ${c.expect}", function () { pm.expect(pm.response.json().error.code).to.eql(${c.expect}); });`);
  }
  for (const [name, p] of Object.entries(c.save || {})) {
    const expr = 'pm.response.json().' + p;
    lines.push(`if (pm.response.code === ${c.expect}) { pm.collectionVariables.set("${name}", ${expr}); }`);
  }
  return lines;
}

for (const c of cases) {
  const [rawPath, query] = c.path.split('?');
  const header = [];
  const request = {method: c.method, header, url: {
    raw: '{{host}}' + c.path,
    host: ['{{host}}'],
    path: rawPath.replace(/^\//, '').split('/'),
  }};
  if (query) {
    request.url.query = query.split('&').map(kv => {
      const [key, value] = kv.split('=');
      return {key, value};
    });
  }
  if (c.token) {
    request.auth = {type: 'bearer', bearer: [{key: 'token', value: `{{${c.token}}}`, type: 'string'}]};
  } else {
    request.auth = {type: 'noauth'};
  }
  if (c.json) {
    header.push({key: 'Content-Type', value: 'application/json'});
    request.body = {mode: 'raw', raw: JSON.stringify(c.json, null, 2), options: {raw: {language: 'json'}}};
  } else if (c.form) {
    request.body = {mode: 'formdata', formdata: Object.entries(c.form).map(([key, v]) =>
      typeof v === 'object' ? {key, type: 'file', src: v.file} : {key, value: String(v), type: 'text'})};
  }
  const item = {
    name: c.name,
    event: [{listen: 'test', script: {type: 'text/javascript', exec: testScript(c)}}],
    request,
    response: [],
  };
  (folders[c.folder] = folders[c.folder] || []).push(item);
}

const collection = {
  info: {
    name: 'REST API СНТ',
    description: 'Тестирование REST API «Садовое некоммерческое товарищество (СНТ)». ' +
      'Запросы выполняются последовательно (Run collection): идентификаторы и токены ' +
      'сохраняются в переменные коллекции. Перед прогоном база данных должна быть ' +
      'восстановлена из db/snt.sql. Файлы для загрузки находятся в папке postman/files.',
    schema: 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
  },
  item: Object.entries(folders).map(([name, item]) => ({name, item})),
  variable: [
    {key: 'host', value: HOST},
    {key: 'admin_password', value: process.env.SNT_ADMIN_PASSWORD || ''},
    {key: 'admin_token', value: ''},
    {key: 'user_token', value: ''},
    {key: 'user2_token', value: ''},
  ],
};

// Для прогона в Postman запросы должны идти в порядке cases.js, поэтому
// дополнительно формируется плоская коллекция для Collection Runner.
const flat = JSON.parse(JSON.stringify(collection));
flat.info.name = 'REST API СНТ — сценарий прогона';
flat.item = [];
for (const c of cases) {
  const f = collection.item.find(x => x.name === c.folder);
  flat.item.push(f.item.find(i => i.name === c.name));
}

fs.writeFileSync(path.join(__dirname, 'SNT.postman_collection.json'), JSON.stringify(collection, null, 2));
fs.writeFileSync(path.join(__dirname, 'SNT-run.postman_collection.json'), JSON.stringify(flat, null, 2));
console.log('Запросов:', cases.length, 'папок:', collection.item.length);
