@extends('admin.layout')

@section('title', 'Orders')
@section('page-title', 'Orders')

@section('content')

<div class="flex flex-wrap items-center justify-between gap-3 mb-6">

    <form method="GET" id="filter-form" class="flex items-center gap-2">
        {{-- Search --}}
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
            </svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search order or customer…"
                class="pl-9 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 w-60 bg-white">
        </div>

        {{-- Status custom dropdown --}}
        @php
        $statuses = [
            ''          => ['label' => 'All Status', 'dot' => 'bg-gray-400',   'text' => 'text-gray-700',   'bg' => ''],
            'pending'   => ['label' => 'Pending',    'dot' => 'bg-yellow-400', 'text' => 'text-yellow-700', 'bg' => 'bg-yellow-50'],
            'confirmed' => ['label' => 'Confirmed',  'dot' => 'bg-blue-500',   'text' => 'text-blue-700',   'bg' => 'bg-blue-50'],
            'preparing' => ['label' => 'Preparing',  'dot' => 'bg-orange-400', 'text' => 'text-orange-700', 'bg' => 'bg-orange-50'],
            'delivered' => ['label' => 'Delivered',  'dot' => 'bg-green-500',  'text' => 'text-green-700',  'bg' => 'bg-green-50'],
            'cancelled' => ['label' => 'Cancelled',  'dot' => 'bg-red-400',    'text' => 'text-red-700',    'bg' => 'bg-red-50'],
        ];
        $sel = request('status', '');
        $current = $statuses[$sel] ?? $statuses[''];
        @endphp
        <div x-data="{ open: false }" class="relative w-44">
            <button type="button" @click="open = !open" @click.outside="open = false"
                class="flex items-center gap-2 px-3 py-2.5 border border-gray-200 rounded-xl text-sm font-medium bg-white text-gray-700 hover:bg-gray-50 transition-colors w-full justify-between">
                <span class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full {{ $current['dot'] }}"></span>
                    <span class="{{ $current['text'] }}">{{ $current['label'] }}</span>
                </span>
                <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                class="absolute left-0 mt-1.5 w-full bg-white rounded-xl border border-gray-200 shadow-lg z-20 overflow-hidden">
                @foreach($statuses as $val => $s)
                <button type="button" @click="open = false"
                    onclick="document.getElementById('status-input').value='{{ $val }}'; document.getElementById('filter-form').submit();"
                    class="flex items-center gap-2.5 w-full px-4 py-2.5 text-sm font-medium transition-colors opacity-90 hover:opacity-100
                        {{ $val === '' ? 'bg-gray-50 text-gray-600' : $s['bg'] . ' ' . $s['text'] }}">
                    <span class="w-2 h-2 rounded-full {{ $s['dot'] }} flex-shrink-0"></span>
                    {{ $s['label'] }}
                    @if($sel === $val)
                    <svg class="w-3.5 h-3.5 ml-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8.414 15l-4.121-4.121a1 1 0 011.414-1.414L8.414 12.172l6.879-6.879a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    @endif
                </button>
                @endforeach
            </div>
            <input type="hidden" name="status" id="status-input" value="{{ $sel }}">
        </div>

    </form>

    <a href="{{ route('admin.orders.create') }}" class="inline-flex items-center gap-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        New Order
    </a>

</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    @if($orders->isEmpty())
    <div class="px-6 py-16 text-center text-gray-400">
        <p class="text-4xl mb-2">📭</p>
        <p class="font-medium">No orders found.</p>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                <tr>
                    <th class="px-6 py-3 text-left">Order #</th>
                    <th class="px-6 py-3 text-left">Customer</th>
                    <th class="px-6 py-3 text-left">Event Date</th>
                    <th class="px-6 py-3 text-left">Total</th>
                    <th class="px-6 py-3 text-left">Order Status</th>
                    <th class="px-6 py-3 text-left">Payment</th>
                    <th class="px-6 py-3 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($orders as $order)
                @php
                $colors = ['pending'=>'yellow','confirmed'=>'blue','preparing'=>'orange','delivered'=>'green','cancelled'=>'red'];
                $c = $colors[$order->status] ?? 'gray';
                @endphp
                @php $isNew = $order->status === 'confirmed' && is_null($order->viewed_at); @endphp
                <tr class="transition-colors {{ $isNew ? 'bg-orange-50 hover:bg-orange-100' : 'hover:bg-gray-50' }}">
                    <td class="px-6 py-4">
                        <span class="font-mono text-xs text-gray-500">{{ $order->order_number }}</span>
                        @if($isNew)
                        <span class="ml-1.5 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-orange-500 text-white text-[10px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-white animate-pulse"></span>NEW
                        </span>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <p class="font-medium">{{ $order->customer->name }}</p>
                        @php
                        $src = ['website'=>['blue','🌐'], 'whatsapp'=>['green','💬'], 'direct'=>['gray','🚶']];
                        [$sc, $si] = $src[$order->order_source] ?? ['gray','?'];
                        @endphp
                        <span class="inline-flex items-center gap-1 text-xs text-{{ $sc }}-600 font-medium mt-0.5">
                            {{ $si }} {{ ucfirst($order->order_source) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-gray-500">{{ $order->event_date->format('d M Y') }}</td>
                    <td class="px-6 py-4 font-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-{{ $c }}-100 text-{{ $c }}-700 capitalize">
                            {{ $order->status }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        @if($order->payment)
                        @php
                        $pc = ['paid'=>'green','pending'=>'yellow','failed'=>'red','refunded'=>'blue'];
                        $p  = $pc[$order->payment->status] ?? 'gray';
                        @endphp
                        <div class="flex flex-col gap-1">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-{{ $p }}-100 text-{{ $p }}-700 capitalize w-fit">
                                {{ $order->payment->status }}
                            </span>
                            <span class="text-xs text-gray-400 capitalize">{{ str_replace('_', ' ', $order->payment->method) }}</span>
                        </div>
                        @else
                        <span class="text-xs text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-700 text-xs font-semibold rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                View
                            </a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100">
        {{ $orders->links() }}
    </div>
    @endif
</div>

@endsection
