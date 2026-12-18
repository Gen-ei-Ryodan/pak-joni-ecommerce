<div class="space-y-4">
    @if($record->order)
        <div class="grid gap-2 sm:grid-cols-2">
            <div><span class="text-gray-500">No. Pengajuan</span><br><strong>{{ $record->application_no }}</strong></div>
            <div><span class="text-gray-500">Order</span><br><strong>{{ $record->order->order_no }}</strong></div>
            <div><span class="text-gray-500">Customer</span><br><strong>{{ $record->order->user?->name ?? '-' }}</strong></div>
            <div><span class="text-gray-500">Leasing</span><br><strong>{{ $record->leasing_name ?? '-' }}</strong></div>
        </div>
    @endif

    <ol class="space-y-0">
        @foreach($record->adminOrderTimeline() as $step)
            <li class="relative flex gap-3 pb-5 last:pb-0">
                <div class="flex flex-col items-center">
                    <span class="mt-1 size-3 rounded-full {{ $step['done'] ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                    @unless($loop->last)
                        <span class="mt-1 w-0.5 grow {{ $step['done'] ? 'bg-success-500' : 'bg-gray-200 dark:bg-gray-700' }}"></span>
                    @endunless
                </div>
                <div class="min-w-0">
                    <div class="font-medium {{ $step['done'] ? 'text-success-700 dark:text-success-400' : 'text-gray-700 dark:text-gray-200' }}">{{ $step['label'] }}</div>
                    <div class="text-sm text-gray-500">
                        {{ $step['time'] ? $step['time']->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i').' WIB' : 'Belum selesai' }}
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
</div>
