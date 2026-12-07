@php
    $editable = $credit->stage === 'credit_documents';
    $saved = array_filter($credit->documents ?? []);
    $optional = ['ktp_suami', 'ktp_istri'];
    $required = array_diff_key(\App\Models\CreditApplication::DOCUMENTS, array_flip($optional));
    $completed = count(array_intersect_key($required, $saved));
@endphp
<style>
    .credit-files {border-top:1px solid var(--line);padding-top:20px;min-width:0}
    .credit-files h3,.credit-files p {margin:0}
    .credit-files header,.credit-file-row,.credit-file-form {display:flex;align-items:center;gap:12px}
    .credit-files header {justify-content:space-between;flex-wrap:wrap;margin-bottom:16px}
    .credit-files header p,.credit-file-status {font-size:.875rem;color:var(--muted)}
    .credit-file-group {margin:16px 0 0;padding:0;list-style:none;border:1px solid var(--line);border-radius:12px}
    .credit-file-row {padding:14px 16px;flex-wrap:wrap}
    .credit-file-row + li {border-top:1px solid var(--line)}
    .credit-file-thumb {width:72px;height:56px;flex:none;border:1px solid var(--line);border-radius:6px;display:grid;place-items:center;overflow:hidden;background:rgba(128,128,128,.07)}
    .credit-file-thumb img,.credit-file-thumb object {width:100%;height:100%;object-fit:contain;pointer-events:none}
    .credit-file-meta {flex:1 1 150px;min-width:0}
    .credit-file-meta strong,.credit-file-status {display:block}
    .credit-file-meta a {font-size:.875rem;text-decoration:underline}
    .credit-file-form {flex-wrap:wrap;max-width:100%}
    .credit-file-form input {width:200px;max-width:100%;min-width:0;font:inherit;font-size:.875rem}
    .credit-file-form input::file-selector-button {padding:8px;border:1px solid var(--line);border-radius:6px;color:inherit;background:transparent;cursor:pointer}
    @media(max-width:650px){.credit-file-form {width:100%}.credit-file-form input {flex:1}.credit-file-row {padding:12px}}
</style>
<section class="credit-files" aria-labelledby="credit-files-heading">
    <header>
        <div>
            <h3 id="credit-files-heading">Persyaratan kredit</h3>
            @if($editable)<p>Unggah JPG, PNG, atau PDF hingga 5 MB per dokumen.</p>@endif
        </div>
        <strong>{{ $completed }} dari {{ count($required) }} dokumen wajib tersimpan</strong>
    </header>
    <ul class="credit-file-group">
        @foreach($required + array_diff_key(\App\Models\CreditApplication::DOCUMENTS, $required) as $slot => $label)
            @php
                $path = $saved[$slot] ?? null;
                $preview = $path ? route('buyer.credit.preview', ['order' => $order->order_no, 'slot' => $slot]) : null;
            @endphp
            @continue(!$editable && !$path)
            <li class="credit-file-row">
                @if($preview)
                    <a class="credit-file-thumb" href="{{ $preview }}" target="_blank" rel="noopener" aria-label="Buka {{ $label }}">
                        @if(strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf')
                            <object data="{{ $preview }}#page=1&toolbar=0&navpanes=0&view=Fit" type="application/pdf" tabindex="-1">PDF</object>
                        @else
                            <img src="{{ $preview }}" loading="lazy" alt="">
                        @endif
                    </a>
                @endif
                <div class="credit-file-meta">
                    <strong>{{ $label }}</strong>
                    <span class="credit-file-status">{{ $path ? 'Tersimpan' : 'Belum diunggah' }}</span>
                    @if($preview)<a href="{{ $preview }}" target="_blank" rel="noopener">Lihat dokumen</a>@endif
                </div>
                @if($editable)
                    <form class="credit-file-form" method="post" action="{{ route('buyer.credit.upload', ['order' => $order->order_no]) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="slot" value="{{ $slot }}">
                        <input aria-label="Pilih file {{ $label }}" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button class="btn" type="submit">{{ $path ? 'Ganti file' : 'Unggah' }}</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</section>
