@extends('layouts.app')

@section('content')
@php
    $currentSort = $sort ?? 'produk';
    $currentDirection = $direction ?? 'asc';
    $selectedBankTujuan = $selectedBankTujuan ?? '';
    $selectedPendana = $selectedPendana ?? '';
    $selectedJenisPensiun = $selectedJenisPensiun ?? '';
    $sortUrl = function ($key) use ($currentSort, $currentDirection, $selectedBankTujuan, $selectedPendana, $selectedJenisPensiun) {
        $params = [
            'sort' => $key,
            'direction' => ($currentSort === $key && $currentDirection === 'asc') ? 'desc' : 'asc',
        ];

        if ($selectedBankTujuan !== '') {
            $params['bank_tujuan'] = $selectedBankTujuan;
        }
        if ($selectedPendana !== '') {
            $params['pendana'] = $selectedPendana;
        }
        if ($selectedJenisPensiun !== '') {
            $params['jenis_pensiun'] = $selectedJenisPensiun;
        }

        return route('pam.index', $params);
    };
    $sortArrow = function ($key) use ($currentSort, $currentDirection) {
        if ($currentSort !== $key) {
            return '';
        }

        return $currentDirection === 'desc' ? ' ▼' : ' ▲';
    };
@endphp
<style>
    .pam-table-scroll {
        max-height: 70vh;
        overflow: auto;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
    }

    .pam-table-scroll table {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    .pam-table-scroll thead th {
        position: sticky;
        top: 0;
        z-index: 3;
        background: #f8f9fa;
        box-shadow: inset 0 -1px 0 #dee2e6;
    }

    .pam-table-scroll tbody th,
    .pam-table-scroll tbody td:first-child {
        position: sticky;
        left: 0;
        z-index: 1;
        background: #fff;
    }

    .pam-table-scroll thead th:first-child {
        left: 0;
        z-index: 4;
        background: #f8f9fa;
    }

    .pagination {
        margin-bottom: 0;
        gap: 0.25rem;
    }

    .pagination .page-item .page-link {
        padding: 0.3rem 0.55rem !important;
        font-size: 0.75rem !important;
        line-height: 1.1 !important;
        min-width: 2.1rem !important;
        border-radius: 0.3rem !important;
    }

    .pagination .page-item.active .page-link {
        font-weight: 600;
    }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">RAC</h1>
        <a href="{{ route('pam.create') }}" class="btn btn-primary">Tambah RAC</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('pam.index') }}" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="sort" value="{{ $currentSort }}">
        <input type="hidden" name="direction" value="{{ $currentDirection }}">
        <div class="col-md-3">
            <label class="form-label" for="filter-bank-tujuan">Bank Tujuan</label>
            <select id="filter-bank-tujuan" name="bank_tujuan" class="form-select">
                <option value="">Semua Bank Tujuan</option>
                @foreach(($bankTujuanOptions ?? []) as $bankTujuanOption)
                    <option value="{{ $bankTujuanOption }}" {{ $selectedBankTujuan === $bankTujuanOption ? 'selected' : '' }}>{{ $bankTujuanOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="filter-pendana">Pendana</label>
            <select id="filter-pendana" name="pendana" class="form-select">
                <option value="">Semua Pendana</option>
                @foreach(($pendanaFilterOptions ?? []) as $pendanaOption)
                    <option value="{{ $pendanaOption }}" {{ $selectedPendana === $pendanaOption ? 'selected' : '' }}>{{ $pendanaOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="filter-jenis-pensiun">Jenis Pensiun</label>
            <select id="filter-jenis-pensiun" name="jenis_pensiun" class="form-select">
                <option value="">Semua Jenis Pensiun</option>
                @foreach(($jenisPensiunOptions ?? []) as $jenisPensiunOption)
                    <option value="{{ $jenisPensiunOption }}" {{ $selectedJenisPensiun === $jenisPensiunOption ? 'selected' : '' }}>{{ $jenisPensiunOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('pam.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="pam-table-scroll">
        <table class="table table-bordered table-striped align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Aksi</th>
                    <th><a href="{{ $sortUrl('produk') }}" class="text-decoration-none text-dark">Produk{{ $sortArrow('produk') }}</a></th>
                    <th><a href="{{ $sortUrl('kantor_bayar') }}" class="text-decoration-none text-dark">Kantor Bayar{{ $sortArrow('kantor_bayar') }}</a></th>
                    <th><a href="{{ $sortUrl('pendana') }}" class="text-decoration-none text-dark">Pendana{{ $sortArrow('pendana') }}</a></th>
                    <th><a href="{{ $sortUrl('plafond_min') }}" class="text-decoration-none text-dark">Plafond Min{{ $sortArrow('plafond_min') }}</a></th>
                    <th><a href="{{ $sortUrl('plafond_max') }}" class="text-decoration-none text-dark">Plafond Max{{ $sortArrow('plafond_max') }}</a></th>
                    <th><a href="{{ $sortUrl('tenor_max') }}" class="text-decoration-none text-dark">Tenor Max{{ $sortArrow('tenor_max') }}</a></th>
                    <th><a href="{{ $sortUrl('rate_percent') }}" class="text-decoration-none text-dark">Rate %{{ $sortArrow('rate_percent') }}</a></th>
                    <th><a href="{{ $sortUrl('provisi_percent') }}" class="text-decoration-none text-dark">Provisi %{{ $sortArrow('provisi_percent') }}</a></th>
                    <th><a href="{{ $sortUrl('usia_masuk_min') }}" class="text-decoration-none text-dark">Usia Masuk Min{{ $sortArrow('usia_masuk_min') }}</a></th>
                    <th><a href="{{ $sortUrl('usia_max') }}" class="text-decoration-none text-dark">Usia Max{{ $sortArrow('usia_max') }}</a></th>
                    <th><a href="{{ $sortUrl('admin_percent') }}" class="text-decoration-none text-dark">Admin %{{ $sortArrow('admin_percent') }}</a></th>
                    <th><a href="{{ $sortUrl('blokir_angsuran') }}" class="text-decoration-none text-dark">Blokir{{ $sortArrow('blokir_angsuran') }}</a></th>
                    <th><a href="{{ $sortUrl('simpanan_pokok') }}" class="text-decoration-none text-dark">Simpanan Pokok{{ $sortArrow('simpanan_pokok') }}</a></th>
                    <th><a href="{{ $sortUrl('taspen') }}" class="text-decoration-none text-dark">Taspen{{ $sortArrow('taspen') }}</a></th>
                    <th><a href="{{ $sortUrl('tata_laksana') }}" class="text-decoration-none text-dark">Tata Laksana{{ $sortArrow('tata_laksana') }}</a></th>
                    <th><a href="{{ $sortUrl('max_ext_fee') }}" class="text-decoration-none text-dark">Max Ext Fee{{ $sortArrow('max_ext_fee') }}</a></th>
                    <th><a href="{{ $sortUrl('admin_angsuran_percent') }}" class="text-decoration-none text-dark">Admin Angsuran %{{ $sortArrow('admin_angsuran_percent') }}</a></th>
                    <th><a href="{{ $sortUrl('dbr_percent') }}" class="text-decoration-none text-dark">DBR %{{ $sortArrow('dbr_percent') }}</a></th>
                    <th><a href="{{ $sortUrl('asabri') }}" class="text-decoration-none text-dark">Asabri{{ $sortArrow('asabri') }}</a></th>
                    <th><a href="{{ $sortUrl('materai') }}" class="text-decoration-none text-dark">Materai{{ $sortArrow('materai') }}</a></th>
                    <th><a href="{{ $sortUrl('data_maintenance') }}" class="text-decoration-none text-dark">Data Maintenance{{ $sortArrow('data_maintenance') }}</a></th>
                    <th><a href="{{ $sortUrl('usia_masuk_max') }}" class="text-decoration-none text-dark">Usia Masuk Max{{ $sortArrow('usia_masuk_max') }}</a></th>
                    <th><a href="{{ $sortUrl('sort_order') }}" class="text-decoration-none text-dark">Sort{{ $sortArrow('sort_order') }}</a></th>
                </tr>
            </thead>
            <tbody>
                @php
                    $formatPercent = function ($value) {
                        if ($value === null || $value === '') {
                            return '-';
                        }
                        $pct = ((float) $value >= 1.0) ? (float) $value : ((float) $value * 100);
                        $formatted = rtrim(rtrim(number_format($pct, 4, '.', ''), '0'), '.');
                        return $formatted . '%';
                    };
                @endphp
                @forelse($items as $item)
                    <tr>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="{{ route('pam.create', ['copy' => $item->id]) }}" class="btn btn-sm btn-outline-primary">Copy</a>
                                <a href="{{ route('pam.edit', $item) }}" class="btn btn-sm btn-warning">Edit</a>
                                <form action="{{ route('pam.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin hapus data RAC ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                        <td>{{ $item->produk }}</td>
                        <td>{{ $item->kantor_bayar }}</td>
                        <td>{{ $item->pendana }}</td>
                        <td>{{ $item->plafond_min }}</td>
                        <td>{{ $item->plafond_max }}</td>
                        <td>{{ $item->tenor_max }}</td>
                        <td>{{ $formatPercent($item->rate_percent) }}</td>
                        <td>{{ $formatPercent($item->provisi_percent) }}</td>
                        <td>{{ $item->usia_masuk_min }}</td>
                        <td>{{ $item->usia_max }}</td>
                        <td>{{ $formatPercent($item->admin_percent) }}</td>
                        <td>{{ $item->blokir_angsuran }}</td>
                        <td>{{ $item->simpanan_pokok }}</td>
                        <td>{{ $item->taspen }}</td>
                        <td>{{ $formatPercent($item->tata_laksana) }}</td>
                        <td>{{ $formatPercent($item->max_ext_fee) }}</td>
                        <td>{{ $formatPercent($item->admin_angsuran_percent) }}</td>
                        <td>{{ $formatPercent($item->dbr_percent) }}</td>
                        <td>{{ $item->asabri }}</td>
                        <td>{{ $item->materai }}</td>
                        <td>{{ $item->data_maintenance }}</td>
                        <td>{{ $item->usia_masuk_max }}</td>
                        <td>{{ $item->sort_order }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="24" class="text-center">Belum ada data RAC.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $items->withQueryString()->links('vendor.pagination.numeric-only') }}
    </div>
</div>
@endsection
