<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * M_analysis — Layanan Khusus Komputasi Analisis Ekonomi Daerah (Fase 1 Modularisasi)
 * Bertanggung jawab menangani kalkulasi Location Quotient (LQ), Shift-Share, 
 * Tipologi Klassen, dan Korelasi Pearson secara independen & modular.
 */
class M_analysis extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    /**
     * Hitung Location Quotient (LQ)
     */
    public function calculate_lq($sectors) {
        if (empty($sectors) || !is_array($sectors)) {
            return array();
        }

        $localTotal = 0;
        $referenceTotal = 0;
        foreach ($sectors as $s) {
            $localTotal += ($s['employmentCurrent'] ?? 0);
            $referenceTotal += ($s['provinceEmploymentCurrent'] ?? 0);
        }

        $rows = array();
        foreach ($sectors as $s) {
            $localShare = ($localTotal > 0) ? (($s['employmentCurrent'] ?? 0) / $localTotal) : 0;
            $referenceShare = ($referenceTotal > 0) ? (($s['provinceEmploymentCurrent'] ?? 0) / $referenceTotal) : 0;
            $lq = ($referenceShare > 0) ? ($localShare / $referenceShare) : 0;

            $s['localShare'] = round($localShare * 100, 2);
            $s['referenceShare'] = round($referenceShare * 100, 2);
            $s['lq'] = round($lq, 3);
            $s['classification'] = ($lq > 1) ? 'Basis' : 'Nonbasis';
            $s['interpretation'] = ($lq > 1) ? 'Konsentrasi relatif lebih tinggi daripada provinsi' : 'Konsentrasi relatif lebih rendah daripada provinsi';
            $rows[] = $s;
        }
        return $rows;
    }

    /**
     * Hitung Shift-Share Analysis
     */
    public function calculate_shift_share($sectors) {
        if (empty($sectors) || !is_array($sectors)) {
            return array('rows' => array(), 'provincialGrowth' => 0, 'localGrowth' => 0, 'localTotalBase' => 0, 'localTotalCurrent' => 0, 'components' => array());
        }

        $localTotalBase = 0;
        $localTotalCurrent = 0;
        $referenceTotalBase = 0;
        $referenceTotalCurrent = 0;

        foreach ($sectors as $s) {
            $localTotalBase += ($s['employmentBase'] ?? 0);
            $localTotalCurrent += ($s['employmentCurrent'] ?? 0);
            $referenceTotalBase += ($s['provinceEmploymentBase'] ?? 0);
            $referenceTotalCurrent += ($s['provinceEmploymentCurrent'] ?? 0);
        }

        $provincialGrowth = ($referenceTotalBase > 0) ? ($referenceTotalCurrent / $referenceTotalBase - 1) : 0;

        $rows = array();
        $sumProvEffect = 0;
        $sumIndustryMix = 0;
        $sumRegionalShift = 0;

        foreach ($sectors as $s) {
            $base = $s['employmentBase'] ?? 0;
            $curr = $s['employmentCurrent'] ?? 0;
            $refBase = $s['provinceEmploymentBase'] ?? 0;
            $refCurr = $s['provinceEmploymentCurrent'] ?? 0;

            $localGrowth = ($base > 0) ? ($curr / $base - 1) : 0;
            $sectorRefGrowth = ($refBase > 0) ? ($refCurr / $refBase - 1) : 0;

            $provGrowthEffect = $base * $provincialGrowth;
            $industryMix = $base * ($sectorRefGrowth - $provincialGrowth);
            $regShift = $base * ($localGrowth - $sectorRefGrowth);
            $actualChange = $curr - $base;

            $sumProvEffect += $provGrowthEffect;
            $sumIndustryMix += $industryMix;
            $sumRegionalShift += $regShift;

            $s['localGrowth'] = round($localGrowth * 100, 2);
            $s['sectorReferenceGrowth'] = round($sectorRefGrowth * 100, 2);
            $s['provincialGrowthEffect'] = round($provGrowthEffect, 0);
            $s['industryMix'] = round($industryMix, 0);
            $s['regionalShift'] = round($regShift, 0);
            $s['actualChange'] = round($actualChange, 0);
            $s['totalEffect'] = round($provGrowthEffect + $industryMix + $regShift, 0);
            $rows[] = $s;
        }

        return array(
            'rows' => $rows,
            'provincialGrowth' => round($provincialGrowth * 100, 2),
            'localGrowth' => round((($localTotalCurrent / ($localTotalBase ?: 1)) - 1) * 100, 2),
            'localTotalBase' => $localTotalBase,
            'localTotalCurrent' => $localTotalCurrent,
            'components' => array(
                'provincialGrowthEffect' => round($sumProvEffect, 0),
                'industryMix' => round($sumIndustryMix, 0),
                'regionalShift' => round($sumRegionalShift, 0),
                'actualChange' => round($localTotalCurrent - $localTotalBase, 0)
            )
        );
    }

    /**
     * Hitung Tipologi Klassen
     */
    public function calculate_klassen($sectors, $regionalGrowth = 0) {
        if (empty($sectors) || !is_array($sectors)) {
            return array();
        }

        $sumShare = 0;
        foreach ($sectors as $s) {
            $sumShare += ($s['shareLocal'] ?? 0);
        }
        $avgShare = count($sectors) ? ($sumShare / count($sectors)) : 0;

        $rows = array();
        foreach ($sectors as $s) {
            $shareLocal = (float)($s['shareLocal'] ?? 0);
            $growthLocal = (float)($s['growthLocal'] ?? 0);

            $shareAbove = $shareLocal >= $avgShare;
            $growthAbove = $growthLocal >= $regionalGrowth;

            if ($shareAbove && $growthAbove) {
                $quadrant = 'I';
                $classification = 'Sektor maju dan tumbuh cepat';
            } elseif ($shareAbove && !$growthAbove) {
                $quadrant = 'II';
                $classification = 'Sektor maju tetapi tertekan';
            } elseif (!$shareAbove && $growthAbove) {
                $quadrant = 'III';
                $classification = 'Sektor potensial berkembang';
            } else {
                $quadrant = 'IV';
                $classification = 'Sektor relatif tertinggal';
            }

            $s['averageSectorShare'] = round($avgShare, 2);
            $s['regionalGrowth'] = round($regionalGrowth, 2);
            $s['quadrant'] = $quadrant;
            $s['classification'] = $classification;
            $s['shareAbove'] = $shareAbove;
            $s['growthAbove'] = $growthAbove;
            $s['shareGap'] = round($shareLocal - $avgShare, 2);
            $s['growthGap'] = round($growthLocal - $regionalGrowth, 2);
            $rows[] = $s;
        }

        return $rows;
    }

    /**
     * Hitung Korelasi Pearson (r)
     */
    public function pearson_correlation($x, $y) {
        $n = min(count($x), count($y));
        if ($n < 2) return 0;

        $xMean = array_sum(array_slice($x, 0, $n)) / $n;
        $yMean = array_sum(array_slice($y, 0, $n)) / $n;

        $num = 0;
        $denX = 0;
        $denY = 0;

        for ($i = 0; $i < $n; $i++) {
            $xd = $x[$i] - $xMean;
            $yd = $y[$i] - $yMean;
            $num += ($xd * $yd);
            $denX += ($xd * $xd);
            $denY += ($yd * $yd);
        }

        $den = sqrt($denX) * sqrt($denY);
        return ($den == 0) ? 0 : round($num / $den, 4);
    }

    /**
     * Interpretasi Kekuatan Korelasi
     */
    public function correlation_strength($r) {
        $abs = abs($r);
        if ($abs >= 0.8) return 'Sangat kuat';
        if ($abs >= 0.6) return 'Kuat';
        if ($abs >= 0.4) return 'Sedang';
        if ($abs >= 0.2) return 'Lemah';
        return 'Sangat lemah';
    }
}
