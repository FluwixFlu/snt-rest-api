<?php

namespace app\controllers;

use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;
use yii\web\Response;

/**
 * Базовый контроллер API. Содержит общие методы для всех контроллеров
 * (методичка, занятие 4): формирование ответа, ответ с ошибками валидации,
 * проверку прав администратора.
 */
class FunctionController extends Controller
{
    /** @var array действия, доступные только авторизованным пользователям */
    public $authOnly = [];

    /** Настройки контроллера: все ответы в формате JSON */
    public function init()
    {
        parent::init();
        Yii::$app->response->format = Response::FORMAT_JSON;
    }

    /** Контроль доступа: авторизация по Bearer-токену для действий из $authOnly */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'only' => $this->authOnly,
        ];
        return $behaviors;
    }

    /**
     * Формирует ответ
     * @param int $code статус-код
     * @param mixed $data тело ответа
     */
    public function send($code, $data)
    {
        $response = $this->response;
        $response->format = Response::FORMAT_JSON;
        $response->data = $data;
        $response->statusCode = $code;
        return $response;
    }

    /** Ответ 422 с массивом ошибок валидации модели */
    public function validation($model)
    {
        $error = ['error' => [
            'code' => 422,
            'message' => 'Validation error',
            'errors' => $model->getErrors(),
        ]];
        return $this->send(422, $error);
    }

    /** Ответ 403 — недостаточно прав */
    public function forbidden($message = 'Недостаточно прав для выполнения действия')
    {
        return $this->send(403, ['error' => ['code' => 403, 'message' => 'Forbidden', 'errors' => ['access' => $message]]]);
    }

    /** Ответ 404 — ресурс не найден */
    public function notFound($message = 'Ресурс не найден')
    {
        return $this->send(404, ['error' => ['code' => 404, 'message' => 'Not found', 'errors' => ['id' => $message]]]);
    }

    /** Текущий авторизованный пользователь */
    public function currentUser()
    {
        return Yii::$app->user->identity;
    }

    /** Является ли текущий пользователь администратором (членом правления) */
    public function isAdmin()
    {
        $user = $this->currentUser();
        return $user !== null && $user->isAdmin();
    }
}
