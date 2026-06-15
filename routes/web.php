<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\OrderController;
use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
    $menuItems  = MenuItem::with('category')->where('is_available', true)->orderBy('sort_order')->get();

    // Build cart state from session, recalculating from DB prices
    $cart         = session('cart', []);
    $cartItems    = [];
    $cartTotal    = 0;
    $cartCount    = 0;

    if (!empty($cart)) {
        $cartMenuItems = MenuItem::whereIn('id', array_keys($cart))
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        foreach ($cart as $id => $qty) {
            if (!$cartMenuItems->has($id)) {
                session()->forget("cart.{$id}");
                continue;
            }
            $mi        = $cartMenuItems[$id];
            $subtotal  = $mi->price * $qty;
            $cartTotal += $subtotal;
            $cartCount += $qty;
            $cartItems[] = [
                'id'       => $mi->id,
                'name'     => $mi->name,
                'price'    => $mi->price,
                'image'    => asset($mi->image ?? 'images/menu/dummy-food.jpg'),
                'qty'      => $qty,
                'subtotal' => $subtotal,
            ];
        }
    }

    return view('welcome', compact('categories', 'menuItems', 'cartItems', 'cartTotal', 'cartCount'));
});

// Cart routes
Route::prefix('cart')->group(function () {
    Route::post('add',    [CartController::class, 'add'])->name('cart.add');
    Route::patch('{id}',  [CartController::class, 'update'])->name('cart.update');
    Route::delete('clear',[CartController::class, 'clear'])->name('cart.clear');
    Route::delete('{id}', [CartController::class, 'remove'])->name('cart.remove');
});
Route::post('checkout', [CartController::class, 'checkout'])->name('checkout');

// Payment routes (callback first to avoid route conflict with order_number binding)
Route::post('payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
Route::get('payment/{order:order_number}', [PaymentController::class, 'show'])->name('payment.show');
Route::post('payment/{order:order_number}/initiate', [PaymentController::class, 'initiate'])->name('payment.initiate');
Route::get('payment/{order:order_number}/status', [PaymentController::class, 'status'])->name('payment.status');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/',          [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('customers',  CustomerController::class);
        Route::resource('menu-items', MenuItemController::class);
        Route::get('orders',                              [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create',                       [OrderController::class, 'create'])->name('orders.create');
        Route::post('orders',                             [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}',                      [OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status',             [OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::delete('orders/{order}',                   [OrderController::class, 'destroy'])->name('orders.destroy');
    });

require __DIR__.'/auth.php';
