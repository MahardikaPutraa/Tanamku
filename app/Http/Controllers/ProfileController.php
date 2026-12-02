<?php

namespace App\Http\Controllers;

use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $addresses = $user->addresses()->get();
        $addressCount = $addresses->count();
        $primaryAddress = $addresses->firstWhere('is_primary', true) ?? $addresses->first();

        return view('profile.edit', compact('user', 'addressCount', 'primaryAddress'));
    }

    public function biodata()
    {
        $user = auth()->user();

        return view('profile.biodata', compact('user'));
    }

    public function addresses()
    {
        $user = auth()->user();
        $addresses = $user->addresses()->get();

        return view('profile.addresses', compact('user', 'addresses'));
    }

    public function security()
    {
        $user = auth()->user();

        return view('profile.security', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9\+\-\s]{8,20}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + atau -.',
            'avatar.image' => 'Foto profil harus berupa gambar (JPG, PNG, atau WEBP).',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $emailChanged = mb_strtolower($data['email']) !== mb_strtolower($user->email);

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
        ];

        if ($emailChanged) {
            $updates['email_verified_at'] = null;
        }

        if (! empty($data['password'])) {
            $updates['password'] = $data['password'];
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $base64 = base64_encode(file_get_contents($file->getRealPath()));
            $updates['avatar'] = 'data:' . $mime . ';base64,' . $base64;
        }

        $user->update($updates);

        if ($emailChanged) {
            return redirect()->route('verification.notice')
                ->with('info', 'Profil disimpan dan email diubah. Silakan verifikasi email baru Anda.');
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function storeAddress(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9\+\-\s]{8,20}$/'],
            'kota' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'min:10', 'max:500'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + atau -.',
            'alamat.min' => 'Alamat lengkap minimal 10 karakter.',
            'latitude.required' => 'Silakan pilih titik lokasi di peta.',
            'longitude.required' => 'Silakan pilih titik lokasi di peta.',
        ]);

        $shouldPrimary = $request->boolean('is_primary') || $user->addresses()->count() === 0;

        DB::transaction(function () use ($user, $data, $shouldPrimary) {
            if ($shouldPrimary) {
                $user->addresses()->update(['is_primary' => false]);
            }

            $address = $user->addresses()->create([
                'label' => $data['label'],
                'nama_penerima' => $data['nama_penerima'],
                'no_hp' => $data['no_hp'],
                'kota' => $data['kota'],
                'alamat' => $data['alamat'],
                'patokan' => $data['patokan'] ?? null,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'is_primary' => $shouldPrimary,
            ]);

            if ($shouldPrimary) {
                $user->update([
                    'no_hp' => $address->no_hp,
                    'kota' => $address->kota,
                    'alamat' => $address->alamat,
                    'patokan' => $address->patokan,
                    'latitude' => $address->latitude,
                    'longitude' => $address->longitude,
                ]);
            }
        });

        return back()->with('success', 'Alamat baru berhasil ditambahkan.');
    }

    public function setPrimaryAddress(UserAddress $address)
    {
        $user = auth()->user();
        abort_if($address->user_id !== $user->id, 403);

        DB::transaction(function () use ($user, $address) {
            $user->addresses()->update(['is_primary' => false]);
            $address->update(['is_primary' => true]);

            $user->update([
                'kota' => $address->kota,
                'alamat' => $address->alamat,
                'patokan' => $address->patokan,
                'latitude' => $address->latitude,
                'longitude' => $address->longitude,
            ]);
        });

        return back()->with('success', 'Alamat utama berhasil diubah ke "' . $address->label . '".');
    }

    public function destroyAddress(UserAddress $address)
    {
        $user = auth()->user();
        abort_if($address->user_id !== $user->id, 403);

        $wasPrimary = $address->is_primary;
        $address->delete();

        if ($wasPrimary) {
            $next = $user->addresses()->first();
            if ($next) {
                $next->update(['is_primary' => true]);
                $user->update([
                    'kota' => $next->kota,
                    'alamat' => $next->alamat,
                    'patokan' => $next->patokan,
                    'latitude' => $next->latitude,
                    'longitude' => $next->longitude,
                ]);
            }
        }

        return back()->with('success', 'Alamat berhasil dihapus.');
    }
}
