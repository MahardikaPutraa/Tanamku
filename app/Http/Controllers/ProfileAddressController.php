<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileAddressController extends Controller
{
    public function edit()
    {
        $user = auth()->user();

        return view('profile.address', compact('user'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9\+\-\s]{8,20}$/'],
            'kota' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'min:10', 'max:500'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + atau -.',
            'kota.required' => 'Kota/Kabupaten wajib diisi.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'alamat.min' => 'Alamat lengkap minimal 10 karakter.',
            'latitude.required' => 'Silakan pilih titik lokasi rumah/alamat Anda pada peta.',
            'longitude.required' => 'Silakan pilih titik lokasi rumah/alamat Anda pada peta.',
        ]);

        auth()->user()->update($data);

        return redirect()->route('plants.index')
            ->with('success', 'Alamat dan titik lokasi berhasil disimpan! Sekarang Anda siap berbelanja di TanamKu.');
    }
}
