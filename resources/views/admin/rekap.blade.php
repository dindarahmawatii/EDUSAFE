@extends('layouts.admin')

@section('title', 'EDUSAFE - Rekap Pembelajaran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/admin/rekap.css') }}?v={{ time() }}">
@endpush

@php
    $opsiSiswa = collect($siswaList ?? [])->map(function ($s) {
        $nama = trim((string) ($s->name ?? ''));
        $email = trim((string) ($s->email ?? ''));
        return (object) [
            'value' => (string) $s->id,
            'label' => $email !== '' ? "{$nama} ({$email})" : $nama,
        ];
    })->filter(fn ($item) => $item->value !== '' && $item->label !== '');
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

<!-- Lembar Cetak EDUSAFE MEMBER REPORT (Hanya tampil saat print) -->
<section id="member-report-print-sheet" class="member-report-sheet" aria-hidden="true">
    <header class="mr-header">
        <p class="mr-subtitle">EDUSAFE Learning Platform &bull; <em>Digital Safety Education</em></p>
        <h1 class="mr-title">EDUSAFE MEMBER REPORT</h1>
        <div class="mr-meta-pill">
            <span><strong>NAMA USER:</strong> <span id="mr-nama-user">-</span></span>
            <span class="mr-meta-sep">|</span>
            <span><strong>EMAIL USER:</strong> <span id="mr-email-user">-</span></span>
            <span class="mr-meta-sep">|</span>
            <span><strong>MEMBER ID:</strong> <span id="mr-member-id">-</span></span>
        </div>
    </header>

    <div class="mr-top-grid">
        <div>
            <p class="mr-narrative" id="mr-narasi-1"></p>
            <p class="mr-narrative" id="mr-narasi-2"></p>

            <div class="mr-score-hero">
                <div class="mr-score-big" id="mr-skor-besar">0%</div>
                <div class="mr-score-label">SKOR RATA-RATA KUIS</div>
                <div class="mr-score-sub">Tingkat Kelulusan Standar: 70%</div>
            </div>
        </div>

        <div class="mr-chart-card">
            <div class="mr-chart-head">
                <h3 class="mr-chart-title">Grafik Hasil Kuis &amp; Skor per Modul</h3>
                <span class="mr-user-badge" aria-hidden="true">👤</span>
            </div>
            <div class="mr-bar-chart-wrap" id="mr-bar-chart"></div>
            <div class="mr-bar-legend">
                <span class="mr-legend-item"><i class="mr-dot mr-dot-blue"></i> Skor Kuis (%)</span>
                <span class="mr-legend-item"><i class="mr-dot mr-dot-green"></i> Target Kelulusan (70%)</span>
            </div>
        </div>
    </div>

    <hr class="mr-divider">

    <div class="mr-bottom-grid">
        <div>
            <h3 class="mr-section-head">
                <span class="mr-section-icon">📄</span>
                <span>Rekap Akses Materi &amp; Tanggal</span>
            </h3>
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>Materi / Modul</th>
                        <th class="mr-center">Tanggal Akses</th>
                        <th class="mr-center">Status</th>
                    </tr>
                </thead>
                <tbody id="mr-tbody-materi"></tbody>
            </table>

            <h3 class="mr-section-head">
                <span class="mr-section-icon">📋</span>
                <span>Rekap Hasil Kuis Evaluasi</span>
            </h3>
            <table class="mr-table">
                <thead>
                    <tr>
                        <th>Kuis Modul</th>
                        <th class="mr-center">Benar</th>
                        <th class="mr-center">Salah</th>
                        <th class="mr-center">Skor</th>
                    </tr>
                </thead>
                <tbody id="mr-tbody-kuis"></tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: right;">RATA-RATA KUIS:</td>
                        <td class="mr-center" id="mr-tfoot-rerata">0%</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div>
            <h3 class="mr-section-head">
                <span class="mr-section-icon">◔</span>
                <span>Rata-Rata &amp; Distribusi Hasil Belajar</span>
            </h3>
            <div class="mr-donut-box">
                <div id="mr-donut-chart"></div>
                <div class="mr-donut-caption">Skor Rata-Rata Kelulusan</div>
                <div class="mr-donut-sub" id="mr-donut-sub">(Berdasarkan 0 kuis evaluasi)</div>
            </div>

            <div class="mr-analysis-box">
                <h4 class="mr-analysis-title">ANALISIS PEMAHAMAN MATERI</h4>
                <ul class="mr-analysis-list">
                    <li><strong>PALING DIPAHAMI:</strong><br><span id="mr-analisis-paling">-</span></li>
                    <li><strong>KURANG DIPAHAMI:</strong><br><span id="mr-analisis-kurang">-</span></li>
                    <li><strong>PERLU PEMAHAMAN TAMBAHAN:</strong><br><span id="mr-analisis-tambahan">-</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    document.addEventListener('DOMContentLoaded', function () {
        const laporanSiswaMap = @json($laporanSiswaMap ?? []);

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

        function renderBarChart(hasilKuis) {
            const container = document.getElementById('mr-bar-chart');
            container.replaceChildren();

            const svgNS = 'http://www.w3.org/2000/svg';
            const width = 430;
            const height = 195;
            const padLeft = 30;
            const padBottom = 38;
            const padTop = 20;
            const chartH = height - padTop - padBottom;
            const chartW = width - padLeft - 10;

            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
            svg.setAttribute('width', '100%');
            svg.setAttribute('height', '185');

            // Grid lines (0..100)
            [0, 20, 40, 60, 80, 100].forEach(val => {
                const y = padTop + chartH - (val / 100) * chartH;
                const line = document.createElementNS(svgNS, 'line');
                line.setAttribute('x1', padLeft);
                line.setAttribute('y1', y);
                line.setAttribute('x2', width - 10);
                line.setAttribute('y2', y);
                line.setAttribute('stroke', val === 0 ? '#64748B' : '#E2E8F0');
                line.setAttribute('stroke-width', '1');
                svg.appendChild(line);

                const txt = document.createElementNS(svgNS, 'text');
                txt.setAttribute('x', padLeft - 6);
                txt.setAttribute('y', y + 3);
                txt.setAttribute('text-anchor', 'end');
                txt.setAttribute('font-size', '9');
                txt.setAttribute('fill', '#475569');
                txt.textContent = String(val);
                svg.appendChild(txt);
            });

            if (!hasilKuis || hasilKuis.length === 0) {
                const emptyTxt = document.createElementNS(svgNS, 'text');
                emptyTxt.setAttribute('x', width / 2);
                emptyTxt.setAttribute('y', padTop + chartH / 2);
                emptyTxt.setAttribute('text-anchor', 'middle');
                emptyTxt.setAttribute('font-size', '11');
                emptyTxt.setAttribute('fill', '#64748B');
                emptyTxt.textContent = 'Belum ada data kuis evaluasi yang dikerjakan';
                svg.appendChild(emptyTxt);
                container.appendChild(svg);
                return;
            }

            const items = hasilKuis.slice(0, 6);
            const groupW = chartW / items.length;
            const barW = Math.min(20, Math.max(10, (groupW - 14) / 2));

            items.forEach((item, idx) => {
                const centerX = padLeft + idx * groupW + groupW / 2;
                const skor = Math.max(0, Math.min(100, Number(item.skor) || 0));
                const target = 70;

                const hSkor = (skor / 100) * chartH;
                const ySkor = padTop + chartH - hSkor;
                const rectSkor = document.createElementNS(svgNS, 'rect');
                rectSkor.setAttribute('x', centerX - barW - 1);
                rectSkor.setAttribute('y', ySkor);
                rectSkor.setAttribute('width', barW);
                rectSkor.setAttribute('height', hSkor);
                rectSkor.setAttribute('fill', '#0EA5E9');
                rectSkor.setAttribute('rx', '2');
                svg.appendChild(rectSkor);

                const lblSkor = document.createElementNS(svgNS, 'text');
                lblSkor.setAttribute('x', centerX - barW / 2 - 1);
                lblSkor.setAttribute('y', ySkor - 4);
                lblSkor.setAttribute('text-anchor', 'middle');
                lblSkor.setAttribute('font-size', '9');
                lblSkor.setAttribute('font-weight', '700');
                lblSkor.setAttribute('fill', '#0F172A');
                lblSkor.textContent = `${skor}%`;
                svg.appendChild(lblSkor);

                const hTarget = (target / 100) * chartH;
                const yTarget = padTop + chartH - hTarget;
                const rectTarget = document.createElementNS(svgNS, 'rect');
                rectTarget.setAttribute('x', centerX + 1);
                rectTarget.setAttribute('y', yTarget);
                rectTarget.setAttribute('width', barW);
                rectTarget.setAttribute('height', hTarget);
                rectTarget.setAttribute('fill', '#78BE20');
                rectTarget.setAttribute('rx', '2');
                svg.appendChild(rectTarget);

                const rawLabel = String(item.modul || '');
                const shortLabel = rawLabel.length > 14 ? rawLabel.substring(0, 13) + '…' : rawLabel;
                const lblMod = document.createElementNS(svgNS, 'text');
                lblMod.setAttribute('x', centerX);
                lblMod.setAttribute('y', padTop + chartH + 14);
                lblMod.setAttribute('text-anchor', 'middle');
                lblMod.setAttribute('font-size', '8.5');
                lblMod.setAttribute('fill', '#334155');
                lblMod.textContent = shortLabel;
                svg.appendChild(lblMod);
            });

            container.appendChild(svg);
        }

        function renderDonutChart(persen) {
            const container = document.getElementById('mr-donut-chart');
            container.replaceChildren();

            const svgNS = 'http://www.w3.org/2000/svg';
            const size = 136;
            const r = 48;
            const cx = size / 2;
            const cy = size / 2;
            const circumference = 2 * Math.PI * r;
            const pct = Math.max(0, Math.min(100, Number(persen) || 0));
            const dash = (pct / 100) * circumference;

            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('width', String(size));
            svg.setAttribute('height', String(size));
            svg.setAttribute('viewBox', `0 0 ${size} ${size}`);

            const bgCircle = document.createElementNS(svgNS, 'circle');
            bgCircle.setAttribute('cx', cx);
            bgCircle.setAttribute('cy', cy);
            bgCircle.setAttribute('r', r);
            bgCircle.setAttribute('fill', 'none');
            bgCircle.setAttribute('stroke', '#E2E8F0');
            bgCircle.setAttribute('stroke-width', '18');
            svg.appendChild(bgCircle);

            const fgCircle = document.createElementNS(svgNS, 'circle');
            fgCircle.setAttribute('cx', cx);
            fgCircle.setAttribute('cy', cy);
            fgCircle.setAttribute('r', r);
            fgCircle.setAttribute('fill', 'none');
            fgCircle.setAttribute('stroke', '#78BE20');
            fgCircle.setAttribute('stroke-width', '18');
            fgCircle.setAttribute('stroke-dasharray', `${dash} ${circumference}`);
            fgCircle.setAttribute('transform', `rotate(-90 ${cx} ${cy})`);
            svg.appendChild(fgCircle);

            const txt = document.createElementNS(svgNS, 'text');
            txt.setAttribute('x', cx);
            txt.setAttribute('y', cy + 8);
            txt.setAttribute('text-anchor', 'middle');
            txt.setAttribute('font-size', '22');
            txt.setAttribute('font-weight', '900');
            txt.setAttribute('fill', '#65A30D');
            txt.textContent = `${pct}%`;
            svg.appendChild(txt);

            container.appendChild(svg);
        }

        function populateMemberReport(data) {
            document.getElementById('mr-nama-user').textContent = data.name || '-';
            document.getElementById('mr-email-user').textContent = data.email || '-';
            document.getElementById('mr-member-id').textContent = data.member_id || '-';

            document.getElementById('mr-narasi-1').textContent =
                `User ${data.name} bergabung ke EDUSAFE sejak ${data.joined_at}, telah menyelesaikan ${data.total_materi_selesai} materi pembelajaran dan ${data.total_kuis} kuis evaluasi secara berkala.`;

            const kategoriText = (data.kategori_diakses && data.kategori_diakses.length > 0)
                ? data.kategori_diakses.join(', ')
                : 'materi pembelajaran digital';
            document.getElementById('mr-narasi-2').textContent =
                `Berdasarkan aktivitas belajar, ${data.name} aktif mengakses modul ${kategoriText} dengan total waktu belajar aktual ${data.waktu_belajar}.`;

            document.getElementById('mr-skor-besar').textContent = `${data.rerata_kuis ?? 0}%`;

            renderBarChart(data.hasil_kuis || []);
            renderDonutChart(data.rerata_kuis ?? 0);

            document.getElementById('mr-donut-sub').textContent = `(Berdasarkan ${data.total_kuis ?? 0} kuis evaluasi)`;
            document.getElementById('mr-tfoot-rerata').textContent = `${data.rerata_kuis ?? 0}%`;

            // Tabel Rekap Akses Materi & Tanggal
            const tbodyMateri = document.getElementById('mr-tbody-materi');
            tbodyMateri.replaceChildren();
            if (!data.akses_materi || data.akses_materi.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 3;
                td.className = 'mr-center';
                td.textContent = 'Belum ada riwayat akses materi.';
                tr.appendChild(td);
                tbodyMateri.appendChild(tr);
            } else {
                data.akses_materi.forEach(item => {
                    const tr = document.createElement('tr');
                    const tdJudul = document.createElement('td');
                    tdJudul.textContent = item.judul;
                    const tdTgl = document.createElement('td');
                    tdTgl.className = 'mr-center';
                    tdTgl.textContent = item.tanggal;
                    const tdStat = document.createElement('td');
                    tdStat.className = 'mr-center';
                    tdStat.textContent = item.status;
                    tr.append(tdJudul, tdTgl, tdStat);
                    tbodyMateri.appendChild(tr);
                });
            }

            // Tabel Rekap Hasil Kuis Evaluasi
            const tbodyKuis = document.getElementById('mr-tbody-kuis');
            tbodyKuis.replaceChildren();
            if (!data.hasil_kuis || data.hasil_kuis.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 4;
                td.className = 'mr-center';
                td.textContent = 'Belum ada kuis evaluasi yang dikerjakan.';
                tr.appendChild(td);
                tbodyKuis.appendChild(tr);
            } else {
                data.hasil_kuis.forEach(item => {
                    const tr = document.createElement('tr');
                    const tdMod = document.createElement('td');
                    tdMod.textContent = item.modul;
                    const tdB = document.createElement('td');
                    tdB.className = 'mr-center';
                    tdB.textContent = String(item.benar);
                    const tdS = document.createElement('td');
                    tdS.className = 'mr-center';
                    tdS.textContent = String(item.salah);
                    const tdSkor = document.createElement('td');
                    tdSkor.className = 'mr-center';
                    tdSkor.textContent = `${item.skor}%`;
                    tr.append(tdMod, tdB, tdS, tdSkor);
                    tbodyKuis.appendChild(tr);
                });
            }

            document.getElementById('mr-analisis-paling').textContent = data.paling_dipahami || '-';
            document.getElementById('mr-analisis-kurang').textContent = data.kurang_dipahami || '-';
            document.getElementById('mr-analisis-tambahan').textContent = data.perlu_tambahan || '-';
        }

        function resetModalState() {
            stepCetak.hidden = false;
            stepPilihSiswa.hidden = true;
            stepEnd.hidden = true;
            selectSiswa.value = '';
            btnCetakFinal.disabled = true;
            endText.textContent = 'End';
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

        // 4. Klik "Cetak" siswa terpilih -> isi EDUSAFE MEMBER REPORT -> print -> tampilkan "End"
        btnCetakFinal?.addEventListener('click', function () {
            const userId = selectSiswa.value;
            const data = laporanSiswaMap[String(userId)];
            if (!data) return;

            populateMemberReport(data);
            window.print();

            stepPilihSiswa.hidden = true;
            stepEnd.hidden = false;
            endText.textContent = `End — Rekap ${data.name} selesai diproses.`;
        });

        // 5. Klik "End" -> tutup popup & reset ke awal
        btnEnd?.addEventListener('click', tutupModal);
    });
</script>
@endpush