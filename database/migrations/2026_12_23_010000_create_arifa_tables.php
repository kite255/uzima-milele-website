<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('arifa_items', function(Blueprint $t){
            $t->uuid('id')->primary();
            $t->string('source',100)->unique();
            $t->string('kind',20);
            $t->string('slug',180)->nullable();
            $t->string('title',160);
            $t->text('body');
            $t->dateTime('due');
            $t->string('status',20)->default('pending');
            $t->unsignedSmallInteger('http_code')->nullable();
            $t->dateTime('attempted_at')->nullable();
            $t->index(['status','due']);
        });
        Schema::create('arifa_states',function(Blueprint $t){
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('item_key',200);
            $t->string('state',10);
            $t->dateTime('changed_at');
            $t->primary(['user_id','item_key']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('arifa_states');
        Schema::dropIfExists('arifa_items');
    }
};
