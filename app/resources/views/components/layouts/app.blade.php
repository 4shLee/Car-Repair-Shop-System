<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ \App\Models\ShopSetting::current()->shop_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full text-slate-900 antialiased">
    @php
        $user = auth()->user();
        $shop = \App\Models\ShopSetting::current();
    @endphp

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-slate-900 focus:px-3 focus:py-2 focus:text-xs focus:font-semibold focus:text-white">
        Skip to main content
    </a>

    <div class="min-h-full lg:flex">
        <!-- Mobile sidebar backdrop -->
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/60 lg:hidden" onclick="toggleSidebar(false)"></div>

        <!-- Sidebar -->
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-900 text-slate-200 transition-transform duration-150 lg:static lg:translate-x-0">
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-bold tracking-tight text-white">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-400 text-slate-950 text-xs font-extrabold">CR</span>
                    <span class="truncate text-sm">{{ $shop->shop_name }}</span>
                </a>
                <button type="button" onclick="toggleSidebar(false)" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden" aria-label="Close navigation">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4 text-sm" aria-label="Main navigation">
                <div>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 font-medium {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span>Dashboard</span>
                    </a>
                </div>

                @if ($user->can('manage-appointments') || $user->can('manage-quotations') || $user->can('viewAny', \App\Models\JobOrder::class))
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Service &amp; Repair</p>
                        <div class="mt-1.5 space-y-1">
                            @can('manage-appointments')
                                <a href="{{ route('appointments.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('appointments.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Appointments &amp; Intake</a>
                            @endcan
                            @can('manage-quotations')
                                <a href="{{ route('quotations.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('quotations.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Quotations</a>
                            @endcan
                            @can('viewAny', \App\Models\JobOrder::class)
                                <a href="{{ route('job-orders.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('job-orders.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Job Orders</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user->can('manage-inventory') || $user->can('manage-suppliers'))
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Inventory &amp; Purchasing</p>
                        <div class="mt-1.5 space-y-1">
                            @can('manage-inventory')
                                <a href="{{ route('parts.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('parts.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Parts &amp; Stock Ledger</a>
                                <a href="{{ route('purchase-orders.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('purchase-orders.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Purchase Orders</a>
                            @endcan
                            @can('manage-suppliers')
                                <a href="{{ route('suppliers.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Suppliers</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user->can('viewAny', \App\Models\Invoice::class) || $user->can('view-financial-reports'))
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Financials</p>
                        <div class="mt-1.5 space-y-1">
                            @can('viewAny', \App\Models\Invoice::class)
                                <a href="{{ route('invoices.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('invoices.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Invoices &amp; Payments</a>
                            @endcan
                            @can('manage-expenses')
                                <a href="{{ route('expenses.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('expenses.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Expenses</a>
                            @endcan
                            @can('view-financial-reports')
                                <a href="{{ route('reports.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Reports</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user->can('manage-customers') || $user->can('manage-employees') || $user->can('manage-catalog'))
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Management</p>
                        <div class="mt-1.5 space-y-1">
                            @can('manage-customers')
                                <a href="{{ route('customers.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('customers.*') || request()->routeIs('vehicles.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Customers &amp; Vehicles</a>
                            @endcan
                            @can('manage-catalog')
                                <a href="{{ route('catalog.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('catalog.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Services &amp; Bays</a>
                            @endcan
                            @can('manage-employees')
                                <a href="{{ route('employees.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('employees.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Staff &amp; Mechanics</a>
                            @endcan
                        </div>
                    </div>
                @endif

                @if ($user->can('view-audit-logs') || $user->can('view-settings'))
                    <div>
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">System</p>
                        <div class="mt-1.5 space-y-1">
                            @can('view-audit-logs')
                                <a href="{{ route('audit-logs.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('audit-logs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Audit Logs</a>
                            @endcan
                            @can('view-settings')
                                <a href="{{ route('settings.edit') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">Shop Settings</a>
                            @endcan
                        </div>
                    </div>
                @endif
            </nav>

            <div class="border-t border-slate-800 p-4 text-xs text-slate-400">
                <p class="font-semibold text-slate-200">{{ $user->name }}</p>
                <p class="mt-0.5">{{ $user->role->label() }}</p>
            </div>
        </aside>

        <!-- Main content area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleSidebar(true)" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden" aria-label="Open navigation">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                    </button>
                    <h1 class="truncate text-lg font-bold tracking-tight text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 sm:inline-block">
                        {{ $user->role->label() }}
                    </span>

                    <livewire:notification-bell />

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">
                            Sign Out
                        </button>
                    </form>
                </div>
            </header>

            <main id="main-content" class="flex-1 p-4 sm:p-6">
                @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
                        <p class="font-semibold">Please fix the following errors:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar(open) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
        }
    </script>
    @livewireScripts
</body>
</html>
