<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // RFC 5322 caps a header line at 998 characters, so that is the most a Message-ID can be.
    public function up(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $table->string('message_id_header', 998)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $table->string('message_id_header', 512)->nullable()->change();
        });
    }
};
