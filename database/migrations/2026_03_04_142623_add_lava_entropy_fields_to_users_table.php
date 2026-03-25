<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Crea las columnas en la tabla users.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Guardaremos el rastro del hashing de la lámpara (.txt)
            // Usamos 'text' porque un hash de alta entropía puede ser largo
            $table->text('lava_trace')->nullable()->after('password');
            
            // Un sello de tiempo para el control de la entropía
            $table->timestamp('entropy_updated_at')->nullable()->after('lava_trace');
        });
    }

    /**
     * Reverse the migrations.
     * Deshace los cambios si algo sale mal.
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            // Si hacemos rollback, borramos estas columnas
            $table->dropColumn(['lava_trace', 'entropy_updated_at']);
        });
    }
};