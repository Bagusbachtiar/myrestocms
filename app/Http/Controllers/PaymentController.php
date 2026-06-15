<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    public function show(Order $order)
    {
        $order->load(['items', 'customer', 'payment']);

        return view('payment.show', compact('order'));
    }

    public function initiate(Request $request, Order $order): JsonResponse
    {
        if ($order->payment && $order->payment->status === 'paid') {
            return response()->json(['error' => 'Order already paid.'], 422);
        }

        $itemDetails = $order->items->map(fn ($i) => [
            'id'       => (string) $i->menu_item_id,
            'name'     => $i->name,
            'price'    => (int) $i->price,
            'quantity' => $i->qty,
        ])->toArray();

        $result = $this->midtrans->createSnapToken([
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => (int) $order->total,
            ],
            'item_details'     => $itemDetails,
            'customer_details' => [
                'first_name' => $order->customer->name,
                'email'      => $order->customer->email ?? 'customer@example.com',
                'phone'      => $order->customer->phone,
            ],
            'callbacks' => [
                'finish'       => route('payment.show', $order->order_number),
                'notification' => route('payment.callback'),
            ],
        ]);

        if (! isset($result['token'])) {
            $msg = $result['error_messages'][0] ?? ($result['message'] ?? 'Failed to create payment.');
            return response()->json(['error' => $msg], 422);
        }

        $payment           = $order->payment ?? new Payment();
        $payment->order_id = $order->id;
        $payment->fill([
            'amount'       => (int) $order->total,
            'method'       => 'bank_transfer',
            'status'       => 'pending',
            'reference'    => $result['token'],
            'expired_time' => now()->addDay()->timestamp,
        ]);
        $payment->save();

        return response()->json(['success' => true, 'token' => $result['token']]);
    }

    public function callback(Request $request): \Illuminate\Http\Response
    {
        $data = $request->json()->all();

        if (! $this->midtrans->verifyNotification($data)) {
            return response('Invalid signature', 400);
        }

        $orderId     = $data['order_id'] ?? '';
        $txStatus    = $data['transaction_status'] ?? '';
        $fraudStatus = $data['fraud_status'] ?? 'accept';

        $order = Order::where('order_number', $orderId)->first();
        if (! $order || ! $order->payment) {
            return response('Not found', 404);
        }

        $channel = $this->midtrans->extractChannel($data);

        if ($this->midtrans->isPaid($txStatus, $fraudStatus)) {
            $order->payment->update(['status' => 'paid', 'paid_at' => now(), 'method' => $channel['method'], 'channel_code' => $channel['label'], 'pay_code' => $channel['va_number']]);
            $order->update(['status' => 'confirmed']);
        } elseif ($this->midtrans->isFailed($txStatus)) {
            $order->payment->update(['status' => 'failed', 'method' => $channel['method'], 'channel_code' => $channel['label']]);
        }

        return response('OK');
    }

    public function status(Order $order): JsonResponse
    {
        $payment = $order->payment;

        if (! $payment) {
            return response()->json(['status' => 'no_payment']);
        }

        if ($payment->status === 'pending') {
            $result      = $this->midtrans->getTransactionStatus($order->order_number);
            $txStatus    = $result['transaction_status'] ?? '';
            $fraudStatus = $result['fraud_status'] ?? 'accept';
            $channel     = $this->midtrans->extractChannel($result);

            if ($this->midtrans->isPaid($txStatus, $fraudStatus)) {
                $payment->update(['status' => 'paid', 'paid_at' => now(), 'method' => $channel['method'], 'channel_code' => $channel['label'], 'pay_code' => $channel['va_number']]);
                $order->update(['status' => 'confirmed']);
                $payment->refresh();
            } elseif ($this->midtrans->isFailed($txStatus)) {
                $payment->update(['status' => 'failed', 'method' => $channel['method'], 'channel_code' => $channel['label']]);
                $payment->refresh();
            }
        }

        return response()->json([
            'status'  => $payment->status,
            'paid_at' => $payment->paid_at?->format('d M Y H:i'),
        ]);
    }
}
