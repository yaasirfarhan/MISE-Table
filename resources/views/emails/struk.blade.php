<!DOCTYPE html>
<html lang="id">
<body style="margin:0;background:#f0efeb;font-family:Arial,Helvetica,sans-serif;color:#040c1e">
  <div style="max-width:480px;margin:0 auto;padding:24px 16px">
    <h2 style="margin:0 0 4px;font-size:22px">Terima kasih, {{ $s['pemesan'] }}!</h2>
    <p style="margin:0 0 18px;color:#545e76">Pembayaran Anda sudah kami terima. Ini struk pesanan Anda.</p>

    <div style="background:#fff;border-radius:16px;padding:20px;font-family:'Courier New',monospace;font-size:13px;line-height:1.6">
      <div style="text-align:center"><b style="font-size:16px;letter-spacing:2px">MISE TABLE</b><br>{{ $s['kantin'] }}</div>
      <hr style="border:0;border-top:1px dashed #999;margin:12px 0">
      No: {{ $s['nomor'] }}<br>Antrean: #{{ $s['antrean'] }}<br>Waktu: {{ $s['waktu'] }}
      @foreach ($s['bagian'] as $b)
        <hr style="border:0;border-top:1px dashed #999;margin:12px 0">
        <b>{{ $b['lapak'] }}</b><br>
        @foreach ($b['item'] as $i)
          {{ $i['nama'] }}<br>&nbsp;&nbsp;{{ $i['jumlah'] }} x {{ number_format($i['harga'], 0, ',', '.') }} = {{ number_format($i['subtotal'], 0, ',', '.') }}<br>
        @endforeach
        Kode ambil: <b style="letter-spacing:2px">{{ $b['kode'] }}</b>
      @endforeach
      <hr style="border:0;border-top:1px dashed #999;margin:12px 0">
      <b>TOTAL: Rp {{ number_format($s['total'], 0, ',', '.') }}</b><br>
      Metode: {{ $s['metode'] }}
      @if ($s['tunai'])
        <br>Dibayar: {{ number_format($s['tunai']['diterima'], 0, ',', '.') }}<br>Kembalian: {{ number_format($s['tunai']['kembalian'], 0, ',', '.') }}
      @endif
    </div>

    <p style="text-align:center;margin:22px 0 8px">
      <a href="{{ $urlStatus }}" style="display:inline-block;background:#040c1e;color:#fff;text-decoration:none;padding:14px 26px;border-radius:99px;font-weight:bold">Lihat status &amp; kode ambil</a>
    </p>
    <p style="text-align:center;color:#545e76;font-size:13px">Setelah pesanan selesai, beri rating menu dari halaman status:<br><a href="{{ $urlStatus }}#rating" style="color:#e95d29">{{ $urlStatus }}#rating</a></p>
  </div>
</body>
</html>
