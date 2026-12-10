<?php

namespace App\Support\Security;

use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use SplFileInfo;

/**
 * Uygulama anahtarıyla (`APP_KEY`) şifrelenen sütunların tek kataloğu. Liste elle tutulmaz: `App\Models` altındaki her
 * modelin `encrypted`, `encrypted:array` vb. cast'leri taranır; böylece yeni şifreli sütun anahtar döndürme
 * kapsamına kendiliğinden girer (`licensing:keys:reencrypt`).
 */
final class EncryptedColumns
{
    /**
     * @return array<string, array{key: string, columns: list<string>}> Tablo => birincil anahtar sütunu ve şifreli sütunlar
     */
    public static function map(): array
    {
        $map = [];

        foreach (self::modelClasses() as $class) {
            $model = new $class;
            $columns = array_keys(array_filter($model->getCasts(), fn (string $cast): bool => str_starts_with($cast, 'encrypted')));

            if ($columns !== []) {
                $map[$model->getTable()] = ['key' => $model->getKeyName(), 'columns' => $columns];
            }
        }

        ksort($map);

        return $map;
    }

    /** @return list<class-string<Model>> */
    private static function modelClasses(): array
    {
        $classes = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Models'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            /** @var SplFileInfo $file */
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen(app_path('Models')) + 1));

            if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
