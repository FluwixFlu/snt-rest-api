<?php

namespace app\models;

use Yii;
use yii\web\UploadedFile;

/**
 * Сохранение и удаление загруженных файлов (методичка, занятие 5).
 * Имя файла хешируется алгоритмом sha256, файлы хранятся в папке api/upload.
 */
class FileHelper
{
    public static function dir()
    {
        return Yii::getAlias('@webroot') . '/upload/';
    }

    /**
     * Сохраняет файл и возвращает новое (хешированное) имя
     */
    public static function save(UploadedFile $file)
    {
        $hash = hash('sha256', $file->baseName . microtime()) . '.' . strtolower($file->extension);
        $file->saveAs(self::dir() . $hash);
        return $hash;
    }

    /**
     * Удаляет файл, если он существует
     */
    public static function remove($name)
    {
        if ($name && is_file(self::dir() . $name)) {
            unlink(self::dir() . $name);
        }
    }
}
