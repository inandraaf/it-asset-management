<?php

namespace App\Http\Requests\Asset;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Models\Asset;
use App\Rules\MacAddress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi input aset baru.
 *
 * Kode aset TIDAK diterima dari form: selalu dibuat sistem lewat
 * CodeGenerator agar tidak ada tabrakan atau human error.
 *
 * Sejak X3, form ini juga boleh membawa komponen yang langsung dirakit
 * (lihat ValidatesComponentAssembly) — disimpan oleh `AssetController::store`
 * di dalam transaksi yang sama.
 *
 * @see dokumentasi/10-validasi.md §5
 * @see dokumentasi/15-feedback-dan-tindak-lanjut.md X3
 */
class StoreAssetRequest extends FormRequest
{
    use ValidatesComponentAssembly;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AssetType::class)],
            'hostname' => [
                'nullable', 'string', 'max:63',
                // Format nama host: huruf/angka, boleh tanda hubung dan titik.
                'regex:/^[A-Za-z0-9][A-Za-z0-9.\-]*$/',
                Rule::unique('assets', 'hostname')->whereNull('deleted_at'),
            ],
            ...$this->typeDependentRules(),
            'ip_address' => [
                'nullable', 'ip', 'max:45',
                Rule::unique('assets', 'ip_address')->whereNull('deleted_at'),
            ],
            // 'specs' nullable: Fase 2 hanya menyimpan OS yang bersifat opsional.
            'specs' => ['nullable', 'array'],
            ...$this->specRules(),
            'status' => ['sometimes', Rule::enum(AssetStatus::class)],
            ...$this->componentAssemblyRules(),
        ];
    }

    /**
     * Aturan per key spesifikasi, diturunkan dari konstanta model sehingga
     * menambah komponen cukup mengubah Asset::SPEC_KEYS.
     *
     * @return array<string, array<int, string>>
     */
    private function specRules(): array
    {
        $rules = [];

        foreach (Asset::SPEC_KEYS as $key) {
            $rules["specs.$key"] = in_array($key, Asset::REQUIRED_SPEC_KEYS, true)
                ? ['required', 'string', 'max:100']
                : ['nullable', 'string', 'max:100'];
        }

        // Spesifikasi laptop (ringkasan teks manual) tidak ada di SPEC_KEYS,
        // tapi tetap divalidasi dan disimpan.
        $rules['specs.laptop_specs'] = ['nullable', 'string', 'max:500'];

        return $rules;
    }

    /**
     * Aturan MAC Address & departemen yang bergantung pada jenis aset (FB-4).
     *
     * - PC/Laptop: MAC wajib, department_id tidak dipakai.
     * - CCTV: MAC opsional.
     * - Printer: MAC tidak dipakai.
     * - CCTV/Printer: department_id wajib.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function typeDependentRules(): array
    {
        $type = AssetType::tryFrom((string) $this->input('type'));

        $rules = [
            // Merek wajib untuk Laptop/CCTV/Printer; opsional untuk PC rakitan.
            'brand' => $type?->requiresBrand()
                ? ['required', 'string', 'min:2', 'max:100']
                : ['nullable', 'string', 'max:100'],
            'department_id' => [
                $type?->requiresDepartment() ? 'required' : 'nullable',
                'integer', Rule::exists('departments', 'id'),
            ],
            // Lokasi fisik hanya untuk CCTV (X2); jenis lain dinolkan di
            // prepareForValidation.
            'location' => ['nullable', 'string', 'max:150'],
            'zabbix_host_id' => ['nullable', 'string', 'max:50'],
            'zabbix_monitoring_url' => ['nullable', 'url', 'max:255'],
        ];

        if ($type === null) {
            return $rules + ['mac_address' => ['required']];
        }

        if ($type->requiresMac()) {
            $rules['mac_address'] = ['required', 'string', new MacAddress, Rule::unique('assets', 'mac_address')->whereNull('deleted_at')];
        } elseif ($type->allowsMac()) {
            $rules['mac_address'] = ['nullable', 'string', new MacAddress, Rule::unique('assets', 'mac_address')->whereNull('deleted_at')];
        } else {
            // Printer: tidak memakai MAC.
            $rules['mac_address'] = ['nullable'];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $normalize = fn (?string $v) => ($v === null || trim($v) === '') ? null : trim($v);

        $type = AssetType::tryFrom((string) $this->input('type'));

        $this->merge([
            'brand' => trim((string) $this->input('brand')) ?: null,
            'hostname' => $normalize($this->input('hostname')) === null
                ? null
                : strtolower($normalize($this->input('hostname'))),
            'mac_address' => $this->filled('mac_address')
                ? strtoupper(trim((string) $this->input('mac_address')))
                : $this->input('mac_address'),
            'ip_address' => $normalize($this->input('ip_address')),
            // Lokasi hanya bermakna untuk CCTV (X2).
            'location' => $type?->supportsLocation() ? $normalize($this->input('location')) : null,
            'zabbix_host_id' => $normalize($this->input('zabbix_host_id')),
            'zabbix_monitoring_url' => $normalize($this->input('zabbix_monitoring_url')),
            'specs' => $this->normalizedSpecs(),
        ]);
    }

    /**
     * Buang key spesifikasi yang kosong agar JSON tetap ringkas.
     *
     * @return array<string, string>
     */
    private function normalizedSpecs(): array
    {
        $input = (array) $this->input('specs', []);
        $clean = [];

        foreach (Asset::SPEC_KEYS as $key) {
            $value = $input[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $clean[$key] = trim($value);
            }
        }

        // Spesifikasi laptop (ringkasan teks manual) tidak ada di SPEC_KEYS,
        // tapi tetap disimpan agar tidak hilang.
        if (isset($input['laptop_specs']) && is_string($input['laptop_specs'])
            && trim($input['laptop_specs']) !== '') {
            $clean['laptop_specs'] = trim($input['laptop_specs']);
        }

        return $clean;
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis aset wajib dipilih.',
            'brand.required' => 'Merek wajib diisi untuk jenis aset ini.',
            'brand.max' => 'Merek maksimal 100 karakter.',
            'hostname.regex' => 'Nama komputer hanya boleh huruf, angka, tanda hubung, dan titik.',
            'hostname.unique' => 'Nama komputer sudah dipakai aset lain.',
            'mac_address.required' => 'MAC Address wajib diisi.',
            'mac_address.unique' => 'MAC Address sudah dipakai aset lain.',
            'ip_address.unique' => 'IP Address sudah dipakai aset lain.',
            'ip_address.ip' => 'Format IP Address tidak valid.',
            'specs.cpu.required' => 'Spesifikasi CPU wajib diisi.',
            ...$this->componentAssemblyMessages(),
        ];
    }
}
