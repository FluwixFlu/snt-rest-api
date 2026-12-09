<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Модель таблицы "category" — категории новостей и объявлений.
 *
 * @property int $id
 * @property string $name
 *
 * @property Post[] $posts
 */
class Category extends ActiveRecord
{
    public static function tableName()
    {
        return 'category';
    }

    public function rules()
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 100],
            [['name'], 'unique', 'message' => 'Такая категория уже существует'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
        ];
    }

    public function getPosts()
    {
        return $this->hasMany(Post::class, ['category_id' => 'id']);
    }
}
