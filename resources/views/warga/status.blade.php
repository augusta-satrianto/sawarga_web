@extends('layouts.app')

@section('konten')
    @php $max = \App\Http\Controllers\SuratController::UPLOAD_MAX_FILE; @endphp
    <div class="wrap">
        <div class="hd"><div><h1>Riwayat Pengajuan Surat</h1><p>Lacak proses dan tindak lanjut pengajuan surat Anda.</p></div></div>
        <div class="card">
            <h3 style="margin:0">Semua pengajuan</h3>
            <p class="sub">{{ $surat->count() }} pengajuan ditemukan</p>
            <div class="tw"><table>
                <thead><tr><th>NO. PENGAJUAN</th><th>JENIS SURAT</th><th>TANGGAL</th><th>STATUS</th><th>CATATAN</th><th></th></tr></thead>
                <tbody>
                @forelse ($surat as $s)
                    <tr class="{{ $s->status === 'Perlu Perbaikan' ? 'hl' : '' }}">
                        <td class="mono">{{ $s->no_pengajuan }}</td>
                        <td>{{ $s->jenis }}</td>
                        <td>{{ tgl($s->created_at) }}</td>
                        <td><span class="tag {{ tag_warna($s->status) }}">{{ $s->status }}</span></td>
                        <td class="cat {{ $s->status === 'Ditolak' ? 'r' : 'w' }}">{{ $s->catatan ?: '—' }}</td>
                        <td>
                            @if ($s->status === 'Perlu Perbaikan')
                                {{-- Pilih file lalu otomatis terkirim (lihat public/js/ui.js). --}}
                                <form method="POST" action="{{ route('surat.perbaikan', $s) }}" enctype="multipart/form-data">
                                    @csrf
                                    <label class="btn"><x-ikon n="up" />Perbaiki
                                        <input type="file" name="dokumen[]" hidden multiple accept=".pdf,.jpg,.jpeg,.png" data-max="{{ $max }}" data-auto-kirim>
                                    </label>
                                </form>
                            @elseif ($s->status === 'Siap Diunduh')
                                <a class="lk2" href="{{ route('surat.show', $s) }}"><x-ikon n="eye" />Preview</a>
                            @elseif ($s->status === 'Ditolak')
                                <a class="lk2" href="{{ route('surat.show', $s) }}"><x-ikon n="eye" />Lihat Alasan</a>
                            @else
                                <a class="lk2" href="{{ route('surat.show', $s) }}"><x-ikon n="eye" />Detail</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada pengajuan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card" style="margin-top:22px">
            <h3 style="margin:0 0 18px">Tahapan status surat</h3>
            <div class="tw"><div class="stp" style="min-width:640px">
                @foreach (['Menunggu Verifikasi', 'Perlu Perbaikan', 'Diproses', 'Siap Diunduh'] as $i => $t)
                    @if ($i)<u></u>@endif<i class="{{ $i === 3 ? 'off' : '' }}">{{ $i + 1 }}</i><span>{{ $t }}</span>
                @endforeach
            </div></div>
        </div>
    </div>
@endsection
