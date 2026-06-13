@extends('admin.layout')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

{{-- Stat cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
    @foreach([
        ['label' => 'Total Customers', 'value' => $stats['total_customers'], 'icon' => '👥', 'color' => 'blue'],
        ['label' => 'Total Orders',    'value' => $stats['total_orders'],    'icon' => '📋', 'color' => 'orange'],
        ['label' => 'Pending Orders',  'value' => $stats['pending_orders'],  'icon' => '⏳', 'color' => 'yellow'],
        ['label' => 'Total Revenue',   'value' => 'Rp ' . number_format($stats['total_revenue'], 0, ',', '.'), 'icon' => '💰', 'color' => 'green'],
    ] as $stat)
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-3">
            <span class="text-2xl">{{ $stat['icon'] }}</span>
            <span class="text-xs font-semibold text-{{ $stat['color'] }}-600 bg-{{ $stat['color'] }}-50 px-2.5 py-1 rounded-full">
                {{ $stat['label'] }}
            </span>
        </div>
        <div class="text-2xl font-bold text-gray-900">{{ $stat['value'] }}</div>
    </div>
    @endforeach
</div>

{{-- Recent Orders --}}
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="font-bold text-gray-900">Recent Orders</h2>
        <a href="{{ route('admin.orders.index') }}" class="text-sm text-orange-600 hover:underline">View all →</a>
    </div>

    @if($recent_orders->isEmpty())
    <div class="px-6 py-12 text-center text-gray-400">
        <p class="text-4xl mb-2">📭</p>
        <p>No orders yet.</p>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                <tr>
                    <th class="px-6 py-3 text-left">Order #</th>
                    <th class="px-6 py-3 text-left">Customer</th>
                    <th class="px-6 py-3 text-left">Event</th>
                    <th class="px-6 py-3 text-left">Date</th>
                    <th class="px-6 py-3 text-left">Total</th>
                    <th class="px-6 py-3 text-left">Status</th>
                    <th class="px-6 py-3 text-left"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($recent_orders as $order)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 font-mono text-xs text-gray-500">{{ $order->order_number }}</td>
                    <td class="px-6 py-4 font-medium">{{ $order->customer->name }}</td>
                    <td class="px-6 py-4 capitalize">{{ $order->event_type }}</td>
                    <td class="px-6 py-4 text-gray-500">{{ $order->event_date->format('d M Y') }}</td>
                    <td class="px-6 py-4 font-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    <td class="px-6 py-4">
                        @php
                        $colors = ['pending'=>'yellow','confirmed'=>'blue','preparing'=>'orange','delivered'=>'green','cancelled'=>'red'];
                        $c = $colors[$order->status] ?? 'gray';
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-{{ $c }}-100 text-{{ $c }}-700 capitalize">
                            {{ $order->status }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-orange-600 hover:underline text-xs">View</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@endsection
