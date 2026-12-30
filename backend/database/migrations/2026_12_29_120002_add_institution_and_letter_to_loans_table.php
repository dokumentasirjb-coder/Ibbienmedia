<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('borrower_type')->default('internal')->after('purpose');
            $table->string('institution_name')->nullable()->after('borrower_type');
            $table->string('letter_path')->nullable()->after('institution_name');
            $table->string('letter_original_name')->nullable()->after('letter_path');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['borrower_type', 'institution_name', 'letter_path', 'letter_original_name']);
        });
    }
};
