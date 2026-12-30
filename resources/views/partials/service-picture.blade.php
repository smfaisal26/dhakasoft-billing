{{-- Free photos from Unsplash, one per service: public/images/services/{slug}.jpg, and the lighter {slug}-480.webp and {slug}-960.webp made from it. --}}
<picture>
    <source type="image/webp" srcset="{{ asset("images/services/{$slug}-480.webp") }} 480w, {{ asset("images/services/{$slug}-960.webp") }} 960w" sizes="{{ $sizes ?? '(min-width: 768px) 50vw, 100vw' }}">
    <img src="{{ asset("images/services/{$slug}.jpg") }}" alt="{{ $service['title'] }}" width="960" height="600" {!! ($lazy ?? false) ? 'loading="lazy"' : 'fetchpriority="high"' !!} class="block w-full aspect-[8/5] object-cover {{ $photoClass ?? '' }}">
</picture>
