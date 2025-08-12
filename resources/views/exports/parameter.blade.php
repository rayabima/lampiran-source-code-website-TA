<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <th>{{ $title }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data as $row)
        <tr>
            <td>{{ $row->$timeColumn }}</td>
            <td>{{ $row->value }}</td>
        </tr>
        @endforeach
    </tbody>
</table>