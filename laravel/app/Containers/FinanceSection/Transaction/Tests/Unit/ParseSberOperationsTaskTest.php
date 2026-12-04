<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tests\Unit;

use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
use App\Containers\FinanceSection\Transaction\Tasks\ParseSberOperationsTask;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ParseSberOperationsTaskTest extends TestCase
{
    public function test_maps_sber_fields_including_refunds_without_from_resource(): void
    {
        $rows = app(ParseSberOperationsTask::class)->run($this->jsonl([
            $this->payment(),
            $this->salary(),
            $this->refund(),
            [
                'uohId' => 'self-1',
                'date' => '03.12.2026T17:55:13',
                'state' => ['category' => 'executed'],
                'description' => 'Между своими',
                'fromResource' => ['displayedValue' => 'Накопительный счет •• 8731'],
                'correspondent' => 'Сергей Витальевич Т.',
                'operationAmount' => ['amount' => 1000, 'currencyCode' => 'RUB'],
                'nationalAmount' => ['amount' => -1000, 'currencyCode' => 'RUB'],
                'type' => 'ufsPayment',
            ],
            [
                'uohId' => 'no-amount',
                'date' => '03.12.2026T12:00:00',
                'state' => ['category' => 'executed'],
                'description' => 'Оплата товаров и услуг',
                'correspondent' => 'Без суммы',
            ],
            array_merge($this->payment(), [
                'uohId' => 'usd-1',
                'operationAmount' => ['amount' => -10, 'currencyCode' => 'usd'],
            ]),
        ]));

        $this->assertCount(6, $rows);
        $this->assertTrue($rows[0]->isNfc);
        $this->assertSame('-225.00', $rows[0]->amount);
        $this->assertSame('RUB', $rows[0]->currency);
        $this->assertSame('195.76', $rows[0]->balanceAfter);
        $this->assertSame('2026-12-03', $rows[0]->date);
        $this->assertSame('18:04:27', $rows[0]->time);
        $this->assertSame('МИР Золотая •• 6080', $rows[0]->card);
        $this->assertSame('Оплата товаров и услуг', $rows[0]->operationName);
        $this->assertSame(TransactionStateEnum::EXECUTED, $rows[0]->state);
        $this->assertSame(TransactionPaymentTypeEnum::PAYMENT, $rows[0]->paymentType);
        $this->assertCount(1, $rows[0]->bonuses);
        $this->assertSame('SBER_SPASIBO', $rows[0]->bonuses[0]->name);
        $this->assertSame('0.50', $rows[0]->bonuses[0]->income);
        $this->assertSame('0.00', $rows[0]->bonuses[0]->outcome);

        $this->assertSame('МИР Золотая •• 6080', $rows[1]->card);
        $this->assertSame('87975.00', $rows[1]->amount);
        $this->assertSame('ООО "СЭТЛ ТЕХ"', $rows[1]->correspondentName);
        $this->assertSame([], $rows[1]->bonuses);

        $this->assertSame('571.57', $rows[2]->amount);
        $this->assertSame('МИР Золотая •• 6080', $rows[2]->card);
        $this->assertCount(1, $rows[2]->bonuses);
        $this->assertSame('0.00', $rows[2]->bonuses[0]->income);
        $this->assertSame('3.00', $rows[2]->bonuses[0]->outcome);

        $this->assertSame('1000.00', $rows[3]->amount);
        $this->assertSame('RUB', $rows[3]->currency);
        $this->assertSame(TransactionPaymentTypeEnum::UFS_PAYMENT, $rows[3]->paymentType);
        $this->assertNull($rows[4]->amount);
        $this->assertNull($rows[4]->currency);
        $this->assertSame('-10.00', $rows[5]->amount);
        $this->assertSame('USD', $rows[5]->currency);
    }

    public function test_reports_every_invalid_row_and_a_duplicate_id(): void
    {
        try {
            app(ParseSberOperationsTask::class)->run($this->jsonl([
                $this->payment(),
                $this->payment(),
                array_merge($this->payment(), [
                    'uohId' => 'blank-name',
                    'correspondent' => '   ',
                ]),
                ['uohId' => 'x', 'date' => '32.12.2026T00:00:00'],
            ]));
            $this->fail('Invalid rows were accepted.');
        } catch (ValidationException $exception) {
            $messages = $exception->errors()['file'];
            $this->assertCount(3, $messages);
            $this->assertStringContainsString('повторяется', $messages[0]);
            $this->assertStringContainsString('correspondent', $messages[1]);
            $this->assertStringContainsString('Строка 4', $messages[2]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function jsonl(array $rows): string
    {
        return implode("\n", array_map(
            static fn (array $row): string => (string) json_encode($row, JSON_UNESCAPED_UNICODE),
            $rows,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function payment(): array
    {
        return [
            'uohId' => 'cb248e69-3e5e-4ec2-965e-b7a90f3698d2',
            'date' => '03.12.2026T18:04:27',
            'state' => ['name' => 'FINANCIAL', 'category' => 'executed'],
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
    private function salary(): array
    {
        return [
            'uohId' => 'salary-1',
            'date' => '01.12.2026T13:49',
            'state' => ['category' => 'executed'],
            'description' => 'Зарплата',
            'toResource' => ['displayedValue' => 'МИР Золотая •• 6080'],
            'correspondent' => 'ООО "СЭТЛ ТЕХ"',
            'operationAmount' => ['amount' => 87975, 'currencyCode' => 'RUB'],
            'attributes' => ['nfc' => false],
            'type' => 'payment',
            'billingAmount' => ['amount' => 126569.65, 'currencyCode' => 'RUB'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function refund(): array
    {
        return [
            'uohId' => 'refund-1',
            'date' => '23.11.2026T10:32:34',
            'state' => ['category' => 'executed'],
            'description' => 'Возврат, отмена операций',
            'toResource' => ['displayedValue' => 'МИР Золотая •• 6080'],
            'correspondent' => 'MONETKA Pasha RUS',
            'operationAmount' => ['amount' => 571.57, 'currencyCode' => 'RUB'],
            'type' => 'payment',
            'bonuses' => [
                ['currency' => 'SBER_SPASIBO', 'outcome' => 3],
                ['currency' => 'SBER_SPASIBO', 'income' => 0],
            ],
        ];
    }
}
