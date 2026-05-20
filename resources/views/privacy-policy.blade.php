<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $content->title }} - {{ config('app.name', 'Laravel') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-100 text-stone-950">
        <main class="mx-auto max-w-3xl px-6 py-16">
            <section class="rounded-3xl border border-stone-200 bg-white p-8 shadow-sm sm:p-10">
                <div class="mb-8 flex items-center justify-end">
                    <img
                        src="{{ asset('demos-logo.png') }}"
                        alt="{{ config('app.name', 'DEMOS') }}"
                        class="h-10 w-auto"
                    >
                </div>

                <p class="mb-3 text-sm font-semibold uppercase tracking-[0.2em] text-orange-600">Legal</p>
                <h1 class="text-4xl font-semibold tracking-tight text-stone-950">{{ $content->title }}</h1>

                @if ($content->summary)
                    <p class="mt-4 text-base leading-7 text-stone-500">{{ $content->summary }}</p>
                @endif

                <p class="mt-3 text-sm text-stone-400">Last updated: {{ $content->updated_at->format('F j, Y') }}</p>

                <div class="mt-8 space-y-4 text-base leading-7 text-stone-600">
                    @foreach (array_filter(array_map('trim', preg_split('/\n+/', $content->getRawOriginal('body')))) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                @if ($other)
                    <div class="mt-10 border-t border-stone-100 pt-6">
                        <a
                            href="{{ route('terms-of-service') }}"
                            class="text-sm text-stone-500 hover:text-orange-600"
                        >View {{ $other->title }} &rarr;</a>
                    </div>
                @endif
            </section>
        </main>
    </body>
</html>
