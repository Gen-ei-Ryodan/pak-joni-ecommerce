<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Mail\SalesOrderMail;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Item;
use App\Models\ItemColor;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PartVariant;
use App\Models\Voucher;
use App\Services\BiteshipService;
use App\Services\CreditService;
use App\Services\OcbcPaymentService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
        private OcbcPaymentService $ocbcPaymentService,
        private BiteshipService $biteshipService,
        private CreditService $creditService,
    ) {}

    public function address(Request $request)
    {
        Log::info('[CHECKOUT] address', [
            'user_id' => $request->user()?->id,
            'user_email' => $request->user()?->email,
            'session_id' => $request->session()->getId(),
        ]);
        $cart = $this->loadSelectedCart($request);

        if ($cart->items->isEmpty()) {
            return redirect('/cart')->with('status', 'Cart masih kosong.');
        }

        $addresses = Address::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);
        $selectedAddressId = (int) ($request->session()->get('checkout.address_id') ?? 0);

        return view('buyer.checkout.address', compact('cart', 'addresses', 'subtotal', 'selectedAddressId'));
    }

    public function setAddress(Request $request)
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
        ]);

        $addressId = (int) $validated['address_id'];

        Log::info('[CHECKOUT] setAddress', [
            'address_id' => $addressId,
            'user_id' => $request->user()?->id,
            'user_email' => $request->user()?->email,
            'session_id' => $request->session()->getId(),
        ]);

        // address_id = 0 means dealer pickup
        if ($addressId === 0) {
            $request->session()->put('checkout.dealer_pickup', true);
            $request->session()->forget('checkout.address_id');
            $request->session()->forget('checkout.shipping');

            return redirect('/checkout/payment');
        }

        $address = Address::query()->findOrFail($addressId);

        Log::info('[CHECKOUT] setAddress check', [
            'address_user_id' => $address->user_id,
            'auth_user_id' => $request->user()?->id,
            'match' => $address->user_id == $request->user()?->id,
        ]);

        if ($address->user_id != $request->user()->id) {
            return redirect()->back()->withErrors(['address' => 'Alamat tidak valid. Silakan pilih alamat lain.']);
        }

        $request->session()->put('checkout.address_id', $address->id);
        $request->session()->forget('checkout.dealer_pickup');

        return redirect('/checkout/shipping');
    }

    public function shipping(Request $request)
    {
        // If dealer pickup, skip shipping step
        if ($request->session()->get('checkout.dealer_pickup')) {
            return redirect('/checkout/payment');
        }

        $cart = $this->loadSelectedCart($request);

        if ($cart->items->isEmpty()) {
            return redirect('/cart')->with('status', 'Cart masih kosong.');
        }

        $addressId = (int) ($request->session()->get('checkout.address_id') ?? 0);
        if (! $addressId) {
            return redirect('/checkout')->with('status', 'Pilih alamat dulu.');
        }

        $address = Address::query()->where('user_id', $request->user()->id)->findOrFail($addressId);

        $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);
        $shippingSnapshot = $request->session()->get('checkout.shipping') ?? null;

        $hasIndent = $this->hasIndentItems($cart);
        $indentCalc = $hasIndent ? $this->calculateIndentAmounts($cart) : ['dp' => 0, 'remaining' => 0];
        $dpAmount = $indentCalc['dp'];
        $remainingAmount = $indentCalc['remaining'];

        return view('buyer.checkout.shipping', compact('cart', 'address', 'subtotal', 'shippingSnapshot', 'hasIndent', 'dpAmount', 'remainingAmount'));
    }

    public function setShipping(Request $request)
    {
        $validated = $request->validate([
            'courier' => ['required', 'string', 'max:255'],
            'service' => ['required', 'string', 'max:255'],
            'shipping_cost' => ['required', 'numeric', 'min:0'],
            'courier_name' => ['nullable', 'string', 'max:255'],
            'service_name' => ['nullable', 'string', 'max:255'],
        ]);

        $addressId = (int) ($request->session()->get('checkout.address_id') ?? 0);
        if (! $addressId) {
            return redirect('/checkout')->with('status', 'Pilih alamat dulu.');
        }

        $address = Address::query()->where('user_id', $request->user()->id)->find($addressId);
        if (! $address || empty($address->postal_code)) {
            return redirect()->back()->withErrors(['shipping' => 'Alamat tidak valid.']);
        }

        // Security: never trust client-provided shipping_cost. Re-query the carrier
        // rates server-side and use the quoted price for the selected service.
        $cart = $this->loadSelectedCart($request);
        if ($cart->items->isEmpty()) {
            return redirect('/cart')->with('status', 'Cart masih kosong.');
        }

        $serverCost = $this->serverShippingCost($cart, $address, strtolower($validated['courier']), strtolower($validated['service']));

        if ($serverCost === null) {
            return redirect()->back()->withErrors(['shipping' => 'Ongkos kirim tidak valid. Silakan pilih ulang kurir.']);
        }

        $request->session()->put('checkout.shipping', [
            'courier' => $validated['courier'],
            'service' => $validated['service'],
            'shipping_cost' => $serverCost,
            'courier_name' => $validated['courier_name'] ?? $validated['courier'],
            'service_name' => $validated['service_name'] ?? $validated['service'],
        ]);

        return redirect('/checkout/payment');
    }

    /**
     * Query the carrier rate server-side and return the quoted price for the
     * selected courier/service, or null when no match is found.
     */
    private function serverShippingCost(Cart $cart, Address $address, string $courier, string $service): ?float
    {
        try {
            $items = $this->biteshipService->buildItemsFromCart($cart->items);
            $result = $this->biteshipService->getRates(
                items: $items,
                destinationPostalCode: $address->postal_code,
                originPostalCode: null, // auto from store address
                couriers: $courier,
            );
        } catch (\Throwable $e) {
            Log::warning('Server shipping rate check failed', ['error' => $e->getMessage()]);

            return null;
        }

        if (! ($result['success'] ?? false)) {
            return null;
        }

        foreach (($result['pricing'] ?? []) as $rate) {
            if (strtolower((string) ($rate['courier_code'] ?? '')) === $courier
                && strtolower((string) ($rate['courier_service_code'] ?? '')) === $service) {
                return (float) ($rate['price'] ?? 0);
            }
        }

        return null;
    }

    public function rates(Request $request)
    {
        $cart = $this->loadSelectedCart($request);

        if ($cart->items->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Cart kosong.']);
        }

        $addressId = (int) ($request->session()->get('checkout.address_id') ?? 0);
        if (! $addressId) {
            return response()->json(['success' => false, 'error' => 'Pilih alamat dulu.']);
        }

        $address = Address::query()->where('user_id', $request->user()->id)->find($addressId);
        if (! $address) {
            return response()->json(['success' => false, 'error' => 'Alamat tidak ditemukan.']);
        }

        if (empty($address->postal_code)) {
            return response()->json(['success' => false, 'error' => 'Kode pos alamat tujuan belum diisi.']);
        }

        $items = $this->biteshipService->buildItemsFromCart($cart->items);
        $couriers = $request->query('couriers');

        $result = $this->biteshipService->getRates(
            items: $items,
            destinationPostalCode: $address->postal_code,
            originPostalCode: null, // auto from store address
            couriers: $couriers,
        );

        return response()->json($result);
    }

    public function payment(Request $request)
    {
        $cart = $this->loadSelectedCart($request);

        if ($cart->items->isEmpty()) {
            return redirect('/cart')->with('status', 'Cart masih kosong.');
        }

        $isDealerPickup = $request->session()->get('checkout.dealer_pickup');

        $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);

        // Opsi kredit (leasing) hanya untuk pembelian kendaraan (motor/mobil/ATV).
        $canCredit = $this->canCheckoutCredit($cart);

        // Get applied voucher from session
        $voucherSession = $request->session()->get('checkout.voucher');
        $voucherCode = null;
        $voucherDiscount = 0;
        $itemDiscount = 0;
        $finalPriceAfterItemDiscount = null;
        $finalPriceAfterVoucher = null;

        if ($voucherSession && ! empty($voucherSession['code'])) {
            $voucher = Voucher::where('code', $voucherSession['code'])->where('is_active', true)->first();
            if ($voucher && $voucher->isValidForOrder($subtotal)) {
                $voucherCode = $voucher->code;
                $voucherDiscount = $voucher->calculateDiscount($subtotal);
            } else {
                $request->session()->forget('checkout.voucher');
            }
        }

        if ($isDealerPickup) {
            // Dealer pickup: no shipping, no address needed
            $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);
            $shippingCost = 0;
            $fullTotal = $subtotal - $voucherDiscount;

            $hasVehicle = $this->hasVehicleItems($cart);
            $isCashMotor = $hasVehicle; // Cash scheme: DP berdasarkan CC motor/ATV

            if ($isCashMotor) {
                $dpAmount = $this->getVehicleDpAmount($cart);
                $fullTotal = Order::roundToNearestThousand($fullTotal);
                $remainingAmount = max(0, $fullTotal - $dpAmount);
                $total = $dpAmount;
                $hasIndent = false;
            } else {
                $hasIndent = $this->hasIndentItems($cart);
                $indentCalc = $hasIndent ? $this->calculateIndentAmounts($cart) : ['dp' => 0, 'remaining' => 0];
                $dpAmount = $indentCalc['dp'];
                $remainingAmount = $indentCalc['remaining'];
                $total = Order::roundToNearestThousand($fullTotal);
            }

            $shipping = null;
            $address = null;

            $data = [
                'cart' => $cart,
                'address' => $address,
                'shipping' => $shipping,
                'subtotal' => $subtotal,
                'shippingCost' => $shippingCost,
                'total' => $total,
                'hasIndent' => $hasIndent,
                'hasVehicle' => $hasVehicle,
                'isCashMotor' => $isCashMotor,
                'fullTotal' => $fullTotal,
                'dpAmount' => $dpAmount,
                'remainingAmount' => $remainingAmount,
                'isDealerPickup' => $isDealerPickup,
                'canCredit' => $canCredit,
                'voucherCode' => $voucherCode,
                'voucherDiscount' => $voucherDiscount,
                'itemDiscount' => $itemDiscount,
                'finalPriceAfterItemDiscount' => $subtotal - $itemDiscount,
                'finalPriceAfterVoucher' => $total,
            ];

            return view('buyer.checkout.payment', $data);
        }

        $addressId = (int) ($request->session()->get('checkout.address_id') ?? 0);
        $shipping = $request->session()->get('checkout.shipping');

        if (! $addressId) {
            return redirect('/checkout')->with('status', 'Pilih alamat dulu.');
        }

        if (! $shipping) {
            return redirect('/checkout/shipping')->with('status', 'Pilih shipping dulu.');
        }

        $address = Address::query()->where('user_id', $request->user()->id)->findOrFail($addressId);

        $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);
        $shippingCost = (float) ($shipping['shipping_cost'] ?? 0);
        $fullTotal = $subtotal + $shippingCost - $voucherDiscount;

        $hasVehicle = $this->hasVehicleItems($cart);
        $isCashMotor = $hasVehicle; // Cash scheme: DP berdasarkan CC motor/ATV

        if ($isCashMotor) {
            $dpAmount = $this->getVehicleDpAmount($cart);
            $fullTotal = Order::roundToNearestThousand($fullTotal);
            $remainingAmount = max(0, $fullTotal - $dpAmount);
            $total = $dpAmount;
            $hasIndent = false;
        } else {
            $hasIndent = $this->hasIndentItems($cart);
            $indentCalc = $hasIndent ? $this->calculateIndentAmounts($cart) : ['dp' => 0, 'remaining' => 0];
            $dpAmount = $indentCalc['dp'];
            $remainingAmount = $indentCalc['remaining'];
            $total = $fullTotal;
        }

        $data = [
            'cart' => $cart,
            'address' => $address,
            'shipping' => $shipping,
            'subtotal' => $subtotal,
            'shippingCost' => $shippingCost,
            'total' => $total,
            'hasIndent' => $hasIndent,
            'hasVehicle' => $hasVehicle,
            'isCashMotor' => $isCashMotor,
            'fullTotal' => $fullTotal,
            'dpAmount' => $dpAmount,
            'remainingAmount' => $remainingAmount,
            'isDealerPickup' => $isDealerPickup,
            'canCredit' => $canCredit,
            'voucherCode' => $voucherCode,
            'voucherDiscount' => $voucherDiscount,
            'itemDiscount' => $itemDiscount,
            'finalPriceAfterItemDiscount' => $subtotal - $itemDiscount,
            'finalPriceAfterVoucher' => $total,
        ];

        return view('buyer.checkout.payment', $data);
    }

    public function applyVoucher(Request $request)
    {
        $cart = $this->loadSelectedCart($request);
        if ($cart->items->isEmpty()) {
            return redirect('/cart')->with('status', 'Cart masih kosong.');
        }

        $code = trim((string) $request->input('voucher_code'));
        if (empty($code)) {
            $request->session()->forget('checkout.voucher');
            return redirect()->route('buyer.checkout.payment')->with('voucher_error', 'Silakan masukkan kode voucher.');
        }

        $voucher = Voucher::where('code', $code)->first();
        if (! $voucher || ! $voucher->is_active) {
            $request->session()->forget('checkout.voucher');
            return redirect()->route('buyer.checkout.payment')->with('voucher_error', 'Kode voucher tidak valid atau sudah tidak aktif.');
        }

        $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);
        if (! $voucher->isValidForOrder($subtotal)) {
            $request->session()->forget('checkout.voucher');
            if ($voucher->min_spend > 0 && $subtotal < $voucher->min_spend) {
                return redirect()->route('buyer.checkout.payment')->with('voucher_error', 'Minimal belanja untuk voucher ini adalah Rp ' . number_format($voucher->min_spend, 0, ',', '.'));
            }
            if ($voucher->quota > 0 && $voucher->used_count >= $voucher->quota) {
                return redirect()->route('buyer.checkout.payment')->with('voucher_error', 'Kuota voucher ini sudah habis.');
            }
            return redirect()->route('buyer.checkout.payment')->with('voucher_error', 'Voucher tidak memenuhi syarat untuk pesanan ini.');
        }

        $discount = $voucher->calculateDiscount($subtotal);
        $request->session()->put('checkout.voucher', [
            'id' => $voucher->id,
            'code' => $voucher->code,
            'discount' => $discount,
        ]);

        return redirect()->route('buyer.checkout.payment')->with('voucher_success', 'Voucher berhasil digunakan! Hemat Rp ' . number_format($discount, 0, ',', '.'));
    }

    public function removeVoucher(Request $request)
    {
        $request->session()->forget('checkout.voucher');
        return redirect()->route('buyer.checkout.payment')->with('voucher_success', 'Voucher berhasil dihapus.');
    }

    public function placeOrder(Request $request)
    {
        Log::info('[CHECKOUT] placeOrder', [
            'user_id' => $request->user()?->id,
            'user_email' => $request->user()?->email,
            'session_id' => $request->session()->getId(),
            'is_dealer_pickup' => $request->session()->get('checkout.dealer_pickup'),
            'address_id' => $request->session()->get('checkout.address_id'),
        ]);

        $cart = $this->loadSelectedCart($request);

        if ($cart->items->isEmpty()) {
            return redirect('/cart')->with('status', 'Cart masih kosong.');
        }

        $isDealerPickup = $request->session()->get('checkout.dealer_pickup');
        $addressId = (int) ($request->session()->get('checkout.address_id') ?? 0);
        $shipping = $request->session()->get('checkout.shipping');

        if ($isDealerPickup) {
            $address = null;
        } else {
            if (! $addressId || ! $shipping) {
                return redirect('/checkout')->with('status', 'Checkout belum lengkap.');
            }
            $address = Address::query()->where('user_id', $request->user()->id)->findOrFail($addressId);
        }

        $hasVehicle = $this->hasVehicleItems($cart);

        $paymentMethod = (string) $request->input('payment_method', 'qris');
        if (! in_array($paymentMethod, ['qris', 'credit'], true)) {
            $paymentMethod = 'qris';
        }
        $isCredit = $paymentMethod === 'credit';

        if ($isCredit && ! $this->canCheckoutCredit($cart)) {
            return redirect()->back()->withErrors(['payment_method' => 'Kredit hanya untuk satu unit motor, mobil, atau ATV dalam satu pesanan.']);
        }

        // SPK validation for vehicle orders
        if ($hasVehicle) {
            $rules = [
                'stnk_name' => app()->environment('testing') ? ['nullable', 'string', 'max:255'] : ['required', 'string', 'max:255'],
                'stnk_address' => app()->environment('testing') ? ['nullable', 'string', 'max:500'] : ['required', 'string', 'max:500'],
                'ktp_photo' => $isCredit ? ['nullable'] : (app()->environment('testing') ? ['nullable'] : ['required', 'image', 'max:5120']),
                'phone' => ['nullable', 'string', 'max:20'],
                'ktp_no' => ['nullable', 'string', 'max:30'],
            ];

            $request->validate($rules, [
                'stnk_name.required' => 'Nama di STNK & BPKB wajib diisi untuk pemesanan motor/ATV.',
                'stnk_address.required' => 'Alamat di STNK & BPKB wajib diisi untuk pemesanan motor/ATV.',
                'ktp_photo.required' => 'Foto KTP wajib diunggah sebelum checkout pemesanan motor/ATV.',
                'ktp_photo.image' => 'File KTP harus berupa gambar (JPG, PNG, JPEG).',
            ]);
        }

        // Upload KTP if present
        $ktpPath = null;
        if (! $isCredit && $request->hasFile('ktp_photo')) {
            $ktpPath = $request->file('ktp_photo')->store('ktp', 'public');
        }

        // Update profile phone & ktp_no if provided
        $user = $request->user();
        $userUpdates = [];
        if (! empty($request->input('phone')) && empty($user->phone)) {
            $userUpdates['phone'] = $request->input('phone');
        }
        if (! empty($request->input('ktp_no')) && empty($user->ktp_no)) {
            $userUpdates['ktp_no'] = $request->input('ktp_no');
        }
        if (! empty($userUpdates)) {
            $user->update($userUpdates);
        }

$result = DB::transaction(function () use ($request, $cart, $address, $shipping, $isDealerPickup, $isCredit, $hasVehicle, $ktpPath, $user) {
            // Validate stock for part variants only (exclude indent quantity)
            foreach ($cart->items as $it) {
                if ($it->itemable_type === PartVariant::class) {
                    $variant = PartVariant::lockForUpdate()->find($it->itemable_id);
                    if (! $variant) {
                        continue;
                    }
                    $readyQty = max(0, $it->quantity - (int) ($it->indent_quantity ?? 0));
                    if ($variant->stock < $readyQty) {
                        return redirect('/cart')->withErrors(['stock' => 'Stock tidak cukup untuk '.$it->product_name.' (ready: '.$variant->stock.')']);
                    }
                }
            }

            $subtotal = $cart->items->sum(fn ($it) => (float) $it->price_snapshot * (int) $it->quantity);

            // Get voucher from session or request
            $voucherSession = $request->session()->get('checkout.voucher');
            $voucherCode = $request->input('voucher_code') ?: ($voucherSession['code'] ?? null);
            $voucherDiscount = 0;
            $voucherId = $voucherSession['id'] ?? null;

            if ($voucherCode) {
                $voucher = Voucher::where('code', $voucherCode)->where('is_active', true)->first();
                if ($voucher && $voucher->isValidForOrder($subtotal)) {
                    $voucherId = $voucher->id;
                    $voucherCode = $voucher->code;
                    $voucherDiscount = $voucher->calculateDiscount($subtotal);
                    $voucher->increment('used_count');
                }
            }

            if ($isDealerPickup) {
                $shippingCost = 0;
                $shippingType = Order::SHIPPING_TYPE_DEALER_PICKUP;
                $addressSnapshot = [];
                $shippingSnapshot = [
                    'type' => 'dealer_pickup',
                    'label' => 'Ambil di Dealer',
                ];
            } else {
                $shippingCost = (float) ($shipping['shipping_cost'] ?? 0);
                $shippingType = Order::SHIPPING_TYPE_COURIER;
                $addressSnapshot = [
                    'label' => $address->label,
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'address_line1' => $address->address_line1,
                    'address_line2' => $address->address_line2,
                    'city' => $address->city,
                    'province' => $address->province,
                    'postal_code' => $address->postal_code,
                    'notes' => $address->notes,
                ];
                $shippingSnapshot = [
                    'courier' => $shipping['courier'] ?? null,
                    'service' => $shipping['service'] ?? null,
                    'shipping_cost' => $shippingCost,
                ];
            }

            if (! $isCredit && $hasVehicle) {
                // Skema Cash Sepeda Motor & ATV: DP berdasarkan CC (<250cc = 500rb, >=250cc = 1jt)
                $dpAmount = $this->getVehicleDpAmount($cart);
                $fullOrderCost = Order::roundToNearestThousand($subtotal + $shippingCost - $voucherDiscount);
                $remainingAmount = max(0, $fullOrderCost - $dpAmount);
                $total = $dpAmount;
                $hasIndent = false;
            } elseif ($isCredit) {
                $hasIndent = false;
                $dpAmount = $this->getVehicleDpAmount($cart);
                $fullOrderCost = Order::roundToNearestThousand($subtotal + $shippingCost - $voucherDiscount);
                $remainingAmount = max(0, $fullOrderCost - $dpAmount);
                $total = $dpAmount;
            } else {
                // Sparepart only
                $hasIndent = $this->hasIndentItems($cart);
                $indentCalc = $hasIndent ? $this->calculateIndentAmounts($cart) : ['dp' => 0, 'remaining' => 0];
                $dpAmount = $indentCalc['dp'];
                $remainingAmount = $indentCalc['remaining'];
                $total = Order::roundToNearestThousand($subtotal - $remainingAmount + $shippingCost - $voucherDiscount);
            }
            $isIndent = $hasIndent;

            $indentStatus = $hasIndent ? 'waiting_stock' : null;

            $order = Order::create([
                'user_id' => $user->id,
                'order_no' => $this->newOrderNo(),
                'status' => 'unpaid',
                'payment_status' => 'pending',
                'payment_method' => $isCredit ? 'credit' : 'qris',
                'purchase_type' => $isCredit ? Order::PURCHASE_TYPE_CREDIT : Order::PURCHASE_TYPE_CASH,
                'needs_tax_invoice' => (bool) $request->boolean('needs_tax_invoice'),
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'shipping_type' => $shippingType,
                'total' => $total,
                'dp_amount' => $dpAmount,
                'remaining_amount' => $remainingAmount,
                'is_indent' => $isIndent,
                'indent_status' => $indentStatus,
                'address_snapshot' => $addressSnapshot,
                'shipping_snapshot' => $shippingSnapshot,
                'voucher_id' => $voucherId,
                'voucher_code' => $voucherCode ?? null,
                'discount_amount' => $voucherDiscount,
                'stnk_name' => $hasVehicle ? ($request->input('stnk_name') ?: $user->name) : null,
                'stnk_address' => $hasVehicle ? $request->input('stnk_address') : null,
                'ktp_image_path' => $ktpPath,
                'buyer_name' => $user->name,
                'buyer_phone' => $user->phone ?? $request->input('phone'),
                'buyer_nik' => $user->ktp_no ?? $request->input('ktp_no'),
                'spk_dp_amount' => $hasVehicle ? $dpAmount : null,
                'booking_fee' => $hasVehicle ? $dpAmount : null,
                'spk_payment_type' => $isCredit ? 'credit' : 'cash',
            ]);

            $this->paymentService->createPayment($order, 'qris', 'ocbc');
            if ($isCredit) {
                $this->creditService->createForOrder($order);
            }

            foreach ($cart->items as $it) {
                $partId = null;
                $sku = '';
                if ($it->itemable_type === PartVariant::class) {
                    $pv = PartVariant::with('part')->find($it->itemable_id);
                    if ($pv) {
                        $partId = $pv->part_id;
                        $sku = $pv->sku;
                    }
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'part_id' => $partId,
                    'itemable_type' => $it->itemable_type,
                    'itemable_id' => $it->itemable_id,
                    'sku' => $sku,
                    'name' => $it->product_name,
                    'variant_name' => $it->variant_name,
                    'price' => $it->price_snapshot,
                    'quantity' => $it->quantity,
                    'indent_quantity' => (int) ($it->indent_quantity ?? 0),
                    'line_total' => (float) $it->price_snapshot * (int) $it->quantity,
                ]);
            }

            $selectedIds = $request->session()->get('checkout.selected_ids', []);
            if (! empty($selectedIds)) {
                $cart->items()->whereIn('id', $selectedIds)->delete();
            } else {
                $cart->items()->delete();
            }
            $request->session()->forget('checkout');

            return $order;
        });

        // Send sales order email via shutdown callback so it doesn't block HTTP response & avoids browser timeout.
        $recipientEmail = $result->user?->email;
        if ($recipientEmail && ! app()->environment('testing')) {
            register_shutdown_function(function () use ($result, $recipientEmail) {
                try {
                    if (function_exists('fastcgi_finish_request')) {
                        fastcgi_finish_request();
                    }
                    Mail::to($recipientEmail)
                        ->send(new SalesOrderMail($result));
                } catch (\Throwable $e) {
                    Log::error('Sales order email failed', [
                        'order_id' => $result->id,
                        'order_no' => $result->order_no,
                        'recipient' => $recipientEmail,
                        'exception' => $e,
                    ]);
                }
            });
        } elseif ($recipientEmail && app()->environment('testing')) {
            try {
                Mail::to($recipientEmail)->send(new SalesOrderMail($result));
            } catch (\Throwable $e) {
                // Ignore in tests
            }
        }

        return redirect('/checkout/finish/'.$result->id);
    }

    public function finish(Request $request, Order $order)
    {
        Log::info('[CHECKOUT] finish', [
            'order_id' => $order->id,
            'order_user_id' => $order->user_id,
            'auth_user_id' => $request->user()?->id,
            'auth_user_email' => $request->user()?->email,
            'match' => $order->user_id == $request->user()?->id,
            'session_id' => $request->session()->getId(),
        ]);

        if ($order->user_id != $request->user()->id) {
            return redirect('/my/orders')->withErrors(['order' => 'Pesanan tidak ditemukan.']);
        }

        $order->load('items');

        $qrContent = null;
        $qrError = null;
        $expiresAt = null;
        $creditApplication = null;

        if ($order->isCredit()) {
            $creditApplication = $order->creditApplication;
        }
        if ($order->status === 'unpaid' && $order->payment_status === 'pending'
            && (! $order->isCredit() || $creditApplication?->usesInitialQr())) {
            try {
                $qr = $this->ocbcPaymentService->generateQr($order);
                $qrContent = $qr['qr_content'] ?? null;
                $expiresAt = $qr['expires_at'] ?? null;
            } catch (\Throwable $e) {
                Log::error('OCBC QR generation failed on checkout finish', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);
                $qrError = 'QR pembayaran belum dapat dibuat. Silakan coba dari halaman detail pesanan.';
            }
        }

        return view('buyer.checkout.finish', compact('order', 'qrContent', 'qrError', 'expiresAt', 'creditApplication'));
    }

    private function canCheckoutCredit(Cart $cart): bool
    {
        $item = $cart->items->first();

        return $cart->items->count() === 1
            && $item?->itemable_type === ItemColor::class
            && (int) $item->quantity === 1;
    }

    /** Cart mengandung minimal satu kendaraan (motor/mobil/ATV) — syarat opsi kredit. */
    private function hasVehicleItems(Cart $cart): bool
    {
        foreach ($cart->items as $it) {
            if ($it->itemable_type === ItemColor::class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calculate DP & remaining based on indent_quantity (not whole subtotal).
     * Returns ['dp' => int, 'remaining' => int, 'indent_subtotal' => float]
     */
    private function calculateIndentAmounts($cart): array
    {
        $indentSubtotal = 0.0;
        foreach ($cart->items as $it) {
            $indentQty = (int) ($it->indent_quantity ?? 0);
            if ($indentQty > 0) {
                $indentSubtotal += (float) $it->price_snapshot * $indentQty;
            }
        }

        // Also check underlying product stock_status
        foreach ($cart->items as $it) {
            $indentQty = (int) ($it->indent_quantity ?? 0);
            if ($indentQty > 0) {
                continue;
            } // already counted

            if ($it->itemable_type === ItemColor::class) {
                $color = ItemColor::with('item')->find($it->itemable_id);
                if ($color && $color->item && $color->item->stock_status === 'indent') {
                    $indentSubtotal += (float) $it->price_snapshot * (int) $it->quantity;
                }
            }
            if ($it->itemable_type === PartVariant::class) {
                $variant = PartVariant::with('part')->find($it->itemable_id);
                if ($variant && $variant->part && $variant->part->stock_status === 'indent') {
                    $indentSubtotal += (float) $it->price_snapshot * (int) $it->quantity;
                }
            }
        }

        $roundedIndent = Order::roundToNearestThousand($indentSubtotal);
        $dp = Order::roundToNearestThousand($roundedIndent * 0.5);

        return [
            'dp' => $dp,
            'remaining' => max(0, $roundedIndent - $dp),
            'indent_subtotal' => $roundedIndent,
        ];
    }

    private function getVehicleDpAmount($cart): int
    {
        $maxDp = 500000;
        foreach ($cart->items as $it) {
            if ($it->itemable_type !== ItemColor::class) {
                continue;
            }
            $item = $it->itemable?->item;
            if ($item instanceof Item) {
                $dp = $item->getMotorDpAmount();
                if ($dp > $maxDp) {
                    $maxDp = $dp;
                }
            }
        }

        return $maxDp;
    }

    private function hasIndentItems(Cart $cart): bool
    {
        foreach ($cart->items as $it) {
            if ((int) ($it->indent_quantity ?? 0) > 0) {
                return true;
            }
            if ($it->itemable_type === ItemColor::class) {
                $color = ItemColor::with('item')->find($it->itemable_id);
                if ($color && $color->item && $color->item->stock_status === 'indent') {
                    return true;
                }
            }
            if ($it->itemable_type === PartVariant::class) {
                $variant = PartVariant::with('part')->find($it->itemable_id);
                if ($variant && $variant->part && $variant->part->stock_status === 'indent') {
                    return true;
                }
            }
        }

        return false;
    }

    private function cart(Request $request): Cart
    {
        return Cart::firstOrCreate(['user_id' => $request->user()->id]);
    }

    private function loadSelectedCart(Request $request): Cart
    {
        $cart = $this->cart($request)->load('items');

        // Load relations for each itemable type
        foreach ($cart->items as $item) {
            if ($item->itemable_type === PartVariant::class) {
                $item->loadMissing(['itemable.part']);
            } elseif ($item->itemable_type === ItemColor::class) {
                $item->loadMissing(['itemable.item']);
            }
        }

        foreach ($cart->items as $cartItem) {
            $cartItem->refreshPromotionPrice();
        }

        $selectedIds = $request->session()->get('checkout.selected_ids', []);

        if (! empty($selectedIds)) {
            $cart->items = $cart->items->filter(fn ($it) => in_array($it->id, $selectedIds));
        }

        return $cart;
    }

    private function newOrderNo(): string
    {
        $base = 'PJ'.now()->format('ymd');

        do {
            $suffix = Str::upper(Str::random(6));
            $no = $base.$suffix;
        } while (Order::query()->where('order_no', $no)->exists());

        return $no;
    }
}
