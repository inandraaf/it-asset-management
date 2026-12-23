<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Zabbix API Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi untuk integrasi monitoring real-time dengan Zabbix server.
    | Isi nilai-nilai ini di file .env agar kredensial tidak ter-hardcode.
    |
    */

    'enabled' => env('ZABBIX_ENABLED', false),

    'api_url' => env('ZABBIX_API_URL', ''),

    'username' => env('ZABBIX_USERNAME', ''),

    'password' => env('ZABBIX_PASSWORD', ''),

    'api_token' => env('ZABBIX_API_TOKEN', ''),

    'timeout' => env('ZABBIX_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Item Keys Default
    |--------------------------------------------------------------------------
    |
    | Key item Zabbix yang akan diambil untuk metrik umum pada aset komputer.
    | Bisa disesuaikan sesuai template Zabbix yang dipakai di lingkungan user.
    |
    */

    'default_item_keys' => [
        'cpu_load' => 'system.cpu.load[percpu,avg1]',
        'memory_available' => 'vm.memory.size[available]',
        'memory_total' => 'vm.memory.size[total]',
        'disk_free' => 'vfs.fs.size[/,free]',
        'disk_total' => 'vfs.fs.size[/,total]',
        'uptime' => 'system.uptime',
    ],

];
