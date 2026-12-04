<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\BonusTransaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\BonusTransaction\Models\BonusTransaction;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BonusTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_bonus_income_and_outcome_are_stored_separately(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->expense()->create([
            'user_id' => $user->id,
        ]);

        $accrual = BonusTransaction::factory()->create([
            'transaction_id' => $transaction->id,
            'name' => 'Кешбэк',
            'income' => '15.50',
            'outcome' => '0.00',
        ]);
        $spend = BonusTransaction::factory()->create([
            'transaction_id' => $transaction->id,
            'name' => 'Списание',
            'income' => '0.00',
            'outcome' => '3.00',
        ]);

        $this->assertTrue(Str::isUuid($accrual->uuid));
        $this->assertSame('15.50', $accrual->income);
        $this->assertSame('0.00', $accrual->outcome);
        $this->assertSame('0.00', $spend->income);
        $this->assertSame('3.00', $spend->outcome);
        $this->assertSame(2, $transaction->bonusTransactions()->count());
    }
}
