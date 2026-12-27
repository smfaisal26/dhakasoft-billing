{{-- Free photos from Unsplash, one per service: public/images/services/{slug}.jpg --}}
<img src="{{ asset("images/services/{$slug}.jpg") }}" alt="{{ $service['title'] }}" width="960" height="600" @if($lazy ?? false) loading="lazy" @endif class="block w-full aspect-[8/5] object-cover {{ $photoClass ?? '' }}">
