<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    private function cartResponse(): array
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return ['items' => [], 'count' => 0, 'total' => 0];
        }

        $menuItems = MenuItem::query()->whereIn('id', array_keys($cart))
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        $items   = [];
        $total   = 0;
        $removed = false;

        foreach ($cart as $id => $qty) {
            if (! $menuItems->has($id)) {
                session()->forget("cart.{$id}");
                $removed = true;
                continue;
            }
            $mi       = $menuItems[$id];
            $subtotal = $mi->price * $qty;
            $total   += $subtotal;
            $items[]  = [
                'id'       => $mi->id,
                'name'     => $mi->name,
                'price'    => $mi->price,
                'image'    => asset($mi->image ?? 'images/menu/dummy-food.jpg'),
                'qty'      => $qty,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'items'   => $items,
            'count'   => array_sum(array_column($items, 'qty')),
            'total'   => $total,
            'removed' => $removed,
        ];
    }

    public function add(Request $request): JsonResponse
    {
        $request->validate(['menu_item_id' => 'required|integer|exists:menu_items,id']);

        $item = MenuItem::query()->where('id', $request->menu_item_id)
            ->where('is_available', true)
            ->firstOrFail();

        $qty = session("cart.{$item->id}", 0);
        session(["cart.{$item->id}" => $qty + 1]);

        return response()->json($this->cartResponse());
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate(['qty' => 'required|integer']);

        $qty = (int) $request->qty;

        if ($qty <= 0) {
            session()->forget("cart.{$id}");
        } elseif (session()->has("cart.{$id}")) {
            session(["cart.{$id}" => $qty]);
        }

        return response()->json($this->cartResponse());
    }

    public function remove(int $id): JsonResponse
    {
        session()->forget("cart.{$id}");
        return response()->json($this->cartResponse());
    }

    public function clear(): JsonResponse
    {
        session()->forget('cart');
        return response()->json(['items' => [], 'count' => 0, 'total' => 0]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $cart = session('cart', []);

        if (empty($cart)) {
            return response()->json(['error' => 'Your cart is empty.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'phone'       => 'required|string|max:20',
            'email'       => 'nullable|email|max:255',
            'fulfillment_type' => 'required|in:delivery,collect',
            'event_date'       => 'required|date|after:today',
            'event_time'       => 'required|date_format:H:i',
            'delivery_address' => 'required_if:fulfillment_type,delivery|nullable|string|max:500',
            'notes'            => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Recalculate totals from DB — never trust session prices
        $menuItems = MenuItem::query()->whereIn('id', array_keys($cart))
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        if ($menuItems->isEmpty()) {
            session()->forget('cart');
            return response()->json(['error' => 'All items in your cart are no longer available.'], 422);
        }

        $customer = Customer::firstOrCreate(
            ['phone' => $request->phone],
            ['name' => $request->name, 'email' => $request->email, 'type' => 'individual']
        );

        $subtotal   = 0;
        $orderItems = [];
        $skipped    = 0;

        foreach ($cart as $id => $qty) {
            if (! $menuItems->has($id)) { $skipped++; continue; }

            $qty      = max(1, (int) $qty);
            $mi       = $menuItems[$id];
            $line     = $mi->price * $qty;
            $subtotal += $line;

            $orderItems[] = [
                'menu_item_id' => $mi->id,
                'name'         => $mi->name,
                'price'        => $mi->price,
                'qty'          => $qty,
                'subtotal'     => $line,
            ];
        }

        if (empty($orderItems)) {
            session()->forget('cart');
            return response()->json(['error' => 'No available items to order.'], 422);
        }

        $order = Order::create([
            'customer_id'      => $customer->id,
            'fulfillment_type' => $request->fulfillment_type,
            'event_date'       => $request->event_date,
            'event_time'       => $request->event_time ?? null,
            'delivery_address' => $request->fulfillment_type === 'delivery' ? $request->delivery_address : null,
            'notes'            => $request->notes ?? null,
            'subtotal'         => $subtotal,
            'delivery_fee'     => 0,
            'discount'         => 0,
            'total'            => $subtotal,
            'status'           => 'pending',
            'order_source'     => 'website',
        ]);

        foreach ($orderItems as $oi) {
            $order->items()->create($oi);
        }

        session()->forget('cart');

        return response()->json([
            'success'      => true,
            'order_number' => $order->order_number,
            'redirect_url' => route('payment.show', $order->order_number),
            'message'      => $skipped > 0
                ? "Order placed! {$skipped} unavailable item(s) were removed."
                : 'Order placed successfully!',
        ]);
    }
}
