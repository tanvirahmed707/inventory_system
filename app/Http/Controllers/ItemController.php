<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Brand;
use App\Models\ItemModel;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ItemController extends Controller
{
    public function index()
    {
        $items = Item::with(['brand', 'model'])->orderBy('entry_date', 'desc')->get();
        $brands = Brand::orderBy('name', 'asc')->get();
        $models = ItemModel::orderBy('name', 'asc')->get();
        return view('items.index', compact('items', 'brands', 'models'));
    }

    public function create()
    {
        $brands = Brand::orderBy('name', 'asc')->get();
        return view('items.create', compact('brands'));
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim($request->name)]);

        $request->validate([
            'brand_id' => 'required|integer|exists:brand,id',
            'model_id' => 'required|integer|exists:models,id',
            'name' => 'required|string|max:255|regex:/^[a-zA-Z0-9 \-]+$/',
        ]);

        // Verify model belongs to brand
        $modelBelongsToBrand = ItemModel::where('id', $request->model_id)->where('brand_id', $request->brand_id)->exists();
        if (!$modelBelongsToBrand) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Selected model does not belong to selected brand.'], 422);
            }
            return redirect()->route('items.index')->with('error', 'Selected model does not belong to selected brand.');
        }

        // Check duplicate item name for same brand and model
        $exists = Item::where('brand_id', $request->brand_id)
            ->where('model_id', $request->model_id)
            ->where('name', $request->name)
            ->exists();

        if ($exists) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Duplicate item name of same brand and model will not be allowed'], 422);
            }
            return redirect()->route('items.index')->with('error', 'Duplicate item name of same brand and model will not be allowed');
        }

        $item = Item::create([
            'brand_id' => $request->brand_id,
            'model_id' => $request->model_id,
            'name' => $request->name,
            'entry_date' => Carbon::now(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Item has been added successfully', 'item' => $item]);
        }

        return redirect()->route('items.index')->with('success', 'Item has been added successfully');
    }

    public function update(Request $request, $id)
    {
        $item = Item::findOrFail($id);
        $request->merge(['name' => trim($request->name)]);

        $request->validate([
            'brand_id' => 'required|integer|exists:brand,id',
            'model_id' => 'required|integer|exists:models,id',
            'name' => 'required|string|max:255|regex:/^[a-zA-Z0-9 \-]+$/',
        ]);

        // Verify model belongs to brand
        $modelBelongsToBrand = ItemModel::where('id', $request->model_id)->where('brand_id', $request->brand_id)->exists();
        if (!$modelBelongsToBrand) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Selected model does not belong to selected brand.'], 422);
            }
            return redirect()->route('items.index')->with('error', 'Selected model does not belong to selected brand.');
        }

        // Check duplicate item name for same brand and model (exclude current)
        $exists = Item::where('brand_id', $request->brand_id)
            ->where('model_id', $request->model_id)
            ->where('name', $request->name)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Duplicate item name of same brand and model will not be allowed except item name which we are going to edit'], 422);
            }
            return redirect()->route('items.index')->with('error', 'Duplicate item name of same brand and model will not be allowed except item name which we are going to edit');
        }

        $item->update([
            'brand_id' => $request->brand_id,
            'model_id' => $request->model_id,
            'name' => $request->name,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Item has been updated successfully', 'item' => $item]);
        }

        return redirect()->route('items.index')->with('success', 'Item has been updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $item = Item::findOrFail($id);
        $item->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('items.index');
    }

    public function checkDuplicate(Request $request)
    {
        $name = trim($request->input('name'));
        $query = Item::where('brand_id', $request->input('brand_id'))
            ->where('model_id', $request->input('model_id'))
            ->where('name', $name);
        if ($request->input('id')) {
            $query->where('id', '!=', $request->input('id'));
        }
        $exists = $query->exists();

        return response()->json(['exists' => $exists]);
    }
}
