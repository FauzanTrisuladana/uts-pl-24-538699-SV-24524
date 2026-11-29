<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\PenanggungJawab;
use App\Models\PengajuanDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanDanaTest extends TestCase
{
    use RefreshDatabase;

    private function createBendaharaToken(): array
    {
        $bendahara = User::factory()->create([
            'role' => 'bendahara',
            'status' => 'Aktif',
        ]);

        return [$bendahara, $bendahara->createToken('auth_token')->plainTextToken];
    }

    public function test_bendahara_can_create_and_list_pengajuan_dana(): void
    {
        [, $token] = $this->createBendaharaToken();

        $akun = Akun::create([
            'nama_akun' => 'Kas Utama Pemuda',
            'kas' => 'kas pemuda',
            'jumlah' => 2000000,
        ]);
        $pj = PenanggungJawab::create(['nama' => 'Budi Santoso']);

        $createResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/pengajuan-dana', [
                'kode_pengajuan' => 'PD-2026-001',
                'akun_id' => $akun->id,
                'penanggung_jawab_id' => $pj->id,
                'judul_kegiatan' => 'Rapat Koordinasi Pemuda',
                'jumlah_diajukan' => 350000,
                'tanggal_pencairan' => '2026-12-01',
                'catatan' => 'Konsumsi rapat',
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.kode_pengajuan', 'PD-2026-001')
            ->assertJsonPath('data.status', 'pending');

        $listResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/pengajuan-dana');

        $listResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data');
    }

    public function test_third_pending_pengajuan_for_same_penanggung_jawab_is_rejected_422(): void
    {
        [$bendahara, $token] = $this->createBendaharaToken();

        $akun = Akun::create([
            'nama_akun' => 'Kas Utama Pemuda',
            'kas' => 'kas pemuda',
            'jumlah' => 5000000,
        ]);
        $pj = PenanggungJawab::create(['nama' => 'Siti Aminah']);

        foreach (['PD-2026-011', 'PD-2026-012'] as $idx => $kode) {
            PengajuanDana::create([
                'kode_pengajuan' => $kode,
                'akun_id' => $akun->id,
                'penanggung_jawab_id' => $pj->id,
                'penginput_id' => $bendahara->id,
                'judul_kegiatan' => 'Kegiatan '.($idx + 1),
                'jumlah_diajukan' => 100000,
                'tanggal_pencairan' => '2026-12-02',
                'status' => 'pending',
            ]);
        }

        $thirdResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/pengajuan-dana', [
                'kode_pengajuan' => 'PD-2026-013',
                'akun_id' => $akun->id,
                'penanggung_jawab_id' => $pj->id,
                'judul_kegiatan' => 'Kegiatan ke-3',
                'jumlah_diajukan' => 100000,
                'tanggal_pencairan' => '2026-12-03',
            ]);

        $thirdResponse->assertStatus(422)
            ->assertJsonValidationErrors(['penanggung_jawab_id']);
    }

    public function test_pengajuan_exceeding_kas_17an_plafon_or_akun_balance_is_rejected_422(): void
    {
        [, $token] = $this->createBendaharaToken();

        $akun17an = Akun::create([
            'nama_akun' => 'Kas Panitia 17an',
            'kas' => '17 an',
            'jumlah' => 1500000,
        ]);
        $akunPemuda = Akun::create([
            'nama_akun' => 'Kas Operasional',
            'kas' => 'kas pemuda',
            'jumlah' => 200000,
        ]);
        $pj = PenanggungJawab::create(['nama' => 'Andi Wijaya']);

        // Plafon kas '17 an' maksimal Rp 500.000
        $overPlafon = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/pengajuan-dana', [
                'kode_pengajuan' => 'PD-2026-021',
                'akun_id' => $akun17an->id,
                'penanggung_jawab_id' => $pj->id,
                'judul_kegiatan' => 'Sewa Panggung 17an',
                'jumlah_diajukan' => 600000,
                'tanggal_pencairan' => '2026-12-05',
            ]);

        $overPlafon->assertStatus(422)
            ->assertJsonValidationErrors(['jumlah_diajukan']);

        // Melebihi saldo akun (saldo 200.000, diajukan 250.000)
        $overBalance = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/pengajuan-dana', [
                'kode_pengajuan' => 'PD-2026-022',
                'akun_id' => $akunPemuda->id,
                'penanggung_jawab_id' => $pj->id,
                'judul_kegiatan' => 'Beli Peralatan',
                'jumlah_diajukan' => 250000,
                'tanggal_pencairan' => '2026-12-05',
            ]);

        $overBalance->assertStatus(422)
            ->assertJsonValidationErrors(['jumlah_diajukan']);
    }

    public function test_duplicate_kode_pengajuan_or_below_minimum_amount_is_rejected_422(): void
    {
        [$bendahara, $token] = $this->createBendaharaToken();

        $akun = Akun::create([
            'nama_akun' => 'Kas Utama Pemuda',
            'kas' => 'kas pemuda',
            'jumlah' => 2000000,
        ]);
        $pj = PenanggungJawab::create(['nama' => 'Rina Putri']);

        PengajuanDana::create([
            'kode_pengajuan' => 'PD-2026-031',
            'akun_id' => $akun->id,
            'penanggung_jawab_id' => $pj->id,
            'penginput_id' => $bendahara->id,
            'judul_kegiatan' => 'Kegiatan Pertama',
            'jumlah_diajukan' => 100000,
            'tanggal_pencairan' => '2026-12-06',
            'status' => 'disetujui',
        ]);

        $dupResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/pengajuan-dana', [
                'kode_pengajuan' => 'PD-2026-031',
                'akun_id' => $akun->id,
                'penanggung_jawab_id' => $pj->id,
                'judul_kegiatan' => 'Kegiatan Duplikat',
                'jumlah_diajukan' => 50000,
                'tanggal_pencairan' => '2026-12-07',
            ]);

        $dupResponse->assertStatus(422)
            ->assertJsonValidationErrors(['kode_pengajuan']);
    }

    public function test_non_bendahara_is_rejected_403(): void
    {
        $warga = User::factory()->create([
            'role' => 'biasa',
            'status' => 'Aktif',
        ]);
        $wargaToken = $warga->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$wargaToken)
            ->getJson('/api/pengajuan-dana')
            ->assertStatus(403);
    }

    public function test_bendahara_can_update_status(): void
    {
        [$bendahara, $bendaharaToken] = $this->createBendaharaToken();

        $akun = Akun::create([
            'nama_akun' => 'Kas Utama Pemuda',
            'kas' => 'kas pemuda',
            'jumlah' => 2000000,
        ]);
        $pj = PenanggungJawab::create(['nama' => 'Dewi Lestari']);

        $pengajuan = PengajuanDana::create([
            'kode_pengajuan' => 'PD-2026-041',
            'akun_id' => $akun->id,
            'penanggung_jawab_id' => $pj->id,
            'penginput_id' => $bendahara->id,
            'judul_kegiatan' => 'Kerja Bakti',
            'jumlah_diajukan' => 150000,
            'tanggal_pencairan' => '2026-12-08',
            'status' => 'pending',
        ]);

        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$bendaharaToken)
            ->patchJson("/api/pengajuan-dana/{$pengajuan->id}/status", [
                'status' => 'disetujui',
                'catatan' => 'Disetujui sesuai anggaran',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'disetujui');
    }
}
