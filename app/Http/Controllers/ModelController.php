<?php

namespace App\Http\Controllers;

use App\Models\ItemModel;
use App\Models\Brand;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ModelController extends Controller
{
    public function index()
    {
        $models = ItemModel::with('brand')->orderBy('entry_date', 'asc')->get();
        $brands = Brand::orderBy('name', 'asc')->get();
        return view('models.index', compact('models', 'brands'));
    }

    public function create()
    {
        $brands = Brand::orderBy('name', 'asc')->get();
        return view('models.create', compact('brands'));
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim($request->name)]);

        $request->validate([
            'brand_id' => 'required|integer|exists:brand,id',
            'name' => 'required|string|max:100|regex:/^[a-zA-Z0-9 \-]+$/',
        ]);

        // Check duplicate model name for same brand
        $exists = ItemModel::where('brand_id', $request->brand_id)
            ->where('name', $request->name)
            ->exists();

        if ($exists) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Duplicate model name of same brand will not be allowed'], 422);
            }
            return redirect()->route('models.index')->with('error', 'Duplicate model name of same brand will not be allowed');
        }

        $model = ItemModel::create([
            'brand_id' => $request->brand_id,
            'name' => $request->name,
            'entry_date' => Carbon::now(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Model has been added successfully', 'model' => $model]);
        }

        return redirect()->route('models.index')->with('success', 'Model has been added successfully');
    }

    public function update(Request $request, $id)
    {
        $model = ItemModel::findOrFail($id);
        $request->merge(['name' => trim($request->name)]);

        $request->validate([
            'brand_id' => 'required|integer|exists:brand,id',
            'name' => 'required|string|max:100|regex:/^[a-zA-Z0-9 \-]+$/',
        ]);

        // Check duplicate model name for same brand (exclude current)
        $exists = ItemModel::where('brand_id', $request->brand_id)
            ->where('name', $request->name)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Duplicate model name of same brand will not be allowed except model name which we are going to edit'], 422);
            }
            return redirect()->route('models.index')->with('error', 'Duplicate model name of same brand will not be allowed except model name which we are going to edit');
        }

        $model->update([
            'brand_id' => $request->brand_id,
            'name' => $request->name,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Model has been updated successfully', 'model' => $model]);
        }

        return redirect()->route('models.index')->with('success', 'Model has been updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $model = ItemModel::findOrFail($id);
        $model->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('models.index');
    }

    public function checkDuplicate(Request $request)
    {
        $name = trim($request->input('name'));
        $query = ItemModel::where('brand_id', $request->input('brand_id'))
            ->where('name', $name);
        if ($request->input('id')) {
            $query->where('id', '!=', $request->input('id'));
        }
        $exists = $query->exists();

        return response()->json(['exists' => $exists]);
    }

    public function getByBrand($brandId)
    {
        $models = ItemModel::where('brand_id', $brandId)
            ->orderBy('name', 'asc')
            ->get(['id', 'name']);

        return response()->json($models);
    }
}
