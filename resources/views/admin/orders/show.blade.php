@extends('admin.layout')

@section('title', $order->order_number)
@section('page-title', 'Order ' . $order->order_number)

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
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-900 mb-4">Payment</h2>
            @if($order->payment)
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 capitalize">{{ str_replace('_', ' ', $order->payment->method) }}</p>
                    @if($order->payment->paid_at)
                    <p class="text-xs text-gray-400 mt-0.5">Paid {{ $order->payment->paid_at->format('d M Y H:i') }}</p>
                    @endif
                </div>
                @php
                $pc = ['paid'=>'green','pending'=>'yellow','failed'=>'red','refunded'=>'blue'];
                $p = $pc[$order->payment->status] ?? 'gray';
                @endphp
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-{{ $p }}-100 text-{{ $p }}-700 capitalize">
                    {{ $order->payment->status }}
                </span>
            </div>
            @else
            <p class="text-sm text-gray-400">No payment recorded yet.</p>
            @endif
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

        {{-- Event details --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-900 mb-4">Event Details</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Date</dt>
                    <dd class="font-medium">{{ $order->event_date->format('d M Y') }}</dd>
                </div>
                @if($order->event_time)
                <div class="flex justify-between">
                    <dt class="text-gray-500">Time</dt>
                    <dd class="font-medium">{{ $order->event_time }}</dd>
                </div>
                @endif
                @if($order->delivery_address)
                <div class="flex justify-between">
                    <dt class="text-gray-500">Delivery Address</dt>
                    <dd class="font-medium text-right max-w-[150px]">{{ $order->delivery_address }}</dd>
                </div>
                @endif
            </dl>
        </div>

    </div>
</div>

@endsection
