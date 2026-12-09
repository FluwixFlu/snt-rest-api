<?php

namespace app\controllers;

use app\models\FileHelper;
use app\models\Post;
use Yii;

/**
 * Новости и объявления правления.
 */
class PostController extends FunctionController
{
    public $modelClass = 'app\models\Post';
    public $authOnly = ['create', 'update', 'delete'];

    /**
     * GET /api/posts — список публикаций (доступно гостям).
     * Параметры: category_id, search, sort=new|old, limit, offset
     */
    public function actionIndex()
    {
        $request = Yii::$app->request;
        $query = Post::find()->with(['category', 'author']);
        $query->filterWhere(['category_id' => $request->get('category_id')]);
        $search = $request->get('search');
        if (!empty($search)) {
            $query->andWhere(['or', ['like', 'title', $search], ['like', 'text', $search]]);
        }
        $query->orderBy(['created_at' => $request->get('sort') === 'old' ? SORT_ASC : SORT_DESC, 'id' => SORT_DESC]);
        $total = (int)$query->count();
        $limit = min(max((int)$request->get('limit', 20), 1), 100);
        $offset = max((int)$request->get('offset', 0), 0);
        $posts = $query->limit($limit)->offset($offset)->all();
        return $this->send(200, ['data' => $posts, 'total' => $total]);
    }

    /** GET /api/posts/{id} */
    public function actionView($id)
    {
        $post = Post::findOne($id);
        if ($post === null) {
            return $this->notFound('Публикация не найдена');
        }
        return $this->send(200, ['data' => $post]);
    }

    /** POST /api/posts — создание публикации (администратор), form-data, изображение в поле image */
    public function actionCreate()
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $post = new Post();
        $post->load(Yii::$app->request->post(), '');
        if (!$post->validate()) {
            return $this->validation($post);
        }
        $post->author_id = $this->currentUser()->id;
        if ($post->imageFile) {
            $post->image = FileHelper::save($post->imageFile);
        }
        $post->save(false);
        $post->refresh();
        return $this->send(201, ['data' => $post]);
    }

    /** POST /api/posts/{id} — изменение публикации (администратор), form-data */
    public function actionUpdate($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $post = Post::findOne($id);
        if ($post === null) {
            return $this->notFound('Публикация не найдена');
        }
        $post->load(Yii::$app->request->post(), '');
        if (!$post->validate()) {
            return $this->validation($post);
        }
        if ($post->imageFile) {
            FileHelper::remove($post->image);
            $post->image = FileHelper::save($post->imageFile);
        }
        $post->save(false);
        return $this->send(200, ['data' => $post]);
    }

    /** DELETE /api/posts/{id} — удаление публикации вместе с изображением (администратор) */
    public function actionDelete($id)
    {
        if (!$this->isAdmin()) {
            return $this->forbidden();
        }
        $post = Post::findOne($id);
        if ($post === null) {
            return $this->notFound('Публикация не найдена');
        }
        $post->delete();
        return $this->send(204, null);
    }
}
