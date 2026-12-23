<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Referensi monitoring Zabbix per aset.
 *
 * Setiap aset komputer (PC/Laptop) yang sudah dipasang agent Zabbix oleh
 * user dapat ditautkan ke host Zabbix melalui `zabbix_host_id` dan
 * `zabbix_monitoring_url`, sehingga admin bisa buka dashboard monitoring
 * real-time langsung dari halaman detail aset di ITAM.
 *
 * Nullable: hanya diisi bila aset memang terintegrasi dengan Zabbix.
 *
 * @see dokumentasi/15-feedback-dan-tindak-lanjut.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('zabbix_host_id', 50)->nullable()->after('ip_address');
            $table->string('zabbix_monitoring_url', 255)->nullable()->after('zabbix_host_id');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['zabbix_host_id', 'zabbix_monitoring_url']);
        });
    }
};
