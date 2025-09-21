<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
class ProductController extends Controller
{
    // All products (public)
    public function index()
    {
        return response()->json(Product::orderBy('created_at', 'desc')->get());
    }
    // show single product
    public function show($id)
    {
        $p = Product::findOrFail($id);
        return response()->json($p);
    }
    // create (admin)
    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
        ]);
        $prod = Product::create($data);
        return response()->json($prod, 201);
    }
    // update (admin)
    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();
        $prod = Product::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
        ]);
        $prod->update($data);
        return response()->json($prod);
    }
    // delete (admin)
    public function destroy($id)
    {
        $this->authorizeAdmin();
        $prod = Product::findOrFail($id);
        $prod->delete();
        return response()->json(['message' => 'deleted']);
    }
    protected function authorizeAdmin()
    {
       if (!Auth::check() || !Auth::user()->is_admin) {
        abort(403, 'Admin only');
    }
    }
}
