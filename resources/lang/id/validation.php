<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain default validation error messages
    | used by the validator class. Some of these rules have multiple versions
    | such as the size rules. Feel free to modify each of these messages.
    |
    */

    'accepted' => ':Attribute harus diterima.',
    'active_url' => ':Attribute bukan URL yang valid.',
    'after' => ':Attribute harus setelah tanggal :date.',
    'after_or_equal' => ':Attribute harus pada atau setelah tanggal :date.',
    'alpha' => ':Attribute hanya boleh berisi huruf.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, garis bawah, dan tanda hubung.',
    'alpha_num' => ':Attribute hanya boleh berisi huruf dan angka.',
    'array' => ':Attribute harus berupa array.',
    'before' => ':Attribute harus sebelum tanggal :date.',
    'before_or_equal' => ':Attribute harus pada atau sebelum tanggal :date.',
    'between' => [
        'numeric' => ':Attribute harus di antara :min dan :max.',
        'file' => ':Attribute harus di antara :min dan :max kilobyte.',
        'string' => ':Attribute harus di antara :min dan :max karakter.',
        'array' => ':Attribute harus memiliki antara :min dan :max item.',
    ],
    'boolean' => ':Attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :Attribute tidak cocok.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'date_equals' => ':Attribute harus sama dengan tanggal :date.',
    'date_format' => ':Attribute tidak cocok dengan format :format.',
    'different' => ':Attribute dan :other harus berbeda.',
    'digits' => ':Attribute harus :digits digit.',
    'digits_between' => ':Attribute harus di antara :min dan :max digit.',
    'dimensions' => ':Attribute memiliki dimensi gambar yang tidak valid.',
    'distinct' => ':Attribute telah diisi secara duplikat.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'failed' => ':Attribute gagal divalidasi.',
    'file' => ':Attribute harus berkas.',
    'filled' => ':Attribute wajib diisi.',
    'gt' => [
        'numeric' => ':Attribute harus lebih besar dari :value.',
        'file' => ':Attribute harus lebih besar dari :value kilobyte.',
        'string' => ':Attribute harus lebih panjang dari :value karakter.',
        'array' => ':Attribute harus memiliki lebih dari :value item.',
    ],
    'gte' => [
        'numeric' => ':Attribute harus lebih besar atau sama dengan :value.',
        'file' => ':Attribute harus lebih besar atau sama dengan :value kilobyte.',
        'string' => ':Attribute harus lebih panjang atau sama dengan :value karakter.',
        'array' => ':Attribute harus memiliki lebih atau sama dengan :value item.',
    ],
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'in_array' => ':Attribute tidak ada dalam :other.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'ip' => ':Attribute harus berupa alamat IP yang valid.',
    'ipv4' => ':Attribute harus berupa alamat IPv4 yang valid.',
    'ipv6' => ':Attribute harus berupa alamat IPv6 yang valid.',
    'json' => ':Attribute harus berupa string JSON yang valid.',
    'lt' => [
        'numeric' => ':Attribute harus lebih kecil dari :value.',
        'file' => ':Attribute harus lebih kecil dari :value kilobyte.',
        'string' => ':Attribute harus lebih pendek dari :value karakter.',
        'array' => ':Attribute harus memiliki kurang dari :value item.',
    ],
    'lte' => [
        'numeric' => ':Attribute harus lebih kecil atau sama dengan :value.',
        'file' => ':Attribute harus lebih kecil atau sama dengan :value kilobyte.',
        'string' => ':Attribute harus lebih pendek atau sama dengan :value karakter.',
        'array' => ':Attribute harus memiliki kurang atau sama dengan :value item.',
    ],
    'max' => [
        'numeric' => ':Attribute tidak boleh lebih besar dari :max.',
        'file' => ':Attribute tidak boleh lebih besar dari :max kilobyte.',
        'string' => ':Attribute tidak boleh lebih panjang dari :max karakter.',
        'array' => ':Attribute tidak boleh memiliki lebih dari :max item.',
    ],
    'mimes' => ':Attribute harus berupa berkas dengan tipe: :values.',
    'mimetypes' => ':Attribute harus berupa berkas dengan tipe: :values.',
    'min' => [
        'numeric' => ':Attribute harus minimal :min.',
        'file' => ':Attribute harus minimal :min kilobyte.',
        'string' => ':Attribute harus minimal :min karakter.',
        'array' => ':Attribute harus memiliki minimal :min item.',
    ],
    'not_in' => ':Attribute yang dipilih tidak valid.',
    'not_regex' => 'Format :Attribute tidak valid.',
    'numeric' => ':Attribute harus berupa angka.',
    'present' => ':Attribute harus ada.',
    'regex' => 'Format :Attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi saat :other adalah :value.',
    'required_unless' => ':Attribute wajib diisi kecuali :other adalah :values.',
    'required_with' => ':Attribute wajib diisi saat :values ada.',
    'required_with_all' => ':Attribute wajib diisi saat :values ada.',
    'required_without' => ':Attribute wajib diisi saat :values tidak ada.',
    'required_without_all' => ':Attribute wajib diisi saat :values tidak ada.',
    'same' => ':Attribute dan :other harus sama.',
    'size' => [
        'numeric' => ':Attribute harus berukuran :size.',
        'file' => ':Attribute harus berukuran :size kilobyte.',
        'string' => ':Attribute harus berukuran :size karakter.',
        'array' => ':Attribute harus berisi :size item.',
    ],
    'string' => ':Attribute harus berupa teks.',
    'timezone' => ':Attribute bukan zona waktu yang valid.',
    'unique' => ':Attribute telah digunakan.',
    'uploaded' => ':Attribute gagal diunggah.',
    'url' => 'Format :Attribute tidak valid.',
    'uuid' => ':Attribute bukan UUID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to define the messages.
    |
    */

    'custom' => [],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap attribute placeholders
    | with something more reader friendly such as "E-Mail Address" instead
    | of simply "email".
    |
    */

    'attributes' => [],

];
