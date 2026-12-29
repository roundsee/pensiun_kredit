<?php

namespace App\Http\Controllers;

use App\Models\InsuranceRate;
use App\Models\Pendana;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InsuranceRateController extends Controller
{
    public function index()
    {
        $items = InsuranceRate::query()
            ->orderBy('product')
            ->orderBy('bank_tujuan')
            ->orderBy('pendana')
            ->orderBy('tenor')
            ->orderBy('usia')
            ->paginate(20);

        return view('insurance_rates.index', compact('items'));
    }

    public function create(Request $request)
    {
        $copiedInsuranceRate = null;
        $copyId = $request->query('copy');

        if ($copyId !== null && $copyId !== '') {
            $copiedInsuranceRate = InsuranceRate::query()->find($copyId);
        }

        $rateType = old('rate_type', $copiedInsuranceRate?->usia !== null && $copiedInsuranceRate?->usia !== '' ? 'usia' : 'tenor');

        $pendanaOptions = $this->withCurrentPendanaOption(
            $this->pendanaOptions(),
            $copiedInsuranceRate?->pendana
        );

        return view('insurance_rates.create', compact('copiedInsuranceRate', 'rateType', 'pendanaOptions'));
    }

    public function store(Request $request)
    {
        $rateType = $request->input('rate_type', 'tenor');

        $validated = $request->validate([
            'rate_type' => ['required', 'in:tenor,usia'],
            'product' => ['required', 'string', 'max:100'],
            'bank_tujuan' => ['nullable', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'tenor' => ['nullable', 'integer', 'min:1'],
            'usia' => ['nullable', 'string', 'max:50'],
            'premium_per_million' => ['required', 'numeric', 'min:0'],
        ]);

        if ($rateType === 'tenor') {
            $validated['usia'] = null;
            $request->validate(['tenor' => ['required', 'integer', 'min:1']]);
        } else {
            $validated['tenor'] = null;
            $request->validate(['usia' => ['required', 'string', 'max:50']]);
        }

        $validated = $this->normalizePendanaField($validated);

        InsuranceRate::create($validated);

        return redirect()->route('insurance_rates.index')->with('success', 'Data Insurance Rate berhasil ditambahkan.');
    }

    public function edit(InsuranceRate $insuranceRate)
    {
        $rateType = filled($insuranceRate->usia) ? 'usia' : 'tenor';

        $pendanaOptions = $this->withCurrentPendanaOption(
            $this->pendanaOptions(),
            $insuranceRate->pendana
        );

        return view('insurance_rates.edit', compact('insuranceRate', 'rateType', 'pendanaOptions'));
    }

    public function update(Request $request, InsuranceRate $insuranceRate)
    {
        $rateType = $request->input('rate_type', filled($insuranceRate->usia) ? 'usia' : 'tenor');

        $validated = $request->validate([
            'rate_type' => ['required', 'in:tenor,usia'],
            'product' => ['required', 'string', 'max:100'],
            'bank_tujuan' => ['nullable', 'string', 'max:255'],
            'pendana' => ['nullable', 'string', 'max:20'],
            'tenor' => ['nullable', 'integer', 'min:1'],
            'usia' => ['nullable', 'string', 'max:50'],
            'premium_per_million' => ['required', 'numeric', 'min:0'],
        ]);

        if ($rateType === 'tenor') {
            $validated['usia'] = null;
            $request->validate(['tenor' => ['required', 'integer', 'min:1']]);
        } else {
            $validated['tenor'] = null;
            $request->validate(['usia' => ['required', 'string', 'max:50']]);
        }

        $validated = $this->normalizePendanaField($validated);

        $insuranceRate->update($validated);

        return redirect()->route('insurance_rates.index')->with('success', 'Data Insurance Rate berhasil diperbarui.');
    }

    /**
     * Opsi pendana (alias) untuk dropdown, dari master tabel pendana.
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
     * Pendana disimpan sebagai alias kode (mis. AT, KS, CKB) huruf besar;
     * nama lama BPRKS dinormalisasi ke aliasnya KS.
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
        if ($pendana === 'BPRKS') {
            $pendana = 'KS';
        }
        $validated['pendana'] = $pendana !== '' ? $pendana : null;

        return $validated;
    }

    public function destroy(InsuranceRate $insuranceRate)
    {
        $insuranceRate->delete();

        return redirect()->route('insurance_rates.index')->with('success', 'Data Insurance Rate berhasil dihapus.');
    }
}
