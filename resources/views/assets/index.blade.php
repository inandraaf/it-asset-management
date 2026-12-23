<x-app-layout>
    <x-slot name="header">
        <h1 class="truncate text-lg font-semibold text-slate-900">{{ __('Aset') }}</h1>
        <p class="hidden text-sm text-slate-500 sm:block">
            {{ __('Daftar PC & Laptop beserta pemegangnya') }}
        </p>
    </x-slot>

    <div class="space-y-6">
        {{-- Filter --}}
        <x-card :padded="false">
            <form method="GET" action="{{ route('assets.index') }}" class="space-y-4 p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <x-input-label for="q" :value="__('Cari')" />
                        <div class="relative mt-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                </svg>
                            </span>
                            <x-text-input id="q" name="q" type="search" class="pl-9"
                                :value="request('q')"
                                placeholder="{{ __('Kode, MAC, IP, merek, atau nama user...') }}" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="status" :value="__('Status')" />
                        <select id="status" name="status" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua status') }}</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="type" :value="__('Jenis')" />
                        <select id="type" name="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua jenis') }}</option>
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Baris 2 = 5 kolom di lg: Departemen (1) + filter bertingkat (3) + tombol (1) --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5" style="padding-bottom: 1rem;">
                    <div>
                        <x-input-label for="department_id" :value="__('Departemen Pemegang')" />
                        <select id="department_id" name="department_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua departemen') }}</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>
                                    {{ $department->nama_dept }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter bertingkat: Kategori → Atribut → Nilai.
                         Dropdown "Atribut" HANYA tampil untuk kategori yang punya
                         lebih dari satu atribut (Storage). Kategori lain atributnya
                         tetap, jadi langsung ke Nilai. --}}
                    <div x-data="{
                            category: @js(request('filter_category', '')),
                            attribute: @js(request('filter_attribute', '')),
                            selected: @js(request('component_value', '')),
                            tree: @js($componentFilterTree),
                            get group() {
                                return this.category && this.tree[this.category]
                                    ? this.tree[this.category]
                                    : null;
                            },
                            get multi() {
                                return this.group ? Object.keys(this.group.attributes).length > 1 : false;
                            },
                            get attributes() {
                                return this.group ? this.group.attributes : {};
                            },
                            get activeAttribute() {
                                return this.multi ? this.attribute : (Object.keys(this.attributes)[0] ?? '');
                            },
                            syncAttribute() {
                                this.attribute = this.multi ? '' : (Object.keys(this.attributes)[0] ?? '');
                                this.selected = '';
                            }
                         }"
                         x-init="if (! multi) { attribute = Object.keys(attributes)[0] ?? ''; }"
                         class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-3"
                         x-bind:class="multi ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
                        <div>
                            <x-input-label for="filter_category" :value="__('Kategori Komponen')" />
                            <select id="filter_category" name="filter_category" x-model="category"
                                    x-on:change="syncAttribute()"
                                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('Semua kategori') }}</option>
                                @foreach ($componentFilterTree as $cat => $group)
                                    <option value="{{ $cat }}" @selected(request('filter_category') === $cat)>{{ $group['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Hanya untuk kategori dengan >1 atribut (Storage). --}}
                        <div x-show="multi" x-cloak>
                            <x-input-label for="filter_attribute" :value="__('Atribut')" />
                            <select id="filter_attribute" name="filter_attribute" x-model="attribute"
                                    x-on:change="selected = ''"
                                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('Semua atribut') }}</option>
                                @foreach ($componentFilterTree as $cat => $group)
                                    @foreach ($group['attributes'] as $attr => $meta)
                                        <option value="{{ $attr }}"
                                                :hidden="category !== @js($cat)"
                                                @selected(request('filter_category') === $cat && request('filter_attribute') === $attr)>
                                            {{ $meta['label'] }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        <div class="relative">
                            <x-input-label for="component_value" :value="__('Nilai')" />
                            <select id="component_value" name="component_value" x-model="selected"
                                    x-bind:disabled="! category || (multi && ! attribute)"
                                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">{{ __('Semua nilai') }}</option>
                                @foreach ($componentFilterTree as $cat => $group)
                                    @foreach ($group['attributes'] as $attr => $meta)
                                        @foreach ($meta['values'] as $value)
                                            <option value="{{ $value }}"
                                                    :hidden="!(category === @js($cat) && activeAttribute === @js($attr))"
                                                    @selected(request('filter_category') === $cat && request('component_value') === $value)>
                                                {{ $value }}
                                            </option>
                                        @endforeach
                                    @endforeach
                                @endforeach
                            </select>
                            <p class="absolute mt-1 whitespace-nowrap text-xs text-slate-500" x-show="! category">{{ __('Pilih kategori lebih dulu.') }}</p>
                        </div>
                    </div>

                    {{-- items-end: tombol rata dengan dasar select. Teks bantuan di kolom Nilai
                         dibuat absolute sehingga tidak menambah tinggi baris. --}}
                    <div class="flex items-end gap-2">
                        <x-primary-button>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            {{ __('Terapkan') }}
                        </x-primary-button>

                        @if (request()->filled('q') || request()->filled('status') || request()->filled('type') || request()->filled('department_id') || request()->filled('filter_category') || request()->filled('filter_attribute') || request()->filled('component_value'))
                            <a href="{{ route('assets.index') }}">
                                <x-secondary-button type="button">{{ __('Reset') }}</x-secondary-button>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </x-card>

        {{-- Tabel --}}
        <x-card :padded="false">
            @if ($assets->isEmpty())
                <x-empty-state
                    :title="__('Belum ada aset yang cocok')"
                    :description="__('Coba ubah filter, atau tambahkan aset baru.')"
                    icon="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25">
                    @if (auth()->user()->isAdmin())
                        <x-slot name="action">
                            <a href="{{ route('assets.create') }}">
                                <x-primary-button type="button">{{ __('Tambah Aset') }}</x-primary-button>
                            </a>
                        </x-slot>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Kode Aset') }}</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Jenis') }}</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Spesifikasi') }}</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('MAC') }}</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('IP') }}</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Pengguna') }}</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Status') }}</th>
                                @if (auth()->user()->isAdmin())
                                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Aksi') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($assets as $asset)
                                @php($holder = $asset->activeAssignment?->employee)
                                {{-- Baris yang baru dibuat disorot sekali (W3). --}}
                                <tr data-highlighted="{{ $highlightId === $asset->id ? 'true' : 'false' }}"
                                    class="transition hover:bg-slate-50
                                           {{ $highlightId === $asset->id ? 'bg-indigo-50 ring-2 ring-inset ring-indigo-500' : '' }}">
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <a href="{{ route('assets.show', $asset) }}"
                                           class="font-mono text-sm font-medium text-indigo-600 hover:text-indigo-800 hover:underline">
                                            {{ $asset->asset_code }}
                                        </a>
                                        @if ($asset->hostname)
                                            <div class="font-mono text-xs text-slate-500">{{ $asset->hostname }}</div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                            {{ $asset->type->label() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">
                                        {{-- Spesifikasi laptop (ringkasan manual) prioritas, lalu komponen PC. --}}
                                        @if ($asset->type->value === 'Laptop' && filled($asset->specs['laptop_specs'] ?? null))
                                            <div class="truncate text-slate-600">{{ $asset->specs['laptop_specs'] }}</div>
                                        @else
                                            {{-- Tooltip instan (bukan `title` bawaan) + maks 2 baris (X1). --}}
                                            <x-spec-tooltip :summary="$asset->hardwareSummary()"
                                                            :detail="$asset->hardwareSummaryDetailed()" />
                                            @if ($asset->osLabel() !== '—')
                                                <div class="truncate text-slate-400">{{ $asset->osLabel() }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-600">
                                        {{ $asset->mac_address }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-600">
                                        {{ $asset->ip_address ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        @if ($holder)
                                            <div class="text-sm font-medium text-slate-900">{{ $holder->nama }}</div>
                                            <div class="text-xs text-slate-500">{{ $holder->department->nama_dept }}</div>
                                        @elseif ($asset->department)
                                            {{-- Aset departemen (CCTV/Printer) tanpa PIC --}}
                                            <div class="text-sm text-slate-700">{{ $asset->department->nama_dept }}</div>
                                            <div class="text-xs text-slate-400">{{ __('Perangkat departemen') }}</div>
                                        @elseif ($asset->location)
                                            {{-- CCTV tanpa pemilik: yang penting lokasinya (X2). --}}
                                            <div class="text-sm text-slate-700">{{ $asset->location }}</div>
                                            <div class="text-xs text-slate-400">{{ __('Lokasi CCTV') }}</div>
                                        @else
                                            <span class="text-sm text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <x-status-badge :status="$asset->status" />
                                    </td>
                                    @if (auth()->user()->isAdmin())
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                            <div class="inline-flex items-center gap-3">
                                                <a href="{{ route('assets.edit', $asset) }}"
                                                   class="text-sm font-medium text-indigo-600 hover:text-indigo-800 hover:underline">
                                                    {{ __('Edit') }}
                                                </a>

                                                <form method="POST" action="{{ route('assets.destroy', $asset) }}"
                                                      data-confirm="Hapus aset {{ $asset->asset_code }}?"
                                                      data-confirm-button="Hapus Aset">
                                                    @csrf
                                                    @method('delete')
                                                    <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-800 hover:underline">
                                                        {{ __('Hapus') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 p-4">
                    {{ $assets->links() }}
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>