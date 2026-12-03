<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shared_notes', function (Blueprint $table) {
            if (! Schema::hasColumn('shared_notes', 'recipient_id')) {
                $table->foreignId('recipient_id')
                    ->nullable()
                    ->after('owner_id')
                    ->constrained('users')
                    ->onDelete('cascade');
            }

            if (! Schema::hasColumn('shared_notes', 'shared_at')) {
                $table->timestamp('shared_at')->nullable()->after('permission');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shared_notes', function (Blueprint $table) {
            if (Schema::hasColumn('shared_notes', 'recipient_id')) {
                $table->dropConstrainedForeignId('recipient_id');
            }
            if (Schema::hasColumn('shared_notes', 'shared_at')) {
                $table->dropColumn('shared_at');
            }
        });
    }
};