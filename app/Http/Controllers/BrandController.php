<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::orderBy('entry_date', 'desc')->get();
        return view('brands.index', compact('brands'));
    }

    public function create()
    {
        return view('brands.create');
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim($request->name)]);

        $request->validate([
            'name' => 'required|string|max:50|regex:/^[a-zA-Z0-9 ]+$/|unique:brand,name',
        ]);

        $brand = Brand::create([
            'name' => $request->name,
            'entry_date' => Carbon::now(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Brand has been added successfully', 'brand' => $brand]);
        }

        return redirect()->route('brands.index')->with('success', 'Brand has been added successfully');
    }

    public function update(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);
        $request->merge(['name' => trim($request->name)]);

        $request->validate([
            'name' => 'required|string|max:50|regex:/^[a-zA-Z0-9 ]+$/|unique:brand,name,' . $id,
        ]);

        $brand->update([
            'name' => $request->name,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Brand has been updated successfully', 'brand' => $brand]);
        }

        return redirect()->route('brands.index')->with('success', 'Brand has been updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);
        $brand->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('brands.index');
    }

    public function checkDuplicate(Request $request)
    {
        $name = trim($request->input('name'));
        $query = Brand::where('name', $name);
        if ($request->input('id')) {
            $query->where('id', '!=', $request->input('id'));
        }
        $exists = $query->exists();

        return response()->json(['exists' => $exists]);
    }
}
