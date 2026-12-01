<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proof-of-delivery pictures move out of the database into file storage
 * (local: storage/app/private/proofs, production: Supabase Storage bucket "delivery-proofs").
 * The table now keeps only the file paths. The old base64 columns stay (nullable)
 * so proofs saved before this change can still be shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_proofs', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('schedule_id');
            $table->string('signature_path')->nullable()->after('photo_path');
            $table->text('photo')->nullable()->change();
            $table->text('signature')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_proofs', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'signature_path']);
        });
        // photo/signature stay nullable: newer proofs have no base64 copy to put back.
    }
};