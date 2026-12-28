<?php

/*
| Aturan yang belum diterjemahkan di sini otomatis memakai pesan bahasa Inggris bawaan Laravel.
*/

return [
    'after' => ':Attribute harus setelah :date.',
    'after_or_equal' => ':Attribute harus pada atau setelah :date.',
    'array' => ':Attribute harus berupa daftar.',
    'before' => ':Attribute harus sebelum :date.',
    'before_or_equal' => ':Attribute harus pada atau sebelum :date.',
    'between' => [
        'array' => ':Attribute harus berisi :min sampai :max item.',
        'file' => ':Attribute harus berukuran :min sampai :max kilobyte.',
        'numeric' => ':Attribute harus antara :min dan :max.',
        'string' => ':Attribute harus terdiri dari :min sampai :max karakter.',
    ],
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Ulangan :attribute tidak sama.',
    'current_password' => 'Password saat ini salah.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak tersedia.',
    'exists' => ':Attribute yang dipilih tidak tersedia.',
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak tersedia.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'max' => [
        'array' => ':Attribute paling banyak berisi :max item.',
        'file' => ':Attribute paling besar :max kilobyte.',
        'numeric' => ':Attribute paling besar :max.',
        'string' => ':Attribute paling panjang :max karakter.',
    ],
    'mimes' => ':Attribute harus berupa berkas :values.',
    'min' => [
        'array' => ':Attribute paling sedikit berisi :min item.',
        'file' => ':Attribute paling kecil :min kilobyte.',
        'numeric' => ':Attribute paling kecil :min.',
        'string' => ':Attribute paling pendek :min karakter.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'password' => [
        'letters' => ':Attribute harus memuat paling sedikit satu huruf.',
        'mixed' => ':Attribute harus memuat huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus memuat paling sedikit satu angka.',
        'symbols' => ':Attribute harus memuat paling sedikit satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor. Gunakan yang lain.',
    ],
    'regex' => 'Format :attribute tidak sesuai.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah digunakan.',

    'custom' => [
        'phone' => [
            'regex' => 'Nomor telepon hanya boleh berisi angka, spasi, atau tanda hubung, minimal 8 digit. Contoh: 0812 3456 7890.',
        ],
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'phone' => 'nomor telepon',
        'address' => 'alamat',
        'password' => 'password',
        'current_password' => 'password saat ini',
        'role' => 'peran',
        'company_name' => 'nama perusahaan',
        'booking_expiry_minutes' => 'batas waktu pembayaran',
        'timezone' => 'zona waktu',
    ],
];
