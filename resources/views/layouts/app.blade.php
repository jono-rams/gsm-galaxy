<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'GSM Galaxy') }}</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:500,600,700|inter:400,500,600,700" rel="stylesheet">
    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-brand-light text-brand-dark font-sans antialiased flex flex-col min-h-screen">
    <div id="app" class="flex-grow flex flex-col">
        <!-- Announcement Bar -->
        <div class="bg-brand-dark text-gray-300 text-xs py-2 px-4 text-center border-b border-gray-800 print:hidden">
            Trinidad &amp; Tobago Unlocked Smartphones &middot; Verified Global &amp; EEA ROMs &middot; AWS Band 4 Ready
        </div>

        <!-- Top Navigation -->
        <nav x-data="{ open: false }" class="bg-white border-b border-gray-200 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16 items-center gap-4">
                    <div class="flex items-center gap-6">
                        <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-bold text-brand-dark no-underline tracking-tight hover:text-brand-purple shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-brand-purple" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span>{{ config('app.name', 'GSM Galaxy') }}</span>
                        </a>

                        @php
                            $compareCount = count((array) session('compare_ids', []));
                        @endphp
                        <div class="hidden lg:flex items-center gap-1">
                            <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-lg text-sm font-medium no-underline transition {{ request()->routeIs('home', 'home.index') ? 'bg-purple-50 text-brand-purple font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-dark' }}">
                                Home
                            </a>
                            <a href="{{ route('store.index') }}" class="px-3 py-1.5 rounded-lg text-sm font-medium no-underline transition {{ request()->routeIs('store.*', 'shop.*') ? 'bg-purple-50 text-brand-purple font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-dark' }}">
                                Products
                            </a>
                            <a href="{{ route('wizard.index') }}" class="px-3 py-1.5 rounded-lg text-sm font-medium no-underline transition {{ request()->routeIs('wizard.*') ? 'bg-purple-50 text-brand-purple font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-dark' }}">
                                Discovery Wizard
                            </a>
                            <a href="{{ route('compare.index') }}" class="px-3 py-1.5 rounded-lg text-sm font-medium no-underline transition inline-flex items-center gap-1.5 {{ request()->routeIs('compare.*') ? 'bg-purple-50 text-brand-purple font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-dark' }}">
                                <span>Compare Specs</span>
                                @if ($compareCount > 0)
                                    <span class="px-1.5 py-0.5 text-xs font-semibold leading-none rounded-md bg-brand-purple text-white tabular-nums">{{ $compareCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('contact.index') }}" class="px-3 py-1.5 rounded-lg text-sm font-medium no-underline transition {{ request()->routeIs('contact.*') ? 'bg-purple-50 text-brand-purple font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-dark' }}">
                                Contact Us
                            </a>
                        </div>
                    </div>

                    <!-- Search Bar (Hidden on Mobile) -->
                    <form action="{{ route('store.index') }}" method="GET" class="hidden md:flex flex-1 max-w-sm">
                        <div class="relative w-full">
                            <input
                                type="text"
                                id="navbar-search"
                                name="search"
                                value="{{ request()->routeIs('store.*', 'shop.*') ? request('search') : '' }}"
                                placeholder="Search brand, model, chipset..."
                                class="w-full pl-3.5 pr-9 py-1.5 rounded-lg border border-gray-300 bg-gray-50 focus:bg-white focus:border-brand-purple focus:ring-1 focus:ring-brand-purple text-sm text-gray-800"
                            >
                            <button type="submit" aria-label="Search store" class="absolute right-0 top-0 mt-2 mr-2.5 text-gray-400 hover:text-brand-purple">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </div>
                    </form>

                    <div class="hidden sm:flex sm:items-center gap-3">
                        @php
                            $cartCount = Auth::check() ? Auth::user()->cartItems()->sum('quantity') : 0;
                        @endphp
                        <a href="{{ route('cart.index') }}" class="text-gray-700 hover:text-brand-purple p-1.5 relative no-underline" title="Shopping Cart">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[11px] font-semibold leading-none text-white bg-brand-purple rounded-full tabular-nums">
                                {{ $cartCount }}
                            </span>
                        </a>

                        @guest
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="text-sm font-medium text-gray-700 hover:text-brand-purple ml-1 no-underline">{{ __('Login') }}</a>
                            @endif
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="px-3.5 py-1.5 bg-brand-purple text-white text-sm font-semibold rounded-lg hover:bg-purple-900 transition no-underline">{{ __('Sign Up') }}</a>
                            @endif
                        @else
                            <a href="{{ route('loyalty.dashboard') }}" class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 border border-gray-200 text-xs font-semibold text-brand-dark no-underline transition tabular-nums" title="VIP Loyalty Dashboard">
                                <span>{{ Auth::user()->vip_tier ?? 'Bronze' }}</span>
                                <span class="text-gray-400">&middot;</span>
                                <span>{{ Auth::user()->xp_points ?? 0 }} XP</span>
                            </a>

                            <div class="relative" x-data="{ dropdownOpen: false }" @click.away="dropdownOpen = false">
                                <button @click="dropdownOpen = !dropdownOpen" type="button" class="flex items-center text-sm font-medium text-brand-dark hover:text-brand-purple focus:outline-none transition">
                                    {{ Auth::user()->name }}
                                    <svg class="ml-1 h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div x-show="dropdownOpen" x-transition class="origin-top-right absolute right-0 mt-2 w-52 rounded-lg border border-gray-200 shadow-sm py-1 bg-white focus:outline-none z-50" style="display: none;">
                                    <div class="px-4 py-2 border-b border-gray-100 text-xs text-gray-500 tabular-nums">
                                        {{ Auth::user()->vip_tier ?? 'Bronze' }} VIP &middot; {{ Auth::user()->xp_points ?? 0 }} XP
                                    </div>
                                    @if (Auth::user()->role === 'admin')
                                        <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm text-brand-purple font-semibold hover:bg-gray-50 no-underline">
                                            Admin Dashboard
                                        </a>
                                    @endif
                                    <a href="{{ route('loyalty.dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 no-underline">
                                        VIP Loyalty Club
                                    </a>
                                    <a href="{{ route('cart.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 no-underline tabular-nums">
                                        Shopping Cart ({{ $cartCount }})
                                    </a>
                                    <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 no-underline">
                                        My Orders &amp; Receipts
                                    </a>
                                    <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 no-underline border-t border-gray-100">
                                        {{ __('Logout') }}
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                                        @csrf
                                    </form>
                                </div>
                            </div>
                        @endguest
                    </div>

                    <!-- Mobile menu button -->
                    <div class="-mr-2 flex items-center sm:hidden">
                        <button @click="open = !open" type="button" class="text-gray-700 hover:text-brand-purple p-2 focus:outline-none" aria-label="Toggle menu">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path :class="{'hidden': open, 'inline-flex': !open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                <path :class="{'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div :class="{'block': open, 'hidden': !open}" class="hidden sm:hidden bg-white border-t border-gray-200">
                <div class="px-4 pt-3 pb-4 space-y-1">
                    <form action="{{ route('store.index') }}" method="GET" class="mb-3">
                        <input type="text" id="mobile-search" name="search" value="{{ request()->routeIs('store.*', 'shop.*') ? request('search') : '' }}" placeholder="Search brand, model, chipset..." class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-800">
                    </form>
                    <a href="{{ route('home') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">Home</a>
                    <a href="{{ route('store.index') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">Products</a>
                    <a href="{{ route('wizard.index') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">Discovery Wizard</a>
                    <a href="{{ route('compare.index') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline tabular-nums">Compare Specs ({{ $compareCount }})</a>
                    <a href="{{ route('contact.index') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">Contact Us</a>
                    <a href="{{ route('cart.index') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline tabular-nums">Cart ({{ $cartCount }})</a>
                    @auth
                        <a href="{{ route('loyalty.dashboard') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">VIP Loyalty Club</a>
                        <a href="{{ route('orders.index') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">My Orders</a>
                    @endauth
                    @guest
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="block px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-100 rounded-lg no-underline">{{ __('Login') }}</a>
                        @endif
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="block px-3 py-2 text-sm font-semibold text-brand-purple hover:bg-purple-50 rounded-lg no-underline">{{ __('Register') }}</a>
                        @endif
                    @else
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <div class="px-3 mb-2">
                                <div class="text-sm font-semibold text-brand-dark">{{ Auth::user()->name }}</div>
                                <div class="text-xs text-gray-500 tabular-nums">{{ Auth::user()->vip_tier ?? 'Bronze' }} VIP &middot; {{ Auth::user()->xp_points ?? 0 }} XP</div>
                            </div>
                            <div class="space-y-1">
                                @if (Auth::user()->role === 'admin')
                                    <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 text-sm font-semibold text-brand-purple hover:bg-purple-50 rounded-lg no-underline">
                                        Admin Dashboard
                                    </a>
                                @endif
                                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="block px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg no-underline">
                                    {{ __('Logout') }}
                                </a>
                            </div>
                        </div>
                    @endguest
                </div>
            </div>
        </nav>

        <!-- Global Flash Alerts -->
        @php
            $flashSuccess = session('alert_success') ?? session('success');
            $flashWarning = session('alert_warning') ?? session('warning');
            $flashError = session('alert_error') ?? session('error');
        @endphp
        @if ($flashSuccess || $flashError || $flashWarning)
            <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4 space-y-2 print:hidden">
                @if ($flashSuccess)
                    <div class="bg-green-50 border border-green-300 text-green-800 px-4 py-3 rounded-lg text-sm font-medium" role="alert">
                        {{ $flashSuccess }}
                    </div>
                @endif
                @if ($flashWarning)
                    <div class="bg-amber-50 border border-amber-300 text-amber-800 px-4 py-3 rounded-lg text-sm font-medium" role="alert">
                        {{ $flashWarning }}
                    </div>
                @endif
                @if ($flashError)
                    <div class="bg-red-50 border border-red-300 text-red-800 px-4 py-3 rounded-lg text-sm font-medium" role="alert">
                        {{ $flashError }}
                    </div>
                @endif
            </div>
        @endif

        <main class="flex-grow">
            @yield('content')
        </main>

        <footer class="bg-brand-dark text-gray-300 py-10 text-sm border-t border-gray-800 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-lg font-bold text-white mb-3">GSM Galaxy</h3>
                    <p class="text-gray-400 text-sm leading-relaxed">Unlocked smartphones for Trinidad &amp; Tobago with verified Global, EEA, and CN ROMs, AWS Band 4 checks, and Smart Match Scores.</p>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-3">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="{{ route('store.index') }}" class="text-gray-300 hover:text-white transition no-underline">Products</a></li>
                        <li><a href="{{ route('wizard.index') }}" class="text-gray-300 hover:text-white transition no-underline">Discovery Wizard</a></li>
                        <li><a href="{{ route('compare.index') }}" class="text-gray-300 hover:text-white transition no-underline">Compare Phones</a></li>
                        <li><a href="{{ route('store.index', ['ip_rating' => 'IP68']) }}" class="text-gray-300 hover:text-white transition no-underline">IP68 Water-Resistant Phones</a></li>
                        <li><a href="{{ route('contact.index') }}" class="text-gray-300 hover:text-white transition no-underline">Contact Support</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-3">Newsletter</h4>
                    <p class="text-gray-400 mb-3">Subscribe for stock alerts and regional ROM updates.</p>
                    <div class="flex">
                        <input type="email" id="newsletter_email" name="newsletter_email" placeholder="Email address" class="px-3 py-2 w-full rounded-l-lg border border-gray-700 bg-gray-800 text-white placeholder-gray-400 text-sm focus:border-brand-accent focus:ring-0">
                        <button type="button" class="bg-brand-purple hover:bg-purple-900 text-white px-4 py-2 rounded-r-lg text-sm font-semibold transition">Subscribe</button>
                    </div>
                </div>
            </div>
            <div class="mt-8 border-t border-gray-800 pt-6 text-center text-gray-500 text-xs">
                &copy; {{ date('Y') }} GSM Galaxy. All rights reserved.
            </div>
        </footer>
    </div>

    <x-chatbot-widget />
</body>
</html>
