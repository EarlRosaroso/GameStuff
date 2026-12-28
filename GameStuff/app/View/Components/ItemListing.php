<?php

namespace App\View\Components;

use Illuminate\View\Component;

class ItemListing extends Component
{
    public $items;
    public $title;
    public $id;
    public $show;

    public function __construct($items, $title, $id = '', $show = 'none')
    {
        $this->items = $items;
        $this->title = $title;
        $this->id = $id;
        $this->show = $show;
    }

    public function render()
    {
        return view('components.item-listing');
    }
}
