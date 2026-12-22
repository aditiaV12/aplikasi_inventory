<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Bungkus kata kunci untuk LIKE/ILIKE; karakter % dan _ dari pengguna dicari apa adanya.
     */
    protected function likeTerm(string $keyword): string
    {
        return '%'.addcslashes($keyword, '%_\\').'%';
    }
}
