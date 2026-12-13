<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SequenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-employees');

        return view('management.employees.index', [
            'employees' => Employee::query()->with('user')->withCount('activeAssignments')->orderBy('full_name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request, SequenceGenerator $sequences, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-employees');

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'phone' => ['nullable', 'string', 'max:32'],
            'position' => ['required', 'string', 'max:64'],
            'specialization' => ['nullable', 'string', 'max:120'],
        ]);

        if ($data['role'] === UserRole::Admin->value && ! $request->user()->hasRole(UserRole::Admin)) {
            abort(403, 'Only an Administrator can create Administrator accounts.');
        }

        DB::transaction(function () use ($data, $sequences, $audit, $request): void {
            $user = User::query()->create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'is_active' => true,
            ]);

            $employee = Employee::query()->create([
                'user_id' => $user->id,
                'employee_code' => $sequences->next('employees', 'employee_code', 'EMP', false),
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
                'position' => $data['position'],
                'specialization' => $data['specialization'] ?? null,
                'is_active' => true,
            ]);

            $audit->log('employee.created', $employee, null, [
                'role' => $data['role'],
                'employee_code' => $employee->employee_code,
            ], $request->user());
        });

        return redirect()->route('employees.index')->with('status', 'Staff & employee account created.');
    }

    public function toggleActive(Request $request, Employee $employee, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-employees');

        if ($employee->user_id === $request->user()->id) {
            return back()->withErrors(['employee' => 'You cannot deactivate your own account.']);
        }

        DB::transaction(function () use ($employee, $audit, $request): void {
            $newState = ! $employee->is_active;
            $employee->update(['is_active' => $newState]);
            if ($employee->user) {
                $employee->user->update(['is_active' => $newState]);
            }
            $audit->log('employee.status_toggled', $employee, null, ['is_active' => $newState], $request->user());
        });

        return redirect()->route('employees.index')->with('status', 'Staff status updated.');
    }
}
