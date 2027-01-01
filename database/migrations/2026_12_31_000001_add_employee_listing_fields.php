<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->date('joining_date')->nullable()->index();
            $table->decimal('salary', 12, 2)->nullable()->index();
            $table->string('employment_status', 20)->default('active')->index();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropIndex(['joining_date']);
            $table->dropIndex(['salary']);
            $table->dropIndex(['employment_status']);
            $table->dropColumn(['joining_date', 'salary', 'employment_status']);
        });
    }
};
