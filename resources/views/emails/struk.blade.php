{{-- [Tugas 5] Template email struk. Gaya ditulis inline karena banyak aplikasi email
     (Gmail, Outlook) membuang <style> dan tidak menampilkan SVG. --}}
@php $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.'); @endphp
<!DOCTYPE html>
<html lang="id">
<body style="margin:0;background:#F4F3F0;font-family:Arial,Helvetica,sans-serif;color:#040C1E;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F3F0;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:16px;padding:24px;">
    <tr><td style="text-align:center;">
        <div style="font-size:20px;font-weight:bold;letter-spacing:2px;">MISE TABLE</div>
        <div style="font-size:13px;color:#545E76;margin-top:4px;">{{ $s['kantin'] }}@if ($s['lokasi']) · {{ $s['lokasi'] }}@endif</div>
        <div style="margin-top:16px;font-size:13px;color:#545E76;">Terima kasih{{ $s['pemesan'] ? ', ' . $s['pemesan'] : '' }}! Pembayaranmu sudah kami terima.</div>
    </td></tr>

    <tr><td style="padding-top:16px;">
        <table role="presentation" width="100%" style="font-size:13px;border-top:1px dashed #C6C6CD;border-bottom:1px dashed #C6C6CD;padding:8px 0;">
            <tr><td style="color:#545E76;">No. struk</td><td align="right" style="font-weight:bold;">{{ $s['nomor_struk'] }}</td></tr>
            <tr><td style="color:#545E76;">No. transaksi</td><td align="right">{{ $s['nomor_transaksi'] }}</td></tr>
            @if ($s['antrean'])
                <tr><td style="color:#545E76;">Antrean</td><td align="right" style="font-weight:bold;">#{{ $s['antrean'] }}</td></tr>
            @endif
            <tr><td style="color:#545E76;">Waktu</td><td align="right">{{ $s['waktu']?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td></tr>
        </table>
    </td></tr>

    @foreach ($s['bagian'] as $b)
        <tr><td style="padding-top:14px;">
            <div style="font-size:13px;font-weight:bold;">{{ $b['lapak'] }}</div>
            <table role="presentation" width="100%" style="font-size:13px;margin-top:6px;">
                @foreach ($b['item'] as $i)
                    <tr>
                        <td>{{ $i['jumlah'] }} × {{ $i['nama'] }}@if ($i['pemilik']) <span style="color:#8189A1;">({{ $i['pemilik'] }})</span>@endif</td>
                        <td align="right">{{ $rp($i['subtotal']) }}</td>
                    </tr>
                @endforeach
            </table>
            <div style="margin-top:8px;background:#FAF9F6;border-radius:10px;padding:10px;text-align:center;font-size:12px;color:#545E76;">
                Kode ambil: <b style="font-family:'Courier New',monospace;font-size:18px;letter-spacing:4px;color:#040C1E;">{{ $b['kode_ambil'] }}</b>
            </div>
        </td></tr>
    @endforeach

    <tr><td style="padding-top:14px;">
        <table role="presentation" width="100%" style="font-size:14px;border-top:1px dashed #C6C6CD;padding-top:8px;">
            <tr><td style="font-weight:bold;">TOTAL</td><td align="right" style="font-weight:bold;">{{ $rp($s['total']) }}</td></tr>
            <tr><td style="color:#545E76;font-size:13px;">Metode</td><td align="right" style="font-size:13px;">{{ $s['metode'] }}</td></tr>
            @if (! is_null($s['uang_diterima']))
                <tr><td style="color:#545E76;font-size:13px;">Dibayar</td><td align="right" style="font-size:13px;">{{ $rp($s['uang_diterima']) }}</td></tr>
                <tr><td style="color:#545E76;font-size:13px;">Kembalian</td><td align="right" style="font-size:13px;">{{ $rp($s['kembalian']) }}</td></tr>
            @endif
        </table>
    </td></tr>

    @if ($s['tautan_status'])
        <tr><td style="padding-top:20px;text-align:center;">
            <a href="{{ $s['tautan_status'] }}" style="display:inline-block;background:#040C1E;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 22px;border-radius:999px;">Lihat status &amp; QR ambil</a>
            @if ($s['tautan_rating'])
                <div style="margin-top:10px;font-size:12px;"><a href="{{ $s['tautan_rating'] }}" style="color:#E95D29;">Beri rating setelah pesanan selesai</a></div>
            @endif
        </td></tr>
    @endif

    <tr><td style="padding-top:20px;text-align:center;font-size:11px;color:#8189A1;">
        Tunjukkan kode ambil atau QR di halaman status saat pesanan siap. Kode hanya berlaku satu kali.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
