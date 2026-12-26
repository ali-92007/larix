<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

return new class {

    public function up(): void
    {
        Capsule::schema()->create('commissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('rate', 8, 2)->comment('Commission rate as percentage');
            $table->decimal('amount', 15, 2)->nullable()->comment('Fixed commission amount');
            $table->enum('type', ['percentage', 'fixed'])->default('percentage');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Capsule::schema()->dropIfExists('commissions');
    }
};
