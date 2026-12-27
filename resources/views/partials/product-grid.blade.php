<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($products as $p)
        @if($p->isSmsPack())@include('partials.sms-pack', ['pack' => $p])@else @include('partials.product-card')@endif
    @endforeach
</div>
