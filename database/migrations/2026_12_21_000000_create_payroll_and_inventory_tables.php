<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_employee', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('position', 80);
            $t->decimal('daily_rate', 10, 2);
            $t->boolean('minimum_wage')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('tbl_payroll_run', function (Blueprint $t) {
            $t->id();
            $t->date('period_start');
            $t->date('period_end');
            $t->string('status', 20)->default('Draft');
            $t->timestamps();
        });
        Schema::create('tbl_payslip', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payroll_run_id')->constrained('tbl_payroll_run')->cascadeOnDelete();
            $t->foreignId('employee_id')->constrained('tbl_employee')->restrictOnDelete();
            $t->decimal('daily_rate', 10, 2);
            foreach (['days_worked', 'overtime_hours', 'allowance', 'other_deduction', 'gross', 'sss', 'philhealth', 'pagibig', 'tax', 'net'] as $c) {
                $t->decimal($c, 12, 2)->default(0);
            }
            $t->unique(['payroll_run_id', 'employee_id']);
            $t->timestamps();
        });
        Schema::create('tbl_inventory_item', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('category', 60);
            $t->string('unit', 20);
            $t->decimal('quantity', 12, 2)->default(0);
            $t->decimal('reorder_level', 12, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('tbl_stock_movement', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inventory_item_id')->constrained('tbl_inventory_item')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('tbl_user', 'user_id')->restrictOnDelete();
            $t->string('type', 10);
            $t->decimal('change', 12, 2);
            $t->decimal('balance', 12, 2);
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['tbl_stock_movement', 'tbl_inventory_item', 'tbl_payslip', 'tbl_payroll_run', 'tbl_employee'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
