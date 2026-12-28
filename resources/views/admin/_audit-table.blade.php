@if ($logs->isEmpty())
    <p class="lead-text">Belum ada aktivitas yang tercatat.</p>
@else
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th scope="col">Waktu</th><th scope="col">Pelaku</th><th scope="col">Kegiatan</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td><x-waktu :value="$log->created_at" /></td>
                        <td>{{ $log->user?->name ?? 'Tanpa login' }}</td>
                        <td>
                            {{ $log->description }}
                            @foreach ($log->changes ?? [] as $field => $change)
                                <div class="small text-secondary">{{ $field }}: {{ $change['from'] ?? '(kosong)' }} menjadi {{ $change['to'] ?? '(kosong)' }}</div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
