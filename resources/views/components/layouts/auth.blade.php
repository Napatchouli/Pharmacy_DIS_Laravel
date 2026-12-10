<!doctype html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Pharmacy DIS') }}</title>
        @vite(['resources/css/app.css', 'resources/css/modern-ui.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="dis-auth-body">
        <div class="dis-toast-region" data-dis-toast-root role="region" aria-label="การแจ้งเตือน" aria-live="polite" aria-atomic="true"></div>
        @if (session()->has('dis_toast'))
            @php
                $disToast = session('dis_toast');
            @endphp
            <div data-dis-session-toast data-toast-type="{{ $disToast['type'] ?? 'success' }}" data-toast-message="{{ $disToast['message'] ?? '' }}"></div>
        @endif
        <main class="dis-auth-frame">
            <section class="dis-auth-sheet">
                <div class="dis-brand-lockup">
                    <span class="dis-brand-mark">
                        <x-heroicon-o-beaker class="dis-brand-icon" aria-hidden="true" />
                        <span>DIS</span>
                    </span>
                    <span>Drug Information Service</span>
                </div>
                @php
                    $layoutUser = auth()->user()?->fresh();
                @endphp
                @if ($layoutUser?->is_active)
                    <nav class="dis-site-nav" aria-label="เมนูหลัก">
                        <a class="{{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
                            <x-heroicon-o-home class="dis-nav-icon" aria-hidden="true" />
                            <span>หน้าหลัก</span>
                        </a>
                        @livewire('notifications.menu')
                        <a class="{{ request()->routeIs('news.*') ? 'is-active' : '' }}" href="{{ route('news.index') }}" @if (request()->routeIs('news.*')) aria-current="page" @endif>
                            <x-heroicon-o-megaphone class="dis-nav-icon" aria-hidden="true" />
                            <span>ข่าวประกาศ</span>
                        </a>
                        <a class="{{ request()->routeIs('cases.*') ? 'is-active' : '' }}" href="{{ route('cases.index') }}" @if (request()->routeIs('cases.*')) aria-current="page" @endif>
                            <x-heroicon-o-briefcase class="dis-nav-icon" aria-hidden="true" />
                            <span>เคส</span>
                        </a>
                        <a class="{{ request()->routeIs('articles.*') ? 'is-active' : '' }}" href="{{ route('articles.index') }}" @if (request()->routeIs('articles.*')) aria-current="page" @endif>
                            <x-heroicon-o-book-open class="dis-nav-icon" aria-hidden="true" />
                            <span>บทความ</span>
                        </a>
                        @if ($layoutUser->hasRole('dis'))
                            <a class="{{ request()->routeIs('history.*') ? 'is-active' : '' }}" href="{{ route('history.index') }}" @if (request()->routeIs('history.*')) aria-current="page" @endif>
                                <x-heroicon-o-clock class="dis-nav-icon" aria-hidden="true" />
                                <span>ประวัติ</span>
                            </a>
                            <a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                <x-heroicon-o-chart-bar class="dis-nav-icon" aria-hidden="true" />
                                <span>Dashboard</span>
                            </a>
                            <a class="{{ request()->routeIs('graph.*') ? 'is-active' : '' }}" href="{{ route('graph.index') }}" @if (request()->routeIs('graph.*')) aria-current="page" @endif>
                                <x-heroicon-o-share class="dis-nav-icon" aria-hidden="true" />
                                <span>Knowledge Graph</span>
                            </a>
                        @endif
                        <a class="{{ request()->routeIs('profile') ? 'is-active' : '' }}" href="{{ route('profile') }}" @if (request()->routeIs('profile')) aria-current="page" @endif>
                            <x-heroicon-o-user-circle class="dis-nav-icon" aria-hidden="true" />
                            <span>โปรไฟล์</span>
                        </a>
                        <span class="dis-site-nav__spacer" aria-hidden="true"></span>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="dis-link-button" type="submit">
                                <x-heroicon-o-arrow-right-start-on-rectangle aria-hidden="true" />
                                <span>ออกจากระบบ</span>
                            </button>
                        </form>
                    </nav>
                @endif
                {{ $slot }}
            </section>
        </main>
        @livewireScripts
    </body>
</html>
