<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DiscountController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Nanti diganti query Eloquent + server-side DataTables dari backend
            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        return view('discounts.index');
    }
}