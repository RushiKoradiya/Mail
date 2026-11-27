<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('gmail_message_id', 64);
            $table->string('gmail_thread_id', 64);
            $table->string('message_id_header', 512)->nullable();
            $table->text('references_header')->nullable();
            $table->string('sender_name')->nullable();
            $table->string('sender_email');
            $table->string('reply_to_email')->nullable();
            $table->text('to_recipients')->nullable();
            $table->string('subject', 500)->nullable();
            $table->string('snippet', 500)->nullable();
            $table->enum('category', ['primary', 'promotions', 'social', 'updates', 'forums', 'spam'])->default('primary');
            $table->json('label_ids')->nullable();
            $table->dateTime('received_at');
            $table->string('summary', 500)->nullable();
            $table->unsignedTinyInteger('priority_score')->nullable();
            $table->enum('analysis_status', ['pending', 'analysed', 'fallback'])->default('pending');
            $table->timestamp('analysed_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'gmail_message_id']);
            $table->index(['user_id', 'received_at']);
            $table->index(['user_id', 'category', 'received_at']);
            $table->index(['user_id', 'priority_score']);
            $table->index(['user_id', 'analysis_status', 'received_at']);
            $table->index(['user_id', 'sender_email']);
            $table->index(['user_id', 'replied_at']);
            $table->fullText(['subject', 'snippet', 'summary', 'sender_name', 'sender_email']);
        });

        // Bodies can be large, so they live apart from the rows the list reads.
        Schema::create('email_bodies', function (Blueprint $table) {
            $table->foreignId('email_id')->primary()->constrained()->cascadeOnDelete();
            $table->longText('body_text')->nullable();
            $table->longText('body_html')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_bodies');
        Schema::dropIfExists('emails');
    }
};
