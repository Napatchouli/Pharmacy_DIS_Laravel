<!doctype html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Pharmacy DIS') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="dis-auth-body">
        <main class="dis-auth-frame">
            <section class="dis-auth-sheet">
                <div class="dis-brand-lockup">
                    <span class="dis-brand-mark">DIS</span>
                    <span>Drug Information Service</span>
                </div>
                {{ $slot }}
            </section>
        </main>
        @livewireScripts
    </body>
</html>
