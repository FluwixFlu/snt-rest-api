<?php

namespace app\controllers;

/**
 * Корневой адрес API: краткое описание сервиса и список ресурсов.
 */
class SiteController extends FunctionController
{
    /** Описание сервиса доступно без токена */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        unset($behaviors['authenticator']);
        return $behaviors;
    }

    /** GET /api/ — информация о сервисе */
    public function actionIndex()
    {
        return $this->send(200, ['data' => [
            'name' => 'REST API «Садовое некоммерческое товарищество (СНТ)»',
            'version' => '1.0',
            'base_url' => \yii\helpers\Url::to('@web', true),
            'auth' => 'Authorization: Bearer {token}, токен выдаёт POST /api/login',
            'resources' => [
                'POST /api/register', 'POST /api/login', 'POST /api/logout',
                'GET /api/profile', 'POST /api/profile/photo', 'GET /api/users',
                '/api/plots', '/api/categories', '/api/posts',
                '/api/payments', '/api/readings', '/api/appeals',
            ],
            'source' => 'https://github.com/FluwixFlu/snt-rest-api',
        ]]);
    }
}
