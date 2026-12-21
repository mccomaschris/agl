<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop the table the removed marco-analytics package created. Fresh databases never had it.
     */
    public function up(): void
    {
        Schema::dropIfExists('marco_analytics');
    }

    /**
     * Recreate the table empty, matching the package's original schema.
     */
    public function down(): void
    {
        Schema::create('marco_analytics', function (Blueprint $table) {
            $table->id();
            $table->string('url');
            $table->string('browser');
            $table->string('device');
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
        });
    }
};
