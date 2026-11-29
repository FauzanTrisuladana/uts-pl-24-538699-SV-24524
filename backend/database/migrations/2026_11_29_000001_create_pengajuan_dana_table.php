<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengajuan_dana', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengajuan', 30)->unique();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('penanggung_jawab_id')->constrained('penanggung_jawab')->restrictOnDelete();
            $table->foreignId('penginput_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul_kegiatan', 120);
            $table->unsignedBigInteger('jumlah_diajukan');
            $table->date('tanggal_pencairan');
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_dana');
    }
};
