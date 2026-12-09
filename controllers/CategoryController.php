<?php

namespace app\controllers;

use app\models\Category;
use app\models\Post;
use Yii;

/**
 * Категории новостей и объявлений.
 */
class CategoryController extends FunctionController
{
    public $modelClass = 'app\models\Category';
    public $authOnly = ['create', 'delete'];

    /** GET /api/categories — доступно всем, включая гостей */
    public function actionIndex()
    {
        return $this->send(200, ['data' => Category::find()->orderBy(['name' => SORT_ASC])->all()]);
    }

    /** POST /api/categories — создание категории (администратор) */
    public function actionCreate()
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $category = new Category();
        $category->load(Yii::$app->request->post(), '');
        if (!$category->validate()) {
            return $this->validation($category);
        }
        $category->save(false);
        return $this->send(201, ['data' => $category]);
    }

    /** DELETE /api/categories/{id} — удаление пустой категории (администратор) */
    public function actionDelete($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $category = Category::findOne($id);
        if ($category === null) {
            return $this->notFound('Категория не найдена');
        }
        if (Post::find()->where(['category_id' => $id])->exists()) {
            $category->addError('id', 'Нельзя удалить категорию, в которой есть публикации');
            return $this->validation($category);
        }
        $category->delete();
        return $this->send(204, null);
    }
}
