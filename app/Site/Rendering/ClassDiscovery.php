<?php

namespace App\Site\Rendering;

use Illuminate\Support\Facades\File;
use ReflectionClass;

/**
 * Bir dizini (alt klasörler dahil) tarayıp verilen sözleşmeyi uygulayan somut sınıfları bulur. İşleyici ve
 * section eşleyici kayıt defterleri bunu kullanır; yeni sınıf eklemek için kayıt dosyası değişmez.
 */
final class ClassDiscovery
{
    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract  Uygulanması gereken arayüz ya da taban sınıf.
     * @param  string  $namespace  Dizinin kök ad alanı (alt klasörler alt ad alanıdır).
     * @return list<class-string<T>> Sınıf adına göre sıralı sınıflar.
     */
    public static function implementing(string $directory, string $namespace, string $contract): array
    {
        if (! File::isDirectory($directory)) {
            return [];
        }

        $classes = [];

        foreach (File::allFiles($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            $class = rtrim($namespace, '\\').'\\'.$relative;

            if (! class_exists($class) || ! is_subclass_of($class, $contract) || (new ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }
}
