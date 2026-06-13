<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MenuItemController extends Controller
{
    public function index(Request $request)
    {
        $items = MenuItem::with('category')
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('category_id', $request->category))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('sort_order')->get();

        return view('admin.menu-items.index', compact('items', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.menu-items.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id'  => 'required|exists:categories,id',
            'name'         => 'required|string|max:255|unique:menu_items,name',
            'description'  => 'nullable|string',
            'price'        => 'required|integer|min:0',
            'badge'        => 'nullable|string|max:50',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'min_pax'      => 'nullable|integer|min:1',
            'is_available' => 'boolean',
            'sort_order'   => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            // Preserve uploaded image in temp so user doesn't lose it
            $tempImage = $request->input('temp_image');
            if ($request->hasFile('image') && !$validator->errors()->has('image')) {
                if (!is_dir(public_path('images/menu/tmp'))) {
                    mkdir(public_path('images/menu/tmp'), 0755, true);
                }
                if ($tempImage && file_exists(public_path($tempImage))) {
                    unlink(public_path($tempImage));
                }
                $file = $request->file('image');
                $tempName = 'tmp_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('images/menu/tmp'), $tempName);
                $tempImage = 'images/menu/tmp/' . $tempName;
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('temp_image', $tempImage);
        }

        $data = $validator->validated();
        $data['is_available'] = $request->boolean('is_available');
        unset($data['image']);

        $baseSlug = Str::slug($data['name']);
        $slug = $baseSlug;
        $i = 1;
        while (MenuItem::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }
        $data['slug'] = $slug;

        $tempImage = $request->input('temp_image');
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/menu'), $filename);
            $data['image'] = '/images/menu/' . $filename;
            if ($tempImage && file_exists(public_path($tempImage))) {
                unlink(public_path($tempImage));
            }
        } elseif ($tempImage && file_exists(public_path($tempImage))) {
            $ext = pathinfo($tempImage, PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            rename(public_path($tempImage), public_path('images/menu/' . $filename));
            $data['image'] = '/images/menu/' . $filename;
        } else {
            $data['image'] = '/images/menu/dummy-food.jpg';
        }

        MenuItem::create($data);

        return redirect()->route('admin.menu-items.index')
            ->with('success', 'Menu item created.');
    }

    public function edit(MenuItem $menuItem)
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.menu-items.edit', compact('menuItem', 'categories'));
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'category_id'  => 'required|exists:categories,id',
            'name'         => 'required|string|max:255|unique:menu_items,name,' . $menuItem->id,
            'description'  => 'nullable|string',
            'price'        => 'required|integer|min:0',
            'badge'        => 'nullable|string|max:50',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'min_pax'      => 'nullable|integer|min:1',
            'is_available' => 'boolean',
            'sort_order'   => 'nullable|integer',
        ]);

        $data['is_available'] = $request->boolean('is_available');

        $baseSlug = Str::slug($data['name']);
        $slug = $baseSlug;
        $i = 1;
        while (MenuItem::where('slug', $slug)->where('id', '!=', $menuItem->id)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }
        $data['slug'] = $slug;

        if ($request->hasFile('image')) {
            if ($menuItem->image && $menuItem->image !== '/images/menu/dummy-food.jpg') {
                $old = public_path($menuItem->image);
                if (file_exists($old)) unlink($old);
            }
            $file = $request->file('image');
            $filename = uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/menu'), $filename);
            $data['image'] = '/images/menu/' . $filename;
        } else {
            unset($data['image']);
        }

        $menuItem->update($data);

        return redirect()->route('admin.menu-items.index')
            ->with('success', 'Menu item updated.');
    }

    public function destroy(MenuItem $menuItem)
    {
        $menuItem->delete();
        return redirect()->route('admin.menu-items.index')
            ->with('success', 'Menu item deleted.');
    }
}
