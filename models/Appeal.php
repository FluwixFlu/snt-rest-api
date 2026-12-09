<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\helpers\Url;
use yii\web\UploadedFile;

/**
 * Модель таблицы "appeal" — обращение садовода в правление.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $text
 * @property string|null $file
 * @property string $status
 * @property string|null $answer
 * @property string $created_at
 *
 * @property User $user
 */
class Appeal extends ActiveRecord
{
    const STATUS_NEW = 'new';
    const STATUS_IN_WORK = 'in_work';
    const STATUS_CLOSED = 'closed';

    const SCENARIO_ANSWER = 'answer';

    /** @var UploadedFile|null прикреплённый файл */
    public $attachment;

    public static function tableName()
    {
        return 'appeal';
    }

    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_ANSWER] = ['status', 'answer'];
        return $scenarios;
    }

    public function rules()
    {
        return [
            [['title', 'text'], 'required', 'on' => self::SCENARIO_DEFAULT],
            [['title'], 'string', 'max' => 200],
            [['text'], 'string', 'max' => 5000],
            [['attachment'], 'file', 'extensions' => 'pdf, jpg, jpeg, png, docx', 'maxSize' => 5 * 1024 * 1024,
                'skipOnEmpty' => true, 'checkExtensionByMimeType' => false, 'on' => self::SCENARIO_DEFAULT],
            [['status'], 'required', 'on' => self::SCENARIO_ANSWER],
            [['status'], 'in', 'range' => [self::STATUS_NEW, self::STATUS_IN_WORK, self::STATUS_CLOSED],
                'message' => 'Статус: new, in_work или closed', 'on' => self::SCENARIO_ANSWER],
            [['answer'], 'string', 'max' => 5000, 'on' => self::SCENARIO_ANSWER],
            [['answer'], 'required', 'when' => function ($model) {
                return $model->status === self::STATUS_CLOSED;
            }, 'message' => 'При закрытии обращения необходимо указать ответ', 'on' => self::SCENARIO_ANSWER],
        ];
    }

    public function beforeValidate()
    {
        if ($this->scenario === self::SCENARIO_DEFAULT) {
            $this->attachment = UploadedFile::getInstanceByName('file');
        }
        return parent::beforeValidate();
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'Автор',
            'title' => 'Тема',
            'text' => 'Текст обращения',
            'file' => 'Файл',
            'attachment' => 'Файл',
            'status' => 'Статус',
            'answer' => 'Ответ правления',
            'created_at' => 'Дата обращения',
        ];
    }

    public function fields()
    {
        return [
            'id',
            'user' => function () {
                return $this->user ? $this->user->first_name . ' ' . $this->user->last_name : null;
            },
            'title',
            'text',
            'file' => function () {
                return $this->file ? Url::to('@web/upload/' . $this->file, true) : null;
            },
            'status',
            'answer',
            'created_at',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /** При удалении обращения удаляется прикреплённый файл */
    public function afterDelete()
    {
        parent::afterDelete();
        FileHelper::remove($this->file);
    }
}
