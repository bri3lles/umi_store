<?php
// app/Http/Controllers/PengaturanController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengaturanController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        return view('profile.pengaturan', compact('user'));
    }

    public function updateAddress(Request $request)
    {
        $validated = $request->validate([
            'address'           => ['required', 'string', 'max:1000'],
            'address_phone'     => ['nullable', 'string', 'max:30'],
            'address_note'      => ['nullable', 'string', 'max:255'],
            'destination_id'    => ['required', 'integer', 'min:1'],
            'destination_label' => ['required', 'string', 'max:255'],
        ], [
            'destination_id.required' => 'Silakan pilih kecamatan tujuan pengiriman terlebih dahulu.',
        ]);

        $user = $request->user();
        $user->update([
            'address'           => $validated['address'],
            'address_phone'     => $validated['address_phone'] ?? null,
            'address_note'      => $validated['address_note'] ?? null,
            'destination_id'    => $validated['destination_id'],
            'destination_label' => $validated['destination_label'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Alamat dan kecamatan berhasil disimpan.',
                'user'    => $user->fresh(),
            ]);
        }

        return redirect()
            ->route('profile.pengaturan')
            ->with('success', 'Alamat dan kecamatan berhasil disimpan.');
    }
}