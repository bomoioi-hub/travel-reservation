<div class="table-responsive">
    <table class="table">
        <thead><tr><th>{{ $heading }}</th><th class="text-end">Diterima</th><th class="text-end">Dibatalkan</th><th class="text-end">Bersih</th></tr></thead>
        <tbody>
            @foreach ($rows as $label => $row)
                <tr>
                    <td>{{ $names[$label] ?? $label }}</td>
                    <td class="text-end"><x-rupiah :value="$row['received']" /></td>
                    <td class="text-end"><x-rupiah :value="$row['cancelled']" /></td>
                    <td class="text-end"><strong><x-rupiah :value="$row['net']" /></strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
