<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('judul') | SPK Kelurahan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Stack+Sans+Headline:wght@400;500;600&family=Stack+Sans+Text:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body>
  <div class="rangka">
    <aside class="sisi">
      <div class="nama-aplikasi">SPK Kelurahan</div>
      <nav class="menu" aria-label="Menu">
        <div class="menu-kelompok">
          <a href="{{ url('dashboard') }}" @if(request()->is('dashboard')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 8.5L9 3l6 5.5V15H3z"/></svg></span>Dashboard
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Data</div>
          <a href="{{ url('kriteria') }}" @if(request()->is('kriteria')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 5h12M3 9h12M3 13h7"/></svg></span>Data Kriteria
          </a>
          <a href="{{ url('alternatif') }}" @if(request()->is('alternatif')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 4h5v5H3zM10 4h5v5h-5zM3 11h5v4H3zM10 11h5v4h-5z"/></svg></span>Data Alternatif
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Bobot</div>
          <a href="{{ url('ahp') }}" @if(request()->is('ahp')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 3v12M4 15h10M3 6h12M3 6l-1 4h4zM15 6l-3 4h5z"/></svg></span>Pembobotan AHP
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Perhitungan</div>
          <a href="{{ url('perhitungan/saw') }}" @if(request()->is('perhitungan/saw')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 4v10M4 9h10"/></svg></span>SAW
          </a>
          <a href="{{ url('perhitungan/wp') }}" @if(request()->is('perhitungan/wp')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M5 5l8 8M13 5l-8 8"/></svg></span>WP
          </a>
          <a href="{{ url('perhitungan/topsis') }}" @if(request()->is('perhitungan/topsis')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 9m-6 0a6 6 0 1 0 12 0a6 6 0 1 0-12 0M9 9m-2 0a2 2 0 1 0 4 0a2 2 0 1 0-4 0"/></svg></span>TOPSIS
          </a>
          <a href="{{ url('perhitungan/ahp-topsis') }}" @if(request()->is('perhitungan/ahp-topsis')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 2.5l6 3.5v6l-6 3.5L3 12V6zM9 9l6-3M9 9v6.5M9 9L3 6"/></svg></span>AHP-TOPSIS
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Hasil</div>
          <a href="{{ url('perbandingan') }}" @if(request()->is('perbandingan')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M4 15V9M9 15V4M14 15v-8"/></svg></span>Perbandingan Hasil
          </a>
          <a href="{{ url('kesimpulan') }}" @if(request()->is('kesimpulan')) aria-current="page" @endif>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M4 9.5l3.5 3.5L14 5.5"/></svg></span>Kesimpulan
          </a>
        </div>
      </nav>
    </aside>

    <main class="utama">
      @if (session('sukses')) <p class="status" role="status">{{ session('sukses') }}</p> @endif
      @if (session('gagal')) <p class="status peringatan" role="alert">{{ session('gagal') }}</p> @endif
      @yield('isi')
    </main>
  </div>

  <script src="{{ asset('assets/js/ui.js') }}"></script>
  @stack('skrip')
</body>
</html>