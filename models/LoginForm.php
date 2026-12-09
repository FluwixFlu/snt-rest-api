<?php

namespace app\models;

use yii\base\Model;

/**
 * Форма входа: телефон и пароль.
 */
class LoginForm extends Model
{
    public $phone;
    public $password;

    public function rules()
    {
        return [
            [['phone', 'password'], 'required'],
            [['phone', 'password'], 'string'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'phone' => 'Телефон',
            'password' => 'Пароль',
        ];
    }
}
