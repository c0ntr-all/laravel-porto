<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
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
            ->assertJsonPath('data.correspondents_created', 1)
            ->assertJsonPath('data.operation_types_created', 2)
            ->assertJsonPath('meta.message', 'Expenses imported successfully!');

        $correspondentId = DB::table('finance_correspondents')
            ->where('user_id', $this->user->id)
            ->where('name', 'Пятёрочка')
            ->value('id');
        $productsId = DB::table('finance_operation_types')
            ->where('user_id', $this->user->id)
            ->where('name', 'Продукты')
            ->value('id');

        $this->assertNotNull($correspondentId);
        $this->assertNotNull($productsId);
        $this->assertSame(2, DB::table('finance_transactions')->where('user_id', $this->user->id)->count());
        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'correspondent_id' => $correspondentId,
            'operation_type_id' => $productsId,
            'amount' => '-10.50',
            'direction' => TransactionDirectionEnum::EXPENSE->value,
            'date' => '2026-12-01',
        ]);
    }

    public function test_import_reuses_dictionaries_by_name_for_the_same_user_only(): void
    {
        $own = Correspondent::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Пятёрочка',
            'key' => 'pyaterochka',
        ]);
        Correspondent::factory()->create([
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
            ->assertJsonPath('data.correspondents_created', 1)
            ->assertJsonPath('data.operation_types_created', 0);

        $this->assertSame(1, DB::table('finance_correspondents')->where('user_id', $this->user->id)->where('name', 'Пятёрочка')->count());
        $this->assertDatabaseHas('finance_transactions', [
            'user_id' => $this->user->id,
            'correspondent_id' => $own->id,
            'amount' => '-15.00',
        ]);
        $this->assertSame(2, DB::table('finance_correspondents')->where('name', 'Магнит')->count());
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
        $this->assertSame(0, DB::table('finance_correspondents')->count());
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

        $this->assertDatabaseHas('finance_correspondents', [
            'user_id' => $this->user->id,
            'name' => 'Аптека',
        ]);
    }

    public function test_import_stores_income_and_rows_without_amount(): void
    {
        $csv = "Дата;Цель;Операция;Сумма\n"
            ."01.12.2026;Работа;Зарплата;80000\n"
            ."02.12.2026;Банк;Возврат перевода;100,00\n"
            ."03.12.2026;Магазин;Возврат, отмена операций;15\n"
            ."04.12.2026;Пятёрочка;Продукты;10,50\n"
            ."05.12.2026;Банк;Перевод;\n";

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 5);

        $direction = fn (string $name): ?string => DB::table('finance_transactions')
            ->join('finance_operation_types', 'finance_operation_types.id', '=', 'finance_transactions.operation_type_id')
            ->where('finance_transactions.user_id', $this->user->id)
            ->where('finance_operation_types.name', $name)
            ->value('finance_transactions.direction');

        $amount = fn (string $name): ?string => DB::table('finance_transactions')
            ->join('finance_operation_types', 'finance_operation_types.id', '=', 'finance_transactions.operation_type_id')
            ->where('finance_transactions.user_id', $this->user->id)
            ->where('finance_operation_types.name', $name)
            ->value('finance_transactions.amount');

        $this->assertSame(TransactionDirectionEnum::INCOME->value, $direction('Зарплата'));
        $this->assertSame(TransactionDirectionEnum::INCOME->value, $direction('Возврат перевода'));
        $this->assertSame(TransactionDirectionEnum::INCOME->value, $direction('Возврат, отмена операций'));
        $this->assertSame(TransactionDirectionEnum::EXPENSE->value, $direction('Продукты'));
        $this->assertSame('-10.50', $amount('Продукты'));
        $this->assertNull($direction('Перевод'));
        $this->assertNull($amount('Перевод'));
    }

    public function test_reimport_skips_rows_with_the_same_external_id(): void
    {
        $csv = "Дата;Цель;Операция;Сумма\n"
            ."01.12.2026;Пятёрочка;Продукты;10,50\n"
            ."01.12.2026;Пятёрочка;Продукты;10,50\n"
            ."02.12.2026;Банк;Перевод;\n";

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 3)
            ->assertJsonPath('data.skipped', 0);

        $ids = DB::table('finance_transactions')
            ->where('user_id', $this->user->id)
            ->orderBy('id')
            ->pluck('external_transaction_id')
            ->all();

        $this->assertCount(3, $ids);
        $this->assertCount(3, array_unique($ids));
        foreach ($ids as $id) {
            $this->assertIsString($id);
            $this->assertTrue(str_starts_with($id, 'csv:'));
        }

        $this->actingAs($this->user, 'api')
            ->post('/api/v1/finance/transactions/import', [
                'file' => UploadedFile::fake()->createWithContent('expenses.csv', $csv),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 3)
            ->assertJsonPath('data.correspondents_created', 0);

        $this->assertSame(3, DB::table('finance_transactions')->where('user_id', $this->user->id)->count());
    }

    public function test_guest_cannot_import(): void
    {
        $this->post('/api/v1/finance/transactions/import', [
            'file' => UploadedFile::fake()->createWithContent('expenses.csv', "Дата;Цель;Операция;Сумма\n"),
        ], ['Accept' => 'application/json'])->assertUnauthorized();
    }
}
