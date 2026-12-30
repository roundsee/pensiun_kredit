<?php

namespace App\Http\Controllers;

use App\Models\Pendana;
use App\Models\ProductStruct;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductStructController extends Controller
{
    public function index(Request $request)
    {
        // Urutan default RAC: produk, lalu kantor bayar (bank tujuan).
        // Header tabel bisa diklik untuk mengurutkan kolom lain (asc/desc)
        // lewat parameter ?sort=<kolom>&direction=<asc|desc>.
        $sortableColumns = [
            'produk',
            'kantor_bayar',
            'pendana',
            'plafond_min',
            'plafond_max',
            'tenor_max',
            'rate_percent',
            'provisi_percent',
            'usia_masuk_min',
            'usia_max',
            'admin_percent',
            'blokir_angsuran',
            'simpanan_pokok',
            'taspen',
            'tata_laksana',
            'max_ext_fee',
            'admin_angsuran_percent',
            'dbr_percent',
            'asabri',
            'materai',
            'data_maintenance',
            'usia_masuk_max',
            'sort_order',
        ];

        $sort = (string) $request->query('sort', 'produk');
        if (! in_array($sort, $sortableColumns, true)) {
            $sort = 'produk';
        }

        $direction = (string) $request->query('direction', 'asc');
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        // Opsi filter diambil dari nilai aktual di product_struct.
        $bankTujuanOptions = ProductStruct::query()
            ->whereNotNull('kantor_bayar')
            ->where('kantor_bayar', '!=', '')
            ->select('kantor_bayar')
            ->distinct()
            ->orderBy('kantor_bayar')
            ->pluck('kantor_bayar')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();

        $pendanaFilterOptions = $this->racPendanaFilterOptions();

        $jenisPensiunOptions = $this->racJenisPensiunOptions();

        $selectedBankTujuan = trim((string) $request->query('bank_tujuan', ''));
        if (! in_array($selectedBankTujuan, $bankTujuanOptions, true)) {
            $selectedBankTujuan = '';
        }

        $selectedPendana = trim((string) $request->query('pendana', ''));
        if (! in_array($selectedPendana, $pendanaFilterOptions, true)) {
            $selectedPendana = '';
        }

        $selectedJenisPensiun = trim((string) $request->query('jenis_pensiun', ''));
        if (! in_array($selectedJenisPensiun, $jenisPensiunOptions, true)) {
            $selectedJenisPensiun = '';
        }

        $query = ProductStruct::query();

        if ($selectedBankTujuan !== '') {
            $query->where('kantor_bayar', $selectedBankTujuan);
        }
        if ($selectedPendana !== '') {
            if (strtoupper($selectedPendana) === 'KS') {
                // Row lama bisa masih menyimpan pendana BPRKS.
                $query->whereIn('pendana', [$selectedPendana, 'BPRKS']);
            } else {
                $query->where('pendana', $selectedPendana);
            }
        }
        if ($selectedJenisPensiun !== '') {
            // Jenis pensiun adalah segmen terakhir kode produk (mis. ...-Sendiri).
            $query->where('produk', 'like', '%-'.$selectedJenisPensiun);
        }

        $query->orderBy($sort, $direction);

        // Urutan sekunder yang stabil: produk, lalu kantor bayar.
        foreach (['produk', 'kantor_bayar'] as $secondaryColumn) {
            if ($secondaryColumn !== $sort) {
                $query->orderBy($secondaryColumn);
            }
        }

        $items = $query->paginate(20);

        return view('products.product_structs', compact(
            'items',
            'sort',
            'direction',
            'bankTujuanOptions',
            'pendanaFilterOptions',
            'jenisPensiunOptions',
            'selectedBankTujuan',
            'selectedPendana',
            'selectedJenisPensiun'
        ));
    }

    public function create(Request $request)
    {
        $copiedProductStruct = null;
        $copyId = $request->query('copy');

        if ($copyId !== null && $copyId !== '') {
            $copiedProductStruct = ProductStruct::query()->find($copyId);
        }

        $pendanaOptions = $this->withCurrentPendanaOption(
            $this->pendanaOptions(),
            $copiedProductStruct?->pendana
        );

        return view('products.product_struct_create', compact('copiedProductStruct', 'pendanaOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'produk' => ['required', 'string', 'max:100', 'unique:product_struct,produk'],
            'kantor_bayar' => ['nullable', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'plafond_min' => ['nullable', 'numeric'],
            'plafond_max' => ['nullable', 'numeric'],
            'tenor_max' => ['nullable', 'integer'],
            'rate_percent' => ['nullable', 'numeric'],
            'provisi_percent' => ['nullable', 'numeric'],
            'usia_masuk_min' => ['nullable', 'integer'],
            'usia_max' => ['nullable', 'integer'],
            'admin_percent' => ['nullable', 'numeric'],
            'blokir_angsuran' => ['nullable', 'integer'],
            'simpanan_pokok' => ['nullable', 'numeric'],
            'taspen' => ['nullable', 'numeric'],
            'tata_laksana' => ['nullable', 'numeric'],
            'tata_laksana_plus_percent' => ['nullable', 'numeric'],
            'max_ext_fee' => ['nullable', 'numeric'],
            'admin_angsuran_percent' => ['nullable', 'numeric'],
            'dbr_percent' => ['nullable', 'numeric'],
            'asabri' => ['nullable', 'numeric'],
            'data_maintenance' => ['nullable', 'numeric'],
            'materai' => ['nullable', 'numeric'],
            'usia_masuk_max' => ['nullable', 'integer'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated = $this->normalizePendanaField($this->normalizePercentFields($validated));

        ProductStruct::create($validated);

        return redirect()->route('pam.index')->with('success', 'Data PAM berhasil ditambahkan.');
    }

    public function edit(ProductStruct $productStruct)
    {
        $pendanaOptions = $this->withCurrentPendanaOption(
            $this->pendanaOptions(),
            $productStruct->pendana
        );

        return view('products.product_struct_edit', compact('productStruct', 'pendanaOptions'));
    }

    public function update(Request $request, ProductStruct $productStruct)
    {
        $validated = $request->validate([
            'produk' => ['required', 'string', 'max:100', Rule::unique('product_struct', 'produk')->ignore($productStruct->id)],
            'kantor_bayar' => ['nullable', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'plafond_min' => ['nullable', 'numeric'],
            'plafond_max' => ['nullable', 'numeric'],
            'tenor_max' => ['nullable', 'integer'],
            'rate_percent' => ['nullable', 'numeric'],
            'provisi_percent' => ['nullable', 'numeric'],
            'usia_masuk_min' => ['nullable', 'integer'],
            'usia_max' => ['nullable', 'integer'],
            'admin_percent' => ['nullable', 'numeric'],
            'blokir_angsuran' => ['nullable', 'integer'],
            'simpanan_pokok' => ['nullable', 'numeric'],
            'taspen' => ['nullable', 'numeric'],
            'tata_laksana' => ['nullable', 'numeric'],
            'tata_laksana_plus_percent' => ['nullable', 'numeric'],
            'max_ext_fee' => ['nullable', 'numeric'],
            'admin_angsuran_percent' => ['nullable', 'numeric'],
            'dbr_percent' => ['nullable', 'numeric'],
            'asabri' => ['nullable', 'numeric'],
            'data_maintenance' => ['nullable', 'numeric'],
            'materai' => ['nullable', 'numeric'],
            'usia_masuk_max' => ['nullable', 'integer'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $validated = $this->normalizePendanaField($this->normalizePercentFields($validated));

        $productStruct->update($validated);

        return redirect()->route('pam.index')->with('success', 'Data PAM berhasil diperbarui.');
    }

    public function destroy(ProductStruct $productStruct)
    {
        $productStruct->delete();

        return redirect()->route('pam.index')->with('success', 'Data PAM berhasil dihapus.');
    }

    /**
     * Opsi pendana untuk filter RAC: semua alias dari master tabel pendana
     * (termasuk yang belum dipakai row product_struct mana pun, mis. FB),
     * ditambah nilai aktual di product_struct yang belum ada di master.
     * BPRKS adalah nama lama pendana KS: digabung ke alias KS.
     *
     * @return array<int, string>
     */
    private function racPendanaFilterOptions(): array
    {
        $options = $this->pendanaOptions();

        $structValues = ProductStruct::query()
            ->whereNotNull('pendana')
            ->where('pendana', '!=', '')
            ->select('pendana')
            ->distinct()
            ->orderBy('pendana')
            ->pluck('pendana')
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();

        foreach ($structValues as $value) {
            $alias = strtoupper($value) === 'BPRKS' ? 'KS' : $value;
            if (! in_array($alias, $options, true)) {
                $options[] = $alias;
            }
        }

        return $options;
    }

    /**
     * Opsi jenis pensiun untuk filter RAC: segmen terakhir kode produk
     * (mis. AT-MANTAP-Platinum-Sendiri -> Sendiri), diurutkan dengan
     * urutan baku Sendiri, Janda, Duda, Yatim di depan.
     *
     * @return array<int, string>
     */
    private function racJenisPensiunOptions(): array
    {
        $suffixes = ProductStruct::query()
            ->pluck('produk')
            ->map(function ($produk) {
                $parts = array_values(array_filter(
                    array_map('trim', explode('-', trim((string) $produk))),
                    fn ($part) => $part !== ''
                ));

                return $parts !== [] ? end($parts) : '';
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $sorted = [];
        foreach (['Sendiri', 'Janda', 'Duda', 'Yatim'] as $preferred) {
            foreach ($suffixes as $suffix) {
                if (strcasecmp($suffix, $preferred) === 0) {
                    $sorted[] = $suffix;
                }
            }
        }
        foreach ($suffixes as $suffix) {
            if (! in_array($suffix, $sorted, true)) {
                $sorted[] = $suffix;
            }
        }

        return $sorted;
    }

    /**
     * Opsi pendana (alias) untuk dropdown RAC, dari master tabel pendana.
     * Bila master kosong/belum ada, pakai alias bawaan yang sudah berjalan.
     *
     * @return array<int, string>
     */
    private function pendanaOptions(): array
    {
        try {
            $options = Pendana::query()
                ->orderBy('id')
                ->pluck('alias_pendana')
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            $options = [];
        }

        return $options !== [] ? $options : ['AT', 'KS', 'FB', 'CKB', 'CMT'];
    }

    /**
     * Pastikan nilai pendana saat ini tetap muncul di dropdown walau
     * aliasnya tidak ada di master (mis. data lama).
     *
     * @param  array<int, string>  $options
     * @return array<int, string>
     */
    private function withCurrentPendanaOption(array $options, mixed $current): array
    {
        $current = strtoupper(trim((string) ($current ?? '')));
        if ($current === '') {
            return $options;
        }

        $exists = false;
        foreach ($options as $option) {
            if (strtoupper(trim((string) $option)) === $current) {
                $exists = true;
                break;
            }
        }

        if (! $exists) {
            array_unshift($options, $current);
        }

        return $options;
    }

    /**
     * Pendana disimpan sebagai alias kode (mis. AT, CKB) huruf besar.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizePendanaField(array $validated): array
    {
        if (! array_key_exists('pendana', $validated)) {
            return $validated;
        }

        $pendana = strtoupper(trim((string) ($validated['pendana'] ?? '')));
        $validated['pendana'] = $pendana !== '' ? $pendana : null;

        return $validated;
    }

    /**
     * UI RAC menerima persen dalam satuan persen (contoh: 14.25 = 14.25%),
     * sedangkan DB menyimpan fraksi (0.1425).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizePercentFields(array $validated): array
    {
        foreach ([
            'rate_percent',
            'provisi_percent',
            'admin_percent',
            'admin_angsuran_percent',
            'dbr_percent',
            'tata_laksana',
            'tata_laksana_plus_percent',
            'max_ext_fee',
        ] as $field) {
            if (! array_key_exists($field, $validated) || $validated[$field] === null || $validated[$field] === '') {
                continue;
            }

            $validated[$field] = ((float) $validated[$field]) / 100;
        }

        return $validated;
    }
}
