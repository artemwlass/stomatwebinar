<?php

namespace Tests\Feature;

use App\Livewire\Components\Cart;
use App\Models\User;
use Gloudemans\Shoppingcart\Facades\Cart as ShoppingCart;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class CartAutofillTest extends TestCase
{
    use DatabaseTransactions;

    private function assertInputValue($component, string $id, string $value): void
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$component->html());
        $input = (new \DOMXPath($dom))->query('//input[@id="'.$id.'"]')->item(0);
        $this->assertNotNull($input);
        $this->assertSame($value, $input->getAttribute('value'));
    }

    public function test_logged_in_customer_details_are_in_the_checkout_inputs(): void
    {
        $user = User::factory()->create([
            'name' => 'Artem', 'surname' => 'Yablochnyi',
            'email' => 'autofill@example.invalid', 'phone' => '+380501234567',
        ]);
        $this->actingAs($user);
        ShoppingCart::destroy();
        ShoppingCart::add(1, 'Test package', 1, 1500);
        $component = Livewire::test(Cart::class);
        foreach (['name','surname','email','phone'] as $field) {
            $this->assertInputValue($component, $field, $user->$field);
        }
        $component->set('name', 'Edited name')->dispatch('cartUpdated');
        $this->assertInputValue($component, 'name', 'Edited name');
    }

    public function test_profile_is_prefilled_when_item_is_added_to_initially_empty_cart(): void
    {
        $this->actingAs(User::factory()->create(['name'=>'Artem','surname'=>null,'phone'=>null]));
        ShoppingCart::destroy();
        $component = Livewire::test(Cart::class);
        ShoppingCart::add(1, 'Test package', 1, 1500);
        $component->dispatch('cartUpdated');
        $this->assertInputValue($component, 'name', 'Artem');
        $this->assertInputValue($component, 'surname', '');
        $this->assertInputValue($component, 'phone', '');
    }

    public function test_guest_checkout_fields_are_blank(): void
    {
        ShoppingCart::destroy();
        ShoppingCart::add(1, 'Test package', 1, 1500);
        $component = Livewire::test(Cart::class);
        foreach (['name','surname','email','phone'] as $field) {
            $this->assertInputValue($component, $field, '');
        }
    }
}
