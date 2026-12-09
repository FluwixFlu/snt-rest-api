<?php

namespace app\controllers;

use app\models\Plot;
use Yii;

/**
 * Управление земельными участками.
 */
class PlotController extends FunctionController
{
    public $modelClass = 'app\models\Plot';
    public $authOnly = ['index', 'view', 'create', 'update', 'delete'];

    /** GET /api/plots — администратор видит все участки, садовод — только свои */
    public function actionIndex()
    {
        $query = Plot::find()->with('owner')->orderBy(['number' => SORT_ASC]);
        if (!$this->isAdmin()) {
            $query->where(['user_id' => $this->currentUser()->id]);
        }
        $query->andFilterWhere(['user_id' => Yii::$app->request->get('user_id')]);
        return $this->send(200, ['data' => $query->all()]);
    }

    /** GET /api/plots/{id} */
    public function actionView($id)
    {
        $plot = Plot::findOne($id);
        if ($plot === null) {
            return $this->notFound('Участок не найден');
        }
        if (!$this->isAdmin() && $plot->user_id != $this->currentUser()->id) {
            return $this->forbidden('Участок принадлежит другому садоводу');
        }
        return $this->send(200, ['data' => $plot]);
    }

    /** POST /api/plots — добавление участка (администратор) */
    public function actionCreate()
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $plot = new Plot();
        $plot->load(Yii::$app->request->post(), '');
        if (!$plot->validate()) {
            return $this->validation($plot);
        }
        $plot->save(false);
        $plot->refresh();
        return $this->send(201, ['data' => $plot]);
    }

    /** PATCH /api/plots/{id} — изменение участка, назначение владельца (администратор) */
    public function actionUpdate($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $plot = Plot::findOne($id);
        if ($plot === null) {
            return $this->notFound('Участок не найден');
        }
        $plot->load(Yii::$app->request->getBodyParams(), '');
        if (!$plot->validate()) {
            return $this->validation($plot);
        }
        $plot->save(false);
        return $this->send(200, ['data' => $plot]);
    }

    /** DELETE /api/plots/{id} — удаление участка (администратор) */
    public function actionDelete($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $plot = Plot::findOne($id);
        if ($plot === null) {
            return $this->notFound('Участок не найден');
        }
        $plot->delete();
        return $this->send(204, null);
    }
}
