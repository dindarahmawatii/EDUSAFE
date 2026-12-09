@extends('layouts.admin')

@section('title', 'EDUSAFE - Rekap Pembelajaran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/admin/rekap.css') }}?v={{ time() }}">
@endpush

@php
    $opsiSiswa = collect($siswaList ?? [])->map(function ($s) {
        $nama = trim((string) ($s->user_name ?? ($s->nama ?? ($s->name ?? ''))));
        return (object) [
            'value' => $nama,
            'label' => $nama,
        ];
    })->filter(fn ($item) => $item->value !== '');

    if ($opsiSiswa->isEmpty()) {
        $opsiSiswa = collect($riwayatSiswa ?? [])
            ->map(function ($r) {
                $nama = trim((string) ($r->user_name ?? ''));
                $email = trim((string) ($r->user_email ?? ''));
                return (object) [
                    'value' => $nama,
                    'label' => $email !== '' ? "{$nama} ({$email})" : $nama,
                ];
            })
            ->filter(fn ($item) => $item->value !== '')
            ->unique('value')
            ->values();
    }
@endphp

@section('content')
<div class="admin-page-wrapper">
    <div class="admin-container">

        <!-- Header Halaman -->
        <div style="margin-bottom: 25px;">
            <h1 class="admin-card-title" style="font-size: 24px; color: #00288A; margin-bottom: 6px;">Rekap Pembelajaran Sistem</h1>
            <p style="color: #64748B; font-size: 14px; margin: 0;">Tinjauan keseluruhan progres modul, total durasi belajar, dan pencapaian target mingguan seluruh siswa.</p>
        </div>

        <!-- 3 Kartu Ringkasan Progres -->
        <div class="admin-stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-label" style="text-transform: uppercase; font-size: 11px;">Total Modul Selesai</span>
                    <div class="stat-icon">📖</div>
                </div>
                <h2 class="stat-value" style="color: #00288A; font-size: 32px;">{{ $totalModulSelesai }} Modul</h2>
                <p style="margin: 6px 0 0 0; font-size: 12px; color: #64748B;">
                    Dari total <strong>{{ $totalModul }}</strong> modul di sistem
                </p>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-label" style="text-transform: uppercase; font-size: 11px;">Waktu Belajar Kumulatif</span>
                    <div class="stat-icon">⏳</div>
                </div>
                <h2 class="stat-value" style="color: #00288A; font-size: 32px;">{{ $waktuBelajarFormatted }}</h2>
                <p style="margin: 6px 0 0 0; font-size: 12px; color: #64748B;">
                    Akumulasi durasi belajar seluruh siswa
                </p>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-label" style="text-transform: uppercase; font-size: 11px;">Target Mingguan</span>
                    <span class="stat-trend" style="color: #00288A;">{{ $persenTarget }}%</span>
                </div>
                <div style="background: #BFDBFE; height: 10px; border-radius: 6px; margin: 12px 0; overflow: hidden;">
                    <div style="background: #00288A; width: {{ $persenTarget }}%; height: 100%; border-radius: 6px; transition: width 0.3s ease;"></div>
                </div>
                <div class="flex-between" style="font-size: 12px; color: #475569; font-weight: 600;">
                    <span>{{ $capaianMingguan }} dari {{ $targetMingguan }} Modul Selesai</span>
                    <span style="color: #00288A; font-weight: 800;">{{ $statusTarget }}</span>
                </div>
            </div>
        </div>

        <!-- Tabel 1: Ringkasan Tingkat Penyelesaian per Modul -->
        <div class="admin-card" style="margin-bottom: 28px;">
            <div class="flex-between" style="margin-bottom: 20px; gap: 12px; flex-wrap: wrap;">
                <div>
                    <h3 class="admin-card-title">Tingkat Penyelesaian per Modul</h3>
                    <p style="color: #64748B; font-size: 13px; margin: 4px 0 0 0;">Persentase penyelesaian modul materi oleh mahasiswa/siswa terdaftar.</p>
                </div>

                <div class="rekap-actions-bar">
                    <button type="button" class="rekap-btn-primary" id="btn-open-rekap-modal">
                        Rekap per Mahasiswa
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Modul Pembelajaran</th>
                            <th>Kategori</th>
                            <th>Durasi Rerata</th>
                            <th>Tingkat Penyelesaian</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapModul as $item)
                            <tr>
                                <td><strong>{{ $item->judul }}</strong></td>
                                <td>{{ $item->kategori }}</td>
                                <td>{{ $item->durasi }}</td>
                                <td>
                                    <strong>{{ $item->persen }}%</strong>
                                    <span style="color: #64748B; font-size: 12px;">({{ $item->selesai_count }} dari {{ $item->total_siswa }} Siswa)</span>
                                </td>
                                <td>
                                    <span class="{{ $item->status_class }}">{{ $item->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="table-empty">Belum ada modul pembelajaran di database.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel 2: Riwayat Penyelesaian Modul Semua Siswa -->
        <div class="admin-card" id="card-riwayat-siswa">
            <div class="flex-between" style="margin-bottom: 20px;">
                <div>
                    <h3 class="admin-card-title">Riwayat Penyelesaian Modul Semua Siswa</h3>
                    <p style="color: #64748B; font-size: 13px; margin: 4px 0 0 0;">Log aktivitas aktual seluruh siswa yang telah menyelesaikan modul beserta hasil kuisnya.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="admin-table" id="tabel-riwayat-siswa">
                    <thead>
                        <tr>
                            <th>Nama Siswa</th>
                            <th>Modul Pembelajaran</th>
                            <th>Kategori</th>
                            <th>Waktu Selesai</th>
                            <th>Nilai Kuis</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatSiswa as $r)
                            <tr class="row-riwayat-siswa" data-siswa-nama="{{ $r->user_name }}">
                                <td>
                                    <strong>{{ $r->user_name }}</strong>
                                    <div style="font-size: 12px; color: #64748B;">{{ $r->user_email }}</div>
                                </td>
                                <td><strong>{{ $r->modul }}</strong></td>
                                <td>{{ $r->kategori }}</td>
                                <td>{{ $r->tanggal_selesai }}</td>
                                <td>
                                    @if($r->nilai !== null)
                                        <strong style="color: #00288A;">{{ $r->nilai }}/100</strong>
                                    @else
                                        <span style="color: #94A3B8;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($r->status_kuis === 'LULUS')
                                        <span class="badge-status-green">Lulus Kuis</span>
                                    @elseif($r->status_kuis === 'TIDAK LULUS')
                                        <span class="badge-status-red">Remedial</span>
                                    @else
                                        <span class="badge-status-blue">Materi Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="table-empty">Belum ada catatan riwayat penyelesaian modul oleh siswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Popup Alur: Rekap -> Cetak -> Pilih Siswa -> Cetak / Batal -> End -->
<div id="rekap-modal" class="rekap-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="rekap-modal-title" hidden>
    <div class="rekap-modal-card">
        <div class="rekap-modal-header">
            <h3 id="rekap-modal-title" class="rekap-modal-title">Rekap per Mahasiswa</h3>
            <button type="button" class="rekap-modal-close" id="btn-close-modal" aria-label="Tutup">×</button>
        </div>

        <!-- Step 1 di Popup: Cetak / Batal -->
        <div id="modal-step-cetak">
            <p class="rekap-modal-desc">
                Lanjutkan untuk memilih siswa dan mencetak riwayat pembelajaran per mahasiswa.
            </p>
            <div class="rekap-modal-footer">
                <button type="button" class="rekap-btn-secondary" id="btn-modal-batal-1">Batal</button>
                <button type="button" class="rekap-btn-primary" id="btn-modal-lanjut-pilih">Cetak</button>
            </div>
        </div>

        <!-- Step 2 di Popup: Pilih Siswa -> Cetak / Batal -->
        <div id="modal-step-pilih-siswa" hidden>
            <p class="rekap-modal-desc">
                Pilih siswa yang ingin dicetak riwayat pembelajarannya.
            </p>
            <div class="rekap-modal-field">
                <label for="modal-select-siswa" class="rekap-modal-label">Pilih Siswa</label>
                <select id="modal-select-siswa" class="rekap-select">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach($opsiSiswa as $siswa)
                        <option value="{{ $siswa->value }}">{{ $siswa->label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="rekap-modal-footer">
                <button type="button" class="rekap-btn-secondary" id="btn-modal-batal-2">Batal</button>
                <button type="button" class="rekap-btn-primary" id="btn-modal-cetak-final" disabled>Cetak</button>
            </div>
        </div>

        <!-- Step 3 di Popup: End -->
        <div id="modal-step-end" hidden>
            <div id="modal-end-text" class="rekap-end-box">End</div>
            <div class="rekap-modal-footer">
                <button type="button" class="rekap-btn-primary" id="btn-modal-end">End</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    document.addEventListener('DOMContentLoaded', function () {
        const btnOpenModal = document.getElementById('btn-open-rekap-modal');
        const modal = document.getElementById('rekap-modal');
        const btnCloseModal = document.getElementById('btn-close-modal');

        const stepCetak = document.getElementById('modal-step-cetak');
        const btnLanjutPilih = document.getElementById('btn-modal-lanjut-pilih');
        const btnBatal1 = document.getElementById('btn-modal-batal-1');

        const stepPilihSiswa = document.getElementById('modal-step-pilih-siswa');
        const selectSiswa = document.getElementById('modal-select-siswa');
        const btnCetakFinal = document.getElementById('btn-modal-cetak-final');
        const btnBatal2 = document.getElementById('btn-modal-batal-2');

        const stepEnd = document.getElementById('modal-step-end');
        const endText = document.getElementById('modal-end-text');
        const btnEnd = document.getElementById('btn-modal-end');

        const rowsSiswa = Array.from(document.querySelectorAll('.row-riwayat-siswa'));

        function tampilkanSemuaBaris() {
            rowsSiswa.forEach((row) => row.classList.remove('row-print-hidden'));
        }

        function filterBarisSiswa(nama) {
            rowsSiswa.forEach((row) => {
                const namaBaris = (row.getAttribute('data-siswa-nama') || '').trim();
                row.classList.toggle('row-print-hidden', namaBaris !== nama);
            });
        }

        function resetModalState() {
            stepCetak.hidden = false;
            stepPilihSiswa.hidden = true;
            stepEnd.hidden = true;
            selectSiswa.value = '';
            btnCetakFinal.disabled = true;
            endText.textContent = 'End';
            tampilkanSemuaBaris();
        }

        function tutupModal() {
            modal.hidden = true;
            resetModalState();
        }

        // 1. Klik "Rekap per Mahasiswa" -> buka popup (tahap Cetak)
        btnOpenModal?.addEventListener('click', function () {
            resetModalState();
            modal.hidden = false;
        });

        // Tombol X & Batal -> tutup popup dan reset
        btnCloseModal?.addEventListener('click', tutupModal);
        btnBatal1?.addEventListener('click', tutupModal);
        btnBatal2?.addEventListener('click', tutupModal);

        modal?.addEventListener('click', function (e) {
            if (e.target === modal) {
                tutupModal();
            }
        });

        // 2. Klik "Cetak" di popup -> pindah ke "Pilih Siswa"
        btnLanjutPilih?.addEventListener('click', function () {
            stepCetak.hidden = true;
            stepPilihSiswa.hidden = false;
            selectSiswa?.focus();
        });

        // 3. Pilih Siswa -> aktifkan tombol "Cetak"
        selectSiswa?.addEventListener('change', function () {
            btnCetakFinal.disabled = !selectSiswa.value;
        });

        // 4. Klik "Cetak" siswa terpilih -> print data siswa -> tampilkan "End"
        btnCetakFinal?.addEventListener('click', function () {
            const nama = selectSiswa.value;
            if (!nama) return;

            filterBarisSiswa(nama);
            window.print();
            tampilkanSemuaBaris();

            stepPilihSiswa.hidden = true;
            stepEnd.hidden = false;
            endText.textContent = `End — Rekap ${nama} selesai diproses.`;
        });

        // 5. Klik "End" -> tutup popup & reset ke awal
        btnEnd?.addEventListener('click', tutupModal);
    });
</script>
@endpush