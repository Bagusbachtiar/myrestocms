<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — MyResto</title>
    <link rel="icon" href="data:,">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="bg-gray-100 text-gray-800 antialiased" x-data="{ sidebarOpen: false }">

    {{-- Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed top-0 left-0 z-40 w-64 h-full bg-gray-900 text-white flex flex-col transition-transform duration-300"
    >
        <div class="px-6 py-5 border-b border-gray-700">
            <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold text-orange-400 tracking-tight">
                🍽️ MyResto Admin
            </a>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            @php
            $navItems = [
                ['route' => 'admin.dashboard',      'label' => 'Dashboard',   'icon' => '📊'],
                ['route' => 'admin.orders.index',   'label' => 'Orders',      'icon' => '📋'],
                ['route' => 'admin.customers.index','label' => 'Customers',   'icon' => '👥'],
                ['route' => 'admin.menu-items.index','label'=> 'Menu Items',  'icon' => '🍴'],
            ];
            @endphp

            @foreach($navItems as $nav)
            <a
                href="{{ route($nav['route']) }}"
                class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition-colors
                    {{ request()->routeIs($nav['route'] . '*')
                        ? 'bg-orange-600 text-white'
                        : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}"
            >
                <span>{{ $nav['icon'] }}</span>
                {{ $nav['label'] }}
            </a>
            @endforeach
        </nav>

        <div class="px-4 py-4 border-t border-gray-700">
            <div class="flex items-center gap-3 px-4 mb-3">
                <div class="w-8 h-8 rounded-full bg-orange-600 flex items-center justify-center text-sm font-bold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-400 truncate">Admin</p>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2 text-sm text-gray-400 hover:text-white rounded-xl hover:bg-gray-800 transition-colors">
                ⚙️ Profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2 text-sm text-gray-400 hover:text-red-400 rounded-xl hover:bg-gray-800 transition-colors">
                    🚪 Logout
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile sidebar backdrop --}}
    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

    {{-- Main content --}}
    <div class="lg:ml-64 min-h-screen flex flex-col">

        {{-- Top bar --}}
        <header class="sticky top-0 z-20 bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-lg font-bold text-gray-900">@yield('page-title', 'Dashboard')</h1>
            </div>
            <a href="{{ url('/') }}" target="_blank" class="text-sm text-gray-500 hover:text-orange-600 transition-colors">
                View Site ↗
            </a>
        </header>

        {{-- Flash messages --}}
        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-cloak
            class="mx-6 mt-4 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-xl text-sm flex items-center justify-between">
            <span>✅ {{ session('success') }}</span>
            <button @click="show = false" class="text-green-600 hover:text-green-800">✕</button>
        </div>
        @endif

        @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-cloak
            class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-sm flex items-center justify-between">
            <span>❌ {{ session('error') }}</span>
            <button @click="show = false" class="text-red-600 hover:text-red-800">✕</button>
        </div>
        @endif

        {{-- Page content --}}
        <main class="flex-1 p-6">
            @yield('content')
        </main>
    </div>

</body>
</html>
