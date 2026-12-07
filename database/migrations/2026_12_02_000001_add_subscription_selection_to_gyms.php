<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->string('billing_period')->nullable()->after('subscription_plan');
            $table->decimal('subscription_amount', 10, 2)->nullable()->after('billing_period');
        });

        DB::table('gyms')->whereNotNull('subscription_plan')->update([
            'subscription_plan' => DB::raw("CASE subscription_plan WHEN 'Inicio' THEN 'basic' WHEN 'Pro' THEN 'fitness' WHEN 'Sucursal' THEN 'enterprise' WHEN 'basic' THEN 'basic' WHEN 'fitness' THEN 'fitness' WHEN 'enterprise' THEN 'enterprise' ELSE 'basic' END"),
            'billing_period' => 'monthly',
            'subscription_amount' => DB::raw("CASE subscription_plan WHEN 'Inicio' THEN 499 WHEN 'Pro' THEN 1499 WHEN 'Sucursal' THEN 4999 WHEN 'basic' THEN 499 WHEN 'fitness' THEN 1499 WHEN 'enterprise' THEN 4999 ELSE 499 END"),
            'subscription_status' => 'pending',
        ]);
    }

    public function down(): void
    {
        DB::table('gyms')->whereNotNull('subscription_plan')->update([
            'subscription_plan' => DB::raw("CASE subscription_plan WHEN 'basic' THEN 'Inicio' WHEN 'fitness' THEN 'Pro' WHEN 'enterprise' THEN 'Sucursal' ELSE subscription_plan END"),
            'subscription_status' => 'trial',
        ]);

        Schema::table('gyms', function (Blueprint $table) {
            $table->dropColumn(['billing_period', 'subscription_amount']);
        });
    }
};
