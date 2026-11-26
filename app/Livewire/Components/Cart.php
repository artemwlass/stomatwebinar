<?php

namespace App\Livewire\Components;

use App\Events\SendRegisterEmailUser;
use App\Livewire\LiqPay\PaymentForm;
use App\Livewire\Payment\Payment;
use App\Models\User;
use App\Services\Liqpay;
use App\Support\PromoCodeCalculator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class Cart extends Component
{
    protected $listeners = ['cartUpdated' => '$refresh'];
    public $name;
    public $phone;
    public $surname;
    public $email;
    public string $promoCode = '';
    public ?string $appliedPromoCode = null;
    public ?string $promoError = null;

    public function mount()
    {
        $user = Auth::user();
        $this->name = $user?->name ?? '';
        $this->surname = $user?->surname ?? '';
        $this->email = $user?->email ?? '';
        $this->phone = $user?->phone ?? '';
        $this->appliedPromoCode = session('cart_promo_code');
        $this->promoCode = $this->appliedPromoCode ?? '';
    }

    public function destroy($id)
    {
        $cartItem = \Gloudemans\Shoppingcart\Facades\Cart::search(function ($cartItem, $rowId) use ($id) {
            return $rowId === $id;
        })->first();

        if ($cartItem) {
            \Gloudemans\Shoppingcart\Facades\Cart::remove($id);
            if (\Gloudemans\Shoppingcart\Facades\Cart::count() === 0) {
                session()->forget('cart_promo_code');
                $this->appliedPromoCode = null;
                $this->promoCode = '';
            }
            $this->dispatch('cartUpdated');
        }
    }

    public function applyPromoCode()
    {
        $this->promoError = null;

        if (\Gloudemans\Shoppingcart\Facades\Cart::count() === 0) {
            $this->promoError = 'Кошик порожній';
            return;
        }

        $promoCode = PromoCodeCalculator::findValidDiscount($this->promoCode);

        if (!$promoCode) {
            session()->forget('cart_promo_code');
            $this->appliedPromoCode = null;
            $this->promoError = 'Промокод не знайдено або він вже не діє';
            return;
        }

        $this->appliedPromoCode = $promoCode->code;
        $this->promoCode = $promoCode->code;
        session(['cart_promo_code' => $promoCode->code]);
        $this->dispatch('cartUpdated');
    }

    public function removePromoCode()
    {
        session()->forget('cart_promo_code');
        $this->appliedPromoCode = null;
        $this->promoCode = '';
        $this->promoError = null;
        $this->dispatch('cartUpdated');
    }

    public function getSubtotalAmountProperty(): float
    {
        return PromoCodeCalculator::cartSubtotal();
    }

    public function getDiscountAmountProperty(): float
    {
        return PromoCodeCalculator::discountData($this->appliedPromoCode, $this->subtotalAmount)['discount_amount'];
    }

    public function getTotalAmountProperty(): float
    {
        return PromoCodeCalculator::discountData($this->appliedPromoCode, $this->subtotalAmount)['total_amount'];
    }



    #[On('formOrder')]
    public function store($formData)
    {
        $this->name = $formData['name'];
        $this->phone = $formData['phone'];
        $this->email = $formData['email'];
        $this->surname = $formData['surname'];


        // Валидация входных данных
        $this->validate([
            'name' => 'required|string',
            'phone' => 'required|string',
            'email' => 'required|string',
            'surname' => 'required|string',
        ]);
        // Предположим, что $this->email уже заполнен
        $user = User::where('email', $this->email)->first();

        if (!$user) {
            // Пользователь не найден, создаем нового
            $user = User::create([
                'name' => $this->name,
                'surname' => $this->surname,
                'phone' => $this->phone,
                'email' => $this->email,
                'password' => Hash::make('vYjDsM7kkZ'), // Установите безопасный пароль
            ]);
            try {
                event(new SendRegisterEmailUser($user, 'vYjDsM7kkZ'));
            } catch (\Symfony\Component\Mailer\Exception\TransportException $e) {
                Log::error("Ошибка отправки почты: " . $e->getMessage());
            }

        } else {
            // Пользователь найден, проверяем наличие фамилии и телефона

            if (!$user->surname) {
                $user->surname = $this->surname;
            }
            if (!$user->phone) {
                $user->phone = $this->phone;
            }
            $user->save();
        }

        // Авторизация пользователя
        Auth::login($user);

        if ($this->appliedPromoCode && !PromoCodeCalculator::findValidDiscount($this->appliedPromoCode)) {
            session()->forget('cart_promo_code');
            $this->appliedPromoCode = null;
        }

        $paymentToken = Str::random(32);
        session(['payment_token' => $paymentToken]);
        return redirect()->to('/payment-form/' . $paymentToken);
    }

    public function render()
    {
        return view('livewire.components.cart');
    }
}
