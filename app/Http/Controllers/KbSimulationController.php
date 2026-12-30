<?php

namespace App\Http\Controllers;

use App\Models\DataSimulasi;
use App\Models\ProductStruct;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\KbSimulationExcelService;
use App\Services\SimulasiDetailRumusService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class KbSimulationController extends Controller
{
    public function __construct(private readonly KbSimulationExcelService $kbSimulationExcelService)
    {
    }

    public function index(Request $request)
    {
        $options = $this->kbSimulationExcelService->getSelectOptions();
        $productStructs = ProductStruct::query()
            ->orderBy('sort_order')
            ->get([
                'produk',
                'tenor_max',
                'usia_max',
                'usia_masuk_min',
                'usia_masuk_max',
                'rate_percent',
                'dbr_percent',
                'admin_angsuran_percent',
                'provisi_percent',
                'admin_percent',
                'simpanan_pokok',
                'blokir_angsuran',
                'plafond_max',
                'tata_laksana',
                'max_ext_fee',
                'data_maintenance',
            ])
            ->mapWithKeys(function (ProductStruct $item) {
                return [
                    $item->produk => [
                        'tenor_max' => (int) ($item->tenor_max ?? 0),
                        'usia_max' => (int) ($item->usia_max ?? 0),
                        'usia_masuk_min' => (int) ($item->usia_masuk_min ?? 0),
                        'usia_masuk_max' => (int) ($item->usia_masuk_max ?? 0),
                        'rate_percent' => (float) ($item->rate_percent ?? 0),
                        'dbr_percent' => (float) ($item->dbr_percent ?? 0),
                        'admin_angsuran_percent' => (float) ($item->admin_angsuran_percent ?? 0),
                        'provisi_percent' => (float) ($item->provisi_percent ?? 0),
                        'admin_percent' => (float) ($item->admin_percent ?? 0),
                        'simpanan_pokok' => (float) ($item->simpanan_pokok ?? 0),
                        'blokir_angsuran' => (int) ($item->blokir_angsuran ?? 0),
                        'plafond_max' => (float) ($item->plafond_max ?? 0),
                        'tata_laksana' => (float) ($item->tata_laksana ?? 0),
                        'max_ext_fee' => (float) ($item->max_ext_fee ?? 0),
                        'data_maintenance' => (float) ($item->data_maintenance ?? 0),
                    ],
                ];
            })
            ->all();

        /** @var User|null $user */
        $user = Auth::user();

        $userRole = $user?->roleSlug() ?? User::ROLE_MARKETING;
        $canEditPricing = $user?->canEditKbPricing() ?? false;

        $initialData = null;
        $editId = $request->query('edit_data_simulasi');
        if ($editId !== null && $editId !== '') {
            $record = DataSimulasi::query()->find($editId);
            if ($record) {
                $parsedProduk = $this->kbSimulationExcelService->parseKodeProduk((string) $record->produk);
                $initialData = [
                    'id' => $record->id,
                    'produk' => $parsedProduk['produk'] !== '' ? $parsedProduk['produk'] : $record->produk,
                    'pendana' => $parsedProduk['pendana'] !== '' ? $parsedProduk['pendana'] : $this->kbSimulationExcelService->resolveKodePendana((string) $record->bank_tujuan, null, (string) $record->produk),
                    'jenis_pensiun' => $record->jenis_pensiun,
                    'mutasi' => $record->mutasi,
                    'bank_tujuan' => $record->bank_tujuan,
                    'bank_asal' => $record->bank_asal,
                    'keterangan' => $record->keterangan,
                    'nama_debitur' => $record->nama_debitur,
                    'tanggal_simulasi' => optional($record->tgl_permohonan)?->toDateString(),
                    'tanggal_lahir' => optional($record->tanggal_lahir)?->toDateString(),
                    'nomor_pensiun' => $record->nomor_pensiun,
                    'instansi' => $record->instansi,
                    'gaji_pensiun' => $record->gaji_pensiun,
                    'angsuran_lainnya' => null,
                    'simpanan_pokok' => $record->simpanan_pokok,
                    'blokir_angsuran' => $record->blokir_angsuran,
                    'umur_text' => $record->umur !== null ? ((int) $record->umur . ' thn') : null,
                    'tenor_max' => $record->tenor_max,
                    'tenor' => $record->tenor,
                    'plafond' => $record->plafond,
                    'pelunasan' => $record->pelunasan,
                    'ext_tatalaksana' => $record->ext_tatalaksana,
                    'tata_laksana_plus_percent_override' => $record->tata_laksana_plus_percent_override,
                    'nama_marketing' => $record->nama_marketing,
                    'kode_area' => $record->kode_area,
                    'rate_percent_override' => $record->rate_percent_override,
                    'admin_angsuran_percent_override' => $record->admin_angsuran_percent_override,
                ];
            }
        }

        return view('products.simulasi_kb_form', compact('options', 'productStructs', 'initialData', 'userRole', 'canEditPricing'));
    }

    public function SimulasiMarketing(Request $request)
    {
        $options = $this->kbSimulationExcelService->getSelectOptions();
        $productStructs = ProductStruct::query()
            ->orderBy('sort_order')
            ->get([
                'produk',
                'tenor_max',
                'usia_max',
                'usia_masuk_min',
                'usia_masuk_max',
                'rate_percent',
                'dbr_percent',
                'admin_angsuran_percent',
                'provisi_percent',
                'admin_percent',
                'simpanan_pokok',
                'blokir_angsuran',
                'plafond_max',
                'tata_laksana',
                'max_ext_fee',
                'data_maintenance',
            ])
            ->mapWithKeys(function (ProductStruct $item) {
                return [
                    $item->produk => [
                        'tenor_max' => (int) ($item->tenor_max ?? 0),
                        'usia_max' => (int) ($item->usia_max ?? 0),
                        'usia_masuk_min' => (int) ($item->usia_masuk_min ?? 0),
                        'usia_masuk_max' => (int) ($item->usia_masuk_max ?? 0),
                        'rate_percent' => (float) ($item->rate_percent ?? 0),
                        'dbr_percent' => (float) ($item->dbr_percent ?? 0),
                        'admin_angsuran_percent' => (float) ($item->admin_angsuran_percent ?? 0),
                        'provisi_percent' => (float) ($item->provisi_percent ?? 0),
                        'admin_percent' => (float) ($item->admin_percent ?? 0),
                        'simpanan_pokok' => (float) ($item->simpanan_pokok ?? 0),
                        'blokir_angsuran' => (int) ($item->blokir_angsuran ?? 0),
                        'plafond_max' => (float) ($item->plafond_max ?? 0),
                        'tata_laksana' => (float) ($item->tata_laksana ?? 0),
                        'max_ext_fee' => (float) ($item->max_ext_fee ?? 0),
                        'data_maintenance' => (float) ($item->data_maintenance ?? 0),
                    ],
                ];
            })
            ->all();

        /** @var User|null $user */
        $user = Auth::user();

        $userRole = $user?->roleSlug() ?? User::ROLE_MARKETING;
        $canEditPricing = $user?->canEditKbPricing() ?? false;

        $initialData = null;
        $editId = $request->query('edit_data_simulasi');
        if ($editId !== null && $editId !== '') {
            $record = DataSimulasi::query()->find($editId);
            if ($record) {
                $parsedProduk = $this->kbSimulationExcelService->parseKodeProduk((string) $record->produk);
                $initialData = [
                    'id' => $record->id,
                    'produk' => $parsedProduk['produk'] !== '' ? $parsedProduk['produk'] : $record->produk,
                    'pendana' => $parsedProduk['pendana'] !== '' ? $parsedProduk['pendana'] : $this->kbSimulationExcelService->resolveKodePendana((string) $record->bank_tujuan, null, (string) $record->produk),
                    'jenis_pensiun' => $record->jenis_pensiun,
                    'mutasi' => $record->mutasi,
                    'bank_tujuan' => $record->bank_tujuan,
                    'bank_asal' => $record->bank_asal,
                    'keterangan' => $record->keterangan,
                    'nama_debitur' => $record->nama_debitur,
                    'tanggal_simulasi' => optional($record->tgl_permohonan)?->toDateString(),
                    'tanggal_lahir' => optional($record->tanggal_lahir)?->toDateString(),
                    'nomor_pensiun' => $record->nomor_pensiun,
                    'instansi' => $record->instansi,
                    'gaji_pensiun' => $record->gaji_pensiun,
                    'angsuran_lainnya' => null,
                    'simpanan_pokok' => $record->simpanan_pokok,
                    'blokir_angsuran' => $record->blokir_angsuran,
                    'umur_text' => $record->umur !== null ? ((int) $record->umur . ' thn') : null,
                    'tenor_max' => $record->tenor_max,
                    'tenor' => $record->tenor,
                    'plafond' => $record->plafond,
                    'pelunasan' => $record->pelunasan,
                    'ext_tatalaksana' => $record->ext_tatalaksana,
                    'tata_laksana_plus_percent_override' => $record->tata_laksana_plus_percent_override,
                    'nama_marketing' => $record->nama_marketing,
                    'kode_area' => $record->kode_area,
                    'rate_percent_override' => $record->rate_percent_override,
                    'admin_angsuran_percent_override' => $record->admin_angsuran_percent_override,
                ];
            }
        }

        return view('products.simulasi_form_marketing', compact('options', 'productStructs', 'initialData', 'userRole', 'canEditPricing'));
    }

    public function mobileConfig(): JsonResponse
    {
        $options = $this->kbSimulationExcelService->getSelectOptions();
        $productStructs = ProductStruct::query()
            ->orderBy('sort_order')
            ->get([
                'produk',
                'tenor_max',
                'usia_max',
                'usia_masuk_min',
                'usia_masuk_max',
                'rate_percent',
                'dbr_percent',
                'admin_angsuran_percent',
                'provisi_percent',
                'admin_percent',
                'simpanan_pokok',
                'blokir_angsuran',
                'plafond_max',
                'tata_laksana',
                'max_ext_fee',
                'data_maintenance',
            ])
            ->mapWithKeys(function (ProductStruct $item) {
                return [
                    $item->produk => [
                        'tenor_max' => (int) ($item->tenor_max ?? 0),
                        'usia_max' => (int) ($item->usia_max ?? 0),
                        'usia_masuk_min' => (int) ($item->usia_masuk_min ?? 0),
                        'usia_masuk_max' => (int) ($item->usia_masuk_max ?? 0),
                        'rate_percent' => (float) ($item->rate_percent ?? 0),
                        'dbr_percent' => (float) ($item->dbr_percent ?? 0),
                        'admin_angsuran_percent' => (float) ($item->admin_angsuran_percent ?? 0),
                        'provisi_percent' => (float) ($item->provisi_percent ?? 0),
                        'admin_percent' => (float) ($item->admin_percent ?? 0),
                        'simpanan_pokok' => (float) ($item->simpanan_pokok ?? 0),
                        'blokir_angsuran' => (int) ($item->blokir_angsuran ?? 0),
                        'plafond_max' => (float) ($item->plafond_max ?? 0),
                        'tata_laksana' => (float) ($item->tata_laksana ?? 0),
                        'max_ext_fee' => (float) ($item->max_ext_fee ?? 0),
                        'data_maintenance' => (float) ($item->data_maintenance ?? 0),
                    ],
                ];
            })
            ->all();

        return response()->json([
            'options' => $options,
            'product_structs' => $productStructs,
            'permissions' => [
                'role' => 'mobile',
                'can_edit_pricing' => true,
            ],
        ]);
    }

    public function goalSeekerIndex()
    {
        $options = $this->kbSimulationExcelService->getSelectOptions();
        $productStructs = ProductStruct::query()
            ->orderBy('sort_order')
            ->get([
                'produk',
                'tenor_max',
                'usia_max',
                'usia_masuk_min',
                'usia_masuk_max',
                'rate_percent',
                'dbr_percent',
                'admin_angsuran_percent',
                'provisi_percent',
                'admin_percent',
                'simpanan_pokok',
                'blokir_angsuran',
                'plafond_max',
                'tata_laksana',
                'max_ext_fee',
                'data_maintenance',
            ])
            ->mapWithKeys(function (ProductStruct $item) {
                return [
                    $item->produk => [
                        'tenor_max' => (int) ($item->tenor_max ?? 0),
                        'usia_max' => (int) ($item->usia_max ?? 0),
                        'usia_masuk_min' => (int) ($item->usia_masuk_min ?? 0),
                        'usia_masuk_max' => (int) ($item->usia_masuk_max ?? 0),
                        'rate_percent' => (float) ($item->rate_percent ?? 0),
                        'dbr_percent' => (float) ($item->dbr_percent ?? 0),
                        'admin_angsuran_percent' => (float) ($item->admin_angsuran_percent ?? 0),
                        'provisi_percent' => (float) ($item->provisi_percent ?? 0),
                        'admin_percent' => (float) ($item->admin_percent ?? 0),
                        'simpanan_pokok' => (float) ($item->simpanan_pokok ?? 0),
                        'blokir_angsuran' => (int) ($item->blokir_angsuran ?? 0),
                        'plafond_max' => (float) ($item->plafond_max ?? 0),
                        'tata_laksana' => (float) ($item->tata_laksana ?? 0),
                        'max_ext_fee' => (float) ($item->max_ext_fee ?? 0),
                        'data_maintenance' => (float) ($item->data_maintenance ?? 0),
                    ],
                ];
            })
            ->all();

        /** @var User|null $user */
        $user = Auth::user();

        $userRole = $user?->roleSlug() ?? User::ROLE_MARKETING;
        $canEditPricing = $user?->canEditKbPricing() ?? false;

        return view('products.simulasi_kb_goal_seeker', compact('options', 'productStructs', 'userRole', 'canEditPricing'));
    }

    public function goalSeek(Request $request): JsonResponse
    {
        if ($this->hasPricingOverrideInput($request)) {
            $this->ensurePricingOverridesAuthorized($request);
        }
        $this->ensureTataLaksanaPlusOverrideAuthorized($request);

        $input = $request->validate($this->goalSeekerRules());

        $targetField = (string) $input['target_field'];
        $targetValue = (float) $input['target_value'];
        $adjustableParameters = array_values(array_unique($input['adjustable_parameters'] ?? []));

        if (count($adjustableParameters) < 1 || count($adjustableParameters) > 2) {
            return response()->json([
                'message' => 'Pilih 1 atau 2 parameter yang diubah.',
            ], 422);
        }

        /** @var User|null $user */
        $user = $request->user();
        $canEditPricing = $user?->canEditKbPricing() ?? false;

        $pricingParameters = ['rate_percent_override', 'admin_angsuran_percent_override'];
        $needsPricingAccess = count(array_intersect($adjustableParameters, $pricingParameters)) > 0;
        if ($needsPricingAccess && ! $canEditPricing) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk mengubah parameter rate/admin angsuran.',
            ], 403);
        }

        $baseInput = array_merge([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'mutasi' => 'Non Mutasi',
            'bank_asal' => 'BANK BUKOPIN',
            'bank_tujuan' => 'KB',
            'nama_debitur' => '-',
            'tanggal_simulasi' => now()->toDateString(),
            'tanggal_lahir' => now()->toDateString(),
            'nomor_pensiun' => '-',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 0,
            'angsuran_lainnya' => 0,
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
            'nama_marketing' => '-',
            'kode_area' => '-',
        ], $input);

        $baseInput['produk'] = $this->kbSimulationExcelService->resolveEffectiveProduct(
            (string) ($baseInput['bank_tujuan'] ?? ''),
            (string) ($baseInput['produk'] ?? '')
        );

        $probeInput = array_merge($baseInput, [
            'tenor' => null,
            'plafond' => null,
        ]);
        $probe = $this->kbSimulationExcelService->calculate($probeInput);

        $tenorMaxSystem = (int) ($probe['tenor_max'] ?? 0);
        if ($tenorMaxSystem <= 0) {
            return response()->json([
                'message' => 'Tidak bisa menentukan tenor max dari data saat ini.',
            ], 422);
        }

        $tenorMin = max(1, (int) ($input['tenor_min'] ?? 1));
        $tenorMaxReq = (int) ($input['tenor_max'] ?? $tenorMaxSystem);
        $tenorMax = max($tenorMin, min($tenorMaxReq, $tenorMaxSystem));
        $plafondMaxSystem = (int) floor((float) ($probe['plafond_max'] ?? 0));
        if ($plafondMaxSystem <= 0) {
            return response()->json([
                'message' => 'Tidak bisa menentukan plafond max dari data saat ini.',
            ], 422);
        }

        $productKeys = $this->kbSimulationExcelService->productStructKeys(
            (string) ($baseInput['bank_tujuan'] ?? ''),
            (string) ($baseInput['produk'] ?? ''),
            (string) ($baseInput['jenis_pensiun'] ?? ''),
            $baseInput['pendana'] ?? null
        );

        $struct = null;
        foreach ($productKeys as $productKey) {
            if ($productKey === '') {
                continue;
            }

            $struct = ProductStruct::query()->where('produk', $productKey)->first();
            if ($struct !== null) {
                break;
            }
        }

        $baseRate = ($baseInput['rate_percent_override'] ?? null) !== null && ($baseInput['rate_percent_override'] ?? '') !== ''
            ? (float) $baseInput['rate_percent_override']
            : (float) ($struct?->rate_percent ?? 0);
        if ($baseRate > 0 && $baseRate <= 1) {
            $baseRate *= 100;
        }

        $baseAdminAngsuran = ($baseInput['admin_angsuran_percent_override'] ?? null) !== null && ($baseInput['admin_angsuran_percent_override'] ?? '') !== ''
            ? (float) $baseInput['admin_angsuran_percent_override']
            : (float) ($struct?->admin_angsuran_percent ?? 0);
        if ($baseAdminAngsuran > 0 && $baseAdminAngsuran <= 1) {
            $baseAdminAngsuran *= 100;
        }

        $baseTenor = ($baseInput['tenor'] ?? null) !== null && ($baseInput['tenor'] ?? '') !== ''
            ? (int) $baseInput['tenor']
            : $tenorMax;

        $basePlafond = ($baseInput['plafond'] ?? null) !== null && ($baseInput['plafond'] ?? '') !== ''
            ? (int) $baseInput['plafond']
            : $plafondMaxSystem;

        $candidateContext = [
            'tenor_min' => $tenorMin,
            'tenor_max' => $tenorMax,
            'plafond_max' => $plafondMaxSystem,
            'base_rate' => $baseRate,
            'base_admin_angsuran' => $baseAdminAngsuran,
            'base_tenor' => $baseTenor,
            'base_plafond' => $basePlafond,
        ];

        $paramA = $adjustableParameters[0];
        $paramB = $adjustableParameters[1] ?? null;
        $paramACandidates = $this->buildParameterCandidates($paramA, $candidateContext);
        $paramBCandidates = $paramB !== null
            ? $this->buildParameterCandidates($paramB, $candidateContext)
            : [null];

        if (count($paramACandidates) === 0 || ($paramB !== null && count($paramBCandidates) === 0)) {
            return response()->json([
                'message' => 'Rentang parameter untuk Goal Seeker tidak valid.',
            ], 422);
        }

        $bestCandidate = null;
        $bestDistance = INF;
        $testedCount = 0;
        $validCheckedCount = 0;

        foreach ($paramACandidates as $valueA) {
            foreach ($paramBCandidates as $valueB) {
                $trialInput = $baseInput;
                $trialInput[$paramA] = $valueA;
                if ($paramB !== null) {
                    $trialInput[$paramB] = $valueB;
                }

                if (($trialInput['tenor'] ?? null) === null || $trialInput['tenor'] === '') {
                    $trialInput['tenor'] = $baseTenor;
                }
                if (($trialInput['plafond'] ?? null) === null || $trialInput['plafond'] === '') {
                    $trialInput['plafond'] = $basePlafond;
                }

                if ((int) $trialInput['tenor'] < $tenorMin || (int) $trialInput['tenor'] > $tenorMax) {
                    continue;
                }
                if ((float) $trialInput['plafond'] <= 0 || (float) $trialInput['plafond'] > $plafondMaxSystem) {
                    continue;
                }

                $trialResult = $this->kbSimulationExcelService->calculate($trialInput);
                $testedCount++;

                $limitChecks = $this->buildLimitChecks($trialInput, $trialResult);
                if (!($limitChecks['is_valid'] ?? false)) {
                    continue;
                }
                $validCheckedCount++;

                $currentValue = (float) ($trialResult[$this->resolveTargetResultKey($targetField)] ?? 0);
                $distance = abs($currentValue - $targetValue);

                if ($distance < $bestDistance) {
                    $bestDistance = $distance;
                    $selectedInput = [
                        $paramA => $valueA,
                    ];
                    if ($paramB !== null) {
                        $selectedInput[$paramB] = $valueB;
                    }
                    $bestCandidate = [
                        'result' => $trialResult,
                        'input' => $selectedInput,
                    ];
                }

                if ($distance < 1) {
                    continue;
                }
            }
        }

        if ($bestCandidate === null) {
            return response()->json([
                'message' => $validCheckedCount === 0
                    ? 'Belum ada kombinasi parameter yang valid untuk rule simulasi saat ini.'
                    : 'Belum ditemukan kombinasi parameter valid yang mendekati target.',
                'checked_count' => $testedCount,
                'valid_checked_count' => $validCheckedCount,
            ], 422);
        }

        $resultTargetValue = (float) ($bestCandidate['result'][$this->resolveTargetResultKey($targetField)] ?? 0);

        return response()->json([
            'message' => 'Kombinasi terbaik ditemukan.',
            'checked_count' => $testedCount,
            'valid_checked_count' => $validCheckedCount,
            'target' => [
                'field' => $targetField,
                'value' => $targetValue,
                'result_value' => $resultTargetValue,
                'difference' => abs($resultTargetValue - $targetValue),
            ],
            'selected' => [
                'adjustable_parameters' => $adjustableParameters,
                'inputs' => $bestCandidate['input'],
            ],
            'data' => $bestCandidate['result'],
            'display' => $this->buildDisplayResult($bestCandidate['result']),
        ]);
    }

    public function calculatesimulasi(Request $request): JsonResponse
    {
        if ($this->hasPricingOverrideInput($request)) {
            $this->ensurePricingOverridesAuthorized($request);
        }
        $this->ensureTataLaksanaPlusOverrideAuthorized($request);
        Log::info('Calculating KB simulation data...');
        $input = $request->validate($this->calculateRules());
Log::info('[KB_CTRL2] extra_premi validated: ' . ($input['extra_premi'] ?? 'MISSING'));
        $input = array_merge([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_asal' => 'BANK BUKOPIN',
            'bank_tujuan' => 'KB',
            'keterangan' => '',
            'nama_debitur' => '-',
            'tanggal_simulasi' => now()->toDateString(),
            'tanggal_lahir' => null,
            'nomor_pensiun' => '-',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 0,
            'angsuran_lainnya' => 0,
            'tenor' => null,
            'plafond' => null,
            'nama_marketing' => '-',
            'kode_area' => '-',
        ], $input);
        if ($request->has('extra_premi')) {
            $input['extra_premi'] = $request->input('extra_premi');
        } elseif ($request->has('extraPremi')) {
            $input['extra_premi'] = $request->input('extraPremi');
        } elseif ($request->has('ext_premi')) {
            $input['extra_premi'] = $request->input('ext_premi');
        }
Log::info('calculateRules');
        $cacheKey = 'kb_simulasi_calc_' . sha1(json_encode($input));
Log::info('cacheKey');
        try {
            $result = Cache::remember($cacheKey, now()->addSeconds(30), function () use ($input) {
                return $this->kbSimulationExcelService->calculate($input);
            });
            Log::info('tryyy');
        } catch (\Throwable $e) {
              Log::info('catch');
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
         Log::info('buildLimitChecks');
        $limitChecks = $this->buildLimitChecks($input, $result);
         Log::info('post buildLimitChecks');
        return response()->json([
            'message' => 'Perhitungan simulasi berhasil.',
            'data' => $result,
            'display' => $this->buildDisplayResult($result),
            'limits' => $limitChecks,
        ]);
    }
    public function calculateTenorMax(Request $request): JsonResponse
    {
        try {
            Log::info('KB tenor-max request debug', [
                'method' => $request->method(),
                'content_type' => $request->header('Content-Type'),
                'all' => $request->all(),
            ]);

            $validated = $request->validate([
                'produk' => ['required', 'string', 'max:100'],
                'jenis_pensiun' => ['required', 'string', 'max:100'],
                'bank_tujuan' => ['required', 'string', 'max:255'],
                'tanggal_simulasi' => ['required', 'date'],
                'tanggal_lahir' => ['required', 'date'],
            ]);

            $result = $this->kbSimulationExcelService->calculate(array_merge([
                'produk' => 'Platinum',
                'jenis_pensiun' => 'Sendiri',
                'bank_tujuan' => 'KB',
                'tanggal_simulasi' => now()->toDateString(),
                'tanggal_lahir' => now()->toDateString(),
                'gaji_pensiun' => 0,
                'angsuran_lainnya' => 0,
                'tenor' => null,
                'plafond' => null,
            ], $validated));

            return response()->json([
                'message' => 'Tenor max berhasil dihitung.',
                'code' => 'TENOR_MAX_OK',
                'data' => [
                    'tenor_max' => (int) ($result['tenor_max'] ?? 0),
                    'umur' => $result['umur'] ?? null,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi input gagal.',
                'code' => 'VALIDATION_ERROR',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KB simulation tenor max error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'TENOR_MAX_ERROR',
                'status' => 500,
            ], 500);
        }
    }

    public function calculatePlafondMax(Request $request): JsonResponse
    {
                try {
            // === DEBUG COMPLETE ===
            $debug = [
                'method' => $request->method(),
                'content_type' => $request->header('Content-Type'),
                'content' => $request->getContent(), // Raw body
                'all' => $request->all(),
                'json' => $request->json()->all(),
                'input' => $request->input(),
                'headers' => $request->headers->all(),
            ];
            Log::info('KB tenor-max FULL DEBUG', $debug);

            $validated = $request->validate([
                'produk' => ['required', 'string', 'max:100'],
                'jenis_pensiun' => ['required', 'string', 'max:100'],
                'bank_tujuan' => ['required', 'string', 'max:255'],
                'tanggal_simulasi' => ['required', 'date'],
                'tanggal_lahir' => ['required', 'date'],
                'gaji_pensiun' => ['required', 'numeric', 'min:0'],
                'angsuran_lainnya' => ['nullable', 'numeric', 'min:0'],
                'rate_percent_override' => ['nullable', 'numeric', 'min:0'],
                'admin_angsuran_percent_override' => ['nullable', 'numeric', 'min:0'],
            ]);

            $result = $this->kbSimulationExcelService->calculate(array_merge([
                'produk' => 'Platinum',
                'jenis_pensiun' => 'Sendiri',
                'bank_tujuan' => 'KB',
                'tanggal_simulasi' => now()->toDateString(),
                'tanggal_lahir' => now()->toDateString(),
                'gaji_pensiun' => 0,
                'angsuran_lainnya' => 0,
                'tenor' => 60,
                'plafond' => null,
            ], $validated));

            return response()->json([
                'message' => 'Plafond rekomendasi berhasil dihitung.',
                'code' => 'PLAFOND_MAX_OK',
                'data' => [
                    'tenor_max' => (int) ($result['tenor_max'] ?? 0),
                    'plafond_max' => (float) ($result['plafond_max'] ?? 0),
                    'plafond_rekomendasi' => (float) ($result['plafond_rekomendasi'] ?? $result['plafond_max'] ?? 0),
                    'sisa_gaji_saat_pengajuan' => (float) ($result['sisa_gaji_saat_pengajuan'] ?? 0),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi input gagal.',
                'code' => 'VALIDATION_ERROR',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KB simulation plafond max error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'PLAFOND_MAX_ERROR',
                'status' => 500,
            ], 500);
        }
    }

    public function previewSimulation(Request $request): JsonResponse
    {
        if ($this->hasPricingOverrideInput($request)) {
            $this->ensurePricingOverridesAuthorized($request);
        }
        $this->ensureTataLaksanaPlusOverrideAuthorized($request);

        try {
            $validated = $request->validate($this->calculateRules());
            $input = array_merge([
                'produk' => 'Platinum',
                'jenis_pensiun' => 'Sendiri',
                'bank_asal' => 'BANK BUKOPIN',
                'bank_tujuan' => 'KB',
                'keterangan' => '',
                'nama_debitur' => '-',
                'tanggal_simulasi' => now()->toDateString(),
                'tanggal_lahir' => null,
                'nomor_pensiun' => '-',
                'nomor_hp' => '08xxxxxxxx',
                'instansi' => 'TASPEN',
                'gaji_pensiun' => 0,
                'angsuran_lainnya' => 0,
                'blokir_angsuran' => 1,
                'pelunasan' => 0,
                'tenor' => null,
                'plafond' => null,
                'nama_marketing' => '-',
                'kode_area' => '-',
            ], $validated);

            $cacheKey = 'kb_simulasi_preview_' . sha1(json_encode($input));
            $result = Cache::remember($cacheKey, now()->addSeconds(30), function () use ($input) {
                return $this->kbSimulationExcelService->calculate($input);
            });

            $limitChecks = $this->buildLimitChecks($input, $result);

            return response()->json([
                'message' => 'Perhitungan simulasi berhasil.',
                'code' => 'CALCULATION_OK',
                'data' => $result,
                'display' => $this->buildDisplayResult($result),
                'limits' => $limitChecks,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi input gagal.',
                'code' => 'VALIDATION_ERROR',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KB simulation preview error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'CALCULATION_ERROR',
                'status' => 500,
            ], 500);
        }
    }

    public function calculate(Request $request): JsonResponse
    {
        if ($this->hasPricingOverrideInput($request)) {
            $this->ensurePricingOverridesAuthorized($request);
        }
        $this->ensureTataLaksanaPlusOverrideAuthorized($request);

        try {
            Log::info('KB calculate request debug', [
                'method' => $request->method(),
                'content_type' => $request->header('Content-Type'),
                'all' => $request->all(),
            ]);

            $input = $request->validate($this->calculateRules());
            Log::info('[KB_CTRL] after validate keys: ' . implode(',', array_keys($input)));
            if (array_key_exists('extra_premi', $input)) {
                Log::info('[KB_CTRL] extra_premi from validated: ' . $input['extra_premi']);
            } else {
                Log::info('[KB_CTRL] extra_premi NOT in validated, request has: ' . (isset($request->all()['extra_premi']) ? $request->all()['extra_premi'] : 'MISSING'));
            }

            $input = array_merge([
                'produk' => 'Platinum',
                'jenis_pensiun' => 'Sendiri',
                'bank_asal' => 'BANK BUKOPIN',
                'bank_tujuan' => 'KB',
                'keterangan' => '',
                'nama_debitur' => '-',
                'tanggal_simulasi' => now()->toDateString(),
                'tanggal_lahir' => null,
                'nomor_pensiun' => '-',
                'nomor_hp' => '08xxxxxxxx',
                'instansi' => 'TASPEN',
                'gaji_pensiun' => 0,
                'angsuran_lainnya' => 0,
                'tenor' => null,
                'plafond' => null,
                'nama_marketing' => '-',
                'kode_area' => '-',
            ], $input);
            if (isset($request->all()['extra_premi']) && !array_key_exists('extra_premi', $input)) {
                $input['extra_premi'] = $request->input('extra_premi');
                Log::info('[KB_CTRL] forced extra_premi from request: ' . $input['extra_premi']);
            } elseif (isset($request->all()['extra_premi']) && array_key_exists('extra_premi', $input)) {
                $input['extra_premi'] = $request->input('extra_premi');
                Log::info('[KB_CTRL] overridden extra_premi from request: ' . $input['extra_premi']);
            }

            $cacheKey = 'kb_simulasi_calc_' . sha1(json_encode($input));

            $result = Cache::remember($cacheKey, now()->addSeconds(30), function () use ($input) {
                return $this->kbSimulationExcelService->calculate($input);
            });

            $limitChecks = $this->buildLimitChecks($input, $result);

            return response()->json([
                'message' => 'Perhitungan simulasi berhasil.',
                'code' => 'CALCULATION_OK',
                'data' => $result,
                'display' => $this->buildDisplayResult($result),
                'limits' => $limitChecks,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi input gagal.',
                'code' => 'VALIDATION_ERROR',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('KB simulation calculate error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'CALCULATION_ERROR',
                'status' => 500,
            ], 500);
        }
    }
public function store(Request $request): JsonResponse
    {
        $this->ensureTataLaksanaPlusOverrideAuthorized($request);

        try {
            Log::info('Storing KB simulation data...');
            $isClientSide = $request->boolean('client_side_calculation');
            Log::info('Client side calculation: ' . ($isClientSide ? 'true' : 'false'));

            $validator = Validator::make($request->all(), $this->storeRules());
            if ($validator->fails()) {
                Log::error('VALIDASI GAGAL DI FIELD: ' . json_encode($validator->errors()->toArray()));
                return response()->json([
                    'message' => 'Validasi input gagal.',
                    'code' => 'VALIDATION_ERROR',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $input = $validator->validated();
            Log::info('Input data: ' . json_encode($input));

            if ($isClientSide) {
                Log::info('Validating client result data...');
                $clientResult = $request->validate($this->clientResultRules());
                if (isset($input['extra_premi']) && (float)$input['extra_premi'] != 0) {
                    Log::info('[KB_CTRL] extra_premi detected, recalculating on server for client-side flow');
                    $result = $this->kbSimulationExcelService->calculate(array_merge($input, $clientResult));
                } else {
                    $result = array_merge($input, $clientResult);
                }
            } else {
                Log::info('Calculating KB simulation data...');
                $result = $this->kbSimulationExcelService->calculate($input);
            }

            $saved = $this->persistDataSimulasi(array_merge($input, $result));
            $isUpdate = filled($input['id'] ?? null);

            return response()->json([
                'message' => $isUpdate
                    ? 'Data simulasi KB berhasil diperbarui.'
                    : 'Data simulasi KB berhasil disimpan.',
                'code' => 'SAVE_OK',
                'id' => $saved->id,
                'data' => $saved,
                'display' => $this->buildDisplayResult($result),
            ], $isUpdate ? 200 : 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi input gagal.',
                'code' => 'VALIDATION_ERROR',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Error during KB simulation save', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'SAVE_ERROR',
                'status' => 500,
            ], 500);
        }
    }

    public function storesimulasi(Request $request): JsonResponse
    {
        $this->ensureTataLaksanaPlusOverrideAuthorized($request);
        Log::info('Storing KB simulation data...');
        $isClientSide = $request->boolean('client_side_calculation');
        Log::info('Client side calculation: ' . ($isClientSide ? 'true' : 'false'));
        
        $validator = Validator::make($request->all(), $this->storeRules());
        if ($validator->fails()) {
            Log::error('VALIDASI GAGAL DI FIELD: ' . json_encode($validator->errors()->toArray()));
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }
        $input = $validator->validated();        
        Log::info('Input data: ' . json_encode($input));

        if ($isClientSide) {
            Log::info('Validating client result data...');
            $clientResult = $request->validate($this->clientResultRules());
            if (isset($input['extra_premi']) && (float)$input['extra_premi'] != 0) {
                Log::info('[KB_CTRL] extra_premi detected, recalculating on server for client-side flow (storesimulasi)');
                $result = $this->kbSimulationExcelService->calculate(array_merge($input, $clientResult));
            } else {
                $result = array_merge($input, $clientResult);
            }
        } else {
            Log::info('Calculating KB simulation data...');
            try {
                $result = $this->kbSimulationExcelService->calculate($input);
            } catch (\Throwable $e) {
                Log::error('Error during KB simulation calculation: ' . $e->getMessage());
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        // ==================== LANGSUNG MERGE DAN SAVE ====================
        // Gabungkan data input (nama, no pensiun, dll) dan hasil perhitungan keuangan.
        // Bila ada `id` (mode edit), baris yang sama diperbarui, bukan insert baru.
        $saved = $this->persistDataSimulasi(array_merge($input, $result));
        $isUpdate = filled($input['id'] ?? null);
        // =================================================================

        return response()->json([
            'message' => $isUpdate
                ? 'Data simulasi KB berhasil diperbarui.'
                : 'Data simulasi KB berhasil disimpan.',
            'id' => $saved->id,
            'data' => $saved,
            'display' => $this->buildDisplayResult($result),
        ], $isUpdate ? 200 : 201);
    }
    // public function store(Request $request): JsonResponse
    // {
    //     Log::Info('Storing KB simulation data...');
    //     Log::info('Request data: ' . json_encode($request->all()));
    //    // $this->ensurePricingOverridesAuthorized($request);
    //     Log::info('Storing KB simulation data...');
    //     $isClientSide = $request->boolean('client_side_calculation');
    //     Log::info('Client side calculation: ' . ($isClientSide ? 'true' : 'false'));
    //     //$input = $request->validate($this->storeRules());
    //     $validator = Validator::make($request->all(), $this->storeRules());
    //     if ($validator->fails()) {
    //         Log::error('VALIDASI GAGAL DI FIELD: ' . json_encode($validator->errors()->toArray()));
    //         return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
    //     }
    //     $input = $validator->validated();        
    //     Log::info('Input data: ' . json_encode($input));
    //     if ($isClientSide) {
    //         Log::info('Validating client result data...');
    //         $clientResult = $request->validate($this->clientResultRules());
    //         $result = array_merge($input, $clientResult);
    //     } else {
    //         Log::info('Calculating KB simulation data...');
    //         try {
    //             $result = $this->kbSimulationExcelService->calculate($input);
    //         } catch (\Throwable $e) {
    //             Log::error('Error during KB simulation calculation: ' . $e->getMessage());
    //             return response()->json([
    //                 'message' => $e->getMessage(),
    //             ], 422);
    //         }
    //     }

    //     $limitChecks = $this->buildLimitChecks($input, $result);
    //     Log::info('Limit checks: ' . json_encode($limitChecks));
    //     if (!$limitChecks['is_valid']) {
    //         Log::warning('Invalid limit checks detected.');
    //         return response()->json([
    //             'message' => 'Pengajuan ditolak karena ada batasan kelayakan yang tidak terpenuhi.',
    //             'limits' => $limitChecks,
    //             'display' => $this->buildDisplayResult($result),
    //             'data' => $result,
    //         ], 422);
    //     }

    //     $persistPayload = $result;

    //     unset($persistPayload['umur_text'], $persistPayload['usia_lunas_text'], $persistPayload['angsuran_lainnya']);

    //     $saved = DataSimulasi::query()->create($persistPayload);

    //     return response()->json([
    //         'message' => 'Data simulasi KB berhasil disimpan.',
    //         'id' => $saved->id,
    //         'data' => $saved,
    //         'display' => $this->buildDisplayResult($result),
    //         'limits' => $limitChecks,
    //     ], 201);
    // }

    public function downloadPdf(Request $request)
{
    // Gunakan validator manual agar jika ada field kurang tidak langsung melempar error HTML Redirect
    //$validator = \Illuminate\Support\Facades\Validator::make($request->all(), $this->calculateRules());
    
    // Ambil data yang lolos validasi, atau ambil langsung dari request jika ada yang miss
    //$input = $request->all();

    // Pastikan data personal dasar terisi aman sebagai fallback
    // $input = array_merge([
    //     'produk' => 'Platinum',
    //     'jenis_pensiun' => 'Sendiri',
    //     'bank_tujuan' => 'KB',
    //     'bank_asal' => '',
    //     'nama_debitur' => '-',
    //     'tanggal_simulasi' => now()->toDateString(),
    //     'tanggal_lahir' => null,
    //     'nomor_pensiun' => '-',
    //     'instansi' => 'TASPEN',
    //     'gaji_pensiun' => 0,
    //     'angsuran_lainnya' => 0,
    //     'tenor' => 1,
    //     'plafond' => 0,
    //     'nama_marketing' => '-',
    //     'kode_area' => '-',
    // ], $input);
    $validated = $request->validate([
        'id' => ['required', 'integer', 'exists:data_simulasi,id'],
    ]);

    $sim = DataSimulasi::query()->find($validated['id']);
    if ($sim === null) {
        return response()->json([
            'message' => 'Data simulasi tidak ditemukan.',
        ], 404);
    }
    $this->applyExtTataLaksanaForPdf($sim);

    // if ($isClientSide) {
    //     $result = $input; // Jika client-side, gunakan langsung gabungan data dari frontend
    // } else {
    //     try {
    //         // Hitung ulang via excel service untuk memastikan kecocokan angka
    //         $result = $this->kbSimulationExcelService->calculate($input);
    //     } catch (\Throwable $e) {
    //         // Catat ke log file jika excel service mendadak error
    //         \Illuminate\Support\Facades\Log::error('PDF Calculation Fail: ' . $e->getMessage());
    //         return response()->json(['message' => 'Gagal menghitung ulang simulasi untuk PDF: ' . $e->getMessage()], 422);
    //     }
    // }

    // // Prepare objects expected by the legacy blade `simulasifordownload`
    // $simArray = array_merge($input, $result); // Merge agar semua field bersatu aman
    // $simArray['notas'] = $request->input('nomor_pensiun') ?? $result['nomor_pensiun'] ?? '-';
    // $simArray['created_at'] = \Illuminate\Support\Carbon::parse($input['tanggal_simulasi'] ?? now());
    // $simArray['usia'] = $result['umur'] ?? null;
    // $simArray['instansi'] = $input['instansi'] ?? ($result['instansi'] ?? null);
    // $simArray['product_kode'] = $input['product_kode'] ?? $input['produk'] ?? null;
    //$sim = (object) $simArray;

   

    // load logo
    $logoPath = public_path('image/logo_nbp.png');
    $logo = '';
    if (file_exists($logoPath)) {
        $logo = base64_encode(file_get_contents($logoPath));
    }
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('products.simulasifordownload', [
        'sim' => $sim,
        'logo' => $logo,
        'generatedAt' => now(),
        'simulationId' => $sim->id ?? null,
    ])->setPaper('a4', 'portrait');

    $filename = 'simulasi-kb-' . ($sim->id ? $sim->id . '-' : '') . now()->format('Ymd-His') . '.pdf';

    $binary = $pdf->output();
    return response($binary, 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
        ->header('Content-Length', strlen($binary));
}

public function downloadPdfSImulasi(Request $request)
{
    // Gunakan validator manual agar jika ada field kurang tidak langsung melempar error HTML Redirect
    //$validator = \Illuminate\Support\Facades\Validator::make($request->all(), $this->calculateRules());
    
    // Ambil data yang lolos validasi, atau ambil langsung dari request jika ada yang miss
    //$input = $request->all();

    // Pastikan data personal dasar terisi aman sebagai fallback
    // $input = array_merge([
    //     'produk' => 'Platinum',
    //     'jenis_pensiun' => 'Sendiri',
    //     'bank_tujuan' => 'KB',
    //     'bank_asal' => '',
    //     'nama_debitur' => '-',
    //     'tanggal_simulasi' => now()->toDateString(),
    //     'tanggal_lahir' => null,
    //     'nomor_pensiun' => '-',
    //     'instansi' => 'TASPEN',
    //     'gaji_pensiun' => 0,
    //     'angsuran_lainnya' => 0,
    //     'tenor' => 1,
    //     'plafond' => 0,
    //     'nama_marketing' => '-',
    //     'kode_area' => '-',
    // ], $input);
    $validated = $request->validate([
        'id' => ['required', 'integer', 'exists:data_simulasi,id'],
    ]);

    $sim = DataSimulasi::query()->find($validated['id']);
    if ($sim === null) {
        return response()->json([
            'message' => 'Data simulasi tidak ditemukan.',
        ], 404);
    }
    $this->applyExtTataLaksanaForPdf($sim);

    // if ($isClientSide) {
    //     $result = $input; // Jika client-side, gunakan langsung gabungan data dari frontend
    // } else {
    //     try {
    //         // Hitung ulang via excel service untuk memastikan kecocokan angka
    //         $result = $this->kbSimulationExcelService->calculate($input);
    //     } catch (\Throwable $e) {
    //         // Catat ke log file jika excel service mendadak error
    //         \Illuminate\Support\Facades\Log::error('PDF Calculation Fail: ' . $e->getMessage());
    //         return response()->json(['message' => 'Gagal menghitung ulang simulasi untuk PDF: ' . $e->getMessage()], 422);
    //     }
    // }

    // // Prepare objects expected by the legacy blade `simulasifordownload`
    // $simArray = array_merge($input, $result); // Merge agar semua field bersatu aman
    // $simArray['notas'] = $request->input('nomor_pensiun') ?? $result['nomor_pensiun'] ?? '-';
    // $simArray['created_at'] = \Illuminate\Support\Carbon::parse($input['tanggal_simulasi'] ?? now());
    // $simArray['usia'] = $result['umur'] ?? null;
    // $simArray['instansi'] = $input['instansi'] ?? ($result['instansi'] ?? null);
    // $simArray['product_kode'] = $input['product_kode'] ?? $input['produk'] ?? null;
    //$sim = (object) $simArray;

   

    // load logo
    $logoPath = public_path('image/logo_nbp.png');
    $logo = '';
    if (file_exists($logoPath)) {
        $logo = base64_encode(file_get_contents($logoPath));
    }
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('products.simulasifordownload', [
        'sim' => $sim,
        'logo' => $logo,
        'generatedAt' => now(),
        'simulationId' => $sim->id ?? null,
    ])->setPaper('a4', 'portrait');

    $filename = 'simulasi-kb-' . ($sim->id ? $sim->id . '-' : '') . now()->format('Ymd-His') . '.pdf';

    $binary = $pdf->output();
    return response($binary, 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
        ->header('Content-Length', strlen($binary));
}

    private function buildLimitChecks(array $input, array $result): array
    {
        $productKeys = $this->kbSimulationExcelService->productStructKeys(
            (string) ($input['bank_tujuan'] ?? ''),
            (string) ($input['produk'] ?? ''),
            (string) ($input['jenis_pensiun'] ?? ''),
            $input['pendana'] ?? null
        );

        $struct = null;
        foreach ($productKeys as $productKey) {
            if ($productKey === '') {
                continue;
            }

            $struct = ProductStruct::query()->where('produk', $productKey)->first();
            if ($struct !== null) {
                break;
            }
        }

        $usia = isset($result['umur']) && $result['umur'] !== null ? (int) $result['umur'] : null;
        $usiaLunas = isset($result['usia_lunas']) && $result['usia_lunas'] !== null ? (int) $result['usia_lunas'] : null;
        $usiaMasukMin = $struct?->usia_masuk_min !== null ? (int) $struct->usia_masuk_min : null;
        $usiaLunasMax = $struct?->usia_max !== null ? (int) $struct->usia_max : null;

        $tenorInputRaw = $input['tenor'] ?? null;
        $plafondInputRaw = $input['plafond'] ?? null;

        $tenorInput = ($tenorInputRaw === null || $tenorInputRaw === '') ? null : (int) $tenorInputRaw;
        $plafondInput = ($plafondInputRaw === null || $plafondInputRaw === '') ? null : (float) $plafondInputRaw;
        $tenorMax = (int) ($result['tenor_max'] ?? 0);
        $plafondMax = (float) ($result['plafond_max'] ?? 0);
        $plafondMaxDisplayed = round($plafondMax);
        $plafondTolerance = 0.0;
        $plafondMin = $struct?->plafond_min !== null ? (float) $struct->plafond_min : 0.0;

        $tenorValid = $tenorInput === null ? true : ($tenorInput <= $tenorMax);
        $plafondValid = $plafondInput === null
            ? true
            : ($plafondInput <= ($plafondMaxDisplayed + $plafondTolerance));
        $plafondMinValid = $plafondInput === null
            ? true
            : ($plafondMin <= 0 || $plafondInput >= ($plafondMin - 1.0));

        $usiaMinValid = $usiaMasukMin === null || $usia === null ? true : ($usia >= $usiaMasukMin);
        $tanggalLahirForMaxCheck = $result['tanggal_lahir'] ?? null;
        $tanggalLunasForMaxCheck = $result['tgl_lunas'] ?? null;
        $usiaMaxValid = $usiaLunasMax === null || $tanggalLahirForMaxCheck === null || $tanggalLunasForMaxCheck === null
            ? true
            : ! $this->kbSimulationExcelService->isDatePastMaxAge($tanggalLahirForMaxCheck, $tanggalLunasForMaxCheck, $usiaLunasMax);

        $sisaGajiSaatPengajuan = (float) ($result['sisa_gaji_saat_pengajuan'] ?? 0);
        $totalAngsuran = (float) ($result['total_angsuran'] ?? 0);
        $adminRatio = 0.0;
        $angsuranPokok = (float) ($result['angsuran'] ?? 0);
        $biayaAdmAngs = (float) ($result['biaya_adm_angs'] ?? 0);
        if ($angsuranPokok > 0) {
            $adminRatio = max(0.0, $biayaAdmAngs / $angsuranPokok);
        }

        // DBR membatasi TOTAL angsuran (pokok + adm angsuran).
        // Sendiri     : batas total angsuran = sisa gaji * DBR.
        // Non-Sendiri : tanpa DBR; batas total angsuran = sisa gaji - 110.000
        //               (sisa gaji akhir minimal 110.000).
        // Perhitungan angsuran aktual menambahkan komponen tetap +10000,
        // sehingga validasi perlu allowance agar nilai di titik plafond_max tidak false reject.
        if ($this->kbSimulationExcelService->isJenisPensiunSendiri($input['jenis_pensiun'] ?? null)) {
            $dbrRatio = $this->kbSimulationExcelService->resolveDbrRatio(
                (string) ($input['bank_tujuan'] ?? ''),
                (string) ($input['produk'] ?? ''),
                (string) ($input['jenis_pensiun'] ?? ''),
                $input['pendana'] ?? null
            );
            $angsuranMax = $dbrRatio > 0
                ? max(0.0, $sisaGajiSaatPengajuan * $dbrRatio)
                : max(0.0, $sisaGajiSaatPengajuan - 120000.0);
        } else {
            $angsuranMax = max(0.0, $sisaGajiSaatPengajuan - 110000.0);
        }

        $fixedInstallmentAllowance = 10000.0 * (1 + $adminRatio);
        $totalAngsuranTolerance = $fixedInstallmentAllowance + 1.0;
        $totalAngsuranValid = $totalAngsuran <= ($angsuranMax + $totalAngsuranTolerance);

        $sisaGajiAkhir = (float) ($result['sisa_gaji_akhir'] ?? 0);
        $sisaGajiAkhirMin = 110000.0;
        // Toleransi 1 rupiah untuk mengakomodasi pembulatan tampilan plafond max,
        // agar nilai tepat di batas minimum (Rp 110.000) tidak false reject.
        $sisaGajiAkhirValid = $sisaGajiAkhir >= ($sisaGajiAkhirMin - 1.0);

        $terimaBersih = (float) ($result['terima_bersih'] ?? 0);
        // Temporary business rule: allow negative terima bersih (do not invalidate simulation).
        $terimaBersihValid = true;

        // Plafond input tidak boleh melebihi plafond max (baik batas DBR maupun batas
        // plafond_max pada product struct). Jangan override menjadi valid meskipun
        // batasan angsuran/sisa gaji/terima bersih masih lolos.

        return [
            'usia' => $usia,
            'usia_lunas' => $usiaLunas,
            'usia_masuk_min' => $usiaMasukMin,
            'usia_lunas_max' => $usiaLunasMax,
            'usia_min_valid' => $usiaMinValid,
            'usia_max_valid' => $usiaMaxValid,
            'tenor_input' => $tenorInput,
            'tenor_max' => $tenorMax,
            'tenor_valid' => $tenorValid,
            'plafond_input' => $plafondInput,
            'plafond_min' => $plafondMin,
            'plafond_max' => $plafondMax,
            'plafond_max_displayed' => $plafondMaxDisplayed,
            'plafond_valid' => $plafondValid,
            'plafond_min_valid' => $plafondMinValid,
            'total_angsuran' => $totalAngsuran,
            'angsuran_max' => $angsuranMax,
            'total_angsuran_valid' => $totalAngsuranValid,
            'sisa_gaji_akhir' => $sisaGajiAkhir,
            'sisa_gaji_akhir_min' => $sisaGajiAkhirMin,
            'sisa_gaji_akhir_valid' => $sisaGajiAkhirValid,
            'terima_bersih' => $terimaBersih,
            'terima_bersih_valid' => $terimaBersihValid,
            'is_valid' => $usiaMinValid
                && $usiaMaxValid
                && $tenorValid
                && $plafondValid
                && $plafondMinValid
                && $totalAngsuranValid
                && $sisaGajiAkhirValid,
        ];
    }

    private function buildDisplayResult(array $result): array
    {
        return [
            ['label' => 'E10 - Produk', 'value' => (string) ($result['produk'] ?? '')],
            ['label' => 'E11 - Jenis Pensiun', 'value' => (string) ($result['jenis_pensiun'] ?? '')],
            ['label' => 'E13 - Bank Asal', 'value' => (string) ($result['bank_asal'] ?? '')],
            ['label' => 'E14 - Bank Tujuan/Kantor Bayar', 'value' => (string) ($result['bank_tujuan'] ?? '')],
            ['label' => 'E18 - Nama Debitur', 'value' => (string) ($result['nama_debitur'] ?? '')],
            ['label' => 'E21 - Nomor Pensiun', 'value' => (string) ($result['nomor_pensiun'] ?? '')],
            ['label' => 'E22 - Instansi Pensiun', 'value' => (string) ($result['instansi'] ?? '')],
            ['label' => 'E23 - Gaji Pensiun', 'value' => $this->formatCurrency((float) ($result['gaji_pensiun'] ?? 0))],
            ['label' => 'E20 - Umur', 'value' => (string) ($result['umur_text'] ?? '')],
            ['label' => 'E25 - Sisa Gaji Saat Pengajuan', 'value' => $this->formatCurrency((float) ($result['sisa_gaji_saat_pengajuan'] ?? 0))],
            ['label' => 'E26 - Tenor Max', 'value' => $this->formatInteger((int) ($result['tenor_max'] ?? 0)) . ' bulan'],
            ['label' => 'E27 - Plafond Max', 'value' => $this->formatCurrency((float) ($result['plafond_max'] ?? 0))],
            ['label' => 'E28 - Tenor Input', 'value' => $this->formatInteger((int) ($result['tenor'] ?? 0)) . ' bulan'],
            ['label' => 'E29 - Plafond Input', 'value' => $this->formatCurrency((float) ($result['plafond'] ?? 0))],
            ['label' => 'E31 - Angsuran', 'value' => $this->formatCurrency((float) ($result['angsuran'] ?? 0))],
            ['label' => 'E32 - Biaya Adm Angsuran', 'value' => $this->formatCurrency((float) ($result['biaya_adm_angs'] ?? 0))],
            ['label' => 'E33 - Total Angsuran', 'value' => $this->formatCurrency((float) ($result['total_angsuran'] ?? 0))],
            ['label' => 'E35 - Provisi', 'value' => $this->formatCurrency((float) ($result['provisi'] ?? 0))],
            ['label' => 'E36 - Administrasi', 'value' => $this->formatCurrency((float) ($result['administrasi'] ?? 0))],
            ['label' => 'E37 - Asuransi', 'value' => $this->formatCurrency((float) ($result['asuransi'] ?? 0))],
            ['label' => 'E38 - Extra Premi', 'value' => $this->formatCurrency((float) ($result['extra_premi'] ?? 0))],
            ['label' => 'E39 - Pelunasan', 'value' => $this->formatCurrency((float) ($result['pelunasan'] ?? 0))],
            ['label' => 'E39 - Blokir Amount', 'value' => $this->formatCurrency((float) ($result['amount_blokir_angsuran'] ?? 0))],
            ['label' => 'E39A - Simpanan Pokok', 'value' => $this->formatCurrency((float) ($result['simpanan_pokok'] ?? 0))],
            ['label' => 'E43 - Nama Marketing', 'value' => (string) ($result['nama_marketing'] ?? '')],
            ['label' => 'E44 - Area', 'value' => (string) ($result['kode_area'] ?? '')],
            ['label' => 'E46 - Usia Lunas', 'value' => (string) ($result['usia_lunas_text'] ?? '')],
            ['label' => 'E51 - Total Biaya', 'value' => $this->formatCurrency((float) ($result['total_biaya'] ?? 0))],
            ['label' => 'E52 - Sisa Gaji Akhir', 'value' => $this->formatCurrency((float) ($result['sisa_gaji_akhir'] ?? 0))],
            ['label' => 'E54 - Terima Bersih', 'value' => $this->formatCurrency((float) ($result['terima_bersih'] ?? 0))],
        ];
    }

    private function formatCurrency(float $value): string
    {
        return 'Rp ' . number_format($value, 2, ',', '.');
    }

    private function formatInteger(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    private function calculateRules(): array
    {
        Log::info('Validating calculate request data: ' . json_encode(request()->all()));
        return [
            'produk' => ['nullable', 'string', 'max:100'],
            'jenis_pensiun' => ['required', 'string', 'max:100'],
            'mutasi' => ['nullable', 'string', 'in:Mutasi,Non Mutasi'],
            'bank_asal' => ['nullable', 'string', 'max:255'],
            'bank_tujuan' => ['nullable', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'nama_debitur' => ['nullable', 'string', 'max:255'],
            'tanggal_simulasi' => ['required', 'date'],
            'tanggal_lahir' => ['required', 'date'],
            'nomor_pensiun' => ['nullable', 'string', 'max:100'],
            'nomor_hp' => ['nullable', 'string', 'min:10','max:13'],
            'instansi' => ['nullable', 'string', 'max:100'],
            'gaji_pensiun' => ['nullable', 'numeric', 'min:0'],
            'angsuran_lainnya' => ['nullable', 'numeric', 'min:0'],
            'simpanan_pokok' => ['nullable', 'numeric', 'min:0'],
            'blokir_angsuran' => ['nullable', 'integer', 'in:1,2,3,4,5'],
            'pelunasan' => ['nullable', 'numeric', 'min:0'],
            'rate_percent_override' => ['nullable', 'numeric', 'min:0'],
            'admin_angsuran_percent_override' => ['nullable', 'numeric', 'min:0'],
            'tata_laksana_plus_percent_override' => ['nullable', 'numeric', 'min:0'],
            'extra_premi' => ['nullable', 'numeric', 'min:0'],
            'tenor' => ['nullable', 'integer', 'min:1'],
            'plafond' => ['nullable', 'numeric', 'min:0'],
            'nama_marketing' => ['nullable', 'string', 'max:255'],
            'kode_area' => ['nullable', 'string', 'max:255'],
        ];
        Log::info('Calculate request data validated successfully.');
    }

    private function filterPersistPayloadForDataSimulasi(array $persistPayload): array
    {
        $allowedColumns = array_fill_keys((new DataSimulasi())->getFillable(), true);
        $filtered = [];

        foreach ($persistPayload as $key => $value) {
            if (isset($allowedColumns[$key])) {
                $filtered[$key] = $value;
            }
        }

        if (! array_key_exists('tgl_permohonan', $filtered)) {
            $filtered['tgl_permohonan'] = $persistPayload['tanggal_simulasi'] ?? $persistPayload['tgl_permohonan'] ?? now()->toDateString();
        }

        if (! array_key_exists('simpanan_pokok', $filtered)) {
            $filtered['simpanan_pokok'] = $persistPayload['simpanan_pokok'] ?? 0;
        }

        if (! array_key_exists('angsuran_lain', $filtered)) {
            $filtered['angsuran_lain'] = $persistPayload['angsuran_lain'] ?? $persistPayload['angsuran_lainnya'] ?? 0;
        }

        if (empty($filtered['status'] ?? null)) {
            $filtered['status'] = 'trial';
        }

        if (empty($filtered['detail_rumus'] ?? null)) {
            $filtered['detail_rumus'] = app(SimulasiDetailRumusService::class)->build($persistPayload);
        }

        return $filtered;
    }

    /**
     * Simpan simulasi: perbarui baris yang ada bila `id` dikirim (mode edit),
     * jika tidak ada maka buat baris baru. `id` dikeluarkan sebelum proses
     * filter/persist karena bukan kolom yang boleh diisi pada DataSimulasi.
     */
    private function persistDataSimulasi(array $payload): DataSimulasi
    {
        $editId = $payload['id'] ?? null;
        unset($payload['id']);

        $persistPayload = $this->filterPersistPayloadForDataSimulasi($payload);

        if ($editId !== null && $editId !== '') {
            $saved = DataSimulasi::query()->find((int) $editId);
            if ($saved === null) {
                throw new \RuntimeException('Data simulasi yang akan diperbarui tidak ditemukan.');
            }

            // `status` bukan bagian dari storeRules, jangan turunkan status
            // record yang sudah berjalan menjadi "trial" saat proses edit.
            unset($persistPayload['status']);

            $saved->fill($persistPayload);
            $saved->save();
            Log::info('Data simulasi KB berhasil diperbarui dengan ID: ' . $saved->id);

            return $saved;
        }

        $saved = DataSimulasi::query()->create($persistPayload);
        Log::info('Data simulasi KB berhasil disimpan dengan ID: ' . $saved->id);

        return $saved;
    }

    private function storeRules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:data_simulasi,id'],
            'produk' => ['required', 'string', 'max:100'],
            'jenis_pensiun' => ['required', 'string', 'max:100'],
           'mutasi' => ['nullable', 'string', 'in:Mutasi,Non Mutasi,MUTASI,NON MUTASI,mutasi,non mutasi'],
            'bank_asal' => ['nullable', 'string', 'max:255'],
            'bank_tujuan' => ['nullable', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'nama_debitur' => ['nullable', 'string', 'max:255'],
            'tanggal_simulasi' => ['required', 'date'],
            'tanggal_lahir' => ['required', 'date'],
            'nomor_pensiun' => ['nullable', 'string', 'max:100'],
             'nomor_hp' => ['required', 'string', 'min:10','max:13'],
            'instansi' => ['nullable', 'string', 'max:100'],
            'gaji_pensiun' => ['nullable', 'numeric', 'min:0'],
            'angsuran_lainnya' => ['nullable', 'numeric', 'min:0'],
            'simpanan_pokok' => ['nullable', 'numeric', 'min:0'],
            'blokir_angsuran' => ['nullable', 'integer', 'in:1,2,3,4,5'],
            'pelunasan' => ['nullable', 'numeric', 'min:0'],
            'extra_premi' => ['nullable', 'numeric', 'min:0'],
            'ext_tatalaksana' => ['nullable', 'numeric', 'min:0'],
            'rate_percent_override' => ['nullable', 'numeric', 'min:0'],
            'admin_angsuran_percent_override' => ['nullable', 'numeric', 'min:0'],
            'tata_laksana_plus_percent_override' => ['nullable', 'numeric', 'min:0'],
            'tenor' => ['required', 'integer', 'min:1'],
            'plafond' => ['required', 'numeric', 'min:0'],
            'nama_marketing' => ['nullable', 'string', 'max:255'],
            'kode_area' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function clientResultRules(): array
    {
        return [
            'mutasi' => ['nullable', 'string', 'in:Mutasi,Non Mutasi,MUTASI,NON MUTASI'],
            'umur_text' => ['nullable', 'string', 'max:100'],
            'tenor_max' => ['nullable', 'integer', 'min:0'],
            'plafond_max' => ['nullable', 'numeric', 'min:0'],
            'angsuran' => ['nullable', 'numeric'],
            'biaya_adm_angs' => ['nullable', 'numeric'],
            'total_angsuran' => ['nullable', 'numeric'],
            'provisi' => ['nullable', 'numeric'],
            'administrasi' => ['nullable', 'numeric'],
            'asuransi' => ['nullable', 'numeric'],
            'extra_premi' => ['nullable', 'numeric'],
            'amount_blokir_angsuran' => ['nullable', 'numeric'],
            'blokir_angsuran' => ['nullable', 'numeric'],
            'simpanan_pokok' => ['nullable', 'numeric'],
            'pelunasan' => ['nullable', 'numeric'],
            'tata_laksana' => ['nullable', 'numeric'],
            'total_biaya' => ['nullable', 'numeric'],
            'sisa_gaji_saat_pengajuan' => ['nullable', 'numeric'],
            'sisa_gaji_akhir' => ['nullable', 'numeric'],
            'terima_bersih' => ['nullable', 'numeric'],
            'usia_lunas_text' => ['nullable', 'string', 'max:100'],
            'tgl_permohonan' => ['nullable', 'date'],
            'tgl_lunas' => ['nullable', 'date'],
        ];
    }

    private function goalSeekerRules(): array
    {
        return [
            'produk' => ['required', 'string', 'max:100'],
            'jenis_pensiun' => ['required', 'string', 'max:100'],
            'mutasi' => ['nullable', 'string', 'in:Mutasi,Non Mutasi,MUTASI,NON MUTASI,mutasi,non mutasi'],
            'bank_asal' => ['nullable', 'string', 'max:255'],
            'bank_tujuan' => ['required', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'tanggal_simulasi' => ['required', 'date'],
            'tanggal_lahir' => ['required', 'date'],
            'instansi' => ['nullable', 'string', 'max:100'],
            'gaji_pensiun' => ['required', 'numeric', 'min:0'],
            'angsuran_lainnya' => ['nullable', 'numeric', 'min:0'],
            'simpanan_pokok' => ['nullable', 'numeric', 'min:0'],
            'blokir_angsuran' => ['nullable', 'integer', 'in:1,2,3,4,5'],
            'pelunasan' => ['nullable', 'numeric', 'min:0'],
            'rate_percent_override' => ['nullable', 'numeric', 'min:0'],
            'admin_angsuran_percent_override' => ['nullable', 'numeric', 'min:0'],
            'tata_laksana_plus_percent_override' => ['nullable', 'numeric', 'min:0'],
            'tenor' => ['nullable', 'integer', 'min:1'],
            'plafond' => ['nullable', 'numeric', 'min:0'],
            'tenor_min' => ['nullable', 'integer', 'min:1'],
            'tenor_max' => ['nullable', 'integer', 'min:1'],
            'target_field' => ['required', 'string', 'in:angsuran,plafond,terima_bersih,sisa_gaji_akhir'],
            'target_value' => ['required', 'numeric', 'min:0'],
            'adjustable_parameters' => ['required', 'array', 'min:1', 'max:2'],
            'adjustable_parameters.*' => ['required', 'string', 'in:rate_percent_override,tenor,plafond,admin_angsuran_percent_override'],
        ];
    }

    private function resolveTargetResultKey(string $targetField): string
    {
        return match ($targetField) {
            'angsuran' => 'angsuran',
            'plafond' => 'plafond',
            'terima_bersih' => 'terima_bersih',
            'sisa_gaji_akhir' => 'sisa_gaji_akhir',
            default => 'angsuran',
        };
    }

    private function buildParameterCandidates(string $parameter, array $ctx): array
    {
        if ($parameter === 'tenor') {
            return range((int) $ctx['tenor_min'], (int) $ctx['tenor_max']);
        }

        if ($parameter === 'plafond') {
            $max = max(100000, (int) $ctx['plafond_max']);
            $step = max(100000, (int) ceil($max / 80 / 1000) * 1000);
            $values = [];
            for ($v = 100000; $v <= $max; $v += $step) {
                $values[] = (int) $v;
            }
            if (!in_array($max, $values, true)) {
                $values[] = $max;
            }
            return $values;
        }

        if ($parameter === 'rate_percent_override') {
            $base = max(0.5, (float) $ctx['base_rate']);
            $start = max(0.5, $base - 5.0);
            $end = $base + 5.0;
            return $this->decimalRange($start, $end, 0.25);
        }

        if ($parameter === 'admin_angsuran_percent_override') {
            $base = max(0.0, (float) $ctx['base_admin_angsuran']);
            $start = max(0.0, $base - 3.0);
            $end = $base + 3.0;
            return $this->decimalRange($start, $end, 0.25);
        }

        return [];
    }

    private function decimalRange(float $start, float $end, float $step): array
    {
        $values = [];
        for ($value = $start; $value <= $end + 1e-9; $value += $step) {
            $values[] = round($value, 2);
        }
        return array_values(array_unique($values));
    }

    private function ensurePricingOverridesAuthorized(Request $request): void
    {
        if ($request->is('api/mobile/*')) {
            return;
        }

        if (! $this->hasPricingOverrideInput($request)) {
            return;
        }

        /** @var User|null $user */
        $user = $request->user();

        abort_unless($user?->canEditKbPricing(), 403, 'Anda tidak memiliki akses untuk mengubah override pricing.');
    }

    private function ensureTataLaksanaPlusOverrideAuthorized(Request $request): void
    {
        if ($request->is('api/mobile/*')) {
            return;
        }

        $value = $request->input('tata_laksana_plus_percent_override');
        if ($value === null || $value === '') {
            return;
        }

        /** @var User|null $user */
        $user = $request->user();

        abort_unless($user?->hasAnyRole([User::ROLE_ADMIN]), 403, 'Hanya admin yang dapat mengubah override tata laksana plus.');
    }

    private function hasPricingOverrideInput(Request $request): bool
    {
        $rateValue = $request->input('rate_percent_override');
        $adminValue = $request->input('admin_angsuran_percent_override');

        $rateIsDefault = $rateValue === null || $rateValue === '' || $this->normalizeOverrideValue($rateValue) === 16.0;
        $adminIsDefault = $adminValue === null || $adminValue === '' || $this->normalizeOverrideValue($adminValue) === 10.0;

        return ! ($rateIsDefault && $adminIsDefault);
    }

    private function normalizeOverrideValue(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        $normalized = (float) $value;
        if ($normalized > 0 && $normalized <= 1) {
            $normalized *= 100;
        }

        return $normalized;
    }

    private function filterPdfDisplayRows(array $rows): array
    {
        return array_values(array_filter($rows, static function (array $row): bool {
            $label = strtolower((string) ($row['label'] ?? ''));

            if (str_contains($label, 'rate')) {
                return false;
            }

            if (str_contains($label, 'adm angsuran') && str_contains($label, '%')) {
                return false;
            }

            return true;
        }));
    }

    private function applyExtTataLaksanaForPdf(DataSimulasi $sim): void
    {
        // Kolom lama `ext_tatalaksana` (nominal manual): belum termasuk pada total/terima tersimpan,
        // sehingga ditambahkan ke tata laksana dan dikurangi dari terima bersih saat render PDF.
        // Ext tata laksana dari persen tidak perlu ditambahkan lagi: sudah ditotal ke tata_laksana
        // saat kalkulasi (lihat KbSimulationExcelService), sehingga tersimpan bersama tata_laksana.
        $extTataLaksana = (float) ($sim->ext_tatalaksana ?? 0);
        if ($extTataLaksana > 0) {
            $sim->tata_laksana = (float) ($sim->tata_laksana ?? 0) + $extTataLaksana;
            $sim->terima_bersih = (float) ($sim->terima_bersih ?? 0) - $extTataLaksana;
        }
    }
}
