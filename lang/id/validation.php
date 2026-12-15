<?php

return [
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'numeric' => ':attribute harus berupa angka.',
    'boolean' => ':attribute harus benar atau salah.',
    'date' => ':attribute bukan tanggal yang valid.',
    'array' => ':attribute harus berupa daftar.',
    'distinct' => ':attribute tidak boleh dipilih dua kali.',
    'enum' => ':attribute yang dipilih tidak valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'unique' => ':attribute sudah dipakai.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
        'array' => ':attribute minimal :min isian.',
    ],
    'max' => [
        'numeric' => ':attribute maksimal :max.',
        'string' => ':attribute maksimal :max karakter.',
        'array' => ':attribute maksimal :max isian.',
    ],
    'gt' => ['numeric' => ':attribute harus lebih besar dari :value.'],
    'gte' => ['numeric' => ':attribute minimal :value.'],
    'attributes' => [
        'email' => 'Email',
        'password' => 'Kata sandi',
        'name' => 'Nama',
        'nama' => 'Nama',
        'harga' => 'Harga',
        'qty' => 'Jumlah',
        'alasan_batal' => 'Alasan pembatalan',
    ],
];
