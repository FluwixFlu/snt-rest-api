<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Модель таблицы "payment" — начисление взноса по участку.
 *
 * @property int $id
 * @property int $plot_id
 * @property string $type
 * @property float $amount
 * @property string $period
 * @property string $status
 * @property string|null $paid_at
 * @property string $created_at
 *
 * @property Plot $plot
 */
class Payment extends ActiveRecord
{
    const STATUS_NEW = 'new';
    const STATUS_PAID = 'paid';
    const STATUS_CONFIRMED = 'confirmed';

    public static function tableName()
    {
        return 'payment';
    }

    public function rules()
    {
        return [
            [['plot_id', 'type', 'amount', 'period'], 'required'],
            [['plot_id'], 'integer'],
            [['plot_id'], 'exist', 'targetClass' => Plot::class, 'targetAttribute' => ['plot_id' => 'id'],
                'message' => 'Участок не найден'],
            [['type'], 'in', 'range' => ['membership', 'target', 'electricity'],
                'message' => 'Тип взноса: membership, target или electricity'],
            [['amount'], 'number', 'min' => 1, 'max' => 10000000],
            [['period'], 'match', 'pattern' => '/^\d{4}-(0[1-9]|1[0-2])$/',
                'message' => 'Период указывается в формате ГГГГ-ММ'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'plot_id' => 'Участок',
            'type' => 'Вид взноса',
            'amount' => 'Сумма',
            'period' => 'Период',
            'status' => 'Статус',
            'paid_at' => 'Дата оплаты',
            'created_at' => 'Дата начисления',
        ];
    }

    public function fields()
    {
        return [
            'id',
            'plot' => function () {
                return $this->plot ? ['id' => $this->plot->id, 'number' => $this->plot->number] : null;
            },
            'type',
            'amount' => function () {
                return (float)$this->amount;
            },
            'period',
            'status',
            'paid_at',
            'created_at',
        ];
    }

    public function getPlot()
    {
        return $this->hasOne(Plot::class, ['id' => 'plot_id']);
    }
}
