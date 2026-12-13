<?php

namespace App\Http\Controllers;

use App\Enums\JobOrderStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\JobOrder;
use App\Models\MechanicAssignment;
use App\Models\ShopSetting;
use App\Services\JobOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobOrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JobOrder::class);

        $user = $request->user();
        $statusFilter = trim((string) $request->query('status', ''));

        $query = JobOrder::query()
            ->with(['customer', 'vehicle', 'activeAssignments.employee'])
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter));

        if ($user->hasRole(UserRole::Mechanic)) {
            $employeeId = $user->employee?->id ?? 0;
            $query->whereHas('activeAssignments', fn ($q) => $q->where('employee_id', $employeeId));
        }

        return view('service.job-orders.index', [
            'jobOrders' => $query->latest()->paginate(15)->withQueryString(),
            'statuses' => JobOrderStatus::cases(),
            'statusFilter' => $statusFilter,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function show(JobOrder $jobOrder): View
    {
        Gate::authorize('view', $jobOrder);

        $jobOrder->load([
            'customer',
            'vehicle',
            'quotation',
            'supplementaryQuotations',
            'items.part',
            'assignments.employee',
            'repairUpdates.user',
            'qualityInspections.inspector',
            'release.releaser',
            'reservations.part',
            'inventoryTransactions.part',
            'invoices.payments',
        ]);

        $mechanics = Employee::query()
            ->withCount('activeAssignments')
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();

        return view('service.job-orders.show', [
            'jobOrder' => $jobOrder,
            'mechanics' => $mechanics,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function assignMechanic(Request $request, JobOrder $jobOrder, JobOrderService $service): RedirectResponse
    {
        Gate::authorize('assignMechanic', $jobOrder);

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::query()->findOrFail($data['employee_id']);
        $service->assignMechanic($jobOrder, $employee, $data['notes'] ?? null, $request->user());

        return redirect()->route('job-orders.show', $jobOrder)->with('status', "Assigned {$employee->full_name} to {$jobOrder->jo_number}.");
    }

    public function unassignMechanic(Request $request, JobOrder $jobOrder, MechanicAssignment $assignment, JobOrderService $service): RedirectResponse
    {
        Gate::authorize('assignMechanic', $jobOrder);

        if ((int) $assignment->job_order_id !== (int) $jobOrder->id) {
            abort(404);
        }

        $service->unassignMechanic($assignment, $request->user());

        return redirect()->route('job-orders.show', $jobOrder)->with('status', 'Mechanic unassigned.');
    }

    public function transition(Request $request, JobOrder $jobOrder, JobOrderService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(JobOrderStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $next = JobOrderStatus::from($data['status']);

        if ($next === JobOrderStatus::Cancelled) {
            Gate::authorize('cancel', $jobOrder);
        } else {
            Gate::authorize('transitionStatus', $jobOrder);
        }

        $service->transition($jobOrder, $next, $request->user(), $data['reason'] ?? null);

        return redirect()->route('job-orders.show', $jobOrder)->with('status', "Job Order moved to {$next->label()}.");
    }

    public function addRepairUpdate(Request $request, JobOrder $jobOrder, JobOrderService $service): RedirectResponse
    {
        Gate::authorize('addRepairUpdate', $jobOrder);

        $data = $request->validate([
            'update_type' => ['required', 'in:progress,finding,hold'],
            'notes' => ['required', 'string', 'max:2000'],
            'requires_supplementary_quote' => ['sometimes', 'boolean'],
        ]);

        $service->addRepairUpdate(
            $jobOrder,
            $data['update_type'],
            $data['notes'],
            $request->boolean('requires_supplementary_quote'),
            $request->user()
        );

        return redirect()->route('job-orders.show', $jobOrder)->with('status', 'Repair update logged.');
    }

    public function recordQa(Request $request, JobOrder $jobOrder, JobOrderService $service): RedirectResponse
    {
        $override = $request->boolean('manager_override');
        Gate::authorize('performQa', [$jobOrder, $override]);

        $data = $request->validate([
            'result' => ['required', 'in:passed,failed'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'checklist' => ['nullable', 'array'],
        ]);

        $service->recordQualityInspection(
            $jobOrder,
            $data['result'],
            $data['checklist'] ?? [],
            $data['notes'] ?? null,
            $override,
            $request->user()
        );

        return redirect()->route('job-orders.show', $jobOrder)->with('status', 'Quality inspection recorded.');
    }

    public function releaseVehicle(Request $request, JobOrder $jobOrder, JobOrderService $service): RedirectResponse
    {
        Gate::authorize('release', $jobOrder);

        $data = $request->validate([
            'received_by_name' => ['required', 'string', 'max:255'],
            'received_by_relation' => ['nullable', 'string', 'max:64'],
            'handover_notes' => ['nullable', 'string', 'max:2000'],
            'credit_override' => ['sometimes', 'boolean'],
            'credit_override_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->releaseVehicle(
            $jobOrder,
            $data['received_by_name'],
            $data['received_by_relation'] ?? null,
            $data['handover_notes'] ?? null,
            $request->boolean('credit_override'),
            $data['credit_override_reason'] ?? null,
            $request->user()
        );

        return redirect()->route('job-orders.show', $jobOrder)->with('status', 'Vehicle released and service history finalized.');
    }
}
