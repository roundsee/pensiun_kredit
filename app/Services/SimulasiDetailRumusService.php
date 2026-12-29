<?php

namespace App\Services;

use App\Models\ProductStruct;
use Carbon\Carbon;

class SimulasiDetailRumusService
{
    public const IURAN_TETAP = 10000.0;

    public const MATERAI = 80000.0;

    public const SISA_GAJI_MINIMAL = 110000.0;

    /** @var array<int, string> */
    private const PRODUCT_STRUCT_CURRENCY_FIELDS = [
        'plafond_min', 'plafond_max', 'taspen', 'asabri', 'materai', 'data_maintenance', 'simpanan_pokok',
    ];

    /** @var array<int, string> */
    private const PRODUCT_STRUCT_PERCENT_FIELDS = [
        'rate_percent', 'provisi_percent', 'admin_percent', 'admin_angsuran_percent',
        'dbr_percent', 'tata_laksana', 'tata_laksana_plus_percent', 'max_ext_fee',
    ];

    /** @var array<int, string> */
    private const PRODUCT_STRUCT_INTEGER_FIELDS = [
        'tenor_max', 'usia_masuk_min', 'usia_masuk_max', 'usia_max',
        'blokir_angsuran', 'sort_order',
    ];

    /** @var array<string, string> Field product_struct => field override di simulasi */
    private const PRODUCT_STRUCT_OVERRIDE_FIELDS = [
        'rate_percent' => 'rate_percent_override',
        'admin_angsuran_percent' => 'admin_angsuran_percent_override',
        'tata_laksana_plus_percent' => 'tata_laksana_plus_percent_override',
        'simpanan_pokok' => 'simpanan_pokok',
    ];

    /** @var array<string, ProductStruct|null> */
    private array $structCache = [];

    public function __construct(
        private readonly KbSimulationExcelService $simulationService,
        private readonly ProductStructLogService $productStructLogService,
    ) {}

    /**
     * Susun rincian asal-usul nilai simulasi (komponen, nilai, rumus).
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{komponen: string, nilai: float, nilai_text?: string, rumus: string}>
     */
    public function build(array $data): array
    {
        $plafond = $this->num($data, 'plafond');
        $tenor = (int) $this->num($data, 'tenor');
        $tenorMax = (int) $this->num($data, 'tenor_max');
        $plafondMax = $this->num($data, 'plafond_max');
        $angsuran = $this->num($data, 'angsuran');
        $biayaAdmAngs = $this->num($data, 'biaya_adm_angs');
        $totalAngsuran = $this->num($data, 'total_angsuran');
        $dataMaintenance = $this->num($data, 'data_maintenance');
        $provisi = $this->num($data, 'provisi');
        $administrasi = $this->num($data, 'administrasi');
        $asuransi = $this->num($data, 'asuransi');
        $extraPremi = $this->num($data, 'extra_premi');
        $blokirCount = (int) $this->num($data, 'blokir_angsuran');
        $blokirAmount = $this->num($data, 'amount_blokir_angsuran');
        $pelunasan = $this->num($data, 'pelunasan');
        $simpananPokok = $this->num($data, 'simpanan_pokok');
        $tataLaksana = $this->num($data, 'tata_laksana');
        $totalBiaya = $this->num($data, 'total_biaya');
        $sisaGajiSaatPengajuan = $this->num($data, 'sisa_gaji_saat_pengajuan');
        $sisaGajiAkhir = $this->num($data, 'sisa_gaji_akhir');
        $terimaBersih = $this->num($data, 'terima_bersih');

        $struct = $this->resolveStruct($data);
        $instansi = trim((string) ($data['instansi'] ?? ''));
        $bankTujuan = trim((string) ($data['bank_tujuan'] ?? ''));
        $tataLaksanaPercent = $this->toFraction((float) ($struct?->tata_laksana ?? 0.0)) * 100;
        $tataLaksanaPlusPercent = $this->toFraction((float) ($this->num($data, 'tata_laksana_plus_percent_override'))) * 100;
        $flagging = $this->resolveFlagging($struct, $instansi);
        // Materai dari product_struct; row lama (null/kosong) tetap 80000.
        $materai = ($struct?->materai !== null && $struct?->materai !== '')
            ? (float) $struct->materai
            : self::MATERAI;

        // Rate kredit dipakai sebagai bunga anuitas (PMT) untuk menghitung angsuran
        // dan sebagai discount rate (PV) saat menghitung Plafond Max.
        $rateOverride = $data['rate_percent_override'] ?? null;
        $hasRateOverride = $rateOverride !== null && $rateOverride !== '';
        $rateSource = $hasRateOverride
            ? (float) $rateOverride
            : (float) ($struct?->rate_percent ?? 0.0);
        $rateAnnualPercent = $this->toFraction($rateSource) * 100;
        $rateMonthlyPercent = $rateAnnualPercent / 12;
        $rateSourceLabel = $hasRateOverride
            ? 'input simulasi (override)'
            : 'product struct';
        $bankLabel = $bankTujuan !== '' ? $bankTujuan : '-';

        $pmt = max(0.0, $angsuran - self::IURAN_TETAP);
        $admPercent = $angsuran > 0
            ? round((($biayaAdmAngs - $dataMaintenance) / $angsuran) * 100, 4)
            : 0.0;
        $provisiPercent = $plafond > 0 ? round(($provisi / $plafond) * 100, 4) : 0.0;
        $administrasiPercent = $plafond > 0 ? round(($administrasi / $plafond) * 100, 4) : 0.0;
        $asuransiPercent = $plafond > 0 ? round(($asuransi / $plafond) * 100, 4) : 0.0;

        $rows = [];

        $rows[] = [
            'komponen' => 'Rate Kredit',
            'nilai' => $rateAnnualPercent,
            'nilai_text' => $this->pct($rateAnnualPercent).' / tahun',
            'rumus' => sprintf(
                'Rate %s (%s: %s) → bunga per bulan %s (rate tahunan ÷ 12). Dipakai untuk menghitung pokok angsuran (anuitas/PMT) dan Plafond Max (PV).',
                $this->pct($rateAnnualPercent),
                $bankLabel,
                $rateSourceLabel,
                $this->pct($rateMonthlyPercent)
            ),
        ];

        $rows[] = [
            'komponen' => 'Angsuran',
            'nilai' => $angsuran,
            'rumus' => $tenor > 0 && $plafond > 0
                ? sprintf(
                    'Pokok angsuran (anuitas) %s + iuran tetap %s. Anuitas dihitung dari plafond %s, bunga %s/bulan, tenor %d bulan.',
                    $this->rp($pmt),
                    $this->rp(self::IURAN_TETAP),
                    $this->rp($plafond),
                    $this->pct($rateMonthlyPercent),
                    $tenor
                )
                : '-',
        ];

        $rows[] = [
            'komponen' => 'Adm Angsuran',
            'nilai' => $biayaAdmAngs,
            'rumus' => 'Angsuran ('.$this->rp($angsuran).') × adm_proc ('.$this->pct($admPercent).') + data_maintenance ('.$this->rp($dataMaintenance).')',
        ];

        $rows[] = [
            'komponen' => 'Total Angsuran',
            'nilai' => $totalAngsuran,
            'rumus' => 'Angsuran ('.$this->rp($angsuran).') + Adm Angsuran ('.$this->rp($biayaAdmAngs).')',
        ];

        $rows[] = [
            'komponen' => 'Provisi',
            'nilai' => $provisi,
            'rumus' => 'Plafond ('.$this->rp($plafond).') × '.$this->pct($provisiPercent),
        ];

        $rows[] = [
            'komponen' => 'Administrasi',
            'nilai' => $administrasi,
            'rumus' => 'Plafond ('.$this->rp($plafond).') × '.$this->pct($administrasiPercent),
        ];

        $rows[] = [
            'komponen' => 'Asuransi',
            'nilai' => $asuransi,
            'rumus' => 'Plafond ('.$this->rp($plafond).') × '.$this->pct($asuransiPercent),
        ];

        if ($extraPremi > 0) {
            $rows[] = [
                'komponen' => 'Extra Premi',
                'nilai' => $extraPremi,
                'rumus' => 'Biaya tambahan premi',
            ];
        }

        $rows[] = [
            'komponen' => 'Blokir Angsuran',
            'nilai' => $blokirAmount,
            'rumus' => $blokirCount.' × Total Angsuran ('.$this->rp($totalAngsuran).')',
        ];

        $rows[] = [
            'komponen' => 'Tata Laksana',
            'nilai' => $tataLaksana,
            'rumus' => sprintf(
                'Plafond (%s) × tarif tata laksana (%s) + flagging (%s: %s) + materai (%s) + Plafond (%s) × ext tata laksana (%s)',
                $this->rp($plafond),
                $this->pct($tataLaksanaPercent),
                $instansi !== '' ? ucfirst(strtolower($instansi)) : '-',
                $this->rp($flagging),
                $this->rp($materai),
                $this->rp($plafond),
                $this->pct($tataLaksanaPlusPercent)
            ),
        ];

        if ($pelunasan > 0) {
            $rows[] = [
                'komponen' => 'Pelunasan',
                'nilai' => $pelunasan,
                'rumus' => 'Nilai pelunasan yang diinput',
            ];
        }

        if ($simpananPokok > 0) {
            $rows[] = [
                'komponen' => 'Simpanan Pokok',
                'nilai' => $simpananPokok,
                'rumus' => 'Nilai simpanan pokok yang diinput',
            ];
        }

        $rows[] = [
            'komponen' => 'Total Biaya',
            'nilai' => $totalBiaya,
            'rumus' => 'Provisi + Administrasi + Asuransi + Blokir Angsuran + Tata Laksana + Pelunasan + Simpanan Pokok',
        ];

        $rows[] = [
            'komponen' => 'Sisa Gaji Akhir',
            'nilai' => $sisaGajiAkhir,
            'rumus' => 'Sisa gaji saat pengajuan ('.$this->rp($sisaGajiSaatPengajuan).') − Total Angsuran ('.$this->rp($totalAngsuran).')',
        ];

        $rows[] = [
            'komponen' => 'Terima Bersih',
            'nilai' => $terimaBersih,
            'rumus' => 'Plafond ('.$this->rp($plafond).') − Total Biaya ('.$this->rp($totalBiaya).')',
        ];

        $usiaMaxProduct = (int) ($struct?->usia_max ?? 0);
        $tenorMaxProduct = (int) ($struct?->tenor_max ?? 0);
        $plafondMaxProduct = (float) ($struct?->plafond_max ?? 0.0);
        $dbrPercent = $this->toFraction((float) ($struct?->dbr_percent ?? 0.0)) * 100;
        $sisaGaji = $sisaGajiSaatPengajuan > 0
            ? $sisaGajiSaatPengajuan
            : max(0.0, $this->num($data, 'gaji_pensiun') - $this->num($data, 'angsuran_lain'));
        $tanggalSimulasi = $data['tgl_permohonan'] ?? $data['tanggal_simulasi'] ?? null;

        $rows[] = [
            'komponen' => 'Tenor Max',
            'nilai' => $tenorMax,
            'nilai_text' => $tenorMax > 0 ? number_format($tenorMax, 0, ',', '.').' bulan' : '-',
            'rumus' => sprintf(
                'Batas tenor dari sisa masa (%s) s/d (%d) usia_max, dibatasi tenor_max (%d) product struct',
                $this->ageText($data['tanggal_lahir'] ?? null, $tanggalSimulasi),
                $usiaMaxProduct,
                $tenorMaxProduct
            ),
        ];

        $rows[] = [
            'komponen' => 'Plafond Max',
            'nilai' => $plafondMax,
            'nilai_text' => $this->rp($plafondMax),
            'rumus' => sprintf(
                'PV (bunga %s/bulan) dari basis angsuran (DBR (%s x %s) / sisa gaji (%s)) pada tenor (%d bulan), dibatasi plafond_max (%s) product struct',
                $this->pct($rateMonthlyPercent),
                $this->pct($dbrPercent),
                $this->rp($sisaGaji),
                $this->rp(self::SISA_GAJI_MINIMAL),
                $tenor > 0 ? $tenor : $tenorMax,
                $this->rp($plafondMaxProduct)
            ),
        ];

        $rows[] = [
            'komponen' => 'Usia Lunas',
            'nilai' => $this->num($data, 'usia_lunas'),
            'nilai_text' => $this->usiaLunasText($data),
            'rumus' => sprintf(
                'Usia pada tanggal lunas (tgl_permohonan (%s) + tenor (%d))',
                $tanggalSimulasi !== null ? Carbon::parse($tanggalSimulasi)->toDateString() : '-',
                $tenor
            ),
        ];

        return $rows;
    }

    /**
     * Susun rincian product_struct yang dipakai saat simulasi dihitung.
     *
     * Bila $at diisi, versi yang ditampilkan adalah versi yang berlaku pada
     * waktu tersebut (dari log perubahan), bukan nilai product_struct terkini.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{label: string, value: string}>
     */
    public function buildProductStructDetail(array $data, mixed $at = null): array
    {
        $lookup = array_values(array_filter([
            trim((string) ($data['bank_tujuan'] ?? '')),
            trim((string) ($data['produk'] ?? '')),
            trim((string) ($data['jenis_pensiun'] ?? '')),
        ], static fn ($part) => $part !== ''));

        $snapshot = null;
        $fromLog = false;

        if ($at !== null && $at !== '') {
            $keys = $this->simulationService->productStructKeys(
                (string) ($data['bank_tujuan'] ?? ''),
                (string) ($data['produk'] ?? ''),
                (string) ($data['jenis_pensiun'] ?? ''),
                isset($data['pendana']) ? (string) $data['pendana'] : null
            );
            $resolved = $this->productStructLogService->resolveAt($keys, $at);
            $snapshot = $resolved['data'];
            $fromLog = $resolved['from_log'];
        }

        if ($snapshot === null) {
            $struct = $this->resolveStruct($data);
            $snapshot = $struct?->getAttributes();
        }

        if ($snapshot === null) {
            return [];
        }

        $rows = [[
            'label' => 'Kunci simulasi',
            'value' => $lookup !== [] ? implode(' / ', $lookup) : '-',
        ]];

        if ($at !== null && $at !== '') {
            $parsedAt = rescue(fn () => Carbon::parse($at), null, false);
            $rows[] = [
                'label' => 'Waktu simulasi disimpan',
                'value' => $parsedAt !== null ? $parsedAt->format('d-m-Y H:i') : '-',
            ];
            $rows[] = [
                'label' => 'Sumber data',
                'value' => $fromLog ? 'Log perubahan RAC' : 'RAC saat ini',
            ];
        }

        foreach ($this->productStructFieldLabels() as $field => $label) {
            $display = $this->productStructDisplayValue($field, $snapshot[$field] ?? null, $data);
            $rows[] = [
                'label' => $label,
                'value' => $display['value'].($display['deviated'] ? ' (DEVIASI)' : ''),
            ];
        }

        return $rows;
    }

    /** @return array<string, string> */
    private function productStructFieldLabels(): array
    {
        return [
            'produk' => 'Produk',
            'kantor_bayar' => 'Kantor Bayar',
            'pendana' => 'Pendana',
            'plafond_min' => 'Plafond min',
            'plafond_max' => 'Plafond max',
            'tenor_max' => 'Tenor max',
            'rate_percent' => 'Rate Kredit',
            'provisi_percent' => 'Provisi',
            'admin_percent' => 'Administrasi',
            'admin_angsuran_percent' => 'Admin Angsuran',
            'dbr_percent' => 'DBR',
            'usia_masuk_min' => 'Usia Masuk min',
            'usia_masuk_max' => 'Usia Masuk max',
            'usia_max' => 'Usia max',
            'blokir_angsuran' => 'Blokir Angsuran',
            'data_maintenance' => 'Data Maintenance',
            'tata_laksana' => 'Tata Laksana',
            'tata_laksana_plus_percent' => 'Tata Laksana Plus',
            'max_ext_fee' => 'Max Ext Fee',
            'taspen' => 'Taspen',
            'asabri' => 'Asabri',
            'materai' => 'Materai',
            'simpanan_pokok' => 'Simpanan Pokok',
            'sort_order' => 'Sort Order',
        ];
    }

    /**
     * Tentukan nilai yang ditampilkan: nilai simulasi dipakai bila ada override
     * yang berbeda dengan nilai product_struct, lalu ditandai DEVIASI.
     *
     * @param  array<string, mixed>  $data
     * @return array{value: string, deviated: bool}
     */
    private function productStructDisplayValue(string $field, mixed $structValue, array $data): array
    {
        $overrideKey = self::PRODUCT_STRUCT_OVERRIDE_FIELDS[$field] ?? null;
        $structText = $this->formatProductStructValue($field, $structValue);

        if ($overrideKey === null || ! array_key_exists($overrideKey, $data)) {
            return ['value' => $structText, 'deviated' => false];
        }

        $override = $data[$overrideKey];
        // Empty override tersimpan sebagai 0 pada kolom float; anggap sebagai
        // "tidak ada override" agar tidak salah ditandai.
        if ($override === null || $override === '' || ! is_numeric($override) || (float) $override === 0.0) {
            return ['value' => $structText, 'deviated' => false];
        }

        if (is_numeric($structValue)) {
            $structNormalized = $this->normalizeOverrideForComparison($field, (float) $structValue);
            $overrideNormalized = $this->normalizeOverrideForComparison($field, (float) $override);

            if (abs($structNormalized - $overrideNormalized) < 0.0000001) {
                return ['value' => $structText, 'deviated' => false];
            }
        }

        return [
            'value' => $this->formatProductStructValue($field, $override),
            'deviated' => true,
        ];
    }

    private function normalizeOverrideForComparison(string $field, float $value): float
    {
        return in_array($field, self::PRODUCT_STRUCT_PERCENT_FIELDS, true)
            ? $this->toFraction($value)
            : $value;
    }

    private function formatProductStructValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($field, self::PRODUCT_STRUCT_CURRENCY_FIELDS, true)) {
            return $this->rp((float) $value);
        }

        if (in_array($field, self::PRODUCT_STRUCT_PERCENT_FIELDS, true)) {
            return $this->pct($this->toFraction((float) $value) * 100);
        }

        if (in_array($field, self::PRODUCT_STRUCT_INTEGER_FIELDS, true)) {
            return number_format((float) $value, 0, ',', '.');
        }

        return (string) $value;
    }

    /**
     * Cek apakah rincian tersimpan belum memakai format terkini (komponen
     * Rate Kredit/Tenor Max/Plafond Max/Usia Lunas dan rumus Tata Laksana
     * berparameter) sehingga perlu disusun ulang saat ditampilkan.
     *
     * @param  array<int, mixed>  $detail
     */
    public function isOutdated(array $detail): bool
    {
        if (empty($detail)) {
            return true;
        }

        $komponen = array_map(
            static fn ($row) => is_array($row) ? ($row['komponen'] ?? null) : null,
            $detail
        );

        foreach (['Rate Kredit', 'Tenor Max', 'Plafond Max', 'Usia Lunas'] as $required) {
            if (! in_array($required, $komponen, true)) {
                return true;
            }
        }

        foreach ($detail as $row) {
            if (! is_array($row) || ($row['komponen'] ?? null) !== 'Tata Laksana') {
                continue;
            }

            if (! str_contains((string) ($row['rumus'] ?? ''), 'tarif tata laksana (')) {
                return true;
            }
        }

        return false;
    }

    private function resolveStruct(array $data): ?ProductStruct
    {
        $bankTujuan = (string) ($data['bank_tujuan'] ?? '');
        $produk = (string) ($data['produk'] ?? '');
        $jenisPensiun = (string) ($data['jenis_pensiun'] ?? '');

        if ($bankTujuan === '' && $produk === '') {
            return null;
        }

        $cacheKey = strtolower($bankTujuan.'|'.$produk.'|'.$jenisPensiun);

        if (! array_key_exists($cacheKey, $this->structCache)) {
            $this->structCache[$cacheKey] = $this->simulationService->resolveProductStruct($bankTujuan, $produk, $jenisPensiun, isset($data['pendana']) ? (string) $data['pendana'] : null);
        }

        return $this->structCache[$cacheKey];
    }

    private function ageText(mixed $tanggalLahir, mixed $tanggalAcuan): string
    {
        if (empty($tanggalLahir) || empty($tanggalAcuan)) {
            return '-';
        }

        $diff = rescue(function () use ($tanggalLahir, $tanggalAcuan) {
            return Carbon::parse($tanggalLahir)->diff(Carbon::parse($tanggalAcuan));
        }, null, false);

        if ($diff === null) {
            return '-';
        }

        return sprintf('%d thn %d bln', $diff->y, $diff->m);
    }

    private function toFraction(float $value): float
    {
        return $value >= 1.0 ? $value / 100 : $value;
    }

    private function resolveFlagging(?ProductStruct $struct, string $instansi): float
    {
        if (strcasecmp($instansi, 'taspen') === 0) {
            return (float) ($struct?->taspen ?? 0.0);
        }

        if (strcasecmp($instansi, 'asabri') === 0) {
            return (float) ($struct?->asabri ?? 0.0);
        }

        return 0.0;
    }

    private function usiaLunasText(array $data): string
    {
        $text = trim((string) ($data['usia_lunas_text'] ?? ''));
        if ($text !== '' && $text !== '-') {
            return $text;
        }

        $tanggalLahir = $data['tanggal_lahir'] ?? null;
        $tanggalLunas = $data['tgl_lunas'] ?? null;

        if (! empty($tanggalLahir) && ! empty($tanggalLunas)) {
            $diff = rescue(function () use ($tanggalLahir, $tanggalLunas) {
                return Carbon::parse($tanggalLahir)->diff(Carbon::parse($tanggalLunas));
            }, null, false);

            if ($diff !== null) {
                return sprintf('%d thn %d bln', $diff->y, $diff->m);
            }
        }

        $usia = $this->num($data, 'usia_lunas');

        return $usia > 0 ? number_format($usia, 0, ',', '.').' thn' : '-';
    }

    private function num(array $data, string $key): float
    {
        $value = $data[$key] ?? 0;

        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function rp(float $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }

    private function pct(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');

        return $formatted.'%';
    }
}
