@props(['product', 'showPrice' => false, 'showBuy' => false])

<article {{ $attributes->class(['product-card']) }}>
    <a @class(['product-card-link', 'product-card-link--buy' => $showBuy])
        href="{{ route('product', ['product' => $product->slug]) }}"
        @if($showBuy) aria-label="Beli {{ $product->name }}" @endif>
        <x-service-photo :kind="$product->image" />
        <div class="card-body">
            <div class="card-info">
                <span class="card-category">{{ $product->categoryName() }}</span>
                <h3>{{ $product->name }}</h3>
            </div>
            <p>{{ $product->summary }}</p>
            @if($showPrice || $showBuy)
                <div class="card-action">
                    @if($showPrice)
                        <p class="card-price">{{ $product->priceLabel() }} @if($product->sample && $product->rate !== null)<small>Tarif contoh</small>@endif</p>
                    @endif
                    @if($showBuy)
                        <span class="landing-button landing-button--terra landing-button--small">Beli</span>
                    @endif
                </div>
            @endif
        </div>
    </a>
</article>
