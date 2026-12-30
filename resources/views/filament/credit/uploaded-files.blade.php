@php
    $record = $getRecord();
    $files = array_intersect_key(\App\Models\CreditApplication::DOCUMENTS, array_filter($record->documents ?? []));
    if ($record->shortfallPayment()?->proof_path) {
        $files['transfer'] = 'Bukti transfer kekurangan DP';
    }
@endphp
<div>
    <strong>Unggahan customer ({{ count($files) }})</strong>
    <ul style="margin-top:.625rem">
        @forelse($files as $slot => $label)
            <li style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid #94a3b840">
                <span style="overflow-wrap:anywhere">{{ $label }}</span>
                <x-filament::button type="button" color="gray" icon="heroicon-o-arrow-down-tray"
                    style="flex-shrink:0" aria-label="Unduh {{ $label }}"
                    wire:click="downloadCreditFile('{{ $slot }}')" wire:loading.attr="disabled">
                    Unduh
                </x-filament::button>
            </li>
        @empty
            <li style="padding:8px 0">Belum ada dokumen yang diunggah.</li>
        @endforelse
    </ul>
</div>
