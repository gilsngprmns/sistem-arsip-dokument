/** Identitas lembaga: sumber tunggal untuk halaman publik, auth, dan app shell. */
export const institution = {
    name: 'Kelurahan Grogol Selatan',
    systemName: 'Arsip Dokumen',
    /** Judul + sub-judul blok teks header situs, mengikuti papan nama kantor
     *  (hijau tua di dinding): baris tebal = kantor, baris kecil = pemerintah. */
    headerTitle: 'Kantor Lurah Grogol Selatan',
    headerSubtitle: 'Pemerintah Provinsi DKI Jakarta · Kota Administrasi Jakarta Selatan',
    /** Judul lengkap untuk hero / dokumen resmi */
    fullTitle: 'Arsip Dokumen Grogol Selatan',
    district: 'Kecamatan Kebayoran Lama',
    city: 'Kota Administrasi Jakarta Selatan',
    postalCode: '12220',
    identityLine:
        'Kelurahan Grogol Selatan · Kecamatan Kebayoran Lama · Kota Administrasi Jakarta Selatan',
    address:
        'Jl. Kubur Islam No.1 RT.010 RW.010 Kelurahan Grogol Selatan, Kecamatan Kebayoran Lama, 12220',
    officeHours: 'Senin–Jumat, 08.00–16.00 WIB',
    phone: '021 - 7210317',
    /** Dua kanal resmi instansi: domain .go.id (utama) dan kanal cadangan. */
    emails: ['kel_grogolselatan@jakarta.go.id', 'kelurahan_grosel@yahoo.co.id'],
    /** Satu alamat untuk footer (utama); kartu Kontak admin menampilkan dua. */
    emailFooter: 'kel_grogolselatan@jakarta.go.id',
    /** Link buka di Google Maps (Share) */
    mapsUrl: 'https://maps.app.goo.gl/xTom3WqUEhR7KhC37',
    /** URL iframe embed, lokasi Kantor Lurah Grogol Selatan */
    mapsEmbedUrl:
        'https://maps.google.com/maps?q=Kantor+Lurah+Grogol+Selatan,+Jl.+Kubur+Islam+No.1,+Jakarta+Selatan&z=17&output=embed',
    logoPath: '/images/logo-kelurahan.png',
    adminRole: 'Admin sistem arsip (bagian tata usaha)',
    adminNote:
        'Permintaan akun baru dan reset kata sandi hanya untuk petugas internal kelurahan. Hubungi admin melalui tata usaha pada jam kerja.',
    eligibility:
        'Akun hanya diberikan kepada staf/petugas Kelurahan Grogol Selatan yang ditugaskan mengelola atau mengakses arsip. Masyarakat umum, mitra eksternal, dan pihak lain tidak dapat mendaftar mandiri.',
    missionBrief:
        'Sistem pencatatan dan penelusuran arsip dokumen kelurahan untuk petugas berwenang.',
    /** Petunjuk akses singkat, Login / footer; detail di Bantuan */
    noSelfRegister:
        'Tidak ada pendaftaran mandiri. Permintaan akun hanya melalui admin tata usaha untuk staf kelurahan.',
    accountHowTo:
        'Ajukan permintaan kepada admin pada jam pelayanan dengan identitas petugas dan unit kerja. Akun akan dibuat oleh admin setelah disetujui.',
    passwordHelp:
        'Hubungi admin pada jam kerja agar kata sandi dapat diatur ulang. Jangan membagikan akun kepada petugas lain.',
    officialSite: {
        label: 'Situs Pemkot Jakarta Selatan',
        url: 'https://selatan.jakarta.go.id/',
    },
    accessNotice: 'Akses: Seksi Pemerintahan, Kesra, dan Ekonomi Pembangunan',
    /** Disclaimer footer, sistem kerja internal, bukan kanal publik */
    disclaimer:
        'Sistem internal Kelurahan Grogol Selatan untuk petugas yang berwenang. Bukan layanan pengaduan atau informasi publik.',
    /** Label samping auth / sidebar */
    workspaceLabel: 'Ruang kerja arsip',
    qrFooter: 'Pindai QR untuk membuka berkas digital',
};
