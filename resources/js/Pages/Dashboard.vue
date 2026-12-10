<script setup>
import AppSelect from '@/Components/AppSelect.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useStafOnline } from '@/composables/useStafOnline';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_dokumen: 0,
            dokumen_tersedia: 0,
            dokumen_hilang: 0,
            total_user: 0,
            total_boks: 0,
            total_rak: 0,
            per_seksi: [],
            scope: '',
        }),

    },
    recentDocuments: {
        type: Array,
        default: () => [],
    },
    recentActivities: {
        type: Array,
        default: () => [],
    },
    trends: { type: Array, default: () => [] },
    notifications: { type: Object, default: () => ({}) },
    adminOverview: { type: Object, default: null },
    trendGranularity: { type: String, default: 'month' },
    trendPeriod: { type: Number, default: 6 },
    dataHealth: {
        type: Object,
        default: () => ({
            tanpa_lokasi: 0,
            tanpa_file: 0,
            metadata_kosong: 0,
        }),
    },
    retensi: {
        type: Object,
        default: () => ({ kedaluwarsa: 0, akan_kedaluwarsa: 0 }),
    },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
// Label role: admin = "Admin", staff = nama seksi yang dikelolanya.
const roleLabel = computed(() => {
    if (isAdmin.value) return 'Admin';
    const u = page.props.userSeksi;
    return u?.nama_seksi ?? 'Staf';
});

/* ============ Panel staf online (admin-only, live via polling) ============ */
// AppLayout juga memanggil useStafOnline(), satu interval, tidak double.
const { active: staffOnline, count: staffOnlineCount } = useStafOnline();
const timeAgo = (value) => {
    if (!value) return '';
    const s = Math.floor((Date.now() - new Date(value).getTime()) / 1000);
    if (s < 60) return 'baru saja';
    const m = Math.floor(s / 60);
    if (m < 60) return `${m} mnt lalu`;
    const h = Math.floor(m / 60);
    if (h < 24) return `${h} jam lalu`;
    return `${Math.floor(h / 24)} hari lalu`;
};

const TREND_OPTIONS = {
    day:  { label: 'Hari',  values: [3, 7, 14] },
    month: { label: 'Bulan', values: [3, 6, 12] },
    year: { label: 'Tahun', values: [2, 3, 5] },
};
const trendUnit = ref(props.trendGranularity);
const trendCount = ref(props.trendPeriod);

const changeTrendUnit = (unit) => {
    trendUnit.value = unit;
    const opts = TREND_OPTIONS[unit];
    if (!opts.values.includes(trendCount.value)) {
        trendCount.value = opts.values[1];
    }
    navigateTrend();
};
const changeTrendPeriod = (count) => {
    trendCount.value = Number(count);
    navigateTrend();
};
const navigateTrend = () => {
    router.get(
        route('dashboard'),
        { trend_granularity: trendUnit.value, trend_period: trendCount.value },
        { preserveState: true, replace: true }
    );
};

/* ============ Skeleton loading ============ */
// Skeleton dipicu oleh AppLayout (state global isLoading, 1000ms).
// Dashboard hanya menyediakan slot #skeleton untuk konten presisi layout.

/* ============ KPI cards ============ */
const kpiCards = computed(() => [
    {
        label: 'Total Dokumen',
        value: props.stats.total_dokumen,
        tone: 'border-brand-blue/20 bg-brand-blue/5 text-brand-blue',
        iconName: 'arsip',
    },
    {
        label: 'Tersedia',
        value: props.stats.dokumen_tersedia,
        tone: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        iconName: 'tersedia',
    },
    {
        label: 'Hilang',
        value: props.stats.dokumen_hilang,
        tone: 'border-rose-200 bg-rose-50 text-rose-700',
        iconName: 'hilang',
    },
]);

/* ============ Alerts panel (right col) ============ */
const alerts = computed(() => {
    const items = [];
    const tanpaLokasi = props.notifications.tanpa_lokasi || 0;
    const metadata = props.dataHealth.metadata_kosong || 0;
    const tanpaFile = props.dataHealth.tanpa_file || 0;
    const retKedaluwarsa = props.retensi?.kedaluwarsa || 0;
    const retAkanKedaluwarsa = props.retensi?.akan_kedaluwarsa || 0;

    if (retKedaluwarsa > 0) {
        items.push({
            key: 'retensi_kedaluwarsa',
            label: 'Retensi Kedaluwarsa',
            value: retKedaluwarsa,
            hint: 'Dokumen telah melewati masa retensi, pertimbangkan tindakan',
            tone: 'border-rose-200 bg-rose-50 text-rose-800',
            valueTone: 'text-rose-700',
            link: route('arsip.index', { status_retensi: 'kedaluwarsa' }),
        });
    }

    if (retAkanKedaluwarsa > 0) {
        items.push({
            key: 'retensi_akan_kedaluwarsa',
            label: 'Retensi Akan Berakhir',
            value: retAkanKedaluwarsa,
            hint: 'Akan kedaluwarsa dalam 30 hari ke depan',
            tone: 'border-amber-200 bg-amber-50 text-amber-800',
            valueTone: 'text-amber-700',
            link: route('arsip.index', { status_retensi: 'akan_kedaluwarsa' }),
        });
    }

    if (tanpaLokasi > 0) {
        items.push({
            key: 'tanpa_lokasi',
            label: 'Tanpa Lokasi',
            value: tanpaLokasi,
            hint: 'Dokumen belum ditempatkan di rak',
            tone: 'border-amber-200 bg-amber-50 text-amber-800',
            valueTone: 'text-amber-700',
        });
    }

    if (metadata > 0) {
        items.push({
            key: 'metadata_kosong',
            label: 'Metadata Kosong',
            value: metadata,
            hint: 'Nomor, tanggal, perihal, atau seksi belum terisi',
            tone: 'border-amber-200 bg-amber-50 text-amber-800',
            valueTone: 'text-amber-700',
        });
    }

    if (tanpaFile > 0) {
        items.push({
            key: 'tanpa_file',
            label: 'Tanpa File Digital',
            value: tanpaFile,
            hint: 'Berkas fisik belum dipindai atau diunggah',
            tone: 'border-slate-200 bg-slate-50 text-slate-700',
            valueTone: 'text-slate-700',
        });
    }

    return items;
});

/* ============ Capacity boks panel (right col) ============ */
const boksItems = computed(() => {
    if (!isAdmin.value || !props.adminOverview?.boks_perhatian) return [];
    return props.adminOverview.boks_perhatian.slice(0, 5);
});

const boksBarTone = (pct) => {
    if (pct >= 100) return 'bg-rose-500';
    return 'bg-amber-500';
};

const boksStatusLabel = (pct) => {
    if (pct >= 100) return 'Penuh';
    return 'Hampir penuh';
};

/* ============ Charts ============ */
const maxTrend = computed(() =>
    Math.max(1, ...props.trends.flatMap((item) => [item.tersedia || 0, item.hilang || 0]))
);

const trendBarHeight = (value) => {
    const count = Number(value) || 0;
    if (count <= 0) return 0;
    return (count / maxTrend.value) * 100;
};

const trendPointTitle = (item) =>
    `${item.label}: Tersedia ${item.tersedia || 0}, Hilang ${item.hilang || 0}`;

const trendChartMinWidth = computed(() =>
    `${Math.max(props.trends.length * 48, 240)}px`
);

const SECT_COLORS = ['#2E6BE6', '#F59E0B', '#10B981', '#8B5CF6', '#F43F5E', '#0891B2'];

const perSeksi = computed(() => {
    const arr = Array.isArray(props.stats.per_seksi) ? props.stats.per_seksi : [];
    const total = arr.reduce((sum, s) => sum + Number(s.jumlah_arsip || 0), 0);
    const data = arr
        .map((s, i) => ({
            id: s.id,
            nama: s.nama_seksi,
            jumlah: Number(s.jumlah_arsip || 0),
            warna: SECT_COLORS[i % SECT_COLORS.length],
            user: s.jumlah_user || 0,
            pct: total > 0 ? Math.round((Number(s.jumlah_arsip || 0) / total) * 100) : 0,
        }))
        .sort((a, b) => b.jumlah - a.jumlah);
    return { list: arr, total, data };
});

/* ============ Admin shortcuts ============ */
const adminShortcuts = computed(() => [
    {
        key: 'backup',
        label: 'Backup & Restore',
        description: 'Ekspor atau pulihkan data arsip',
        href: route('backup.index'),
        tone: 'border-slate-100 bg-white text-slate-800',
    },
    {
        key: 'activity',
        label: 'Log Aktivitas',
        description: 'Pantau jejak aktivitas pengguna',
        href: route('activity.index'),
        tone: 'border-slate-100 bg-white text-slate-800',
    },
    {
        key: 'report-sections',
        label: 'Export Rekap Seksi',
        description: 'Excel ringkasan arsip per seksi',
        href: route('reports.sections'),
        external: true,
        tone: 'border-slate-100 bg-white text-slate-800',
    },
    {
        key: 'report-users',
        label: 'Export User',
        description: 'Excel daftar pengguna sistem',
        href: route('reports.users'),
        external: true,
        tone: 'border-slate-100 bg-white text-slate-800',
    },
    {
        key: 'report-racks',
        label: 'Export Rak',
        description: 'Excel kapasitas & isi rak',
        href: route('reports.racks'),
        external: true,
        tone: 'border-slate-100 bg-white text-slate-800',
    },
    {
        key: 'report-activity',
        label: 'Export Aktivitas',
        description: 'Excel log aktivitas sistem',
        href: route('reports.activity'),
        external: true,
        tone: 'border-slate-100 bg-white text-slate-800',
    },
]);

/* ============ Helpers ============ */
const formatDate = (value) =>
    value
        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value))
        : '-';

const statusBadge = (status) => {
    const map = {
        tersedia: {
            label: 'Tersimpan',
            class: 'bg-emerald-50 text-emerald-800 ring-emerald-300',
            dot: 'bg-emerald-500',
        },
        hilang: {
            label: 'Hilang',
            class: 'bg-rose-50 text-rose-800 ring-rose-300',
            dot: 'bg-rose-500',
        },
    };
    return map[status] || map.tersedia;
};

</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-brand-navy sm:text-2xl">Dashboard</h1>
                    <p class="mt-1 text-sm text-slate-500">Command center operasional pengarsipan.</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-2 sm:flex-row sm:items-center sm:gap-3">
                    <Link
                        :href="route('arsip.index')"
                        class="inline-flex shrink rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
                    >
                        Buka Arsip
                    </Link>
                    <span
                        class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider text-white"
                        :class="isAdmin ? 'bg-brand-navy' : 'bg-brand-blue'"
                    >
                        {{ roleLabel }}
                    </span>
                </div>
            </div>
        </template>

        <template #skeleton-header>
            <div class="flex items-center justify-between gap-4">
                <div class="h-8 w-48 rounded-2xl bg-slate-200" />
                <div class="flex items-center gap-3">
                    <div class="h-9 w-32 rounded-2xl bg-slate-200" />
                    <div class="h-5 w-16 rounded-full bg-slate-200" />
                </div>
            </div>
        </template>

        <template #skeleton>
        <div role="status" aria-live="polite" class="grid motion-safe:animate-pulse grid-cols-1 gap-5 lg:grid-cols-12">
            <span class="sr-only">Memuat dashboard…</span>
            <!-- Kolom kiri skeleton -->
            <div class="space-y-5 lg:col-span-8">
                <!-- Baris 1: KPI 3 kolom -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div v-for="i in 3" :key="'kpi-' + i" class="h-24 rounded-2xl bg-slate-200" />
                </div>
                <!-- Baris 2: Grafik batang + list per-seksi -->
                <div class="space-y-5">
                    <div class="rounded-2xl bg-slate-200 p-5">
                        <div class="h-4 w-40 rounded bg-slate-100" />
                        <div class="mt-4 flex h-48 items-end justify-between gap-2">
                            <div v-for="i in 8" :key="'bat-' + i" class="w-3 rounded-t bg-slate-100" :style="{ height: (30 + (i % 5) * 12) + '%' }" />
                        </div>
                    </div>
                    <div class="rounded-2xl bg-slate-200 p-5">
                        <div class="h-4 w-40 rounded bg-slate-100" />
                        <div class="mt-4 space-y-3">
                            <div v-for="i in 5" :key="'list-' + i" class="h-3 rounded bg-slate-100" />
                        </div>
                    </div>
                </div>
                <!-- Baris 3: Tabel operasional -->
                <div class="rounded-2xl bg-slate-200 p-5">
                    <div class="flex items-center justify-between">
                        <div class="h-4 w-32 rounded bg-slate-100" />
                        <div class="h-4 w-24 rounded bg-slate-100" />
                    </div>
                    <div class="mt-4 space-y-3">
                        <div v-for="i in 4" :key="'row-' + i" class="h-3 rounded bg-slate-100" />
                    </div>
                </div>
            </div>
            <!-- Kolom kanan skeleton -->
            <div class="space-y-5 lg:col-span-4">
                <!-- Perlu Diperhatikan -->
                <div class="rounded-2xl bg-slate-200 p-4">
                    <div class="h-4 w-32 rounded bg-slate-100" />
                    <div class="mt-4 space-y-3">
                        <div v-for="i in 3" :key="'notif-' + i" class="h-3 rounded bg-slate-100" />
                    </div>
                </div>
                <!-- Kapasitas Boks -->
                <div class="rounded-2xl bg-slate-200 p-4">
                    <div class="h-4 w-32 rounded bg-slate-100" />
                    <div class="mt-4 space-y-3">
                        <div v-for="i in 3" :key="'boks-' + i" class="h-2 rounded bg-slate-100" />
                    </div>
                </div>
                <!-- Aktivitas Terbaru -->
                <div class="rounded-2xl bg-slate-200 p-4">
                    <div class="h-4 w-32 rounded bg-slate-100" />
                    <div class="mt-4 space-y-3">
                        <div v-for="i in 4" :key="'act-' + i" class="h-3 rounded bg-slate-100" />
                    </div>
                </div>
            </div>
            <!-- Bawah: Laporan & Backup + Statistik Sistem -->
            <div class="space-y-5 lg:col-span-12">
                <div class="rounded-2xl bg-slate-200 p-5">
                    <div class="h-4 w-40 rounded bg-slate-100" />
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <div v-for="i in 3" :key="'backup-' + i" class="h-20 rounded-2xl bg-slate-100" />
                    </div>
                </div>
                <div class="rounded-2xl bg-slate-200 p-5">
                    <div class="h-4 w-40 rounded bg-slate-100" />
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
                        <div v-for="i in 5" :key="'stat-' + i" class="h-16 rounded-2xl bg-slate-100" />
                    </div>
                </div>
            </div>
        </div>
        </template>

        <!-- =============== DASHBOARD ORIGINAL =============== -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <!-- =============== LEFT COLUMN (lg:col-span-8) =============== -->
            <div class="space-y-5 lg:col-span-8">
                <!-- Baris 1: KPI 3 kolom sejajar -->
                <div class="grid w-full min-w-0 grid-cols-1 gap-4 sm:grid-cols-3">
                    <div
                        v-for="(card, index) in kpiCards"
                        :key="card.label"
                        v-reveal
                        :style="{ transitionDelay: `${index * 100}ms` }"
                        class="rounded-2xl border bg-white p-3 shadow-sm sm:p-4 md:p-5"
                        :class="card.tone"
                    >
                        <div class="flex items-center gap-2">
                            <AppIcon
                                :name="card.iconName"
                                :size="18"
                                class="h-5 w-5 shrink-0 opacity-70"
                                decorative
                            />
                            <p class="text-xs font-semibold uppercase tracking-wider opacity-80">
                                {{ card.label }}
                            </p>
                        </div>
                        <p class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ card.value }}</p>
                    </div>
                </div>

                <!-- Baris 2: Visualisasi (tren + volume per seksi) -->
                <div class="grid grid-cols-1 gap-5">
                    <!-- Tren Sirkulasi -->
                    <div
                        v-reveal
                        class="w-full max-w-full min-w-0 overflow-hidden rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"
                    >
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-brand-navy">Tren Sirkulasi</h2>
                                <p class="text-xs text-slate-500">Perkembangan dokumen tersedia dan hilang</p>
                            </div>
                            <div class="flex min-w-0 flex-wrap items-center gap-2 sm:gap-3">
                                <div class="flex items-center gap-3 text-xs text-slate-500">
                                    <span class="flex items-center gap-1.5 whitespace-nowrap">
                                        <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                                        Tersedia
                                    </span>
                                    <span class="flex items-center gap-1.5 whitespace-nowrap">
                                        <span class="inline-block h-2 w-2 rounded-full bg-rose-500"></span>
                                        Hilang
                                    </span>
                                </div>
                                <div class="flex min-w-0 flex-wrap items-center gap-1.5 sm:flex-nowrap">
                                    <div class="min-w-[120px] sm:min-w-[142px]">
                                        <AppSelect
                                            :model-value="trendUnit"
                                            size="sm"
                                            label="Periode tren"
                                            :options="Object.entries(TREND_OPTIONS).map(([key, item]) => ({
                                                value: key,
                                                label: `Per ${item.label}`,
                                            }))"
                                            :on-change="changeTrendUnit"
                                        />
                                    </div>
                                    <div class="min-w-[100px] sm:min-w-[104px]">
                                        <AppSelect
                                            :model-value="trendCount"
                                            size="sm"
                                            label="Jumlah periode tren"
                                            :options="TREND_OPTIONS[trendUnit]?.values.map((val) => ({
                                                value: val,
                                                label: `${val} ${String(TREND_OPTIONS[trendUnit]?.label ?? '').toLowerCase()}`,
                                            }))"
                                            :on-change="changeTrendPeriod"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-if="props.trends.length" class="mt-4 w-full overflow-x-auto">
                            <div
                                class="grid items-end gap-2 sm:gap-3"
                                :style="{
                                    minWidth: trendChartMinWidth,
                                    gridTemplateColumns: `repeat(${props.trends.length}, minmax(0, 1fr))`,
                                }"
                            >
                                <div
                                    v-for="item in props.trends"
                                    :key="item.label"
                                    class="flex flex-col items-center gap-2"
                                    :title="trendPointTitle(item)"
                                >
                                    <div
                                        class="flex h-32 items-end gap-1 pt-3"
                                        :aria-label="trendPointTitle(item)"
                                    >
                                        <div class="relative flex h-full w-2.5 items-end sm:w-3">
                                            <span
                                                v-if="(item.tersedia || 0) > 0"
                                                class="absolute bottom-full left-1/2 mb-0.5 -translate-x-1/2 text-[10px] font-semibold leading-none text-emerald-700"
                                            >{{ item.tersedia }}</span>
                                            <div
                                                class="w-full rounded-t-md bg-emerald-500"
                                                :style="{ height: `${trendBarHeight(item.tersedia)}%` }"
                                            />
                                        </div>
                                        <div class="relative flex h-full w-2.5 items-end sm:w-3">
                                            <span
                                                v-if="(item.hilang || 0) > 0"
                                                class="absolute bottom-full left-1/2 mb-0.5 -translate-x-1/2 text-[10px] font-semibold leading-none text-rose-700"
                                            >{{ item.hilang }}</span>
                                            <div
                                                class="w-full rounded-t-md bg-rose-500"
                                                :style="{ height: `${trendBarHeight(item.hilang)}%` }"
                                            />
                                        </div>
                                    </div>
                                    <span class="text-xs text-slate-500">{{ item.label }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="flex h-40 items-center justify-center text-sm text-slate-400">
                            Belum ada data tren
                        </div>
                    </div>

                    <!-- Volume per Seksi -->
                    <div v-reveal :style="{ transitionDelay: '100ms' }" class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                        <div class="flex items-baseline justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-brand-navy">Volume per Seksi</h2>
                                <p class="mt-1 text-xs text-slate-500">
                                    Sebaran arsip antar {{ perSeksi.list.length }} seksi
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-2xl font-bold text-brand-navy">{{ perSeksi.total }}</p>
                                <p class="text-xs text-slate-500">total arsip</p>
                            </div>
                        </div>

                        <ul v-if="perSeksi.data.length" class="mt-4 space-y-2.5">
                            <li
                                v-for="seg in perSeksi.data"
                                :key="seg.id"
                                class="flex items-center justify-between gap-3 text-sm"
                            >
                                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"
                                    >
                                        <AppIcon name="avatar" :size="14" class="h-3.5 w-3.5" decorative />
                                    </span>
                                    <span class="min-w-0 flex-1 font-medium text-slate-700 line-clamp-2">{{ seg.nama }}</span>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="font-bold text-slate-900">{{ seg.jumlah }}</span>
                                    <span class="ml-1 text-xs text-slate-400">({{ seg.pct }}%)</span>
                                </div>
                            </li>
                        </ul>
                        <div v-else class="mt-4 flex h-32 items-center justify-center text-sm text-slate-400">
                            Belum ada seksi tercatat
                        </div>
                    </div>
                </div>

                <!-- Baris 3: Arsip terbaru -->
                <div v-reveal :style="{ transitionDelay: '200ms' }" class="rounded-2xl border border-slate-100 bg-white shadow-sm">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-5"
                    >
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-brand-navy">Arsip Terbaru</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                <span v-if="props.recentDocuments.length">
                                    {{ props.recentDocuments.length }} dokumen terakhir
                                </span>
                                <span v-else>Belum ada dokumen</span>
                            </p>
                        </div>
                        <Link
                            :href="route('arsip.index')"
                            class="shrink-0 text-xs font-semibold text-brand-blue hover:underline"
                        >
                            Lihat semua
                        </Link>
                    </div>

                    <div class="px-4 py-2 sm:px-5">
                        <div v-if="props.recentDocuments.length" class="divide-y divide-slate-100">
                            <div
                                v-for="doc in props.recentDocuments"
                                :key="doc.id"
                                class="py-3"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <Link
                                        :href="route('arsip.show', doc.kode_arsip)"
                                        class="min-w-0 truncate font-semibold text-slate-800 hover:text-brand-blue"
                                    >
                                        {{ doc.kode_arsip }} · {{ doc.perihal }}
                                    </Link>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset"
                                        :class="statusBadge(doc.status_arsip).class"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="statusBadge(doc.status_arsip).dot"
                                        />
                                        {{ statusBadge(doc.status_arsip).label }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ doc.seksi?.nama_seksi || 'Tanpa seksi' }} ·
                                    {{ doc.rak?.kode_rak || 'Belum ditempatkan' }}
                                    <span class="text-slate-400">· {{ formatDate(doc.created_at) }}</span>
                                </p>
                            </div>
                        </div>
                        <div v-else class="py-10 text-center">
                            <p class="text-sm font-medium text-slate-600">Belum ada arsip tercatat.</p>
                            <p class="mt-1 text-xs text-slate-400">
                                Dokumen yang baru diunggah akan muncul di sini.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =============== RIGHT COLUMN (lg:col-span-4) =============== -->
            <div class="space-y-5 lg:col-span-4">
                <!-- Peringatan terpadu -->
                <div v-reveal class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-brand-navy">Perlu Diperhatikan</h2>
                            <p class="text-xs text-slate-500">Isu data &amp; operasional</p>
                        </div>
                        <span
                            v-if="alerts.length"
                            class="shrink-0 rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-700"
                        >
                            {{ alerts.length }}
                        </span>
                    </div>
                    <div v-if="alerts.length" class="mt-3 space-y-2">
                        <template v-for="alert in alerts" :key="alert.key">
                            <Link
                                v-if="alert.link"
                                :href="alert.link"
                                class="flex flex-col gap-1.5 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3 transition hover:shadow-md"
                                :class="alert.tone"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold">{{ alert.label }}</p>
                                    <p class="mt-0.5 line-clamp-2 text-xs opacity-80">{{ alert.hint }}</p>
                                </div>
                                <span class="shrink-0 text-2xl font-bold sm:min-w-[3ch] sm:text-right" :class="alert.valueTone">
                                    {{ alert.value }}
                                </span>
                            </Link>
                            <div
                                v-else
                                class="flex flex-col gap-1.5 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between sm:gap-3"
                                :class="alert.tone"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold">{{ alert.label }}</p>
                                    <p class="mt-0.5 line-clamp-2 text-xs opacity-80">{{ alert.hint }}</p>
                                </div>
                                <span class="shrink-0 text-2xl font-bold sm:min-w-[3ch] sm:text-right" :class="alert.valueTone">
                                    {{ alert.value }}
                                </span>
                            </div>
                        </template>
                    </div>
                    <div v-else class="mt-3 rounded-xl bg-emerald-50 p-4 text-center">
                        <p class="text-sm font-semibold text-emerald-800">Semua terkendali.</p>
                        <p class="mt-0.5 text-xs text-emerald-600">
                            Tidak ada isu data yang perlu ditindaklanjuti.
                        </p>
                    </div>
                </div>

                <!-- Kapasitas boks (progress bar) -->
                <div v-reveal :style="{ transitionDelay: '100ms' }" class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-brand-navy">Kapasitas Boks</h2>
                            <p class="mt-1 text-xs text-slate-500">Boks terisi di atas 80%</p>
                        </div>
                        <Link
                            v-if="isAdmin"
                            :href="route('boks.index')"
                            class="shrink-0 text-xs font-semibold text-brand-blue hover:underline"
                        >
                            Kelola
                        </Link>
                    </div>
                    <div v-if="boksItems.length" class="mt-3 space-y-3">
                        <div v-for="boks in boksItems" :key="boks.id">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="min-w-0 flex-1 truncate font-semibold text-slate-700">
                                    {{ boks.kode_boks }}
                                    <template v-if="boks.rak">· {{ boks.rak.kode_rak }}</template>
                                </span>
                                <span
                                    class="shrink-0 font-bold"
                                    :class="boks.pct >= 100 ? 'text-rose-600' : 'text-amber-600'"
                                >
                                    {{ boks.pct }}%
                                </span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="boksBarTone(boks.pct)"
                                    :style="{ width: Math.min(boks.pct, 100) + '%' }"
                                />
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[10px] text-slate-500">
                                <span>{{ boks.dokumen_arsip_count }} / {{ boks.kapasitas }} dokumen</span>
                                <span>{{ boksStatusLabel(boks.pct) }}</span>
                            </div>
                        </div>
                    </div>
                    <div
                        v-else
                        class="mt-3 rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-500"
                    >
                        Tidak ada boks yang terisi di atas 80%.
                    </div>
                </div>

                <!-- Aktivitas terbaru -->
                <div v-reveal :style="{ transitionDelay: '200ms' }" class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-brand-navy">Aktivitas Terbaru</h2>
                            <p class="mt-1 text-xs text-slate-500">Riwayat pergerakan arsip terbaru.</p>
                        </div>
                        <Link
                            v-if="isAdmin"
                            :href="route('activity.index')"
                            class="shrink-0 text-xs font-semibold text-brand-blue hover:underline"
                        >
                            Buka log
                        </Link>
                    </div>
                    <div v-if="props.recentActivities.length" class="mt-3 divide-y divide-slate-100">
                        <div v-for="activity in props.recentActivities" :key="activity.id" class="py-2.5">
                            <p class="line-clamp-2 text-sm font-medium text-slate-800">
                                {{ activity.description }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ activity.user?.name || 'Sistem' }} · {{ formatDate(activity.created_at) }}
                            </p>
                        </div>
                    </div>
                    <div v-else class="mt-3 rounded-xl bg-slate-50 p-4 text-center">
                        <p class="text-xs text-slate-500">Belum ada riwayat aktivitas.</p>
                    </div>
                </div>

                <!-- Staf aktif (admin-only, live) -->
                <div v-if="isAdmin" v-reveal :style="{ transitionDelay: '300ms' }" class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-brand-navy">Staf Aktif</h2>
                            <p class="mt-1 text-xs text-slate-500">Sesi staf yang aktif 30 menit terakhir.</p>
                        </div>
                        <span
                            v-if="staffOnlineCount"
                            class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700"
                        >
                            {{ staffOnlineCount }}
                        </span>
                    </div>
                    <div v-if="staffOnline.length" class="mt-3 divide-y divide-slate-100">
                        <div v-for="staff in staffOnline" :key="staff.id" class="flex items-center gap-2.5 py-2.5">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:hidden" />
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-800">{{ staff.name }}</p>
                                <p class="text-xs text-slate-500">{{ staff.seksi || 'Seksi tidak ditentukan' }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="mt-3 rounded-xl bg-emerald-50 p-4 text-center">
                        <p class="text-sm font-semibold text-emerald-800">Tidak ada staf aktif.</p>
                        <p class="mt-0.5 text-xs text-emerald-600">Staf yang login akan muncul di sini.</p>
                    </div>
                </div>
            </div>

            <!-- =============== BOTTOM AREA (lg:col-span-12) =============== -->
            <div class="lg:col-span-12">
                <div
                    v-if="isAdmin && props.adminOverview"
                    v-reveal
                    class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-brand-navy">Laporan &amp; Backup</h2>
                            <p class="text-xs text-slate-500">
                                Pintasan admin untuk unduh laporan dan cadangan data.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-slate-200/80 bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                User: <span class="font-semibold text-slate-900">{{ props.stats.total_user }}</span>
                            </span>
                            <span class="rounded-full border border-slate-200/80 bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                Boks: <span class="font-semibold text-slate-900">{{ props.stats.total_boks }}</span>
                            </span>
                            <span class="rounded-full border border-slate-200/80 bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                Rak: <span class="font-semibold text-slate-900">{{ props.stats.total_rak }}</span>
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <template v-for="item in adminShortcuts" :key="item.key">
                            <a
                                v-if="item.external"
                                :href="item.href"
                                target="_blank"
                                rel="noopener"
                                class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-4 shadow-sm transition hover:shadow-md"
                                :class="item.tone"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-bold">{{ item.label }}</p>
                                    <p class="mt-0.5 text-xs opacity-80">{{ item.description }}</p>
                                </div>
                                <AppIcon name="arrow-right" :size="16" :stroke-width="2" class="h-4 w-4 shrink-0 opacity-50" decorative />
                            </a>
                            <Link
                                v-else
                                :href="item.href"
                                class="flex items-center justify-between rounded-xl border border-slate-100 bg-white p-4 shadow-sm transition hover:shadow-md"
                                :class="item.tone"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-bold">{{ item.label }}</p>
                                    <p class="mt-0.5 text-xs opacity-80">{{ item.description }}</p>
                                </div>
                                <AppIcon name="arrow-right" :size="16" :stroke-width="2" class="h-4 w-4 shrink-0 opacity-50" decorative />
                            </Link>
                        </template>
                    </div>
                </div>

                <div
                    v-if="isAdmin && props.adminOverview"
                    v-reveal
                    :style="{ transitionDelay: '100ms' }"
                    class="mt-5 rounded-2xl border border-slate-100 bg-slate-50 p-5"
                >
                    <div>
                        <h2 class="text-sm font-bold text-brand-navy">Statistik Sistem</h2>
                        <p class="text-xs text-slate-500">Metrik admin yang diperbarui otomatis.</p>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <p class="text-xs text-slate-500">User aktif</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ props.adminOverview.user_aktif }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <p class="text-xs text-slate-500">User nonaktif</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ props.adminOverview.user_nonaktif }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <p class="text-xs text-slate-500">Total seksi</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ props.adminOverview.total_seksi }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <p class="text-xs text-slate-500">Tanpa lokasi</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ props.adminOverview.dokumen_tanpa_lokasi }}
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                            <p class="text-xs text-slate-500">Aktivitas hari ini</p>
                            <p class="mt-1 text-xl font-bold text-slate-900">
                                {{ props.adminOverview.aktivitas_hari_ini }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
