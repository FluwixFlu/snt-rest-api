<?php

namespace app\controllers;

use app\models\MeterReading;
use app\models\Plot;
use Yii;

/**
 * Передача показаний электросчётчиков.
 */
class ReadingController extends FunctionController
{
    public $modelClass = 'app\models\MeterReading';
    public $authOnly = ['index', 'create'];

    /** GET /api/readings — показания (садовод — по своим участкам), параметр plot_id */
    public function actionIndex()
    {
        $query = MeterReading::find()->with('plot')->orderBy(['reading_date' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$this->isAdmin()) {
            $query->where(['plot_id' => Plot::find()->select('id')->where(['user_id' => $this->currentUser()->id])]);
        }
        $query->andFilterWhere(['plot_id' => Yii::$app->request->get('plot_id')]);
        return $this->send(200, ['data' => $query->all()]);
    }

    /** POST /api/readings — передача показаний по своему участку */
    public function actionCreate()
    {
        $reading = new MeterReading();
        $reading->load(Yii::$app->request->post(), '');
        if (!$reading->validate()) {
            return $this->validation($reading);
        }
        $plot = Plot::findOne($reading->plot_id);
        if (!$this->isAdmin() && $plot->user_id != $this->currentUser()->id) {
            return $this->forbidden('Участок принадлежит другому садоводу');
        }
        $reading->save(false);
        $reading->refresh();
        return $this->send(201, ['data' => $reading]);
    }
}
