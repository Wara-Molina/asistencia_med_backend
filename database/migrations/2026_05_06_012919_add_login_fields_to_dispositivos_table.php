<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispositivos', function (Blueprint $table) {

            $table->ipAddress('ultimo_login_ip')
                  ->nullable()
                  ->after('version_app');

            $table->timestamp('ultimo_login_at')
                  ->nullable()
                  ->after('ultimo_login_ip');

            $table->text('firebase_token')
                  ->nullable()
                  ->after('ultimo_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('dispositivos', function (Blueprint $table) {

            $table->dropColumn([
                'ultimo_login_ip',
                'ultimo_login_at',
                'firebase_token'
            ]);
        });
    }
};
