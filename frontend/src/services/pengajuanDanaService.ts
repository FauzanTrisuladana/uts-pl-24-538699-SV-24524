import api from './api'
import type { ApiResponse, PengajuanDana } from '@/types'

export interface CreatePengajuanDanaPayload {
  kode_pengajuan: string
  akun_id: number
  penanggung_jawab_id: number
  judul_kegiatan: string
  jumlah_diajukan: number
  tanggal_pencairan: string
  catatan?: string
}

export interface UpdatePengajuanStatusPayload {
  status: 'disetujui' | 'ditolak'
  catatan?: string
}

export const pengajuanDanaService = {
  async list(): Promise<ApiResponse<PengajuanDana[]>> {
    const response = await api.get<ApiResponse<PengajuanDana[]>>('/pengajuan-dana')
    return response.data
  },

  async create(payload: CreatePengajuanDanaPayload): Promise<ApiResponse<PengajuanDana>> {
    const response = await api.post<ApiResponse<PengajuanDana>>('/pengajuan-dana', payload)
    return response.data
  },

  async updateStatus(id: number, payload: UpdatePengajuanStatusPayload): Promise<ApiResponse<PengajuanDana>> {
    const response = await api.patch<ApiResponse<PengajuanDana>>(`/pengajuan-dana/${id}/status`, payload)
    return response.data
  },
}

export default pengajuanDanaService
