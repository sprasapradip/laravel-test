<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique(); // short, human-typeable, unguessable
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_category_id')->constrained()->restrictOnDelete();
            $table->string('trip_type', 20);
            $table->date('travel_date');
            $table->unsignedInteger('amount'); // paisa
            $table->string('status', 20)->default('active');
            $table->timestamp('up_used_at')->nullable();
            $table->foreignId('up_scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('down_used_at')->nullable();
            $table->foreignId('down_scanned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['travel_date', 'status']);
        });

        Schema::create('ticket_scans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->string('scanned_payload', 255);
            $table->string('station', 10);
            $table->string('direction', 10);
            $table->string('result', 30);
            $table->foreignId('scanned_by')->constrained('users')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['created_at', 'result']);
            $table->index(['station', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_scans');
        Schema::dropIfExists('tickets');
    }
};
