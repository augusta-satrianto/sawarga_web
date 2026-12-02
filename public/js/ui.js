// Interaksi kecil untuk halaman Blade. Semua halaman tetap berfungsi tanpa file ini;
// file ini hanya menambah kenyamanan (tema, menu HP, konfirmasi hapus, dll.).
(() => {
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  // Tema gelap/terang (disimpan di browser).
  const tg = document.getElementById('tg');
  if (tg)
    tg.onclick = () => {
      const r = document.documentElement,
        gelap =
          r.dataset.theme === 'dark' ||
          (!r.dataset.theme && matchMedia('(prefers-color-scheme: dark)').matches);
      r.dataset.theme = gelap ? 'light' : 'dark';
      try {
        localStorage.setItem('tema', r.dataset.theme);
      } catch (e) {}
    };

  // Menu samping di layar kecil.
  const mt = document.getElementById('mt');
  if (mt) mt.onclick = () => document.getElementById('sd').classList.toggle('open');

  // Notifikasi (flash) hilang sendiri.
  $$('.toast').forEach((t) => setTimeout(() => t.remove(), 3500));

  // Konfirmasi sebelum menghapus: <form data-konfirmasi="...">.
  $$('form[data-konfirmasi]').forEach(
    (f) => (f.onsubmit = (e) => confirm(f.dataset.konfirmasi) || e.preventDefault()),
  );

  // Cegah tombol ditekan dua kali saat form sedang dikirim.
  $$('form').forEach((f) =>
    f.addEventListener('submit', (e) => {
      if (e.defaultPrevented || f.method.toLowerCase() === 'get') return;
      setTimeout(() =>
        $$('button', f).forEach((b) => {
          b.disabled = true;
          if (b.dataset.sibuk) b.textContent = b.dataset.sibuk;
        }),
      );
    }),
  );

  // Kirim form otomatis saat pilihan diubah (filter, tahun) atau file dipilih (unggah ulang dokumen).
  $$('[data-auto-kirim]').forEach((el) =>
    el.addEventListener('change', () => {
      if (el.type === 'file' && !cekFile(el)) return;
      el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
    }),
  );

  // Pencarian langsung di tabel: <input data-cari> menyaring baris <tr data-s="...">.
  $$('[data-cari]').forEach(
    (inp) =>
      (inp.oninput = () => {
        const q = inp.value.trim().toLowerCase();
        $$('tr[data-s]').forEach((tr) => (tr.hidden = !!q && !tr.dataset.s.includes(q)));
      }),
  );
  // Enter di kotak pencarian langsung tidak perlu memuat ulang halaman.
  $$('[data-cari]').forEach((inp) => inp.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault()));

  // Pilihan file: tampilkan nama file, batasi jumlah (data-max) dan ukuran (5 MB).
  const ukuran = (b) =>
    b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
  function cekFile(inp) {
    const fs = [...inp.files],
      max = +inp.dataset.max || 1,
      ok = inp.accept.split(',').map((x) => x.trim().toLowerCase());
    if (fs.length > max) {
      alert(`Maksimal ${max} file.`);
      inp.value = '';
      return false;
    }
    if (fs.some((f) => !ok.some((x) => f.name.toLowerCase().endsWith(x)) || f.size > 5 * 1048576)) {
      alert('File harus sesuai format yang diminta dan maksimal 5 MB per file.');
      inp.value = '';
      return false;
    }
    return true;
  }
  $$('input[type=file]:not([data-auto-kirim])').forEach((inp) => {
    const box = inp.closest('.drop'),
      info = box?.querySelector('[data-file-info]'),
      awal = info?.textContent,
      list = document.querySelector(`[data-file-list="${inp.id}"]`);
    inp.addEventListener('change', () => {
      const valid = inp.files.length && cekFile(inp),
        fs = valid ? [...inp.files] : [];
      if (info) info.textContent = fs.length ? (fs.length === 1 ? `${fs[0].name} • ${ukuran(fs[0].size)}` : `${fs.length} file dipilih`) : awal;
      if (list)
        list.innerHTML = fs
          .map((f) => `<li><span><b></b><small>${ukuran(f.size)}</small></span></li>`)
          .join('');
      if (list) $$('b', list).forEach((b, i) => (b.textContent = fs[i].name));
    });
  });

  // Form Catat Iuran: jenis per rumah/gabungan, tandai bulan lunas, total otomatis.
  const fi = document.querySelector('[data-form-iuran]');
  if (fi) {
    const jenis = fi.querySelector('[data-jenis]'),
      rumah = fi.querySelector('[data-rumah]'),
      total = fi.querySelector('[data-total]'),
      perBulan = fi.querySelector('[data-per-bulan]'),
      tahunLaporan = fi.querySelector('input[name=tahun_awal]').value;
    let manual = !!total.value;
    const rp = (n) => 'Rp ' + n.toLocaleString('id-ID');
    const hitung = () => {
      if (manual || jenis.value === 'gabungan') return;
      const o = rumah.selectedOptions[0],
        n = $$('.chip input:checked:not(:disabled)', fi).length;
      total.value = o && o.value && n ? +o.dataset.nominal * n : '';
    };
    const tandai = () => {
      const o = rumah.selectedOptions[0],
        lunas = (o?.dataset.lunas || '').split(',').filter(Boolean);
      perBulan.textContent = o && o.value ? `(${rp(+o.dataset.nominal)} / bulan)` : '';
      $$('.chip', fi).forEach((c) => {
        const sudah = c.dataset.th === tahunLaporan && lunas.includes(c.dataset.bl),
          cb = c.querySelector('input');
        c.classList.toggle('dis', sudah);
        c.title = sudah ? 'Sudah lunas' : '';
        cb.disabled = sudah;
        if (sudah) cb.checked = false;
      });
      hitung();
    };
    jenis.onchange = () => {
      const g = jenis.value === 'gabungan';
      fi.querySelector('[data-bagian=rumah]').hidden = g;
      fi.querySelector('[data-bagian=gabungan]').hidden = !g;
      hitung();
    };
    rumah.onchange = () => {
      manual = false;
      tandai();
    };
    fi.addEventListener('change', (e) => e.target.matches('.chip input') && hitung());
    total.oninput = () => (manual = !!total.value);
    tandai();
  }
})();
