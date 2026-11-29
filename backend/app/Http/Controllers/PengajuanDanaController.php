<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\PengajuanDana;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanDanaController extends Controller
{
    public function index(): JsonResponse
    {
        $items = PengajuanDana::with([
            'akun:id,nama_akun,kas,jumlah',
            'penanggungJawab:id,nama',
            'penginput:id,name',
        ])
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data pengajuan dana berhasil diambil',
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_pengajuan' => ['required', 'string', 'max:30', 'unique:pengajuan_dana,kode_pengajuan'],
            'akun_id' => ['required', 'integer', 'exists:akun,id'],
            'penanggung_jawab_id' => ['required', 'integer', 'exists:penanggung_jawab,id'],
            'judul_kegiatan' => ['required', 'string', 'max:120'],
            'jumlah_diajukan' => ['required', 'integer', 'min:10000'],
            'tanggal_pencairan' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        // AC-1: Maksimal 2 pengajuan berstatus pending per penanggung_jawab_id
        $pendingCount = PengajuanDana::where('penanggung_jawab_id', $validated['penanggung_jawab_id'])
            ->where('status', 'pending')
            ->count();

        if ($pendingCount >= 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kuota pengajuan pending untuk penanggung jawab ini sudah penuh',
                'errors' => [
                    'penanggung_jawab_id' => [
                        'Penanggung jawab ini masih memiliki 2 pengajuan dana berstatus pending (maksimal 2 pengajuan aktif).',
                    ],
                ],
            ], 422);
        }

        // AC-2: Plafon berdasarkan jenis kas ('17 an' <= 500.000, 'kas pemuda' <= 10.000.000) dan <= saldo akun
        $akun = Akun::findOrFail($validated['akun_id']);
        $jumlah = (int) $validated['jumlah_diajukan'];

        if ($akun->kas === '17 an' && $jumlah > 500000) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nominal melebihi plafon kas 17 an',
                'errors' => [
                    'jumlah_diajukan' => [
                        'Pengajuan dana pada akun kas 17 an tidak boleh melebihi plafon Rp 500.000 per pengajuan.',
                    ],
                ],
            ], 422);
        }

        if ($akun->kas === 'kas pemuda' && $jumlah > 10000000) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nominal melebihi plafon kas pemuda',
                'errors' => [
                    'jumlah_diajukan' => [
                        'Pengajuan dana pada akun kas pemuda tidak boleh melebihi plafon Rp 10.000.000 per pengajuan.',
                    ],
                ],
            ], 422);
        }

        if ($jumlah > (int) $akun->jumlah) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nominal melebihi saldo akun tersedia',
                'errors' => [
                    'jumlah_diajukan' => [
                        'Jumlah pengajuan dana melebihi saldo akun yang tersedia saat ini.',
                    ],
                ],
            ], 422);
        }

        $pengajuan = PengajuanDana::create([
            'kode_pengajuan' => $validated['kode_pengajuan'],
            'akun_id' => $validated['akun_id'],
            'penanggung_jawab_id' => $validated['penanggung_jawab_id'],
            'penginput_id' => $request->user()->id,
            'judul_kegiatan' => $validated['judul_kegiatan'],
            'jumlah_diajukan' => $jumlah,
            'tanggal_pencairan' => $validated['tanggal_pencairan'],
            'status' => 'pending',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        $pengajuan->load(['akun:id,nama_akun,kas,jumlah', 'penanggungJawab:id,nama', 'penginput:id,name']);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengajuan dana berhasil dibuat',
            'data' => $pengajuan,
        ], 201);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
            'catatan' => ['nullable', 'string'],
        ]);

        $pengajuan = PengajuanDana::findOrFail($id);
        $pengajuan->update([
            'status' => $validated['status'],
            'catatan' => $validated['catatan'] ?? $pengajuan->catatan,
        ]);

        $pengajuan->load(['akun:id,nama_akun,kas,jumlah', 'penanggungJawab:id,nama', 'penginput:id,name']);

        return response()->json([
            'status' => 'success',
            'message' => 'Status pengajuan dana berhasil diperbarui',
            'data' => $pengajuan,
        ]);
    }
}
