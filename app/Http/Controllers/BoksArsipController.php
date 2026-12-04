<?php

namespace App\Http\Controllers;

use App\Models\BoksArsip;
use App\Models\RakArsip;
use App\Services\BoxQrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BoksArsipController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Boks/Index', $this->boksData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rak_id' => ['required', 'exists:rak_arsip,id'],
            'kode_boks' => ['required', 'string', 'max:50', 'unique:boks_arsip,kode_boks'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'nomor_baris' => ['nullable', 'string', 'max:20'],
            'nomor_boks' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(fn () => BoksArsip::create($validated));

        return $this->redirectWithBoks('Boks arsip berhasil ditambahkan.');
    }

    public function update(Request $request, BoksArsip $boks): RedirectResponse
    {
        $validated = $request->validate([
            'rak_id' => ['required', 'exists:rak_arsip,id'],
            'kode_boks' => ['required', 'string', 'max:50', 'unique:boks_arsip,kode_boks,'.$boks->id],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'nomor_baris' => ['nullable', 'string', 'max:20'],
            'nomor_boks' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(fn () => $boks->update($validated));

        return $this->redirectWithBoks('Boks arsip berhasil diperbarui.');
    }

    public function destroy(BoksArsip $boks): RedirectResponse
    {
        if ($boks->dokumenArsip()->count() > 0) {
            return redirect()->route('boks.index')
                ->with('error', "Boks {$boks->kode_boks} masih berisi arsip. Pindahkan arsip terlebih dahulu.");
        }

        $boks->delete();

        return $this->redirectWithBoks('Boks arsip berhasil dihapus.');
    }

    public function destroyBulk(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:boks_arsip,id',
        ])['ids'];

        $data = $this->boksData();

        $deleted = BoksArsip::whereIn('id', $ids)
            ->whereDoesntHave('dokumenArsip')
            ->delete();

        session()->flash('activity_log_metadata', [
            'jenis' => 'hapus_boks',
            'status' => 'sukses',
            'jumlah_dihapus' => $deleted,
            'ids' => $ids,
        ]);

        return redirect()
            ->route('boks.index')
            ->with('success', "$deleted boks arsip berhasil dihapus.")
            ->with('inertia.shared.boks', $data['boks'])
            ->with('inertia.shared.rakList', $data['rakList']);
    }

    /** Halaman QR boks; file disimpan dan divalidasi oleh BoxQrCodeService. */
    public function qr(BoksArsip $boks, BoxQrCodeService $qrCodes): Response
    {
        $qrCodes->ensureFor($boks);

        $boks->load(['rak:id,kode_rak,nama_rak']);
        $boks->loadCount('dokumenArsip');

        return Inertia::render('Boks/QrCode', [
            'boks' => $boks,
            'qrImageUrl' => route('boks.qr.image', $boks, true),
            'qrUrl' => $qrCodes->payloadForCode($boks->kode_boks),
        ]);
    }

    public function qrImage(Request $request, BoksArsip $boks, BoxQrCodeService $qrCodes): \Symfony\Component\HttpFoundation\Response
    {
        $file = $qrCodes->readFor($boks);
        $download = $request->boolean('download');
        $filename = 'qr-boks-'.preg_replace('/[^A-Za-z0-9_-]/', '_', $boks->kode_boks).'.'.$file['format'];

        return response($file['contents'], 200, [
            'Content-Type' => $qrCodes->contentType($file['format']),
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /**
     * Cari boks berdasarkan kode_boks (dipanggil dari route scan publik).
     * Data yang ditampilkan = informasi lokasi + daftar dokumen (tidak sensitif).
     */
    public function showByKode(string $kodeBoks): Response
    {
        $boks = BoksArsip::query()
            ->where('kode_boks', $kodeBoks)
            ->where('is_active', true)
            ->first();

        if (! $boks) {
            abort(404, 'Boks tidak ditemukan atau sudah tidak aktif.');
        }

        $boks->load(['rak:id,kode_rak,nama_rak,seksi_id']);
        $boks->loadCount('dokumenArsip');

        $dokumen = $boks->dokumenArsip()
            ->with(['seksi:id,nama_seksi'])
            ->latest('created_at')
            ->get(['id', 'kode_arsip', 'perihal', 'seksi_id', 'status_arsip']);

        return Inertia::render('Scan/BoksResult', [
            'boks' => $boks,
            'dokumen' => $dokumen,
            'previousUrl' => request()->header('referer'),
        ]);
    }

    /**
     * Data prop bersama untuk Inertia::render maupun reload setelah
     * store/update/destroy - Inertia mengambil boksData() pada reload.
     */
    private function boksData(): array
    {
        $boksList = BoksArsip::query()
            ->with('rak:id,kode_rak,nama_rak')
            ->withCount('dokumenArsip')
            ->orderBy('kode_boks')
            ->get();

        $boksList->each(function (BoksArsip $boks): void {
            $boks->setAttribute('qr_image_url', route('boks.qr.image', $boks, true));
        });

        return [
            'boks' => $boksList,
            'rakList' => RakArsip::query()
                ->where('is_active', true)
                ->orderBy('kode_rak')
                ->get(['id', 'kode_rak', 'nama_rak']),
        ];
    }

    private function redirectWithBoks(string $success): RedirectResponse
    {
        $data = $this->boksData();

        return redirect()
            ->route('boks.index')
            ->with('success', $success)
            // Inertia mengambil prop sesi ini otomatis untuk reload -
            // tabel langsung segar setelah simpan/hapus tanpa full-fetch.
            ->with('inertia.shared.boks', $data['boks'])
            ->with('inertia.shared.rakList', $data['rakList']);
    }
}
