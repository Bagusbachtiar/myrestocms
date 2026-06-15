<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with(['customer', 'payment'])
            ->when($request->search, fn($q) => $q
                ->where('order_number', 'like', "%{$request->search}%")
                ->orWhereHas('customer', fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            )
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()
            ->view('admin.orders.index', compact('orders'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->header('Pragma', 'no-cache');
    }

    public function create()
    {
        $customers  = Customer::orderBy('name')->get();
        $menuItems  = MenuItem::with('category')->where('is_available', true)->get();
        return view('admin.orders.create', compact('customers', 'menuItems'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'  => 'required|exists:customers,id',
            'order_source' => 'required|in:whatsapp,direct',
            'event_date'   => 'required|date',
            'event_time'   => 'nullable|date_format:H:i',
            'notes'        => 'nullable|string',
            'delivery_fee' => 'nullable|integer|min:0',
            'discount'     => 'nullable|integer|min:0',
            'items'        => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.qty'          => 'required|integer|min:1',
            'items.*.notes'        => 'nullable|string',
        ]);

        $order = Order::create([
            'customer_id'  => $data['customer_id'],
            'order_source' => $data['order_source'],
            'event_date'   => $data['event_date'],
            'event_time'   => $data['event_time'] ?? null,
            'notes'        => $data['notes'] ?? null,
            'delivery_fee' => $data['delivery_fee'] ?? 0,
            'discount'     => $data['discount'] ?? 0,
        ]);

        $subtotal = 0;
        foreach ($data['items'] as $row) {
            $menuItem = MenuItem::findOrFail($row['menu_item_id']);
            $lineTotal = $menuItem->price * $row['qty'];
            $subtotal += $lineTotal;

            $order->items()->create([
                'menu_item_id' => $menuItem->id,
                'name'         => $menuItem->name,
                'price'        => $menuItem->price,
                'qty'          => $row['qty'],
                'subtotal'     => $lineTotal,
                'notes'        => $row['notes'] ?? null,
            ]);
        }

        $order->update([
            'subtotal' => $subtotal,
            'total'    => $subtotal + $order->delivery_fee - $order->discount,
        ]);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Order created.');
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'items.menuItem', 'payment']);

        if (is_null($order->viewed_at)) {
            $order->update(['viewed_at' => now()]);
        }

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,preparing,delivered,cancelled',
        ]);

        $order->update(['status' => $request->status]);

        return back()->with('success', 'Order status updated.');
    }

    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->route('admin.orders.index')
            ->with('success', 'Order deleted.');
    }
}
