<?php

namespace app\controllers;

use app\models\FileHelper;
use app\models\LoginForm;
use app\models\User;
use app\models\UserRegistration;
use Yii;
use yii\web\UploadedFile;

/**
 * Регистрация, аутентификация, профиль и управление пользователями.
 */
class UserController extends FunctionController
{
    public $modelClass = 'app\models\User';
    public $authOnly = ['logout', 'profile', 'photo', 'index', 'role'];

    /** POST /api/register — регистрация садовода */
    public function actionCreate()
    {
        $data = Yii::$app->request->post();
        $user = new UserRegistration();
        $user->load($data, '');
        if (!$user->validate()) {
            return $this->validation($user);
        }
        $user->password = Yii::$app->getSecurity()->generatePasswordHash($user->password);
        $user->role = User::ROLE_USER;
        $user->save(false);
        return $this->send(204, null);
    }

    /** POST /api/login — вход по телефону и паролю, выдача токена */
    public function actionLogin()
    {
        $data = Yii::$app->request->post();
        $login_data = new LoginForm();
        $login_data->load($data, '');
        if (!$login_data->validate()) {
            return $this->validation($login_data);
        }
        $user = User::find()->where(['phone' => $login_data->phone])->one();
        if (!is_null($user)) {
            if (Yii::$app->getSecurity()->validatePassword($login_data->password, $user->password)) {
                $token = Yii::$app->getSecurity()->generateRandomString();
                $user->token = $token;
                $user->save(false);
                return $this->send(200, ['data' => ['token' => $token, 'role' => $user->role]]);
            }
        }
        return $this->send(401, ['error' => ['code' => 401, 'message' => 'Unauthorized',
            'errors' => ['phone' => 'Неверный номер телефона или пароль']]]);
    }

    /** POST /api/logout — выход, токен аннулируется */
    public function actionLogout()
    {
        $user = $this->currentUser();
        $user->token = null;
        $user->save(false);
        return $this->send(204, null);
    }

    /** GET /api/profile — профиль текущего пользователя и его участки */
    public function actionProfile()
    {
        $user = $this->currentUser();
        $data = $user->toArray();
        $data['plots'] = $user->plots;
        return $this->send(200, ['data' => $data]);
    }

    /** POST /api/profile/photo — загрузка фотографии профиля (form-data, поле photo) */
    public function actionPhoto()
    {
        $user = $this->currentUser();
        $user->photoFile = UploadedFile::getInstanceByName('photo');
        if ($user->photoFile === null) {
            $user->addError('photoFile', 'Необходимо прикрепить файл в поле photo');
            return $this->validation($user);
        }
        if (!$user->validate(['photoFile'])) {
            return $this->validation($user);
        }
        FileHelper::remove($user->photo);
        $user->photo = FileHelper::save($user->photoFile);
        $user->save(false);
        return $this->send(200, ['data' => $user]);
    }

    /** GET /api/users — список пользователей (администратор) */
    public function actionIndex()
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $query = User::find()->orderBy(['last_name' => SORT_ASC]);
        $search = Yii::$app->request->get('search');
        if (!empty($search)) {
            $query->andWhere(['or',
                ['like', 'last_name', $search],
                ['like', 'first_name', $search],
                ['like', 'phone', $search],
            ]);
        }
        return $this->send(200, ['data' => $query->all()]);
    }

    /** PATCH /api/users/{id}/role — назначение роли (администратор) */
    public function actionRole($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $user = User::findOne($id);
        if ($user === null) {
            return $this->notFound('Пользователь не найден');
        }
        $user->role = Yii::$app->request->getBodyParam('role');
        if (!$user->validate(['role']) || $user->role === null) {
            if ($user->role === null) {
                $user->addError('role', 'Необходимо заполнить «Роль».');
            }
            return $this->validation($user);
        }
        $user->save(false);
        return $this->send(200, ['data' => $user]);
    }
}
