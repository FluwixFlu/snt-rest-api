<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'snt',
    'name' => 'snt',
    'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'snt-kizima-2025-rest-api',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'response' => [
            'class' => 'yii\web\Response',
            'charset' => 'UTF-8',
            'on beforeSend' => function ($event) {
                $response = $event->sender;
                $data = $response->data;
                // Ответ при отсутствии авторизации (методичка, занятие 5)
                if ($response->statusCode == 401) {
                    $response->format = yii\web\Response::FORMAT_JSON;
                    $response->data = ['error' => [
                        'code' => 401,
                        'message' => 'Unauthorized',
                        'errors' => ['token' => 'Требуется авторизация: передайте корректный токен'],
                    ]];
                }
                // Все прочие ошибки фреймворка (404, 405, 500) приводятся к единому формату JSON
                elseif ($response->statusCode >= 400 && !(is_array($data) && isset($data['error']))) {
                    $exception = Yii::$app->errorHandler->exception;
                    $message = is_array($data) && isset($data['message'])
                        ? $data['message']
                        : ($exception ? $exception->getMessage() : 'Error');
                    $response->format = yii\web\Response::FORMAT_JSON;
                    $response->data = ['error' => [
                        'code' => $response->statusCode,
                        'message' => $message ?: 'Error',
                    ]];
                }
                header('Access-Control-Allow-Origin: *');
            },
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableSession' => false,
            'enableAutoLogin' => false,
            'loginUrl' => null,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'enableStrictParsing' => true,
            'showScriptName' => false,
            'rules' => [
                // Корень API — описание сервиса
                'GET ' => 'site/index',
                'GET docs' => 'site/docs',
                // Пользователи
                'POST register' => 'user/create',
                'POST login' => 'user/login',
                'POST logout' => 'user/logout',
                'GET profile' => 'user/profile',
                'POST profile/photo' => 'user/photo',
                'GET users' => 'user/index',
                'PATCH users/<id:\d+>/role' => 'user/role',

                // Участки
                'GET plots' => 'plot/index',
                'GET plots/<id:\d+>' => 'plot/view',
                'POST plots' => 'plot/create',
                'PATCH plots/<id:\d+>' => 'plot/update',
                'DELETE plots/<id:\d+>' => 'plot/delete',

                // Категории
                'GET categories' => 'category/index',
                'POST categories' => 'category/create',
                'DELETE categories/<id:\d+>' => 'category/delete',

                // Новости и объявления
                'GET posts' => 'post/index',
                'GET posts/<id:\d+>' => 'post/view',
                'POST posts' => 'post/create',
                'POST posts/<id:\d+>' => 'post/update',
                'DELETE posts/<id:\d+>' => 'post/delete',

                // Взносы
                'GET payments' => 'payment/index',
                'POST payments' => 'payment/create',
                'PATCH payments/<id:\d+>/pay' => 'payment/pay',
                'PATCH payments/<id:\d+>/confirm' => 'payment/confirm',
                'DELETE payments/<id:\d+>' => 'payment/delete',

                // Показания счётчиков
                'GET readings' => 'reading/index',
                'POST readings' => 'reading/create',

                // Обращения в правление
                'GET appeals' => 'appeal/index',
                'GET appeals/<id:\d+>' => 'appeal/view',
                'POST appeals' => 'appeal/create',
                'PATCH appeals/<id:\d+>' => 'appeal/answer',
                'DELETE appeals/<id:\d+>' => 'appeal/delete',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        'allowedIPs' => ['127.0.0.1', '::1', '*'],
    ];
}

return $config;
