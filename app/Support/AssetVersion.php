<?php

namespace App\Support;

class AssetVersion
{
    /**
     * Retorna la URL pública del recurso estático con parámetro ?v=mtime
     * para invalidar la caché del navegador cuando el archivo cambia.
     */
    public static function url(string $relativePath): string
    {
        $cleanPath = ltrim($relativePath, '/');
        $url = asset($cleanPath);
        $fullPath = public_path($cleanPath);

        if (is_file($fullPath)) {
            $mtime = filemtime($fullPath);
            if ($mtime !== false) {
                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator.'v='.$mtime;
            }
        }

        return $url;
    }
}
