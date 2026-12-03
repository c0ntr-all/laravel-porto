<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportExpensesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_import_creates_missing_dictionaries_and_expense_transactions(): void
    {
        $csv = "Дата;Цель;Операция;Сумма\n"
            ."01.12.2026;Пятёрочка;Продукты;10,50\n"
            ."02.12.2026;Пятёрочка;Проезд;20\n";

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.counterparties_created', 1)
            ->assertJsonPath('data.operation_types_created', 2)
            ->assertJsonPath('meta.message', 'Expenses imported successfully!');

        $counterpartyId = DB::table('finance_counterparties')
            ->where('user_id', $this->user->id)
            ->where('name', 'Пятёрочка')
            ->value('id');
        $productsId = DB::table('finance_operation_types')
            ->where('user_id', $this->user->id)
            ->where('name', 'Продукты')
            ->value('id');

        $this->assertNotNull($counterpartyId);
        $this->assertNotNull($productsId);
        $this->assertSame(2, DB::table('finance_transactions')->where('user_id', $this->user->id)->count());
        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'counterparty_id' => $counterpartyId,
            'operation_type_id' => $productsId,
            'amount' => '10.50',
            'direction' => TransactionDirectionEnum::EXPENSE->value,
            'occurred_on' => '2026-12-01',
        ]);
    }

    public function test_import_reuses_dictionaries_by_name_for_the_same_user_only(): void
    {
        $own = Counterparty::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Пятёрочка',
            'key' => 'pyaterochka',
        ]);
        Counterparty::factory()->create([
            'user_id' => User::factory(),
            'name' => 'Магнит',
            'key' => 'magnit',
        ]);
        OperationType::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Продукты',
            'key' => 'products',
        ]);

        $csv = "Дата;Цель;Операция;Сумма\n02.12.2026;Пятёрочка;Продукты;15,00\n02.12.2026;Магнит;Продукты;7\n";

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.counterparties_created', 1)
            ->assertJsonPath('data.operation_types_created', 0);

        $this->assertSame(1, DB::table('finance_counterparties')->where('user_id', $this->user->id)->where('name', 'Пятёрочка')->count());
        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'counterparty_id' => $own->id,
            'amount' => '15.00',
        ]);
        $this->assertSame(2, DB::table('finance_counterparties')->where('name', 'Магнит')->count());
    }

    public function test_invalid_row_does_not_write_anything(): void
    {
        $csv = "Дата;Цель;Операция;Сумма\n"
            ."01.12.2026;Новый;Покупка;10,00\n"
            ."32.12.2026;Другой;Покупка;5,00\n";

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame(0, DB::table('finance_transactions')->count());
        $this->assertSame(0, DB::table('finance_counterparties')->count());
        $this->assertSame(0, DB::table('finance_operation_types')->count());
    }

    public function test_windows_1251_file_is_imported(): void
    {
        $csv = mb_convert_encoding(
            "Дата;Цель;Операция;Сумма\n03.12.2026;Аптека;Лекарства;99,90\n",
            'Windows-1251',
            'UTF-8',
        );

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 1);

        $this->assertDatabaseHas('finance_counterparties', [
            'user_id' => $this->user->id,
            'name' => 'Аптека',
        ]);
    }

    public function test_guest_cannot_import(): void
    {
        $this->post('/api/v1/finance/transactions/import', [
            'file' => UploadedFile::fake()->createWithContent('expenses.csv', "Дата;Цель;Операция;Сумма\n"),
        ], ['Accept' => 'application/json'])->assertUnauthorized();
    }
}
