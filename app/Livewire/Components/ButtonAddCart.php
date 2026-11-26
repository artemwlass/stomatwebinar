<?php

namespace App\Livewire\Components;


use App\Models\Webinar;
use App\Support\WebinarCart;
use Livewire\Component;

class ButtonAddCart extends Component
{
    public $webinar_id;
    public $color_button;

    public function store()
    {
        WebinarCart::add(Webinar::findOrFail($this->webinar_id));
        $this->dispatch('cartUpdated');
        $this->dispatch('openCart');
    }

    public function render()
    {
        return view('livewire.components.button-add-cart');
    }
}
