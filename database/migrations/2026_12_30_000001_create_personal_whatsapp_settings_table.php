<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('personal_whatsapp_settings')) {
            Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('personal_whatsapp_settings', 'daily_sent_count')) {
                    $table->unsignedInteger('daily_sent_count')->default(0);
                }
                if (! Schema::hasColumn('personal_whatsapp_settings', 'daily_sent_date')) {
                    $table->date('daily_sent_date')->nullable();
                }
            });
            return;
        }

        Schema::create('personal_whatsapp_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->unique();
            $table->string('send_method', 20)->default('api');
            $table->string('instance_id')->nullable();
            $table->text('api_token')->nullable();
            $table->string('api_url')->nullable();
            $table->string('media_url')->nullable();
            $table->string('connected_phone')->nullable();
            $table->text('message_template')->nullable();
            $table->boolean('send_to_party')->default(true);
            $table->boolean('copy_to_self')->default(false);
            $table->boolean('attach_pdf')->default(true);
            $table->boolean('lead_message_enabled')->default(true);
            $table->text('lead_message_template')->nullable();
            $table->boolean('followup_message_enabled')->default(true);
            $table->text('followup_message_template')->nullable();
            $table->boolean('meeting_message_enabled')->default(true);
            $table->text('meeting_message_template')->nullable();
            $table->unsignedInteger('daily_sent_count')->default(0);
            $table->date('daily_sent_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_whatsapp_settings');
    }
};
