<!DOCTYPE html>
<html>
<head>
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 6px; }
        th { background: #f0f0f0; }
        .badge-used { color: green; font-weight: bold; }
        .badge-unused { color: orange; font-weight: bold; }
        .badge-inactive { color: red; font-weight: bold; }
    </style>
</head>
<body>

<h3>{{ $title }}</h3>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nomor Induk</th>
            <th>Nama Peserta</th>
            <th>Program</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($nomorInduks as $ni)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $ni->nomor_induk }}</td>
            <td>{{ $ni->user->name ?? '-' }}</td>
            <td>{{ $ni->program->title ?? 'Belum Dipakai' }}</td>
            <td>
                @if($ni->status_label === 'SUDAH DIGUNAKAN')
                    <span class="badge-used">SUDAH DIGUNAKAN</span>
                @elseif($ni->status_label === 'BELUM DIGUNAKAN')
                    <span class="badge-unused">BELUM DIGUNAKAN</span>
                @else
                    <span class="badge-inactive">NONAKTIF</span>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
