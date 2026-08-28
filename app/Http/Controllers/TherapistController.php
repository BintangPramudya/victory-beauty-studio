<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Therapist;

class TherapistController extends Controller
{
    public function index()
    {
        $therapists = Therapist::orderBy('created_at', 'desc')->get();
        return view('therapists.index', compact('therapists'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        Therapist::create($validated);

        return redirect()->route('therapists.index')->with('success', 'Terapis berhasil ditambahkan.');
    }

    public function update(Request $request, string $id)
    {
        $therapist = Therapist::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $therapist->update($validated);

        return redirect()->route('therapists.index')->with('success', 'Terapis berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $therapist = Therapist::findOrFail($id);
        $therapist->delete();

        return redirect()->route('therapists.index')->with('success', 'Terapis berhasil dihapus.');
    }
}
