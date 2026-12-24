@extends('layouts.app')
@section('judul', 'Perhitungan TOPSIS')

@section('isi')
<header class="kepala"><div><h1>Perhitungan TOPSIS</h1><p>Mencari usulan terdekat ke solusi ideal, dengan bobot sama rata.</p></div></header>

@if ($galat)
<p class="status peringatan" role="alert">{{ $galat }}</p>
@else
<div class="tab" role="group" aria-label="Tahap perhitungan" data-grup="tahap">
  <button type="button" value="1" aria-pressed="true">1. Normalisasi</button>
  <button type="button" value="2" aria-pressed="false">2. Terbobot</button>
  <button type="button" value="3" aria-pressed="false">3. Solusi ideal</button>
  <button type="button" value="4" aria-pressed="false">4. Jarak dan peringkat</button>
</div>

<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="1">
  <div class="panel-judul rapat"><h2>Normalisasi</h2><span>Nilai ÷ akar jumlah kuadrat kolomnya.</span></div>
  <table id="tabel-tahap-1"><thead></thead><tbody></tbody></table>
</section>
<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="2" hidden>
  <div class="panel-judul rapat"><h2>Terbobot</h2><span>Normalisasi × bobot sama rata.</span></div>
  <table id="tabel-tahap-2"><thead></thead><tbody></tbody></table>
</section>
<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="3" hidden>
  <div class="panel-judul rapat"><h2>Solusi ideal</h2><span>Nilai terbaik dan terburuk tiap kriteria.</span></div>
  <table id="tabel-tahap-3"><thead></thead><tbody></tbody></table>
</section>
<section class="panel" data-tahap-dari="tahap" data-tahap="4" hidden>
  <h2>Skor TOPSIS tiap usulan</h2>
  <div class="gulir"><div class="chart chart-batang" id="chart-skor"></div></div>
</section>
<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="4" hidden>
  <div class="panel-judul rapat"><h2>Jarak dan peringkat</h2><span>Skor = D− ÷ (D+ + D−).</span></div>
  <table id="tabel-tahap-4"><thead></thead><tbody></tbody></table>
</section>
@endif
@endsection

@if (! $galat)
@push('skrip')
<script>
  const nama = @json($nama);
  const kode = @json($kode);
  const h = @json($h);
  const k = Object.keys(kode);
  const a = Object.keys(nama);
  const angka = (v) => Number(v).toFixed(4);
  const isiTabel = (n, kolom, baris) => UI.tabel(`#tabel-tahap-${n}`, { kolom, baris });
  const perKriteria = (n, data) => isiTabel(n, Object.values(kode),
    a.map((i) => ({ nama: nama[i], sel: k.map((j) => angka(data[i][j])) })));
  perKriteria(1, h.normalisasi);
  perKriteria(2, h.terbobot);
  isiTabel(3, Object.values(kode), [['A+', h.positif], ['A−', h.negatif]]
    .map(([n, s]) => ({ nama: n, sel: k.map((j) => angka(s[j])) })));
  isiTabel(4, ['D+', 'D−', 'Skor', 'Peringkat'], [...a].sort((p, q) => h.peringkat[p] - h.peringkat[q])
    .map((i) => ({ nama: nama[i], sel: [angka(h.dPlus[i]), angka(h.dMin[i]), angka(h.skor[i]), h.peringkat[i]] })));
  UI.chartBatang('#chart-skor', {
    item: a.map((i) => ({ id: i, nama: nama[i], nilai: h.skor[i] })),
    format: (v) => v.toFixed(3),
  });
</script>
@endpush
@endif