<!DOCTYPE html>
<html>
<head>
    <title>Pertemuan 2 - Latihan PHP Dasar</title>
</head>
<body>
    <h2>Latihan PHP Dasar</h2>
    <p>Nama: {{ $nama }}</p>
    <p>Nilai: 
        @foreach ($nilai as $n)
            {{ $n }}@if(!$loop->last), @endif
        @endforeach
    </p>
    <p>Rata-rata: {{ number_format($rataRata, 2) }}</p>
    <p>Status: {{ $status }}</p>
</body>
</html>