<h3>{{ $title }}</h3>

<a href="{{ route('adminprogram.nomor-induk.print') }}"
   target="_blank"
   style="padding:8px 12px;background:#000;color:#fff;text-decoration:none">
   Cetak PDF
</a>

<table border="1" width="100%" cellpadding="6">
    <thead>
        <tr>
            <th>No</th>
            <th>Nomor Induk</th>
            <th>Nama</th>
            <th>Program</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($nomorInduks as $ni)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $ni->nomor_induk }}</td>
            <td>{{ $ni->user->name }}</td>
            <td>{{ $ni->program->title ?? 'Belum Dipakai' }}</td>
            <td>{{ $ni->status_label }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
