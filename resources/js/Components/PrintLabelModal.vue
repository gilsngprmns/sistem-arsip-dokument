<script setup>
import Modal from '@/Components/Modal.vue';
import { institution } from '@/config/institution';
import { posisiLokasi } from '@/utils/posisiLokasi';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    arsip: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const busy = ref(false);

const qrUrl = computed(() => {
    return props.arsip?.qr_code_url || null;
});

const qrImageError = ref(false);

watch(qrUrl, () => {
    qrImageError.value = false;
});

const formatDate = (value) => (value ? String(value).substring(0, 10) : '-');

const seksiLabel = computed(() => {
    const nama = props.arsip?.seksi?.nama_seksi || '';
    const lower = nama.toLowerCase();

    if (lower.includes('kesejahteraan')) return 'KSR - Kesejahteraan Rakyat';
    if (lower.includes('ekonomi')) return 'EKB - Ekonomi & Pembangunan';
    if (lower.includes('pemerintahan')) return 'PEM - Pemerintahan';

    return nama || '-';
});

// Dua baris posisi fisik stiker: Rak (baris 1, tegas) dan Boks (baris 2, sekunder).
const posisi = computed(() => posisiLokasi(props.arsip));
const posisiTersedia = computed(() => Boolean(posisi.value.tersedia));
const rakLabel = computed(() => posisi.value.rak || 'Lokasi belum diisi');
const boksLabel = computed(() => posisi.value.boks || '-');

const rakWarna = computed(() =>
    posisiTersedia.value
        ? { bg: '#f1f5f9', text: '#334155' } // slate
        : { bg: '#fff1f2', text: '#be123c' }, // rose (fallback)
);

const escapeHtml = (value) =>
    String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

const labelDocumentHtml = () => {
    const a = props.arsip;
    const qr = qrUrl.value
        ? `<img src="${escapeHtml(qrUrl.value)}" alt="QR ${escapeHtml(a.kode_arsip)}" />`
        : `<div class="qr-missing">QR belum tersedia</div>`;
    const warn = rakWarna.value;

    return `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <title>Label ${escapeHtml(a.kode_arsip)}</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
      width: 100%;
      height: 100%;
      overflow: hidden;
    }
    @page {
      size: 100mm 62mm;
      margin: 0;
    }
    body {
      font-family: "Segoe UI", Tahoma, Arial, sans-serif;
      background: #fff;
      color: #0B1F3A;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .label {
      width: 100mm;
      height: 62mm;
      max-height: 62mm;
      border: 1.2pt solid #0B1F3A;
      overflow: hidden;
      page-break-inside: avoid;
      break-inside: avoid;
      page-break-after: avoid;
      display: flex;
      flex-direction: column;
    }
    .head {
      background: #0B1F3A;
      color: #fff;
      text-align: center;
      padding: 2.2mm 2mm;
      flex-shrink: 0;
    }
    .head h1 {
      font-size: 8.5pt;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      line-height: 1.15;
    }
    .head p {
      margin-top: 0.6mm;
      font-size: 6.5pt;
      color: #cbd5e1;
      line-height: 1.15;
    }
    .body {
      display: flex;
      gap: 2.5mm;
      padding: 2.5mm;
      align-items: center;
      flex: 1;
      min-height: 0;
      overflow: hidden;
    }
    .qr {
      width: 24mm;
      height: 24mm;
      border: 1pt solid #94a3b8;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f8fafc;
      flex-shrink: 0;
    }
    .qr img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }
    .qr-missing {
      font-size: 6.5pt;
      color: #94a3b8;
      text-align: center;
      padding: 1.5mm;
    }
    .meta {
      flex: 1;
      min-width: 0;
      min-height: 0;
      border-left: 1pt solid #e2e8f0;
      padding-left: 2.5mm;
      overflow: hidden;
    }
    .kode {
      font-size: 10pt;
      font-weight: 700;
      line-height: 1.15;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .seksi {
      margin-top: 0.6mm;
      font-size: 7pt;
      color: #64748b;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .rakbox {
      margin-top: 1.2mm;
      background: #fff1f2;
      color: #be123c;
      padding: 0.8mm 1.2mm;
      border-radius: 1mm;
      overflow: hidden;
    }
    .rak {
      font-size: 7.5pt;
      font-weight: 700;
      line-height: 1.3;
      word-break: break-word;
    }
    .boks {
      margin-top: 0.3mm;
      font-size: 7pt;
      font-weight: 400;
      line-height: 1.3;
      word-break: break-word;
    }
    .nomor, .perihal {
      margin-top: 1mm;
      font-size: 7pt;
      color: #475569;
      line-height: 1.25;
      overflow: hidden;
      display: -webkit-box;
      -webkit-box-orient: vertical;
      -webkit-line-clamp: 2;
    }
    .nomor {
      -webkit-line-clamp: 1;
      white-space: nowrap;
      display: block;
      text-overflow: ellipsis;
    }
    .foot {
      border-top: 1pt dashed #cbd5e1;
      background: #f8fafc;
      text-align: center;
      padding: 1.4mm 2mm;
      font-size: 6.5pt;
      color: #64748b;
      flex-shrink: 0;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
  </style>
</head>
<body>
  <div class="label">
    <div class="head">
      <h1>Kelurahan Grogol Selatan</h1>
      <p>Kota Administrasi Jakarta Selatan · Tata Usaha &amp; Kearsipan</p>
    </div>
    <div class="body">
      <div class="qr">${qr}</div>
      <div class="meta">
        <div class="kode">${escapeHtml(a.kode_arsip)}</div>
        <div class="seksi">${escapeHtml(seksiLabel.value)}</div>
        <div class="rakbox" style="background:${warn.bg};color:${warn.text};">
          <div class="rak">${escapeHtml(rakLabel.value)}</div>
          <div class="boks">${escapeHtml(boksLabel.value)}</div>
        </div>
        <div class="nomor">${escapeHtml(a.nomor_surat)} · ${escapeHtml(formatDate(a.tanggal_surat))}</div>
        <div class="perihal">${escapeHtml(a.perihal)}</div>
      </div>
    </div>
    <div class="foot">${institution.qrFooter} · ${institution.systemName}</div>
  </div>
</body>
</html>`;
};

const printLabel = () => {
    if (!props.arsip) return;
    if (!qrUrl.value) {
        qrImageError.value = true;
        alert('QR code belum tersedia. Perbaiki QR sebelum mencetak label.');
        return;
    }

    // Cetak via iframe tersembunyi, tidak memicu pemblokir pop-up
    const existing = document.getElementById('siparsip-print-frame');
    if (existing) {
        existing.remove();
    }

    const iframe = document.createElement('iframe');
    iframe.id = 'siparsip-print-frame';
    iframe.setAttribute('aria-hidden', 'true');
    iframe.style.cssText =
        'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
    document.body.appendChild(iframe);

    const frameDoc = iframe.contentDocument || iframe.contentWindow?.document;
    if (!frameDoc) {
        alert('Browser tidak mendukung cetak label. Coba peramban lain atau unduh stiker PNG.');
        iframe.remove();
        return;
    }

    frameDoc.open();
    frameDoc.write(labelDocumentHtml());
    frameDoc.close();

    const frameWindow = iframe.contentWindow;
    let printed = false;
    let imageTimeout;

    const cleanup = () => {
        setTimeout(() => {
            if (iframe.parentNode) iframe.remove();
        }, 1000);
    };

    const failImage = () => {
        if (printed) return;
        printed = true;
        clearTimeout(imageTimeout);
        qrImageError.value = true;
        alert('QR code gagal dimuat. Periksa koneksi aplikasi lalu coba lagi.');
        cleanup();
    };

    const triggerPrint = () => {
        if (printed) return;
        printed = true;
        clearTimeout(imageTimeout);
        try {
            frameWindow.focus();
            frameWindow.print();
        } catch (error) {
            console.error(error);
            alert('Gagal membuka dialog cetak. Silakan unduh stiker PNG sebagai alternatif.');
        } finally {
            cleanup();
        }
    };

    const img = frameDoc.querySelector('img');
    if (!img) {
        failImage();
        return;
    }

    const onImageLoad = () => {
        if (img.naturalWidth > 0) {
            triggerPrint();
        } else {
            failImage();
        }
    };

    img.addEventListener('load', onImageLoad, { once: true });
    img.addEventListener('error', failImage, { once: true });
    imageTimeout = setTimeout(failImage, 15000);

    if (img.complete) {
        onImageLoad();
    }
};

const loadImage = (src) =>
    new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        const timeout = setTimeout(() => {
            img.onload = null;
            img.onerror = null;
            reject(new Error('Waktu tunggu pemuatan QR code habis.'));
        }, 15000);
        img.onload = () => {
            clearTimeout(timeout);
            if (img.naturalWidth > 0) {
                resolve(img);
            } else {
                reject(new Error('QR code tidak berisi gambar yang valid.'));
            }
        };
        img.onerror = () => {
            clearTimeout(timeout);
            reject(new Error('QR code gagal dimuat.'));
        };
        img.src = src;
    });

const wrapText = (ctx, text, x, y, maxWidth, lineHeight, maxLines = 2) => {
    const words = String(text || '').split(/\s+/).filter(Boolean);
    let line = '';
    let lineCount = 0;
    let cursorY = y;

    for (let i = 0; i < words.length; i += 1) {
        const test = line ? `${line} ${words[i]}` : words[i];
        if (ctx.measureText(test).width > maxWidth && line) {
            ctx.fillText(line, x, cursorY);
            line = words[i];
            cursorY += lineHeight;
            lineCount += 1;
            if (lineCount >= maxLines - 1) {
                let rest = words.slice(i).join(' ');
                while (ctx.measureText(`${rest}…`).width > maxWidth && rest.length > 1) {
                    rest = rest.slice(0, -1);
                }
                ctx.fillText(`${rest}${rest.length < words.slice(i).join(' ').length ? '…' : ''}`, x, cursorY);
                return;
            }
        } else {
            line = test;
        }
    }

    if (line) ctx.fillText(line, x, cursorY);
};

const downloadPng = async () => {
    if (!props.arsip || !qrUrl.value || busy.value) return;

    busy.value = true;
    let qrLoaded = false;

    try {
        const a = props.arsip;
        const qrImg = await loadImage(qrUrl.value);
        qrLoaded = true;
        const scale = 2;
        const width = 560;
        const height = 340;
        const canvas = document.createElement('canvas');
        canvas.width = width * scale;
        canvas.height = height * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);

        // Latar
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.strokeStyle = '#0B1F3A';
        ctx.lineWidth = 3;
        ctx.strokeRect(1.5, 1.5, width - 3, height - 3);

        // Header navy
        ctx.fillStyle = '#0B1F3A';
        ctx.fillRect(0, 0, width, 64);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 16px Segoe UI, Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('KELURAHAN GROGOL SELATAN', width / 2, 28);
        ctx.font = '12px Segoe UI, Arial, sans-serif';
        ctx.fillStyle = '#cbd5e1';
        ctx.fillText('Kota Administrasi Jakarta Selatan · Tata Usaha & Kearsipan', width / 2, 48);

        // QR
        const qrBox = { x: 24, y: 84, size: 160 };
        ctx.fillStyle = '#f8fafc';
        ctx.fillRect(qrBox.x, qrBox.y, qrBox.size, qrBox.size);
        ctx.strokeStyle = '#94a3b8';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(qrBox.x, qrBox.y, qrBox.size, qrBox.size);

        ctx.drawImage(qrImg, qrBox.x + 8, qrBox.y + 8, qrBox.size - 16, qrBox.size - 16);

        // Meta
        const textX = 210;
        ctx.textAlign = 'left';
        ctx.fillStyle = '#0B1F3A';
        ctx.font = 'bold 22px Segoe UI, Arial, sans-serif';
        wrapText(ctx, a.kode_arsip, textX, 110, 320, 24, 1);

        ctx.fillStyle = '#64748b';
        ctx.font = '13px Segoe UI, Arial, sans-serif';
        wrapText(ctx, seksiLabel.value, textX, 138, 320, 16, 1);

        // Kotak posisi fisik 2 baris (Rak + Boks), warna mengikuti ketersediaan data
        const rakWarnaPng = rakWarna.value;
        ctx.fillStyle = rakWarnaPng.bg;
        ctx.fillRect(textX, 152, 320, 36);
        ctx.fillStyle = rakWarnaPng.text;
        ctx.font = 'bold 12px Segoe UI, Arial, sans-serif';
        wrapText(ctx, rakLabel.value, textX + 10, 165, 300, 14, 2);
        ctx.fillStyle = rakWarnaPng.text;
        ctx.font = '12px Segoe UI, Arial, sans-serif';
        wrapText(ctx, boksLabel.value, textX + 10, 181, 300, 14, 1);

        ctx.fillStyle = '#475569';
        ctx.font = '13px Segoe UI, Arial, sans-serif';
        wrapText(ctx, `${a.nomor_surat} · ${formatDate(a.tanggal_surat)}`, textX, 212, 320, 16, 1);
        wrapText(ctx, a.perihal, textX, 234, 320, 16, 2);

        // Footer
        ctx.fillStyle = '#f8fafc';
        ctx.fillRect(0, height - 42, width, 42);
        ctx.strokeStyle = '#cbd5e1';
        ctx.beginPath();
        ctx.setLineDash([4, 4]);
        ctx.moveTo(0, height - 42);
        ctx.lineTo(width, height - 42);
        ctx.stroke();
        ctx.setLineDash([]);
        ctx.fillStyle = '#64748b';
        ctx.font = '12px Segoe UI, Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(`${institution.qrFooter} · ${institution.systemName}`, width / 2, height - 18);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
        if (!blob) throw new Error('Gagal membuat PNG');

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${a.kode_arsip}-label-stiker.png`;
        link.click();
        URL.revokeObjectURL(url);
    } catch (error) {
        if (!qrLoaded) {
            qrImageError.value = true;
        }
        console.error(error);
        alert(qrLoaded
            ? 'Gagal membuat label PNG. Coba lagi.'
            : 'QR code gagal dimuat. Label PNG tidak dibuat.');
    } finally {
        busy.value = false;
    }
};
</script>

<template>
    <Modal :show="show" max-width="lg" @close="emit('close')">
        <div v-if="arsip">
            <div class="relative overflow-hidden border-b border-slate-200 bg-gradient-to-r from-brand-navy to-[#16355c] px-6 py-5 text-white">
                <div class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/5" />
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <img
                            :src="institution.logoPath"
                            :alt="`Logo ${institution.name}`"
                            class="h-11 w-11 shrink-0 rounded-full bg-white object-contain p-0.5 shadow-sm"
                        />
                        <div>
                            <p class="text-xs font-medium text-sky-200/90">
                                {{ institution.systemName }}
                            </p>
                            <h2 class="mt-0.5 text-lg font-bold tracking-tight">
                                Label Stiker Berkas
                            </h2>
                            <p class="mt-0.5 text-xs text-slate-300">
                                Unduh sebagai gambar stiker atau cetak ke printer
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-300 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/30"
                        aria-label="Tutup"
                        @click="emit('close')"
                    >
                        <AppIcon name="close" :size="20" :stroke-width="2" class="h-5 w-5" decorative />
                    </button>
                </div>
            </div>

            <div class="bg-[#EEF2F7] px-6 py-6">
                <p class="mb-3 text-center text-[11px] font-medium uppercase tracking-wider text-slate-500">
                    Pratinjau stiker resmi
                </p>

                <div
                    id="stiker-label"
                    class="mx-auto max-w-md overflow-hidden rounded-2xl border border-slate-300 bg-white shadow-md shadow-slate-200/80"
                >
                    <div class="bg-brand-navy px-4 py-2.5 text-center text-white">
                        <h3 class="text-[11px] font-bold uppercase tracking-[0.12em]">
                            Kelurahan Grogol Selatan
                        </h3>
                        <p class="mt-0.5 text-[10px] text-slate-300">
                            Kota Administrasi Jakarta Selatan · Tata Usaha &amp; Kearsipan
                        </p>
                    </div>

                    <div class="flex items-stretch gap-4 px-4 py-4">
                        <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-xl border-2 border-slate-200 bg-slate-50 p-1.5">
                            <img
                                v-if="qrUrl && !qrImageError"
                                :src="qrUrl"
                                @error="qrImageError = true"
                                :alt="`QR ${arsip.kode_arsip}`"
                                class="h-full w-full object-contain"
                            />
                            <span v-else class="px-2 text-center text-[10px] leading-snug text-rose-700">
                                {{ qrImageError ? 'QR gagal dimuat' : 'QR belum tersedia' }}
                            </span>
                        </div>

                        <div class="min-w-0 flex-1 border-l border-slate-100 pl-4">
                            <p class="truncate text-base font-bold tracking-tight text-brand-navy">
                                {{ arsip.kode_arsip }}
                            </p>
                            <p class="mt-1 text-[11px] font-medium text-slate-500">{{ seksiLabel }}</p>
                            <div
                                class="mt-2 rounded-lg px-2.5 py-1.5"
                                :class="posisiTersedia ? 'bg-slate-100' : 'bg-rose-50'"
                            >
                                <p
                                    class="break-words text-xs font-semibold leading-snug"
                                    :class="posisiTersedia ? 'text-slate-800' : 'text-rose-700'"
                                >{{ rakLabel }}</p>
                                <p
                                    class="break-words text-xs leading-snug"
                                    :class="posisiTersedia ? 'text-slate-600' : 'text-rose-600'"
                                >{{ boksLabel }}</p>
                            </div>
                            <p class="mt-1.5 line-clamp-1 text-[11px] text-slate-600">
                                {{ arsip.nomor_surat }} · {{ formatDate(arsip.tanggal_surat) }}
                            </p>
                            <p class="mt-0.5 line-clamp-2 text-[11px] leading-snug text-slate-500">
                                {{ arsip.perihal }}
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-dashed border-slate-200 bg-slate-50 px-4 py-2 text-center">
                        <p class="text-[10px] font-medium text-slate-500">
                            {{ institution.qrFooter }} · {{ institution.systemName }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-200 bg-white px-6 py-5">
                <div class="grid grid-cols-1 items-stretch gap-3.5 sm:grid-cols-2">
                    <div class="flex flex-col">
                        <button
                            type="button"
                            class="group flex w-full items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-left text-slate-800 shadow-2xs transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 disabled:cursor-not-allowed disabled:opacity-50 sm:justify-center"
                            :disabled="!qrUrl || busy"
                            title="Unduh label stiker PNG"
                            @click="downloadPng"
                        >
                            <AppIcon name="download" :size="18" :stroke-width="1.8" class="h-5 w-5 shrink-0 text-slate-500 transition group-hover:text-brand-navy" decorative />
                            <span class="text-left leading-tight">
                                <span class="block text-sm font-semibold">{{ busy ? 'Menyiapkan...' : 'Unduh Stiker' }}</span>
                                <span class="block text-[11px] text-slate-400">Format gambar PNG</span>
                            </span>
                        </button>
                        <p class="mt-1.5 text-center text-xs leading-relaxed text-slate-500 sm:text-left">
                            Simpan label stiker sebagai file gambar PNG siap tempel atau dibagikan.
                        </p>
                    </div>

                    <div class="flex flex-col">
                        <button
                            type="button"
                            class="group flex w-full items-center gap-2.5 rounded-xl bg-slate-900 px-4 py-2.5 text-left text-white shadow-xs transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:justify-center"
                            :disabled="!qrUrl || busy"
                            title="Cetak label ke printer"
                            @click="printLabel"
                        >
                            <AppIcon name="print" :size="18" :stroke-width="1.8" class="h-5 w-5 shrink-0 text-slate-300 transition group-hover:text-white" decorative />
                            <span class="text-left leading-tight">
                                <span class="block text-sm font-semibold">Cetak Stiker</span>
                                <span class="block text-[11px] text-slate-400">Pratinjau 1 halaman</span>
                            </span>
                        </button>
                        <p class="mt-1.5 text-center text-xs leading-relaxed text-slate-500 sm:text-left">
                            Buka jendela cetak khusus 1 halaman untuk langsung dicetak ke printer.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </Modal>
</template>
