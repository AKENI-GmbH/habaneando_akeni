<?php

namespace App\Livewire\Frontend;

use App\Models\Blog;
use App\Models\CourseCategory;
use App\Support\Tanzstilbild;
use Livewire\Component;

class HomeFrontPage extends Component
{
 public $posts;
 /** Kacheln „Unsere Tanzkurse“ (config/habaneando.php): name, link, bild */
 public array $tanzkurse = [];

 /**
  * Hero-Foto: wird automatisch angezeigt, sobald public/images/hero.webp existiert.
  * Optional zusätzliche Größen hero-640.webp, hero-1280.webp, hero-1920.webp (für srcset).
  * Ohne Foto: null → Hero zeigt Verlauf (+ Übergangsbild header.png).
  */
 public ?array $heroImage = null;

 public function mount()
 {
  $vorhanden = CourseCategory::where('status', true)->pluck('slug');
  $this->tanzkurse = collect(config('habaneando.tanzkurse'))->map(fn (array $t) => [
   'name' => $t['name'],
   'link' => route('frontend.course.category', $vorhanden->contains($t['kategorie']) ? $t['kategorie'] : ($t['ersatz'] ?? $t['kategorie'])),
   'bild' => Tanzstilbild::url($t['kategorie']),
  ])->all();
  $this->posts = Blog::all();
  $this->heroImage = self::findHeroImage();
 }

 public static function findHeroImage(): ?array
 {
  $main = public_path('images/hero.webp');

  if (!is_file($main)) {
   return null;
  }

  $size = @getimagesize($main) ?: [1920, 1280];
  $version = filemtime($main);

  $srcset = [];
  foreach ([640, 1280, 1920] as $width) {
   if (is_file(public_path("images/hero-{$width}.webp"))) {
    $srcset[] = asset("images/hero-{$width}.webp") . "?v={$version} {$width}w";
   }
  }
  $srcset[] = asset('images/hero.webp') . "?v={$version} {$size[0]}w";

  return [
   'src' => asset('images/hero.webp') . "?v={$version}",
   'srcset' => implode(', ', array_unique($srcset)),
   'width' => $size[0],
   'height' => $size[1],
  ];
 }
}
