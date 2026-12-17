<?php

namespace Tests\Feature;

use App\Filament\Resources\CreditApplicationResource\Pages\ViewCreditApplication;
use App\Models\CreditApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CreditMissingOrderRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_renders_when_the_order_is_missing(): void
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');
        $credit = CreditApplication::create([
            'order_id' => 99999,
            'application_no' => 'KRT-TEST',
            'status' => CreditApplication::STATUS_IN_PROGRESS,
            'stage' => 'credit_documents',
            'initial_dp_amount' => 500000,
        ]);
        $legacyCredit = CreditApplication::create([
            'order_id' => 99998,
            'application_no' => 'KRT-LEGACY',
            'status' => CreditApplication::STATUS_IN_PROGRESS,
            'stage' => 'spk',
            'initial_dp_amount' => 0,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)->test(ViewCreditApplication::class, ['record' => $credit->getKey()])
            ->assertSuccessful()
            ->assertSee('Pesanan terkait tidak ditemukan')
            ->assertSee('Pesanan tidak tersedia');
        Livewire::actingAs($admin)->test(ViewCreditApplication::class, ['record' => $legacyCredit->getKey()])
            ->assertSuccessful()
            ->assertSee('Pesanan terkait tidak ditemukan');
    }
}
