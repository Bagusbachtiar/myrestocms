@extends('admin.layout')

@section('title', $customer->name)
@section('page-title', $customer->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Customer Info --}}
    <div class="lg:col-span-1">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-14 h-14 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center text-2xl font-bold">
                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="font-bold text-gray-900">{{ $customer->name }}</h2>
                    <span class="text-xs font-semibold {{ $customer->type === 'corporate' ? 'text-blue-600' : 'text-gray-500' }} capitalize">
                        {{ $customer->type }}
                    </span>
                </div>
            </div>

            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Phone</dt>
                    <dd class="text-gray-900">{{ $customer->phone }}</dd>
                </div>
                @if($customer->email)
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Email</dt>
                    <dd class="text-gray-900">{{ $customer->email }}</dd>
                </div>
                @endif
                @if($customer->company_name)
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Company</dt>
                    <dd class="text-gray-900">{{ $customer->company_name }}</dd>
                </div>
                @endif
                @if($customer->address)
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Address</dt>
                    <dd class="text-gray-900">{{ $customer->address }}</dd>
                </div>
                @endif
                @if($customer->notes)
                <div>
                    <dt class="text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Notes</dt>
                    <dd class="text-gray-500 italic">{{ $customer->notes }}</dd>
                </div>
                @endif
            </dl>

            <div class="mt-6 flex gap-2">
                <a href="{{ route('admin.customers.edit', $customer) }}" class="flex-1 text-center bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold py-2.5 rounded-xl transition-colors">
                    Edit
                </a>
                <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-4 py-2.5 border border-red-200 text-red-500 hover:bg-red-50 rounded-xl text-sm transition-colors">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Orders list --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-gray-900">Order History ({{ $customer->orders->count() }})</h3>
            </div>
            @if($customer->orders->isEmpty())
            <div class="px-6 py-12 text-center text-gray-400">No orders yet.</div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                        <tr>
                            <th class="px-6 py-3 text-left">Order #</th>
                            <th class="px-6 py-3 text-left">Event</th>
                            <th class="px-6 py-3 text-left">Date</th>
                            <th class="px-6 py-3 text-left">Total</th>
                            <th class="px-6 py-3 text-left">Status</th>
                            <th class="px-6 py-3 text-left"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($customer->orders as $order)
                        @php
                        $colors = ['pending'=>'yellow','confirmed'=>'blue','preparing'=>'orange','delivered'=>'green','cancelled'=>'red'];
                        $c = $colors[$order->status] ?? 'gray';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-mono text-xs text-gray-500">{{ $order->order_number }}</td>
                            <td class="px-6 py-4 capitalize">{{ $order->event_type }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ $order->event_date->format('d M Y') }}</td>
                            <td class="px-6 py-4 font-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-{{ $c }}-100 text-{{ $c }}-700 capitalize">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-xs text-orange-600 hover:underline">View</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

</div>
@endsection
