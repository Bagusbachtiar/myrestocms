@extends('admin.layout')

@section('title', $order->order_number)
@section('page-title')
<div class="flex items-center gap-3">
    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-orange-100 hover:bg-orange-200 text-orange-600 transition-colors flex-shrink-0">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <div class="leading-tight">
        <div class="text-base font-bold text-gray-900">{{ $order->customer->name }}</div>
        <div class="text-xs font-normal text-gray-400 mt-0.5">{{ $order->order_number }} &middot; {{ $order->created_at->format('d M Y, H:i') }}</div>
    </div>
</div>
@endsection

@section('content')

@php
$colors = ['pending'=>'yellow','confirmed'=>'blue','preparing'=>'orange','delivered'=>'green','cancelled'=>'red'];
$c = $colors[$order->status] ?? 'gray';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Left: Order details --}}
    <div class="lg:col-span-2 space-y-6">

        {{-- Items --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-900">Order Items</h2>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                    <tr>
                        <th class="px-6 py-3 text-left">Item</th>
                        <th class="px-6 py-3 text-right">Price</th>
                        <th class="px-6 py-3 text-right">Qty</th>
                        <th class="px-6 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($order->items as $item)
                    @php $img = $item->menuItem->image ?? 'images/menu/dummy-food.jpg'; @endphp
                    <tr>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-lg overflow-hidden flex-shrink-0 border border-gray-100">
                                    <img src="{{ asset($img) }}" alt="{{ $item->name }}"
                                         class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <p class="font-medium">{{ $item->name }}</p>
                                    @if($item->notes)<p class="text-xs text-gray-400">{{ $item->notes }}</p>@endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right text-gray-500">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right">{{ $item->qty }}</td>
                        <td class="px-6 py-4 text-right font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-gray-100">
                    <tr>
                        <td colspan="3" class="px-6 py-3 text-right text-sm text-gray-500">Subtotal</td>
                        <td class="px-6 py-3 text-right font-semibold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($order->delivery_fee)
                    <tr>
                        <td colspan="3" class="px-6 py-2 text-right text-sm text-gray-500">Delivery Fee</td>
                        <td class="px-6 py-2 text-right font-semibold">Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($order->discount)
                    <tr>
                        <td colspan="3" class="px-6 py-2 text-right text-sm text-gray-500">Discount</td>
                        <td class="px-6 py-2 text-right font-semibold text-green-600">− Rp {{ number_format($order->discount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr class="border-t border-gray-100 bg-gray-50">
                        <td colspan="3" class="px-6 py-4 text-right font-bold text-gray-900">TOTAL</td>
                        <td class="px-6 py-4 text-right font-bold text-orange-600 text-lg">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Payment --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-bold text-gray-900">Payment</h2>
                @if($order->payment)
                @php
                $pc = ['paid'=>'green','pending'=>'yellow','failed'=>'red','refunded'=>'blue'];
                $p  = $pc[$order->payment->status] ?? 'gray';
                @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-{{ $p }}-100 text-{{ $p }}-700 capitalize">
                    @if($order->payment->status === 'pending')
                    <span class="w-1.5 h-1.5 rounded-full bg-yellow-500 animate-pulse inline-block"></span>
                    @endif
                    {{ $order->payment->status }}
                </span>
                @endif
            </div>
            <div class="p-6">
            @if($order->payment)
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Method</dt>
                        <dd class="font-medium">
                            {{ $order->payment->channel_code ?: ucwords(str_replace('_', ' ', $order->payment->method)) }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Amount</dt>
                        <dd class="font-semibold">Rp {{ number_format($order->payment->amount, 0, ',', '.') }}</dd>
                    </div>
                    @if($order->payment->paid_at)
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">Paid At</dt>
                        <dd class="font-medium">{{ $order->payment->paid_at->format('d M Y H:i') }}</dd>
                    </div>
                    @endif
                    @if($order->payment->pay_code)
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-400">VA / Pay Code</dt>
                        <dd class="font-mono text-xs font-semibold tracking-wide">{{ $order->payment->pay_code }}</dd>
                    </div>
                    @endif
                    @if($order->payment->reference)
                    <div class="flex justify-between gap-2 pt-2 border-t border-gray-100">
                        <dt class="text-gray-400">Ref / Token</dt>
                        <dd class="font-mono text-xs text-gray-500 truncate max-w-[160px]" title="{{ $order->payment->reference }}">{{ $order->payment->reference }}</dd>
                    </div>
                    @endif
                </dl>
                <a href="{{ route('payment.show', $order->order_number) }}" target="_blank"
                   class="mt-4 inline-flex items-center gap-1.5 text-xs text-orange-600 hover:underline">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Open payment page
                </a>
            @else
                <p class="text-sm text-gray-400">No payment recorded yet.</p>
                <a href="{{ route('payment.show', $order->order_number) }}" target="_blank"
                   class="mt-3 inline-flex items-center gap-1.5 text-xs text-orange-600 hover:underline">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    Open payment page
                </a>
            @endif
            </div>
        </div>

        @if($order->notes)
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-900 mb-2">Notes</h2>
            <p class="text-sm text-gray-600">{{ $order->notes }}</p>
        </div>
        @endif
    </div>

    {{-- Right: Summary + actions --}}
    <div class="space-y-6">

        {{-- Status card --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-gray-900">Status</h2>
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-{{ $c }}-100 text-{{ $c }}-700 capitalize">
                    {{ $order->status }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.orders.update-status', $order) }}">
                @csrf @method('PATCH')
                <select name="status" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 mb-3">
                    @foreach(['pending','confirmed','preparing','delivered','cancelled'] as $s)
                    <option value="{{ $s }}" {{ $order->status === $s ? 'selected' : '' }} class="capitalize">{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-semibold py-2.5 rounded-xl transition-colors text-sm">
                    Update Status
                </button>
            </form>
        </div>

        {{-- Customer card --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-900 mb-4">Customer</h2>
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold text-sm">
                    {{ strtoupper(substr($order->customer->name, 0, 1)) }}
                </div>
                <div>
                    <p class="font-semibold text-gray-900 text-sm">{{ $order->customer->name }}</p>
                    <p class="text-xs text-gray-400">{{ $order->customer->phone }}</p>
                </div>
            </div>
            <a href="{{ route('admin.customers.show', $order->customer) }}" class="text-xs text-orange-600 hover:underline">
                View customer profile →
            </a>
        </div>

        {{-- Order details --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-900 mb-4">Order Details</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between items-center">
                    <dt class="text-gray-500">Fulfillment</dt>
                    <dd>
                        @if($order->fulfillment_type === 'delivery')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                            🚚 Delivery
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                            🏪 Pickup
                        </span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Source</dt>
                    <dd class="font-medium capitalize">
                        @php $srcIcon = ['website'=>'🌐','whatsapp'=>'💬','direct'=>'🚶']; @endphp
                        {{ ($srcIcon[$order->order_source] ?? '') }} {{ ucfirst($order->order_source) }}
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Event Date</dt>
                    <dd class="font-medium">{{ $order->event_date->format('d M Y') }}</dd>
                </div>
                @if($order->event_time)
                <div class="flex justify-between">
                    <dt class="text-gray-500">Event Time</dt>
                    <dd class="font-medium">{{ $order->event_time }}</dd>
                </div>
                @endif
                @if($order->delivery_address)
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500 flex-shrink-0">Delivery Address</dt>
                    <dd class="font-medium text-right">{{ $order->delivery_address }}</dd>
                </div>
                @endif
            </dl>
        </div>

    </div>
</div>

@endsection
