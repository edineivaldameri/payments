<?php

declare(strict_types=1);

namespace EdineiValdameri\Payments\Tests\Unit\Receipt;

use EdineiValdameri\Payments\Enum\Status;
use EdineiValdameri\Payments\Interface\Payer;
use EdineiValdameri\Payments\Receipt\Cnab240\Bank\Itau;
use EdineiValdameri\Payments\Receipt\Cnab240\Detail;
use EdineiValdameri\Payments\Tests\TestCase;

class ItauTest extends TestCase
{
    private Payer $payer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payer = $this->createMock(Payer::class);
    }

    public function testProcess()
    {
        $file = implode("\r\n", [
            $this->line('34100000      080211111111000111                    12345 000001234567 9LOREM IPSUM DOLOR SIT AMET    BANCO ITAU SA                           20101202512595900000000000000'),
            $this->line('34100011C3001040 211111111000111                    12345 000001234567 9LOREM IPSUM DOLOR SIT AMET'),
            $this->segmentA(1, 11, '00'),
            $this->segmentA(2, 12, 'BD'),
            $this->segmentA(3, 13, 'ANAM'),
            $this->segmentA(4, 14, 'ZZ'),
            $this->line('34100015         000006000000000000777777000000000000000000'),
            $this->line('34199999         000001000008'),
        ]) . "\r\n";

        $itau = new Itau($this->payer, $file);
        $itau->process();

        /** @var list<Detail> $payments */
        $payments = $itau->getPayments()->values()->all();

        $this->assertCount(4, $payments);

        $this->assertEquals(11, $payments[0]->getId());
        $this->assertEquals(Status::LIQUIDADO, $payments[0]->getStatus());
        $this->assertEquals('00', $payments[0]->getOccurrence());
        $this->assertEquals('PAGAMENTO EFETUADO', $payments[0]->getMessage());

        $this->assertEquals(12, $payments[1]->getId());
        $this->assertEquals(Status::REGISTRO, $payments[1]->getStatus());
        $this->assertEquals('PAGAMENTO AGENDADO', $payments[1]->getMessage());

        $this->assertEquals(13, $payments[2]->getId());
        $this->assertEquals(Status::CANCELADO, $payments[2]->getStatus());
        $this->assertEquals('AN AM', $payments[2]->getOccurrence());
        $this->assertEquals('CONTA CORRENTE DO FAVORECIDO INVÁLIDA; AGÊNCIA DO FAVORECIDO INVÁLIDA', $payments[2]->getMessage());

        $this->assertEquals(Status::CANCELADO, $payments[3]->getStatus());
        $this->assertEquals('OCORRÊNCIA ZZ NÃO ENCONTRADA', $payments[3]->getMessage());
    }

    public function testIgnoresOtherSegments()
    {
        $segmentB = substr_replace($this->segmentA(2, 15, '00'), 'B', 13, 1);
        $file = $this->segmentA(1, 15, '00') . "\r\n" . $segmentB . "\r\n";

        $itau = new Itau($this->payer, $file);
        $itau->process();

        $this->assertCount(1, $itau->getPayments());
    }

    private function segmentA(int $sequence, int $id, string $occurrences): string
    {
        $line = '3410001300001A00000034101234 000000012345 9LOREM IPSUM DOLOR SIT AMET CON0000000000000000000101012025REA00000000  00000000000000123456';
        $line = substr_replace($line, sprintf('%05d', $sequence), 8, 5);
        $line = substr_replace($line, sprintf('%020d', $id), 73, 20);

        return substr_replace($this->line($line), str_pad($occurrences, 10), 230, 10);
    }

    private function line(string $content): string
    {
        return str_pad($content, 240);
    }
}
