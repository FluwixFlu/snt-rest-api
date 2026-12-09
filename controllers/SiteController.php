<?php

namespace app\controllers;

use app\models\Category;
use app\models\Plot;
use app\models\Post;
use app\models\User;
use Yii;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\Response;

/**
 * Корневой адрес API: описание сервиса.
 * Браузеру (Accept: text/html) отдаётся оформленная страница,
 * остальным клиентам (Postman, приложения) — JSON.
 */
class SiteController extends FunctionController
{
    const SOURCE = 'https://github.com/FluwixFlu/snt-rest-api';

    /** Описание сервиса доступно без токена */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['authenticator']);
        // Браузер может запросить только HTML — разрешаем этот формат
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_HTML;
        return $behaviors;
    }

    /**
     * Список ресурсов API: раздел => [метод, адрес, назначение, доступ]
     */
    public static function endpoints()
    {
        return [
            'Пользователи' => [
                ['POST', '/register', 'Регистрация садовода', 'Гость'],
                ['POST', '/login', 'Вход, получение токена', 'Гость'],
                ['POST', '/logout', 'Выход, аннулирование токена', 'Авторизованный'],
                ['GET', '/profile', 'Профиль и участки пользователя', 'Авторизованный'],
                ['POST', '/profile/photo', 'Загрузка фотографии профиля', 'Авторизованный'],
                ['GET', '/users', 'Список пользователей, поиск', 'Администратор'],
                ['PATCH', '/users/{id}/role', 'Назначение роли', 'Администратор'],
            ],
            'Участки' => [
                ['GET', '/plots', 'Список участков (садовод — только свои)', 'Авторизованный'],
                ['GET', '/plots/{id}', 'Просмотр участка', 'Владелец, администратор'],
                ['POST', '/plots', 'Добавление участка', 'Администратор'],
                ['PATCH', '/plots/{id}', 'Изменение участка', 'Администратор'],
                ['DELETE', '/plots/{id}', 'Удаление участка', 'Администратор'],
            ],
            'Категории' => [
                ['GET', '/categories', 'Список категорий', 'Все'],
                ['POST', '/categories', 'Создание категории', 'Администратор'],
                ['DELETE', '/categories/{id}', 'Удаление пустой категории', 'Администратор'],
            ],
            'Новости и объявления' => [
                ['GET', '/posts', 'Лента: фильтр, поиск, сортировка, страницы', 'Все'],
                ['GET', '/posts/{id}', 'Просмотр новости', 'Все'],
                ['POST', '/posts', 'Создание новости с изображением', 'Администратор'],
                ['POST', '/posts/{id}', 'Изменение новости', 'Администратор'],
                ['DELETE', '/posts/{id}', 'Удаление новости', 'Администратор'],
            ],
            'Взносы' => [
                ['GET', '/payments', 'Взносы и задолженность', 'Авторизованный'],
                ['POST', '/payments', 'Начисление взноса', 'Администратор'],
                ['PATCH', '/payments/{id}/pay', 'Оплата взноса', 'Владелец участка'],
                ['PATCH', '/payments/{id}/confirm', 'Подтверждение оплаты', 'Администратор'],
                ['DELETE', '/payments/{id}', 'Удаление начисления', 'Администратор'],
            ],
            'Показания счётчиков' => [
                ['GET', '/readings', 'История показаний', 'Авторизованный'],
                ['POST', '/readings', 'Передача показаний', 'Владелец участка'],
            ],
            'Обращения в правление' => [
                ['GET', '/appeals', 'Список обращений', 'Авторизованный'],
                ['GET', '/appeals/{id}', 'Просмотр обращения', 'Автор, администратор'],
                ['POST', '/appeals', 'Создание обращения с файлом', 'Авторизованный'],
                ['PATCH', '/appeals/{id}', 'Ответ, смена статуса', 'Администратор'],
                ['DELETE', '/appeals/{id}', 'Удаление обращения', 'Автор, администратор'],
            ],
        ];
    }

    /**
     * GET / и GET /api/ — браузер получает главную страницу сайта (api/home.html),
     * остальные клиенты — JSON-описание сервиса
     */
    public function actionIndex()
    {
        $base = Url::to('@web', true);
        $accept = Yii::$app->request->headers->get('Accept', '');
        if (stripos($accept, 'text/html') !== false) {
            $site = Yii::getAlias('@webroot') . '/home.html';
            return $this->html(is_file($site) ? file_get_contents($site) : $this->renderHtml($base));
        }

        $resources = [];
        foreach (self::endpoints() as $items) {
            foreach ($items as $e) {
                $resources[] = $e[0] . ' /api' . $e[1];
            }
        }
        return $this->send(200, ['data' => [
            'name' => 'REST API «Садовое некоммерческое товарищество (СНТ)»',
            'version' => '1.0',
            'base_url' => $base,
            'auth' => 'Authorization: Bearer {token}, токен выдаёт POST /api/login',
            'resources' => $resources,
            'source' => self::SOURCE,
        ]]);
    }

    /** GET /api/docs — оформленная страница со списком ресурсов API */
    public function actionDocs()
    {
        return $this->html($this->renderHtml(Url::to('@web', true)));
    }

    private function html($content)
    {
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_HTML;
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $response->data = $content;
        return $response;
    }

    /** Сводка по базе данных; null — если база недоступна */
    private function stats()
    {
        try {
            return [
                'Садоводов' => User::find()->where(['role' => 'user'])->count(),
                'Участков' => Plot::find()->count(),
                'Новостей' => Post::find()->count(),
                'Категорий' => Category::find()->count(),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function renderHtml($base)
    {
        $e = function ($s) { return Html::encode($s); };
        $stats = $this->stats();

        $status = $stats === null
            ? '<span class="dot bad"></span>База данных недоступна'
            : '<span class="dot ok"></span>Сервис работает, база данных подключена';

        $cards = '';
        foreach ((array)$stats as $label => $value) {
            $cards .= '<div class="card"><div class="num">' . (int)$value . '</div><div class="lbl">' . $e($label) . '</div></div>';
        }

        $sections = '';
        foreach (self::endpoints() as $title => $items) {
            $rows = '';
            foreach ($items as [$method, $path, $desc, $access]) {
                $rows .= '<tr><td><span class="m m-' . strtolower($method) . '">' . $method . '</span></td>'
                    . '<td class="path">/api' . $e($path) . '</td><td>' . $e($desc) . '</td>'
                    . '<td class="acc">' . $e($access) . '</td></tr>';
            }
            $sections .= '<section><h2>' . $e($title) . '</h2><table><colgroup><col style="width:13%"><col style="width:27%"><col style="width:37%"><col style="width:23%"></colgroup>'
                . '<thead><tr><th>Метод</th><th>Адрес</th>'
                . '<th>Назначение</th><th>Доступ</th></tr></thead><tbody>' . $rows . '</tbody></table></section>';
        }

        $baseE = $e($base);
        $src = self::SOURCE;
        $year = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>REST API «СНТ»</title>
<style>
  :root { --green:#2f7d4f; --green-d:#22603c; --bg:#f4f7f2; --card:#fff; --text:#1f2a22; --muted:#66756a; --line:#e2e9e0; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:-apple-system,"Segoe UI",Roboto,Arial,sans-serif; background:var(--bg); color:var(--text); line-height:1.5; }
  header { background:linear-gradient(135deg,var(--green),var(--green-d)); color:#fff; padding:40px 0 56px; }
  .wrap { max-width:1000px; margin:0 auto; padding:0 20px; }
  .tag { display:inline-block; font-size:13px; letter-spacing:.04em; text-transform:uppercase; opacity:.85; margin-bottom:8px; }
  h1 { margin:0 0 8px; font-size:30px; line-height:1.25; }
  header p { margin:0; opacity:.9; max-width:720px; }
  .status { margin-top:18px; display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,.15); padding:6px 14px; border-radius:20px; font-size:14px; }
  .dot { width:9px; height:9px; border-radius:50%; display:inline-block; }
  .dot.ok { background:#8ff0a4; } .dot.bad { background:#ff8a80; }
  .cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:14px; margin-top:-32px; }
  .card { background:var(--card); border-radius:12px; padding:16px 18px; box-shadow:0 2px 8px rgba(0,0,0,.06); }
  .num { font-size:28px; font-weight:700; color:var(--green); }
  .lbl { color:var(--muted); font-size:14px; }
  .box { background:var(--card); border-radius:12px; padding:20px 22px; margin-top:22px; box-shadow:0 2px 8px rgba(0,0,0,.06); }
  .box h2 { margin-top:0; }
  code { background:#eef3ec; padding:2px 6px; border-radius:5px; font-family:Consolas,"Courier New",monospace; font-size:14px; }
  pre { background:#1f2a22; color:#d8f3dc; padding:14px 16px; border-radius:8px; overflow-x:auto; font-size:13.5px; margin:10px 0 0; }
  h2 { font-size:20px; margin:30px 0 10px; }
  table { width:100%; table-layout:fixed; border-collapse:collapse; background:var(--card); border-radius:12px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.06); }
  th, td { text-align:left; padding:10px 14px; border-bottom:1px solid var(--line); font-size:14.5px; vertical-align:top; }
  th { background:#eef3ec; font-weight:600; color:var(--muted); font-size:13px; text-transform:uppercase; letter-spacing:.03em; }
  tr:last-child td { border-bottom:none; }
  td.path { font-family:Consolas,"Courier New",monospace; word-break:break-all; }
  td.acc { color:var(--muted); }
  .m { display:inline-block; min-width:62px; text-align:center; font-size:12px; font-weight:700; padding:3px 8px; border-radius:6px; color:#fff; }
  .m-get { background:#2f7d4f; } .m-post { background:#2b6cb0; } .m-patch { background:#b7791f; } .m-delete { background:#c53030; }
  footer { color:var(--muted); font-size:14px; text-align:center; padding:36px 20px 40px; }
  a { color:var(--green); }
  @media (max-width:640px) { td.acc, th:last-child, col:last-child { display:none; } h1 { font-size:24px; } }
</style>
</head>
<body>
<header>
  <div class="wrap">
    <div class="tag">Серверное приложение · REST API</div>
    <h1>Садовое некоммерческое товарищество (СНТ)</h1>
    <p>Учёт садоводов и участков, новости правления, членские и целевые взносы, показания счётчиков электроэнергии и обращения в правление.</p>
    <div class="status">{$status}</div>
  </div>
</header>
<main class="wrap">
  <div class="cards">{$cards}</div>

  <div class="box">
    <h2>Как пользоваться</h2>
    <p>Базовый адрес: <code>{$baseE}</code>. Данные передаются и возвращаются в формате JSON, файлы — в <code>multipart/form-data</code>.
    Для защищённых запросов нужен токен, который выдаёт <code>POST /api/login</code>:</p>
<pre>POST {$baseE}/login
Content-Type: application/json

{"phone": "89111234567", "password": "********"}

GET {$baseE}/profile
Authorization: Bearer &lt;token&gt;</pre>
    <p style="margin-bottom:0">Ошибки возвращаются в едином формате <code>{"error": {"code", "message", "errors"}}</code>.
    Готовая коллекция запросов для Postman и исходный код — в репозитории <a href="{$src}">{$src}</a>.</p>
  </div>

  {$sections}
</main>
<footer>Курсовой проект · Кизима В.С., группа ИР-23-4 · {$year}</footer>
</body>
</html>
HTML;
    }
}
