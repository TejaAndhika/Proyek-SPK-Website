/*
 * Perilaku tampilan dan penggambar chart.
 * Berkas ini tidak menyimpan data dan tidak menghitung metode apa pun.
 * Backend cukup memanggil fungsi UI.* dengan data yang sudah jadi.
 */
const UI = (() => {
  const METODE = ['SAW', 'WP', 'TOPSIS', 'AHP-TOPSIS'];
  const WARNA = ['#8da3e0', '#62a8b3', '#6678b8', '#7f8fbd', '#4c8f9a'];
  const cari = (el) => (typeof el === 'string' ? document.querySelector(el) : el);

  function buat(tag, atribut = {}, ...anak) {
    const el = tag === 'svg' || tag === 'path'
      ? document.createElementNS('http://www.w3.org/2000/svg', tag)
      : document.createElement(tag);
    for (const [k, v] of Object.entries(atribut)) {
      if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (v !== undefined && v !== null) el.setAttribute(k, v);
    }
    el.append(...anak);
    return el;
  }

  const kosong = (teks) => buat('div', { class: 'chart-kosong' }, buat('span', {}, teks));

  /* Isi elemen [data-isi="..."] di dalam sebuah wadah. */
  function isi(wadah, nilai) {
    const el = cari(wadah);
    for (const [kunci, teks] of Object.entries(nilai)) {
      el.querySelectorAll(`[data-isi="${kunci}"]`).forEach((x) => { x.textContent = teks; });
    }
    return el;
  }

  /* Salin <template> untuk setiap item. Kalau daftar kosong, tampilan kosong dibiarkan. */
  function daftar(wadah, idTemplate, item, sesudah) {
    if (!item.length) return;
    const template = document.getElementById(idTemplate);
    cari(wadah).replaceChildren(...item.map((nilai) => {
      const el = template.content.firstElementChild.cloneNode(true);
      isi(el, nilai);
      if (sesudah) sesudah(el, nilai);
      return el;
    }));
  }

  /* kolom: teks[]   baris: { nama, sel: teks[], dipilih? }[] */
  function tabel(el, { kolom, baris }) {
    const t = cari(el);
    t.tHead.replaceChildren(buat('tr', {}, ...['', ...kolom].map((k) => buat('th', { scope: 'col' }, k))));
    t.tBodies[0].replaceChildren(...baris.map((b) => buat('tr', { 'aria-selected': b.dipilih ? 'true' : null },
      buat('th', { scope: 'row' }, b.nama), ...b.sel.map((s) => buat('td', {}, String(s))))));
  }

  /* Matriks AHP. nilai(i, j) mengembalikan teks sel di bawah diagonal,
     dan nilai pilihan ("9" sampai "1/9") untuk sel di atasnya. */
  function matriksAhp(el, kriteria, nilai, saatUbah) {
    const pilihan = [9, 8, 7, 6, 5, 4, 3, 2, 1].map(String).concat([2, 3, 4, 5, 6, 7, 8, 9].map((n) => `1/${n}`));
    const t = cari(el);
    t.tHead.replaceChildren(buat('tr', {}, ...['', ...kriteria].map((k) => buat('th', { scope: 'col' }, k))));
    t.tBodies[0].replaceChildren(...kriteria.map((nama, i) => buat('tr', {}, buat('th', { scope: 'row' }, nama),
      ...kriteria.map((lawan, j) => {
        if (j <= i) return buat('td', {}, i === j ? '1' : String(nilai(i, j)));
        const pilih = buat('select', { class: 'sel-perbandingan', 'aria-label': `${nama} dibanding ${lawan}`, onchange: () => saatUbah(i, j, pilih.value) },
          ...pilihan.map((p) => buat('option', { value: p }, p)));
        pilih.value = String(nilai(i, j));
        return buat('td', {}, pilih);
      }))));
  }

  /* ---------- Chart garis peringkat ----------
     item: { id, nama, peringkat: number[] }[]   satu angka per metode */
  function chartGaris(el, { item, dipilih, saatPilih, legenda, tinggiBaris }) {
    const wadah = cari(el);
    const terdalam = item.length ? Math.max(4, ...item.flatMap((x) => x.peringkat)) : 5;
    const L = 600, T = 240;
    const X = (m) => (m / (METODE.length - 1)) * L;
    const Y = (r) => (tinggiBaris ? ((r - 0.5) / terdalam) * T : 14 + ((r - 1) / (terdalam - 1)) * (T - 28));
    const lengkung = (r) => r.map((n, m) => {
      if (!m) return `M${X(0)},${Y(n)}`;
      const tengah = (X(m - 1) + X(m)) / 2;
      return `C${tengah},${Y(r[m - 1])} ${tengah},${Y(n)} ${X(m)},${Y(n)}`;
    }).join(' ');
    const titik = (r) => r.map((n, m) => `M${X(m)},${Y(n)}h0`).join(' ');
    const langkah = Math.ceil((terdalam - 1) / 6);
    const tik = Array.from({ length: terdalam }, (_, i) => i + 1).filter((r) => tinggiBaris || (r - 1) % langkah === 0);

    if (tinggiBaris) wadah.style.height = `${terdalam * tinggiBaris + 32}px`;

    const svg = buat('svg', { viewBox: `0 0 ${L} ${T}`, preserveAspectRatio: 'none', role: 'img', 'aria-label': 'Peringkat usulan di empat metode' });
    svg.append(buat('path', { class: 'kisi', d: tik.map((r) => `M0,${Y(r)}H${L}`).join(' ') + METODE.map((_, m) => `M${X(m)},0V${T}`).join(' ') }));

    const urut = [...item].sort((a, b) => (a.id === dipilih) - (b.id === dipilih));
    urut.forEach((x) => {
      const aktif = x.id === dipilih;
      const warna = tinggiBaris ? '#46557f' : WARNA[item.indexOf(x) % WARNA.length];
      const kelas = aktif ? ' dipilih' : '';
      if (aktif) {
        svg.append(buat('path', { d: `${lengkung(x.peringkat)} L${L},${T} L0,${T} Z`, style: 'fill:rgba(108,132,204,.16)' }));
        svg.append(buat('path', { d: lengkung(x.peringkat), stroke: '#a9bbf0', 'stroke-width': 11, opacity: 0.16 }));
      }
      svg.append(buat('path', { class: `garis${kelas}`, d: lengkung(x.peringkat), stroke: warna }));
      svg.append(buat('path', { class: `titik${kelas}`, d: titik(x.peringkat), stroke: warna }));
    });
    urut.forEach((x) => svg.append(buat('path', { class: 'sorot', d: lengkung(x.peringkat), onclick: () => saatPilih?.(x.id) })));

    const gambar = buat('div', { class: 'bidang-gambar' }, svg);
    if (!tinggiBaris && item.length) tik.forEach((r) => gambar.append(buat('span', { class: 'sumbu-y', style: `top:${(Y(r) / T) * 100}%` }, String(r))));
    if (!item.length) gambar.append(kosong('Belum ada data'));
    wadah.replaceChildren(gambar, ...METODE.map((n, m) => buat('span', { class: 'sumbu-x', style: `left:${(m / (METODE.length - 1)) * 100}%` }, n)));

    if (legenda) {
      cari(legenda).replaceChildren(...item.map((x, i) => buat('button', { type: 'button', 'aria-pressed': String(x.id === dipilih), style: `--warna:${WARNA[i % WARNA.length]}`, onclick: () => saatPilih?.(x.id) }, buat('i'), x.nama)));
    }
  }

  /* ---------- Chart batang ----------
     item: { id, nama, nilai: number }[]   format(nilai) mengatur teks label */
  function chartBatang(el, { item, dipilih, saatPilih, format = String }) {
    const wadah = cari(el);
    const gambar = buat('div', { class: 'bidang-gambar' });
    const maks = Math.max(0, ...item.map((x) => x.nilai));
    let atas = 4, jarak = 1;
    if (maks > 0) {
      const k = 10 ** Math.floor(Math.log10(maks / 4));
      jarak = [1, 2, 5, 10].map((x) => x * k).find((x) => maks / x <= 5.0001);
      atas = jarak * Math.ceil(maks / jarak - 1e-9);
    }
    for (let i = 0; i <= Math.round(atas / jarak); i++) {
      const garis = buat('div', { class: 'garis-datar', style: `top:${100 - ((i * jarak) / atas) * 100}%` });
      if (maks > 0) garis.append(buat('span', { class: 'sumbu-y' }, format(i * jarak)));
      gambar.append(garis);
    }
    wadah.style.setProperty('--lebar-min', item.length > 8 ? `${item.length * 70}px` : '0');
    if (item.length) {
      gambar.append(buat('div', { class: 'batang-baris' }, ...item.map((x) => buat('button', { type: 'button', class: 'batang', 'aria-pressed': String(x.id === dipilih), 'aria-label': `${x.nama}, ${format(x.nilai)}`, onclick: () => saatPilih?.(x.id) },
        buat('b', {}, format(x.nilai)), buat('div', { style: `height:${(x.nilai / atas) * 100}%` }), buat('span', {}, x.nama)))));
    } else gambar.append(kosong('Belum ada data'));
    wadah.replaceChildren(gambar);
  }

  /* ---------- Perilaku bawaan halaman ---------- */
  document.addEventListener('click', (e) => {
    const pilihan = e.target.closest('[data-grup] button');
    if (pilihan) {
      const grup = pilihan.closest('[data-grup]');
      grup.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === pilihan)));
      document.querySelectorAll(`[data-tahap-dari="${grup.dataset.grup}"]`).forEach((p) => { p.hidden = p.dataset.tahap !== pilihan.value; });
      grup.dispatchEvent(new CustomEvent('ui:pilih', { bubbles: true, detail: { grup: grup.dataset.grup, nilai: pilihan.value } }));
    }
    const buka = e.target.closest('[data-buka]');
    if (buka) { const f = cari(buka.dataset.buka); f.hidden = false; f.querySelector('input')?.focus(); }
    const tutup = e.target.closest('[data-tutup]');
    if (tutup) cari(tutup.dataset.tutup).hidden = true;

    // Konfirmasi hapus di baris tabel
    const tanya = e.target.closest('[data-tanya-hapus], [data-batal-hapus]');
    if (tanya) {
      const baris = tanya.closest('tr'), ditanya = tanya.hasAttribute('data-tanya-hapus');
      baris.classList.toggle('ditanya', ditanya);
      baris.querySelector('[data-aksi="biasa"]').hidden = ditanya;
      baris.querySelector('[data-aksi="hapus"]').hidden = !ditanya;
    }
  });

  // Semua chart tampil kosong sampai backend mengisinya
  document.querySelectorAll('.chart-garis').forEach((el) => chartGaris(el, { item: [] }));
  document.querySelectorAll('.chart-batang').forEach((el) => chartBatang(el, { item: [] }));

  return { METODE, isi, daftar, tabel, matriksAhp, chartGaris, chartBatang };
})();
