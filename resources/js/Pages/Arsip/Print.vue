<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import { Head, Link } from '@inertiajs/vue3';
import { institution } from '@/config/institution';
import { computed, ref } from 'vue';

const props = defineProps({
    arsip: {
        type: Object,
        required: true,
    },
});

const arsip = computed(() => props.arsip);

// QR baru membuka URL detail arsip; pemindai tetap mendukung QR lama berisi kode.
const qrImage = computed(() => arsip.value.qr_code_url || null);

const qrImageError = ref(false);

const qrExt = computed(() => (arsip.value.qr_code_path ? arsip.value.qr_code_path.split('.').pop().toLowerCase() : 'png'));

const jenisLabel = computed(() => {
    const map = {
        surat_tanah: 'Surat Tanah',
        ahli_waris: 'Surat Ahli Waris',
    };
    return map[arsip.value.jenis_dokumen] ?? 'Dokumen Khusus';
});

const statusPengecekanLabel = computed(() => {
    const map = {
        belum_dicek: 'Belum Dicek',
        dalam_pengecekan: 'Dalam Pengecekan',
        terverifikasi: 'Terverifikasi',
        perlu_perbaikan: 'Perlu Perbaikan',
    };
    return map[arsip.value.status_pengecekan ?? 'belum_dicek'] ?? 'Belum Dicek';
});

// Ringkasan verifikasi terakhir: baris riwayat yang paling baru
// (riwayat dimuat dengan orderByDesc di controller, jadi index 0 = terbaru).
const verifikasiTerakhir = computed(() => arsip.value.riwayat_pengecekan?.[0] ?? null);

const tanggalSekarang = computed(() => {
    const d = new Date();
    const bulan = [
        'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember',
    ];
    return `${d.getDate()} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
});

const formatTanggal = (value) => {
    if (!value) return '-';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return value;
    const bulan = [
        'Jan','Feb','Mar','Apr','Mei','Jun',
        'Jul','Agu','Sep','Okt','Nov','Des',
    ];
    return `${d.getDate()} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
};

const lokasiPenyimpanan = computed(() => {
    const rak = rakDisplay.value || '';
    const boksParts = [];
    if (arsip.value.boks?.kode_boks) boksParts.push(arsip.value.boks.kode_boks);
    if (arsip.value.boks?.nomor_baris) boksParts.push(`Baris ${arsip.value.boks.nomor_baris}`);
    if (arsip.value.boks?.nomor_boks) boksParts.push(`Boks ${arsip.value.boks.nomor_boks}`);
    const boks = boksParts.length ? boksParts.join(' / ') : '';
    return { rak, boks };
});

const loadQrImage = (src) =>
    new Promise((resolve, reject) => {
        const img = new Image();
        const timeout = setTimeout(() => {
            img.onload = null;
            img.onerror = null;
            reject(new Error('Waktu tunggu pemuatan QR code habis.'));
        }, 15000);
        img.onload = () => {
            clearTimeout(timeout);
            img.naturalWidth > 0 ? resolve() : reject(new Error('QR code tidak valid.'));
        };
        img.onerror = () => {
            clearTimeout(timeout);
            reject(new Error('QR code gagal dimuat.'));
        };
        img.src = src;
    });

const doPrint = async () => {
    if (!qrImage.value) {
        qrImageError.value = true;
        return;
    }

    try {
        await loadQrImage(qrImage.value);
        qrImageError.value = false;
        window.print();
    } catch (error) {
        console.error(error);
        qrImageError.value = true;
        alert('QR code gagal dimuat. Lembar arsip tidak dicetak.');
    }
};

const dash = (val) => val || '-';

// Kapitalisasi tiap kata ("masuk / segera" -> "Masuk / Segera").
const capitalizeWords = (val) => {
    if (!val) return '';
    return String(val)
        .split(' ')
        .map((kata) => (kata ? kata[0].toUpperCase() + kata.slice(1) : kata))
        .join(' ');
};

// Jenis Surat / Sifat dengan huruf kapital di setiap kata + pemisah jelas.
const jenisSifatDisplay = computed(() => {
    const jenis = capitalizeWords(arsip.value.jenis_surat);
    const sifat = capitalizeWords(arsip.value.sifat_surat);
    const bagian = [jenis, sifat].filter(Boolean);
    return bagian.length ? bagian.join(' / ') : '';
});

// Pemisah jelas antara kode rak dan nama rak.
const rakDisplay = computed(() => {
    const rak = arsip.value.rak;
    if (!rak) return '';
    if (rak.kode_rak && rak.nama_rak) return `${rak.kode_rak} - ${rak.nama_rak}`;
    return rak.kode_rak || rak.nama_rak || '';
});
</script>

<template>
    <Head :title="`Cetak Lembar Arsip ${arsip.kode_arsip}`" />

    <AppLayout>
        <!-- Toolbar layar: lebar container sejajar lembar kertas (max-w-[210mm] mx-auto), print:hidden -->
        <div class="mb-6 max-w-[210mm] mx-auto flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between print:hidden">
            <!-- Judul + subjudul rata kiri, sejajar tepi kiri lembar -->
            <div class="min-w-0">
                <h1 class="text-lg font-bold text-slate-900">
                    Cetak Lembar Arsip: {{ arsip.kode_arsip }}
                </h1>
                <p class="text-sm text-slate-500">
                    Halaman ini dirancang untuk dicetak. Gunakan tombol di samping.
                </p>
            </div>
            <!-- Grup tombol kanan atas: Kembali lalu Cetak Sekarang -->
            <div class="flex items-center gap-3 shrink-0">
                <Link
                    :href="route('arsip.show', arsip.kode_arsip)"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                >
                    <AppIcon name="arrow-left" :size="16" :stroke-width="1.8" decorative />
                    Kembali
                </Link>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-navy px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#122a4a]"
                    @click="doPrint"
                >
                    <AppIcon name="printer" :size="16" :stroke-width="1.8" decorative />
                    Cetak Sekarang
                </button>
            </div>
        </div>

        <!-- Lembar Arsip -->
        <div
            id="lembar-arsip"
            class="w-full max-w-[210mm] mx-auto bg-white border border-slate-300 print:border-slate-400 print:shadow-none print:max-w-none print:w-full rounded-2xl shadow-lg overflow-hidden box-border"
        >
            <!-- Kop Surat -->
            <div class="border-b-2 border-slate-800 bg-white">
                <div class="flex items-start gap-4 px-6 py-3">
                    <img
                        :src="institution.logoPath"
                        alt="Logo Kelurahan"
                        class="w-12 h-12 shrink-0 object-contain"
                    />
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            {{ institution.city }}
                        </p>
                        <p class="text-sm font-bold text-slate-900 leading-tight">
                            KELURAHAN GROGOL SELATAN
                        </p>
                        <p class="text-[11px] text-slate-600">
                            Tata Usaha &amp; Kearsipan - Arsip Dokumen
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-medium text-slate-700">{{ tanggalSekarang }}</p>
                    </div>
                </div>
                <!-- Judul + status (teks) + QR -->
                <div class="border-t border-slate-300 bg-slate-50 px-6 py-2.5">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-baseline gap-3 min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-900 whitespace-nowrap">
                                LEMBAR ARSIP DOKUMEN PERTANAHAN / AHLI WARIS
                            </p>
                            <p class="text-xs text-slate-600 whitespace-nowrap">{{ statusPengecekanLabel }}</p>
                        </div>
                        <div
                            v-if="qrImage && !qrImageError"
                            class="flex flex-col items-center gap-0.5 shrink-0"
                        >
                            <img
                                :src="qrImage"
                                alt="QR Kode Arsip"
                                class="w-[52px] h-[52px]"
                                @error="qrImageError = true"
                            />
                            <p class="text-[9px] text-slate-500 leading-none">{{ arsip.kode_arsip }}</p>
                        </div>
                        <p v-else class="text-xs font-medium text-rose-700">
                            QR code tidak tersedia.
                        </p>
                    </div>
                </div>
            </div>

            <!-- IDENTITAS & PENYIMPANAN DOKUMEN -->
            <div class="border-b border-slate-300 px-6 py-2.5">
                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Identitas &amp; Penyimpanan Dokumen
                </h3>
                <div class="flex flex-col gap-1.5 text-xs">
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Kode Arsip</span>
                        <span class="font-semibold text-slate-900">{{ arsip.kode_arsip }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Klasifikasi Dokumen</span>
                        <span class="font-semibold text-slate-900">{{ jenisLabel }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Nomor Surat</span>
                        <span class="font-semibold text-slate-800">{{ dash(arsip.nomor_surat) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Tanggal Surat</span>
                        <span class="font-semibold text-slate-800">{{ dash(formatTanggal(arsip.tanggal_surat)) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Perihal</span>
                        <span class="font-semibold text-slate-800">{{ dash(arsip.perihal) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Jenis Surat / Sifat</span>
                        <span class="font-semibold text-slate-800">{{ dash(jenisSifatDisplay) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Seksi Penanggung Jawab</span>
                        <span class="font-semibold text-slate-800">{{ dash(arsip.seksi?.nama_seksi) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Asal / Tujuan Instansi</span>
                        <span class="font-semibold text-slate-800">
                            {{ dash(arsip.asal_instansi || arsip.tujuan_instansi) }}
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Rak Penyimpanan</span>
                        <span class="font-semibold text-slate-800">{{ lokasiPenyimpanan.rak || '-' }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Boks Penyimpanan</span>
                        <span class="font-semibold text-slate-800">{{ lokasiPenyimpanan.boks || '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- DATA PROFILING / BIOGRAFI PEMILIK -->
            <div class="border-b border-slate-300 px-6 py-2.5">
                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Data Profiling / Biografi Pemilik
                </h3>
                <div class="flex flex-col gap-1.5 text-xs">
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Nama Pemilik / Pewaris</span>
                        <span class="font-semibold text-slate-900">{{ dash(arsip.nama_pemilik) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">NIK Pemilik / Pewaris</span>
                        <span class="font-semibold text-slate-900">{{ dash(arsip.nik_pemilik) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Nomor Alas Hak / Surat</span>
                        <span class="font-semibold text-slate-900">{{ dash(arsip.nomor_alas_hak) }}</span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Alamat / Lokasi Objek</span>
                        <span class="font-semibold text-slate-900">{{ dash(arsip.alamat_objek) }}</span>
                    </div>
                    <div v-if="arsip.keterangan_profiling" class="flex items-baseline gap-2">
                        <span class="w-48 shrink-0 text-slate-500">Keterangan Tambahan</span>
                        <span class="font-semibold text-slate-900">{{ arsip.keterangan_profiling }}</span>
                    </div>
                </div>
            </div>

            <!-- STATUS VERIFIKASI BERKAS -->
            <div class="border-b border-slate-300 px-6 py-2.5">
                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Status Verifikasi Berkas
                </h3>
                <div v-if="verifikasiTerakhir" class="flex items-baseline gap-2 text-sm">
                    <span class="text-slate-500">Pemeriksa terakhir</span>
                    <span class="font-semibold text-slate-900">{{ dash(verifikasiTerakhir.user?.name) }}</span>
                    <template v-if="verifikasiTerakhir.catatan">
                        <span class="text-slate-400">·</span>
                        <span class="text-slate-700">{{ verifikasiTerakhir.catatan }}</span>
                    </template>
                </div>
                <p v-else class="text-sm text-slate-500">
                    Belum ada riwayat pengecekan untuk dokumen ini.
                </p>
            </div>

            <!-- PENGESAHAN -->
            <div class="px-6 py-3">
                <div class="grid grid-cols-3 gap-6">
                    <div class="flex flex-col items-center text-center">
                        <p class="text-[11px] font-semibold text-slate-700">Mengetahui</p>
                        <p class="text-[10px] text-slate-500">Lurah Grogol Selatan</p>
                        <div class="mt-2 h-16 w-full flex items-end justify-center">
                            <p class="text-[10px] italic text-slate-400">(...................................)</p>
                        </div>
                        <p class="mt-1 text-[11px] font-medium text-slate-800">Lurah Grogol Selatan</p>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <p class="text-[11px] font-semibold text-slate-700">Menyetujui</p>
                        <p class="text-[10px] text-slate-500">Kepala Seksi Pemerintahan</p>
                        <div class="mt-2 h-16 w-full flex items-end justify-center">
                            <p class="text-[10px] italic text-slate-400">(...................................)</p>
                        </div>
                        <p class="mt-1 text-[11px] font-medium text-slate-800">
                            {{ dash(arsip.seksi?.nama_seksi) }}
                        </p>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <p class="text-[11px] font-semibold text-slate-700">Disusun oleh</p>
                        <p class="text-[10px] text-slate-500">Petugas Arsip</p>
                        <div class="mt-2 h-16 w-full flex items-end justify-center">
                            <p class="text-[10px] italic text-slate-400">(...................................)</p>
                        </div>
                        <p class="mt-1 text-[11px] font-medium text-slate-800">
                            {{ dash(arsip.pencatat ? arsip.pencatat.name : 'Petugas Arsip') }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="border-t border-slate-300 px-6 py-2 text-center">
                <p class="text-[10px] text-slate-500">
                    {{ institution.identityLine }} - Cetak Lembar Arsip - Dibuat oleh {{ institution.systemName }} -
                    {{ tanggalSekarang }}
                </p>
            </div>
        </div>
    </AppLayout>
</template>

