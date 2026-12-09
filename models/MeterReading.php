<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Модель таблицы "meter_reading" — показания электросчётчика участка.
 *
 * @property int $id
 * @property int $plot_id
 * @property float $value
 * @property string $reading_date
 * @property string $created_at
 *
 * @property Plot $plot
 */
class MeterReading extends ActiveRecord
{
    public static function tableName()
    {
        return 'meter_reading';
    }

    public function rules()
    {
        return [
            [['plot_id', 'value', 'reading_date'], 'required'],
            [['plot_id'], 'integer'],
            [['plot_id'], 'exist', 'targetClass' => Plot::class, 'targetAttribute' => ['plot_id' => 'id'],
                'message' => 'Участок не найден'],
            [['value'], 'number', 'min' => 0],
            [['reading_date'], 'date', 'format' => 'php:Y-m-d', 'message' => 'Дата указывается в формате ГГГГ-ММ-ДД'],
            [['value'], 'validateNotLess'],
        ];
    }

    /** Новое показание не может быть меньше предыдущего */
    public function validateNotLess($attribute)
    {
        $last = static::find()->where(['plot_id' => $this->plot_id])->max('value');
        if ($last !== null && (float)$this->value < (float)$last) {
            $this->addError($attribute, 'Показание не может быть меньше предыдущего (' . (float)$last . ')');
        }
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'plot_id' => 'Участок',
            'value' => 'Показание, кВт·ч',
            'reading_date' => 'Дата снятия',
            'created_at' => 'Дата передачи',
        ];
    }

    public function fields()
    {
        return [
            'id',
            'plot' => function () {
                return $this->plot ? ['id' => $this->plot->id, 'number' => $this->plot->number] : null;
            },
            'value' => function () {
                return (float)$this->value;
            },
            'reading_date',
            'created_at',
        ];
    }

    public function getPlot()
    {
        return $this->hasOne(Plot::class, ['id' => 'plot_id']);
    }
}
