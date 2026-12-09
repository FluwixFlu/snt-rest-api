<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\helpers\Url;
use yii\web\UploadedFile;

/**
 * Модель таблицы "post" — новость или объявление правления.
 *
 * @property int $id
 * @property int $category_id
 * @property int $author_id
 * @property string $title
 * @property string $text
 * @property string|null $image
 * @property string $created_at
 *
 * @property Category $category
 * @property User $author
 */
class Post extends ActiveRecord
{
    /** @var UploadedFile|null загружаемое изображение */
    public $imageFile;

    public static function tableName()
    {
        return 'post';
    }

    public function rules()
    {
        return [
            [['category_id', 'title', 'text'], 'required'],
            [['category_id'], 'integer'],
            [['title'], 'string', 'max' => 200],
            [['text'], 'string'],
            [['category_id'], 'exist', 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id'],
                'message' => 'Категория не найдена'],
            [['imageFile'], 'image', 'extensions' => 'jpg, jpeg, png', 'maxSize' => 2 * 1024 * 1024,
                'skipOnEmpty' => true, 'checkExtensionByMimeType' => false],
        ];
    }

    /** Получение файла из запроса перед валидацией (методичка, занятие 5) */
    public function beforeValidate()
    {
        $this->imageFile = UploadedFile::getInstanceByName('image');
        return parent::beforeValidate();
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'category_id' => 'Категория',
            'author_id' => 'Автор',
            'title' => 'Заголовок',
            'text' => 'Текст',
            'image' => 'Изображение',
            'imageFile' => 'Изображение',
            'created_at' => 'Дата публикации',
        ];
    }

    public function fields()
    {
        return [
            'id',
            'title',
            'text',
            'category' => function () {
                return $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null;
            },
            'author' => function () {
                return $this->author ? $this->author->first_name . ' ' . $this->author->last_name : null;
            },
            'image' => function () {
                return $this->image ? Url::to('@web/upload/' . $this->image, true) : null;
            },
            'created_at',
        ];
    }

    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    public function getAuthor()
    {
        return $this->hasOne(User::class, ['id' => 'author_id']);
    }

    /** При удалении записи удаляется связанный файл */
    public function afterDelete()
    {
        parent::afterDelete();
        FileHelper::remove($this->image);
    }
}
