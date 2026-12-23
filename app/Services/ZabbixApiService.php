<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class ZabbixApiService
{
    protected string $apiUrl;
    protected string $username;
    protected string $password;
    protected string $apiToken;
    protected int $timeout;
    protected ?string $authToken = null;

    public function __construct()
    {
        $this->apiUrl = config('zabbix.api_url');
        $this->username = config('zabbix.username');
        $this->password = config('zabbix.password');
        $this->apiToken = config('zabbix.api_token');
        $this->timeout = config('zabbix.timeout', 10);
    }

    public function isEnabled(): bool
    {
        return (bool) config('zabbix.enabled') && $this->apiUrl !== '';
    }

    /**
     * Autentikasi ke Zabbix API dan simpan auth token.
     * Mendukung baik API token (Zabbix 6+) maupun username/password.
     */
    protected function authenticate(): void
    {
        if ($this->apiToken !== '') {
            $this->authToken = $this->apiToken;

            return;
        }

        if ($this->username === '' || $this->password === '') {
            throw new RuntimeException('Zabbix API tidak dikonfigurasi: isi ZABBIX_API_TOKEN atau ZABBIX_USERNAME + ZABBIX_PASSWORD.');
        }

        $response = Http::timeout($this->timeout)->post($this->apiUrl, [
            'jsonrpc' => '2.0',
            'method' => 'user.login',
            'params' => [
                'user' => $this->username,
                'password' => $this->password,
            ],
            'id' => 1,
        ])->json();

        if (! empty($response['error'])) {
            throw new RuntimeException('Gagal login ke Zabbix API: '.$response['error']['data'] ?? $response['error']['message']);
        }

        $this->authToken = $response['result'] ?? '';
    }

    /**
     * Kirim request JSON-RPC ke Zabbix API dengan auth token.
     */
    protected function apiRequest(string $method, array $params = []): array
    {
        if ($this->authToken === null) {
            $this->authenticate();
        }

        $response = Http::timeout($this->timeout)->post($this->apiUrl, [
            'jsonrpc' => '2.0',
            'method' => $method,
            'params' => array_merge(['auth' => $this->authToken], $params),
            'id' => 2,
        ])->json();

        if (! empty($response['error'])) {
            // Jika auth expired, coba login ulang sekali.
            if ($response['error']['data'] ?? '' === 'Session is expired' || $response['error']['code'] === -32500) {
                $this->authenticate();
                return $this->apiRequest($method, $params);
            }

            throw new RuntimeException('Zabbix API error: '.$response['error']['data'] ?? $response['error']['message']);
        }

        return $response['result'] ?? [];
    }

    /**
     * Cari host Zabbix berdasarkan host id (dari aset).
     */
    public function getHost(string $zabbixHostId): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $cacheKey = 'zabbix.host.'.$zabbixHostId;

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($zabbixHostId) {
            $result = $this->apiRequest('host.get', [
                'hostids' => [$zabbixHostId],
                'selectInterfaces' => ['ip', 'dns', 'port'],
                'output' => ['hostid', 'host', 'name', 'status'],
            ]);

            return $result[0] ?? null;
        });
    }

    /**
     * Ambil item terbaru (latest value) untuk sejumlah item key pada host.
     */
    public function getLatestItems(string $zabbixHostId, array $itemKeys): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $cacheKey = 'zabbix.latest.'.$zabbixHostId.'.'.md5(implode('|', $itemKeys));

        return Cache::remember($cacheKey, now()->addMinutes(2), function () use ($zabbixHostId, $itemKeys) {
            // 1. Cari item berdasarkan key dan hostid
            $items = $this->apiRequest('item.get', [
                'hostids' => [$zabbixHostId],
                'search' => ['key_' => $itemKeys],
                'searchByAny' => true,
                'output' => ['itemid', 'name', 'key_', 'units'],
                'sortfield' => 'name',
            ]);

            if (empty($items)) {
                return [];
            }

            $itemIds = array_column($items, 'itemid');

            // 2. Ambil nilai terbaru untuk setiap item
            $values = $this->apiRequest('history.get', [
                'itemids' => $itemIds,
                'output' => ['itemid', 'value', 'clock'],
                'sortfield' => 'clock',
                'sortorder' => 'DESC',
                'limit' => 1,
            ]);

            // Gabungkan item dengan value terbaru
            $valuesByItem = [];
            foreach ($values as $v) {
                $valuesByItem[$v['itemid']] = $v;
            }

            $result = [];
            foreach ($items as $item) {
                $latest = $valuesByItem[$item['itemid']] ?? null;
                $result[] = [
                    'name' => $item['name'],
                    'key' => $item['key_'],
                    'value' => $latest['value'] ?? null,
                    'units' => $item['units'] ?? '',
                    'clock' => $latest['clock'] ?? null,
                    'clock_formatted' => $latest['clock'] ? date('d M Y H:i', (int) $latest['clock']) : null,
                ];
            }

            return $result;
        });
    }

    /**
     * Ambil status trigger (problem/ok) untuk host.
     */
    public function getTriggerStatus(string $zabbixHostId): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $cacheKey = 'zabbix.triggers.'.$zabbixHostId;

        return Cache::remember($cacheKey, now()->addMinutes(2), function () use ($zabbixHostId) {
            $triggers = $this->apiRequest('trigger.get', [
                'hostids' => [$zabbixHostId],
                'output' => ['triggerid', 'description', 'priority', 'status', 'value'],
                'sortfield' => 'priority',
                'sortorder' => 'DESC',
            ]);

            return array_map(function ($t) {
                $priorityLabels = [
                    0 => 'Not classified',
                    1 => 'Info',
                    2 => 'Warning',
                    3 => 'Average',
                    4 => 'High',
                    5 => 'Disaster',
                ];

                return [
                    'description' => $t['description'],
                    'status' => (int) $t['status'], // 0 = enabled, 1 = disabled
                    'value' => (int) $t['value'], // 0 = OK, 1 = Problem
                    'priority' => (int) $t['priority'],
                    'priority_label' => $priorityLabels[(int) $t['priority']] ?? 'Unknown',
                    'is_problem' => (int) $t['value'] === 1,
                ];
            }, $triggers);
        });
    }

    /**
     * Bersihkan cache Zabbix untuk host tertentu.
     */
    public function forgetHostCache(string $zabbixHostId): void
    {
        Cache::forget('zabbix.host.'.$zabbixHostId);
        Cache::forget('zabbix.latest.'.$zabbixHostId);
        Cache::forget('zabbix.triggers.'.$zabbixHostId);
    }
}
