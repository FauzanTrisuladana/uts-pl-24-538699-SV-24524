<script setup lang="ts">
import { ref, onMounted } from 'vue'
import AppLayout from '@/components/layout/AppLayout.vue'
import pengajuanDanaService from '@/services/pengajuanDanaService'
import akunService from '@/services/akunService'
import penanggungJawabService from '@/services/penanggungJawabService'
import type { Akun, PenanggungJawab, PengajuanDana } from '@/types'
import { Plus, Loader2, X, CheckCircle, XCircle, AlertCircle, FileText } from 'lucide-vue-next'

const items = ref<PengajuanDana[]>([])
const akunList = ref<Akun[]>([])
const pjList = ref<PenanggungJawab[]>([])
const isLoading = ref(false)

const isModalOpen = ref(false)
const isSubmitting = ref(false)
const formError = ref('')

const form = ref({
  kode_pengajuan: '',
  akun_id: 0,
  penanggung_jawab_id: 0,
  judul_kegiatan: '',
  jumlah_diajukan: 100000,
  tanggal_pencairan: new Date().toISOString().slice(0, 10),
  catatan: '',
})

function formatRupiah(amount: number): string {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(amount)
}

function statusBadgeClass(status: string): string {
  if (status === 'disetujui') return 'bg-emerald-100 text-emerald-700 border-emerald-200'
  if (status === 'ditolak') return 'bg-red-100 text-red-700 border-red-200'
  return 'bg-amber-100 text-amber-700 border-amber-200'
}

async function fetchData() {
  isLoading.value = true
  try {
    const [listRes, akunRes, pjRes] = await Promise.allSettled([
      pengajuanDanaService.list(),
      akunService.list({ kas: ['17 an', 'kas pemuda'], page: 1, per_page: 100 }),
      penanggungJawabService.dropdown(),
    ])
    if (listRes.status === 'fulfilled') {
      items.value = listRes.value.data || []
    }
    if (akunRes.status === 'fulfilled') {
      akunList.value = akunRes.value.data || []
    }
    if (pjRes.status === 'fulfilled') {
      pjList.value = pjRes.value.data || []
    }
  } catch (err) {
    console.error('Gagal memuat data pengajuan dana:', err)
  } finally {
    isLoading.value = false
  }
}

function openCreateModal() {
  formError.value = ''
  form.value = {
    kode_pengajuan: `PD-2026-${String(items.value.length + 1).padStart(3, '0')}`,
    akun_id: akunList.value[0]?.id || 0,
    penanggung_jawab_id: pjList.value[0]?.id || 0,
    judul_kegiatan: '',
    jumlah_diajukan: 100000,
    tanggal_pencairan: new Date().toISOString().slice(0, 10),
    catatan: '',
  }
  isModalOpen.value = true
}

async function handleCreate() {
  formError.value = ''
  isSubmitting.value = true
  try {
    await pengajuanDanaService.create({
      kode_pengajuan: form.value.kode_pengajuan,
      akun_id: Number(form.value.akun_id),
      penanggung_jawab_id: Number(form.value.penanggung_jawab_id),
      judul_kegiatan: form.value.judul_kegiatan,
      jumlah_diajukan: Number(form.value.jumlah_diajukan),
      tanggal_pencairan: form.value.tanggal_pencairan,
      catatan: form.value.catatan || undefined,
    })
    isModalOpen.value = false
    await fetchData()
  } catch (err: any) {
    const errData = err?.response?.data
    if (errData?.errors) {
      const firstKey = Object.keys(errData.errors)[0]
      formError.value = (firstKey ? errData.errors[firstKey]?.[0] : undefined) || errData.message || 'Validasi gagal (422)'
    } else {
      formError.value = errData?.message || 'Gagal menyimpan pengajuan dana'
    }
  } finally {
    isSubmitting.value = false
  }
}

async function handleUpdateStatus(id: number, status: 'disetujui' | 'ditolak') {
  try {
    await pengajuanDanaService.updateStatus(id, { status })
    await fetchData()
  } catch (err) {
    console.error('Gagal memperbarui status:', err)
  }
}

onMounted(fetchData)
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
            <FileText class="w-6 h-6 text-blue-600" />
            Pengajuan Dana Kegiatan
          </h1>
          <p class="text-sm text-slate-500 mt-1">
            Maksimal 2 pengajuan pending per Penanggung Jawab · Plafon kas 17 an Rp 500.000.
          </p>
        </div>
        <button
          @click="openCreateModal"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition-colors"
        >
          <Plus class="w-4 h-4" />
          Ajukan Dana Baru
        </button>
      </div>

      <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div v-if="isLoading" class="p-8 flex items-center justify-center text-slate-500 gap-2">
          <Loader2 class="w-5 h-5 animate-spin" />
          <span>Memuat data pengajuan dana...</span>
        </div>

        <div v-else-if="items.length === 0" class="p-8 text-center text-slate-500 text-sm">
          Belum ada data pengajuan dana kegiatan.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-sm">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Kegiatan</th>
                <th class="px-4 py-3">Akun Kas</th>
                <th class="px-4 py-3">Penanggung Jawab</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
                <th class="px-4 py-3">Tgl Pencairan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50/70">
                <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-700">{{ item.kode_pengajuan }}</td>
                <td class="px-4 py-3 font-medium text-slate-900">{{ item.judul_kegiatan }}</td>
                <td class="px-4 py-3 text-slate-600">
                  {{ item.akun?.nama_akun }}
                  <span class="text-xs text-slate-400">({{ item.akun?.kas }})</span>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ item.penanggung_jawab?.nama }}</td>
                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ formatRupiah(item.jumlah_diajukan) }}</td>
                <td class="px-4 py-3 text-slate-600">{{ item.tanggal_pencairan }}</td>
                <td class="px-4 py-3">
                  <span :class="['px-2.5 py-1 rounded-full text-xs font-semibold border capitalize', statusBadgeClass(item.status)]">
                    {{ item.status }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right space-x-2">
                  <template v-if="item.status === 'pending'">
                    <button
                      @click="handleUpdateStatus(item.id, 'disetujui')"
                      class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-md border border-emerald-200"
                    >
                      <CheckCircle class="w-3.5 h-3.5" /> Setujui
                    </button>
                    <button
                      @click="handleUpdateStatus(item.id, 'ditolak')"
                      class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-red-700 bg-red-50 hover:bg-red-100 rounded-md border border-red-200"
                    >
                      <XCircle class="w-3.5 h-3.5" /> Tolak
                    </button>
                  </template>
                  <span v-else class="text-xs text-slate-400">Selesai</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Create -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h2 class="text-lg font-bold text-slate-900">Ajukan Dana Kegiatan Baru</h2>
          <button @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div v-if="formError" class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-start gap-2">
          <AlertCircle class="w-4 h-4 mt-0.5 shrink-0" />
          <span>{{ formError }}</span>
        </div>

        <form @submit.prevent="handleCreate" class="space-y-3 text-sm">
          <div>
            <label class="block font-medium text-slate-700 mb-1">Kode Pengajuan</label>
            <input v-model="form.kode_pengajuan" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2" />
          </div>
          <div>
            <label class="block font-medium text-slate-700 mb-1">Judul Kegiatan</label>
            <input v-model="form.judul_kegiatan" type="text" required placeholder="Contoh: Lomba Kemerdekaan" class="w-full rounded-lg border border-slate-300 px-3 py-2" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-medium text-slate-700 mb-1">Akun Kas</label>
              <select v-model="form.akun_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option v-for="a in akunList" :key="a.id" :value="a.id">{{ a.nama_akun }} ({{ a.kas }} — {{ formatRupiah(Number(a.jumlah || 0)) }})</option>
              </select>
            </div>
            <div>
              <label class="block font-medium text-slate-700 mb-1">Penanggung Jawab</label>
              <select v-model="form.penanggung_jawab_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option v-for="p in pjList" :key="p.id" :value="p.id">{{ p.nama }}</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-medium text-slate-700 mb-1">Jumlah Diajukan (Rp)</label>
              <input v-model.number="form.jumlah_diajukan" type="number" min="10000" required class="w-full rounded-lg border border-slate-300 px-3 py-2" />
            </div>
            <div>
              <label class="block font-medium text-slate-700 mb-1">Tanggal Pencairan</label>
              <input v-model="form.tanggal_pencairan" type="date" required class="w-full rounded-lg border border-slate-300 px-3 py-2" />
            </div>
          </div>
          <div>
            <label class="block font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
            <textarea v-model="form.catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2" />
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="isModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700">Batal</button>
            <button type="submit" :disabled="isSubmitting" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold disabled:opacity-50">
              {{ isSubmitting ? 'Menyimpan...' : 'Simpan Pengajuan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>
