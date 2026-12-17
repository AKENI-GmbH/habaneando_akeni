<?php

namespace App\Livewire\Frontend\Course;

use App\Models\CourseCategory;
use App\Support\Probestunden;
use App\Support\Tanzstilbild;
use Livewire\Component;

class CategoryShow extends Component
{
    public $category;

    public function mount(CourseCategory $courseCategory)
    {
        $this->category = $courseCategory;
    }

    public function render()
    {
        // Die Probestunde hat eine eigene Seite: je Tanzstil der nächste Termin statt langer Tabellen
        if ($this->category->slug === config('habaneando.probestunde.kategorie')) {
            $probestunden = new Probestunden($this->category);

            return view('livewire.frontend.course.probestunde', [
                'stile' => $probestunden->stile(),
                'preis' => $probestunden->preis(),
                'minuten' => $probestunden->minuten(),
                'titelbild' => Tanzstilbild::url($this->category->slug),
            ]);
        }

        return view('livewire.frontend.course.category-show');
    }
}
