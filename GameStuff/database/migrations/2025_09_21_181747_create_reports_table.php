<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
{
    Schema::create('reports', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('user_id'); // who submitted the report
        $table->string('type'); // harassment, bug, listing problem, etc.
        $table->text('description'); 
        $table->string('image_url')->nullable(); // optional evidence
        $table->boolean('status')->default(0); // 0 = pending, 1 = resolved
        $table->timestamps();

        $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
    });
}

};
