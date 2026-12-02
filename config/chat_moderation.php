<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kamus Normalisasi Angka (Bahasa Baku, Gaul, Singkatan & Bahasa Bayi)
    |--------------------------------------------------------------------------
    | Tambahkan variasi kata angka baru di sini agar otomatis dikenali oleh
    | detektor nomor telepon tersamarkan.
    */
    'number_words' => [
        'nol' => '0',
        'kosong' => '0',
        'kocong' => '0',
        'osong' => '0',
        'zero' => '0',

        'satu' => '1',
        'atu' => '1',
        'one' => '1',

        'dua' => '2',
        'duwa' => '2',
        'two' => '2',

        'tiga' => '3',
        'tige' => '3',
        'three' => '3',

        'empat' => '4',
        'mpat' => '4',
        'pat' => '4',
        'four' => '4',

        'lima' => '5',
        'yima' => '5',
        'five' => '5',

        'enam' => '6',
        'nam' => '6',
        'six' => '6',

        'tujuh' => '7',
        'tuju' => '7',
        'seven' => '7',

        'delapan' => '8',
        'lapan' => '8',
        'yapan' => '8',
        'eight' => '8',

        'sembilan' => '9',
        'mbilan' => '9',
        'bilan' => '9',
        'nine' => '9',
    ],

    /*
    |--------------------------------------------------------------------------
    | Kata/Variasi Aplikasi Pesan Instan (Selalu Risiko Tinggi jika sebagai token)
    |--------------------------------------------------------------------------
    */
    'messaging_apps' => [
        'whatsapp',
        'whatsap',
        'watsap',
        'wasap',
        'wassap',
        'wawa',
        'wa',
        'w4',
        'telegram',
        'tele',
        'tlg',
        'discord',
    ],

    /*
    |--------------------------------------------------------------------------
    | Kata Aplikasi Sosial Media (Dievaluasi dengan Konteks Ajakan/Kontak)
    |--------------------------------------------------------------------------
    */
    'social_apps' => [
        'instagram',
        'insta',
        'ig',
        'facebook',
        'fb',
        'tiktok',
        'tt',
        'line',
    ],

    /*
    |--------------------------------------------------------------------------
    | Kata Konteks Kontak / Ajakan Pindah Platform
    |--------------------------------------------------------------------------
    */
    'contact_cues' => [
        'chat',
        'hubungi',
        'kontak',
        'cari',
        'cek',
        'bio',
        'username',
        'akun',
        'profil',
        'profile',
        'dm',
        'japri',
        'pindah',
        'lanjut',
        'lewat',
        'via',
        'add',
        'follow',
        'di',
        'ke',
        'nomor',
        'nomer',
        'no',
        'hp',
        'telp',
        'telepon',
        'telpon',
        'tlp',
        'ponsel',
        'pribadi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pesan Penolakan Profesional untuk Pengguna
    |--------------------------------------------------------------------------
    */
    'rejection_message' => 'Pesan tidak dapat dikirim karena terdeteksi mengandung informasi kontak atau ajakan transaksi di luar TanamKu. Untuk keamanan bersama, silakan lanjutkan komunikasi dan transaksi melalui platform TanamKu.',
];
