<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\JobOrderStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\JobOrder;
use App\Models\MechanicAssignment;
use App\Models\QualityInspection;
use App\Models\RepairUpdate;
use App\Models\User;
use App\Models\VehicleRelease;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobOrderService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditLogger $audit,
        private readonly InAppNotifier $notifier,
    ) {}

    public function assignMechanic(JobOrder $jobOrder, Employee $employee, ?string $notes, User $actor): MechanicAssignment
    {
        if (! $employee->is_active) {
            throw ValidationException::withMessages(['employee_id' => 'Cannot assign an inactive employee.']);
        }

        return DB::transaction(function () use ($jobOrder, $employee, $notes, $actor): MechanicAssignment {
            $alreadyActive = $jobOrder->activeAssignments()->where('employee_id', $employee->id)->first();
            if ($alreadyActive) {
                return $alreadyActive;
            }

            $assignment = MechanicAssignment::query()->create([
                'job_order_id' => $jobOrder->id,
                'employee_id' => $employee->id,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'notes' => $notes,
            ]);

            $this->audit->log('job_order.mechanic_assigned', $jobOrder, null, ['employee_id' => $employee->id], $actor);

            if ($employee->user) {
                $this->notifier->notifyUser(
                    $employee->user,
                    'New Job Order Assignment',
                    "You have been assigned to {$jobOrder->jo_number} ({$jobOrder->vehicle->plate_number}).",
                    'info',
                    route('job-orders.show', $jobOrder)
                );
            }

            return $assignment;
        });
    }

    public function unassignMechanic(MechanicAssignment $assignment, User $actor): void
    {
        if ($assignment->unassigned_at !== null) {
            return;
        }

        $assignment->update(['unassigned_at' => now()]);
        $this->audit->log('job_order.mechanic_unassigned', $assignment->jobOrder, null, ['employee_id' => $assignment->employee_id], $actor);
    }

    public function transition(JobOrder $jobOrder, JobOrderStatus $nextStatus, User $actor, ?string $reason = null): JobOrder
    {
        return DB::transaction(function () use ($jobOrder, $nextStatus, $actor, $reason): JobOrder {
            $locked = JobOrder::query()->lockForUpdate()->findOrFail($jobOrder->id);
            $current = $locked->status;

            if (! $current->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Transition from {$current->label()} to {$nextStatus->label()} is not permitted.",
                ]);
            }

            if ($nextStatus === JobOrderStatus::InProgress && ! $locked->activeAssignments()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Assign at least one active mechanic before starting work.',
                ]);
            }

            if ($nextStatus === JobOrderStatus::OnHold && blank($reason)) {
                throw ValidationException::withMessages([
                    'reason' => 'A reason is required when placing a Job Order On Hold.',
                ]);
            }

            if ($nextStatus === JobOrderStatus::ReadyForRelease) {
                if (! $locked->hasPassedQa()) {
                    throw ValidationException::withMessages([
                        'status' => 'Quality Inspection must pass before a vehicle can be marked Ready for Release.',
                    ]);
                }
            }

            if ($nextStatus === JobOrderStatus::Cancelled) {
                if (blank($reason)) {
                    throw ValidationException::withMessages(['reason' => 'A cancellation reason is required.']);
                }

                $netIssued = $this->inventory->netIssuedForJobOrder($locked->id);
                if ($netIssued > 0) {
                    throw ValidationException::withMessages([
                        'status' => "Cannot cancel {$locked->jo_number}: {$netIssued} issued part unit(s) must be returned to inventory first.",
                    ]);
                }

                $this->inventory->releaseReservationsForJobOrder($locked, $actor);
            }

            $updates = ['status' => $nextStatus];
            if ($nextStatus === JobOrderStatus::InProgress && $locked->started_at === null) {
                $updates['started_at'] = now();
            } elseif ($nextStatus === JobOrderStatus::Completed) {
                $updates['completed_at'] = now();
            } elseif ($nextStatus === JobOrderStatus::Cancelled) {
                $updates['cancelled_at'] = now();
                $updates['cancellation_reason'] = $reason;
            }

            $locked->update($updates);

            if ($nextStatus === JobOrderStatus::ForQualityInspection) {
                $this->notifier->notifyRoles(
                    [UserRole::ServiceAdvisor, UserRole::Manager],
                    'Job Ready for Quality Inspection',
                    "{$locked->jo_number} ({$locked->vehicle->plate_number}) has been submitted for QA.",
                    'info',
                    route('job-orders.show', $locked)
                );
            }

            $this->audit->log('job_order.status_changed', $locked, ['status' => $current->value], [
                'status' => $nextStatus->value,
                'reason' => $reason,
            ], $actor);

            return $locked->fresh();
        });
    }

    public function addRepairUpdate(JobOrder $jobOrder, string $updateType, string $notes, bool $requiresSupplementaryQuote, User $actor): RepairUpdate
    {
        $update = RepairUpdate::query()->create([
            'job_order_id' => $jobOrder->id,
            'user_id' => $actor->id,
            'update_type' => $updateType,
            'notes' => $notes,
            'requires_supplementary_quote' => $requiresSupplementaryQuote,
            'created_at' => now(),
        ]);

        if ($requiresSupplementaryQuote) {
            $this->notifier->notifyRoles(
                [UserRole::ServiceAdvisor, UserRole::Manager],
                'Supplementary Quotation Requested',
                "{$jobOrder->jo_number}: {$notes}",
                'warning',
                route('job-orders.show', $jobOrder)
            );
        }

        $this->audit->log('job_order.repair_update', $jobOrder, null, [
            'type' => $updateType,
            'requires_supplementary_quote' => $requiresSupplementaryQuote,
        ], $actor);

        return $update;
    }

    public function recordQualityInspection(
        JobOrder $jobOrder,
        string $result,
        array $checklist,
        ?string $notes,
        bool $managerOverride,
        User $actor
    ): QualityInspection {
        if (! in_array($result, ['passed', 'failed'], true)) {
            throw ValidationException::withMessages(['result' => 'QA result must be passed or failed.']);
        }

        return DB::transaction(function () use ($jobOrder, $result, $checklist, $notes, $managerOverride, $actor): QualityInspection {
            $locked = JobOrder::query()->lockForUpdate()->findOrFail($jobOrder->id);

            if ($locked->status !== JobOrderStatus::ForQualityInspection) {
                throw ValidationException::withMessages([
                    'status' => 'Job Order must be in "For Quality Inspection" status to record QA.',
                ]);
            }

            $isPerformer = $locked->hasActivePerformingUser($actor);
            if ($isPerformer && ! ($managerOverride && $actor->hasRole(UserRole::Admin, UserRole::Manager))) {
                throw ValidationException::withMessages([
                    'inspector_id' => 'Performing mechanics cannot pass/fail their own QA without an explicit Manager override.',
                ]);
            }

            $qa = QualityInspection::query()->create([
                'job_order_id' => $locked->id,
                'inspector_id' => $actor->id,
                'result' => $result,
                'checklist_json' => $checklist,
                'notes' => $notes,
                'override_by_manager_id' => ($isPerformer && $managerOverride) ? $actor->id : null,
                'inspected_at' => now(),
            ]);

            $nextStatus = $result === 'passed' ? JobOrderStatus::Completed : JobOrderStatus::ReworkRequired;
            $locked->update([
                'status' => $nextStatus,
                'completed_at' => $result === 'passed' ? now() : $locked->completed_at,
            ]);

            if ($result === 'failed') {
                foreach ($locked->activeAssignments()->with('employee.user')->get() as $assignment) {
                    if ($assignment->employee?->user) {
                        $this->notifier->notifyUser(
                            $assignment->employee->user,
                            'QA Rework Required',
                            "{$locked->jo_number} failed QA: ".($notes ?: 'See QA checklist.'),
                            'danger',
                            route('job-orders.show', $locked)
                        );
                    }
                }
            }

            $this->audit->log('job_order.qa_recorded', $locked, null, [
                'result' => $result,
                'override' => $isPerformer && $managerOverride,
            ], $actor);

            return $qa;
        });
    }

    public function releaseVehicle(
        JobOrder $jobOrder,
        string $receivedByName,
        ?string $receivedByRelation,
        ?string $handoverNotes,
        bool $creditOverride,
        ?string $creditOverrideReason,
        User $actor
    ): VehicleRelease {
        return DB::transaction(function () use ($jobOrder, $receivedByName, $receivedByRelation, $handoverNotes, $creditOverride, $creditOverrideReason, $actor): VehicleRelease {
            $locked = JobOrder::query()->with('invoices')->lockForUpdate()->findOrFail($jobOrder->id);

            if (! in_array($locked->status, [JobOrderStatus::Completed, JobOrderStatus::ReadyForRelease], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Job Order must pass QA (Completed / Ready for Release) before vehicle release.',
                ]);
            }

            if (! $locked->hasPassedQa()) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot release vehicle without a passing Quality Inspection record.',
                ]);
            }

            $activeInvoices = $locked->invoices()->where('status', '!=', InvoiceStatus::Voided->value)->get();
            if ($activeInvoices->isEmpty()) {
                throw ValidationException::withMessages([
                    'invoice' => 'An invoice must be posted for authorized work before releasing the vehicle.',
                ]);
            }

            $outstanding = round($activeInvoices->sum(fn ($inv) => $inv->balanceDue()), 2);

            if ($outstanding > 0) {
                if (! $creditOverride) {
                    throw ValidationException::withMessages([
                        'payment' => "Outstanding balance of {$outstanding} must be paid before release unless a Manager authorizes a Credit/Terms Override.",
                    ]);
                }

                if (! $actor->hasRole(UserRole::Admin, UserRole::Manager)) {
                    throw ValidationException::withMessages([
                        'credit_override' => 'Only a Manager or Administrator may authorize a Credit/Terms Override release.',
                    ]);
                }

                if (blank($creditOverrideReason)) {
                    throw ValidationException::withMessages([
                        'credit_override_reason' => 'A reason is required for a Credit/Terms Override release.',
                    ]);
                }
            }

            $release = VehicleRelease::query()->create([
                'job_order_id' => $locked->id,
                'released_by' => $actor->id,
                'received_by_name' => $receivedByName,
                'received_by_relation' => $receivedByRelation,
                'credit_override' => $outstanding > 0 && $creditOverride,
                'credit_override_by' => ($outstanding > 0 && $creditOverride) ? $actor->id : null,
                'credit_override_reason' => ($outstanding > 0 && $creditOverride) ? $creditOverrideReason : null,
                'handover_notes' => $handoverNotes,
                'released_at' => now(),
            ]);

            $locked->update([
                'status' => JobOrderStatus::Released,
                'released_at' => now(),
            ]);

            $this->audit->log('job_order.vehicle_released', $locked, null, [
                'received_by_name' => $receivedByName,
                'credit_override' => $release->credit_override,
                'outstanding_at_release' => $outstanding,
            ], $actor);

            return $release;
        });
    }
}
