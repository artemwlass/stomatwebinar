<section class="py-5">
    <div class="container">
        <div class="row align-items-start g-4">
            @if ($webinar->image)
                <div class="col-md-5">
                    <img class="img-fluid rounded" src="{{ asset('storage/' . $webinar->image) }}" alt="{{ $webinar->title }}">
                </div>
            @endif
            <div class="col-md-7">
                <p>Серія вебінарів · {{ $webinar->seriesWebinars->count() }} вебінарів</p>
                <h1>{{ $webinar->title }}</h1>
                <h2 class="h4 mt-4">До пакета входять</h2>
                <p style="white-space: pre-line">{{ $webinar->package_contents }}</p>
                <div class="my-4">
                    @if ((float) $webinar->old_price > (float) $webinar->price)
                        <del class="me-3">{{ $webinar->old_price }}₴</del>
                    @endif
                    <strong class="h3">{{ $webinar->price }}₴</strong>
                </div>
                <livewire:components.button-add-cart :webinar_id="$webinar->id" color_button="blue" />
            </div>
        </div>
    </div>
</section>
