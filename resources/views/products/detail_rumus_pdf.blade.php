<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Detail Rumus Simulasi</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 4px 0; }
        h2 { font-size: 12px; margin: 18px 0 6px 0; }
        .muted { color: #555; font-size: 9px; }
        .meta { width: 100%; border-collapse: collapse; margin: 10px 0 4px 0; }
        .meta td { padding: 3px 0; vertical-align: top; }
        .meta .label { width: 130px; color: #444; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #999; padding: 5px 6px; vertical-align: top; }
        table.data th { background: #f2f2f2; text-align: left; }
        .text-end { text-align: right; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <h1>Detail Rumus Simulasi</h1>
    <div class="muted">Dicetak: {{ $generatedAt->format('d-m-Y H:i') }}</div>

    <table class="meta">
        <tr>
            <td class="label">ID Simulasi</td>
            <td>: {{ $sim->id ?? '-' }}</td>
            <td class="label">Nama Debitur</td>
            <td>: {{ $sim->nama_debitur ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Produk</td>
            <td>: {{ trim(($sim->bank_tujuan ?? '') . ' / ' . ($sim->produk ?? '') . ' / ' . ($sim->jenis_pensiun ?? ''), ' /') ?: '-' }}</td>
            <td class="label">Tanggal Simulasi</td>
            <td>: {{ optional($sim->tgl_permohonan ?? $sim->created_at)->format('d-m-Y') ?: '-' }}</td>
        </tr>
    </table>

    <h2>RAC yang Dipakai</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 35%;">Field</th>
                <th>Nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse($productStructDetail as $row)
                <tr>
                    <td>{{ $row['label'] ?? '-' }}</td>
                    <td>{{ $row['value'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="muted">RAC tidak ditemukan untuk kombinasi bank tujuan / produk / jenis pensiun pada simulasi ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>Detail Rumus</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 22%;">Komponen</th>
                <th style="width: 20%;" class="text-end">Nilai</th>
                <th>Rumus</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detailRumus as $row)
                @php
                    $nilai = $row['nilai'] ?? null;
                    $nilaiText = $row['nilai_text'] ?? null;
                    if (($nilaiText === null || $nilaiText === '') && is_numeric($nilai)) {
                        $nilaiText = 'Rp ' . number_format((float) $nilai, 0, ',', '.');
                    }
                @endphp
                <tr>
                    <td>{{ $row['komponen'] ?? '-' }}</td>
                    <td class="text-end nowrap">{{ $nilaiText !== null && $nilaiText !== '' ? $nilaiText : '-' }}</td>
                    <td>{{ $row['rumus'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="muted">Tidak ada rincian.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
