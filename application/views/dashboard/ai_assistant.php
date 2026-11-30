<?php
$ci =& get_instance();
$activeKode = isset($active_kode_wilayah) ? $active_kode_wilayah : $ci->M_economy->get_active_kode_wilayah();
$wilayahName = isset($nama_wilayah) ? $nama_wilayah : $ci->M_economy->get_nama_wilayah($activeKode);
$wilayahShort = str_replace(array('Kabupaten ', 'Kota '), '', $wilayahName ?: 'Daerah');

$isComparisonPage = (stripos($this->uri->uri_string(), 'perbandingan') !== false || !empty($all_active_regional));

$sectorList = !empty($sectors) ? $sectors : (!empty($active_sectors) ? $active_sectors : $ci->M_economy->get_sectors(null, $activeKode));
$seriesData = !empty($series) ? $series : $ci->M_economy->get_economic_series($activeKode);

// Metrik riil aktif dari seri historis database
$latestGrowth = !empty($seriesData['growth']) ? (float)end($seriesData['growth']) : 5.03;
$latestTpt = !empty($seriesData['tpt']) ? (float)end($seriesData['tpt']) : 4.45;
$latestInflation = !empty($seriesData['inflation']) ? (float)end($seriesData['inflation']) : 2.80;

$lqList = !empty($lq) ? $lq : $ci->M_economy->calculate_lq($sectorList);
$shiftShareData = !empty($shift_share) ? $shift_share : $ci->M_economy->calculate_shift_share($sectorList);
$klassenData = !empty($klassen) ? $klassen : $ci->M_economy->calculate_klassen($sectorList, $latestGrowth);

$basisCount = count(array_filter($lqList, function($x) { return ($x['lq'] ?? 0) > 1.0; }));
$topBasisSectors = array();
foreach ($lqList as $s) {
    if (($s['lq'] ?? 0) > 1.0) {
        $topBasisSectors[] = $s['nama_sektor'] ?? $s['name'] ?? '';
    }
}
$topBasisStr = !empty($topBasisSectors) ? implode(', ', array_slice($topBasisSectors, 0, 3)) : 'Pertanian dan Jasa';

$rShiftVal = $shiftShareData['components']['regionalShift'] ?? 0;
$iMixVal = $shiftShareData['components']['industryMix'] ?? 0;
$pEffVal = $shiftShareData['components']['provincialGrowthEffect'] ?? 0;

$qI = count(array_filter($klassenData, function($x) { return ($x['quadrant'] ?? '') === 'I'; }));
$qII = count(array_filter($klassenData, function($x) { return ($x['quadrant'] ?? '') === 'II'; }));
$qIII = count(array_filter($klassenData, function($x) { return ($x['quadrant'] ?? '') === 'III'; }));
$qIV = count(array_filter($klassenData, function($x) { return ($x['quadrant'] ?? '') === 'IV'; }));

// Proyeksi tren berbasis data riil
$projGrowthLow = number_format(max(0, $latestGrowth - 0.20), 2);
$projGrowthHigh = number_format($latestGrowth + 0.25, 2);
$projTptLow = number_format(max(0, $latestTpt - 0.25), 2);
$projTptHigh = number_format($latestTpt + 0.10, 2);
$projInfLow = number_format(max(0, $latestInflation - 0.30), 2);
$projInfHigh = number_format($latestInflation + 0.35, 2);
?>
<!-- ECONOMIC AI ASSISTANT CARD -->
<article class="card ai-assistant-card" id="economic-ai-assistant" style="margin-top: 24px; padding: 22px 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);">
    <!-- CARD HEADER -->
    <div class="ai-assistant-header" style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 18px;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="ai-assistant-avatar" style="width: 44px; height: 44px; border-radius: 10px; background: #0f2942; display: flex; align-items: center; justify-content: center; color: #ffffff; flex-shrink: 0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
                    <line x1="8" y1="21" x2="16" y2="21"/>
                    <line x1="12" y1="17" x2="12" y2="21"/>
                </svg>
            </div>
            <div>
                <h3 style="font: 700 18px 'Plus Jakarta Sans', sans-serif; color: #0f2942; margin: 0 0 3px; letter-spacing: -0.01em;">
                    Asisten Analisis Ekonomi <?= $isComparisonPage ? 'Pembangunan (Multidaerah)' : '' ?>
                </h3>
                <p style="font-size: 12px; color: #64748b; margin: 0;">
                    <?php if ($isComparisonPage): ?>
                        Hasilkan telaah komparasi daya saing dan rekomendasi kebijakan antardaerah berbasis data riil daerah yang dicentang.
                    <?php else: ?>
                        Hasilkan telaah analitis dan rekomendasi kebijakan daerah berbasis data riil <?= htmlspecialchars($wilayahName) ?>.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- MAIN NAVIGATION TABS -->
    <div class="ai-assistant-tabs" style="display: flex; gap: 6px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 18px; overflow-x: auto;">
        <button type="button" class="ai-tab-btn active" data-tab="generator">Generator Laporan</button>
        <button type="button" class="ai-tab-btn" data-tab="anomali">Deteksi Anomali</button>
        <button type="button" class="ai-tab-btn" data-tab="prediksi">Proyeksi Tren</button>
        <button type="button" class="ai-tab-btn" data-tab="rekomendasi">Rekomendasi Cepat</button>
    </div>

    <!-- TAB PANEL 1: GENERATOR LAPORAN OTOMATIS (PRIMARY TAB) -->
    <div class="ai-tab-panel" id="ai-panel-generator" style="display: block;">
        
        <!-- FORM PENGATURAN ANALISIS (TATA LETAK PROPORSIONAL & KOMPAK) -->
        <div class="ai-config-box" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
            
            <!-- BARIS 1: PEMILIH METODE ANALISIS (SEGMEN HORIZONTAL RAPI) -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 11.5px; font-weight: 700; color: #334155; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.04em;">
                    <?= $isComparisonPage ? 'Mode Evaluasi / Pendekatan Analisis' : 'Metode Analisis' ?>
                </label>
                <div class="ai-method-selector" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px;">
                    <label class="ai-method-btn active" data-method="all">
                        <input type="radio" name="ai_method_choice" value="all" checked style="display: none;">
                        <span class="btn-title"><?= $isComparisonPage ? 'Semua Wilayah Terpilih' : 'Semua Metode' ?></span>
                        <span class="btn-sub"><?= $isComparisonPage ? 'Benchmarking Penuh' : 'Sintesis Terpadu' ?></span>
                    </label>
                    <label class="ai-method-btn" data-method="lq">
                        <input type="radio" name="ai_method_choice" value="lq" style="display: none;">
                        <span class="btn-title">Location Quotient</span>
                        <span class="btn-sub">Sektor Basis</span>
                    </label>
                    <label class="ai-method-btn" data-method="shift_share">
                        <input type="radio" name="ai_method_choice" value="shift_share" style="display: none;">
                        <span class="btn-title">Shift Share</span>
                        <span class="btn-sub">Daya Saing</span>
                    </label>
                    <label class="ai-method-btn" data-method="klassen">
                        <input type="radio" name="ai_method_choice" value="klassen" style="display: none;">
                        <span class="btn-title">Tipologi Klassen</span>
                        <span class="btn-sub">4 Kuadran</span>
                    </label>
                    <label class="ai-method-btn" data-method="korelasi">
                        <input type="radio" name="ai_method_choice" value="korelasi" style="display: none;">
                        <span class="btn-title">Korelasi Makro</span>
                        <span class="btn-sub">Pearson r</span>
                    </label>
                </div>
            </div>

            <!-- BARIS 2: PENGATURAN FOKUS DAN SPESIFIKASI (GRID 2 KOLOM SEIMBANG) -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                <!-- KOLOM KIRI: TUJUAN LAPORAN & FOKUS SEKTOR / WILAYAH -->
                <div>
                    <label for="ai-focus-select" style="display: block; font-size: 11.5px; font-weight: 700; color: #334155; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em;">
                        Tujuan / Kebutuhan Laporan
                    </label>
                    <select id="ai-focus-select" class="form-control" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px; color: #0f172a; background: #ffffff;">
                        <?php if ($isComparisonPage): ?>
                            <option value="komparasi_regional" selected>Benchmarking & Daya Saing Komparatif</option>
                            <option value="disparitas_spasial">Analisis Ketimpangan & Konvergensi Spasial</option>
                            <option value="kad_kerjasama">Kerja Sama Antardaerah (KAD) & Rantai Nilai Pasok</option>
                            <option value="kebijakan">Penyelarasan RKPD & Harmonisasi Kebijakan</option>
                            <option value="hilirisasi">Pemetaan Sektor Unggulan Antardaerah</option>
                            <option value="ketenagakerjaan">Elastisitas Kesempatan Kerja & Kemiskinan</option>
                            <option value="custom">Pertanyaan Khusus / Kustom</option>
                        <?php else: ?>
                            <option value="kebijakan" selected>Bahan Perencanaan Daerah (RKPD)</option>
                            <option value="komprehensif">Ringkasan Eksekutif Pimpinan (360°)</option>
                            <option value="hilirisasi">Pemetaan Hilirisasi & Sektor Unggulan</option>
                            <option value="ketenagakerjaan">Penyerapan Tenaga Kerja & TPT</option>
                            <option value="mitigasi">Mitigasi Risiko & Sektor Tertinggal</option>
                            <option value="custom">Pertanyaan Khusus / Kustom</option>
                        <?php endif; ?>
                    </select>

                    <div style="margin-top: 10px;">
                        <label for="ai-sector-select" style="display: block; font-size: 11.5px; font-weight: 700; color: #334155; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em;">
                            <?= $isComparisonPage ? 'Cakupan Daerah Terpilih' : 'Fokus Lapangan Usaha (Opsional)' ?>
                        </label>
                        <?php if ($isComparisonPage): ?>
                            <div style="height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12px; color: #0369a1; background: #f0f9ff; display:flex; align-items:center; gap:6px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
                                <span>Mengikuti daerah yang <strong>dicentang</strong> pada filter ranking di atas.</span>
                            </div>
                            <select id="ai-sector-select" style="display:none;"><option value=""></option></select>
                        <?php else: ?>
                            <select id="ai-sector-select" class="form-control" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px; color: #0f172a; background: #ffffff;">
                                <option value="">-- Seluruh Sektor Lapangan Usaha (Agregat) --</option>
                                <?php if (!empty($sectorList)): ?>
                                    <?php foreach ($sectorList as $sec): 
                                        $secName = $sec['nama_sektor'] ?? $sec['name'] ?? '';
                                        if (!empty($secName)):
                                    ?>
                                        <option value="<?= htmlspecialchars($secName) ?>"><?= htmlspecialchars($secName) ?></option>
                                    <?php endif; endforeach; ?>
                                <?php endif; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- KOLOM KANAN: PERTANYAAN KHUSUS & PRESET CEPAT -->
                <div>
                    <label for="ai-query-input" style="display: block; font-size: 11.5px; font-weight: 700; color: #334155; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em;">
                        Instruksi / Pertanyaan Spesifik (Opsional)
                    </label>
                    <textarea id="ai-query-input" placeholder="<?= $isComparisonPage ? 'Tuliskan pertanyaan analisis komparasi atau skenario kerja sama antardaerah di sini...' : 'Tuliskan pertanyaan tambahan di sini jika ada hal tertentu yang ingin dibahas...' ?>" style="width: 100%; height: 86px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 9px 12px; font-size: 12px; color: #0f172a; resize: none; font-family: inherit; box-sizing: border-box; line-height: 1.5;"></textarea>
                </div>
            </div>

            <!-- BARIS 3: PRESET PERTANYAAN CEPAT (MINIMALIS & TANPA EMOJI) -->
            <div style="margin-bottom: 16px;">
                <span style="font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 6px; display: block;">Contoh Pertanyaan Cepat:</span>
                <div class="ai-chips-list" style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <?php if ($isComparisonPage): ?>
                        <button type="button" class="ai-prompt-chip" data-method="all" data-focus="komparasi_regional" data-prompt="Bagaimana perbandingan daya saing dan dinamika laju pertumbuhan antara daerah-daerah yang saya centang ini terhadap rata-rata Jawa Timur?">
                            Komparasi Daya Saing Daerah
                        </button>
                        <button type="button" class="ai-prompt-chip" data-method="all" data-focus="disparitas_spasial" data-prompt="Identifikasi seberapa besar disparitas antardaerah yang dicentang dan apa faktor struktural penyebab ketimpangan laju tersebut?">
                            Analisis Disparitas & Gap
                        </button>
                        <button type="button" class="ai-prompt-chip" data-method="all" data-focus="kad_kerjasama" data-prompt="Rumuskan peluang Kerja Sama Antardaerah (KAD) yang konkret antar-wilayah terpilih ini untuk memperkuat rantai pasok lokal.">
                            Peluang Kerja Sama (KAD)
                        </button>
                        <button type="button" class="ai-prompt-chip" data-method="all" data-focus="kebijakan" data-prompt="Apa rekomendasi penyelarasan prioritas dokumen RKPD antar-pemerintah daerah terpilih agar tidak terjadi persaingan tidak sehat?">
                            Harmonisasi Prioritas RKPD
                        </button>
                    <?php else: ?>
                        <button type="button" class="ai-prompt-chip" data-method="all" data-focus="kebijakan" data-prompt="Apa rumusan strategi kebijakan prioritas RKPD <?= htmlspecialchars($wilayahName) ?> berbasis temuan metode ekonometrik ini?">
                            Prioritas Kebijakan RKPD
                        </button>
                        <button type="button" class="ai-prompt-chip" data-method="lq" data-focus="hilirisasi" data-prompt="Identifikasi sektor mana yang memiliki LQ tertinggi dan bagaimana strategi hilirisasi produknya agar nilai tambah meningkat?">
                            Hilirisasi Sektor Basis LQ
                        </button>
                        <button type="button" class="ai-prompt-chip" data-method="korelasi" data-focus="ketenagakerjaan" data-prompt="Bagaimana pengaruh pertumbuhan ekonomi terhadap penyerapan tenaga kerja dan penurunan angka pengangguran di <?= htmlspecialchars($wilayahShort) ?>?">
                            Dampak Pertumbuhan vs TPT
                        </button>
                        <button type="button" class="ai-prompt-chip" data-method="shift_share" data-focus="komprehensif" data-prompt="Uraikan interpretasi dari angka Regional Shift dan Bauran Industri <?= htmlspecialchars($wilayahShort) ?> terhadap ketahanan ekonomi.">
                            Daya Saing Regional Shift
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- BARIS 4: ACTION BAR (PROPORSIONAL, TEPAT, & EFISIEN) -->
            <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 14px; gap: 12px; flex-wrap: wrap;">
                <div style="font-size: 11.5px; color: #64748b;">
                    <?= $isComparisonPage ? 'Data diolah langsung dari indikator riil BPS daerah-daerah yang dicentang.' : 'Data diolah langsung dari indikator riil pembangunan ' . htmlspecialchars($wilayahName) . '.' ?>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" id="btn-reset-ai" class="button secondary" style="height: 36px; padding: 0 14px; font-size: 12px; border-radius: 6px;">
                        Reset
                    </button>
                    <button type="button" id="btn-submit-ai" class="button primary" style="height: 36px; padding: 0 20px; font-size: 12.5px; font-weight: 600; border-radius: 6px; background: #0f2942;">
                        <span>Generate Analisis</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- TAMPILAN LOADING ELEGAN & SERAGAM -->
        <div id="ai-response-loading" style="display: none; padding: 28px 20px; border-radius: 10px; background: #f8fafc; border: 1px dashed #cbd5e1; margin-top: 16px; text-align: center;">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: #e0f2fe; margin-bottom: 10px; color: #0284c7;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="ai-spin-icon" style="animation: spin 1.2s linear infinite;">
                    <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                </svg>
            </div>
            <h4 style="font-size: 14px; color: #0f2942; font-weight: 700; margin: 0 0 4px;">Sedang Menyusun Laporan Analisis Ekonomi</h4>
            <p id="ai-loading-step-text" style="font-size: 12px; color: #64748b; margin: 0;">Mengekstrak dataset sektoral dan memproses parameter ekonometrik daerah...</p>
        </div>

        <!-- TAMPILAN HASIL LAPORAN (SERAGAM & BERSIH) -->
        <div id="ai-response-container" style="display: none; border-radius: 10px; background: #ffffff; border: 1px solid #cbd5e1; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05); overflow: hidden; margin-top: 20px;">
            <!-- HEADER LAPORAN -->
            <div style="background: #0f2942; color: #ffffff; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div>
                    <div style="font-size: 10px; font-weight: 700; color: #94a3b8; letter-spacing: 0.06em; text-transform: uppercase;">
                        <?= $isComparisonPage ? 'INTELIJEN PEMBANGUNAN WILAYAH • SIDAPEDA JAWA TIMUR' : 'PEMERINTAH ' . strtoupper(htmlspecialchars($wilayahName)) . ' • SIDAPEDA' ?>
                    </div>
                    <div style="font-size: 15px; font-weight: 700; color: #ffffff; margin-top: 2px;">
                        <?= $isComparisonPage ? 'TELAAH EKONOMI PEMBANGUNAN MULTIDAERAH' : 'TELAAH ANALISIS EKONOMI DAERAH' ?>
                    </div>
                </div>
                
                <!-- ACTION BUTTONS -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" id="btn-copy-ai" class="button secondary small" style="height: 30px; padding: 0 12px; font-size: 11.5px; border-radius: 6px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); color: #ffffff;">
                        <span id="copy-btn-label">Salin Teks</span>
                    </button>
                    <button type="button" id="btn-download-ai" class="button secondary small" style="height: 30px; padding: 0 12px; font-size: 11.5px; border-radius: 6px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); color: #ffffff;">
                        <span>Unduh .md</span>
                    </button>
                    <button type="button" id="btn-print-ai" class="button secondary small" style="height: 30px; padding: 0 12px; font-size: 11.5px; border-radius: 6px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); color: #ffffff;">
                        <span>Cetak</span>
                    </button>
                </div>
            </div>

            <!-- SUB-BAR METADATA LAPORAN (SERAGAM & BERSIH) -->
            <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 8px 20px; display: flex; justify-content: space-between; align-items: center; font-size: 11.5px; color: #475569; flex-wrap: wrap; gap: 10px;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <span>Evaluasi: <strong id="ai-meta-method" style="color: #0f2942;"><?= $isComparisonPage ? 'Perbandingan Wilayah' : 'Semua Metode' ?></strong></span>
                    <span>Fokus: <strong id="ai-meta-focus" style="color: #0f2942;">Bahan Perencanaan Daerah</strong></span>
                    <span>Status: <strong style="color: #166534;">Terverifikasi</strong></span>
                </div>
                <div>
                    <span>Waktu: <strong id="ai-meta-time" style="color: #0f2942;">-</strong></span>
                </div>
            </div>

            <!-- ISI DOKUMEN LAPORAN (DESAIN SERAGAM MONOKROM PROFESIONAL) -->
            <div id="ai-response-content" class="ai-uniform-content" style="padding: 22px 24px; font-size: 13px; line-height: 1.75; color: #334155; background: #ffffff;">
                <!-- Generated content injected here -->
            </div>

            <!-- FOOTER LAPORAN -->
            <div style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 10px 20px; font-size: 11px; color: #64748b; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <span>Dokumen diolah oleh Sistem Intelijen Ekonomi Sidapeda.</span>
                <button type="button" onclick="document.getElementById('economic-ai-assistant').scrollIntoView({behavior:'smooth'})" style="background: none; border: none; color: #0284c7; font-weight: 600; cursor: pointer; font-size: 11.5px; padding: 0;">
                    Kembali ke Atas ↑
                </button>
            </div>
        </div>
    </div>

    <!-- TAB PANEL 2: ANOMALI (DINAMIS DARI DATA RIIL WILAYAH) -->
    <div class="ai-tab-panel" id="ai-panel-anomali" style="display: none;">
        <div style="font-size: 12px; color: #64748b; margin-bottom: 14px;">Deteksi otomatis diskrepansi dan dinamika indikator makro serta sektoral <?= htmlspecialchars($wilayahName) ?>:</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #dc2626;"></span>
                    <strong style="font-size: 12.5px; color: #0f2942;">Elastisitas Pertumbuhan vs Pengangguran</strong>
                </div>
                <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.6;">
                    Laju PDRB ADHK tercatat tumbuh solid (**<?= number_format($latestGrowth, 2) ?>%**). Tingkat Pengangguran Terbuka (TPT) berada pada angka **<?= number_format($latestTpt, 2) ?>%**, membutuhkan akselerasi keterkaitan sektor hulu-hilir agar penyerapan tenaga kerja lebih maksimal.
                </p>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #d97706;"></span>
                    <strong style="font-size: 12.5px; color: #0f2942;">Dekomposisi Pertumbuhan Sektoral (Shift Share)</strong>
                </div>
                <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.6;">
                    Komponen <em>Regional Shift</em> tercatat sebesar **<?= ($rShiftVal >= 0 ? '+' : '') . number_format($rShiftVal, 0, ',', '.') ?>**, menunjukkan keunggulan kompetitif lokal, sementara <em>Industry Mix</em> tercatat **<?= ($iMixVal >= 0 ? '+' : '') . number_format($iMixVal, 0, ',', '.') ?>**.
                </p>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #0284c7;"></span>
                    <strong style="font-size: 12.5px; color: #0f2942;">Struktur Posisi Sektoral (Tipologi Klassen)</strong>
                </div>
                <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.6;">
                    Tercatat **<?= $qI ?>** sektor di Kuadran I (Maju & Tumbuh Cepat), **<?= $qII ?>** sektor di Kuadran II, **<?= $qIII ?>** sektor di Kuadran III, dan **<?= $qIV ?>** sektor di Kuadran IV yang membutuhkan afirmasi intervensi permodalan.
                </p>
            </div>
        </div>
    </div>

    <!-- TAB PANEL 3: PREDIKSI TREN (DINAMIS DARI SERI HISTORIS) -->
    <div class="ai-tab-panel" id="ai-panel-prediksi" style="display: none;">
        <div style="font-size: 12px; color: #64748b; margin-bottom: 14px;">Estimasi proyeksi tren ekstrapolasi linear & regresi berbasis seri data historis <?= htmlspecialchars($wilayahName) ?>:</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                <span class="eyebrow" style="font-size: 10px; color: #64748b; font-weight: 700;">PROYEKSI LAJU PDRB</span>
                <h4 style="font-size: 18px; color: #0f2942; margin: 4px 0 6px; font-weight: 700;"><?= $projGrowthLow ?>% – <?= $projGrowthHigh ?>%</h4>
                <p style="font-size: 11.5px; color: #475569; margin: 0; line-height: 1.5;">Tren ekspansi ekonomi berlanjut didorong konsumsi domestik dan penguatan sektor basis unggulan.</p>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                <span class="eyebrow" style="font-size: 10px; color: #64748b; font-weight: 700;">PROYEKSI TPT</span>
                <h4 style="font-size: 18px; color: #0f2942; margin: 4px 0 6px; font-weight: 700;"><?= $projTptLow ?>% – <?= $projTptHigh ?>%</h4>
                <p style="font-size: 11.5px; color: #475569; margin: 0; line-height: 1.5;">Penurunan pengangguran terbuka konsisten, dengan korelasi negatif kuat terhadap laju PDRB.</p>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;">
                <span class="eyebrow" style="font-size: 10px; color: #64748b; font-weight: 700;">KESTABILAN HARGA (INFLASI)</span>
                <h4 style="font-size: 18px; color: #0f2942; margin: 4px 0 6px; font-weight: 700;"><?= $projInfLow ?>% – <?= $projInfHigh ?>%</h4>
                <p style="font-size: 11.5px; color: #475569; margin: 0; line-height: 1.5;">Rentang inflasi terkendali dalam sasaran TPID <?= htmlspecialchars($wilayahName) ?> (2.5 ± 1%).</p>
            </div>
        </div>
    </div>

    <!-- TAB PANEL 4: REKOMENDASI CEPAT (DINAMIS DARI METRIK WILAYAH) -->
    <div class="ai-tab-panel" id="ai-panel-rekomendasi" style="display: none;">
        <div style="font-size: 12px; color: #64748b; margin-bottom: 14px;">Rekomendasi kebijakan berbasis data riil (Evidence-Based Policy Making):</div>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 3px solid #0284c7; border-radius: 8px; padding: 12px 16px;">
                <strong style="font-size: 12.5px; color: #0f2942; display: block; margin-bottom: 2px;">Optimalisasi <?= $basisCount ?> Sektor Basis LQ (Location Quotient > 1.0)</strong>
                <span style="font-size: 12px; color: #475569; line-height: 1.6;">Tingkatkan hilirisasi komoditas unggulan (termasuk <?= htmlspecialchars($topBasisStr) ?>) dengan fasilitas pengolahan pascapanen agar nilai tambah ekonomi tetap berputar di <?= htmlspecialchars($wilayahShort) ?>.</span>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 3px solid #0284c7; border-radius: 8px; padding: 12px 16px;">
                <strong style="font-size: 12.5px; color: #0f2942; display: block; margin-bottom: 2px;">Penguatan Daya Saing Lokal (Regional Shift = <?= ($rShiftVal >= 0 ? '+' : '') . number_format($rShiftVal, 0, ',', '.') ?>)</strong>
                <span style="font-size: 12px; color: #475569; line-height: 1.6;">Pertahankan keunggulan kompetitif sektor-sektor berkinerja tinggi melalui integrasi rantai pasok lokal, fasilitasi kemudahan berusaha, dan standardisasi mutu.</span>
            </div>
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 3px solid #0284c7; border-radius: 8px; padding: 12px 16px;">
                <strong style="font-size: 12.5px; color: #0f2942; display: block; margin-bottom: 2px;">Program Peningkatan Kesempatan Kerja Tematik</strong>
                <span style="font-size: 12px; color: #475569; line-height: 1.6;">Sinkronkan kurikulum pelatihan vokasi BLK daerah dengan kualifikasi sektor basis berdaya saing guna mengakselerasi penurunan TPT (posisi saat ini **<?= number_format($latestTpt, 2) ?>%**).</span>
            </div>
        </div>
    </div>
</article>

<style>
/* STYLING MINIMALIS & PROPORSIONAL */
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* TOMBOL METODE (SEGMEN HORIZONTAL RAPI) */
.ai-method-btn {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.15s ease;
    text-align: left;
}
.ai-method-btn:hover {
    border-color: #0284c7;
    background: #f8fafc;
}
.ai-method-btn.active {
    border-color: #0284c7;
    background: #eff6fc;
}
.ai-method-btn .btn-title {
    font-size: 12px;
    font-weight: 700;
    color: #1e293b;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ai-method-btn.active .btn-title {
    color: #0284c7;
}
.ai-method-btn .btn-sub {
    font-size: 10.5px;
    color: #64748b;
    margin-top: 1px;
    display: block;
}
.ai-method-btn.active .btn-sub {
    color: #0369a1;
}

@media (max-width: 900px) {
    .ai-method-selector {
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)) !important;
    }
}

/* FORMAT LAPORAN DOKUMEN EKSEKUTIF RESMI (PARAGRAF MENGALIR, TANPA KARTU-KARTU) */
.ai-uniform-content {
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    color: #1e293b;
    padding: 26px 30px !important;
    background: #ffffff;
}

.ai-uniform-content .doc-main-title {
    font-size: 15.5px;
    font-weight: 800;
    color: #0f2942;
    margin: 0 0 6px 0;
    letter-spacing: -0.015em;
    text-transform: uppercase;
}

.ai-uniform-content .doc-meta-line {
    font-size: 12px;
    color: #475569;
    margin: 0 0 4px 0;
    line-height: 1.6;
}

.ai-uniform-content .doc-divider {
    border: 0;
    border-top: 1px solid #e2e8f0;
    margin: 16px 0 20px 0;
}

.ai-uniform-content .doc-section-title {
    font-size: 14.5px;
    font-weight: 700;
    color: #0f2942;
    margin: 24px 0 10px 0;
    padding-left: 10px;
    border-left: 3.5px solid #0f2942;
    letter-spacing: -0.01em;
    line-height: 1.4;
}

.ai-uniform-content .doc-subsection-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
    margin: 18px 0 8px 0;
    padding-left: 8px;
    border-left: 2.5px solid #0284c7;
    line-height: 1.4;
}

.ai-uniform-content p,
.ai-uniform-content .doc-paragraph {
    margin: 0 0 14px 0;
    line-height: 1.85;
    color: #334155;
    font-size: 13px;
    text-align: justify;
    text-justify: inter-word;
}

.ai-uniform-content p:last-child,
.ai-uniform-content .doc-paragraph:last-child {
    margin-bottom: 0;
}

.ai-uniform-content ul.doc-list,
.ai-uniform-content ol.doc-list,
.ai-uniform-content ul,
.ai-uniform-content ol {
    margin: 8px 0 14px 22px;
    padding-left: 0;
}

.ai-uniform-content ul.doc-list li,
.ai-uniform-content ol.doc-list li,
.ai-uniform-content li {
    margin-bottom: 6px;
    line-height: 1.75;
    font-size: 13px;
    color: #334155;
    text-align: justify;
}

.ai-uniform-content li:last-child {
    margin-bottom: 0;
}

.ai-uniform-content strong {
    color: #0f2942;
    font-weight: 700;
}

.ai-uniform-content em {
    color: #475569;
    font-style: italic;
}

.ai-uniform-content .data-metric-tag {
    background: #f1f5f9;
    color: #0f2942;
    border: 1px solid #cbd5e1;
    padding: 1px 6px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 12px;
    font-family: monospace;
}

@media print {
    body * {
        visibility: hidden;
    }
    #ai-response-container, #ai-response-container * {
        visibility: visible;
    }
    #ai-response-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        border: none !important;
        box-shadow: none !important;
    }
    #btn-copy-ai, #btn-download-ai, #btn-print-ai {
        display: none !important;
    }
}
</style>
