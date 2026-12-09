<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category')->default('Penjualan Air');
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('order_id');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // Bensin/Solar, Perawatan Armada, Servis, Gaji/Bonus Driver, Tol/Uang Jalan, Lainnya
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->string('receipt_photo')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Backfill existing records from financial_transactions if present
        if (Schema::hasTable('financial_transactions')) {
            $existingIncomes = DB::table('financial_transactions')
                ->where('type', 'income')
                ->get();

            foreach ($existingIncomes as $row) {
                if ($row->order_id && DB::table('incomes')->where('order_id', $row->order_id)->exists()) {
                    continue;
                }

                DB::table('incomes')->insert([
                    'order_id' => $row->order_id,
                    'category' => $row->category,
                    'amount' => $row->amount,
                    'transaction_date' => $row->transaction_date,
                    'description' => $row->description,
                    'created_by' => $row->created_by,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }

            $existingExpenses = DB::table('financial_transactions')
                ->where('type', 'expense')
                ->get();

            foreach ($existingExpenses as $row) {
                DB::table('expenses')->insert([
                    'category' => $row->category,
                    'amount' => $row->amount,
                    'transaction_date' => $row->transaction_date,
                    'description' => $row->description,
                    'receipt_photo' => $row->receipt_photo,
                    'created_by' => $row->created_by,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('incomes');
    }
};
