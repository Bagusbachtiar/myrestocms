@extends('admin.layout')

@section('title', 'Customers')
@section('page-title', 'Customers')

@section('content')

<div class="flex items-center justify-between mb-6">
    <form method="GET" class="flex items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone..."
            class="border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 w-72">
        <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-xl transition-colors">
            Search
        </button>
        @if(request('search'))
        <a href="{{ route('admin.customers.index') }}" class="text-sm text-gray-400 hover:text-gray-700">Clear</a>
        @endif
    </form>
    <a href="{{ route('admin.customers.create') }}" class="bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
        + New Customer
    </a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    @if($customers->isEmpty())
    <div class="px-6 py-16 text-center text-gray-400">
        <p class="text-4xl mb-2">👥</p>
        <p class="font-medium">No customers found.</p>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wide">
                <tr>
                    <th class="px-6 py-3 text-left">Name</th>
                    <th class="px-6 py-3 text-left">Contact</th>
                    <th class="px-6 py-3 text-left">Type</th>
                    <th class="px-6 py-3 text-left">Orders</th>
                    <th class="px-6 py-3 text-left">Joined</th>
                    <th class="px-6 py-3 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($customers as $customer)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                {{ strtoupper(substr($customer->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">{{ $customer->name }}</p>
                                @if($customer->company_name)
                                <p class="text-xs text-gray-400">{{ $customer->company_name }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <p>{{ $customer->phone }}</p>
                        <p class="text-xs text-gray-400">{{ $customer->email ?? '—' }}</p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold
                            {{ $customer->type === 'corporate' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }} capitalize">
                            {{ $customer->type }}
                        </span>
                    </td>
                    <td class="px-6 py-4 font-semibold">{{ $customer->orders_count }}</td>
                    <td class="px-6 py-4 text-gray-400">{{ $customer->created_at->format('d M Y') }}</td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="text-xs text-gray-500 hover:text-orange-600">View</a>
                            <a href="{{ route('admin.customers.edit', $customer) }}" class="text-xs text-blue-600 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-500 hover:underline">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-100">
        {{ $customers->links() }}
    </div>
    @endif
</div>

@endsection
