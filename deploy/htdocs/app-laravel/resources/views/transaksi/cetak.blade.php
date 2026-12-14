<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk - {{ $transaksi->no_transaksi }}</title>
    <style>
        body { font-family: 'Courier New', monospace; width: 300px; margin: 0 auto; padding: 20px; }
        .text-center { text-align: center; }
        .border-bottom { border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .d-flex { display: flex; justify-content: space-between; }
        .fw-bold { font-weight: bold; }
        @media print { body { width: auto; } }
    </style>
</head>
<body>
    <div class="text-center border-bottom">
        <h4>SMART KOPERASI</h4>
        <small>Koperasi Kampus</small>
    </div>
    
    <div class="border-bottom">
        <div class="d-flex"><span>No. Transaksi:</span><span class="fw-bold">{{ $transaksi->no_transaksi }}</span></div>
        <div class="d-flex"><span>Tanggal:</span><span>{{ \Carbon\Carbon::parse($transaksi->tanggal)->format('d/m/Y H:i') }}</span></div>
    </div>
    
    <table style="width: 100%; margin: 10px 0;">
        @foreach($transaksi->detailTransaksi as $dt)
        <tr>
            <td colspan="2">{{ $dt->barang->nama_barang }}</td>
        </tr>
        <tr>
            <td>{{ $dt->jumlah }} × {{ number_format($dt->harga_jual) }}</td>
            <td style="text-align: right;">{{ number_format($dt->subtotal) }}</td>
        </tr>
        @endforeach
    </table>
    
    <div class="border-bottom">
        <div class="d-flex fw-bold"><span>TOTAL</span><span>{{ number_format($transaksi->total) }}</span></div>
        <div class="d-flex"><span>Bayar</span><span>{{ number_format($transaksi->bayar ?? 0) }}</span></div>
        <div class="d-flex"><span>Kembalian</span><span>{{ number_format($transaksi->kembalian ?? 0) }}</span></div>
    </div>
    
    <div class="text-center" style="margin-top: 20px;">
        <small>Terima kasih atas kunjungan Anda!</small>
    </div>
    
    <script>window.print();</script>
</body>
</html>