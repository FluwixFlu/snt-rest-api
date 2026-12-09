<?php

namespace app\controllers;

use app\models\Appeal;
use app\models\FileHelper;
use Yii;

/**
 * Обращения садоводов в правление.
 */
class AppealController extends FunctionController
{
    public $modelClass = 'app\models\Appeal';
    public $authOnly = ['index', 'view', 'create', 'answer', 'delete'];

    /** GET /api/appeals — администратор видит все обращения, садовод — свои. Параметр status */
    public function actionIndex()
    {
        $query = Appeal::find()->with('user')->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        if (!$this->isAdmin()) {
            $query->where(['user_id' => $this->currentUser()->id]);
        }
        $query->andFilterWhere(['status' => Yii::$app->request->get('status')]);
        return $this->send(200, ['data' => $query->all()]);
    }

    /** GET /api/appeals/{id} */
    public function actionView($id)
    {
        $appeal = Appeal::findOne($id);
        if ($appeal === null) {
            return $this->notFound('Обращение не найдено');
        }
        if (!$this->isAdmin() && $appeal->user_id != $this->currentUser()->id) {
            return $this->forbidden('Обращение принадлежит другому пользователю');
        }
        return $this->send(200, ['data' => $appeal]);
    }

    /** POST /api/appeals — новое обращение, form-data, необязательный файл в поле file */
    public function actionCreate()
    {
        $appeal = new Appeal();
        $appeal->load(Yii::$app->request->post(), '');
        if (!$appeal->validate()) {
            return $this->validation($appeal);
        }
        $appeal->user_id = $this->currentUser()->id;
        $appeal->status = Appeal::STATUS_NEW;
        if ($appeal->attachment) {
            $appeal->file = FileHelper::save($appeal->attachment);
        }
        $appeal->save(false);
        $appeal->refresh();
        return $this->send(201, ['data' => $appeal]);
    }

    /** PATCH /api/appeals/{id} — смена статуса и ответ правления (администратор) */
    public function actionAnswer($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $appeal = Appeal::findOne($id);
        if ($appeal === null) {
            return $this->notFound('Обращение не найдено');
        }
        $appeal->scenario = Appeal::SCENARIO_ANSWER;
        $appeal->load(Yii::$app->request->getBodyParams(), '');
        if (!$appeal->validate()) {
            return $this->validation($appeal);
        }
        $appeal->save(false);
        return $this->send(200, ['data' => $appeal]);
    }

    /** DELETE /api/appeals/{id} — автор удаляет необработанное обращение, администратор — любое */
    public function actionDelete($id)
    {
        $appeal = Appeal::findOne($id);
        if ($appeal === null) {
            return $this->notFound('Обращение не найдено');
        }
        if (!$this->isAdmin()) {
            if ($appeal->user_id != $this->currentUser()->id) {
                return $this->forbidden('Обращение принадлежит другому пользователю');
            }
            if ($appeal->status !== Appeal::STATUS_NEW) {
                return $this->forbidden('Нельзя удалить обращение, принятое в работу');
            }
        }
        $appeal->delete();
        return $this->send(204, null);
    }
}
