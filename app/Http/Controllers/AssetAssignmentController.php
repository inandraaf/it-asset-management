<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignAssetRequest;
use App\Http\Requests\ReturnAssetRequest;
use App\Http\Requests\TransferAssetRequest;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Employee;
use App\Services\AssetAllocationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Request;

/**
 * Alokasi aset: assign, return, dan transfer.
 *
 * @see dokumentasi/07-alokasi-aset.md
 */
class AssetAssignmentController extends Controller
{
    public function __construct(private readonly AssetAllocationService $allocation) {}

    public function create(Asset $asset): View|RedirectResponse
    {
        $this->authorize('create', AssetAssignment::class);

        if (! $asset->isAssignable()) {
            return redirect()
                ->route('assets.show', $asset)
                ->with('error', $this->unavailableMessage($asset));
        }

        return view('assets.assign', [
            'asset' => $asset,
            'employees' => $this->employeeOptions(),
        ]);
    }

    public function store(AssignAssetRequest $request, Asset $asset): RedirectResponse
    {
        $oldValues = [
            'status' => $asset->status->value,
            'active_assignment' => $asset->activeAssignment?->employee?->nama ?? null,
        ];

        $assignment = $this->allocation->assign(
            $asset,
            $request->integer('employee_id'),
            Carbon::parse($request->input('assigned_date')),
            $request->input('notes'),
        );

        // Audit log untuk aset (status berubah menjadi Assigned)
        $asset->auditCustom(
            event: 'assigned',
            oldValues: $oldValues,
            newValues: [
                'status' => $asset->fresh()->status->value,
                'assigned_to' => $assignment->employee->nama,
                'assigned_date' => $assignment->assigned_date?->format('Y-m-d'),
                'notes' => $assignment->notes,
            ],
        );

        // Audit log untuk assignment (created)
        $assignment->auditCustom(
            event: 'created',
            oldValues: null,
            newValues: [
                'asset_id' => $assignment->asset_id,
                'employee_id' => $assignment->employee_id,
                'assigned_date' => $assignment->assigned_date?->format('Y-m-d'),
                'notes' => $assignment->notes,
            ],
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', sprintf(
                'Aset %s diserahkan ke %s.',
                $asset->asset_code,
                $assignment->employee->nama
            ));
    }

    public function return(ReturnAssetRequest $request, AssetAssignment $assignment): RedirectResponse
    {
        $asset = $assignment->asset;

        $oldValues = [
            'status' => $asset->status->value,
            'returned_date' => $assignment->returned_date?->format('Y-m-d'),
        ];

        $this->allocation->return(
            $assignment,
            Carbon::parse($request->input('returned_date')),
            $request->input('notes'),
        );

        // Audit log untuk aset (status berubah kembali ke Available)
        $asset->auditCustom(
            event: 'returned',
            oldValues: $oldValues,
            newValues: [
                'status' => $asset->fresh()->status->value,
                'returned_date' => $assignment->fresh()->returned_date?->format('Y-m-d'),
                'notes' => $assignment->fresh()->notes,
            ],
        );

        // Audit log untuk assignment (updated)
        $assignment->auditCustom(
            event: 'updated',
            oldValues: $oldValues,
            newValues: [
                'returned_date' => $assignment->fresh()->returned_date?->format('Y-m-d'),
                'notes' => $assignment->fresh()->notes,
            ],
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', 'Aset '.$asset->asset_code.' telah dikembalikan ke IT.');
    }

    public function transferCreate(Asset $asset): View|RedirectResponse
    {
        $current = $asset->activeAssignment;

        if (! $current) {
            return redirect()
                ->route('assets.show', $asset)
                ->with('error', 'Aset ini tidak sedang dipegang siapa pun. Gunakan fitur Assign.');
        }

        return view('assets.transfer', [
            'asset' => $asset,
            'current' => $current,
            'employees' => $this->employeeOptions($current->employee_id),
        ]);
    }

    public function transfer(TransferAssetRequest $request, Asset $asset): RedirectResponse
    {
        $previousHolder = $asset->activeAssignment?->employee?->nama;

        $oldValues = [
            'assigned_to' => $previousHolder,
            'status' => $asset->status->value,
        ];

        $assignment = $this->allocation->transfer(
            $asset,
            $request->integer('employee_id'),
            Carbon::parse($request->input('transfer_date')),
            $request->input('notes'),
        );

        // Audit log untuk aset (transfer)
        $asset->auditCustom(
            event: 'transferred',
            oldValues: $oldValues,
            newValues: [
                'assigned_to' => $assignment->employee->nama,
                'status' => $asset->fresh()->status->value,
                'transfer_date' => $assignment->assigned_date?->format('Y-m-d'),
                'notes' => $assignment->notes,
            ],
        );

        // Audit log untuk assignment baru (created)
        $assignment->auditCustom(
            event: 'created',
            oldValues: null,
            newValues: [
                'asset_id' => $assignment->asset_id,
                'employee_id' => $assignment->employee_id,
                'assigned_date' => $assignment->assigned_date?->format('Y-m-d'),
                'notes' => $assignment->notes,
            ],
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', sprintf(
                'Aset %s dipindahkan dari %s ke %s.',
                $asset->asset_code,
                $previousHolder ?? '—',
                $assignment->employee->nama
            ));
    }

    /**
     * @param  int|null  $excludeEmployeeId  karyawan yang dikecualikan dari pilihan
     */
    private function employeeOptions(?int $excludeEmployeeId = null)
    {
        return Employee::query()
            ->with('department')
            ->when($excludeEmployeeId, fn ($query) => $query->whereKeyNot($excludeEmployeeId))
            ->orderBy('nama')
            ->get();
    }

    private function unavailableMessage(Asset $asset): string
    {
        if ($asset->activeAssignment()->exists()) {
            return 'Aset masih terpasang pada karyawan lain. Lakukan Return terlebih dahulu.';
        }

        return 'Aset tidak tersedia untuk diserahkan (status saat ini: '.$asset->status->label().').';
    }
}
