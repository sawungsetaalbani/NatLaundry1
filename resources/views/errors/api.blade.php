<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi kesalahan</title>
    <style>
        body { font-family: system-ui, sans-serif; display: grid; place-items: center; min-height: 100vh; margin: 0; background: #f6f7f9; color: #1f2937; }
        .box { text-align: center; padding: 2rem; }
        .kode { font-size: 3rem; font-weight: 700; color: #2563eb; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <div class="box">
        <div class="kode">{{ $status }}</div>
        <p>{{ $message }}</p>
        <p><a href="{{ url()->previous() }}">Kembali</a></p>
    </div>
</body>
</html>
