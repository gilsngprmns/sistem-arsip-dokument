<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { router } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { translate } from '@/i18n/catalogs';

// AppPagination: satu pola navigasi halaman untuk semua daftar admin/staf.
// Pola: ← [87] → lalu "Halaman [ 87 ] dari 120".
// Petugas tidak perlu memburu tombol halaman satu per satu saat data menumpuk:
// ketik nomor halaman, tekan Enter (atau keluar dari input) untuk langsung melompat.
// Filter & pencarian tetap tersimpan karena seluruh query string URL dibawa apa
// adanya, hanya parameter halaman yang ditimpa.

const props = defineProps({
    // Objek paginator Laravel: bisa bentuk langsung (arsip, activities, users, dst.)
    // maupun terbungkus di dalam `meta`.
    paginator: {
        type: Object,
        default: () => ({}),
    },
    // Istilah data untuk info ringkas, mis. "dokumen", "pengguna", "aktivitas".
    noun: {
        type: String,
        default: 'data',
    },
    // Nama parameter halaman; diganti hanya bila satu halaman punya lebih dari
    // satu tabel berpaginasi.
    pageName: {
        type: String,
        default: 'page',
    },
});

const p = computed(() => props.paginator?.meta ?? props.paginator ?? {});
const page = usePage();
const t = (key, replacements) => translate(page.props.locale ?? 'id', key, replacements);

const currentPage = computed(() => Number(p.value.current_page ?? 1) || 1);
const lastPage = computed(() => Number(p.value.last_page ?? 1) || 1);
const total = computed(() => Number(p.value.total ?? 0) || 0);
const from = computed(() => Number(p.value.from ?? 0) || 0);
const to = computed(() => Number(p.value.to ?? 0) || 0);

const summary = computed(() => {
    const noun = t(`pagination.nouns.${props.noun}`);
    return t(total.value === 0 ? 'pagination.empty' : 'pagination.summary', {
        from: from.value, to: to.value, total: total.value, noun: noun.startsWith('pagination.') ? props.noun : noun,
    });
});

const jumpInput = ref(String(currentPage.value));

watch(currentPage, (v) => {
    jumpInput.value = String(v);
}, { immediate: true });

const clamp = (value) => Math.min(Math.max(Math.floor(Number(value) || currentPage.value), 1), lastPage.value);

// Lompat halaman: query string URL saat ini disalin, lalu hanya parameter
// halaman yang ditimpa, sehingga filter dan pencarian tetap terbawa.
const jump = (raw) => {
    const target = clamp(raw);
    if (target === currentPage.value) {
        jumpInput.value = String(currentPage.value);
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set(props.pageName, String(target));

    router.get(url.pathname + url.search, {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

const goPrev = () => {
    if (currentPage.value > 1) jump(currentPage.value - 1);
};

const goNext = () => {
    if (currentPage.value < lastPage.value) jump(currentPage.value + 1);
};

// Hanya Enter atau keluar dari input, bukan @input per karakter, agar angka
// multi-digit (12, 120) bisa diketik utuh dulu.
const confirmJump = () => jump(jumpInput.value);
</script>

<template>
    <nav :aria-label="t('pagination.pageLabel')" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-slate-100">
        <p class="text-xs text-slate-500">{{ summary }}</p>

        <div v-if="total > 0" class="flex flex-wrap items-center justify-center gap-2">
            <button
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue/40 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="currentPage <= 1"
                :aria-label="t('pagination.previous')"
                @click="goPrev"
            >
                <AppIcon name="arrow-left" :size="18" :stroke-width="2" decorative />
            </button>

            <span
                class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-lg bg-brand-blue px-2 text-sm font-semibold text-white"
                aria-current="page"
            >
                {{ currentPage }}
            </span>
            <span class="sr-only" aria-live="polite" aria-atomic="true">{{ t('pagination.page') }} {{ currentPage }} {{ t('pagination.of') }} {{ lastPage }}</span>

            <button
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue/40 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="currentPage >= lastPage"
                :aria-label="t('pagination.next')"
                @click="goNext"
            >
                <AppIcon name="arrow-right" :size="18" :stroke-width="2" decorative />
            </button>

            <label class="flex flex-wrap items-center justify-center gap-1.5 text-xs text-slate-500">
                {{ t('pagination.page') }}
                <input
                    v-model="jumpInput"
                    type="number"
                    min="1"
                    :max="lastPage"
                    inputmode="numeric"
                    class="h-9 w-16 rounded-lg border-slate-300 text-center text-sm focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/30"
                    :aria-label="t('pagination.jump')"
                    @keyup.enter="confirmJump"
                    @blur="confirmJump"
                >
                <span>{{ t('pagination.of') }} {{ lastPage }}</span>
            </label>
        </div>
    </nav>
</template>
