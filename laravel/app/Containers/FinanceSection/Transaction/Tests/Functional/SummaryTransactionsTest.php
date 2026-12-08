<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTransactionsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_summary_splits_income_expense_and_transfer_and_respects_filters(): void
    {
        $shop = Correspondent::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Пятёрочка',
            'key' => 'pyaterochka',
        ]);
        $work = Correspondent::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Работа',
            'key' => 'work',
        ]);
        $purchase = OperationType::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Продукты',
            'key' => 'food',
        ]);
        $salary = OperationType::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Зарплата',
            'key' => 'salary',
        ]);
        $transfer = OperationType::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Перевод',
            'key' => 'perevod',
        ]);
        $between = OperationType::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Между своими',
            'key' => 'own',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $work->id,
            'operation_type_id' => $salary->id,
            'amount' => 80000,
            'date' => '2026-11-05',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $shop->id,
            'operation_type_id' => $purchase->id,
            'amount' => -1250.5,
            'date' => '2026-11-06',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $shop->id,
            'operation_type_id' => $purchase->id,
            'amount' => -40,
            'date' => '2026-10-01',
        ]);
        Transaction::factory()->withoutAmount()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $shop->id,
            'operation_type_id' => $transfer->id,
            'date' => '2026-11-07',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'correspondent_id' => $work->id,
            'operation_type_id' => $between->id,
            'amount' => -300,
            'payment_type' => TransactionPaymentTypeEnum::UFS_PAYMENT,
            'date' => '2026-11-08',
        ]);
        Transaction::factory()->create([
            'user_id' => User::factory(),
            'amount' => 999,
            'date' => '2026-11-05',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/summary?filter[date_from]=2026-11-01&filter[date_to]=2026-11-30')
            ->assertOk()
            ->assertJsonPath('data.income.amount', '80000.00')
            ->assertJsonPath('data.income.count', 1)
            ->assertJsonPath('data.expense.amount', '1250.50')
            ->assertJsonPath('data.expense.count', 1)
            ->assertJsonPath('data.transfer.amount', '300.00')
            ->assertJsonPath('data.transfer.count', 2);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions/summary?filter[correspondent_id]='.$shop->id.','.$work->id.'&filter[direction]=expense&filter[date_from]=2026-11-01&filter[date_to]=2026-11-30')
            ->assertOk()
            ->assertJsonPath('data.income.count', 0)
            ->assertJsonPath('data.expense.amount', '1250.50')
            ->assertJsonPath('data.expense.count', 1)
            ->assertJsonPath('data.transfer.amount', '300.00')
            ->assertJsonPath('data.transfer.count', 1);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/finance/transactions?filter[operation_type_id]='.$salary->id.','.$purchase->id.'&filter[date_from]=2026-11-01&filter[date_to]=2026-11-30')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_guest_cannot_read_summary(): void
    {
        $this->getJson('/api/v1/finance/transactions/summary')->assertUnauthorized();
    }
}
