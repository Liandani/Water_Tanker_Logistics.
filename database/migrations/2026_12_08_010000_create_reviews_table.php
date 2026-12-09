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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('driver_rating'); // 1-5 stars for driver
            $table->unsignedTinyInteger('app_satisfaction')->default(5); // 1-5 app satisfaction survey
            $table->string('ease_of_use')->nullable(); // Sangat Mudah, Mudah, Cukup, Kurang
            $table->string('service_speed')->nullable(); // Sangat Cepat, Cepat, Cukup, Lambat
            $table->boolean('recommend_app')->default(true);
            $table->text('review')->nullable();
            $table->text('admin_notes')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        // Backfill existing ratings into reviews if any exist
        if (Schema::hasTable('ratings')) {
            $existingRatings = DB::table('ratings')->get();
            foreach ($existingRatings as $row) {
                if (DB::table('reviews')->where('order_id', $row->order_id)->exists()) {
                    continue;
                }

                DB::table('reviews')->insert([
                    'order_id' => $row->order_id,
                    'customer_id' => $row->customer_id,
                    'driver_id' => $row->driver_id,
                    'driver_rating' => $row->rating,
                    'app_satisfaction' => $row->rating,
                    'ease_of_use' => 'Mudah',
                    'service_speed' => 'Cepat',
                    'recommend_app' => $row->rating >= 4,
                    'review' => $row->review,
                    'is_featured' => $row->rating >= 4,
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
        Schema::dropIfExists('reviews');
    }
};
