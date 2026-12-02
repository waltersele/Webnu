{{-- Tailwind compilado (scripts/build-landing-css.sh). Va al final del <head>, como el antiguo CDN, para ganar la cascada a fuentes y estilos propios. --}}
<link rel="stylesheet" href="{{ asset('css/landing-tailwind.css') }}?v={{ @filemtime(public_path('css/landing-tailwind.css')) }}"/>
