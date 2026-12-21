<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_amenity', function (Blueprint $t) {
            $t->foreignId('inventory_item_id')->nullable()->constrained('tbl_inventory_item')->nullOnDelete();
            $t->decimal('stock_per_unit', 10, 2)->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('tbl_amenity', function (Blueprint $t) {
            $t->dropConstrainedForeignId('inventory_item_id');
            $t->dropColumn('stock_per_unit');
        });
    }
};
