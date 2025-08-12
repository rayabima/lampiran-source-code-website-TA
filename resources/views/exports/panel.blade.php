<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <th>Tegangan</th>
            <th>Arus</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data as $d)
            <tr>
                <td>{{ $d->reading_time }}</td>
                <td>{{ $d->voltage }}</td>
                <td>{{ $d->current }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
