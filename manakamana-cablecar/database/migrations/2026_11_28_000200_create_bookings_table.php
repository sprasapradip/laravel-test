<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('booking_no', 30)->unique();
            $table->foreignId('sold_by')->constrained('users')->restrictOnDelete();
            $table->string('sold_at_station', 10);
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('customer_country', 60)->nullable();
            $table->date('travel_date');
            $table->string('trip_type', 20);
            $table->unsignedSmallInteger('passenger_count');
            $table->string('payment_method', 20);
            $table->string('payment_reference', 100)->nullable();
            $table->unsignedBigInteger('total_amount');   // paisa, VAT inclusive
            $table->unsignedBigInteger('taxable_amount'); // paisa
            $table->unsignedBigInteger('vat_amount');     // paisa
            $table->decimal('vat_rate', 5, 2);
            $table->string('status', 20)->default('paid');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['travel_date', 'status']);
            $table->index(['sold_by', 'created_at']);
            $table->index(['created_at', 'status']);
            $table->index('customer_phone');
        });

        Schema::create('booking_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('fare_id')->constrained()->restrictOnDelete();
            $table->string('category_name', 100); // snapshot for historical receipts
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_amount');     // paisa
            $table->unsignedBigInteger('line_amount');  // paisa
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
    }
};
