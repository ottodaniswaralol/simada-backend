<!DOCTYPE html>
<html>
<body>
    <h2>Berita Acara Negosiasi Harga</h2>
    <p>Nomor: {{ $nomor_ba }}</p>
    <p>Nama Paket: {{ $nama_paket }}</p>
    <p>Nilai HPS: Rp {{ number_format($hps, 0, ',', '.') }}</p>
    <p>Status: Sepakat</p>
</body>
</html>