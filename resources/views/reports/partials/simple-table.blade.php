<div class="table-wrap simple-report-table {{ ($compact ?? false) ? 'report-preview-table' : 'report-detail-table' }}">
    <table class="readable-table">
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}"><div class="empty-state compact"><strong>Belum ada data</strong><p>Sesuaikan filter atau periode laporan.</p></div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
