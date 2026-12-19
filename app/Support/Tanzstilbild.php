<?php

namespace App\Support;

use App\Models\CourseCategory;

/** Titelbild einer Tanzstil-Kategorie, sonst das neutrale Platzhalterbild. */
class Tanzstilbild
{
    public static function url(string $slug): string
    {
        $cover = CourseCategory::with('header')->where('slug', $slug)->first()?->header?->cover;

        return $cover ? env('DO_CDN') . '/' . $cover : asset('images/default.jpg');
    }
}
