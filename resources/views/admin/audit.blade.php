<x-layout title="Jejak audit">
    <h1>Jejak audit</h1>
    <p class="lead-text mb-4">Catatan masuk, perubahan akun, dan perubahan pengaturan.</p>
    @include('admin._audit-table')
    {{ $logs->links() }}
</x-layout>
