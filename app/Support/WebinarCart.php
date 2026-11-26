<?php

namespace App\Support;

use App\Models\Webinar;
use Gloudemans\Shoppingcart\Facades\Cart;

class WebinarCart
{
    public static function add(Webinar $webinar): void
    {
        // Refresh the product details on repeated clicks without increasing quantity.
        Cart::search(fn ($item) => (int) $item->id === (int) $webinar->id)
            ->each(fn ($item) => Cart::remove($item->rowId));

        Cart::add($webinar->id, $webinar->title, 1, $webinar->price, [
            'date' => $webinar->date,
            'time' => $webinar->time,
            'is_series' => (bool) $webinar->is_series_webinars,
            'description' => $webinar->is_series_webinars ? $webinar->package_contents : null,
        ])->associate(Webinar::class);
    }
}
