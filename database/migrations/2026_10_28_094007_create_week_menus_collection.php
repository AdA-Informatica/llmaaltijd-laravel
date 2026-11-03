<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('week_menus', function (Blueprint $collection): void {
            $collection->unique(['user_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('week_menus');
    }
};
