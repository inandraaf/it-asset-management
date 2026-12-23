@if ($paginator->hasPages())
    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500">
            {{ __('Menampilkan') }}
            {{ (($paginator->currentPage() - 1) * $paginator->perPage()) + 1 }}
            {{ __('ke') }}
            {{ min($paginator->currentPage() * $paginator->perPage(), $paginator->total()) }}
            {{ __('dari') }}
            {{ $paginator->total() }}
            {{ __('hasil') }}
        </p>

        <nav class="flex items-center justify-end" aria-label="Paginasi">
            @if ($paginator->onFirstPage())
                <span class="disabled:text-slate-300 disabled:dark:text-gray-600 inline-flex items-center rounded-l-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:focus:ring-0 sm:-ml-px">
                    {{ __('Sebelumnya') }}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center rounded-l-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:-ml-px">
                    {{ __('Sebelumnya') }}
                </a>
            @endif

            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-end">
                @for ($i = 1; $i <= $paginator->lastPage(); $i++)
                    @if ($i === $paginator->currentPage())
                        <span class="px-4 py-2 text-sm font-medium text-slate-700 bg-indigo-50 border border-slate-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mx-0.5">
                            {{ $i }}
                        </span>
                    @elseif ($i > $paginator->currentPage() - 3 && $i < $paginator->currentPage() + 3)
                        <a href="{{ $paginator->url($i) }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-transparent rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 hover:text-indigo-600 sm:mx-0.5">
                            {{ $i }}
                        </a>
                    @endif
                @endfor
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="relative inline-flex items-center rounded-r-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:z-10 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:-ml-px">
                    {{ __('Selanjutnya') }}
                </a>
            @else
                <span class="disabled:text-slate-300 disabled:dark:text-gray-600 inline-flex items-center rounded-r-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:focus:ring-0">
                    {{ __('Selanjutnya') }}
                </span>
            @endif
        </nav>
    </div>
@endif
