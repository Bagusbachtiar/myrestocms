<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withCount('orders')
            ->when($request->search, fn($q) => $q
                ->where('name', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%")
                ->orWhere('phone', 'like', "%{$request->search}%")
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'nullable|email|unique:customers',
            'phone'        => 'required|string|max:20',
            'address'      => 'nullable|string',
            'type'         => 'required|in:individual,corporate',
            'company_name' => 'nullable|string|max:255',
            'notes'        => 'nullable|string',
        ]);

        Customer::create($data);

        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer created.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['orders.payment', 'orders.items']);
        return view('admin.customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'nullable|email|unique:customers,email,' . $customer->id,
            'phone'        => 'required|string|max:20',
            'address'      => 'nullable|string',
            'type'         => 'required|in:individual,corporate',
            'company_name' => 'nullable|string|max:255',
            'notes'        => 'nullable|string',
        ]);

        $customer->update($data);

        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('admin.customers.index')
            ->with('success', 'Customer deleted.');
    }
}
