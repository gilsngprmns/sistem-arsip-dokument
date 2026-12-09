<script setup>
import ImageLightbox from '@/Components/ImageLightbox.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import { institution } from '@/config/institution';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
});

const year = new Date().getFullYear();

/* ============ Panel menu mobile/tablet di bawah header sticky ============ */
const mobileNavOpen = ref(false);
const mobileNavButton = ref(null);

const closeMobileNav = (restoreFocus = true) => {
    mobileNavOpen.value = false;
    if (restoreFocus) nextTick(() => mobileNavButton.value?.focus());
};

const openMobileNav = async () => {
    mobileNavOpen.value = true;
    await nextTick();
    document.querySelector('#public-mobile-navigation a')?.focus();
};

const NAV_TRANSITION_MS = 260;
const NAV_SHIFT_PX = 8;

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const onNavEnter = (element, done) => {
    if (prefersReducedMotion()) {
        done();
        return;
    }
    element.style.transition = `opacity ${NAV_TRANSITION_MS}ms ease-out, transform ${NAV_TRANSITION_MS}ms ease-out`;
    element.style.opacity = '0';
    element.style.transform = `translateY(-${NAV_SHIFT_PX}px)`;
    requestAnimationFrame(() => {
        element.style.opacity = '1';
        element.style.transform = 'translateY(0)';
        done();
    });
};
const onNavLeave = (element, done) => {
    if (prefersReducedMotion()) {
        done();
        return;
    }
    element.style.transition = `opacity ${NAV_TRANSITION_MS}ms ease-in, transform ${NAV_TRANSITION_MS}ms ease-in`;
    element.style.opacity = '0';
    element.style.transform = `translateY(-${NAV_SHIFT_PX}px)`;
    setTimeout(done, NAV_TRANSITION_MS);
};

const onWindowKeydown = (event) => {
    if (event.key === 'Escape' && mobileNavOpen.value) closeMobileNav();
};

onMounted(() => {
    window.addEventListener('keydown', onWindowKeydown);
});
const page = usePage();

/* ============ Skeleton loading ====== */
const SKELETON_MS = 1000;
const isLoading = ref(true);
let skeletonTimer = null;

const armSkeleton = () => {
    if (skeletonTimer) clearTimeout(skeletonTimer);
    skeletonTimer = setTimeout(() => {
        isLoading.value = false;
        skeletonTimer = null;
    }, SKELETON_MS);
};

onMounted(armSkeleton);

watch(
    () => page.url,
    () => {
        if (isLoading.value) return;
        isLoading.value = true;
        armSkeleton();
    }
);

onBeforeUnmount(() => {
    if (skeletonTimer) clearTimeout(skeletonTimer);
    window.removeEventListener('keydown', onWindowKeydown);
});

const navItems = [
    { key: 'navigation.home', routeName: 'home' },
    { key: 'navigation.features', routeName: 'fitur' },
    { key: 'navigation.procedure', routeName: 'alur-kerja' },
    { key: 'navigation.help', routeName: 'bantuan' },
];

const hasPhone = computed(() => Boolean(institution.phone?.trim()));
const hasEmail = computed(() => Boolean(institution.emailFooter?.trim()));

const linkClass = (routeName) => {
    const active = route().current(routeName);

    return active
        ? 'relative font-semibold text-brand-navy after:absolute after:-bottom-1 after:left-0 after:h-0.5 after:w-full after:rounded-full after:bg-brand-blue'
        : 'text-slate-500 transition duration-200 hover:text-brand-navy';
};

const mobileLinkClass = (routeName) =>
    route().current(routeName)
        ? 'rounded-lg bg-[#EEF3FB] px-3 py-2.5 text-sm font-semibold text-brand-navy'
        : 'rounded-lg px-3 py-2.5 text-sm text-slate-500 transition duration-200 hover:bg-slate-50 hover:text-brand-navy';

// Logo kelurahan bisa dilihat utuh: klik lambang di header → lightbox
// (gambar penuh, latar gelap). Blok teks di sebelahnya tetap link ke beranda.
const lightbox = ref({ show: false, src: '', label: '' });
const openLogoLightbox = () => {
    lightbox.value = { show: true, src: institution.logoPath, label: institution.name };
};
const closeLogoLightbox = () => {
    lightbox.value.show = false;
};
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
        <!-- Header skeleton -->
        <header
            v-if="isLoading"
            class="relative z-50 motion-safe:animate-pulse border-b border-gray-100 bg-white shadow-sm"
            aria-hidden="true"
        >
            <span class="sr-only">Memuat navigasi…</span>
            <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-6 py-4">
                <div class="flex min-w-0 shrink-0 items-center gap-3">
                    <div class="h-10 w-10 shrink-0 rounded-xl bg-slate-200" />
                    <div>
                        <div class="h-4 w-24 rounded bg-slate-200" />
                        <div class="mt-1 h-3 w-32 rounded bg-slate-200" />
                    </div>
                </div>
                <div class="hidden items-center gap-4 md:flex md:gap-6">
                    <div class="flex items-center gap-5">
                        <div v-for="i in 4" :key="'nav-sk-' + i" class="h-4 w-14 rounded bg-slate-200" />
                    </div>
                    <div class="h-11 w-24 rounded-lg bg-slate-200" />
                </div>
            </div>
        </header>

        <!-- Header publik: header mengalir natural bersama halaman saat digulir
             (bukan sticky), jadi ikut keluar ke atas layar secara alami.
             Mobile & tablet (<lg): satu baris ringkas - identitas kelurahan di
             kiri (judul boleh membungkus 2 baris di mobile), tombol "Masuk" +
             ikon hamburger di kanan. Panel menu mobile/tablet mengambang
             (absolute) tepat di bawah baris header di DALAM elemen header,
             lapisan z-50 di atas foto carousel tanpa mendorong konten turun.
             Desktop (lg+): deretan menu horizontal lengkap di tengah, panel
             menu tersembunyi. Pada posisi awal halaman, tinggi header +
             carousel hero (calc(100dvh - tinggi header) di Welcome.vue) tetap
             mengisi penuh satu layar pertama secara proporsional. -->
        <header v-else class="relative z-50 bg-white border-b border-slate-200 shadow-sm">
            <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-2 px-4 py-3 md:gap-4 md:px-6 md:py-4">
                <!-- Identitas kelurahan: BUKAN link navigasi (dihapus sesuai
                     permintaan). Hanya foto logo yang tetap dapat diklik untuk
                     memperbesar (lightbox); teks judul/subjudul tidak bisa diklik. -->
                <div class="flex min-w-0 flex-1 items-center gap-2.5 md:flex-none md:gap-3 md:text-left">
                    <button
                        type="button"
                        class="h-9 w-9 shrink-0 rounded-lg transition-transform focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue/40 md:h-10 md:w-10 md:rounded-xl"
                        :aria-label="`Perbesar logo ${institution.name}`"
                        @click="openLogoLightbox()"
                    >
                        <img
                            :src="institution.logoPath"
                            :alt="`Logo ${institution.name}`"
                            class="h-full w-full rounded-lg object-contain md:rounded-xl"
                        />
                    </button>
                    <span class="min-w-0">
                        <!-- Judul instansi: mobile boleh membungkus maks 2 baris
                             (tidak elipsis) agar nama kelurahan terbaca utuh;
                             tablet & desktop satu baris. -->
                        <span class="block break-words line-clamp-2 text-sm font-bold leading-snug tracking-tight text-brand-navy md:line-clamp-none md:whitespace-nowrap">
                            {{ institution.headerTitle }}
                        </span>
                        <!-- Subjudul mobile: ringkas (kota) agar muat tanpa terpotong.
                             Tablet & desktop: subjudul lengkap. -->
                        <span class="block break-words text-xs leading-snug text-slate-500 lg:line-clamp-none lg:whitespace-nowrap">
                            <span class="lg:hidden">{{ institution.city }}</span>
                            <span class="hidden lg:inline">{{ institution.headerSubtitle }}</span>
                        </span>
                    </span>
                </div>

                <div class="flex shrink-0 items-center gap-2 md:gap-4">
                    <LanguageSwitcher />
                    <!-- Deretan menu horizontal hanya di desktop (lg+); di
                         mobile & tablet header ringkas (identitas + Masuk +
                         hamburger) agar tak mendorong keluar batas kanan. -->
                    <nav aria-label="Navigasi utama" class="hidden flex-none items-center gap-5 text-sm lg:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            :class="linkClass(item.routeName)"
                            :aria-current="route().current(item.routeName) ? 'page' : undefined"
                        >
                            {{ $t(item.key) }}
                        </Link>
                    </nav>

                    <Link
                        v-if="canLogin && $page.props.auth.user"
                        :href="route('dashboard')"
                        class="inline-flex h-9 shrink-0 items-center rounded-lg bg-brand-blue px-3 text-sm font-semibold text-white transition duration-200 hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue/40 focus-visible:ring-offset-2 md:h-11 md:px-4"
                    >
                        {{ $t('navigation.dashboard') }}
                    </Link>
                    <Link
                        v-else-if="canLogin"
                        :href="route('login')"
                        class="inline-flex h-9 shrink-0 items-center rounded-lg bg-brand-blue px-3 text-sm font-semibold text-white transition duration-200 hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue/40 focus-visible:ring-offset-2 md:h-11 md:px-4"
                    >
                        {{ $t('navigation.login') }}
                    </Link>

                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-600 transition duration-200 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue/40 md:h-11 md:w-11 lg:hidden"
                        ref="mobileNavButton"
                        :aria-expanded="mobileNavOpen"
                        aria-controls="public-mobile-navigation"
                        :aria-label="mobileNavOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                        @click="mobileNavOpen ? closeMobileNav(false) : openMobileNav()"
                    >
                        <AppIcon
                            v-if="!mobileNavOpen"
                            name="menu"
                            :size="20"
                            :stroke-width="1.8"
                            class="h-5 w-5"
                            decorative
                        />
                        <AppIcon
                            v-else
                            name="close"
                            :size="20"
                            :stroke-width="1.8"
                            class="h-5 w-5"
                            decorative
                        />
                    </button>
                </div>
            </div>

            <!-- Panel menu mobile/tablet: mengambang (absolute) tepat di
                 bawah batas bawah baris header, di DALAM elemen header -
                 lapisan z-50 di atas foto carousel, TANPA mendorong konten
                 di bawah turun ke bawah saat menu dibuka. Posisi terikat
                 langsung pada header: saat halaman digulir dengan menu
                 terbuka, panel ikut tergulir menyatu dengan header (bukan
                 tertinggal melayang sendiri). Tersembunyi di desktop (lg+).
                 Animasi buka-tutup: opacity + transform, 260ms, hormati
                 prefers-reduced-motion. Tertutup otomatis saat salah satu
                 tautan navigasi diklik. -->
            <Transition
                @enter="onNavEnter"
                @leave="onNavLeave"
            >
                <nav
                    v-show="mobileNavOpen"
                    id="public-mobile-navigation"
                    class="absolute left-0 right-0 top-full border-t border-slate-100 bg-white px-4 pb-3 pt-1 shadow-lg lg:hidden"
                    aria-label="Navigasi seluler"
                >
                    <div class="flex flex-col gap-1">
                        <Link
                            v-for="item in navItems"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            :class="mobileLinkClass(item.routeName)"
                            :aria-current="route().current(item.routeName) ? 'page' : undefined"
                            @click="closeMobileNav()"
                        >
                            {{ $t(item.key) }}
                        </Link>
                    </div>
                </nav>
            </Transition>
        </header>

        <!-- Geometri skeleton dimiliki layout (pendekatan Fix #67): main mengisi
             sisa viewport, section skeleton (flex-1) menekan footer ke bawah lipatan
             tanpa menebak tinggi header. -->
        <main id="main-content" tabindex="-1" :aria-busy="isLoading" class="flex min-h-0 flex-1 flex-col">
            <p v-if="isLoading" class="sr-only" role="status">Memuat halaman</p>
            <div
                v-if="isLoading"
                aria-hidden="true"
                class="flex flex-1 flex-col motion-safe:animate-pulse"
            >
                <slot name="skeleton" />
            </div>
            <template v-else>
                <slot />
            </template>
        </main>

        <!-- Footer skeleton, palet sama dengan sidebar admin: blok slate solid
             di atas navy, TANPA opasitas putih (yang menimbulkan kesan awan).
             Latar navy tetap solid; hanya isi yang berdenyut. -->
        <footer
            v-if="isLoading"
            class="border-t border-slate-800 bg-brand-navy"
            aria-hidden="true"
        >
            <span class="sr-only">Memuat footer…</span>
            <div class="mx-auto w-full max-w-6xl px-6 py-6">
                <div class="grid gap-6 sm:grid-cols-3 motion-safe:animate-pulse">
                    <div>
                        <div class="h-4 w-32 rounded bg-slate-600" />
                        <div class="mt-2 h-3 w-full rounded bg-slate-500" />
                        <div class="mt-1 h-3 w-4/5 rounded bg-slate-500" />
                        <div class="mt-2 h-3 w-3/4 rounded bg-slate-500" />
                        <div class="mt-3 h-3 w-24 rounded bg-slate-600" />
                    </div>
                    <div>
                        <div class="h-4 w-28 rounded bg-slate-600" />
                        <div class="mt-2 h-3 w-full rounded bg-slate-500" />
                        <div class="mt-1 h-3 w-3/4 rounded bg-slate-500" />
                        <div class="mt-3 h-3 w-20 rounded bg-slate-600" />
                    </div>
                    <div>
                        <div class="h-4 w-24 rounded bg-slate-600" />
                        <div class="mt-2 h-3 w-2/3 rounded bg-slate-500" />
                        <div class="mt-1 h-3 w-1/2 rounded bg-slate-500" />
                    </div>
                </div>
                <div class="mt-4 border-t border-white/10 pt-3 motion-safe:animate-pulse">
                    <div class="h-3 w-3/4 rounded bg-slate-500" />
                </div>
            </div>
        </footer>

        <!-- Footer asli -->
        <footer v-else class="border-t border-slate-800 bg-brand-navy">
            <div class="mx-auto w-full max-w-6xl px-6 py-6">
                <div class="grid gap-6 text-sm text-slate-300 sm:grid-cols-3">
                    <div>
                        <p class="font-semibold text-white">{{ institution.name }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-400">
                            {{ institution.district }} · {{ institution.city }}
                        </p>
                        <p class="mt-2 text-xs leading-5">{{ institution.address }}</p>
                        <p class="mt-1 text-xs leading-5">Jam pelayanan: {{ institution.officeHours }}</p>
                        <a
                            :href="institution.mapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-block text-xs font-semibold text-white transition duration-200 hover:underline"
                        >
                            Lihat lokasi di peta
                        </a>
                    </div>

                    <div>
                        <p class="font-semibold text-white">Kontak & bantuan</p>
                        <p class="mt-2 text-xs leading-5">{{ institution.adminRole }}</p>
                        <p v-if="hasPhone" class="mt-1 text-xs leading-5">
                            Telepon:
                            <a
                                :href="`tel:${institution.phone}`"
                                class="text-slate-300 transition duration-200 hover:text-white hover:underline"
                            >
                                {{ institution.phone }}
                            </a>
                        </p>
                        <!-- Satu alamat resmi di footer (kanal utama); dua
                             alamat cadangan ada di kartu Kontak admin Bantuan.
                             break-words + min-w-0 agar alamat panjang tidak
                             mendorong kolom footer di layar ponsel. -->
                        <p v-if="hasEmail" class="mt-1 min-w-0 text-xs leading-5">
                            Email:
                            <a
                                :href="`mailto:${institution.emailFooter}`"
                                class="break-words text-slate-300 transition duration-200 hover:text-white hover:underline"
                            >
                                {{ institution.emailFooter }}
                            </a>
                        </p>
                        <Link
                            v-if="!route().current('bantuan')"
                            :href="route('bantuan')"
                            class="mt-2 inline-block text-xs text-slate-300 transition duration-200 hover:text-white hover:underline"
                        >
                            Halaman bantuan petugas
                        </Link>
                    </div>

                    <div>
                        <p class="font-semibold text-white">Informasi resmi</p>
                        <a
                            :href="institution.officialSite.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-block text-xs font-semibold text-white transition duration-200 hover:underline"
                        >
                            {{ institution.officialSite.label }}
                        </a>
                        <p class="mt-2 text-xs leading-5 text-slate-400">
                            © {{ year }} {{ institution.name }}
                        </p>
                    </div>
                </div>

                <p
                    class="mt-4 border-t border-slate-700 pt-3 text-xs leading-5 text-slate-400"
                >
                    {{ institution.disclaimer }}
                </p>
            </div>
        </footer>

        <!-- Lightbox logo kelurahan: gambar utuh di tengah layar, latar gelap. -->
        <ImageLightbox
            :show="lightbox.show"
            :src="lightbox.src"
            :label="lightbox.label"
            @close="closeLogoLightbox()"
        />
    </div>
</template>
