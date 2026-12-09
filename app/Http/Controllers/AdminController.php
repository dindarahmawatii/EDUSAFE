<?php

namespace App\Http\Controllers;

use App\Models\EvaluasiInstruktur;
use App\Models\Materi;
use App\Models\ProgresMembaca;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Dashboard admin: daftar materi dari database serta statistik user.
     */
    public function dashboard(): View
    {
        try {
            $materiList = Materi::orderByDesc((new Materi)->getKeyName())->get();
        } catch (\Throwable $e) {
            $materiList = collect();
        }

        $totalMateri = $materiList->count();

        try {
            $totalUser = User::count();
            $userBaruBulanIni = User::where('created_at', '>=', now()->startOfMonth())->count();
            $recentUsers = User::orderByDesc((new User)->getKeyName())->take(5)->get();
        } catch (\Throwable $e) {
            $totalUser = 0;
            $userBaruBulanIni = 0;
            $recentUsers = collect();
        }

        $soalKuis = collect();
        try {
            $materiById = $materiList->keyBy(fn ($materi) => $materi->getKey());
            $soalKuis = DB::table('soal')->orderBy('idsoal')->get()->map(function ($soal) use ($materiById) {
                $materiId = $soal->idmateri ?? null;
                $materi = $materiId !== null ? $materiById->get($materiId) : null;
                return [
                    'id' => $soal->idsoal ?? $soal->id ?? null,
                    'materi_id' => $materiId,
                    'materi' => $materi->judul ?? $materi->namamateri ?? 'Materi belum dipilih',
                    'pertanyaan' => $soal->pertanyaan ?? '',
                    'opsi_a' => $soal->pilihan_a ?? '',
                    'opsi_b' => $soal->pilihan_b ?? '',
                    'opsi_c' => $soal->pilihan_c ?? '',
                    'opsi_d' => $soal->pilihan_d ?? '',
                    'kunci' => $soal->jawaban_benar ?? '',
                    'pembahasan' => $soal->pembahasan ?? '',
                ];
            });
        } catch (\Throwable $e) {
            $soalKuis = collect();
        }

        return view('admin.dashboard', compact(
            'materiList',
            'totalMateri',
            'soalKuis',
            'totalUser',
            'userBaruBulanIni',
            'recentUsers'
        ));
    }

    /**
     * Halaman data pelajar: daftar siswa tersinkron dari database.
     */
    public function dataPelajar(): View
    {
        try {
            $totalModul = Materi::count() ?: 6;
        } catch (\Throwable $e) {
            $totalModul = 6;
        }

        try {
            $pelajarList = User::orderByDesc((new User)->getKeyName())->get()->map(function ($user) {
                $modulSelesai = 0;
                $rerataNilai = 0;
                try {
                    $modulSelesai = DB::table('progres_membaca')
                        ->where('iduser', $user->id)
                        ->where('status_selesai', 1)
                        ->count();
                    $avg = DB::table('mengerjakan_kuis')
                        ->where('iduser', $user->id)
                        ->avg('nilai_akhir');
                    if ($avg !== null) {
                        $rerataNilai = (int) round($avg);
                    }
                } catch (\Throwable $e) {
                    // Abaikan jika tabel belum siap
                }

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $user->initials,
                    'modul_selesai' => $modulSelesai,
                    'rerata_nilai' => $rerataNilai,
                    'status' => 'Aktif',
                    'created_at' => $user->created_at,
                ];
            });
        } catch (\Throwable $e) {
            $pelajarList = collect();
        }

        return view('admin.data-pelajar', compact('pelajarList', 'totalModul'));
    }

    /**
     * Halaman evaluasi: menampilkan siswa terpilih (dari Data Pelajar),
     * modul terakhir yang dibaca, rerata nilai, form catatan, dan riwayat evaluasi.
     */
    public function evaluasi(?int $id = null): View
    {
        $siswa = null;
        $modulTerakhir = null;
        $rerataNilai = null;
        $riwayatEvaluasi = collect();

        if ($id !== null) {
            $siswa = User::findOrFail($id);

            $modulTerakhir = ProgresMembaca::namaMateriTerakhir($siswa->id);

            try {
                $avg = DB::table('mengerjakan_kuis')
                    ->where('iduser', $siswa->id)
                    ->avg('nilai_akhir');
                $rerataNilai = $avg !== null ? (int) round($avg) : null;
            } catch (\Throwable $e) {
                $rerataNilai = null;
            }

            try {
                $riwayatEvaluasi = EvaluasiInstruktur::where('iduser', $siswa->id)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get();
            } catch (\Throwable $e) {
                $riwayatEvaluasi = collect();
            }
        }

        return view('admin.evaluasi', compact('siswa', 'modulTerakhir', 'rerataNilai', 'riwayatEvaluasi'));
    }

    /**
     * Menyimpan evaluasi baru untuk satu siswa (riwayat disimpan, siswa melihat yang terbaru).
     */
    public function storeEvaluasi(Request $request, int $id): RedirectResponse
    {
        $siswa = User::findOrFail($id);

        $validated = $request->validate([
            'catatan' => 'required|string|max:5000',
        ]);

        $data = [
            'iduser'  => $siswa->id,
            'idadmin' => $request->user()->id,
            'catatan' => $validated['catatan'],
        ];

        // Tabel di MySQL kamu sudah punya kolom user_id (wajib diisi), jadi ikut diisi.
        if (Schema::hasColumn('evaluasi_instruktur', 'user_id')) {
            $data['user_id'] = $siswa->id;
        }

        EvaluasiInstruktur::create($data);

        return redirect()
            ->route('admin.evaluasi', $siswa->id)
            ->with('success', 'Evaluasi untuk ' . $siswa->name . ' berhasil disimpan.');
    }

    /**
     * Menyimpan materi baru (teks) dari dashboard admin ke tabel `materi`.
     */
    public function storeMateri(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul'     => 'required|string|max:255',
            'kategori'  => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'konten'    => 'required|string',
        ]);

        $data = [];

        if (Schema::hasColumn('materi', 'namamateri')) {
            $data['namamateri'] = $validated['judul'];
        }

        if (Schema::hasColumn('materi', 'judul')) {
            $data['judul'] = $validated['judul'];
        }

        if (Schema::hasColumn('materi', 'kategori')) {
            $data['kategori'] = $validated['kategori'];
        }

        if (Schema::hasColumn('materi', 'konten')) {
            $data['konten'] = $validated['konten'];
        }

        if (Schema::hasColumn('materi', 'deskripsi')) {
            $data['deskripsi'] = $validated['deskripsi'];
        }

        if (Schema::hasColumn('materi', 'created_at')) {
            $data['created_at'] = now();
        }

        if (Schema::hasColumn('materi', 'updated_at')) {
            $data['updated_at'] = now();
        }

        if (empty($data)) {
            $data = [
                'namamateri' => $validated['judul'],
                'kategori'   => $validated['kategori'],
                'deskripsi'  => $validated['deskripsi'],
                'konten'     => $validated['konten'],
                'created_at' => now(),
            ];
        }

        DB::table('materi')->insert($data);

        return redirect()->route('admin.dashboard')->with('success', 'Materi berhasil ditambahkan!');
    }


    /**
     * Memperbarui materi dari menu titik tiga (Edit) di dashboard admin.
     */
    public function updateMateri(Request $request, int $id): RedirectResponse
    {
        $pk = (new Materi)->getKeyName();

        abort_unless(DB::table('materi')->where($pk, $id)->exists(), 404);

        $validator = Validator::make($request->all(), [
            'judul'     => 'required|string|max:255',
            'kategori'  => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'konten'    => 'required|string',
        ]);

        // Tanpa withInput() supaya form "Tambah Materi" tidak ikut terisi data edit.
        if ($validator->fails()) {
            return redirect()->route('admin.dashboard')->withErrors($validator);
        }

        $validated = $validator->validated();
        $data = [];

        if (Schema::hasColumn('materi', 'namamateri')) {
            $data['namamateri'] = $validated['judul'];
        }
        if (Schema::hasColumn('materi', 'judul')) {
            $data['judul'] = $validated['judul'];
        }
        if (Schema::hasColumn('materi', 'kategori')) {
            $data['kategori'] = $validated['kategori'];
        }
        if (Schema::hasColumn('materi', 'konten')) {
            $data['konten'] = $validated['konten'];
        }
        if (Schema::hasColumn('materi', 'deskripsi')) {
            $data['deskripsi'] = $validated['deskripsi'];
        }
        if (Schema::hasColumn('materi', 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::table('materi')->where($pk, $id)->update($data);

        return redirect()->route('admin.dashboard')->with('success', 'Materi berhasil diperbarui!');
    }

    /**
     * Menghapus materi dari menu titik tiga (Hapus).
     * Soal kuis terkait ikut dihapus (soal.idmateri tidak punya foreign key di database),
     * progres baca ikut terhapus lewat ON DELETE CASCADE. Riwayat nilai kuis siswa dibiarkan.
     */
    public function destroyMateri(int $id): RedirectResponse
    {
        $pk = (new Materi)->getKeyName();

        $materi = DB::table('materi')->where($pk, $id)->first();
        abort_unless($materi, 404);

        DB::transaction(function () use ($pk, $id) {
            if (Schema::hasTable('soal') && Schema::hasColumn('soal', 'idmateri')) {
                DB::table('soal')->where('idmateri', $id)->delete();
            }

            DB::table('materi')->where($pk, $id)->delete();
        });

        $judul = $materi->namamateri ?? $materi->judul ?? 'Materi';

        return redirect()->route('admin.dashboard')->with('success', "Materi \"{$judul}\" berhasil dihapus.");
    }

    /** Menyimpan satu soal dan mengaitkannya langsung ke materi terpilih. */
    public function storeSoalKuis(Request $request)
    {
        $validated = $request->validate([
            'materi_id' => ['required', 'integer', 'exists:materi,idmateri'],
            'pertanyaan' => ['required', 'string'],
            'opsi_a' => ['required', 'string', 'max:1000'],
            'opsi_b' => ['required', 'string', 'max:1000'],
            'opsi_c' => ['required', 'string', 'max:1000'],
            'opsi_d' => ['required', 'string', 'max:1000'],
            'kunci_jawaban' => ['required', 'in:A,B,C,D'],
            'pembahasan' => ['required', 'string'],
        ]);

        if (!Schema::hasTable('soal') || !Schema::hasColumn('soal', 'idmateri')) {
            return response()->json(['message' => 'Kolom soal.idmateri belum tersedia. Jalankan migration terlebih dahulu.'], 422);
        }

        $idKuis = DB::table('kuis')->value('idkuis');
        if (!$idKuis) {
            $kuisData = [];
            if (Schema::hasColumn('kuis', 'namakuis')) $kuisData['namakuis'] = 'Kuis Materi EDUSAFE';
            if (Schema::hasColumn('kuis', 'deskripsi')) $kuisData['deskripsi'] = 'Kumpulan soal yang dikelola berdasarkan materi.';
            if (Schema::hasColumn('kuis', 'waktuPengerjaan')) $kuisData['waktuPengerjaan'] = 15;
            if (Schema::hasColumn('kuis', 'created_at')) $kuisData['created_at'] = now();
            $idKuis = DB::table('kuis')->insertGetId($kuisData, 'idkuis');
        }

        $data = [
            'idmateri' => (int) $validated['materi_id'],
            'pertanyaan' => $validated['pertanyaan'],
            'pilihan_a' => $validated['opsi_a'],
            'pilihan_b' => $validated['opsi_b'],
            'pilihan_c' => $validated['opsi_c'],
            'pilihan_d' => $validated['opsi_d'],
            'jawaban_benar' => $validated['kunci_jawaban'],
        ];
        if (Schema::hasColumn('soal', 'idkuis')) $data['idkuis'] = $idKuis;
        if (Schema::hasColumn('soal', 'pembahasan')) $data['pembahasan'] = $validated['pembahasan'];
        if (Schema::hasColumn('soal', 'created_at')) $data['created_at'] = now();

        $id = DB::table('soal')->insertGetId($data, 'idsoal');
        return response()->json(['success' => true, 'message' => 'Soal berhasil disimpan.', 'id' => $id]);
    }

    /** Memperbarui soal yang sudah tersimpan. */
    public function updateSoalKuis(Request $request, int $id)
    {
        $validated = $request->validate([
            'materi_id' => ['required', 'integer', 'exists:materi,idmateri'],
            'pertanyaan' => ['required', 'string'],
            'opsi_a' => ['required', 'string', 'max:1000'],
            'opsi_b' => ['required', 'string', 'max:1000'],
            'opsi_c' => ['required', 'string', 'max:1000'],
            'opsi_d' => ['required', 'string', 'max:1000'],
            'kunci_jawaban' => ['required', 'in:A,B,C,D'],
            'pembahasan' => ['required', 'string'],
        ]);

        $data = [
            'idmateri' => (int) $validated['materi_id'],
            'pertanyaan' => $validated['pertanyaan'],
            'pilihan_a' => $validated['opsi_a'],
            'pilihan_b' => $validated['opsi_b'],
            'pilihan_c' => $validated['opsi_c'],
            'pilihan_d' => $validated['opsi_d'],
            'jawaban_benar' => $validated['kunci_jawaban'],
        ];
        if (Schema::hasColumn('soal', 'pembahasan')) $data['pembahasan'] = $validated['pembahasan'];
        if (Schema::hasColumn('soal', 'updated_at')) $data['updated_at'] = now();

        $updated = DB::table('soal')->where('idsoal', $id)->update($data);
        if (!$updated && !DB::table('soal')->where('idsoal', $id)->exists()) {
            return response()->json(['message' => 'Soal tidak ditemukan.'], 404);
        }
        return response()->json(['success' => true, 'message' => 'Soal berhasil diperbarui.']);
    }

    /** Menghapus soal dari database. */
    public function destroySoalKuis(int $id)
    {
        $deleted = DB::table('soal')->where('idsoal', $id)->delete();
        if (!$deleted) return response()->json(['message' => 'Soal tidak ditemukan.'], 404);
        return response()->json(['success' => true, 'message' => 'Soal berhasil dihapus.']);
    }

    /**
     * Halaman rekapitulasi pembelajaran admin: ringkasan progres modul, durasi belajar, target mingguan, dan riwayat penyelesaian.
     */
    public function rekap(): View
    {
        $totalModul = 0;
        $totalModulSelesai = 0;
        $totalSiswa = 0;

        try {
            $totalModul = Materi::count();
            $totalSiswa = User::where('role', '!=', 'admin')->count() ?: 1;

            if (Schema::hasTable('progres_membaca')) {
                $totalModulSelesai = DB::table('progres_membaca')
                    ->where('status_selesai', 1)
                    ->count();
            }
        } catch (\Throwable $e) {
            $totalModul = 0;
            $totalModulSelesai = 0;
            $totalSiswa = 1;
        }

        // 2. Waktu Belajar Kumulatif Aktual (durasi baca modul + durasi menjawab kuis seluruh siswa)
        $waktuBelajarFormatted = '0j 0m';
        try {
            $totalDetikBaca = 0;
            if (Schema::hasTable('progres_membaca') && Schema::hasColumn('progres_membaca', 'durasi_detik')) {
                $totalDetikBaca = (int) DB::table('progres_membaca')->sum('durasi_detik');
            }

            $totalDetikKuis = 0;
            if (Schema::hasTable('mengerjakan_kuis') && Schema::hasColumn('mengerjakan_kuis', 'durasi_detik')) {
                $totalDetikKuis = (int) DB::table('mengerjakan_kuis')->sum('durasi_detik');
            }

            $totalDetik = $totalDetikBaca + $totalDetikKuis;
            if ($totalDetik > 0 && $totalDetik < 60) {
                $waktuBelajarFormatted = "{$totalDetik} detik";
            } elseif ($totalDetik >= 60 && $totalDetik < 3600) {
                $menit = intdiv($totalDetik, 60);
                $detik = $totalDetik % 60;
                $waktuBelajarFormatted = $detik > 0 ? "{$menit}m {$detik}d" : "{$menit} Menit";
            } else {
                $jam = intdiv($totalDetik, 3600);
                $menit = intdiv($totalDetik % 3600, 60);
                $waktuBelajarFormatted = "{$jam}j {$menit}m";
            }
        } catch (\Throwable $e) {
            $waktuBelajarFormatted = '0j 0m';
        }

        // 3. Target Mingguan (8 Modul)
        $targetMingguan = 8;
        $capaianMingguan = 0;
        try {
            if (Schema::hasTable('progres_membaca')) {
                $capaianMingguan = DB::table('progres_membaca')
                    ->where('status_selesai', 1)
                    ->where('updated_at', '>=', now()->startOfWeek())
                    ->count();

                // Jika minggu ini belum ada penyelesaian baru, ambil dari 7 hari terakhir
                if ($capaianMingguan === 0) {
                    $capaianMingguan = DB::table('progres_membaca')
                        ->where('status_selesai', 1)
                        ->where('updated_at', '>=', now()->subDays(7))
                        ->count();
                }
            }
        } catch (\Throwable $e) {
            $capaianMingguan = 0;
        }

        $persenTarget = $targetMingguan > 0 ? min(100, (int) round(($capaianMingguan / $targetMingguan) * 100)) : 0;
        $statusTarget = 'Baru Dimulai';
        if ($persenTarget >= 100) {
            $statusTarget = 'Target Tercapai';
        } elseif ($persenTarget >= 75) {
            $statusTarget = 'Hampir Selesai';
        } elseif ($persenTarget >= 40) {
            $statusTarget = 'Sedang Berjalan';
        }

        // 4. Data Rekap per Modul (Tingkat Penyelesaian & Status)
        $rekapModul = collect();
        try {
            $materiList = Materi::orderBy((new Materi)->getKeyName())->get();
            $materiPk = (new Materi)->getKeyName();

            $rekapModul = $materiList->map(function ($m) use ($totalSiswa, $materiPk) {
                $mId = $m->{$materiPk} ?? $m->idmateri ?? $m->id;
                $selesai = 0;

                if (Schema::hasTable('progres_membaca')) {
                    $selesai = DB::table('progres_membaca')
                        ->where('idmateri', $mId)
                        ->where('status_selesai', 1)
                        ->count();
                }

                $persen = $totalSiswa > 0 ? min(100, (int) round(($selesai / $totalSiswa) * 100)) : 0;

                if ($selesai >= $totalSiswa && $totalSiswa > 0) {
                    $status = 'Selesai';
                    $statusClass = 'badge-status-green';
                } elseif ($selesai > 0) {
                    $status = 'Berjalan';
                    $statusClass = 'badge-status-blue';
                } else {
                    $status = 'Belum Dimulai';
                    $statusClass = 'badge-status-yellow';
                }

                $durasiDetikModul = 0;
                if (Schema::hasTable('progres_membaca') && Schema::hasColumn('progres_membaca', 'durasi_detik')) {
                    $durasiDetikModul += (int) DB::table('progres_membaca')
                        ->where('idmateri', $mId)
                        ->sum('durasi_detik');
                }
                if (Schema::hasTable('mengerjakan_kuis') && Schema::hasColumn('mengerjakan_kuis', 'durasi_detik') && Schema::hasColumn('mengerjakan_kuis', 'idmateri')) {
                    $durasiDetikModul += (int) DB::table('mengerjakan_kuis')
                        ->where('idmateri', $mId)
                        ->sum('durasi_detik');
                }

                if ($durasiDetikModul <= 0) {
                    $durasi = '-';
                } elseif ($durasiDetikModul < 60) {
                    $durasi = "{$durasiDetikModul} detik";
                } elseif ($durasiDetikModul < 3600) {
                    $mMenit = intdiv($durasiDetikModul, 60);
                    $mDetik = $durasiDetikModul % 60;
                    $durasi = $mDetik > 0 ? "{$mMenit}m {$mDetik}d" : "{$mMenit} Menit";
                } else {
                    $mJam = intdiv($durasiDetikModul, 3600);
                    $mMenit = intdiv($durasiDetikModul % 3600, 60);
                    $durasi = "{$mJam}j {$mMenit}m";
                }

                return (object) [
                    'id' => $mId,
                    'judul' => $m->namamateri ?? $m->judul ?? 'Modul Pembelajaran',
                    'kategori' => $m->kategori ?? 'Cybersecurity Dasar',
                    'durasi' => $durasi,
                    'selesai_count' => $selesai,
                    'total_siswa' => $totalSiswa,
                    'persen' => $persen,
                    'status' => $status,
                    'status_class' => $statusClass,
                ];
            });
        } catch (\Throwable $e) {
            $rekapModul = collect();
        }

        // 5. Riwayat Penyelesaian Modul Siswa (Log Detail Semua Siswa)
        $riwayatSiswa = collect();
        try {
            if (Schema::hasTable('progres_membaca') && Schema::hasTable('materi')) {
                $materiPk = (new Materi)->getKeyName();

                $query = DB::table('progres_membaca')
                    ->join('users', 'progres_membaca.iduser', '=', 'users.id')
                    ->join('materi', 'progres_membaca.idmateri', '=', 'materi.' . $materiPk)
                    ->where('progres_membaca.status_selesai', 1)
                    ->select(
                        'users.id as user_id',
                        'users.name as user_name',
                        'users.email as user_email',
                        'materi.' . $materiPk . ' as materi_id',
                        'materi.namamateri',
                        'materi.kategori',
                        'progres_membaca.updated_at as tanggal_selesai'
                    );

                if (Schema::hasColumn('progres_membaca', 'updated_at')) {
                    $query->orderByDesc('progres_membaca.updated_at');
                }

                $riwayatSiswa = $query->get()->map(function ($item) {
                    $nilai = null;
                    $statusKuis = 'Belum Kuis';

                    if (Schema::hasTable('mengerjakan_kuis')) {
                        $kuisQuery = DB::table('mengerjakan_kuis')
                            ->where('iduser', $item->user_id);

                        if (Schema::hasColumn('mengerjakan_kuis', 'idmateri')) {
                            $kuisQuery->where('idmateri', $item->materi_id);
                        }

                        $kuis = $kuisQuery->orderByDesc('idmengerjakan')->first();

                        if ($kuis) {
                            $nilai = $kuis->nilai_akhir ?? null;
                            $statusKuis = $kuis->status_kelulusan ?? ($nilai >= 70 ? 'LULUS' : 'TIDAK LULUS');
                        }
                    }

                    return (object) [
                        'user_name' => $item->user_name,
                        'user_email' => $item->user_email,
                        'modul' => $item->namamateri ?? 'Modul Pembelajaran',
                        'kategori' => $item->kategori ?? 'Cybersecurity',
                        'tanggal_selesai' => !empty($item->tanggal_selesai) ? date('d M Y, H:i', strtotime($item->tanggal_selesai)) : '-',
                        'nilai' => $nilai,
                        'status_kuis' => $statusKuis,
                    ];
                });
            }
        } catch (\Throwable $e) {
            $riwayatSiswa = collect();
        }

        // 6. Data Lengkap per Mahasiswa untuk Cetak EDUSAFE MEMBER REPORT
        $siswaList = collect();
        $laporanSiswaMap = [];
        try {
            $allSiswa = User::where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 'admin');
            })->orderBy('name')->get();

            $materiAll = Schema::hasTable('materi')
                ? Materi::orderBy((new Materi)->getKeyName())->get()
                : collect();
            $materiPk = (new Materi)->getKeyName();
            $materiById = $materiAll->keyBy(fn ($m) => $m->{$materiPk} ?? $m->idmateri ?? $m->id);

            $soalByMateri = collect();
            if (Schema::hasTable('soal') && Schema::hasColumn('soal', 'idmateri')) {
                $soalByMateri = DB::table('soal')
                    ->orderBy('idsoal')
                    ->get()
                    ->groupBy('idmateri');
            }

            $indonesianMonths = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];

            $shortMonths = [
                '01' => 'Jan', '02' => 'Feb', '03' => 'Mar',
                '04' => 'Apr', '05' => 'Mei', '06' => 'Jun',
                '07' => 'Jul', '08' => 'Agu', '09' => 'Sep',
                '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
            ];

            foreach ($allSiswa as $u) {
                $uId = $u->id;
                $tahunGabung = $u->created_at ? $u->created_at->format('Y') : date('Y');
                $memberId = '#EDU-' . $tahunGabung . '-' . str_pad((string) $uId, 4, '0', STR_PAD_LEFT);
                $joinedAt = $u->created_at
                    ? ($u->created_at->format('d') . ' ' . ($indonesianMonths[$u->created_at->format('m')] ?? $u->created_at->format('M')) . ' ' . $u->created_at->format('Y'))
                    : '-';

                // Progres membaca user
                $progresRows = Schema::hasTable('progres_membaca')
                    ? DB::table('progres_membaca')->where('iduser', $uId)->orderBy('updated_at')->get()
                    : collect();

                $aksesMateri = $progresRows->map(function ($p) use ($materiById, $shortMonths) {
                    $m = $materiById->get($p->idmateri);
                    $judul = $m->namamateri ?? $m->judul ?? ('Modul #' . $p->idmateri);
                    $tgl = '-';
                    if (! empty($p->updated_at)) {
                        $ts = strtotime($p->updated_at);
                        $tgl = date('d', $ts) . ' ' . ($shortMonths[date('m', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
                    }

                    return [
                        'materi_id' => $p->idmateri,
                        'judul' => $judul,
                        'kategori' => $m->kategori ?? 'Cybersecurity',
                        'tanggal' => $tgl,
                        'status' => ((int) ($p->status_selesai ?? 0) === 1) ? 'Selesai' : 'Berjalan',
                    ];
                })->values();

                // Hasil kuis user (dikelompokkan per modul dengan attempt terbaru/terbaik)
                $kuisRows = Schema::hasTable('mengerjakan_kuis')
                    ? DB::table('mengerjakan_kuis')->where('iduser', $uId)->orderBy('idmengerjakan')->get()
                    : collect();

                $hasilKuis = collect();
                if ($kuisRows->isNotEmpty()) {
                    $groupedKuis = Schema::hasColumn('mengerjakan_kuis', 'idmateri')
                        ? $kuisRows->groupBy(fn ($k) => $k->idmateri ?? 0)
                        : collect([0 => $kuisRows]);

                    foreach ($groupedKuis as $mId => $attempts) {
                        $latest = $attempts->last();
                        $m = $materiById->get($mId);
                        $namaModul = $m->namamateri ?? $m->judul ?? ('Modul #' . $mId);
                        $skor = (int) ($latest->nilai_akhir ?? 0);

                        $benarCount = '-';
                        $salahCount = '-';
                        $soalList = $soalByMateri->get($mId);
                        if ($soalList && $soalList->isNotEmpty() && ! empty($latest->jawabanKuis)) {
                            $decoded = json_decode($latest->jawabanKuis, true);
                            if (is_array($decoded)) {
                                $b = 0;
                                $s = 0;
                                foreach ($soalList->values() as $idx => $soalItem) {
                                    $num = $idx + 1;
                                    $ans = $decoded[$num] ?? $decoded[(string) $num] ?? null;
                                    if ($ans !== null && strtoupper((string) $ans) === strtoupper((string) ($soalItem->jawaban_benar ?? ''))) {
                                        $b++;
                                    } else {
                                        $s++;
                                    }
                                }
                                $benarCount = $b;
                                $salahCount = $s;
                            }
                        }

                        $hasilKuis->push([
                            'materi_id' => $mId,
                            'modul' => $namaModul,
                            'benar' => $benarCount,
                            'salah' => $salahCount,
                            'skor' => $skor,
                        ]);
                    }
                }

                $totalMateriSelesai = $progresRows->where('status_selesai', 1)->count();
                $totalKuisUser = $kuisRows->count();
                $rerataKuisUser = $totalKuisUser > 0 ? (int) round((float) $kuisRows->avg('nilai_akhir')) : 0;

                // Waktu belajar aktual siswa
                $detikUser = 0;
                if (Schema::hasColumn('progres_membaca', 'durasi_detik')) {
                    $detikUser += (int) $progresRows->sum('durasi_detik');
                }
                if (Schema::hasTable('mengerjakan_kuis') && Schema::hasColumn('mengerjakan_kuis', 'durasi_detik')) {
                    $detikUser += (int) $kuisRows->sum('durasi_detik');
                }
                if ($detikUser <= 0) {
                    $waktuBelajarUser = '0j 0m';
                } elseif ($detikUser < 60) {
                    $waktuBelajarUser = "{$detikUser} detik";
                } elseif ($detikUser < 3600) {
                    $uMenit = intdiv($detikUser, 60);
                    $uDetik = $detikUser % 60;
                    $waktuBelajarUser = $uDetik > 0 ? "{$uMenit}m {$uDetik}d" : "{$uMenit} Menit";
                } else {
                    $uJam = intdiv($detikUser, 3600);
                    $uMenit = intdiv($detikUser % 3600, 60);
                    $waktuBelajarUser = "{$uJam}j {$uMenit}m";
                }

                // Analisis pemahaman materi berdasarkan skor kuis aktual
                $sortedBySkor = $hasilKuis->sortByDesc('skor')->values();
                $topModul = $sortedBySkor->filter(fn ($x) => $x['skor'] >= 70)->take(2);
                $lowModul = $sortedBySkor->filter(fn ($x) => $x['skor'] < 70)->sortBy('skor')->take(2);

                $palingDipahami = $topModul->isNotEmpty()
                    ? $topModul->map(fn ($x) => "{$x['modul']} (Skor {$x['skor']}%)")->implode(' & ')
                    : ($sortedBySkor->isNotEmpty()
                        ? "{$sortedBySkor->first()['modul']} (Skor {$sortedBySkor->first()['skor']}%)"
                        : 'Belum ada data hasil kuis yang dikerjakan.');

                if ($lowModul->isNotEmpty()) {
                    $kurangDipahami = $lowModul->map(fn ($x) => "{$x['modul']} (Skor {$x['skor']}% - Perlu latihan soal tambahan)")->implode(', ');
                } elseif ($sortedBySkor->isNotEmpty()) {
                    $lowest = $sortedBySkor->last();
                    $kurangDipahami = "{$lowest['modul']} (Skor {$lowest['skor']}% - Skor terendah dibanding modul lain)";
                } else {
                    $kurangDipahami = 'Belum ada kuis evaluasi yang diselesaikan.';
                }

                $completedIds = $progresRows->where('status_selesai', 1)->pluck('idmateri')->all();
                $belumSelesai = $materiAll->filter(fn ($m) => ! in_array($m->{$materiPk} ?? $m->idmateri ?? $m->id, $completedIds, true));
                $perluTambahan = $belumSelesai->isNotEmpty()
                    ? $belumSelesai->take(2)->map(fn ($m) => $m->namamateri ?? $m->judul ?? 'Modul')->implode(' & ') . ' (Belum diselesaikan)'
                    : 'Seluruh modul telah diselesaikan dengan baik.';

                $kategoriList = $aksesMateri->pluck('kategori')->unique()->values()->all();

                $siswaList->push((object) [
                    'id' => $uId,
                    'name' => $u->name,
                    'email' => $u->email,
                ]);

                $laporanSiswaMap[(string) $uId] = [
                    'id' => $uId,
                    'member_id' => $memberId,
                    'name' => $u->name,
                    'email' => $u->email,
                    'joined_at' => $joinedAt,
                    'total_materi_selesai' => $totalMateriSelesai,
                    'total_kuis' => $totalKuisUser,
                    'jumlah_kuis_modul' => $hasilKuis->count(),
                    'waktu_belajar' => $waktuBelajarUser,
                    'rerata_kuis' => $rerataKuisUser,
                    'kategori_diakses' => $kategoriList,
                    'akses_materi' => $aksesMateri->all(),
                    'hasil_kuis' => $hasilKuis->values()->all(),
                    'paling_dipahami' => $palingDipahami,
                    'kurang_dipahami' => $kurangDipahami,
                    'perlu_tambahan' => $perluTambahan,
                ];
            }
        } catch (\Throwable $e) {
            $siswaList = collect();
            $laporanSiswaMap = [];
        }

        return view('admin.rekap', compact(
            'totalModul',
            'totalModulSelesai',
            'totalSiswa',
            'waktuBelajarFormatted',
            'targetMingguan',
            'capaianMingguan',
            'persenTarget',
            'statusTarget',
            'rekapModul',
            'riwayatSiswa',
            'siswaList',
            'laporanSiswaMap'
        ));
    }

    /**
     * Halaman laporan sistem: menampilkan data aktual tingkat kelulusan,
     * modul paling sering dibuka, rerata waktu penyelesaian per modul,
     * serta rekapitulasi aktivitas bulanan.
     */
    public function laporan(): View
    {
        // 1. Data Aktual Tingkat Kelulusan Kuis
        $totalKuis = 0;
        $totalLulus = 0;
        $tingkatKelulusan = 0;
        $kelulusanSubtext = 'Belum ada kuis dikerjakan';

        try {
            if (Schema::hasTable('mengerjakan_kuis')) {
                $totalKuis = DB::table('mengerjakan_kuis')->count();
                $totalLulus = DB::table('mengerjakan_kuis')
                    ->where(function ($q) {
                        $q->where('status_kelulusan', 'LULUS')
                            ->orWhere('nilai_akhir', '>=', 70);
                    })
                    ->count();

                if ($totalKuis > 0) {
                    $tingkatKelulusan = round(($totalLulus / $totalKuis) * 100, 1);
                    $kelulusanSubtext = "Total {$totalLulus} dari {$totalKuis} kuis berhasil lulus";
                }
            }
        } catch (\Throwable $e) {
            $tingkatKelulusan = 0;
            $kelulusanSubtext = 'Belum ada kuis dikerjakan';
        }

        // 2. Modul Paling Populer / Sering Dibuka
        $modulPopulerNama = 'Belum ada data';
        $modulPopulerSubtext = '0 aktivitas tercatat';
        $topMateriId = null;
        $topAktivitasCount = 0;

        try {
            if (Schema::hasTable('progres_membaca')) {
                $topProgres = DB::table('progres_membaca')
                    ->select('idmateri', DB::raw('count(*) as total'))
                    ->groupBy('idmateri')
                    ->orderByDesc('total')
                    ->first();

                if ($topProgres) {
                    $topMateriId = $topProgres->idmateri;
                    $topAktivitasCount = (int) $topProgres->total;
                }
            }

            if (! $topMateriId && Schema::hasTable('mengerjakan_kuis') && Schema::hasColumn('mengerjakan_kuis', 'idmateri')) {
                $topKuis = DB::table('mengerjakan_kuis')
                    ->whereNotNull('idmateri')
                    ->select('idmateri', DB::raw('count(*) as total'))
                    ->groupBy('idmateri')
                    ->orderByDesc('total')
                    ->first();

                if ($topKuis) {
                    $topMateriId = $topKuis->idmateri;
                    $topAktivitasCount = (int) $topKuis->total;
                }
            }

            if ($topMateriId && Schema::hasTable('materi')) {
                $materiPk = (new Materi)->getKeyName();
                $materiPopuler = Materi::where($materiPk, $topMateriId)->first();
                if ($materiPopuler) {
                    $modulPopulerNama = $materiPopuler->namamateri ?? $materiPopuler->judul ?? ('Modul ' . $topMateriId);
                    $modulPopulerSubtext = "Total {$topAktivitasCount} kali dibuka / diselesaikan";
                }
            }
        } catch (\Throwable $e) {
            $modulPopulerNama = 'Belum ada data';
            $modulPopulerSubtext = '0 aktivitas tercatat';
        }

        // 3. Rata-rata Waktu Aktual yang Dibutuhkan untuk Menyelesaikan per Modul (baca + kuis)
        $rerataWaktu = '0 Menit';
        try {
            $totalModulDikerjakan = 0;
            $totalDetikAktual = 0;

            if (Schema::hasTable('progres_membaca')) {
                $totalModulDikerjakan = DB::table('progres_membaca')->where('status_selesai', 1)->count();
                if (Schema::hasColumn('progres_membaca', 'durasi_detik')) {
                    $totalDetikAktual += (int) DB::table('progres_membaca')->sum('durasi_detik');
                }
            }

            $totalKuisDikerjakan = 0;
            if (Schema::hasTable('mengerjakan_kuis')) {
                $totalKuisDikerjakan = DB::table('mengerjakan_kuis')->count();
                if (Schema::hasColumn('mengerjakan_kuis', 'durasi_detik')) {
                    $totalDetikAktual += (int) DB::table('mengerjakan_kuis')->sum('durasi_detik');
                }
            }

            $pembagi = max($totalModulDikerjakan, $totalKuisDikerjakan);
            if ($pembagi > 0 && $totalDetikAktual > 0) {
                $rerataDetik = $totalDetikAktual / $pembagi;
                if ($rerataDetik < 60) {
                    $rerataWaktu = round($rerataDetik) . ' Detik';
                } else {
                    $rerataWaktu = number_format($rerataDetik / 60, 1) . ' Menit';
                }
            }
        } catch (\Throwable $e) {
            $rerataWaktu = '0 Menit';
        }

        // 4. Rekapitulasi Aktivitas Bulanan Aktual
        $rekapBulanan = collect();
        try {
            $monthKeys = collect([now()->format('Y-m')]);

            if (Schema::hasTable('mengerjakan_kuis')) {
                $datesKuis = DB::table('mengerjakan_kuis')
                    ->whereNotNull('tanggal_pengerjaan')
                    ->pluck('tanggal_pengerjaan');
                foreach ($datesKuis as $d) {
                    $monthKeys->push(Carbon::parse($d)->format('Y-m'));
                }
            }

            if (Schema::hasTable('progres_membaca') && Schema::hasColumn('progres_membaca', 'updated_at')) {
                $datesProgres = DB::table('progres_membaca')
                    ->whereNotNull('updated_at')
                    ->pluck('updated_at');
                foreach ($datesProgres as $d) {
                    $monthKeys->push(Carbon::parse($d)->format('Y-m'));
                }
            }

            $datesUser = User::whereNotNull('created_at')->pluck('created_at');
            foreach ($datesUser as $d) {
                $monthKeys->push(Carbon::parse($d)->format('Y-m'));
            }

            $monthKeys = $monthKeys->unique()->sortDesc()->values();
            $currentMonthKey = now()->format('Y-m');

            $indonesianMonths = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];

            $rekapBulanan = $monthKeys->map(function ($key) use ($currentMonthKey, $indonesianMonths) {
                $carbonDate = Carbon::createFromFormat('Y-m', $key)->startOfMonth();
                $startOfMonth = $carbonDate->copy()->startOfMonth();
                $endOfMonth = $carbonDate->copy()->endOfMonth();

                // Nama bulan Indonesia
                [$thn, $bln] = explode('-', $key);
                $namaBulan = ($indonesianMonths[$bln] ?? 'Bulan') . ' ' . $thn;

                // Jumlah keseluruhan user pada bulan tersebut
                $totalUser = User::where('created_at', '<=', $endOfMonth)->count();
                if ($totalUser === 0) {
                    $totalUser = User::count();
                }

                // Kuis yang dikerjakan pada bulan tersebut
                $kuisList = collect();
                if (Schema::hasTable('mengerjakan_kuis')) {
                    $kuisList = DB::table('mengerjakan_kuis')
                        ->whereBetween('tanggal_pengerjaan', [
                            $startOfMonth->toDateTimeString(),
                            $endOfMonth->toDateTimeString(),
                        ])
                        ->get();
                }

                $totalKuis = $kuisList->count();
                $rerataNilai = $totalKuis > 0 ? round((float) $kuisList->avg('nilai_akhir'), 1) : null;

                $isCurrentOrFuture = $key >= $currentMonthKey;
                $statusLabel = $isCurrentOrFuture ? 'Sedang Berjalan' : 'Selesai & Arsip';
                $statusClass = $isCurrentOrFuture ? 'badge-status-blue' : 'badge-status-green';

                return (object) [
                    'bulan_key' => $key,
                    'nama_bulan' => $namaBulan,
                    'total_user' => $totalUser,
                    'total_kuis' => $totalKuis,
                    'rerata_nilai' => $rerataNilai,
                    'status_label' => $statusLabel,
                    'status_class' => $statusClass,
                ];
            });
        } catch (\Throwable $e) {
            $rekapBulanan = collect();
        }

        return view('admin.laporan', compact(
            'tingkatKelulusan',
            'kelulusanSubtext',
            'modulPopulerNama',
            'modulPopulerSubtext',
            'rerataWaktu',
            'rekapBulanan'
        ));
    }
}