<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

/**
 * Create the migrations tracking table.
 */

$schema = Capsule::schema();

if (!$schema->hasTable('migrations')) {
    $schema->create('migrations', function (Blueprint $table) {
        $table->id();
        $table->string('migration');
        $table->integer('batch');
    });

    echo "Table 'migrations' created.\n";
} else {
    echo "Table 'migrations' already exists.\n";
}
