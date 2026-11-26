<?php

namespace Tests\Feature;

use App\Events\SendEmailPreorder;
use App\Events\SendOrderEmail;
use App\Events\SendOrderTelegram;
use App\Http\Controllers\Api\LiqPayController;
use App\Livewire\Account\Tarif;
use App\Livewire\Components\ButtonAddCart;
use App\Livewire\Payment\Payment;
use App\Models\Group;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Models\Webinar;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Revolution\Google\Sheets\Facades\Sheets;
use Tests\TestCase;

class PackagePurchaseTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cart::destroy();
        Http::preventStrayRequests();
        Event::fake([SendOrderEmail::class, SendOrderTelegram::class, SendEmailPreorder::class]);
    }

    private function webinar(array $attributes = []): Webinar
    {
        return Webinar::create(array_merge([
            'title' => 'Fixture webinar '.Str::random(8), 'slug' => 'fixture-'.Str::random(12),
            'image' => 'fixture.jpg', 'order' => 0, 'price' => '600', 'date' => '01.12.2026',
            'time' => '12:00', 'is_active' => true,
            'seo' => array_fill_keys(['title', 'meta_description', 'keywords', 'og_title', 'og_description', 'og_image', 'og_type', 'og_url'], 'fixture'),
            'content' => [],
        ], $attributes));
    }

    private function package(): Webinar
    {
        $package = $this->webinar([
            'title' => 'Complete endodontics package', 'price' => '1200', 'old_price' => '2400',
            'is_series_webinars' => true, 'package_category' => 'Стоматологія',
        ]);
        $package->seriesWebinars()->attach([
            $this->webinar(['title' => 'Included first webinar'])->id,
            $this->webinar(['title' => 'Included second webinar', 'is_active' => false])->id,
        ]);
        return $package;
    }

    public function test_package_page_uses_its_own_details_instead_of_legacy_content(): void
    {
        $package = $this->package();
        $package->update(['content' => [[
            'type' => 0, 'title' => 'STALE FIRST WEBINAR', 'price' => '9999',
            'date' => '', 'time' => '', 'tags' => [], 'banner' => 'fixture.jpg',
        ]]]);
        $this->get('/'.$package->slug)->assertOk()
            ->assertSee('Complete endodontics package')
            ->assertSee('Included first webinar')->assertSee('Included second webinar')
            ->assertDontSee('STALE FIRST WEBINAR')->assertDontSee('9999₴');
    }

    public function test_package_cart_uses_manual_description_and_current_price(): void
    {
        $package = $this->package();
        $package->update(['package_description' => "Two full webinars\nPractical demonstrations"]);
        Livewire::test(ButtonAddCart::class, ['webinar_id' => $package->id])->call('store');
        $item = Cart::content()->first();
        $this->assertSame($package->id, $item->id);
        $this->assertSame('Complete endodontics package', $item->name);
        $this->assertEquals(1200, $item->price);
        Livewire::test(\App\Livewire\Components\Cart::class)
            ->assertSee('Two full webinars')->assertSee('Practical demonstrations');
    }

    public function test_package_cart_falls_back_to_included_webinar_titles_and_does_not_duplicate(): void
    {
        $package = $this->package();
        Livewire::test(ButtonAddCart::class, ['webinar_id' => $package->id])->call('store')->call('store');
        $this->assertSame(1, Cart::count());
        Livewire::test(\App\Livewire\Components\Cart::class)
            ->assertSee('Included first webinar')->assertSee('Included second webinar');
    }

    public function test_adding_an_existing_package_refreshes_stale_cart_details(): void
    {
        $package = $this->package();
        $button = Livewire::test(ButtonAddCart::class, ['webinar_id' => $package->id]);
        $button->call('store');
        $package->update(['price' => '900', 'title' => 'Updated package', 'package_description' => 'Updated contents']);
        $button->call('store');
        $this->assertSame(1, Cart::count());
        $item = Cart::content()->first();
        $this->assertEquals(900, $item->price);
        $this->assertSame('Updated package', $item->name);
        $this->assertSame('Updated contents', $item->options->description);
    }

    public function test_single_webinar_still_has_its_own_price_date_and_group_at_checkout(): void
    {
        $this->actingAs(User::factory()->create());
        $webinar = $this->webinar(['title' => 'Single webinar']);
        $group = Group::create(['webinar_id' => $webinar->id, 'name' => 'Single webinar']);
        Livewire::test(ButtonAddCart::class, ['webinar_id' => $webinar->id])->call('store');
        Livewire::test(\App\Livewire\Components\Cart::class)->assertSee('Single webinar')->assertSee('01.12.2026 - 12:00');
        $token = Str::random(32);
        session(['payment_token' => $token]);
        Livewire::test(Payment::class, ['token' => $token])->assertOk();
        $attempt = PaymentAttempt::where('payment_token', $token)->firstOrFail();
        $this->assertEquals(600, $attempt->amount);
        $this->assertSame($group->id, $attempt->cart_data[0]['group_id']);
        $this->assertFalse($attempt->cart_data[0]['is_series']);
    }

    public function test_account_purchase_button_adds_the_package_and_opens_its_own_page(): void
    {
        $this->actingAs(User::factory()->create());
        $package = $this->package();
        Livewire::test(Tarif::class)->call('addToCart', $package->id)
            ->assertRedirect(route('webinar.show', $package->slug));
        $this->assertSame($package->id, Cart::content()->first()->id);
        $this->assertTrue(session('open_package_cart'));
    }

    public function test_checkout_does_not_require_a_group_for_the_package_itself(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $package = $this->package();
        Livewire::test(ButtonAddCart::class, ['webinar_id' => $package->id])->call('store');
        $token = Str::random(32);
        session(['payment_token' => $token]);
        Livewire::test(Payment::class, ['token' => $token])->assertOk();
        $attempt = PaymentAttempt::where('payment_token', $token)->firstOrFail();
        $this->assertEquals(1200, $attempt->amount);
        $this->assertSame($package->id, $attempt->cart_data[0]['id']);
        $this->assertTrue($attempt->cart_data[0]['is_series']);
    }

    public function test_successful_package_payment_makes_every_included_webinar_available(): void
    {
        $user = User::factory()->create();
        $package = $this->package();
        $children = $package->seriesWebinars;
        Group::create(['webinar_id' => $children[0]->id, 'name' => $children[0]->title]);
        // The other webinar intentionally has no group: it must not be silently skipped.
        $token = Str::random(32);
        $attempt = PaymentAttempt::create([
            'user_id' => $user->id, 'payment_token' => $token, 'liqpay_order_id' => 'order_'.$token,
            'amount' => 1200, 'currency' => 'UAH', 'status' => 'pending',
            'cart_data' => [['id' => $package->id, 'name' => $package->title, 'price' => 1200,
                'is_series' => true, 'is_preorder' => false, 'user_id' => $user->id]],
        ]);
        Sheets::shouldReceive('spreadsheet')->andReturnSelf();
        Sheets::shouldReceive('sheet')->andReturnSelf();
        Sheets::shouldReceive('append')->andReturn(new \Google\Service\Sheets\AppendValuesResponse());
        $data = base64_encode(json_encode([
            'order_id' => $attempt->liqpay_order_id, 'status' => 'success', 'amount' => 1200,
            'currency' => 'UAH', 'payment_id' => 987654321, 'create_date' => now()->getTimestampMs(),
            'description' => 'Package purchase',
        ]));
        $signature = base64_encode(sha1(env('LIQPAY_PRIVATE_KEY').$data.env('LIQPAY_PRIVATE_KEY'), true));
        $request = Request::create('/api/callback/liqpay', 'POST', compact('data', 'signature'));
        $this->assertTrue(app(LiqPayController::class)->process($request)['status']);
        $this->assertSame('paid', $attempt->fresh()->status);
        foreach ($children as $child) {
            $this->assertTrue($user->groups()->where('webinar_id', $child->id)->exists());
        }
        $this->actingAs($user);
        Livewire::test(\App\Livewire\Account\Webinar::class)->assertViewHas('webinars',
            fn ($webinars) => $children->every(fn ($child) => (bool) $webinars->firstWhere('id', $child->id)?->is_purchased));
        $this->assertTrue(app(LiqPayController::class)->process($request)['status']);
        $this->assertSame(1, \App\Models\Order::where('user_id', $user->id)->count());
    }
}
