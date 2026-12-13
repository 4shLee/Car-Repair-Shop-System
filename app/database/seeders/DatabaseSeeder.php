<?php

namespace Database\Seeders;

use App\Enums\TaxMode;
use App\Enums\UserRole;
use App\Models\Bay;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Part;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ShopSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        ShopSetting::query()->firstOrCreate([], [
            'shop_name' => 'CRSMS Auto Care',
            'currency_code' => 'PHP',
            'currency_symbol' => '₱',
            'timezone' => 'Asia/Manila',
            'tax_mode' => TaxMode::Inclusive,
            'tax_rate' => '0.1200',
            'quote_prefix' => 'QT',
            'jo_prefix' => 'JO',
            'invoice_prefix' => 'INV',
            'po_prefix' => 'PO',
            'warranty_terms' => '30-day or 1,000 km workmanship warranty on approved repairs.',
            'photo_retention_years' => 3,
        ]);

        $staff = [
            ['name' => 'System Admin', 'email' => 'admin@crsms.local', 'role' => UserRole::Admin, 'code' => 'EMP-0001', 'pos' => 'Administrator'],
            ['name' => 'Shop Manager', 'email' => 'manager@crsms.local', 'role' => UserRole::Manager, 'code' => 'EMP-0002', 'pos' => 'Shop Manager'],
            ['name' => 'Service Advisor', 'email' => 'advisor@crsms.local', 'role' => UserRole::ServiceAdvisor, 'code' => 'EMP-0003', 'pos' => 'Service Advisor'],
            ['name' => 'Lead Mechanic', 'email' => 'mechanic@crsms.local', 'role' => UserRole::Mechanic, 'code' => 'EMP-0004', 'pos' => 'Senior Mechanic', 'spec' => 'Engine & Brakes'],
            ['name' => 'Shop Cashier', 'email' => 'cashier@crsms.local', 'role' => UserRole::Cashier, 'code' => 'EMP-0005', 'pos' => 'Cashier'],
            ['name' => 'Parts Custodian', 'email' => 'inventory@crsms.local', 'role' => UserRole::InventoryStaff, 'code' => 'EMP-0006', 'pos' => 'Inventory Staff'],
        ];

        foreach ($staff as $s) {
            $user = User::query()->firstOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'password' => Hash::make('password'),
                    'role' => $s['role'],
                    'is_active' => true,
                ]
            );

            Employee::query()->firstOrCreate(
                ['employee_code' => $s['code']],
                [
                    'user_id' => $user->id,
                    'full_name' => $s['name'],
                    'position' => $s['pos'],
                    'specialization' => $s['spec'] ?? null,
                    'is_active' => true,
                ]
            );
        }

        Bay::query()->firstOrCreate(['code' => 'BAY-1'], ['name' => 'Bay 1 — General Lift', 'is_active' => true]);
        Bay::query()->firstOrCreate(['code' => 'BAY-2'], ['name' => 'Bay 2 — Express PMS', 'is_active' => true]);
        Bay::query()->firstOrCreate(['code' => 'BAY-3'], ['name' => 'Bay 3 — Diagnostics', 'is_active' => true]);

        $pms = ServiceCategory::query()->firstOrCreate(['name' => 'Preventive Maintenance']);
        $brakes = ServiceCategory::query()->firstOrCreate(['name' => 'Brakes & Suspension']);

        Service::query()->firstOrCreate(['code' => 'SVC-PMS'], [
            'service_category_id' => $pms->id,
            'name' => 'Full Preventive Maintenance Inspection & Oil Change',
            'default_labor_hours' => 1.50,
            'default_price' => 1500.00,
            'is_taxable' => true,
            'is_active' => true,
        ]);

        Service::query()->firstOrCreate(['code' => 'SVC-BRK'], [
            'service_category_id' => $brakes->id,
            'name' => 'Front Brake Pad Replacement & Rotor Check',
            'default_labor_hours' => 1.00,
            'default_price' => 1200.00,
            'is_taxable' => true,
            'is_active' => true,
        ]);

        Part::query()->firstOrCreate(['sku' => 'OIL-5W30-1L'], [
            'name' => 'Fully Synthetic Engine Oil 5W-30 (1L)',
            'category' => 'Fluids',
            'unit_of_measure' => 'bottle',
            'cost_price' => 380.00,
            'selling_price' => 550.00,
            'on_hand_qty' => 24,
            'reserved_qty' => 0,
            'reorder_level' => 8,
            'bin_location' => 'A-01',
            'is_active' => true,
        ]);

        Part::query()->firstOrCreate(['sku' => 'BRK-PAD-FR01'], [
            'name' => 'Ceramic Front Brake Pad Set',
            'category' => 'Brakes',
            'unit_of_measure' => 'set',
            'cost_price' => 1450.00,
            'selling_price' => 2200.00,
            'on_hand_qty' => 6,
            'reserved_qty' => 0,
            'reorder_level' => 2,
            'bin_location' => 'B-04',
            'is_active' => true,
        ]);

        Supplier::query()->firstOrCreate(['supplier_code' => 'SUP-0001'], [
            'company_name' => 'Metro Auto Parts Supply Co.',
            'contact_name' => 'Marco Reyes',
            'phone' => '0917-555-0192',
            'email' => 'orders@metroautoparts.example',
            'payment_terms' => 'Net 30',
            'is_active' => true,
        ]);

        $customer = Customer::query()->firstOrCreate(['customer_code' => 'CUST-0001'], [
            'name' => 'Juan Dela Cruz',
            'phone' => '0918-555-0101',
            'email' => 'juan@example.com',
            'address' => 'Cebu City',
        ]);

        Vehicle::query()->firstOrCreate(['plate_number' => 'GAX-1234'], [
            'customer_id' => $customer->id,
            'make' => 'Toyota',
            'model' => 'Vios 1.3 XLE',
            'year' => 2022,
            'color' => 'Silver',
            'fuel_type' => 'Gasoline',
            'current_odometer' => 32400,
            'is_active' => true,
        ]);
    }
}
