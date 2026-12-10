import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Komposable untuk auto-download file auto-backup mingguan ke folder
 * Downloads browser Admin. Dipanggil dari AppLayout (atau halaman Backup).
 *
 * Alur:
 * 1. Baca page.props.autoBackupInfo (hanya terisi untuk role Admin).
 * 2. Cek localStorage `sima_auto_downloaded_<nama_file>`.
 * 3. Bila belum pernah diunduh, simpan penanda + picu download.
 * 4. Tampilkan toast notifikasi dengan tombol "Unduh Ulang".
 */
export function useAutoDownloadBackup() {
    const page = usePage();
    const toastVisible = ref(false);
    const toastFile = ref(null);
    let toastTimer = null;

    function trigger() {
        const info = page.props.autoBackupInfo;
        if (!info || !info.nama_file) return;

        const storageKey = 'sima_auto_downloaded_' + info.nama_file;

        let sudah = false;
        try {
            sudah = localStorage.getItem(storageKey) === '1';
        } catch {
            sudah = false;
        }

        if (sudah) return;

        // Simpan penanda dulu agar refresh tidak memicu download berulang
        try {
            localStorage.setItem(storageKey, '1');
        } catch {
            // private mode / quota
        }

        // Picu download via hidden <a>
        const a = document.createElement('a');
        a.href = info.url;
        a.download = info.nama_file;
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);

        // Tampilkan toast
        toastFile.value = info;
        toastVisible.value = true;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastVisible.value = false;
            toastFile.value = null;
        }, 10000);
    }

    function dismiss() {
        clearTimeout(toastTimer);
        toastVisible.value = false;
        toastFile.value = null;
    }

    function downloadAgain() {
        if (!toastFile.value) return;
        const a = document.createElement('a');
        a.href = toastFile.value.url;
        a.download = toastFile.value.nama_file;
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    return {
        trigger,
        dismiss,
        downloadAgain,
        toastVisible,
        toastFile,
    };
}
