<?php

namespace App\Http\Controllers;

use App\Models\CashierSession;
use Illuminate\Http\Request;
use Carbon\Carbon;

class CashierSessionController extends Controller
{
    public function create()
    {
        // Check if already open
        if (CashierSession::where('user_id', auth()->id())->where('status', 'open')->exists()) {
            return redirect()->route('pos.index')->with('success', 'Sesi kasir sudah terbuka.');
        }

        return view('pos.open-session');
    }

    public function store(Request $request)
    {
        $request->validate([
            'opening_amount' => 'required|numeric|min:1',
        ], [
            'opening_amount.min' => 'Modal awal tidak boleh 0. Silakan masukkan jumlah modal kasir.',
        ]);

        // Close any existing open session for this user just in case
        CashierSession::where('user_id', auth()->id())
            ->where('status', 'open')
            ->update([
                'status' => 'closed',
                'closed_at' => Carbon::now(),
            ]);

        CashierSession::create([
            'user_id' => auth()->id(),
            'opening_amount' => $request->opening_amount,
            'status' => 'open',
            'opened_at' => Carbon::now(),
        ]);

        return redirect()->route('pos.index')->with('success', 'Kasir berhasil dibuka.');
    }

    public function edit()
    {
        $session = CashierSession::where('user_id', auth()->id())
            ->where('status', 'open')
            ->firstOrFail();

        $transactionsTotal = $session->transactions()->sum('total');
        $systemExpected = $session->opening_amount + $transactionsTotal;

        return view('pos.close-session', compact('session', 'systemExpected', 'transactionsTotal'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'closing_amount' => 'required|numeric|min:0',
        ]);

        $session = CashierSession::where('user_id', auth()->id())
            ->where('status', 'open')
            ->firstOrFail();

        $transactionsTotal = $session->transactions()->sum('total');
        $systemExpected = $session->opening_amount + $transactionsTotal;

        $session->update([
            'closing_amount' => $request->closing_amount,
            'system_closing_amount' => $systemExpected,
            'closed_at' => Carbon::now(),
            'status' => 'closed',
        ]);

        return redirect()->route('dashboard')->with('success', 'Kasir berhasil ditutup. Laporan tersimpan.');
    }
}
