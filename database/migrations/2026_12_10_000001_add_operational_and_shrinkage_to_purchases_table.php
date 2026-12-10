<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            if (! Schema::hasColumn('purchases', 'operational_cost')) {
                $table->decimal('operational_cost', 12, 2)->default(0)->after('total_amount');
            }
            if (! Schema::hasColumn('purchases', 'shrinkage_percent')) {
                $table->decimal('shrinkage_percent', 5, 2)->default(0)->after('operational_cost');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('purchases', 'operational_cost')) {
                $dropCols[] = 'operational_cost';
            }
            if (Schema::hasColumn('purchases', 'shrinkage_percent')) {
                $dropCols[] = 'shrinkage_percent';
            }
            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
