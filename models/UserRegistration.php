<?php

namespace app\models;

/**
 * Модель регистрации пользователя.
 * Наследует User и переопределяет правила валидации (методичка, занятие 5).
 */
class UserRegistration extends User
{
    public function rules()
    {
        return [
            [['first_name', 'last_name', 'phone', 'document_number', 'password'], 'required'],
            [['first_name', 'last_name'], 'string', 'max' => 150],
            [['first_name', 'last_name'], 'match', 'pattern' => '/^[a-zA-Zа-яА-ЯёЁ\- ]+$/u',
                'message' => 'Допускаются только латинские или кириллические буквы'],
            [['phone'], 'match', 'pattern' => '/^\+?\d{10,15}$/',
                'message' => 'Телефон должен содержать не менее 10 цифр, допускается знак +'],
            [['phone'], 'unique', 'targetClass' => User::class,
                'message' => 'Пользователь с таким телефоном уже зарегистрирован'],
            [['document_number'], 'match', 'pattern' => '/^\d{10}$/',
                'message' => 'Номер документа должен состоять из 10 цифр'],
            [['password'], 'match', 'pattern' => '/^[a-zA-Z0-9]{6,}$/',
                'message' => 'Пароль должен содержать не менее 6 цифр и латинских букв'],
        ];
    }
}
