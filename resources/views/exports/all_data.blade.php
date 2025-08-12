<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <!-- Panel 1 -->
            <th>Panel 1 - Tegangan (V)</th>
            <th>Panel 1 - Arus (A)</th>
            <th>Panel 1 - Daya (W)</th>
            <!-- Panel 2 -->
            <th>Panel 2 - Tegangan (V)</th>
            <th>Panel 2 - Arus (A)</th>
            <th>Panel 2 - Daya (W)</th>
            <!-- Panel 3 -->
            <th>Panel 3 - Tegangan (V)</th>
            <th>Panel 3 - Arus (A)</th>
            <th>Panel 3 - Daya (W)</th>
            <!-- Parameter -->
            <th>Suhu (°C)</th>
            <th>Intensitas Cahaya (lux)</th>
            <th>Kecepatan Angin (m/s)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data as $d)
            <tr>
                <td>{{ $d->reading_time }}</td>
                <!-- Panel 1 -->
                <td>{{ $d->voltage1 }}</td>
                <td>{{ $d->current1 }}</td>
                <td>{{ $d->power1 }}</td>
                <!-- Panel 2 -->
                <td>{{ $d->voltage2 }}</td>
                <td>{{ $d->current2 }}</td>
                <td>{{ $d->power2 }}</td>
                <!-- Panel 3 -->
                <td>{{ $d->voltage3 }}</td>
                <td>{{ $d->current3 }}</td>
                <td>{{ $d->power3 }}</td>
                <!-- Parameter -->
                <td>{{ $d->temperature }}</td>
                <td>{{ $d->light_intensity }}</td>
                <td>{{ $d->wind_speed }}</td>
            </tr>
        @endforeach
    </tbody>
</table>