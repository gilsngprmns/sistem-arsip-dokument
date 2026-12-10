const SIFAT_SURAT_STYLES = {
    biasa: {
        label: 'Biasa',
        class: 'bg-slate-100 text-slate-600 border border-slate-200/80',
    },
    penting: {
        label: 'Penting',
        class: 'bg-amber-50 text-amber-700 border border-amber-200/80',
    },
    segera: {
        label: 'Segera',
        class: 'bg-sky-50 text-sky-700 border border-sky-200/80',
    },
    rahasia: {
        label: 'Rahasia',
        class: 'bg-rose-50 text-rose-700 border border-rose-200/80',
    },
};

export const SIFAT_SURAT_FILTER_OPTIONS = [
    { value: 'semua', label: 'Semua Sifat Surat' },
    { value: 'biasa', label: 'Biasa' },
    { value: 'penting', label: 'Penting' },
    { value: 'segera', label: 'Segera' },
    { value: 'rahasia', label: 'Rahasia' },
];

export function sifatSuratBadge(value) {
    const key = String(value || '').toLowerCase();
    return SIFAT_SURAT_STYLES[key] ?? SIFAT_SURAT_STYLES.biasa;
}
