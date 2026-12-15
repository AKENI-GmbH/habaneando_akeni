<?php

namespace App\Livewire\Frontend\Abo;

use Livewire\Component;

/** Seite /widerrufsbelehrung: gesetzliche Muster-Widerrufsbelehrung und Muster-Widerrufsformular. */
class Widerrufsbelehrung extends Component
{
    public function render()
    {
        return view('livewire.frontend.abo.widerrufsbelehrung')->title('Widerrufsbelehrung');
    }
}
