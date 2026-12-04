<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F37 (client): the system log of what every user of the admin panel does -
 * sign-ins, the changes saved through the server, and the changes the
 * panel's pages save straight to Firestore from the browser. Kept 12 months.
 */
class CreateAdminActivityLogsTable extends Migration
{
    public function up()
    {
        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('admin_email', 191)->nullable();
            $table->string('admin_name', 191)->nullable();
            $table->string('action', 30);                   // sign_in | sign_in_failed | sign_out | create | set | update | delete | request
            $table->string('collection', 100)->nullable();  // Firestore collection, or the route name for a request
            $table->string('doc_id', 191)->nullable();
            $table->string('doc_path', 500)->nullable();
            $table->string('method', 10)->nullable();
            $table->unsignedSmallInteger('status')->nullable();   // HTTP status of a request
            $table->longText('fields')->nullable();        // JSON: what was sent, secrets hidden
            $table->string('page', 300)->nullable();
            $table->string('source', 10);                   // browser | server
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 300)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index('created_at');
            $table->index(['admin_id', 'created_at']);
            $table->index(['collection', 'created_at']);
            $table->index('doc_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_activity_logs');
    }
}
