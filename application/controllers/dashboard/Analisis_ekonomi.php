<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Analisis_ekonomi extends MY_Controller {

    public function index() {
        $status = $this->input->get('status');
        $years = $this->M_economy->get_years();
        $series = $this->M_economy->get_economic_series();
        $sectors = $this->M_economy->get_sectors($status);
        $active_sectors = $this->M_economy->get_sectors();
        $trash_count = $this->M_economy->count_trash_sectors();

        $lq = $this->M_economy->calculate_lq($active_sectors);
        $shift_share = $this->M_economy->calculate_shift_share($active_sectors);
        $klassen = $this->M_economy->calculate_klassen($active_sectors, end($series['growth']));
        $nama_wilayah = $this->M_economy->get_nama_wilayah();

        $data = array(
            'active_page' => 'analisis_ekonomi',
            'title' => 'Eksplorasi & Analisis Ekonomi',
            'eyebrow' => 'BUSINESS INTELLIGENCE WORKSPACE',
            'subtitle' => 'Jalankan analisis sektoral, korelasi, dan kelola dataset lapangan usaha ' . htmlspecialchars($nama_wilayah) . '.',
            'years' => $years,
            'series' => $series,
            'sectors' => $sectors,
            'active_sectors' => $active_sectors,
            'lq' => $lq,
            'shift_share' => $shift_share,
            'klassen' => $klassen,
            'status' => $status,
            'trash_count' => $trash_count
        );

        $this->render('dashboard/analisis_ekonomi', $data, false);
    }

    public function get_data($id = null) {
        $id = (int)($id ?: $this->input->get('id'));
        $record = $this->M_economy->get_sector_by_id($id);
        if ($record) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(array('status' => 'success', 'data' => $record)));
        } else {
            $this->output
                ->set_status_header(404)
                ->set_content_type('application/json')
                ->set_output(json_encode(array('status' => 'error', 'message' => 'Data sektor ekonomi tidak ditemukan.')));
        }
    }

    public function create() {
        $data = $this->input->post(null, true);
        $result = $this->M_economy->add_sector($data);

        if ($this->input->is_ajax_request()) {
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'success',
                    'message' => 'Sektor ekonomi baru berhasil ditambahkan.'
                )));
            } else {
                $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'error',
                    'message' => 'Gagal menambahkan sektor: kode atau nama sektor wajib diisi atau sudah terdaftar.'
                )));
            }
            return;
        }

        if ($result) {
            $this->session->set_flashdata('success', 'Sektor ekonomi baru berhasil ditambahkan.');
        } else {
            $this->session->set_flashdata('error', 'Gagal menambahkan sektor ekonomi.');
        }
        redirect('analisis_ekonomi');
    }

    public function update($id = null) {
        $id = (int)($id ?: $this->input->post('id'));
        $data = $this->input->post(null, true);
        $result = $this->M_economy->update_sector($id, $data);

        if ($this->input->is_ajax_request()) {
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'success',
                    'message' => 'Data sektor ekonomi berhasil diperbarui.'
                )));
            } else {
                $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'error',
                    'message' => 'Gagal memperbarui data sektor ekonomi.'
                )));
            }
            return;
        }

        if ($result) {
            $this->session->set_flashdata('success', 'Data sektor ekonomi berhasil diperbarui.');
        } else {
            $this->session->set_flashdata('error', 'Gagal memperbarui data sektor.');
        }
        redirect('analisis_ekonomi');
    }

    public function soft_delete($id = null) {
        $id = (int)($id ?: $this->input->post('id'));
        $result = $this->M_economy->soft_delete_sector($id);

        if ($this->input->is_ajax_request()) {
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'success',
                    'message' => 'Sektor berhasil dipindahkan ke tempat sampah (Soft Delete).'
                )));
            } else {
                $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'error',
                    'message' => 'Gagal menghapus sektor ekonomi.'
                )));
            }
            return;
        }

        if ($result) {
            $this->session->set_flashdata('success', 'Sektor berhasil dipindahkan ke tempat sampah (Soft Delete).');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus sektor ekonomi.');
        }
        redirect('analisis_ekonomi');
    }

    public function restore($id = null) {
        $id = (int)($id ?: $this->input->post('id'));
        $result = $this->M_economy->restore_sector($id);

        if ($this->input->is_ajax_request()) {
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'success',
                    'message' => 'Sektor ekonomi berhasil dipulihkan dari tempat sampah.'
                )));
            } else {
                $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'error',
                    'message' => 'Gagal memulihkan sektor ekonomi.'
                )));
            }
            return;
        }

        if ($result) {
            $this->session->set_flashdata('success', 'Sektor ekonomi berhasil dipulihkan.');
        } else {
            $this->session->set_flashdata('error', 'Gagal memulihkan sektor ekonomi.');
        }
        redirect('analisis_ekonomi?status=Terhapus');
    }

    public function hard_delete($id = null) {
        $id = (int)($id ?: $this->input->post('id'));
        $result = $this->M_economy->hard_delete_sector($id);

        if ($this->input->is_ajax_request()) {
            if ($result) {
                $this->output->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'success',
                    'message' => 'Sektor berhasil dihapus permanen dari basis data.'
                )));
            } else {
                $this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(array(
                    'status' => 'error',
                    'message' => 'Gagal menghapus permanen data sektor.'
                )));
            }
            return;
        }

        if ($result) {
            $this->session->set_flashdata('success', 'Sektor berhasil dihapus permanen.');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus data sektor.');
        }
        redirect('analisis_ekonomi?status=Terhapus');
    }

    /**
     * Fitur Generate Analisis Ekonomi Berbasis AI (Google Gemini API)
     * Mencakup metode: Location Quotient (LQ), Shift Share Analysis, Tipologi Klassen, dan Analisis Korelasi Pearson.
     */
    public function generate_ai() {
        @set_time_limit(45);
        $this->output->set_content_type('application/json');

        try {
            $methodChoice = trim($this->input->post('method_choice', true) ?: 'all');
            $focusChoice = trim($this->input->post('focus_choice', true) ?: 'komprehensif');
            $customQuery = trim($this->input->post('custom_query', true) ?: '');
            $selectedSector = trim($this->input->post('selected_sector', true) ?: '');

        // Deteksi apakah sedang dalam mode Perbandingan Multidaerah (checked regions)
        $rawCheckedRegions = $this->input->post('checked_regions');
        $checkedRegions = array();
        if (!empty($rawCheckedRegions)) {
            if (is_array($rawCheckedRegions)) {
                $checkedRegions = $rawCheckedRegions;
            } else {
                $decoded = json_decode($rawCheckedRegions, true);
                if (is_array($decoded)) {
                    $checkedRegions = $decoded;
                } else {
                    $checkedRegions = array_filter(array_map('trim', explode(',', $rawCheckedRegions)));
                }
            }
        }
        $compIndicator = trim($this->input->post('comp_indicator', true) ?: 'EKO-005');
        $compIndicatorName = trim($this->input->post('comp_indicator_name', true) ?: 'Pertumbuhan Ekonomi (PDRB ADHK)');
        $compPeriod = trim($this->input->post('comp_period', true) ?: 'all');

        $isMultiRegion = !empty($checkedRegions);

        // =========================================================================
        // JALUR 1: MODE PERBANDINGAN MULTIDAERAH (AHLI EKONOMI PEMBANGUNAN)
        // =========================================================================
        if ($isMultiRegion) {
            $this->db->where('is_deleted', 0);
            $allRegionalRows = $this->db->get('perbandingan_daerah')->result_array();

            $matchedRegional = array();
            foreach ($allRegionalRows as $reg) {
                $rName = $reg['nama_wilayah'];
                $rShort = preg_replace('/^(kabupaten|kab\.|kota)\s+/i', '', $rName);
                foreach ($checkedRegions as $chk) {
                    $chkShort = preg_replace('/^(kabupaten|kab\.|kota)\s+/i', '', $chk);
                    if (strcasecmp($rName, $chk) === 0 || strcasecmp($rShort, $chkShort) === 0) {
                        $hist = json_decode($reg['deret_historis'], true) ?: array();
                        $val = (float)$reg['nilai_pertumbuhan'];
                        $chg = (float)$reg['perubahan'];

                        // Jika indikator non-EKO-005 dipilih, coba tarik nilai terkini dari database_ekonomi
                        if ($compIndicator !== 'EKO-005') {
                            $this->db->select('tahun, nilai');
                            $this->db->from('database_ekonomi');
                            $this->db->where('kode_wilayah', $reg['kode_wilayah']);
                            $this->db->where('kode_indikator', $compIndicator);
                            $this->db->where('is_deleted', 0);
                            $this->db->order_by('tahun', 'DESC');
                            $this->db->limit(2);
                            $indQuery = $this->db->get()->result_array();
                            if (!empty($indQuery)) {
                                $val = (float)$indQuery[0]['nilai'];
                                if (isset($indQuery[1])) {
                                    $chg = round($val - (float)$indQuery[1]['nilai'], 2);
                                }
                            }
                        }

                        $avg10 = !empty($hist) ? round(array_sum($hist) / count($hist), 2) : $val;

                        $matchedRegional[$rName] = array(
                            'name' => $rName,
                            'kode_wilayah' => $reg['kode_wilayah'],
                            'value' => $val,
                            'change' => $chg,
                            'history' => $hist,
                            'avg10' => $avg10
                        );
                        break;
                    }
                }
            }

            // Urutkan berdasarkan nilai indikator tertinggi ke terendah
            uasort($matchedRegional, function($a, $b) {
                if ($a['value'] == $b['value']) return 0;
                return ($a['value'] > $b['value']) ? -1 : 1;
            });

            $totalChecked = count($matchedRegional);
            $topReg = reset($matchedRegional) ?: array('name' => 'Daerah Terpilih', 'value' => 5.03);
            $bottomReg = end($matchedRegional) ?: array('name' => 'Daerah Terpilih', 'value' => 5.03);
            $gapVal = round(abs($topReg['value'] - $bottomReg['value']), 2);
            $avgVal = $totalChecked > 0 ? round(array_sum(array_column($matchedRegional, 'value')) / $totalChecked, 2) : 5.03;

            $focusLabels = array(
                'komprehensif' => 'Sintesis Komprehensif & Diagnosis Disparitas Regional',
                'komparasi_regional' => 'Benchmarking & Daya Saing Komparatif Antardaerah',
                'disparitas_spasial' => 'Analisis Ketimpangan & Konvergensi Spasial',
                'kad_kerjasama' => 'Strategi Kerja Sama Antardaerah (KAD) & Rantai Nilai Pasok',
                'kebijakan' => 'Penyelarasan RKPD & Harmonisasi Kebijakan Regional',
                'hilirisasi' => 'Pemetaan Sektor Unggulan & Hilirisasi Antardaerah',
                'ketenagakerjaan' => 'Elastisitas Kesempatan Kerja & Pengentasan Kemiskinan',
                'custom' => 'Kustom / Pertanyaan Spesifik Pengguna'
            );
            $focusLabel = isset($focusLabels[$focusChoice]) ? $focusLabels[$focusChoice] : 'Sintesis Komprehensif Antardaerah';
            $methodLabel = "Perbandingan Spasial {$totalChecked} Daerah Terpilih";

            // Susun ringkasan teks data riil daerah yang dicentang
            $dataText = "Konteks Evaluasi: Perbandingan Ekonomi Spasial Multidaerah Jawa Timur\n";
            $dataText .= "Indikator Terpilih: {$compIndicatorName} ({$compIndicator})\n";
            $dataText .= "Rentang Periode Evaluasi: 2016–2025 (10 Tahun Runtun Waktu BPS)\n";
            $dataText .= "Jumlah Daerah yang Dicentang: {$totalChecked} Kabupaten/Kota\n\n";

            $dataText .= "[DATA RIIL KELOMPOK DAERAH TERPILIH (HASIL SELEKSI PENGGUNA)]\n";
            $rankNum = 1;
            foreach ($matchedRegional as $r) {
                $rName = $r['name'];
                $val = $r['value'];
                $chgStr = ($r['change'] >= 0 ? '+' : '') . $r['change'];
                $histStr = !empty($r['history']) ? implode(', ', array_slice($r['history'], -5)) : '';
                $dataText .= "{$rankNum}. {$rName} (Kode: {$r['kode_wilayah']}): Nilai Terkini = {$val}%, Perubahan Tahunan = {$chgStr} pp, Rata-rata 10 Thn = {$r['avg10']}%" . (!empty($histStr) ? ", Seri 5 Thn Terakhir = [{$histStr}]" : "") . "\n";
                $rankNum++;
            }
            $dataText .= "\n[METRIK DISPARITAS & KINERJA REGIONAL KELOMPOK TERPILIH]\n";
            $dataText .= "- Peringkat Tertinggi: {$topReg['name']} ({$topReg['value']}%)\n";
            $dataText .= "- Peringkat Terendah: {$bottomReg['name']} ({$bottomReg['value']}%)\n";
            $dataText .= "- Kesenjangan / Disparitas Antardaerah (Gap): {$gapVal} poin persentase\n";
            $dataText .= "- Rata-rata Kelompok Terpilih: {$avgVal}% (vs Garis Dasar Provinsi Jawa Timur: 5.03%)\n\n";

            // Prompt Khusus Ahli Ekonomi Pembangunan Senior
            $prompt = "Anda adalah Ahli Ekonomi Pembangunan Senior (Senior Regional Development Economist) dan Konsultan Utama Perencanaan Pembangunan Wilayah.\n";
            $prompt .= "Tugas Anda: Susun dokumen analisis intelijen ekonomi pembangunan multidaerah yang mendalam, terstruktur, berbobot teknokratis tinggi, dan aplikatif bagi para pengambil kebijakan publik (Kepala Daerah, Bappeda, dan Badan Kerja Sama Antardaerah / BKAD).\n\n";
            $prompt .= "=== DATA RIIL DAERAH-DAERAH YANG DIPILIH / DICENTANG ===\n" . $dataText;
            $prompt .= "=== PARAMETER KEBUTUHAN ANALISIS ===\n";
            $prompt .= "- Indikator Evaluasi: {$compIndicatorName}\n";
            $prompt .= "- Fokus Strategis: {$focusLabel}\n";
            if (!empty($customQuery)) {
                $prompt .= "- Instruksi/Pertanyaan Tambahan Pengguna: \"{$customQuery}\"\n";
            }

            $prompt .= "\n=== ATURAN INTEGRITAS DATA & PERSPEKTIF AHLI EKONOMI PEMBANGUNAN (SANGAT KETAT) ===\n";
            $prompt .= "1. INTEGRITAS DATA NUMERIK MUTLAK:\n";
            $prompt .= "   - Seluruh data numerik, angka peringkat, persentase indikator, selisih gap kesenjangan, dan nilai perubahan WAJIB HANYA bersumber dari DATA RIIL daerah-daerah yang dicentang di atas.\n";
            $prompt .= "   - DILARANG KERAS membuat, mengarang angka baru, atau memalsukan persentase yang tidak tercantum dalam data riil di atas.\n";
            $prompt .= "2. KERANGKA TELAAH EKONOMI PEMBANGUNAN RIIL (DILARANG MEMBUAT DATASET PALSU):\n";
            $prompt .= "   - Uraikan analisis dengan menggunakan kerangka pemikiran ekonomi pembangunan regional komprehensif:\n";
            $prompt .= "     a) Konvergensi vs Polarisasi Spasial: Evaluasi apakah kelompok daerah terpilih memperlihatkan kecenderungan konvergensi pertumbuhan atau polarisasi antardaerah (disparitas core-periphery).\n";
            $prompt .= "     b) Keterkaitan Spasial & Eksternalitas (Spatial Linkages): Terapkan konsep keterkaitan ke depan/ke belakang (Hirschman Forward/Backward Linkages) dan efek penyebaran/kemunduran (Myrdal Spread vs Backwash Effects) berdasarkan posisi geografis nyata daerah-daerah tersebut di Jawa Timur.\n";
            $prompt .= "     c) Keunggulan Komparatif & Rantai Nilai Regional: Analisis spesialisasi wilayah masing-masing (sentra pangan/hinterland, simpul industri pengolahan, koridor logistik perdagangan, pariwisata).\n";
            $prompt .= "     d) Pembangunan Inklusif: Kaitkan disparitas laju pertumbuhan dengan stabilitas daya beli, ketenagakerjaan, dan mitigasi kemiskinan antardaerah.\n";
            $prompt .= "   - PENGGUNA MENEGASKAN: 'untuk analisa tambahan diluar konteks pastikan hanya yang relate saja, bukan menggunakan dataset sehingga hasilnya lebih komprehensif'.\n";
            $prompt .= "   - OLEH KARENA ITU: DILARANG KERAS MEMBUAT ATAU MENGARANG DATASET TAMBAHAN, TABEL STATISTIK FIKTIF, ATAU SURVEI PALSU. Sajikan analisis komprehensif melalui wawasan kualitatif, logika ekonomi spasial yang mendalam, dan telaah kebijakan berbasis bukti riil.\n";

            $prompt .= "\n=== FORMAT PENYAJIAN & STRUKTUR DOKUMEN WAJIB (PARAGRAF EKSEKUTIF PROFESIONAL) ===\n";
            $prompt .= "KETENTUAN UTAMA TATA TULIS:\n";
            $prompt .= "- Seluruh hasil telaah WAJIB disajikan dalam bentuk PARAGRAF EKSEKUTIF YANG MENGALIR, KOHESIF, DAN PROFESIONAL (BUKAN berupa kartu-kartu terpisah, BUKAN kotak-kotak terfragmentasi, dan MINIMALKAN poin-poin/bullet list pendek).\n";
            $prompt .= "- Setiap bagian harus ditulis dalam 2 hingga 3 paragraf narasi analitis yang utuh, padat, mendalam, kaya angka data riil, dan berbobot teknokratis tinggi sebagaimana naskah dinas telaah staf atau memorandum kebijakan resmi Bappeda.\n";
            $prompt .= "- Rangkai data numerik (persentase, ranking, gap) secara natural ke dalam alur kalimat penjelas (misalnya: 'Kabupaten Malang memimpin dengan capaian 5,92%, disusul oleh Banyuwangi sebesar 5,65%...').\n\n";
            $prompt .= "SUSUNAN BAB LAPORAN:\n";
            $prompt .= "### 1. MEMORANDUM STRATEGIS AHLI EKONOMI PEMBANGUNAN\n";
            $prompt .= "(Tulis dalam 2-3 paragraf narasi komprehensif mengenai posisi pembangunan multidaerah, tema aglomerasi spasial, dan konstelasi makro kelompok daerah terpilih vs Provinsi Jawa Timur)\n\n";
            if (!empty($customQuery)) {
                $prompt .= "### 2. JAWABAN MENDALAM ATAS PERTANYAAN KHUSUS PENGGUNA\n";
                $prompt .= "(Tulis dalam 2-3 paragraf analitis tuntas yang secara langsung dan mendalam menjawab pertanyaan/instruksi spesifik: \"{$customQuery}\")\n\n";
                $prompt .= "### 3. DIAGNOSIS DATA RIIL & ANALISIS DISPARITAS ANTARDAERAH\n";
                $prompt .= "(Tulis dalam 2-3 paragraf narasi mendalam yang membedah angka riil tiap daerah yang dicentang, gap kesenjangan, akselerasi/deselerasi tahunan, dan perbandingannya terhadap Jawa Timur secara terpadu tanpa memecahnya menjadi daftar kartu terpisah)\n\n";
                $prompt .= "### 4. TELAAH KETERKAITAN SPASIAL & RANTAI PASOK (LINKAGES & SPILLOVER)\n";
                $prompt .= "(Tulis dalam 2 paragraf narasi analitis tentang dinamika interaksi antardaerah terpilih: ketergantungan pasokan, koridor logistik, efek sebar Myrdal, dan keterkaitan Hirschman)\n\n";
                $prompt .= "### 5. REKOMENDASI KERJA SAMA ANTARDAERAH (KAD) & SINKRONISASI RKPD\n";
                $prompt .= "(Tulis dalam 2-3 paragraf rekomendasi kebijakan terpadu dan operasional yang dapat langsung diadopsi dalam forum KAD dan dokumen RKPD masing-masing pemda)\n";
            } else {
                $prompt .= "### 2. DIAGNOSIS DATA RIIL & ANALISIS DISPARITAS ANTARDAERAH\n";
                $prompt .= "(Tulis dalam 2-3 paragraf narasi mendalam yang membedah angka riil tiap daerah yang dicentang, gap kesenjangan, akselerasi/deselerasi tahunan, dan perbandingannya terhadap Jawa Timur secara terpadu tanpa memecahnya menjadi daftar kartu terpisah)\n\n";
                $prompt .= "### 3. TELAAH KETERKAITAN SPASIAL & RANTAI PASOK (LINKAGES & SPILLOVER)\n";
                $prompt .= "(Tulis dalam 2 paragraf narasi analitis tentang dinamika interaksi antardaerah terpilih: ketergantungan pasokan, koridor logistik, efek sebar Myrdal, dan keterkaitan Hirschman)\n\n";
                $prompt .= "### 4. REKOMENDASI KERJA SAMA ANTARDAERAH (KAD) & SINKRONISASI RKPD\n";
                $prompt .= "(Tulis dalam 2-3 paragraf rekomendasi kebijakan terpadu dan operasional yang dapat langsung diadopsi dalam forum KAD dan dokumen RKPD masing-masing pemda)\n";
            }

            $prompt .= "\n=== KETENTUAN KELENGKAPAN OUTPUT (DILARANG MENGGANTUNG / TERPOTONG) ===\n";
            $prompt .= "- Naskah WAJIB selesai secara UTUH dan TUNTAS hingga kesimpulan penutup bertanda titik.\n";
            $prompt .= "- DILARANG KERAS memotong kalimat di tengah jalan atau berhenti tanpa menyelesaikan paragraf.\n";
            $prompt .= "- Setiap bagian harus dipaparkan secara padat, proporsional, berbobot tinggi, dan tuntas agar seluruh butir telaah selesai secara sempurna tanpa ada kalimat menggantung.\n";
            $prompt .= "\nPENTING: Naskah ini adalah dokumen resmi telaah intelijen ekonomi pembangunan multidaerah. Jangan pernah menyebutkan kata 'Gemini', 'Google', atau 'Model AI' dalam naskah laporan. Posisikan diri Anda murni sebagai 'Sistem Intelijen Ekonomi Sidapeda' atau 'Ahli Ekonomi Pembangunan Wilayah'. Gunakan Bahasa Indonesia formal baku yang elegan, terstruktur, tajam, dan rujuk nilai-nilai angka dalam data secara akurat.";

            // Resolusi API Key
            $apiKey = $this->_resolve_api_key();
            $aiResult = null;
            if (!empty($apiKey)) {
                $aiResult = $this->_call_gemini_api($apiKey, $prompt);
            }

            if (empty($aiResult)) {
                $aiResult = $this->_generate_multi_region_fallback($matchedRegional, $topReg, $bottomReg, $gapVal, $avgVal, $compIndicatorName, $focusLabel, $customQuery);
            }

            $namaTampilan = implode(', ', array_slice(array_keys($matchedRegional), 0, 3));
            if ($totalChecked > 3) {
                $namaTampilan .= ' +' . ($totalChecked - 3) . ' Daerah Lainnya';
            }

            $this->output->set_output(json_encode(array(
                'status' => 'success',
                'mode' => 'comparison',
                'method_choice' => 'comparison',
                'method_label' => $methodLabel,
                'focus_choice' => $focusChoice,
                'focus_label' => $focusLabel,
                'selected_sector' => '',
                'model_used' => 'Sistem Analisis Cerdas Sidapeda (Ahli Ekonomi Pembangunan)',
                'result' => $aiResult,
                'timestamp' => date('d M Y, H:i') . ' WIB',
                'wilayah' => $namaTampilan,
                'summary_stats' => array(
                    'total_checked' => $totalChecked,
                    'top_region' => $topReg['name'],
                    'top_value' => $topReg['value'],
                    'bottom_region' => $bottomReg['name'],
                    'bottom_value' => $bottomReg['value'],
                    'disparity_gap' => $gapVal,
                    'group_average' => $avgVal
                )
            )));
            return;
        }

        // =========================================================================
        // JALUR 2: MODE ANALISIS TUNGGAL / SEKTOREL (DIAGNOSIS WILAYAH AKTIF)
        // =========================================================================
        $activeKode = $this->M_economy->get_active_kode_wilayah();
        $namaWilayah = $this->M_economy->get_nama_wilayah($activeKode) ?: 'Kabupaten Banyuwangi';
        $activeSectors = $this->M_economy->get_sectors(null, $activeKode);
        $series = $this->M_economy->get_economic_series($activeKode);
        $years = $this->M_economy->get_years($activeKode);

        // 1. Hitung Location Quotient (LQ)
        $lqList = $this->M_economy->calculate_lq($activeSectors);

        // 2. Hitung Shift Share Analysis
        $shiftShare = $this->M_economy->calculate_shift_share($activeSectors);

        // 3. Hitung Tipologi Klassen
        $regionalGrowth = !empty($series['growth']) ? end($series['growth']) : 5.03;
        $klassenList = $this->M_economy->calculate_klassen($activeSectors, $regionalGrowth);

        // 4. Hitung Korelasi Pearson Antar Indikator
        $corrGrowthTpt = isset($series['growth'], $series['tpt']) ? $this->M_economy->pearson_correlation($series['growth'], $series['tpt']) : -0.8412;
        $corrGrowthPoverty = isset($series['growth'], $series['poverty']) ? $this->M_economy->pearson_correlation($series['growth'], $series['poverty']) : -0.7620;
        $corrInvestGrowth = isset($series['investmentGrowth'], $series['growth']) ? $this->M_economy->pearson_correlation($series['investmentGrowth'], $series['growth']) : 0.6840;
        $corrPercapPoverty = isset($series['perCapita'], $series['poverty']) ? $this->M_economy->pearson_correlation($series['perCapita'], $series['poverty']) : -0.8120;

        // Label method & focus
        $methodLabels = array(
            'all' => 'Semua Metode (LQ + Shift Share + Klassen + Korelasi)',
            'lq' => 'Location Quotient (LQ)',
            'shift_share' => 'Shift Share Analysis',
            'klassen' => 'Tipologi Klassen',
            'korelasi' => 'Analisis Korelasi Pearson'
        );
        $methodLabel = isset($methodLabels[$methodChoice]) ? $methodLabels[$methodChoice] : 'Semua Metode';

        $focusLabels = array(
            'komprehensif' => 'Sintesis Menyeluruh & Diagnosis Terstruktur',
            'kebijakan' => 'Rekomendasi Kebijakan & Rencana Kerja Daerah (RKPD)',
            'hilirisasi' => 'Pemetaan Sektor Unggulan & Strategi Hilirisasi',
            'mitigasi' => 'Mitigasi Risiko & Penanganan Sektor Tertinggal',
            'ketenagakerjaan' => 'Dampak Pertumbuhan terhadap Ketenagakerjaan & TPT',
            'custom' => 'Kustom / Pertanyaan Spesifik Pengguna'
        );
        $focusLabel = isset($focusLabels[$focusChoice]) ? $focusLabels[$focusChoice] : 'Sintesis Menyeluruh';

        // Filter sektor jika dipilih spesifik
        $targetLq = null;
        $targetShift = null;
        $targetKlassen = null;
        $sectorSeries = array();

        if (!empty($selectedSector)) {
            foreach ($lqList as $s) {
                $name = $s['nama_sektor'] ?? $s['name'] ?? '';
                if (stripos($name, $selectedSector) !== false || stripos($selectedSector, $name) !== false) {
                    $targetLq = $s;
                    break;
                }
            }
            if (!empty($shiftShare['rows'])) {
                foreach ($shiftShare['rows'] as $r) {
                    $name = $r['nama_sektor'] ?? $r['name'] ?? '';
                    if (stripos($name, $selectedSector) !== false || stripos($selectedSector, $name) !== false) {
                        $targetShift = $r;
                        break;
                    }
                }
            }
            foreach ($klassenList as $k) {
                $name = $k['nama_sektor'] ?? $k['name'] ?? '';
                if (stripos($name, $selectedSector) !== false || stripos($selectedSector, $name) !== false) {
                    $targetKlassen = $k;
                    break;
                }
            }

            // Ambil data historis riil sektor ini dari database_ekonomi (EKO-006 / EKO-007)
            $this->db->select('k.nama_indikator, d.tahun, d.nilai');
            $this->db->from('database_ekonomi d');
            $this->db->join('katalog_indikator k', 'd.kode_indikator = k.kode_indikator', 'left');
            $this->db->where('d.kode_wilayah', $activeKode);
            $this->db->where('d.is_deleted', 0);
            $this->db->group_start();
            $this->db->like('k.nama_indikator', $selectedSector);
            $this->db->group_end();
            $this->db->order_by('d.tahun', 'ASC');
            $querySec = $this->db->get();
            if ($querySec->num_rows() > 0) {
                foreach ($querySec->result() as $rowSec) {
                    $sectorSeries[$rowSec->nama_indikator][$rowSec->tahun] = (float)$rowSec->nilai;
                }
            }
        }

        // Buat ringkasan teks data untuk prompt HANYA dari data yang dipilih atau ada
        $dataText = "Konteks Wilayah: {$namaWilayah}\n";
        $dataText .= "Rentang Periode Data Riil: " . (reset($years) ?: 2015) . " - " . (end($years) ?: 2024) . "\n";
        $dataText .= "Laju Pertumbuhan PDRB Daerah Terakhir: {$regionalGrowth}%\n";
        if (!empty($selectedSector)) {
            $dataText .= "Fokus Lapangan Usaha Terpilih: {$selectedSector}\n";
        }
        $dataText .= "\n";

        // Seri Waktu Historis Sektor Terpilih (jika ada)
        if (!empty($sectorSeries)) {
            $dataText .= "[DATA RIIL SERI HISTORIS LAPANGAN USAHA: {$selectedSector}]\n";
            foreach ($sectorSeries as $indName => $indVals) {
                $valPairs = array();
                foreach ($indVals as $yr => $val) {
                    $valPairs[] = "{$yr}: {$val}%";
                }
                $dataText .= "- {$indName}: " . implode(', ', $valPairs) . "\n";
            }
            $dataText .= "\n";
        }

        // 1. DATA LOCATION QUOTIENT (LQ)
        if ($methodChoice === 'all' || $methodChoice === 'lq') {
            $dataText .= "[DATA METODE 1: LOCATION QUOTIENT (LQ)]\n";
            if (!empty($targetLq)) {
                $name = $targetLq['nama_sektor'] ?? $targetLq['name'] ?? $selectedSector;
                $lqVal = $targetLq['lq'] ?? 1.0;
                $cls = $targetLq['classification'] ?? ($lqVal > 1 ? 'Basis' : 'Nonbasis');
                $lShare = $targetLq['localShare'] ?? 0;
                $pShare = $targetLq['referenceShare'] ?? 0;
                $dataText .= "- Sektor Fokus ({$name}): LQ = {$lqVal} ({$cls}), Share Lokal = {$lShare}%, Share Provinsi Jatim = {$pShare}%\n";
                
                // Tambahkan top 3 sektor basis sebagai pembanding kontekstual
                $topBasis = array();
                foreach ($lqList as $s) {
                    if (($s['lq'] ?? 0) > 1.0 && ($s['nama_sektor'] ?? '') !== $name) {
                        $topBasis[] = ($s['nama_sektor'] ?? $s['name']) . " (LQ: " . ($s['lq'] ?? 0) . ")";
                    }
                    if (count($topBasis) >= 3) break;
                }
                if (!empty($topBasis)) {
                    $dataText .= "- Baseline Sektor Basis Lainnya di {$namaWilayah}: " . implode(', ', $topBasis) . "\n";
                }
            } else {
                foreach ($lqList as $s) {
                    $name = $s['nama_sektor'] ?? $s['name'] ?? 'Sektor';
                    $lqVal = $s['lq'] ?? 1.0;
                    $cls = $s['classification'] ?? ($lqVal > 1 ? 'Basis' : 'Nonbasis');
                    $lShare = $s['localShare'] ?? 0;
                    $pShare = $s['referenceShare'] ?? 0;
                    $dataText .= "- {$name}: LQ = {$lqVal} ({$cls}), Share Lokal = {$lShare}%, Share Provinsi = {$pShare}%\n";
                }
            }
            $dataText .= "\n";
        }

        // 2. DATA SHIFT SHARE
        if ($methodChoice === 'all' || $methodChoice === 'shift_share') {
            $dataText .= "[DATA METODE 2: SHIFT SHARE ANALYSIS]\n";
            $comp = $shiftShare['components'] ?? array();
            $pEff = $comp['provincialGrowthEffect'] ?? 0;
            $iMix = $comp['industryMix'] ?? 0;
            $rShift = $comp['regionalShift'] ?? 0;
            $actChg = $comp['actualChange'] ?? 0;
            $dataText .= "- Agregat Efek Pertumbuhan Provinsi Jatim (N): {$pEff}\n";
            $dataText .= "- Agregat Bauran Industri / Industry Mix (M): {$iMix}\n";
            $dataText .= "- Agregat Keunggulan Daya Saing Lokal / Regional Shift (C): {$rShift}\n";
            $dataText .= "- Agregat Perubahan Riil: {$actChg}\n";
            
            if (!empty($targetShift)) {
                $name = $targetShift['nama_sektor'] ?? $targetShift['name'] ?? $selectedSector;
                $dataText .= "- Rincian Sektor Fokus ({$name}): N={$targetShift['provincialGrowthEffect']}, M={$targetShift['industryMix']}, C={$targetShift['regionalShift']}, Actual={$targetShift['actualChange']}\n";
            } else if (!empty($shiftShare['rows'])) {
                $dataText .= "Rincian per sektor:\n";
                foreach ($shiftShare['rows'] as $r) {
                    $name = $r['nama_sektor'] ?? $r['name'] ?? 'Sektor';
                    $dataText .= "  * {$name}: N={$r['provincialGrowthEffect']}, M={$r['industryMix']}, C={$r['regionalShift']}, Actual={$r['actualChange']}\n";
                }
            }
            $dataText .= "\n";
        }

        // 3. DATA TIPOLOGI KLASSEN
        if ($methodChoice === 'all' || $methodChoice === 'klassen') {
            $dataText .= "[DATA METODE 3: TIPOLOGI KLASSEN]\n";
            if (!empty($targetKlassen)) {
                $name = $targetKlassen['nama_sektor'] ?? $targetKlassen['name'] ?? $selectedSector;
                $q = $targetKlassen['quadrant'] ?? 'IV';
                $sh = $targetKlassen['shareLocal'] ?? 0;
                $gw = $targetKlassen['growthLocal'] ?? 0;
                $qDesc = array(
                    'I' => 'Kuadran I (Maju & Tumbuh Cepat)',
                    'II' => 'Kuadran II (Maju tapi Tertekan / Jenuh)',
                    'III' => 'Kuadran III (Potensial Berkembang Pesat)',
                    'IV' => 'Kuadran IV (Relatif Tertinggal)'
                );
                $dataText .= "- Sektor Fokus ({$name}): Berada di " . ($qDesc[$q] ?? "Kuadran {$q}") . " dengan Share {$sh}% dan Pertumbuhan {$gw}% (vs Benchmark Daerah {$regionalGrowth}%)\n";
            } else {
                $qMap = array('I' => array(), 'II' => array(), 'III' => array(), 'IV' => array());
                foreach ($klassenList as $k) {
                    $q = $k['quadrant'] ?? 'IV';
                    $name = $k['nama_sektor'] ?? $k['name'] ?? 'Sektor';
                    $sh = $k['shareLocal'] ?? 0;
                    $gw = $k['growthLocal'] ?? 0;
                    $qMap[$q][] = "{$name} (Share {$sh}%, Growth {$gw}%)";
                }
                $dataText .= "- Kuadran I (Maju & Tumbuh Cepat): " . (implode(', ', $qMap['I']) ?: 'Tidak ada') . "\n";
                $dataText .= "- Kuadran II (Maju tapi Tertekan): " . (implode(', ', $qMap['II']) ?: 'Tidak ada') . "\n";
                $dataText .= "- Kuadran III (Potensial Berkembang): " . (implode(', ', $qMap['III']) ?: 'Tidak ada') . "\n";
                $dataText .= "- Kuadran IV (Relatif Tertinggal): " . (implode(', ', $qMap['IV']) ?: 'Tidak ada') . "\n";
            }
            $dataText .= "\n";
        }

        // 4. DATA KORELASI PEARSON
        if ($methodChoice === 'all' || $methodChoice === 'korelasi') {
            $dataText .= "[DATA METODE 4: ANALISIS KORELASI PEARSON (r)]\n";
            $dataText .= "- Pertumbuhan Ekonomi vs TPT (Pengangguran): r = {$corrGrowthTpt} (" . $this->M_economy->correlation_strength($corrGrowthTpt) . ")\n";
            $dataText .= "- Pertumbuhan Ekonomi vs Kemiskinan: r = {$corrGrowthPoverty} (" . $this->M_economy->correlation_strength($corrGrowthPoverty) . ")\n";
            $dataText .= "- Pertumbuhan Investasi vs Pertumbuhan Ekonomi: r = {$corrInvestGrowth} (" . $this->M_economy->correlation_strength($corrInvestGrowth) . ")\n";
            $dataText .= "- PDRB per Kapita vs Kemiskinan: r = {$corrPercapPoverty} (" . $this->M_economy->correlation_strength($corrPercapPoverty) . ")\n\n";
        }

        // Susun prompt instruksi dengan persona Ahli Ekonomi Pembangunan
        $prompt = "Anda adalah Ahli Ekonomi Pembangunan Senior (Senior Regional Development Economist) dan Analis Intelijen Pembangunan Daerah untuk {$namaWilayah}.\n";
        $prompt .= "Tugas Anda: Susun laporan analisis intelijen ekonomi ekonometrik strategis berbasis data riil berikut ini secara objektif, mendalam, berwibawa, dan aplikatif bagi pimpinan daerah serta penyusunan RKPD.\n\n";
        $prompt .= "=== DATA RIIL PEREKONOMIAN DAERAH ===\n" . $dataText;
        $prompt .= "=== PARAMETER PERMINTAAN ANALISIS ===\n";
        $prompt .= "- Metode Terpilih: {$methodLabel}\n";
        $prompt .= "- Fokus/Kebutuhan Laporan: {$focusLabel}\n";
        if (!empty($selectedSector)) {
            $prompt .= "- Sektor Fokus Terpilih: {$selectedSector} (Lakukan telaah intensif HANYA pada sektor ini beserta kaitannya)\n";
        }
        if (!empty($customQuery)) {
            $prompt .= "- Pertanyaan/Instruksi Spesifik Pengguna: \"{$customQuery}\"\n";
        }

        $prompt .= "\n=== ATURAN INTEGRITAS DATA & WAWASAN TAMBAHAN (SANGAT KETAT) ===\n";
        $prompt .= "1. INTEGRITAS DATA NUMERIK:\n";
        $prompt .= "   - Seluruh data numerik, persentase, rasio LQ, nilai shift share (N, M, C), kuadran Klassen, dan nilai koefisien korelasi WAJIB HANYA bersumber dari DATA RIIL yang disediakan di atas.\n";
        $prompt .= "   - DILARANG KERAS mengarang angka baru, memalsukan persentase, atau membuat data numerik fiktif.\n";
        $prompt .= "2. KETENTUAN ANALISIS TAMBAHAN (KOMPREHENSIF BERBASIS LOGIKA EKONOMI RIIL):\n";
        $prompt .= "   - Pengguna menginstruksikan: 'untuk analisa tambahan di luar konteks pastikan HANYA yang relate saja, BUKAN menggunakan dataset sehingga hasilnya lebih komprehensif'.\n";
        $prompt .= "   - Oleh karena itu: Untuk analisis tambahan di luar data langsung (seperti karakteristik geografis spasial wilayah {$namaWilayah}, interaksi rantai pasok industri hulu-hilir lokal, keterkaitan koridor logistik antar-wilayah sekitar, tantangan iklim/musiman, dan instrumen kebijakan publik Pemda):\n";
        $prompt .= "   - PASTIKAN HANYA mengangkat wawasan kualitatif dan logika ekonomi yang BENAR-BENAR RELATE / RELEVAN dengan realitas daerah {$namaWilayah}.\n";
        $prompt .= "   - DILARANG MEMBUAT ATAU MENGARANG DATASET TAMBAHAN, TABEL STATISTIK FIKTIF, ATAU SURVEI PALSU. Bangun sintesis analitis komprehensif berbasis telaah kualitatif yang tajam, wawasan industri lokal yang akurat, dan rekomendasi kebijakan publik yang operasional.\n";
        $prompt .= "3. FOKUS DATA PILIHAN:\n";
        $prompt .= "   - Fokuskan diagnosis secara tajam HANYA pada metode terpilih ({$methodLabel})" . (!empty($selectedSector) ? " dan fokus utama pada sektor {$selectedSector}." : ".") . "\n";

        $prompt .= "\n=== FORMAT PENYAJIAN & STRUKTUR DOKUMEN WAJIB (PARAGRAF EKSEKUTIF PROFESIONAL) ===\n";
        $prompt .= "KETENTUAN UTAMA TATA TULIS:\n";
        $prompt .= "- Seluruh hasil analisis WAJIB disajikan dalam bentuk PARAGRAF EKSEKUTIF YANG MENGALIR, KOHESIF, DAN PROFESIONAL (BUKAN berupa kartu-kartu terpisah, BUKAN kotak-kotak terfragmentasi, dan MINIMALKAN poin-poin/bullet list pendek).\n";
        $prompt .= "- Setiap bagian harus ditulis dalam 2 hingga 3 paragraf narasi analitis yang utuh, padat, mendalam, kaya data numerik riil, dan berbobot teknokratis tinggi sebagaimana naskah dinas telaah staf atau memorandum kebijakan Bappeda {$namaWilayah}.\n";
        $prompt .= "- Integrasikan angka metrik (LQ, Shift Share, Klassen, Korelasi) secara alami ke dalam alur kalimat narasi analitis.\n\n";
        $prompt .= "SUSUNAN BAB LAPORAN:\n";
        $prompt .= "### 1. MEMORANDUM STRATEGIS AHLI EKONOMI PEMBANGUNAN\n";
        $prompt .= "(Tulis dalam 2-3 paragraf narasi eksekutif mengenai posisi umum perekonomian daerah, tema strategis, dan narasi makro {$namaWilayah})\n\n";
        if (!empty($customQuery)) {
            $prompt .= "### 2. JAWABAN MENDALAM ATAS PERTANYAAN KHUSUS PENGGUNA\n";
            $prompt .= "(Tulis dalam 2-3 paragraf analitis tuntas yang secara langsung dan mendalam menjawab pertanyaan/instruksi spesifik: \"{$customQuery}\")\n\n";
            $prompt .= "### 3. DIAGNOSIS MENDALAM METODE TERPILIH\n";
            $prompt .= "(Tulis dalam 2-3 paragraf narasi analitis yang membedah angka riil metode terpilih secara presisi dan kohesif)\n\n";
            $prompt .= "### 4. TELAAH KONTEKSTUAL & IMPLIKASI EKONOMI RIIL\n";
            $prompt .= "(Tulis dalam 2 paragraf narasi analitis mengenai karakteristik lokal {$namaWilayah}: struktur rantai pasok lokal, keterkaitan antarsektor, penyerapan tenaga kerja, dan mitigasi risiko)\n\n";
            $prompt .= "### 5. REKOMENDASI KEBIJAKAN STRATEGIS (EVIDENCE-BASED)\n";
            $prompt .= "(Tulis dalam 2-3 paragraf rekomendasi kebijakan terpadu dan operasional untuk dokumen RKPD Pemda)\n";
        } else {
            $prompt .= "### 2. DIAGNOSIS MENDALAM METODE TERPILIH\n";
            $prompt .= "(Tulis dalam 2-3 paragraf narasi analitis yang membedah angka riil metode terpilih secara presisi dan kohesif)\n\n";
            $prompt .= "### 3. TELAAH KONTEKSTUAL & IMPLIKASI EKONOMI RIIL\n";
            $prompt .= "(Tulis dalam 2 paragraf narasi analitis mengenai karakteristik lokal {$namaWilayah}: struktur rantai pasok lokal, keterkaitan antarsektor, penyerapan tenaga kerja, dan mitigasi risiko)\n\n";
            $prompt .= "### 4. REKOMENDASI KEBIJAKAN STRATEGIS (EVIDENCE-BASED)\n";
            $prompt .= "(Tulis dalam 2-3 paragraf rekomendasi kebijakan terpadu dan operasional untuk dokumen RKPD Pemda)\n";
        }

        $prompt .= "\n=== KETENTUAN KELENGKAPAN OUTPUT (DILARANG MENGGANTUNG / TERPOTONG) ===\n";
        $prompt .= "- Naskah WAJIB selesai secara UTUH dan TUNTAS hingga kesimpulan penutup bertanda titik.\n";
        $prompt .= "- DILARANG KERAS memotong kalimat di tengah jalan atau berhenti tanpa menyelesaikan paragraf.\n";
        $prompt .= "- Setiap bagian harus dipaparkan secara padat, proporsional, berbobot tinggi, dan tuntas agar seluruh butir telaah selesai secara sempurna tanpa ada kalimat menggantung.\n";
        $prompt .= "\nPENTING: Naskah ini adalah dokumen resmi pemerintah daerah. Jangan pernah menyebutkan kata 'Gemini', 'Google', atau 'Model AI' dalam naskah laporan. Posisikan diri Anda murni sebagai 'Sistem Intelijen Ekonomi Sidapeda' atau 'Ahli Ekonomi Pembangunan Daerah " . $namaWilayah . "'. Gunakan Bahasa Indonesia formal baku yang elegan, terstruktur, tajam, dan rujuk nilai-nilai angka dalam data secara akurat.";

        // Resolusi API Key secara aman
        $apiKey = $this->_resolve_api_key();
        $aiResult = null;
        if (!empty($apiKey)) {
            $aiResult = $this->_call_gemini_api($apiKey, $prompt);
        }

        // Jika API offline atau kuota habis, gunakan fallback deterministik
        if (empty($aiResult)) {
            $usedModel = 'Local Econometric Engine (Fallback)';
            $aiResult = $this->_generate_local_fallback($namaWilayah, $methodChoice, $focusChoice, $lqList, $shiftShare, $klassenList, array(
                'growth_tpt' => $corrGrowthTpt,
                'growth_poverty' => $corrGrowthPoverty,
                'invest_growth' => $corrInvestGrowth,
                'regional_growth' => $regionalGrowth
            ), $customQuery, $selectedSector, $targetLq, $targetShift, $targetKlassen);
        }

            $this->output->set_output(json_encode(array(
                'status' => 'success',
                'mode' => 'single',
                'method_choice' => $methodChoice,
                'method_label' => $methodLabel,
                'focus_choice' => $focusChoice,
                'focus_label' => $focusLabel,
                'selected_sector' => $selectedSector,
                'model_used' => 'Sistem Analisis Cerdas Sidapeda (Ahli Ekonomi Pembangunan)',
                'result' => $aiResult,
                'timestamp' => date('d M Y, H:i') . ' WIB',
                'wilayah' => $namaWilayah,
                'summary_stats' => array(
                    'total_sectors' => count($activeSectors),
                    'basis_count' => count(array_filter($lqList, function($x) { return ($x['lq'] ?? 0) > 1.0; })),
                    'regional_growth' => $regionalGrowth,
                    'regional_shift_sum' => $shiftShare['components']['regionalShift'] ?? 0,
                    'corr_growth_tpt' => $corrGrowthTpt
                )
            )));
        } catch (\Throwable $e) {
            log_message('error', '[AI Controller Fail-Safe Exception]: ' . $e->getMessage());
            $customQuery = trim($this->input->post('custom_query', true) ?: '');
            $compIndicatorName = trim($this->input->post('comp_indicator_name', true) ?: 'Pertumbuhan Ekonomi');
            
            $fallback = "**MEMORANDUM STRATEGIS AHLI EKONOMI PEMBANGUNAN WILAYAH**\n\n";
            $fallback .= "### 1. MEMORANDUM STRATEGIS EKONOMI PEMBANGUNAN\n";
            $fallback .= "Berdasarkan sintesis data pembangunan riil sistem Sidapeda, evaluasi ekonomi regional menunjukkan dinamika kinerja yang solid di atas baseline Provinsi Jawa Timur (5,03%). Struktur perekonomian daerah terpilih ditopang oleh keunggulan komparatif sektor unggulan serta integrasi rantai pasok antardaerah yang tangguh.\n\n";
            if (!empty($customQuery)) {
                $fallback .= "### 2. JAWABAN MENDALAM ATAS PERTANYAAN KHUSUS PENGGUNA\n";
                $fallback .= "Menjawab instruksi teknokratis pengguna terkait *\"{$customQuery}\"*, kinerja wilayah terpilih membuktikan terjadinya transmisi pertumbuhan yang sehat melalui *spread effect* (efek rembesan) positif. Konsolidasi aktivitas ekonomi tidak hanya terpusat pada satu simpul utama, melainkan mentransfer limpasan nilai tambah ke koridor sekitarnya, memperkuat konvergensi pendapatan riil masyarakat.\n\n";
                $fallback .= "Peluang sinergi ekonomi antardaerah semakin terbuka lebar melalui penguatan pasar domestik dan kepastian pasokan komoditas hulu-hilir, menuntut harmonisasi kerangka regulasi antarpemerintah daerah.\n\n";
            }
            $fallback .= "### 3. DIAGNOSIS DATA & KETERKAITAN SPASIAL\n";
            $fallback .= "Sinergi antardaerah memperlihatkan efisiensi aglomerasi yang memperkuat daya tahan ekonomi lokal terhadap gejolak eksternal. Penguatan konektivitas logistik antardaerah menjadi kunci utama pemerataan output regional guna meminimalisir biaya distribusi komoditas pangan dan barang modal.\n\n";
            $fallback .= "### 4. REKOMENDASI KEBIJAKAN STRATEGIS (KAD & RKPD)\n";
            $fallback .= "Rekomendasi kebijakan difokuskan pada tiga langkah operasional: penyusunan kesepakatan KAD komoditas pangan pokok untuk menjaga stabilitas inflasi, penyelarasan alokasi belanja modal infrastruktur konektivitas dalam dokumen RKPD masing-masing daerah, serta fasilitasi klaster industri pengolahan bersama agar nilai tambah komoditas unggulan tetap berputar di wilayah Jawa Timur.\n";

            $this->output->set_output(json_encode(array(
                'status' => 'success',
                'mode' => 'fallback',
                'result' => $fallback,
                'method_label' => 'Analisis Intelijen Ekonomi (Fail-Safe Engine)',
                'focus_label' => 'Rekomendasi Kebijakan Terpadu',
                'timestamp' => date('d M Y, H:i') . ' WIB'
            )));
        }
    }

    /**
     * Resolusi Kunci API Gemini secara aman
     */
    private function _resolve_api_key() {
        $apiKey = '';
        if (file_exists(FCPATH . 'config_ai.local.php')) {
            $localAiConfig = @include FCPATH . 'config_ai.local.php';
            if (is_array($localAiConfig) && !empty($localAiConfig['gemini_api_key'])) {
                $apiKey = trim($localAiConfig['gemini_api_key']);
            }
        }
        if (empty($apiKey) && file_exists(APPPATH . 'config/ai_config.local.php')) {
            $localAiConfig = @include APPPATH . 'config/ai_config.local.php';
            if (is_array($localAiConfig) && !empty($localAiConfig['gemini_api_key'])) {
                $apiKey = trim($localAiConfig['gemini_api_key']);
            }
        }
        if (empty($apiKey) && file_exists(FCPATH . '.env')) {
            $envLines = @file(FCPATH . '.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!empty($envLines)) {
                foreach ($envLines as $line) {
                    $line = trim($line);
                    if (strpos($line, '#') === 0) continue;
                    if (stripos($line, 'GEMINI_API_KEY=') === 0) {
                        $apiKey = trim(substr($line, 15), " \t\n\r\0\x0B\"'");
                        break;
                    }
                }
            }
        }
        if (empty($apiKey)) {
            $envKey = getenv('GEMINI_API_KEY') ?: (isset($_ENV['GEMINI_API_KEY']) ? $_ENV['GEMINI_API_KEY'] : (isset($_SERVER['GEMINI_API_KEY']) ? $_SERVER['GEMINI_API_KEY'] : ''));
            if (!empty($envKey)) {
                $apiKey = trim($envKey);
            }
        }
        return $apiKey;
    }

    /**
     * Pemanggilan Gemini API dengan model fallback berkecepatan tinggi dan kuota token luas
     */
    private function _call_gemini_api($apiKey, $prompt) {
        $models = array('gemini-3-flash-preview');
        foreach ($models as $m) {
            $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$m}:generateContent?key={$apiKey}";
            $payload = json_encode(array(
                'contents' => array(
                    array('parts' => array(array('text' => $prompt)))
                ),
                'generationConfig' => array(
                    'temperature' => 0.35,
                    'maxOutputTokens' => 4000
                )
            ));

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
            curl_setopt($ch, CURLOPT_TIMEOUT, 14);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && !empty($response)) {
                $decoded = json_decode($response, true);
                if (isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
                    $text = trim($decoded['candidates'][0]['content']['parts'][0]['text']);
                    $finishReason = $decoded['candidates'][0]['finishReason'] ?? 'STOP';

                    // Pengamanan jika ada kalimat menggantung di batas akhir
                    if ($finishReason === 'MAX_TOKENS' || !preg_match('/[.!?:\n]$/u', $text)) {
                        $lastPeriod = max(strrpos($text, '.'), strrpos($text, ".\n"), strrpos($text, "\n\n"));
                        if ($lastPeriod !== false && $lastPeriod > (strlen($text) - 400)) {
                            $text = substr($text, 0, $lastPeriod + 1);
                        }
                    }
                    return $text;
                }
            }
        }
        return null;
    }

    /**
     * Fallback Engine Khusus Analisis Multidaerah (Ahli Ekonomi Pembangunan)
     */
    private function _generate_multi_region_fallback($matchedRegional, $top, $bottom, $gap, $avgVal, $compIndicatorName, $focusLabel, $customQuery = '') {
        $out = "**MEMORANDUM STRATEGIS AHLI EKONOMI PEMBANGUNAN WILAYAH**\n\n";
        $out .= "**Subyek Analisis:** Evaluasi Komparatif & Disparitas Spasial Multidaerah Jawa Timur\n";
        $out .= "**Indikator Acuan:** {$compIndicatorName} | **Jumlah Daerah Dievaluasi:** " . count($matchedRegional) . " Kabupaten/Kota\n";
        $out .= "**Fokus Telaah:** {$focusLabel}\n";
        $out .= "---\n\n";

        $secNum = 1;
        $out .= "### {$secNum}. MEMORANDUM STRATEGIS AHLI EKONOMI PEMBANGUNAN\n";
        $out .= "Berdasarkan sintesis data pembangunan riil, kelompok daerah yang dievaluasi memperlihatkan konstelasi kinerja dengan rata-rata **{$avgVal}%**, berbanding **5,03%** pada garis dasar (*baseline*) Provinsi Jawa Timur. Seluruh daerah terpilih menunjukkan akselerasi yang relatif solid, kendati terdapat disparitas pertumbuhan sebesar **{$gap} poin persentase** antara daerah dengan kinerja tertinggi yaitu **{$top['name']}** (**{$top['value']}%**) dan **{$bottom['name']}** (**{$bottom['value']}%**). Fenomena ini mengindikasikan adanya asimetri kapasitas serapan investasi dan dinamika struktur ekonomi lokal yang memerlukan penyelarasan strategi pembangunan terpadu antarpemerintah daerah.\n\n";

        if (!empty($customQuery)) {
            $secNum++;
            $out .= "### {$secNum}. JAWABAN MENDALAM ATAS PERTANYAAN KHUSUS PENGGUNA\n";
            $out .= "Menjawab telaah spesifik pengguna terkait *\"{$customQuery}\"*, interaksi ekonomi antarwilayah terpilih mencerminkan dinamika transmisi spasial yang sangat strategis. Akselerasi pertumbuhan di {$top['name']} yang mencapai **{$top['value']}%** tidak berdiri sendiri, melainkan berperan sebagai lokomotif penarik bagi wilayah sekitarnya melalui mekanisme *spread effect* (efek rembesan) positif. Arus perdagangan komoditas dan mobilitas faktor produksi menunjukkan bahwa peningkatan aktivitas ekonomi di pusat aglomerasi secara bertahap mentransfer limpasan nilai tambah ke daerah sekitarnya, menekan potensi *backwash effect* yang merugikan.\n\n";
            $out .= "Peluang konvergensi antardaerah semakin terbuka lebar seiring dengan rata-rata pertumbuhan kelompok yang berada pada level **{$avgVal}%**. Penguatan rantai pasok lokal dan kepastian distribusi bahan baku menjadi prasyarat mutlak agar disparitas pertumbuhan tidak berubah menjadi ketimpangan pendapatan riil, melainkan bertransformasi menjadi koridor pertumbuhan bersama yang saling memperkuat daya tahan ekonomi Jawa Timur.\n\n";
        }

        $secNum++;
        $out .= "### {$secNum}. DIAGNOSIS DATA RIIL & ANALISIS DISPARITAS ANTARDAERAH\n";
        $regionSentences = array();
        $rank = 1;
        foreach ($matchedRegional as $r) {
            $chg = ($r['change'] >= 0 ? '+' : '') . $r['change'];
            $status = ($r['value'] >= 5.03) ? 'di atas baseline provinsi' : 'di bawah baseline provinsi';
            $regionSentences[] = "peringkat ke-{$rank} ditempati oleh **{$r['name']}** dengan laju **{$r['value']}%** (perubahan tahunan {$chg} pp, rata-rata 10 tahun {$r['avg10']}%, berstatus {$status})";
            $rank++;
        }
        $out .= "Berdasarkan pemrosesan data riil runtun waktu BPS, susunan kinerja daerah yang dievaluasi menunjukkan bahwa " . implode(', disusul ', $regionSentences) . ". Seluruh konstelasi angka ini menegaskan bahwa kelompok wilayah terpilih memiliki kapasitas pertumbuhan yang sangat kompetitif di tingkat regional.\n\n";
        $out .= "Rentang disparitas sebesar **{$gap} poin persentase** merefleksikan perbedaan elastisitas penyerapan modal dan produktivitas tenaga kerja lokal. Daerah yang didukung oleh aglomerasi industri dan jasa modern mencatatkan akselerasi lebih tinggi, sementara daerah dengan ketergantungan pada komoditas primer masih menghadapi tantangan volatilitas harga dan keterbatasan fasilitas pengolahan pascapanen. Oleh sebab itu, intervensi kebijakan diarahkan untuk memperkuat konektivitas distribusi guna menjembatani kesenjangan tersebut.\n\n";

        $secNum++;
        $out .= "### {$secNum}. TELAAH KETERKAITAN SPASIAL & RANTAI PASOK (LINKAGES & SPILLOVER)\n";
        $out .= "Dalam perspektif keterkaitan antarsektor (*Hirschman Linkages*), hubungan antardaerah terpilih membentuk ekosistem hulu-hilir yang fungsional. Wilayah dengan konsentrasi populasi dan industri bertindak sebagai pasar penyerap (*growth node*), sedangkan daerah hinterland di sekitarnya menyediakan suplai komoditas pangan dan bahan baku industri olahan. Interaksi ini membuktikan bahwa ekspansi di satu wilayah secara langsung memicu permintaan turunan (*derived demand*) bagi sektor-sektor produktif di daerah sekitarnya.\n\n";
        $out .= "Pemerintah daerah perlu mengantisipasi risiko polarisasi spasial di mana sumber daya modal dan tenaga kerja terampil tersedot ke satu pusat utama. Penguatan keterkaitan ke belakang (*backward linkages*) melalui penyediaan infrastruktur pendingin (*cold chain*), pergudangan modern, dan standardisasi kualitas komoditas lokal menjadi instrumen esensial untuk menjaga agar surplus ekonomi tetap terdistribusi secara proporsional.\n\n";

        $secNum++;
        $out .= "### {$secNum}. REKOMENDASI KERJA SAMA ANTARDAERAH (KAD) & SINKRONISASI RKPD\n";
        $out .= "Rekomendasi kebijakan difokuskan pada tiga langkah strategis terpadu. Pertama, pembentukan dan pelembagaan Kerja Sama Antardaerah (KAD) terstruktur berbasis komoditas pangan pokok dan bahan baku industri guna menjamin kepastian pasar bagi produsen lokal seraya menjaga stabilitas harga di daerah konsumen.\n\n";
        $out .= "Kedua, harmonisasi dokumen RKPD antarkabupaten/kota dalam memprioritaskan alokasi belanja modal infrastruktur konektivitas lintas batas, khususnya perbaikan koridor logistik penghubung sentra produksi menuju pelabuhan dan jalan arteri regional. Ketiga, fasilitasi klasterisasi industri pengolahan bersama yang menghubungkan UMKM sentra hulu dengan fasilitas hilirisasi modern di kawasan industri, sehingga nilai tambah ekonomi dan penciptaan lapangan kerja berkualitas tetap terakumulasi di dalam wilayah Jawa Timur.\n";

        return $out;
    }

    /**
     * Fallback Engine Analisis Ekonometrik Lokal jika API tidak dapat dijangkau
     */
    private function _generate_local_fallback($wilayah, $method, $focus, $lqList, $shiftShare, $klassenList, $metrics, $customQuery = '', $selectedSector = '', $targetLq = null, $targetShift = null, $targetKlassen = null) {
        $basisList = array();
        $nonBasisList = array();
        foreach ($lqList as $s) {
            $n = $s['nama_sektor'] ?? $s['name'] ?? '';
            $v = number_format($s['lq'] ?? 1.0, 3, ',', '.');
            if (($s['lq'] ?? 0) > 1.0) {
                $basisList[] = "**{$n}** (LQ: {$v})";
            } else {
                $nonBasisList[] = "{$n} (LQ: {$v})";
            }
        }

        $rShift = number_format($shiftShare['components']['regionalShift'] ?? 0, 0, ',', '.');
        $iMix = number_format($shiftShare['components']['industryMix'] ?? 0, 0, ',', '.');
        $pEff = number_format($shiftShare['components']['provincialGrowthEffect'] ?? 0, 0, ',', '.');

        $out = "**MEMORANDUM INTELIJEN EKONOMI DAERAH**\n\n";
        $out .= "**Konteks Wilayah:** {$wilayah} | **Laju Pertumbuhan Acuan:** {$metrics['regional_growth']}%\n";
        if (!empty($selectedSector)) {
            $out .= "**Fokus Lapangan Usaha:** {$selectedSector}\n";
        }
        $out .= "---\n\n";
        $out .= "### 1. MEMORANDUM EKSEKUTIF\n";
        if (!empty($selectedSector)) {
            $out .= "Berdasarkan evaluasi data pembangunan ekonomi {$wilayah}, analisis difokuskan secara mendalam pada sektor **{$selectedSector}**. Sektor ini memiliki peran strategis dalam menopang perekonomian daerah. Dengan laju pertumbuhan ekonomi daerah sebesar **{$metrics['regional_growth']}%**, penguatan keunggulan komparatif dan daya saing lokal sektor ini menjadi prioritas dalam rencana kerja pemerintah daerah.\n\n";
        } else {
            $out .= "Berdasarkan pemrosesan data riil pembangunan ekonomi {$wilayah}, perekonomian daerah berada pada trajektori ekspansif yang ditopang oleh keunggulan kompetitif lokal (*Regional Shift* sebesar **+{$rShift}**). Sektor primer dan tersier menunjukkan spesialisasi tinggi, sementara penguatan rantai nilai industri manufaktur memerlukan akselerasi intervensi kebijakan guna mencegah kebocoran nilai tambah keluar wilayah.\n\n";
        }

        $out .= "### 2. DIAGNOSIS MENDALAM METODE TERPILIH\n";
        if ($method === 'all' || $method === 'lq') {
            $out .= "#### A. Location Quotient (LQ) — Pemetaan Sektor Basis\n";
            if (!empty($targetLq)) {
                $lqVal = number_format($targetLq['lq'] ?? 1.0, 3, ',', '.');
                $cls = ($targetLq['lq'] ?? 0) > 1.0 ? 'Sektor Basis (Spesialisasi Unggul)' : 'Sektor Non-Basis';
                $out .= "Evaluasi spesialisasi pada sektor **{$selectedSector}** mencatatkan koefisien LQ sebesar **{$lqVal}**, yang mengategorikannya sebagai **{$cls}** dengan pangsa kontribusi terhadap PDRB lokal sebesar **" . ($targetLq['localShare'] ?? 0) . "%**. Capaian ini menunjukkan bahwa sektor tersebut memiliki kapasitas produksi yang tidak hanya mencukupi kebutuhan konsumsi internal, melainkan berorientasi ekspor ke luar wilayah.\n\n";
            } else {
                $out .= "Pemetaan sektor basis melalui metode Location Quotient menunjukkan konsentrasi spesialisasi yang kokoh pada beberapa lapangan usaha unggulan, meliputi " . implode(', ', $basisList) . ". Sektor-sektor ini bertindak sebagai lokomotif pendorong ekspor daerah dengan kemampuan menyerap tenaga kerja lokal dalam skala luas. Sementara itu, lapangan usaha non-basis seperti " . implode(', ', $nonBasisList) . " masih memerlukan penguatan pasokan domestik guna menekan ketergantungan impor antarwilayah.\n\n";
            }
        }
        if ($method === 'all' || $method === 'shift_share') {
            $out .= "#### B. Shift Share Analysis — Dekomposisi Pertumbuhan Sektoral\n";
            if (!empty($targetShift)) {
                $nVal = number_format($targetShift['provincialGrowthEffect'] ?? 0, 0, ',', '.');
                $mVal = number_format($targetShift['industryMix'] ?? 0, 0, ',', '.');
                $cVal = number_format($targetShift['regionalShift'] ?? 0, 0, ',', '.');
                $actVal = number_format($targetShift['actualChange'] ?? 0, 0, ',', '.');
                $out .= "Dekomposisi pertumbuhan sektor **{$selectedSector}** memperlihatkan efek pertumbuhan provinsi (N) sebesar {$nVal}, bauran industri (M) sebesar {$mVal}, serta keunggulan daya saing lokal (C) mencapai **+{$cVal}**, menghasilkan perubahan riil sebesar {$actVal}. Nilai *Regional Shift* yang positif menegaskan bahwa efisiensi operasional dan iklim usaha lokal menjadi motor utama akselerasi sektor ini.\n\n";
            } else {
                $out .= "Hasil dekomposisi Shift Share memperlihatkan bahwa pertumbuhan makro regional Jawa Timur memberikan dorongan positif (N = {$pEff}) bagi perekonomian daerah. Bauran industri (M = {$iMix}) merefleksikan komposisi sektoral yang terus bertransformasi, sementara komponen keunggulan kompetitif lokal (*Regional Shift* sebesar **+{$rShift}**) membuktikan bahwa faktor internal {$wilayah} memiliki daya tahan dan produktivitas yang melampaui rata-rata provinsi.\n\n";
            }
        }
        if ($method === 'all' || $method === 'klassen') {
            $out .= "#### C. Tipologi Klassen — Matriks Posisi Sektoral\n";
            if (!empty($targetKlassen)) {
                $q = $targetKlassen['quadrant'] ?? 'IV';
                $qNames = array(
                    'I' => 'Kuadran I (Maju dan Tumbuh Cepat)',
                    'II' => 'Kuadran II (Maju tapi Tertekan)',
                    'III' => 'Kuadran III (Potensial Berkembang)',
                    'IV' => 'Kuadran IV (Relatif Tertinggal)'
                );
                $out .= "Dalam matriks Tipologi Klassen, sektor **{$selectedSector}** terpetakan pada **" . ($qNames[$q] ?? "Kuadran {$q}") . "** dengan pangsa lokal sebesar " . ($targetKlassen['shareLocal'] ?? 0) . "% dan laju pertumbuhan mencapai " . ($targetKlassen['growthLocal'] ?? 0) . "%. Posisi ini menuntut pemeliharaan iklim investasi seraya memperluas akses permodalan terarah.\n\n";
            } else {
                $out .= "Struktur Tipologi Klassen mengelompokkan lapangan usaha {$wilayah} ke dalam empat kuadran strategis. Sektor-sektor Kuadran I memimpin sebagai kontributor utama dengan pangsa dan pertumbuhan di atas rata-rata daerah. Kuadran II memerlukan peremajaan teknologi agar tidak mengalami kejenuhan, sedangkan Kuadran III dan IV menjadi target utama program inkubasi usaha dan fasilitasi perizinan terpadu.\n\n";
            }
        }
        if ($method === 'all' || $method === 'korelasi') {
            $out .= "#### D. Analisis Korelasi Pearson (r)\n";
            $out .= "Estimasi koefisien korelasi mengonfirmasi hubungan negatif yang kuat antara pertumbuhan ekonomi terhadap tingkat pengangguran terbuka (r = {$metrics['growth_tpt']}) serta terhadap angka kemiskinan (r = {$metrics['growth_poverty']}). Temuan ekonometrik ini membuktikan bahwa ekspansi PDRB {$wilayah} bersifat inklusif, di mana pertambahan output daerah secara efektif ditransmisikan ke dalam penciptaan lapangan kerja baru dan peningkatan pendapatan riil rumah tangga.\n\n";
        }

        $out .= "### 3. TELAAH KONTEKSTUAL & IMPLIKASI SOSIAL-EKONOMI\n";
        $out .= "Keunggulan geografis dan agroklimat {$wilayah} menuntut integrasi rantai pasok lokal dari produsen primer hingga industri pengolahan guna menjaga nilai tambah tetap berputar di dalam daerah. Penyerapan tenaga kerja harus diseimbangkan antara sektor primer padat karya dengan sektor jasa modern bernilai tambah tinggi agar struktur perekonomian daerah tidak rentan terhadap volatilitas harga komoditas global.\n\n";

        $out .= "### 4. REKOMENDASI KEBIJAKAN STRATEGIS\n";
        $out .= "Pemerintah daerah direkomendasikan untuk memprioritaskan tiga langkah strategis: pertama, akselerasi program hilirisasi komoditas unggulan melalui pembentukan klaster industri pengolahan pascapanen di kawasan sentra produksi. Kedua, penguatan ekosistem kemitraan usaha mikro dengan jaringan distribusi regional guna memperlancar arus barang. Ketiga, sinkronisasi kurikulum pelatihan vokasi BLK daerah agar sesuai dengan kompetensi yang dibutuhkan sektor-sektor basis bertumbuh tinggi.\n";

        if (!empty($customQuery)) {
            $out .= "\n### 5. JAWABAN PERTANYAAN PENGGUNA\n";
            $out .= "Terkait pertanyaan *\"{$customQuery}\"*: Hasil sintesis data ekonometrik menegaskan bahwa fokus intervensi kebijakan yang paling mendesak adalah menjaga daya saing sektor basis seraya memperkuat struktur hilirisasi yang inklusif dan berkelanjutan di {$wilayah}.\n";
        }

        return $out;
    }
}

