<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MyResto Catering — Premium Catering Services</title>
    <link rel="icon" href="data:,">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('cart', {
                open:           false,
                step:           'cart', // 'cart' | 'checkout' | 'success'
                items:          @json($cartItems),
                count:          {{ $cartCount }},
                total:          {{ $cartTotal }},
                loading:        false,
                error:          null,
                toast:          null,
                bump:           false,
                successOrder:   null,
                successMessage: null,
                csrf:           '{{ csrf_token() }}',

                headers() {
                    return {
                        'Content-Type':  'application/json',
                        'Accept':        'application/json',
                        'X-CSRF-TOKEN':  this.csrf,
                    };
                },

                sync(data) {
                    this.items = data.items;
                    this.count = data.count;
                    this.total = data.total;
                    if (data.removed) {
                        this.error = 'Some items were removed — they are no longer available.';
                    }
                },

                showToast(msg) {
                    this.toast = msg;
                    clearTimeout(this._toastTimer);
                    this._toastTimer = setTimeout(() => this.toast = null, 2500);
                },

                async add(menuItemId) {
                    this.loading = true;
                    this.error   = null;
                    try {
                        const res  = await fetch('/cart/add', { method: 'POST', headers: this.headers(), body: JSON.stringify({ menu_item_id: menuItemId }) });
                        const data = await res.json();
                        if (!res.ok) { this.error = data.error || 'Could not add item.'; return; }
                        this.sync(data);
                        this.showToast('Added to cart!');
                        this.bump = true;
                        setTimeout(() => this.bump = false, 400);
                    } catch { this.error = 'Network error. Please try again.'; }
                    finally   { this.loading = false; }
                },

                async update(id, qty) {
                    this.loading = true;
                    try {
                        const res  = await fetch(`/cart/${id}`, { method: 'PATCH', headers: this.headers(), body: JSON.stringify({ qty }) });
                        const data = await res.json();
                        this.sync(data);
                    } catch { this.error = 'Could not update item.'; }
                    finally   { this.loading = false; }
                },

                async remove(id) {
                    this.loading = true;
                    try {
                        const res  = await fetch(`/cart/${id}`, { method: 'DELETE', headers: this.headers() });
                        const data = await res.json();
                        this.sync(data);
                    } catch { this.error = 'Could not remove item.'; }
                    finally   { this.loading = false; }
                },

                async clear() {
                    this.loading = true;
                    try {
                        await fetch('/cart/clear', { method: 'DELETE', headers: this.headers() });
                        this.items = []; this.count = 0; this.total = 0;
                        this.open  = false; this.step  = 'cart';
                    } catch { this.error = 'Could not clear cart.'; }
                    finally   { this.loading = false; }
                },

                async checkout(form) {
                    if (!this.count) { this.error = 'Your cart is empty.'; return; }
                    this.loading = true;
                    this.error   = null;
                    try {
                        const res  = await fetch('/checkout', { method: 'POST', headers: this.headers(), body: JSON.stringify(form) });
                        const data = await res.json();
                        if (!res.ok) {
                            if (data.errors) {
                                const first = Object.values(data.errors)[0];
                                this.error = Array.isArray(first) ? first[0] : first;
                            } else {
                                this.error = data.error || 'Checkout failed.';
                            }
                            return;
                        }
                        this.items = []; this.count = 0; this.total = 0;
                        window.location.href = data.redirect_url;
                    } catch { this.error = 'Network error. Please try again.'; }
                    finally   { this.loading = false; }
                },
            });
        });
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
        @keyframes cart-bump {
            0%   { transform: scale(1); }
            40%  { transform: scale(1.35); }
            70%  { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
        .cart-bump { animation: cart-bump 0.4s ease; }
    </style>
</head>
<body class="bg-white text-gray-800 font-sans antialiased">

    {{-- ===== NAVBAR ===== --}}
    <nav
        x-data="{ open: false, scrolled: false }"
        x-init="window.addEventListener('scroll', () => scrolled = window.scrollY > 50)"
        :class="scrolled ? 'bg-white shadow-md' : 'bg-transparent'"
        class="fixed top-0 left-0 right-0 z-50 transition-all duration-300"
    >
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="#" class="text-2xl font-bold text-orange-600 tracking-tight">MyResto</a>

            {{-- Desktop Nav --}}
            <ul class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-700">
                <li><a href="#hero" class="hover:text-orange-600 transition-colors">Dashboard</a></li>
                <li><a href="#menu" class="hover:text-orange-600 transition-colors">Menu</a></li>
                <li><a href="#info" class="hover:text-orange-600 transition-colors">Info</a></li>
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 bg-gray-900 hover:bg-gray-700 text-white text-xs font-semibold px-4 py-2 rounded-full transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Admin
                    </a>
                </li>
            </ul>

            {{-- Cart icon --}}
            <button x-data @click="$store.cart.open = true" :class="$store.cart.bump ? 'cart-bump' : ''" class="relative p-2 text-gray-700 hover:text-orange-600 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span
                    x-data
                    x-show="$store.cart.count > 0"
                    x-text="$store.cart.count"
                    x-cloak
                    class="absolute -top-1 -right-1 bg-orange-600 text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center"
                ></span>
            </button>

            {{-- Mobile hamburger --}}
            <button @click="open = !open" class="md:hidden p-2 rounded-md text-gray-700">
                <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-show="open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Mobile Menu --}}
        <div x-show="open" x-cloak class="md:hidden bg-white border-t border-gray-100 px-6 pb-4">
            <ul class="flex flex-col gap-4 pt-4 text-sm font-medium text-gray-700">
                <li><a href="#hero" @click="open = false" class="block hover:text-orange-600">Dashboard</a></li>
                <li><a href="#menu" @click="open = false" class="block hover:text-orange-600">Menu</a></li>
                <li><a href="#info" @click="open = false" class="block hover:text-orange-600">Info</a></li>
            </ul>
        </div>
    </nav>

    {{-- ===== TOAST ===== --}}
    <div x-data x-show="$store.cart.toast" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[70] pointer-events-none">
        <div class="flex items-center gap-2.5 bg-gray-900 text-white text-sm font-semibold px-5 py-3 rounded-full shadow-xl">
            <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <span x-text="$store.cart.toast"></span>
        </div>
    </div>

    {{-- ===== CART DRAWER ===== --}}
    <div x-data x-show="$store.cart.open" x-cloak
         :class="$store.cart.step === 'checkout' ? 'items-center justify-center' : 'justify-end'"
         class="fixed inset-0 z-[60] flex">

        {{-- Backdrop --}}
        <div
            @click="if($store.cart.step !== 'checkout') { $store.cart.open = false; $store.cart.step = 'cart'; }"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="absolute inset-0 bg-black/50"
        ></div>

        {{-- Drawer panel --}}
        <div
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            :class="$store.cart.step === 'checkout' ? 'w-[60vw] max-h-[80vh] rounded-2xl' : 'w-full max-w-sm h-full'"
            class="relative bg-white flex flex-col shadow-2xl overflow-hidden"
        >
            {{-- Loading overlay --}}
            <div x-show="$store.cart.loading" class="absolute inset-0 bg-white/70 z-20 flex items-center justify-center">
                <div class="w-8 h-8 border-4 border-orange-600 border-t-transparent rounded-full animate-spin"></div>
            </div>

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-5 border-b border-gray-100 flex-shrink-0">
                <div class="flex items-center gap-3">
                    <button x-show="$store.cart.step === 'checkout'"
                        @click="$store.cart.step = 'cart'; $store.cart.error = null"
                        class="text-sm text-gray-500 hover:text-gray-800 font-medium flex items-center gap-1 transition-colors">
                        ← Back
                    </button>
                    <h2 class="text-lg font-bold text-gray-900"
                        x-text="$store.cart.step === 'success' ? 'Order Placed!' : $store.cart.step === 'checkout' ? 'Checkout' : 'Your Order'">
                    </h2>
                    <span x-show="$store.cart.step === 'cart'"
                        x-text="$store.cart.count + ' item' + ($store.cart.count !== 1 ? 's' : '')"
                        class="bg-orange-100 text-orange-700 text-xs font-semibold px-2.5 py-1 rounded-full">
                    </span>
                </div>
                <button @click="$store.cart.open = false; $store.cart.step = 'cart'; $store.cart.error = null"
                    class="p-2 text-gray-400 hover:text-gray-700 transition-colors rounded-lg hover:bg-gray-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Error banner --}}
            <div x-show="$store.cart.error" x-cloak
                class="px-6 py-3 bg-red-50 border-b border-red-100 flex items-start justify-between gap-3 flex-shrink-0">
                <p class="text-sm text-red-600" x-text="$store.cart.error"></p>
                <button @click="$store.cart.error = null" class="text-red-400 hover:text-red-600 flex-shrink-0 text-xs">✕</button>
            </div>

            {{-- ── STEP: cart ── --}}
            <div x-show="$store.cart.step === 'cart'" class="flex flex-col flex-1 min-h-0">

                {{-- Empty state --}}
                <div x-show="$store.cart.items.length === 0"
                    class="flex-1 flex flex-col items-center justify-center text-center px-6">
                    <span class="text-6xl mb-4">🛒</span>
                    <p class="text-gray-500 font-medium">Your cart is empty</p>
                    <p class="text-gray-400 text-sm mt-1">Add items from the menu</p>
                    <button @click="$store.cart.open = false; document.getElementById('menu').scrollIntoView({behavior:'smooth'})"
                        class="mt-6 bg-orange-600 hover:bg-orange-700 text-white font-semibold px-6 py-2.5 rounded-full text-sm transition-colors">
                        Browse Menu
                    </button>
                </div>

                {{-- Items list --}}
                <div x-show="$store.cart.items.length > 0" class="flex-1 overflow-y-auto px-6 py-4 space-y-4">
                    <template x-for="item in $store.cart.items" :key="item.id">
                        <div class="flex items-center gap-4 bg-gray-50 rounded-2xl p-3">
                            <div class="w-14 h-14 bg-gray-100 rounded-xl overflow-hidden flex-shrink-0">
                                <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate" x-text="item.name"></p>
                                <p class="text-orange-600 text-sm font-bold mt-0.5"
                                    x-text="'Rp ' + item.price.toLocaleString('id-ID')"></p>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <button @click="$store.cart.update(item.id, item.qty - 1)"
                                    class="w-7 h-7 rounded-full bg-white border border-gray-200 text-gray-600 hover:border-orange-400 hover:text-orange-600 flex items-center justify-center text-lg font-bold transition-colors shadow-sm">−</button>
                                <span class="w-6 text-center text-sm font-bold text-gray-900" x-text="item.qty"></span>
                                <button @click="$store.cart.update(item.id, item.qty + 1)"
                                    class="w-7 h-7 rounded-full bg-orange-600 hover:bg-orange-700 text-white flex items-center justify-center text-lg font-bold transition-colors shadow-sm">+</button>
                            </div>
                            <button @click="$store.cart.remove(item.id)"
                                class="p-1 text-gray-300 hover:text-red-500 transition-colors flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Footer --}}
                <div x-show="$store.cart.items.length > 0"
                    class="border-t border-gray-100 px-6 py-6 space-y-3 flex-shrink-0">
                    <div class="flex items-center justify-between text-sm text-gray-500">
                        <span>Delivery</span>
                        <span class="text-green-600 font-medium">Calculated on confirm</span>
                    </div>
                    <div class="flex items-center justify-between font-bold text-gray-900 text-base pt-1 border-t border-gray-100">
                        <span>Total</span>
                        <span x-text="'Rp ' + $store.cart.total.toLocaleString('id-ID')" class="text-orange-600 text-lg"></span>
                    </div>
                    <button @click="$store.cart.step = 'checkout'; $store.cart.error = null"
                        class="block w-full text-center bg-orange-600 hover:bg-orange-700 text-white font-bold py-3.5 rounded-xl transition-colors shadow-lg shadow-orange-200">
                        Proceed to Checkout →
                    </button>
                    <button @click="$store.cart.clear()"
                        class="block w-full text-center text-gray-400 hover:text-red-500 text-sm transition-colors">
                        Clear cart
                    </button>
                </div>
            </div>

            {{-- ── STEP: checkout ── --}}
            <div x-show="$store.cart.step === 'checkout'"
                x-data="{
                    form: { name:'', phone:'', email:'', fulfillment_type:'delivery', event_date:'', event_time:'', delivery_address:'', notes:'' },
                    minDate() { const d = new Date(); d.setDate(d.getDate()+1); return d.toISOString().split('T')[0]; },
                    submit() { $store.cart.checkout(this.form); }
                }"
                class="flex flex-col flex-1 min-h-0">

                <div class="flex-1 overflow-y-auto px-6 py-4 space-y-4">

                    {{-- Order summary --}}
                    <div class="bg-orange-50 rounded-xl p-4 space-y-1.5">
                        <p class="text-xs font-bold text-orange-700 uppercase tracking-wide mb-2">Order Summary</p>
                        <template x-for="item in $store.cart.items" :key="item.id">
                            <div class="flex justify-between text-sm text-gray-700">
                                <span x-text="item.name + ' ×' + item.qty" class="truncate mr-2"></span>
                                <span x-text="'Rp ' + item.subtotal.toLocaleString('id-ID')" class="flex-shrink-0 font-medium"></span>
                            </div>
                        </template>
                        <div class="flex justify-between font-bold text-orange-600 pt-2 border-t border-orange-200 mt-2">
                            <span>Total</span>
                            <span x-text="'Rp ' + $store.cart.total.toLocaleString('id-ID')"></span>
                        </div>
                    </div>

                    {{-- Fulfillment type --}}
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" @click="form.fulfillment_type = 'delivery'"
                            :class="form.fulfillment_type === 'delivery'
                                ? 'border-orange-500 bg-orange-50 text-orange-700'
                                : 'border-gray-200 bg-white text-gray-500 hover:border-gray-300'"
                            class="flex flex-col items-center gap-1.5 border-2 rounded-xl py-4 px-3 transition-all cursor-pointer">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                            </svg>
                            <span class="text-sm font-bold">Delivery</span>
                            <span class="text-xs text-center leading-tight opacity-70">We deliver to you</span>
                        </button>
                        <button type="button" @click="form.fulfillment_type = 'collect'"
                            :class="form.fulfillment_type === 'collect'
                                ? 'border-orange-500 bg-orange-50 text-orange-700'
                                : 'border-gray-200 bg-white text-gray-500 hover:border-gray-300'"
                            class="flex flex-col items-center gap-1.5 border-2 rounded-xl py-4 px-3 transition-all cursor-pointer">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="text-sm font-bold">Collect</span>
                            <span class="text-xs text-center leading-tight opacity-70">Pick up from us</span>
                        </button>
                    </div>

                    {{-- Contact --}}
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wide">Contact Info</p>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Name *</label>
                        <input type="text" x-model="form.name" placeholder="Full name" required
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Phone *</label>
                        <input type="tel" x-model="form.phone" placeholder="+62 812-..." required
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                        <input type="email" x-model="form.email" placeholder="Optional"
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>

                    {{-- Event --}}
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wide pt-2">Event Details</p>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Date *</label>
                        <input type="date" x-model="form.event_date" :min="minDate()" required
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Time *</label>
                        <input type="time" x-model="form.event_time" required
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>
                    <div x-show="form.fulfillment_type === 'delivery'" x-transition>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Delivery Address *</label>
                        <textarea x-model="form.delivery_address" rows="2" placeholder="Full delivery address..."
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 resize-none"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Notes</label>
                        <textarea x-model="form.notes" rows="2" placeholder="Allergies, special requests..."
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 resize-none"></textarea>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 flex-shrink-0">
                    <button @click="submit()"
                        class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-3.5 rounded-xl transition-colors shadow-lg shadow-orange-200 text-sm">
                        Place Order →
                    </button>
                </div>
            </div>

            {{-- ── STEP: success ── --}}
            <div x-show="$store.cart.step === 'success'"
                class="flex-1 flex flex-col items-center justify-center text-center px-8">
                <div class="text-6xl mb-5">🎉</div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Order Placed!</h3>
                <p class="text-gray-500 text-sm mb-4" x-text="$store.cart.successMessage"></p>
                <div class="bg-orange-50 text-orange-700 font-mono font-bold text-sm px-5 py-2.5 rounded-full mb-4"
                    x-text="$store.cart.successOrder"></div>
                <p class="text-gray-400 text-xs mb-8">Our team will contact you to confirm your booking.</p>
                <button @click="$store.cart.open = false; $store.cart.step = 'cart'"
                    class="bg-orange-600 hover:bg-orange-700 text-white font-semibold px-8 py-3 rounded-full transition-colors text-sm">
                    Continue Browsing
                </button>
            </div>

        </div>
    </div>

    {{-- ===== HERO SECTION ===== --}}
    <section id="hero" class="relative min-h-screen flex items-center justify-center overflow-hidden">

        {{-- Background gradient --}}
        <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-amber-50 to-yellow-50"></div>

        {{-- Decorative blobs --}}
        <div class="absolute top-20 right-0 w-96 h-96 bg-orange-200 rounded-full opacity-30 blur-3xl -translate-y-1/2 translate-x-1/2"></div>
        <div class="absolute bottom-0 left-0 w-80 h-80 bg-amber-300 rounded-full opacity-20 blur-3xl translate-y-1/2 -translate-x-1/4"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-6 py-32 grid md:grid-cols-2 gap-12 items-center">

            {{-- Left: Text --}}
            <div>
                <span class="inline-block bg-orange-100 text-orange-700 text-sm font-semibold px-4 py-1.5 rounded-full mb-6 tracking-wide">
                    ✦ Premium Catering Service
                </span>
                <h1 class="text-5xl md:text-6xl font-extrabold text-gray-900 leading-tight mb-6">
                    Delicious Food<br>
                    <span class="text-orange-600">Delivered Fresh</span><br>
                    To Your Event
                </h1>
                <p class="text-lg text-gray-600 leading-relaxed mb-8 max-w-md">
                    We craft unforgettable culinary experiences for weddings, corporate events, birthdays, and every occasion in between.
                </p>
                <div class="flex flex-wrap gap-4">
                    <a href="#menu" class="bg-orange-600 hover:bg-orange-700 text-white font-semibold px-8 py-3.5 rounded-full transition-colors shadow-lg shadow-orange-200">
                        Explore Menu
                    </a>
                    <a href="#info" class="border-2 border-gray-300 hover:border-orange-600 hover:text-orange-600 text-gray-700 font-semibold px-8 py-3.5 rounded-full transition-colors">
                        Get a Quote
                    </a>
                </div>

                {{-- Stats --}}
                <div class="flex gap-10 mt-12 pt-8 border-t border-gray-200">
                    <div>
                        <div class="text-3xl font-bold text-gray-900">500+</div>
                        <div class="text-sm text-gray-500 mt-1">Events Served</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-gray-900">50+</div>
                        <div class="text-sm text-gray-500 mt-1">Menu Items</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-gray-900">98%</div>
                        <div class="text-sm text-gray-500 mt-1">Happy Clients</div>
                    </div>
                </div>
            </div>

            {{-- Right: Food Card --}}
            <div class="relative flex justify-center">
                <div class="relative w-full max-w-md">
                    {{-- Main card --}}
                    <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
                        <div class="bg-gradient-to-br from-orange-400 to-amber-500 h-64 flex items-center justify-center">
                            <span class="text-8xl">🍽️</span>
                        </div>
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="font-bold text-gray-900 text-lg">Today's Special</h3>
                                <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-1 rounded-full">Available</span>
                            </div>
                            <p class="text-gray-500 text-sm">Nasi Tumpeng Komplit — Traditional ceremonial rice dish with complete accompaniments</p>
                            <div class="flex items-center justify-between mt-4">
                                <span class="text-2xl font-bold text-orange-600">Rp 850.000</span>
                                <span class="text-sm text-gray-400">/ portion</span>
                            </div>
                        </div>
                    </div>

                    {{-- Floating rating badge --}}
                    <div class="absolute -top-4 -right-4 bg-orange-600 text-white rounded-2xl p-3 shadow-lg">
                        <div class="text-center">
                            <div class="text-2xl font-bold">4.9</div>
                            <div class="text-xs">★★★★★</div>
                        </div>
                    </div>

                    {{-- Floating delivery tag --}}
                    <div class="absolute -bottom-4 -left-4 bg-white rounded-2xl px-4 py-3 shadow-lg border border-gray-100">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">🚚</span>
                            <div>
                                <div class="text-xs text-gray-500">Delivery</div>
                                <div class="text-sm font-semibold text-gray-800">Same Day</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Scroll indicator --}}
        <div class="absolute bottom-8 left-1/2 -translate-x-1/2 flex flex-col items-center gap-2 text-gray-400 text-xs">
            <span>Scroll down</span>
            <svg class="w-4 h-4 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </section>


    {{-- ===== MENU SECTION ===== --}}
    <section id="menu" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-6">

            {{-- Section header --}}
            <div class="text-center mb-16">
                <span class="inline-block bg-orange-100 text-orange-700 text-sm font-semibold px-4 py-1.5 rounded-full mb-4 tracking-wide">
                    🍴 Our Menu
                </span>
                <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 mb-4">
                    Crafted With Love
                </h2>
                <p class="text-gray-500 max-w-xl mx-auto text-lg">
                    From traditional Indonesian flavors to international cuisine — every dish made from fresh, premium ingredients.
                </p>
            </div>

            {{-- Category filter + grid --}}
            <div x-data="{ active: 'all' }">
                <div class="flex flex-wrap justify-center gap-3 mb-12">
                    <button
                        @click="active = 'all'"
                        :class="active === 'all' ? 'bg-orange-600 text-white shadow-lg shadow-orange-200' : 'bg-gray-100 text-gray-600 hover:bg-orange-50 hover:text-orange-700'"
                        class="px-5 py-2.5 rounded-full text-sm font-semibold transition-all"
                    >All Menu</button>

                    @foreach($categories as $cat)
                    <button
                        @click="active = '{{ $cat->slug }}'"
                        :class="active === '{{ $cat->slug }}' ? 'bg-orange-600 text-white shadow-lg shadow-orange-200' : 'bg-gray-100 text-gray-600 hover:bg-orange-50 hover:text-orange-700'"
                        class="px-5 py-2.5 rounded-full text-sm font-semibold transition-all"
                    >{{ $cat->name }}</button>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach($menuItems as $item)
                    <div
                        x-show="active === 'all' || active === '{{ $item->category->slug }}'"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 overflow-hidden group"
                    >
                        <div class="relative aspect-[4/3] overflow-hidden">
                            <img
                                src="{{ $item->image ? asset($item->image) : asset('images/menu/dummy-food.jpg') }}"
                                alt="{{ $item->name }}"
                                class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                                loading="lazy"
                            >
                            @if($item->badge)
                            <span class="absolute top-3 right-3 bg-orange-600 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                                {{ $item->badge }}
                            </span>
                            @endif
                        </div>
                        <div class="p-5">
                            <h3 class="font-bold text-gray-900 text-base mb-1">{{ $item->name }}</h3>
                            <p class="text-gray-500 text-sm leading-relaxed mb-4">{{ $item->description }}</p>
                            <div class="flex items-center justify-between">
                                <span class="text-orange-600 font-bold text-lg">
                                    Rp {{ number_format($item->price, 0, ',', '.') }}
                                </span>
                                <button
                                    @click="$store.cart.add({{ $item->id }})"
                                    class="bg-orange-50 hover:bg-orange-600 hover:text-white text-orange-600 text-sm font-semibold px-3 py-1.5 rounded-full transition-colors"
                                >
                                    + Order
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="text-center mt-12">
                <a href="#info" class="inline-block border-2 border-orange-600 text-orange-600 hover:bg-orange-600 hover:text-white font-semibold px-8 py-3 rounded-full transition-colors">
                    Request Full Menu Catalogue →
                </a>
            </div>
        </div>
    </section>


    {{-- ===== INFORMATION SECTION ===== --}}
    <section id="info" class="py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-6">

            {{-- Section header --}}
            <div class="text-center mb-16">
                <span class="inline-block bg-orange-100 text-orange-700 text-sm font-semibold px-4 py-1.5 rounded-full mb-4 tracking-wide">
                    ℹ️ Why Choose Us
                </span>
                <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 mb-4">
                    Everything You Need
                </h2>
                <p class="text-gray-500 max-w-xl mx-auto text-lg">
                    We handle every detail so you can focus on enjoying your event.
                </p>
            </div>

            {{-- Features grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-20">
                @foreach([
                    ['icon' => '👨‍🍳', 'title' => 'Professional Chefs',    'desc' => 'Our experienced chefs bring years of culinary expertise from top restaurants and events across Indonesia.'],
                    ['icon' => '🌿',   'title' => 'Fresh Ingredients',     'desc' => 'We source only the freshest local produce and premium ingredients, delivered to your event daily.'],
                    ['icon' => '🚚',   'title' => 'On-Time Delivery',      'desc' => 'Punctuality is our promise. Our logistics team ensures every order arrives hot, fresh, and on schedule.'],
                    ['icon' => '🎪',   'title' => 'Full Event Setup',      'desc' => 'From serving equipment to table settings — we handle complete buffet and serving station setup.'],
                    ['icon' => '📋',   'title' => 'Custom Menu Planning',  'desc' => 'Work with our team to create a bespoke menu tailored to your event theme and guest preferences.'],
                    ['icon' => '💳',   'title' => 'Easy Online Payment',   'desc' => 'Secure payment via bank transfer, credit card, or digital wallet. Flexible payment terms available.'],
                ] as $feature)
                <div class="bg-white rounded-2xl p-8 shadow-sm hover:shadow-lg transition-shadow border border-gray-100">
                    <div class="text-4xl mb-4">{{ $feature['icon'] }}</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">{{ $feature['title'] }}</h3>
                    <p class="text-gray-500 leading-relaxed">{{ $feature['desc'] }}</p>
                </div>
                @endforeach
            </div>

            {{-- How it works --}}
            <div class="bg-white rounded-3xl p-10 shadow-sm border border-gray-100 mb-20">
                <div class="text-center mb-10">
                    <h3 class="text-3xl font-extrabold text-gray-900">How It Works</h3>
                    <p class="text-gray-500 mt-2">Book your catering in 3 simple steps</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    @foreach([
                        ['step' => '01', 'title' => 'Browse & Choose',   'desc' => 'Explore our menu catalogue and select dishes that suit your event. Need help? Our team is ready to advise.'],
                        ['step' => '02', 'title' => 'Book & Confirm',    'desc' => 'Submit your order with event details. We confirm availability and send a detailed quote within 24 hours.'],
                        ['step' => '03', 'title' => 'We Deliver & Serve','desc' => 'On event day, our team arrives early to set up, serve, and ensure every guest leaves satisfied.'],
                    ] as $step)
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-orange-600 text-white rounded-full flex items-center justify-center text-xl font-extrabold mb-4 shadow-lg shadow-orange-200">
                            {{ $step['step'] }}
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 mb-2">{{ $step['title'] }}</h4>
                        <p class="text-gray-500 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Testimonials --}}
            <div class="mb-20">
                <div class="text-center mb-10">
                    <h3 class="text-3xl font-extrabold text-gray-900">What Clients Say</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach([
                        ['name' => 'Sari Dewi',    'event' => 'Wedding Reception', 'quote' => 'The rendang was absolutely divine! Every single guest came back for seconds. The team was professional and set up was flawless.',   'avatar' => 'S', 'stars' => 5],
                        ['name' => 'Budi Santoso', 'event' => 'Corporate Gala',    'quote' => 'Ordered for 300 guests. Everything arrived on time, food was hot and delicious. Presentation was elegant. Highly recommended!',      'avatar' => 'B', 'stars' => 5],
                        ['name' => 'Indah Kusuma', 'event' => 'Birthday Party',    'quote' => 'They customized the menu perfectly for our theme. Kids loved the food, adults loved it even more. Will definitely order again!',      'avatar' => 'I', 'stars' => 5],
                    ] as $review)
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                        <div class="flex text-orange-400 text-lg mb-4">
                            @for($i = 0; $i < $review['stars']; $i++) ★ @endfor
                        </div>
                        <p class="text-gray-600 italic leading-relaxed mb-6">"{{ $review['quote'] }}"</p>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-orange-600 text-white flex items-center justify-center font-bold text-sm">
                                {{ $review['avatar'] }}
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900 text-sm">{{ $review['name'] }}</div>
                                <div class="text-gray-400 text-xs">{{ $review['event'] }}</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Service packages --}}
            <div>
                <div class="text-center mb-10">
                    <h3 class="text-3xl font-extrabold text-gray-900">Service Packages</h3>
                    <p class="text-gray-500 mt-2">Flexible packages for every event size</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach([
                        [
                            'name'     => 'Starter',
                            'price'    => '35.000',
                            'unit'     => '/ pax',
                            'min'      => '50 pax min.',
                            'border'   => 'border-gray-200',
                            'btn'      => 'border-2 border-gray-300 text-gray-700 hover:border-orange-600 hover:text-orange-600',
                            'badge'    => null,
                            'features' => ['Nasi Box Prasmanan', '2 Main Dishes', '1 Side Dish', 'Mineral Water', 'Delivery Included'],
                        ],
                        [
                            'name'     => 'Standard',
                            'price'    => '85.000',
                            'unit'     => '/ pax',
                            'min'      => '100 pax min.',
                            'border'   => 'border-orange-500 ring-2 ring-orange-200',
                            'btn'      => 'bg-orange-600 text-white hover:bg-orange-700',
                            'badge'    => 'Most Popular',
                            'features' => ['Buffet Setup', '4 Main Dishes', '3 Side Dishes', '2 Desserts', 'Staff Service', 'Full Equipment'],
                        ],
                        [
                            'name'     => 'Premium',
                            'price'    => '150.000',
                            'unit'     => '/ pax',
                            'min'      => '150 pax min.',
                            'border'   => 'border-gray-200',
                            'btn'      => 'border-2 border-gray-300 text-gray-700 hover:border-orange-600 hover:text-orange-600',
                            'badge'    => null,
                            'features' => ['Full Prasmanan Buffet', '6 Main Dishes', '4 Side Dishes', '3 Desserts', 'Live Cooking Station', 'Dedicated Event Coordinator'],
                        ],
                    ] as $pkg)
                    <div class="relative bg-white rounded-2xl p-8 border-2 {{ $pkg['border'] }} shadow-sm">
                        @if($pkg['badge'])
                        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                            <span class="bg-orange-600 text-white text-xs font-bold px-4 py-1.5 rounded-full">{{ $pkg['badge'] }}</span>
                        </div>
                        @endif
                        <h4 class="text-xl font-extrabold text-gray-900 mb-1">{{ $pkg['name'] }}</h4>
                        <div class="flex items-end gap-1 mb-1">
                            <span class="text-3xl font-extrabold text-orange-600">Rp {{ $pkg['price'] }}</span>
                            <span class="text-gray-400 text-sm mb-1">{{ $pkg['unit'] }}</span>
                        </div>
                        <p class="text-gray-400 text-xs mb-6">{{ $pkg['min'] }}</p>
                        <ul class="space-y-3 mb-8">
                            @foreach($pkg['features'] as $feat)
                            <li class="flex items-center gap-2 text-gray-600 text-sm">
                                <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8.414 15l-4.121-4.121a1 1 0 011.414-1.414L8.414 12.172l6.879-6.879a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                {{ $feat }}
                            </li>
                            @endforeach
                        </ul>
                        <a href="#info" class="block w-full text-center {{ $pkg['btn'] }} font-semibold py-2.5 rounded-full transition-colors text-sm">
                            Choose Package
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>

        </div>
    </section>


    {{-- ===== FOOTER ===== --}}
    <footer class="bg-gray-900 text-gray-400 py-12">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
                <div class="md:col-span-2">
                    <div class="text-2xl font-bold text-white mb-3">MyResto</div>
                    <p class="text-sm leading-relaxed max-w-xs">
                        Premium catering services for all events. We bring restaurant-quality food to your venue, every time.
                    </p>
                    <div class="flex gap-4 mt-5">
                        <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-orange-600 flex items-center justify-center transition-colors text-xs font-bold">FB</a>
                        <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-orange-600 flex items-center justify-center transition-colors text-xs font-bold">IG</a>
                        <a href="#" class="w-9 h-9 rounded-full bg-gray-800 hover:bg-orange-600 flex items-center justify-center transition-colors text-xs font-bold">WA</a>
                    </div>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#hero"    class="hover:text-orange-400 transition-colors">Dashboard</a></li>
                        <li><a href="#menu"    class="hover:text-orange-400 transition-colors">Menu</a></li>
                        <li><a href="#info"    class="hover:text-orange-400 transition-colors">Why Us</a></li>
                        <li><a href="#info" class="hover:text-orange-400 transition-colors">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Contact Info</h4>
                    <ul class="space-y-2 text-sm">
                        <li>📍 Jakarta, Indonesia</li>
                        <li>📞 +62 812-3456-7890</li>
                        <li>✉️ hello@myresto.id</li>
                        <li>🕐 Mon–Sat, 08.00–20.00</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 pt-6 text-center text-xs text-gray-600">
                © {{ date('Y') }} MyResto Catering. All rights reserved.
            </div>
        </div>
    </footer>

</body>
</html>
