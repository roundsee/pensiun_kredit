@extends('layouts.app')

@section('content')
@php
    $pct = function ($value) {
        if ($value === null || $value === '') return '';
        $n = (float) $value;
        $p = ($n >= 1.0) ? $n : ($n * 100);
        $s = rtrim(rtrim(number_format($p, 6, '.', ''), '0'), '.');
        return $s === '' ? '0' : $s;
    };
@endphp
<div class="container py-4">
    <h1 class="h3 mb-4">Edit RAC</h1>

    <form method="POST" action="{{ route('pam.update', $productStruct) }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Produk</label>
                <input type="text" name="produk" class="form-control" value="{{ old('produk', $productStruct->produk) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Kantor Bayar</label>
                <input type="text" name="kantor_bayar" class="form-control" value="{{ old('kantor_bayar', $productStruct->kantor_bayar) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Pendana</label>
                <select name="pendana" class="form-control">
                    <option value="">- Pilih Pendana -</option>
                    @foreach(($pendanaOptions ?? []) as $aliasPendana)
                        <option value="{{ $aliasPendana }}" {{ old('pendana', $productStruct->pendana) === $aliasPendana ? 'selected' : '' }}>{{ $aliasPendana }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Plafond Min</label>
                <input type="number" step="0.01" name="plafond_min" class="form-control" value="{{ old('plafond_min', $productStruct->plafond_min) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Plafond Max</label>
                <input type="number" step="0.01" name="plafond_max" class="form-control" value="{{ old('plafond_max', $productStruct->plafond_max) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Tenor Max</label>
                <input type="number" name="tenor_max" class="form-control" value="{{ old('tenor_max', $productStruct->tenor_max) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Rate %</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="rate_percent" class="form-control" value="{{ old('rate_percent', $pct($productStruct->rate_percent)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Provisi %</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="provisi_percent" class="form-control" value="{{ old('provisi_percent', $pct($productStruct->provisi_percent)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Usia Masuk Min</label>
                <input type="number" name="usia_masuk_min" class="form-control" value="{{ old('usia_masuk_min', $productStruct->usia_masuk_min) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Usia Max</label>
                <input type="number" name="usia_max" class="form-control" value="{{ old('usia_max', $productStruct->usia_max) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Admin %</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="admin_percent" class="form-control" value="{{ old('admin_percent', $pct($productStruct->admin_percent)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Blokir Angsuran</label>
                <input type="number" name="blokir_angsuran" class="form-control" value="{{ old('blokir_angsuran', $productStruct->blokir_angsuran) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Simpanan Pokok</label>
                <input type="number" step="0.01" name="simpanan_pokok" class="form-control" value="{{ old('simpanan_pokok', $productStruct->simpanan_pokok) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Taspen</label>
                <input type="number" step="0.01" name="taspen" class="form-control" value="{{ old('taspen', $productStruct->taspen) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Tata Laksana</label>
                <div class="input-group">
                    <input type="number" step="any" name="tata_laksana" class="form-control" value="{{ old('tata_laksana', $pct($productStruct->tata_laksana)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3 d-none">
                <label class="form-label">Tata Laksana + %</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="tata_laksana_plus_percent" class="form-control" value="{{ old('tata_laksana_plus_percent', $pct($productStruct->tata_laksana_plus_percent)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Max Ext Fee (%)</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="max_ext_fee" class="form-control" value="{{ old('max_ext_fee', $pct($productStruct->max_ext_fee)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Admin Angsuran %</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="admin_angsuran_percent" class="form-control" value="{{ old('admin_angsuran_percent', $pct($productStruct->admin_angsuran_percent)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">DBR %</label>
                <div class="input-group">
                    <input type="number" step="0.000001" name="dbr_percent" class="form-control" value="{{ old('dbr_percent', $pct($productStruct->dbr_percent)) }}">
                    <span class="input-group-text">%</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Asabri</label>
                <input type="number" step="0.01" name="asabri" class="form-control" value="{{ old('asabri', $productStruct->asabri) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Materai</label>
                <input type="number" step="0.01" name="materai" class="form-control" value="{{ old('materai', $productStruct->materai) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Data Maintenance</label>
                <input type="number" step="0.01" name="data_maintenance" class="form-control" value="{{ old('data_maintenance', $productStruct->data_maintenance) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Usia Masuk Max</label>
                <input type="number" name="usia_masuk_max" class="form-control" value="{{ old('usia_masuk_max', $productStruct->usia_masuk_max) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sort Order</label>
                <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $productStruct->sort_order) }}">
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="{{ route('pam.index') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
