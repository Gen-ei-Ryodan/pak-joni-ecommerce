<?php

namespace App\Http\Controllers;

use App\Filament\Resources\OrderResource;
use App\Models\CreditApplication;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminCreditDocumentController extends Controller
{
    public function __invoke(Request $request, Order $order, string $slot)
    {
        abort_unless(OrderResource::canView($order), 403);
        abort_unless(isset(CreditApplication::DOCUMENTS[$slot]), 404);
        $credit = $order->creditApplication;
        $path = $credit?->documents[$slot] ?? null;
        abort_unless($path && str_starts_with($path, 'credit/'.$credit->id.'/'), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $slot.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
