<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Модель таблицы "plot" — земельный участок.
 *
 * @property int $id
 * @property string $number
 * @property float $area
 * @property string|null $cadastral_number
 * @property int|null $user_id
 * @property string $created_at
 *
 * @property User $owner
 */
class Plot extends ActiveRecord
{
    public static function tableName()
    {
        return 'plot';
    }

    public function rules()
    {
        return [
            [['number', 'area'], 'required'],
            [['number'], 'string', 'max' => 10],
            [['number'], 'unique', 'message' => 'Участок с таким номером уже существует'],
            [['area'], 'number', 'min' => 0.01, 'max' => 999999],
            [['cadastral_number'], 'match', 'pattern' => '/^\d{2}:\d{2}:\d{6,7}:\d{1,5}$/',
                'message' => 'Кадастровый номер должен иметь формат 47:07:0000000:123'],
            [['user_id'], 'integer'],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id'],
                'message' => 'Пользователь не найден'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'number' => 'Номер участка',
            'area' => 'Площадь, сотки',
            'cadastral_number' => 'Кадастровый номер',
            'user_id' => 'Владелец',
            'created_at' => 'Дата добавления',
        ];
    }

    public function fields()
    {
        return [
            'id',
            'number',
            'area' => function () {
                return (float)$this->area;
            },
            'cadastral_number',
            'owner' => function () {
                return $this->owner ? [
                    'id' => $this->owner->id,
                    'name' => $this->owner->first_name . ' ' . $this->owner->last_name,
                    'phone' => $this->owner->phone,
                ] : null;
            },
            'created_at',
        ];
    }

    public function getOwner()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
