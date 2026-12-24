@extends('layouts.app')
@section('judul', 'Perhitungan WP')

@section('isi')
<header class="kepala"><div><h1>Perhitungan WP</h1><p>Mengalikan nilai yang dipangkatkan dengan bobot AHP.</p></div></header>

@if ($galat)
<p class="status peringatan" role="alert">{{ $galat }}</p>
@else
<div class="tab" role="group" aria-label="Tahap perhitungan" data-grup="tahap">
  <button type="button" value="1" aria-pressed="true">1. Pangkat bobot</button>
  <button type="button" value="2" aria-pressed="false">2. Nilai dipangkatkan</button>
  <button type="button" value="3" aria-pressed="false">3. Vektor S dan V</button>
</div>

<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="1">
  <div class="panel-judul rapat"><h2>Pangkat bobot</h2><span>Positif untuk benefit, negatif untuk cost.</span></div>
  <table id="tabel-tahap-1"><thead></thead><tbody></tbody></table>
</section>
<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="2" hidden>
  <div class="panel-judul rapat"><h2>Nilai dipangkatkan</h2><span>Nilai pangkat bobot kriterianya.</span></div>
  <table id="tabel-tahap-2"><thead></thead><tbody></tbody></table>
</section>
<section class="panel" data-tahap-dari="tahap" data-tahap="3" hidden>
  <h2>Skor WP tiap usulan</h2>
  <div class="gulir"><div class="chart chart-batang" id="chart-skor"></div></div>
</section>
<section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="3" hidden>
  <div class="panel-judul rapat"><h2>Vektor S dan V</h2><span>V = S ÷ jumlah semua S.</span></div>
  <table id="tabel-tahap-3"><thead></thead><tbody></tbody></table>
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
  isiTabel(1, Object.values(kode), [{ nama: 'Pangkat', sel: k.map((j) => angka(h.pangkat[j])) }]);
  perKriteria(2, h.terpangkat);
  isiTabel(3, ['S', 'V', 'Peringkat'], [...a].sort((p, q) => h.peringkat[p] - h.peringkat[q])
    .map((i) => ({ nama: nama[i], sel: [angka(h.s[i]), angka(h.skor[i]), h.peringkat[i]] })));
  UI.chartBatang('#chart-skor', {
    item: a.map((i) => ({ id: i, nama: nama[i], nilai: h.skor[i] })),
    format: (v) => v.toFixed(3),
  });
</script>
@endpush
@endif