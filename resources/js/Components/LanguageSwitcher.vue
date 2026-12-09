<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const activeLocale = computed(() => page.props.locale ?? 'id');
const changeLocale = (locale) => {
    if (locale === activeLocale.value) return;
    router.post(route('locale.update'), { locale }, { preserveScroll: true });
};
</script>

<template>
    <div class="inline-flex items-center gap-1 rounded-lg border border-slate-200 p-1" :aria-label="$t('language.label')" role="group">
        <button type="button" class="rounded px-2 py-1 text-xs font-semibold focus-visible:outline" :aria-pressed="activeLocale === 'id'" @click="changeLocale('id')">
            ID
            <span class="sr-only"> — {{ $t('language.indonesian') }}</span>
        </button>
        <button type="button" class="rounded px-2 py-1 text-xs font-semibold focus-visible:outline" :aria-pressed="activeLocale === 'en'" @click="changeLocale('en')">
            EN
            <span class="sr-only"> — {{ $t('language.english') }}</span>
        </button>
    </div>
</template>
