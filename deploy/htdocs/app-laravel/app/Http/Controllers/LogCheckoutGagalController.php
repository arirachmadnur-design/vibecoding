<?php

namespace App\Http\Controllers;

use App\Models\LogCheckoutGagal;
use Illuminate\Http\Request;

class LogCheckoutGagalController extends Controller
{
    public function index(Request $request)
    {
        $query = LogCheckoutGagal::with('user');

        if ($request->sumber) {
            $query->where('sumber', $request->sumber);
        }

        $logs = $query->orderBy('created_at', 'desc')->get();

        return view('log-checkout-gagal.index', compact('logs'));
    }
}