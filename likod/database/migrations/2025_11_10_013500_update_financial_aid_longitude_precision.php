<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Allow longitudes up to 180 with 8 decimal places
        DB::statement('ALTER TABLE `financial_aid` MODIFY `longitude` DECIMAL(11,8) NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `financial_aid` MODIFY `longitude` DECIMAL(10,8) NULL');
    }
};
