<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 32)->default('khqr')->after('total');
            $table->string('stripe_session_id')->nullable()->unique()->after('payment_method');
            $table->string('receipt_hash', 64)->nullable()->index()->after('payment_receipt');
            $table->longText('payment_receipt')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['stripe_session_id']);
            $table->dropIndex(['receipt_hash']);
            $table->dropColumn(['payment_method', 'stripe_session_id', 'receipt_hash']);
            $table->string('payment_receipt')->nullable()->change();
        });
    }
};
