@extends('layouts.app')
@section('judul', 'Pembobotan AHP')

@section('isi')
<header class="kepala"><div>
  <h1>Pembobotan AHP</h1>
  <p>Nilai 1 berarti sama penting, 9 berarti baris jauh lebih penting daripada kolom, dan 1/9 sebaliknya.</p>
</div></header>

<form method="post" action="{{ route('ahp.simpan') }}" id="form-ahp">
  @csrf
  <input type="hidden" name="pasangan">
  <section class="panel panel-tabel">
    <div class="panel-judul"><h2>Matriks perbandingan</h2></div>
    <table id="matriks-perbandingan"><thead></thead><tbody></tbody></table>
  </section>
  <div class="kanan"><button class="tombol" type="submit">Simpan bobot</button></div>
</form>

@if ($ahp)
<div class="baris">
  <section class="panel panel-tabel lebar">
    <div class="panel-judul"><h2>Matriks ternormalisasi</h2></div>
    <table id="matriks-normalisasi"><thead></thead><tbody></tbody></table>
  </section>
  <section class="panel sempit">
    <div class="panel-judul"><h2>Bobot AHP</h2></div>
    <div class="chart chart-batang" id="chart-bobot"></div>
  </section>
</div>

<section class="panel form">
  <h2>Uji konsistensi</h2>
  <div class="dua-kolom">
    @foreach (['λ maks' => 'lambda', 'CI' => 'ci', 'RI' => 'ri', 'CR' => 'cr'] as $label => $kunci)
      <div><div class="label">{{ $label }}</div><div class="nilai-besar">{{ number_format($ahp[$kunci], 4) }}</div></div>
    @endforeach
  </div>
  <p class="status {{ $ahp['konsisten'] ? '' : 'peringatan' }}">{{ $ahp['konsisten'] ? 'Konsisten.' : 'Tidak konsisten (CR > 0,1).' }}</p>
</section>

@if ($ahp['konsisten'])
<form method="post" action="{{ route('hitung') }}" class="kanan">
  @csrf
  <button class="tombol" type="submit">Hitung semua metode</button>
</form>
@endif
@endif
@endsection

@push('skrip')
<script>
  const kriteria = @json($kriteria->pluck('nama'));
  const matriks = @json($matriks);
  const teks = (v) => v >= 1 ? String(Math.round(v)) : `1/${Math.round(1 / v)}`;
  const nilai = matriks.map((baris) => baris.map(teks));

  function gambar() {
    UI.matriksAhp('#matriks-perbandingan', kriteria, (i, j) => nilai[i][j], (i, j, v) => {
      nilai[i][j] = v;
      nilai[j][i] = v === '1' ? '1' : v.startsWith('1/') ? v.slice(2) : `1/${v}`;
      gambar();
    });
  }
  if (kriteria.length) gambar();

  document.querySelector('#form-ahp').addEventListener('submit', (e) => {
    const pasangan = [];
    nilai.forEach((baris, i) => baris.forEach((v, j) => { if (j > i) pasangan.push([i, j, v]); }));
    e.target.elements.pasangan.value = JSON.stringify(pasangan);
  });

  @if ($ahp)
  @php
    $normalisasi = array_map('array_values', array_values($ahp['normalisasi']));
    $bobot = array_values($ahp['bobot']);
  @endphp
  const normalisasi = @json($normalisasi);
  const bobot = @json($bobot);
  UI.tabel('#matriks-normalisasi', {
    kolom: [...kriteria, 'Bobot'],
    baris: kriteria.map((nama, i) => ({ nama, sel: [...normalisasi[i], bobot[i]].map((v) => v.toFixed(4)) })),
  });
  UI.chartBatang('#chart-bobot', {
    item: kriteria.map((nama, i) => ({ id: i, nama, nilai: bobot[i] })),
    format: (v) => v.toFixed(3),
  });
  @endif
</script>
@endpush