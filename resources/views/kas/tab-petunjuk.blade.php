<div class="card">
    <h3 style="margin:0">Petunjuk</h3>
    <p class="sub">Cara memakai menu Kas Warga, sama dengan alur di file Excel laporan keuangan RT.</p>
    <ol class="kbantu">
        @foreach ([
            ['Data Warga', 'Isi blok/nomor rumah, nama, dan nominal iuran. Data ini menjadi pilihan saat mencatat iuran.'],
            ['Input Iuran', 'Setiap pembayaran dicatat satu kali: pilih rumah, centang bulan yang dibayar, isi total dan metode. Untuk setoran gabungan (misalnya dari kolektor), pilih "Setoran gabungan" dan tulis uraiannya.'],
            ['Pelaporan Iuran', 'Menampilkan ✓ otomatis pada bulan yang sudah dibayar di Input Iuran. Ganti tahun lewat pilihan "Tahun laporan" di kanan atas.'],
            ['Pengeluaran', 'Catat biaya keamanan, sampah, listrik, kebersihan, kas sosial, acara, dan kebutuhan RT lainnya.'],
            ['Rekap', 'Dihitung otomatis: pemasukan (total bayar menurut tanggal bayar), pengeluaran, selisih, dan saldo kumulatif per bulan, termasuk sisa kas tahun sebelumnya.'],
        ] as [$t, $d])
            <li><b>{{ $t }}</b><span>{{ $d }}</span></li>
        @endforeach
    </ol>
    <div class="alr b">Satu bulan iuran hanya bisa dicatat sekali per rumah. Jika salah input, hapus pembayarannya di Input Iuran lalu catat ulang.</div>
</div>
