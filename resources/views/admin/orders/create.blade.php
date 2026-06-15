@extends('admin.layout')

@section('title', 'New Order')
@section('page-title', 'New Order')

@section('content')
<div
    x-data="{
        items: [],
        deliveryFee: 0,
        discount: 0,
        addItem() {
            this.items.push({ menu_item_id: '', qty: 1, notes: '' });
        },
        removeItem(i) {
            this.items.splice(i, 1);
        },
        menuItems: {{ $menuItems->map(fn($m) => ['id'=>$m->id,'name'=>$m->name,'price'=>$m->price,'image'=>asset($m->image ?? 'images/menu/dummy-food.jpg')])->toJson() }},
        getPrice(id) {
            const m = this.menuItems.find(i => i.id == id);
            return m ? m.price : 0;
        },
        get subtotal() {
            return this.items.reduce((s, i) => s + (this.getPrice(i.menu_item_id) * i.qty), 0);
        },
        get total() {
            return this.subtotal + parseInt(this.deliveryFee || 0) - parseInt(this.discount || 0);
        },
        formatRp(n) {
            return 'Rp ' + Number(n).toLocaleString('id-ID');
        }
    }"
    class="grid grid-cols-1 lg:grid-cols-3 gap-6"
>
    <div class="lg:col-span-2 space-y-6">

        {{-- Event info --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-900 mb-5">Event Details</h2>
            <form id="order-form" method="POST" action="{{ route('admin.orders.store') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Order Source *</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 border-2 rounded-xl px-4 py-3 cursor-pointer transition-all has-[:checked]:border-green-500 has-[:checked]:bg-green-50 border-gray-200">
                                <input type="radio" name="order_source" value="whatsapp" {{ old('order_source') === 'whatsapp' ? 'checked' : '' }} class="accent-green-600">
                                <span class="text-sm font-semibold text-gray-700">WhatsApp</span>
                            </label>
                            <label class="flex items-center gap-3 border-2 rounded-xl px-4 py-3 cursor-pointer transition-all has-[:checked]:border-gray-500 has-[:checked]:bg-gray-50 border-gray-200">
                                <input type="radio" name="order_source" value="direct" {{ old('order_source') === 'direct' ? 'checked' : '' }} class="accent-gray-600">
                                <span class="text-sm font-semibold text-gray-700">Direct / Walk-in</span>
                            </label>
                        </div>
                        @error('order_source')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Customer *</label>
                        <select name="customer_id" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 @error('customer_id') border-red-400 @enderror">
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} — {{ $c->phone }}</option>
                            @endforeach
                        </select>
                        @error('customer_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Event Date *</label>
                        <input type="date" name="event_date" value="{{ old('event_date') }}" required
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Event Time</label>
                        <input type="time" name="event_time" value="{{ old('event_time') }}"
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Notes</label>
                        <textarea name="notes" rows="2" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 resize-none">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </form>
        </div>

        {{-- Order items --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-5">
                <h2 class="font-bold text-gray-900">Menu Items</h2>
                <button type="button" @click="addItem()" class="text-sm text-orange-600 hover:text-orange-700 font-semibold">
                    + Add Item
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, i) in items" :key="i">
                    <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl">
                        <div class="w-14 h-14 rounded-xl overflow-hidden bg-gray-200 flex-shrink-0 mt-0.5">
                            <img :src="item.menu_item_id ? (menuItems.find(m=>m.id==item.menu_item_id)?.image ?? '') : ''"
                                 x-show="item.menu_item_id"
                                 class="w-full h-full object-cover">
                            <div x-show="!item.menu_item_id" class="w-full h-full flex items-center justify-center text-gray-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <select :name="`items[${i}][menu_item_id]`" x-model="item.menu_item_id" required
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 bg-white">
                                    <option value="">Select dish</option>
                                    @foreach($menuItems as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }} — Rp {{ number_format($m->price, 0, ',', '.') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <input type="number" :name="`items[${i}][qty]`" x-model.number="item.qty" min="1" placeholder="Qty"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 bg-white">
                            </div>
                            <div class="sm:col-span-3">
                                <p class="text-xs text-orange-600 font-semibold" x-text="item.menu_item_id ? formatRp(getPrice(item.menu_item_id) * item.qty) : ''"></p>
                            </div>
                        </div>
                        <button type="button" @click="removeItem(i)" class="mt-2 text-gray-300 hover:text-red-500 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </template>

                <div x-show="items.length === 0" class="text-center py-8 text-gray-400 text-sm">
                    Click "+ Add Item" to start adding menu items.
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Totals + submit --}}
    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sticky top-24">
            <h2 class="font-bold text-gray-900 mb-5">Summary</h2>

            <div class="space-y-3 mb-5">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1.5">Delivery Fee (Rp)</label>
                    <input type="number" name="delivery_fee" x-model.number="deliveryFee" min="0" value="0" form="order-form"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1.5">Discount (Rp)</label>
                    <input type="number" name="discount" x-model.number="discount" min="0" value="0" form="order-form"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
            </div>

            <div class="space-y-2 text-sm border-t border-gray-100 pt-4 mb-6">
                <div class="flex justify-between text-gray-500">
                    <span>Subtotal</span>
                    <span x-text="formatRp(subtotal)"></span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>Delivery</span>
                    <span x-text="formatRp(deliveryFee)"></span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>Discount</span>
                    <span x-text="'−' + formatRp(discount)" class="text-green-600"></span>
                </div>
                <div class="flex justify-between font-bold text-gray-900 text-base pt-2 border-t border-gray-100">
                    <span>Total</span>
                    <span x-text="formatRp(total)" class="text-orange-600"></span>
                </div>
            </div>

            <button type="submit" form="order-form" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-3.5 rounded-xl transition-colors text-sm">
                Create Order
            </button>
            <a href="{{ route('admin.orders.index') }}" class="block w-full text-center mt-3 text-sm text-gray-400 hover:text-gray-700 transition-colors">
                Cancel
            </a>
        </div>
    </div>
</div>
@endsection
