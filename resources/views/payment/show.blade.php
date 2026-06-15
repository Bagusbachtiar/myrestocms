<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment – {{ $order->order_number }} | MyResto</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    {{-- Midtrans Snap.js --}}
    <script src="{{ config('midtrans.sandbox') ? 'https://app.sandbox.midtrans.com/snap/snap.js' : 'https://app.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-gray-50 min-h-screen font-sans">

{{-- Nav --}}
<nav class="bg-white border-b border-gray-100 sticky top-0 z-10">
    <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2 font-bold text-orange-600 text-lg">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor">
                <path d="M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4z"/>
            </svg>
            MyResto
        </a>
        <span class="text-sm text-gray-400 font-mono">{{ $order->order_number }}</span>
    </div>
</nav>

<div class="max-w-4xl mx-auto px-6 py-10"
     x-data="paymentPage()"
     x-init="init()">

    <div class="grid lg:grid-cols-5 gap-6">

        {{-- ── LEFT ── --}}
        <div class="lg:col-span-3 space-y-5">

            {{-- Order Items --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="font-bold text-gray-900">Order Summary</h2>
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($order->items as $item)
                    <div class="flex items-center justify-between px-6 py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-orange-100 text-orange-700 text-xs font-bold flex items-center justify-center flex-shrink-0">{{ $item->qty }}</span>
                            <span class="text-sm font-medium text-gray-800">{{ $item->name }}</span>
                        </div>
                        <span class="text-sm text-gray-500 font-medium tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @endforeach
                </div>
                <div class="px-6 py-4 bg-orange-50 flex justify-between items-center border-t border-orange-100">
                    <span class="font-bold text-gray-900">Total</span>
                    <span class="font-bold text-orange-600 text-xl tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- ── STATE: Checkout ── --}}
            <div x-show="view === 'checkout'" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
                <div class="w-14 h-14 rounded-2xl bg-orange-100 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-7 h-7 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </div>
                <h3 class="font-bold text-gray-900 text-lg mb-1">Complete your payment</h3>
                <p class="text-sm text-gray-400 mb-1">Choose from bank transfer, virtual account, e-wallet, QRIS, or credit card.</p>
                <div class="flex items-center justify-center gap-2 mb-6 text-xs text-gray-300">
                    <span>GoPay</span><span>•</span><span>ShopeePay</span><span>•</span>
                    <span>QRIS</span><span>•</span><span>BCA / BRI / BNI VA</span><span>•</span><span>Alfamart</span>
                </div>

                <button @click="pay()" :disabled="loading"
                    class="inline-flex items-center gap-2.5 bg-orange-600 hover:bg-orange-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold px-10 py-4 rounded-2xl transition-all shadow-lg shadow-orange-200 text-base">
                    <svg x-show="!loading" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <svg x-show="loading" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <span x-text="loading ? 'Preparing payment…' : 'Pay Now'"></span>
                </button>

                <p x-show="error" x-cloak x-text="error" class="mt-4 text-sm text-red-500 font-medium"></p>

                <div class="mt-6 flex items-center justify-center gap-4 text-xs text-gray-300">
                    <span>Secured by Midtrans</span><span>•</span><span>SSL Encrypted</span>
                </div>
            </div>

            {{-- ── STATE: Pending ── --}}
            <div x-show="view === 'pending'" x-cloak class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 animate-spin text-orange-500 flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <div>
                            <p class="font-bold text-gray-900 text-sm">Payment in progress</p>
                            <p class="text-xs text-gray-400 mt-0.5">This page will update automatically</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-yellow-100 text-yellow-700 text-xs font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-yellow-500 animate-pulse"></span>
                        Pending
                    </span>
                </div>
                <div class="p-6">
                    <p class="text-sm text-gray-500 mb-4">You can reopen the payment window if you closed it.</p>
                    <button @click="pay()" :disabled="loading"
                        class="inline-flex items-center gap-2 bg-orange-100 hover:bg-orange-200 text-orange-700 font-semibold px-5 py-2.5 rounded-xl transition-colors text-sm disabled:opacity-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Reopen Payment
                    </button>
                </div>
                <div class="border-t border-gray-50 px-6 py-3 text-xs text-gray-400">
                    Checking payment status every 5 seconds…
                </div>
            </div>

            {{-- ── STATE: Paid ── --}}
            <div x-show="view === 'paid'" x-cloak class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-8 text-center border-b border-gray-100">
                    <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-1">Payment Confirmed!</h3>
                    <p class="text-gray-400 text-sm max-w-xs mx-auto">Our team will contact you to confirm the booking details.</p>
                </div>
                @if($order->payment && $order->payment->status === 'paid')
                <div class="px-6 py-5 space-y-3 text-sm">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3">Payment Receipt</p>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">Method</span>
                        <span class="font-semibold">{{ $order->payment->channel_code ?: ucwords(str_replace('_',' ',$order->payment->method)) }}</span>
                    </div>
                    @if($order->payment->pay_code)
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">VA Number</span>
                        <span class="font-mono font-semibold tracking-wide">{{ $order->payment->pay_code }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">Amount Paid</span>
                        <span class="font-bold text-green-600">Rp {{ number_format($order->payment->amount, 0, ',', '.') }}</span>
                    </div>
                    @if($order->payment->paid_at)
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-400">Paid At</span>
                        <span class="font-medium">{{ $order->payment->paid_at->format('d M Y, H:i') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between gap-2 pt-2 border-t border-gray-100">
                        <span class="text-gray-400">Reference</span>
                        <span class="font-mono text-xs text-gray-400 truncate max-w-[160px]">{{ $order->payment->reference }}</span>
                    </div>
                </div>
                @endif
                <div class="px-6 pb-6">
                    <a href="/" class="flex items-center justify-center gap-2 bg-orange-600 hover:bg-orange-700 text-white font-semibold px-8 py-3 rounded-full transition-colors text-sm">
                        Back to Menu
                    </a>
                </div>
            </div>

            {{-- ── STATE: Failed ── --}}
            <div x-show="view === 'failed'" x-cloak class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                <div class="w-20 h-20 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-10 h-10 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Payment Failed</h3>
                <p class="text-gray-400 text-sm mb-5">Something went wrong. You can try again.</p>
                <button @click="view = 'checkout'; error = null"
                    class="inline-flex items-center gap-2 bg-orange-600 hover:bg-orange-700 text-white font-semibold px-8 py-3 rounded-full transition-colors text-sm">
                    Try Again
                </button>
            </div>

        </div>

        {{-- ── RIGHT ── --}}
        <div class="lg:col-span-2 space-y-4">

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-900 mb-4 text-sm uppercase tracking-wide">Order Details</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Customer</dt>
                        <dd class="font-medium text-right">{{ $order->customer->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Phone</dt>
                        <dd class="font-medium">{{ $order->customer->phone }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Event Date</dt>
                        <dd class="font-medium">{{ $order->event_date->format('d M Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Type</dt>
                        <dd class="capitalize font-medium">{{ $order->fulfillment_type }}</dd>
                    </div>
                    @if($order->delivery_address)
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400 flex-shrink-0">Address</dt>
                        <dd class="font-medium text-right text-xs leading-relaxed">{{ $order->delivery_address }}</dd>
                    </div>
                    @endif
                    <div class="border-t border-gray-100 pt-3 flex justify-between gap-2">
                        <dt class="font-bold text-gray-900">Total</dt>
                        <dd class="font-bold text-orange-600 tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl bg-blue-50 border border-blue-100 p-5">
                <p class="text-sm font-semibold text-blue-800 mb-1">Need help?</p>
                <p class="text-xs text-blue-600 leading-relaxed">If payment isn't confirmed within 15 minutes after paying, contact us with order number <span class="font-mono font-bold">{{ $order->order_number }}</span>.</p>
            </div>

        </div>

    </div>
</div>

<script>
function paymentPage() {
    @php
    $initialView = 'checkout';
    if ($order->payment) {
        $initialView = match($order->payment->status) {
            'paid'    => 'paid',
            'failed'  => 'failed',
            default   => 'pending',
        };
    }
    @endphp

    return {
        view:         '{{ $initialView }}',
        loading:      false,
        error:        null,
        snapToken:    @json($order->payment?->reference),
        pollInterval: null,

        init() {
            const params   = new URLSearchParams(window.location.search);
            const txStatus = params.get('transaction_status');
            if (txStatus === 'settlement' || txStatus === 'capture') {
                this.view = 'paid';
            } else if (txStatus === 'pending') {
                this.view = 'pending';
            }

            // Always sync DB on page load if not already confirmed in DB
            @if(!$order->payment || $order->payment->status === 'pending')
            fetch('{{ route('payment.status', $order->order_number) }}')
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'paid')   { this.view = 'paid';   this.stopPolling(); }
                    if (data.status === 'failed') { this.view = 'failed'; this.stopPolling(); }
                })
                .catch(() => {});
            @endif

            if (this.view === 'pending') {
                this.startPolling();
            }
        },

        async pay() {
            this.loading = true;
            this.error   = null;

            try {
                let token = this.snapToken;

                if (!token) {
                    const res  = await fetch('{{ route('payment.initiate', $order->order_number) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({}),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        this.error = data.error || 'Failed to initiate payment. Please try again.';
                        this.loading = false;
                        return;
                    }
                    token = data.token;
                    this.snapToken = token;
                }

                window.snap.pay(token, {
                    onSuccess: (result) => {
                        fetch('{{ route('payment.status', $order->order_number) }}').catch(() => {});
                        this.view    = 'paid';
                        this.loading = false;
                        this.stopPolling();
                    },
                    onPending: (result) => {
                        this.view    = 'pending';
                        this.loading = false;
                        this.startPolling();
                    },
                    onError: (result) => {
                        fetch('{{ route('payment.status', $order->order_number) }}').catch(() => {});
                        this.view    = 'failed';
                        this.loading = false;
                    },
                    onClose: () => {
                        this.loading = false;
                        fetch('{{ route('payment.status', $order->order_number) }}').catch(() => {});
                    },
                });
            } catch {
                this.error   = 'Network error. Please try again.';
                this.loading = false;
            }
        },

        startPolling() {
            if (this.pollInterval) return;
            this.pollInterval = setInterval(async () => {
                try {
                    const res  = await fetch('{{ route('payment.status', $order->order_number) }}');
                    const data = await res.json();
                    if (data.status === 'paid') {
                        this.view = 'paid';
                        this.stopPolling();
                    } else if (data.status === 'failed') {
                        this.view = 'failed';
                        this.stopPolling();
                    }
                } catch { /* silent */ }
            }, 5000);
        },

        stopPolling() {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        },
    };
}
</script>

</body>
</html>
