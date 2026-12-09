@extends('layouts.siswa')

@section('title', 'Evaluasi Performa - EduQuiz')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/siswa/evaluasi.css') }}?v={{ time() }}">
@endpush

@section('content')
<div class="evaluasi-page-wrapper">
    <div class="evaluasi-container">
        
        <!-- Header Halaman -->
        <div class="evaluasi-header">
            <h1 class="evaluasi-main-title">Evaluasi Performa Pengguna</h1>
            <p class="evaluasi-main-desc">Berikut adalah penilaian dan umpan balik profesional dari instruktur mengenai perkembangan akademik Anda.</p>
        </div>

        <!-- Top Profile & Summary Card -->
        <div class="eval-profile-card">
            <div class="profile-left">
                <div class="profile-avatar">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </div>
                <div>
                    <div class="profile-name-row">
                        <h3 class="profile-name">{{ Auth::user()?->name ?? 'Rizky Pratama' }}</h3>
                        <span class="badge-active">ACTIVE SCHOLAR</span>
                    </div>
                    <p class="profile-meta">ID: <strong>EDU-{{ str_pad((string)(Auth::id() ?? 1), 4, '0', STR_PAD_LEFT) }}</strong> • Modul Terakhir: <strong>{{ $modulTerakhir ?? 'Belum ada modul yang dibaca' }}</strong></p>
                </div>
            </div>

            <div class="profile-stats-right">
                <div class="stat-box">
                    <span class="stat-value">{{ $rerataKuis ?? 0 }}%</span>
                    <span class="stat-label">RERATA KUIS</span>
                </div>
                <div class="stat-box">
                    <span class="stat-value">{{ $materiSelesai ?? 0 }}/{{ $totalMateri ?? 6 }}</span>
                    <span class="stat-label">MODUL SELESAI</span>
                </div>
                <div class="stat-box">
                    <span class="stat-value">{{ $predikat ?? 'A' }}</span>
                    <span class="stat-label">PREDIKAT</span>
                </div>
            </div>
        </div>

        <!-- Main Grid: Statistik Belajar Terakhir & Catatan Instruktur (Kiri - Kanan) -->
        <div class="eval-grid-main">
            
            <!-- Kolom Kiri: Statistik Belajar Terakhir -->
            <div class="eval-card statistik-card">
                <h3 class="card-section-title">STATISTIK BELAJAR TERAKHIR</h3>
                
                <div class="stat-list">
                    <div class="stat-row-item">
                        <div class="stat-row-left">
                            <span class="stat-icon-box">📊</span>
                            <span>{{ $kuisTerakhirLabel ?? 'Kuis Terakhir' }}</span>
                        </div>
                        <strong>{{ $kuisTerakhirSkor ?? '-' }}</strong>
                    </div>

                    <div class="stat-row-item">
                        <div class="stat-row-left">
                            <span class="stat-icon-box">⏱️</span>
                            <span>Waktu Belajar</span>
                        </div>
                        <strong>{{ $waktuBelajarFormatted ?? '0j 0m' }}</strong>
                    </div>

                    <div class="stat-row-item">
                        <div class="stat-row-left">
                            <span class="stat-icon-box">🎯</span>
                            <span>Penyelesaian</span>
                        </div>
                        <strong>{{ $persenPenyelesaian ?? 0 }}%</strong>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Catatan Instruktur -->
            <div class="eval-card catatan-card">
                <h3 class="card-section-title flex-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    Catatan Instruktur & Rekomendasi
                </h3>
                <p class="catatan-desc-label">Berikan detail mendalam mengenai kelebihan dan area yang perlu difokuskan.</p>
                
                <div class="catatan-box-view">
                    @if(! empty($evaluasiInstruktur))
                        <p style="white-space: pre-line;"><em>"{{ $evaluasiInstruktur->catatan }}"</em></p>
                        <p style="margin-top: 10px; font-size: 11px; opacity: .7;">Diperbarui {{ optional($evaluasiInstruktur->created_at)->format('d M Y, H:i') }}</p>
                    @else
                        <p><em>Belum ada catatan dari instruktur.</em></p>
                    @endif
                </div>
            </div>

        </div>

    </div>
</div>
@endsection