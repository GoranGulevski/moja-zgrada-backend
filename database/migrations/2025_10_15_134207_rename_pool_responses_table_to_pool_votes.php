<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('pool_responses', 'pool_votes');
    }
    
    public function down(): void
    {
        Schema::rename('pool_votes', 'pool_responses');
    }
    
};
