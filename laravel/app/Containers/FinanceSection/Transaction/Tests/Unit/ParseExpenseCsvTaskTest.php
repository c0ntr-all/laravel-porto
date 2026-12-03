<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Unit;

use App\Containers\FinanceSection\Transaction\Tasks\ParseExpenseCsvTask;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ParseExpenseCsvTaskTest extends TestCase
{
    public function test_parses_expense_rows_with_russian_headers(): void
    {
        $rows = app(ParseExpenseCsvTask::class)->run(
            "Дата;Цель;Операция;Сумма\n"
            ."01.12.2026;  Пятёрочка  ;Продукты;\"1 250,50\"\n"
            ."1.2.2026;Магнит;Проезд;10.5\n",
        );

        $this->assertCount(2, $rows);
        $this->assertSame('2026-12-01', $rows[0]->occurred_on);
        $this->assertSame('Пятёрочка', $rows[0]->counterparty_name);
        $this->assertSame('Продукты', $rows[0]->operation_name);
        $this->assertSame('1250.50', $rows[0]->amount);
        $this->assertSame('2026-02-01', $rows[1]->occurred_on);
        $this->assertSame('10.50', $rows[1]->amount);
    }

    public function test_reports_every_invalid_row_and_a_missing_column(): void
    {
        try {
            app(ParseExpenseCsvTask::class)->run(
                "Дата;Цель;Сумма\n01.12.2026;Пятёрочка;10\n",
            );
            $this->fail('Missing column was accepted.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Операция', $exception->errors()['file'][0]);
        }

        try {
            app(ParseExpenseCsvTask::class)->run(
                "Дата;Цель;Операция;Сумма\n"
                ."32.12.2026;Пятёрочка;Продукты;10\n"
                ."01.12.2026;;Продукты;0\n",
            );
            $this->fail('Invalid rows were accepted.');
        } catch (ValidationException $exception) {
            $messages = $exception->errors()['file'];
            $this->assertCount(2, $messages);
            $this->assertStringContainsString('Строка 2', $messages[0]);
            $this->assertStringContainsString('Строка 3', $messages[1]);
        }
    }

    public function test_rejects_a_header_without_data_rows(): void
    {
        $this->expectException(ValidationException::class);

        app(ParseExpenseCsvTask::class)->run("Дата;Цель;Операция;Сумма\n");
    }
}
