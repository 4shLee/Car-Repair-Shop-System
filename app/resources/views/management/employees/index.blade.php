<x-layouts.app title="Staff & Mechanics">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2 rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Staff Accounts &amp; Mechanic Workload</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Staff Member</th>
                            <th class="px-4 py-3">Role / Position</th>
                            <th class="px-4 py-3">Active JOs</th>
                            <th class="px-4 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($employees as $emp)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $emp->employee_code }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ $emp->full_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $emp->user?->email }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-xs font-semibold text-slate-800">{{ $emp->user?->role->label() ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $emp->position }} @if($emp->specialization) ({{ $emp->specialization }}) @endif</p>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold">{{ $emp->active_assignments_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('employees.toggle', $emp) }}">
                                        @csrf
                                        <button type="submit" class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $emp->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                                            {{ $emp->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900">Create Staff Account</h2>
            <form method="POST" action="{{ route('employees.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Full Name *</label>
                    <input name="full_name" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Email *</label>
                    <input name="email" type="email" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Temporary Password *</label>
                    <input name="password" type="password" required minlength="8" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Role *</label>
                    <select name="role" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Position *</label>
                    <input name="position" type="text" required placeholder="Mechanic / Cashier" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Specialization</label>
                    <input name="specialization" type="text" placeholder="Electrical / Engine" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Create Staff User</button>
            </form>
        </section>
    </div>
</x-layouts.app>
