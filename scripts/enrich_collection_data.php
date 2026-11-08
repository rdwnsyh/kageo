<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DataKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\JenisKoleksi;

$koleksiDataList = [
    [
        'nama' => 'Fosil Tengkorak Stegodon trigonocephalus',
        'kelompok' => 'Fosil',
        'formasi' => 'Formasi Notopuro',
        'umur' => 'Plistosen Tengah (± 0.8 - 0.2 Juta Tahun)',
        'lokasi' => 'Situs Sangiran Zona Ngebung, Sragen',
        'provinsi' => 'Jawa Tengah',
        'kota' => 'Kab. Sragen',
        'deskripsi' => 'Spesimen fosil kranium dan molar gajah purba Stegodon trigonocephalus dalam kondisi terfosilisasi sempurna. Struktur email gigi dan tulang tengkorak memperlihatkan adaptasi herbivora besar lingkungan sabana Jawa pada kala Plistosen.',
        'gambar' => ['koleksi/fossil.jpg', 'koleksi/sample_2.jpg'],
    ],
    [
        'nama' => 'Kristal Amethyst Geode Karangsambung',
        'kelompok' => 'Mineral',
        'formasi' => 'Formasi Karangsambung',
        'umur' => 'Eosen - Miosen Awal',
        'lokasi' => 'Kawasan Cagar Geologi Karangsambung',
        'provinsi' => 'Jawa Tengah',
        'kota' => 'Kab. Kebumen',
        'deskripsi' => 'Rongga batuan beku vulkanik yang terisi kristal kuarsa varietas ametis ungu berkilau prisma heksagonal. Terbentuk akibat presipitasi fluida hidrotermal silika pada rekahan batuan basalt lantai samudera purba.',
        'gambar' => ['koleksi/crystal.jpg', 'koleksi/sample_5.jpg'],
    ],
    [
        'nama' => 'Batuan Granit Kuarsit Formasi Rajamandala',
        'kelompok' => 'Batuan',
        'formasi' => 'Formasi Rajamandala',
        'umur' => 'Oligosen Akhir - Miosen Awal',
        'lokasi' => 'Perbukitan Karst Citatah, Padalarang',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Kab. Bandung Barat',
        'deskripsi' => 'Spesimen batuan beku plutonik berbutir kasar (fanerik) dengan komposisi dominan mineral kuarsa transparan, feldspar plagioklas putih, dan biotit hitam. Menunjukkan intrusi magma dalam kerak benua Sundaland.',
        'gambar' => ['koleksi/general.jpg', 'koleksi/sample_1.jpg'],
    ],
    [
        'nama' => 'Fosil Trilobita Asaphus kowalewskii',
        'kelompok' => 'Fosil',
        'formasi' => 'Formasi Batugamping Ordovisium',
        'umur' => 'Ordovisium Tengah (± 460 Juta Tahun)',
        'lokasi' => 'Cekungan Laut Dangkal Purba',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Kota Bandung',
        'deskripsi' => 'Fosil artropoda laut purba bercangkang eksoskeleton kitin yang mengeras. Menampilkan tangkai mata tinggi yang khas untuk beradaptasi mendeteksi predator di dasar sedimen berlumpur laut dangkal.',
        'gambar' => ['koleksi/sample_4.jpg', 'koleksi/fossil.jpg'],
    ],
    [
        'nama' => 'Meteorit Kondrit Jatipengilon (Chondrite)',
        'kelompok' => 'Manfaat dan Bencana Geologi',
        'formasi' => 'Material Ekstraterestrial (Meteorit)',
        'umur' => 'Arkean / Awal Tata Surya (± 4.5 Milyar Tahun)',
        'lokasi' => 'Jatipengilon, Ngawi',
        'provinsi' => 'Jawa Timur',
        'kota' => 'Kab. Ngawi',
        'deskripsi' => 'Pecahan batuan luar angkasa jenis kondrit berbatu yang jatuh pada 19 Maret 1884. Menampilkan kerak fusi gelap kehitaman akibat gesekan atmosfer bumi dan butiran kondrul silikat primitif.',
        'gambar' => ['koleksi/sample_3.jpg', 'koleksi/general.jpg'],
    ],
    [
        'nama' => 'Mineral Malakit Hijau Berserat (Malachite)',
        'kelompok' => 'Mineral',
        'formasi' => 'Zona Oksidasi Tembaga Porfiri',
        'umur' => 'Pliosen - Plistosen',
        'lokasi' => 'Kompleks Tambang Tembaga Grasberg',
        'provinsi' => 'Papua Tengah',
        'kota' => 'Kab. Mimika',
        'deskripsi' => 'Mineral tembaga karbonat hidroksida Cu2CO3(OH)2 berstruktur kristal monoklinik dan tekstur botrioidal hijau zamrud. Berfungsi sebagai indikator alterasi zona supergen deposit tembaga bernilai ekonomis tinggi.',
        'gambar' => ['koleksi/sample_6.jpg', 'koleksi/crystal.jpg'],
    ],
    [
        'nama' => 'Batuan Obsidian Hitam Mengkilap (Volcanic Glass)',
        'kelompok' => 'Batuan',
        'formasi' => 'Kompleks Kaldera Kendang',
        'umur' => 'Plistosen Akhir - Holosen',
        'lokasi' => 'Nagreg, Kawasan Gunungapi Purba Garut',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Kab. Garut',
        'deskripsi' => 'Kaca vulkanik alami yang membeku sangat cepat dari lava riolitik kental tanpa sempat membentuk kisi kristal. Memiliki rekahan konkoidal yang tajam, dahulu digunakan manusia purba sebagai artefak alat serpih.',
        'gambar' => ['koleksi/sample_7.jpg', 'koleksi/general.jpg'],
    ],
    [
        'nama' => 'Fosil Gading Gajah Purba Elephas hysudrindicus',
        'kelompok' => 'Fosil',
        'formasi' => 'Formasi Kabuh',
        'umur' => 'Plistosen Tengah (± 0.5 Juta Tahun)',
        'lokasi' => 'Tepi Sungai Bengawan Solo, Trinil',
        'provinsi' => 'Jawa Timur',
        'kota' => 'Kab. Ngawi',
        'deskripsi' => 'Gading gajah purba fosil utuh dengan kelengkungan melingkar khas. Ditemukan berdampingan dengan lapisan sedimen fluviatil purba situs penemuan Pithecanthropus erectus oleh Eugene Dubois.',
        'gambar' => ['koleksi/fossil.jpg', 'koleksi/sample_8.jpg'],
    ],
    [
        'nama' => 'Mineral Pirit Emas Semu Kubus (Pyrite)',
        'kelompok' => 'Mineral',
        'formasi' => 'Urat Hidrotermal Epitermal',
        'umur' => 'Miosen Akhir',
        'lokasi' => 'Cikotok, Sukabumi',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Kab. Sukabumi',
        'deskripsi' => 'Kristal besi sulfida FeS2 dengan habit kristal kubus sempurna dan kilau logam keemasan (fool\'s gold). Berasosiasi dengan mineralisasi bijih emas sulfida di busur magmatik Jawa bagian selatan.',
        'gambar' => ['koleksi/crystal.jpg', 'koleksi/sample_9.jpg'],
    ],
    [
        'nama' => 'Batuan Basalt Kolumnar Purba (Columnar Joint)',
        'kelompok' => 'Batuan',
        'formasi' => 'Formasi Andesit Tua (Old Andesite)',
        'umur' => 'Oligosen - Miosen Awal',
        'lokasi' => 'Gunung Padang, Cianjur',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Kab. Cianjur',
        'deskripsi' => 'Batuan beku mafik dengan struktur kekar tiang (columnar joint) heksagonal dan pentagonal hasil kontraksi pendinginan lambat lava basaltik tebal. Bagian dari material konstruksi punden berundak megalitikum.',
        'gambar' => ['koleksi/sample_10.jpg', 'koleksi/general.jpg'],
    ],
    [
        'nama' => 'Fosil Amonit Bersepuh Pirit (Ammonite)',
        'kelompok' => 'Fosil',
        'formasi' => 'Formasi Sedimen Laut Jura',
        'umur' => 'Jura Akhir (± 150 Juta Tahun)',
        'lokasi' => 'Cekungan Buton Laut Dalam',
        'provinsi' => 'Sulawesi Tenggara',
        'kota' => 'Kab. Buton',
        'deskripsi' => 'Spesimen moluska sefalopoda purba bercangkang putar logaritmik dengan garis sutura berliku kompleks. Cangkang terawetkan dalam matriks batulanau gampingan kaya pirit.',
        'gambar' => ['koleksi/fossil.jpg', 'koleksi/sample_11.jpg'],
    ],
    [
        'nama' => 'Batuan Sedimen Batupasir Kuarsa Silang-Siur',
        'kelompok' => 'Batuan',
        'formasi' => 'Formasi Sihapas',
        'umur' => 'Miosen Awal',
        'lokasi' => 'Cekungan Sumatera Tengah',
        'provinsi' => 'Riau',
        'kota' => 'Kab. Siak',
        'deskripsi' => 'Batuan sedimen klastik butir sedang yang menunjukkan struktur perlapisan silang-siur (cross-bedding) lingkungan delta sungai purba. Merupakan batuan reservoar hidrokarbon paling produktif di Asia Tenggara.',
        'gambar' => ['koleksi/sample_12.jpg', 'koleksi/general.jpg'],
    ],
    [
        'nama' => 'Kristal Kalsit Stalaktit Koraloid Gua Pawon',
        'kelompok' => 'Mineral',
        'formasi' => 'Formasi Batugamping Rajamandala',
        'umur' => 'Holosen',
        'lokasi' => 'Gua Pawon, Kawasan Karst Citatah',
        'provinsi' => 'Jawa Barat',
        'kota' => 'Kab. Bandung Barat',
        'deskripsi' => 'Ornamen speleothem kalsit kalsium karbonat CaCO3 hasil pelarutan asam air hujan dan presipitasi tetesan kalsit di atap gua karst. Terkait dengan situs peradaban manusia purba Gua Pawon.',
        'gambar' => ['koleksi/crystal.jpg', 'koleksi/sample_13.jpg'],
    ],
    [
        'nama' => 'Fosil Daun Purba Glossopteris Paleobotani',
        'kelompok' => 'Fosil',
        'formasi' => 'Formasi Batubara Permian',
        'umur' => 'Permian Akhir (± 260 Juta Tahun)',
        'lokasi' => 'Cekungan Batubara Ombilin',
        'provinsi' => 'Sumatera Barat',
        'kota' => 'Kota Sawahlunto',
        'deskripsi' => 'Fosil cetakan daun tanaman purba berpola urat jala (venasi) khas benua Gondwana. Menjadi bukti kunci geologis teori pergeseran benua (continental drift) dan tektonik lempeng Alfred Wegener.',
        'gambar' => ['koleksi/fossil.jpg', 'koleksi/sample_14.jpg'],
    ],
    [
        'nama' => 'Batuan Marmer Putih Kristalin Tulungagung',
        'kelompok' => 'Batuan',
        'formasi' => 'Formasi Campurdarat',
        'umur' => 'Miosen Tengah',
        'lokasi' => 'Campurdarat, Tulungagung',
        'provinsi' => 'Jawa Timur',
        'kota' => 'Kab. Tulungagung',
        'deskripsi' => 'Batuan metamorf non-foliasi hasil metamorfisme kontak dan regional dari batugamping terumbu murni. Memiliki kilau kilap kristalin kalsit rekristalisasi yang sangat padat dan homogen.',
        'gambar' => ['koleksi/general.jpg', 'koleksi/sample_15.jpg'],
    ],
    [
        'nama' => 'Mineral Belerang Kristal Ortorombik Kawah Ijen',
        'kelompok' => 'Mineral',
        'formasi' => 'Solfatara Gunungapi Ijen',
        'umur' => 'Holosen / Resen',
        'lokasi' => 'Kompleks Danau Asam Kawah Ijen',
        'provinsi' => 'Jawa Timur',
        'kota' => 'Kab. Banyuwangi',
        'deskripsi' => 'Spesimen belerang natif murni (S) berwarna kuning cerah yang mengkristal langsung dari sublimasi gas belerang dioksida vulkanik bersuhu lebih dari 200 derajat Celcius.',
        'gambar' => ['koleksi/crystal.jpg', 'koleksi/sample_16.jpg'],
    ],
];

echo "Updating all collections with realistic Museum Geologi data...\n";

$koleksis = DataKoleksi::orderBy('id')->get();
$totalData = count($koleksiDataList);

foreach ($koleksis as $idx => $k) {
    $info = $koleksiDataList[$idx % $totalData];
    
    // Find or keep KelompokKoleksi matching
    $kelompok = KelompokKoleksi::where('name', $info['kelompok'])->first() 
                ?? KelompokKoleksi::first();
    
    $jenis = JenisKoleksi::where('kelompok_koleksi_id', $kelompok->id)->first()
             ?? JenisKoleksi::first();

    $num = $idx + 1;
    $noReg = 'REG' . str_pad($num, 9, '0', STR_PAD_LEFT);
    $noInv = 'INV' . str_pad($num, 6, '0', STR_PAD_LEFT);
    $noAwal = 'AWAL-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    
    $k->nama_koleksi = $info['nama'];
    $k->kelompok_koleksi_id = $kelompok->id;
    if ($jenis) {
        $k->jenis_koleksi_id = $jenis->id;
    }
    $k->no_registrasi = $noReg;
    $k->no_inventaris = $noInv;
    $k->no_awal = $noAwal;
    $k->nama_formasi = $info['formasi'];
    $k->umur_geologi = $info['umur'];
    $k->lokasi = $info['lokasi'];
    $k->propinsi = $info['provinsi'];
    $k->kota = $info['kota'];
    $k->deskripsi_koleksi = $info['deskripsi'];
    $k->kategori_bmn = '13.02.05.01.01';
    $k->nup_bmn = (string)(1000 + $num);
    $k->satuan = 'Buah';
    $k->kondisi = 'Baik';
    $k->ditemukan = 'Dalam Negeri';
    $k->cara_perolehan = 'Penyelidikan Geologi';
    $k->tahun_perolehan = '2018';
    $k->kolektor = 'Tim Konservasi Museum Geologi Bandung';
    $k->determinator = 'Dr. Ir. Fachroel Aziz, M.Sc.';
    $k->kepemilikan_awal = 'Pusat Survei Geologi — Badan Geologi ESDM';
    $k->keterangan = 'Spesimen terawat prima di ruang koleksi permanen. Terkatalogisasi dalam inventaris nasional.';
    $k->gambar = $info['gambar'];
    $k->workflow_status = 'selesai';
    
    $k->save();
}

echo "Successfully updated " . count($koleksis) . " collections with authentic names, rich descriptions, and valid images!\n";
