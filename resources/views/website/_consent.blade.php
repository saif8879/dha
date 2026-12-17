{{-- Cookie choice banner. The Meta Pixel runs only on the live site and only after the visitor allows it (see /cookie-policy). --}}
<script src="/assets/website/consent.js?v={{ @filemtime(public_path('assets/website/consent.js')) }}"@if(app()->isProduction() && config('services.meta_pixel.id')) data-pixel="{{ config('services.meta_pixel.id') }}"@endif defer></script>
