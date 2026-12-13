<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case ServiceAdvisor = 'service_advisor';
    case Mechanic = 'mechanic';
    case Cashier = 'cashier';
    case InventoryStaff = 'inventory_staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Manager',
            self::ServiceAdvisor => 'Service Advisor',
            self::Mechanic => 'Mechanic',
            self::Cashier => 'Cashier',
            self::InventoryStaff => 'Inventory Staff',
        };
    }
}
