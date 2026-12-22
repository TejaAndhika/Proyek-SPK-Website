# UI SPK Prioritas Pembangunan Infrastruktur Kelurahan

Tampilan untuk 10 menu, dalam HTML, CSS, dan JavaScript biasa. Buka `index.html` di browser untuk melihatnya.

Halaman ini sengaja belum berisi data dan belum menghitung apa pun. Semua tabel dan chart menampilkan keadaan kosong sampai diisi backend. Tempat peta di Dashboard juga masih kosong dan akan menyusul.

## Isi folder

| Berkas | Menu |
| --- | --- |
| `index.html` | Dashboard |
| `kriteria.html` | Data Kriteria |
| `alternatif.html` | Data Alternatif |
| `ahp.html` | Pembobotan AHP |
| `saw.html`, `wp.html`, `topsis.html`, `ahp-topsis.html` | Perhitungan |
| `perbandingan.html` | Perbandingan Hasil |
| `kesimpulan.html` | Kesimpulan |
| `assets/css/style.css` | Semua gaya. Warna dan font diatur di bagian `:root` |
| `assets/js/ui.js` | Perilaku tampilan dan chart |

## Menyambungkan ke backend

Bagian yang perlu diisi ditandai `id` atau `data-isi`. Contoh desain untuk baris tabel dan kartu ada di dalam `<template>` di bawah tiap halaman. Kalau memakai Blade, isi `<template>` itu bisa langsung dipindah ke dalam `@foreach`.

Fungsi yang tersedia di `ui.js`:

| Fungsi | Gunanya |
| --- | --- |
| `UI.isi(wadah, { kunci: teks })` | Mengisi elemen `data-isi` |
| `UI.daftar(wadah, idTemplate, item)` | Membuat baris atau kartu dari `<template>` |
| `UI.tabel(tabel, { kolom, baris })` | Tabel perhitungan. `baris` berisi `{ nama, sel, dipilih }` |
| `UI.matriksAhp(tabel, kriteria, nilai, saatUbah)` | Matriks perbandingan dengan pilihan 9 sampai 1/9 |
| `UI.chartGaris(el, { item, dipilih, saatPilih, legenda, tinggiBaris })` | Chart garis. `item` berisi `{ id, nama, peringkat }`, dengan satu peringkat per metode |
| `UI.chartBatang(el, { item, dipilih, saatPilih, format })` | Chart batang. `item` berisi `{ id, nama, nilai }` |

Garis dan batang bisa diklik. Yang dipilih menjadi putih kalau chart digambar ulang dengan `dipilih` yang baru:

```js
function gambar(dipilih) {
  UI.chartBatang('#chart-bobot', { item: bobot, dipilih, saatPilih: gambar });
}
```

Di `perbandingan.html`, pakai `tinggiBaris: 36` supaya garisnya sejajar dengan daftar nama di kiri dan kanan.

Tombol metode, saringan jenis, dan tahap perhitungan mengirim event `ui:pilih` dengan `detail.grup` dan `detail.nilai`. Tombol hapus dan ubah di tabel ditandai `data-hapus` dan `data-ubah`.
