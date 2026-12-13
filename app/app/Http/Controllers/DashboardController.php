<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\JobOrderStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\Part;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $settings = ShopSetting::current();

        $jobOrdersQuery = JobOrder::query()->with(['customer', 'vehicle']);
        if ($user->hasRole(UserRole::Mechanic) && $user->employee) {
            $employeeId = $user->employee->id;
            $jobOrdersQuery->whereHas('activeAssignments', fn ($q) => $q->where('employee_id', $employeeId));
        }

        $activeStatuses = [
            JobOrderStatus::ApprovedReady->value,
            JobOrderStatus::WaitingForParts->value,
            JobOrderStatus::InProgress->value,
            JobOrderStatus::OnHold->value,
            JobOrderStatus::ForQualityInspection->value,
            JobOrderStatus::ReworkRequired->value,
        ];

        $stats = [
            'active_jobs' => (clone $jobOrdersQuery)->whereIn('status', $activeStatuses)->count(),
            'awaiting_qa' => JobOrder::query()->where('status', JobOrderStatus::ForQualityInspection->value)->count(),
            'waiting_parts' => JobOrder::query()->where('status', JobOrderStatus::WaitingForParts->value)->count(),
            'low_stock_parts' => Part::query()->where('is_active', true)->whereRaw('(on_hand_qty - reserved_qty) <= reorder_level')->count(),
            'unpaid_invoices' => Invoice::query()->whereIn('status', [InvoiceStatus::PostedUnpaid->value, InvoiceStatus::PartiallyPaid->value])->count(),
        ];

        $recentJobOrders = $jobOrdersQuery->latest('created_at')->limit(8)->get();

        $todayAppointments = Appointment::query()
            ->with(['customer', 'vehicle', 'bay'])
            ->whereDate('scheduled_start', today())
            ->whereIn('status', [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value])
            ->orderBy('scheduled_start')
            ->limit(6)
            ->get();

        $lowStockParts = Part::query()
            ->where('is_active', true)
            ->whereRaw('(on_hand_qty - reserved_qty) <= reorder_level')
            ->orderByRaw('(on_hand_qty - reserved_qty) asc')
            ->limit(5)
            ->get();

        return view('dashboard', compact('settings', 'stats', 'recentJobOrders', 'todayAppointments', 'lowStockParts'));
    }
}
