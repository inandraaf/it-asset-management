<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\ZabbixApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ZabbixController extends Controller
{
    public function __construct(private readonly ZabbixApiService $zabbix) {}

    /**
     * Ambil data metrik terbaru dari Zabbix untuk satu aset.
     */
    public function metrics(Asset $asset): JsonResponse
    {
        if (! $asset->type->isComputer()) {
            return response()->json([
                'success' => false,
                'message' => 'Monitoring Zabbix hanya tersedia untuk PC dan Laptop.',
            ], 400);
        }

        if (empty($asset->zabbix_host_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Aset ini belum memiliki Zabbix Host ID.',
            ], 400);
        }

        if (! $this->zabbix->isEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Integrasi Zabbix belum diaktifkan di sistem.',
            ], 503);
        }

        try {
            $host = $this->zabbix->getHost($asset->zabbixHostId());

            $itemKeys = config('zabbix.default_item_keys');
            $latestItems = $this->zabbix->getLatestItems($asset->zabbixHostId(), $itemKeys);
            $triggers = $this->zabbix->getTriggerStatus($asset->zabbixHostId());

            // Hitung persentase memory dan disk
            $memoryAvailable = null;
            $memoryTotal = null;
            $memoryPercent = null;

            $diskFree = null;
            $diskTotal = null;
            $diskPercent = null;

            foreach ($latestItems as $item) {
                if ($item['key'] === 'vm.memory.size[available]') {
                    $memoryAvailable = (float) $item['value'];
                }
                if ($item['key'] === 'vm.memory.size[total]') {
                    $memoryTotal = (float) $item['value'];
                }
                if ($item['key'] === 'vfs.fs.size[/,free]') {
                    $diskFree = (float) $item['value'];
                }
                if ($item['key'] === 'vfs.fs.size[/,total]') {
                    $diskTotal = (float) $item['value'];
                }
            }

            if ($memoryAvailable !== null && $memoryTotal !== null && $memoryTotal > 0) {
                $memoryPercent = round((1 - ($memoryAvailable / $memoryTotal)) * 100, 1);
            }

            if ($diskFree !== null && $diskTotal !== null && $diskTotal > 0) {
                $diskPercent = round((1 - ($diskFree / $diskTotal)) * 100, 1);
            }

            $hasProblem = collect($triggers)->contains('is_problem', true);
            $problemCount = collect($triggers)->where('is_problem', true)->count();

            return response()->json([
                'success' => true,
                'host' => $host,
                'metrics' => [
                    'cpu_load' => $this->findItem($latestItems, 'system.cpu.load[percpu,avg1]'),
                    'memory_used_percent' => $memoryPercent,
                    'memory_available' => $memoryAvailable,
                    'memory_total' => $memoryTotal,
                    'disk_used_percent' => $diskPercent,
                    'disk_free' => $diskFree,
                    'disk_total' => $diskTotal,
                    'uptime' => $this->findItem($latestItems, 'system.uptime'),
                    'all_items' => $latestItems,
                ],
                'triggers' => $triggers,
                'status' => $hasProblem ? 'problem' : 'ok',
                'problem_count' => $problemCount,
                'fetched_at' => Carbon::now()->toISOString(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data dari Zabbix: '.$e->getMessage(),
            ], 502);
        }
    }

    /**
     * Refresh cache Zabbix untuk aset tertentu (hanya admin).
     */
    public function refresh(Asset $asset): JsonResponse
    {
        if (! auth()->user()?->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin yang dapat refresh data Zabbix.',
            ], 403);
        }

        if (empty($asset->zabbix_host_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Aset ini belum memiliki Zabbix Host ID.',
            ], 400);
        }

        $this->zabbix->forgetHostCache($asset->zabbixHostId());

        return response()->json([
            'success' => true,
            'message' => 'Cache Zabbix untuk aset '.$asset->asset_code.' telah dibersihkan.',
        ]);
    }

    private function findItem(array $items, string $key): ?array
    {
        foreach ($items as $item) {
            if ($item['key'] === $key) {
                return $item;
            }
        }

        return null;
    }
}
