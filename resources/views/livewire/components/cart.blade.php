<div>

        <div class="modal-dialog">
            <div class="modal-content">
                @if(\Gloudemans\Shoppingcart\Facades\Cart::count() > 0)
                <div class="modal-header">
                    <h2 class="modal-title" id="orderModalLabel">Ваше замовлення</h2>
                    <!-- Add product details here (name, price, etc.) -->

                    <div class="modal-cart">
                        @foreach(\Gloudemans\Shoppingcart\Facades\Cart::content() as $item)
                            <div class="modal-cart__item">
                                <div class="item-name">
                                    <h6>
                                        {{$item->name}}
                                    </h6>
                                    @if($item->options->is_series)
                                        <p style="white-space: pre-line">{{ $item->options->description }}</p>
                                    @else
                                    <p>
                                        {{$item->options->date}} - {{$item->options->time}}
                                    </p>
                                    @endif
                                </div>
                                <div class="item-price">
                                    <p>
                                        {{$item->price}}₴
                                    </p>
                                </div>
                                <div class="dismis-item">
                                    <a wire:click.prevent="destroy('{{ $item->rowId }}')"
                                       wire:loading.attr="disabled"
                                       wire:target="destroy('{{ $item->rowId }}')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14" fill="none">
                                            <path fill-rule="evenodd" clip-rule="evenodd" d="M6.83805 6.42391L0.937637 0.305664L0.217833 0.999841L6.11825 7.11808L0 13.0185L0.694178 13.7383L6.81243 7.83789L12.713 13.9563L13.4328 13.2621L7.53223 7.14371L13.6507 1.24312L12.9565 0.523319L6.83805 6.42391Z" fill="black" fill-opacity="0.5"/>
                                        </svg></a>

                                </div>

                            </div>
                        @endforeach

                    </div>
                    <div class="modal-cart__total">
                        <p>
                            Сумма:
                            <span>{{ number_format($this->subtotalAmount, 2, '.', ' ') }}₴</span>
                        </p>
                        <div class="mt-3">
                            <div class="input-group">
                                <input
                                    type="text"
                                    class="form-control"
                                    placeholder="Промокод"
                                    wire:model="promoCode"
                                    @if($appliedPromoCode) disabled @endif
                                >
                                @if($appliedPromoCode)
                                    <button type="button" class="btn btn-outline-secondary" wire:click="removePromoCode">
                                        Прибрати
                                    </button>
                                @else
                                    <button type="button" class="btn btn-outline-dark" wire:click="applyPromoCode">
                                        Застосувати
                                    </button>
                                @endif
                            </div>

                            @if($promoError)
                                <p class="text-danger small mt-2 mb-0">{{ $promoError }}</p>
                            @endif

                            @if($appliedPromoCode)
                                <p class="text-success small mt-2 mb-0">
                                    Промокод {{ $appliedPromoCode }} застосовано:
                                    -{{ number_format($this->discountAmount, 2, '.', ' ') }}₴
                                </p>
                            @endif
                        </div>

                        @if($this->discountAmount > 0)
                            <p class="mt-3">
                                До сплати:
                                <span>{{ number_format($this->totalAmount, 2, '.', ' ') }}₴</span>
                            </p>
                        @endif
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

                </div>
                <div class="modal-body">
                    <!-- Form for order -->
{{--                    <form class="order-form" action="https://www.liqpay.ua/api/3/checkout">--}}
                    <form class="order-form">
                        <div class="mb-4">
                            <!-- Input for customer name -->
                            <input placeholder="Ваше ім'я" type="text" class="form-control" id="name" name="name" value="{{ $name }}" wire:model="name" required>
                        </div>
                        <div class="mb-4">
                            <!-- Input for customer name -->
                            <input placeholder="Ваше прiзвище" type="text" class="form-control" id="surname" name="surname" value="{{ $surname }}" wire:model="surname" required>
                        </div>
                        <div class="mb-4">
                            <!-- Input for customer email -->
                            <input placeholder="Ваша пошта" type="email" class="form-control" id="email" name="email" value="{{ $email }}" wire:model="email" required>
                        </div>
                        <div class="mb-4" wire:ignore>
                            <!-- Input for customer phone -->
                            <input placeholder="Ваш телефон" type="tel" class="form-control" id="phone" name="phone" value="{{ $phone }}" required>
                        </div>
                        <!-- Add more product details if needed -->
                        <button type="submit" class="btn btn-success">Замовити</button>

                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" id="termsCheckbox" required>
                            <label class="form-check-label" for="termsCheckbox">Підтверджую, що Я уважно ознайомився(лася) з даною інструкцією з накладеними на ній правилами вебінару - *обов'язкове поле
                            </label>
                        </div>
                    </form>
                </div>
                @else
                    <div class="modal-header">
                        <h2 class="modal-title" id="orderModalLabel">Ваше замовлення</h2>
                        <!-- Add product details here (name, price, etc.) -->

                        <div class="modal-cart">
                            <div class="modal-cart__item">
                                <div class="item-name">
                                    <h6>
                                        У кошику порожньо
                                    </h6>
                                </div>


                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Form for order -->
                        {{--                    <form class="order-form" action="https://www.liqpay.ua/api/3/checkout">--}}
                        <form class="order-form">
                            <div class="mb-4">
                                <!-- Input for customer name -->
                                <input placeholder="Ваше ім'я" type="text" class="form-control" id="name" name="name" value="{{ $name }}" wire:model="name" required>
                            </div>
                            <div class="mb-4">
                                <!-- Input for customer name -->
                                <input placeholder="Ваше прiзвище" type="text" class="form-control" id="surname" name="surname" value="{{ $surname }}" wire:model="surname" required>
                            </div>
                            <div class="mb-4">
                                <!-- Input for customer email -->
                                <input placeholder="Ваша пошта" type="email" class="form-control" id="email" name="email" value="{{ $email }}" wire:model="email" required>
                            </div>
                            <div class="mb-4" wire:ignore>
                                <!-- Input for customer phone -->
                                <input placeholder="Ваш телефон" type="tel" class="form-control" id="phone" name="phone" value="{{ $phone }}" required>
                            </div>
                            <!-- Add more product details if needed -->
                            <button type="submit" class="btn btn-success" disabled>Замовити</button>

                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="termsCheckbox" required>
                                <label class="form-check-label" for="termsCheckbox">Підтверджую, що Я уважно ознайомився(лася) з даною інструкцією з накладеними на ній правилами вебінару - *обов'язкове поле
                                </label>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>

</div>
<script>
    document.addEventListener('livewire:init', () => {
        const reinitPhoneMasks = () => {
            requestAnimationFrame(() => {
                setTimeout(() => {
                    window.initPhoneMasks();
                }, 0);
            });
        };

        Livewire.on('cartUpdated', (event) => {
            reinitPhoneMasks();
        });
        const form = document.querySelector('.order-form');
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            // Сбор данных из формы
            const formData = {
                name: form.querySelector('#name').value,
                surname: form.querySelector('#surname').value,
                phone: form.querySelector('#phone').value,
                email: form.querySelector('#email').value,
            };

            // Отправка данных через Livewire
        @this.dispatch('formOrder', { formData: formData });

            // Очистка формы
            // Keep entered profile details visible if validation fails.
        });
    })
</script>
