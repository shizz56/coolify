<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_databases', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable()->change();
            $table->foreignId('application_id')->nullable()->after('service_id')->constrained('applications')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_databases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('application_id');
            $table->unsignedBigInteger('service_id')->nullable(false)->change();
        });
    }
};
