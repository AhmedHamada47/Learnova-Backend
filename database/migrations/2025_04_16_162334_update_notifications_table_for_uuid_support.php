<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Doctrine\DBAL\Types\Type;

return new class extends Migration
{
    public function up()
    {
        // Make sure DoctrineSchemaManager supports string types
        if (!Type::hasType('uuid')) {
            Type::addType('uuid', 'Doctrine\DBAL\Types\GuidType');
        }

        Schema::table('notifications', function (Blueprint $table) {
            // Change the 'id' column to string to support UUIDs
            $table->string('id', 36)->change();
        });
    }

    public function down()
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->uuid('id')->change();
        });
    }
};
