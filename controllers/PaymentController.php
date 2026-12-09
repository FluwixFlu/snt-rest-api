<?php

namespace app\controllers;

use app\models\Payment;
use app\models\Plot;
use Yii;

/**
 * Начисление и оплата взносов.
 */
class PaymentController extends FunctionController
{
    public $modelClass = 'app\models\Payment';
    public $authOnly = ['index', 'create', 'pay', 'confirm', 'delete'];

    /**
     * GET /api/payments — администратор видит все начисления, садовод — по своим участкам.
     * Параметры: status, period, plot_id
     */
    public function actionIndex()
    {
        $request = Yii::$app->request;
        $query = Payment::find()->with('plot')->orderBy(['period' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$this->isAdmin()) {
            $query->where(['plot_id' => Plot::find()->select('id')->where(['user_id' => $this->currentUser()->id])]);
        }
        $query->andFilterWhere([
            'status' => $request->get('status'),
            'period' => $request->get('period'),
            'plot_id' => $request->get('plot_id'),
        ]);
        $payments = $query->all();
        $debt = 0;
        foreach ($payments as $payment) {
            if ($payment->status === Payment::STATUS_NEW) {
                $debt += (float)$payment->amount;
            }
        }
        return $this->send(200, ['data' => $payments, 'debt' => $debt]);
    }

    /** POST /api/payments — начисление взноса (администратор) */
    public function actionCreate()
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $payment = new Payment();
        $payment->load(Yii::$app->request->post(), '');
        if (!$payment->validate()) {
            return $this->validation($payment);
        }
        $payment->status = Payment::STATUS_NEW;
        $payment->save(false);
        $payment->refresh();
        return $this->send(201, ['data' => $payment]);
    }

    /** PATCH /api/payments/{id}/pay — садовод отмечает взнос оплаченным */
    public function actionPay($id)
    {
        $payment = Payment::findOne($id);
        if ($payment === null) {
            return $this->notFound('Начисление не найдено');
        }
        if ($payment->plot->user_id != $this->currentUser()->id) {
            return $this->forbidden('Начисление относится к чужому участку');
        }
        if ($payment->status !== Payment::STATUS_NEW) {
            $payment->addError('status', 'Взнос уже оплачен');
            return $this->validation($payment);
        }
        $payment->status = Payment::STATUS_PAID;
        $payment->paid_at = date('Y-m-d H:i:s');
        $payment->save(false);
        return $this->send(200, ['data' => $payment]);
    }

    /** PATCH /api/payments/{id}/confirm — подтверждение поступления оплаты (администратор) */
    public function actionConfirm($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $payment = Payment::findOne($id);
        if ($payment === null) {
            return $this->notFound('Начисление не найдено');
        }
        if ($payment->status !== Payment::STATUS_PAID) {
            $payment->addError('status', 'Подтвердить можно только оплаченный взнос');
            return $this->validation($payment);
        }
        $payment->status = Payment::STATUS_CONFIRMED;
        $payment->save(false);
        return $this->send(200, ['data' => $payment]);
    }

    /** DELETE /api/payments/{id} — удаление ошибочного начисления (администратор) */
    public function actionDelete($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $payment = Payment::findOne($id);
        if ($payment === null) {
            return $this->notFound('Начисление не найдено');
        }
        $payment->delete();
        return $this->send(204, null);
    }
}
