<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportSberOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_import_creates_transactions_bonuses_and_skips_existing_ids(): void
    {
        $file = $this->file([
            $this->payment(),
            $this->cancel(),
        ]);

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import-jsonl', ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.correspondents_created', 2)
            ->assertJsonPath('data.operation_types_created', 1)
            ->assertJsonPath('data.bonuses_created', 1)
            ->assertJsonPath('data.skipped', 0);

        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'external_transaction_id' => 'cb248e69-3e5e-4ec2-965e-b7a90f3698d2',
            'amount' => '-225.00',
            'currency' => 'RUB',
            'balance_after_transaction' => '195.76',
            'is_nfc' => true,
            'card' => 'МИР Золотая •• 6080',
            'date' => '2026-12-03',
            'direction' => TransactionDirectionEnum::EXPENSE->value,
        ]);
        $this->assertDatabaseHas('finance_transactions', [
            'external_transaction_id' => 'cancel-1',
            'state' => TransactionStateEnum::CANCEL->value,
            'payment_type' => 'ufsPayment',
        ]);
        $this->assertDatabaseHas('finance_bonuses_transactions', [
            'name' => 'SBER_SPASIBO',
            'income' => '0.50',
            'outcome' => '0.00',
        ]);
        $this->assertDatabaseHas('finance_operation_types', [
            'user_id' => $this->user->id,
            'name' => 'Оплата товаров и услуг',
        ]);

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import-jsonl', [
                'file' => $this->file([$this->payment(), $this->cancel()]),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 2)
            ->assertJsonPath('data.bonuses_created', 0);

        $this->assertSame(2, DB::table('finance_transactions')->count());
        $this->assertSame(1, DB::table('finance_bonuses_transactions')->count());
    }

    public function test_invalid_row_does_not_write_anything(): void
    {
        $payment = $this->payment();
        $payment['state'] = ['category' => 'unknown'];

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import-jsonl', [
                'file' => $this->file([$this->payment(), $payment]),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame(0, DB::table('finance_transactions')->count());
        $this->assertSame(0, DB::table('finance_correspondents')->count());
    }

    public function test_guest_cannot_import(): void
    {
        $this->post('/api/v1/finance/transactions/import-jsonl', [
            'file' => $this->file([$this->payment()]),
        ], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function file(array $rows): UploadedFile
    {
        $contents = implode("\n", array_map(
            static fn (array $row): string => (string) json_encode($row, JSON_UNESCAPED_UNICODE),
            $rows,
        ));

        return UploadedFile::fake()->createWithContent('operations.jsonl', $contents);
    }

    /**
     * @return array<string, mixed>
     */
    private function payment(): array
    {
        return [
            'uohId' => 'cb248e69-3e5e-4ec2-965e-b7a90f3698d2',
            'date' => '03.12.2026T18:04:27',
            'state' => ['category' => 'executed'],
            'description' => 'Оплата товаров и услуг',
            'fromResource' => ['displayedValue' => 'МИР Золотая •• 6080'],
            'correspondent' => 'ART Pasha RUS',
            'operationAmount' => ['amount' => -225, 'currencyCode' => 'RUB'],
            'attributes' => ['nfc' => true],
            'type' => 'payment',
            'billingAmount' => ['amount' => 195.76, 'currencyCode' => 'RUB'],
            'bonuses' => [['currency' => 'SBER_SPASIBO', 'income' => 0.5]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cancel(): array
    {
        return [
            'uohId' => 'cancel-1',
            'date' => '03.12.2026T17:54:10',
            'state' => ['category' => 'cancel'],
            'description' => 'Оплата товаров и услуг',
            'fromResource' => ['displayedValue' => 'МИР Золотая •• 6080'],
            'correspondent' => 'PYATEROCHKA. Pasha RUS',
            'operationAmount' => ['amount' => -1725.93, 'currencyCode' => 'RUB'],
            'type' => 'ufsPayment',
            'billingAmount' => ['amount' => 1246.69, 'currencyCode' => 'RUB'],
        ];
    }
}
