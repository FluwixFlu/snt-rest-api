<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Url;
use yii\web\IdentityInterface;

/**
 * Модель таблицы "user" — садоводы и члены правления.
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $phone
 * @property string $document_number
 * @property string $password
 * @property string|null $token
 * @property string $role
 * @property string|null $photo
 * @property string $created_at
 *
 * @property Plot[] $plots
 */
class User extends ActiveRecord implements IdentityInterface
{
    const ROLE_USER = 'user';
    const ROLE_ADMIN = 'admin';

    /** @var \yii\web\UploadedFile|null загружаемая фотография профиля */
    public $photoFile;

    public static function tableName()
    {
        return 'user';
    }

    public function rules()
    {
        return [
            [['first_name', 'last_name', 'phone', 'document_number', 'password'], 'required'],
            [['first_name', 'last_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 20],
            [['phone'], 'unique'],
            [['document_number'], 'string', 'length' => 10],
            [['password', 'token'], 'string', 'max' => 255],
            [['role'], 'in', 'range' => [self::ROLE_USER, self::ROLE_ADMIN]],
            [['photo'], 'string', 'max' => 100],
            [['photoFile'], 'image', 'extensions' => 'jpg, jpeg, png', 'maxSize' => 2 * 1024 * 1024,
                'skipOnEmpty' => true, 'checkExtensionByMimeType' => false],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'first_name' => 'Имя',
            'last_name' => 'Фамилия',
            'phone' => 'Телефон',
            'document_number' => 'Номер документа',
            'password' => 'Пароль',
            'token' => 'Токен',
            'role' => 'Роль',
            'photo' => 'Фотография',
            'photoFile' => 'Фотография',
            'created_at' => 'Дата регистрации',
        ];
    }

    /** Поля, отдаваемые клиенту (пароль и токен скрыты) */
    public function fields()
    {
        return [
            'id',
            'first_name',
            'last_name',
            'phone',
            'document_number',
            'role',
            'photo' => function () {
                return $this->photo ? Url::to('@web/upload/' . $this->photo, true) : null;
            },
            'created_at',
        ];
    }

    public function getPlots()
    {
        return $this->hasMany(Plot::class, ['user_id' => 'id']);
    }

    public function isAdmin()
    {
        return $this->role === self::ROLE_ADMIN;
    }

    // ----- IdentityInterface -----

    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return static::findOne(['token' => $token]);
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return null;
    }

    public function validateAuthKey($authKey)
    {
        return false;
    }
}
