<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('all core crsms tables are created by migrations', function () {
    $expectedTables = [
        'users', 'shop_settings', 'audit_logs', 'notifications',
        'employees', 'customers', 'vehicles', 'bays', 'service_categories', 'services', 'suppliers',
        'parts', 'purchase_orders', 'purchase_order_items', 'goods_receipts', 'goods_receipt_items',
        'appointments', 'inspections', 'diagnoses', 'quotations', 'quotation_items',
        'job_orders', 'job_order_items', 'mechanic_assignments', 'repair_updates',
        'quality_inspections', 'vehicle_releases', 'inventory_reservations', 'inventory_transactions',
        'invoices', 'invoice_items', 'payments', 'payment_adjustments', 'expenses',
    ];

    foreach ($expectedTables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Expected table [{$table}] to exist.");
    }
});
