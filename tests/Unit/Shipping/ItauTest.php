<?php

declare(strict_types=1);

namespace EdineiValdameri\Payments\Tests\Unit\Shipping;

use DateTime;
use EdineiValdameri\Payments\Enum\Bank;
use EdineiValdameri\Payments\Enum\Finality;
use EdineiValdameri\Payments\Enum\Status;
use EdineiValdameri\Payments\Interface\Address;
use EdineiValdameri\Payments\Interface\BankAccount;
use EdineiValdameri\Payments\Interface\Payer;
use EdineiValdameri\Payments\Interface\Payment;
use EdineiValdameri\Payments\Interface\Receiver;
use EdineiValdameri\Payments\Shipping\Cnab240\Bank\Itau;
use EdineiValdameri\Payments\Tests\TestCase;
use ReflectionMethod;
use ReflectionProperty;

class ItauTest extends TestCase
{
    private Payer $payer;

    private BankAccount $account;

    private Itau $bank;

    private Address $address;

    private Receiver $receiver;

    private Payment $payment;

    private Payment $payment2;

    private string $header = '34100000      080211111111000111                    12345 000001234567 9LOREM IPSUM DOLOR SIT AMET    ITAU                                    10101202512595900000000000000                                                                     ';

    private string $headerBatch = '34100011C3001040 211111111000111                    12345 000001234567 9LOREM IPSUM DOLOR SIT AMET                                01          LOREM IPSUM                   00123APTO 123       LOREM IPSUM         12345678SP                  ';

    private string $segmentA = '3410001300001A00000034101234 000000123456 9LOREM IPSUM DOLOR SIT AMET CON0000000000000000000101012025REA00000000  00000000000000123456                    00000000000000000000000                    000000111111110001110600004                ';

    private string $segmentA2 = '3410001300002A00000034101234 000000123456 9LOREM IPSUM DOLOR SIT AMET CON0000000000000000000101012025REA00000000  00000000000000654321                    00000000000000000000000                    000000111111110001110600004                ';

    private string $trailerBatch = '34100015         000005000000000000777777000000000000000000                                                                                                                                                                                     ';

    private string $trailer = '34199999         000001000007                                                                                                                                                                                                                   ';

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = $this->createMock(BankAccount::class);
        $this->account->method('getBank')->willReturn(Bank::ITAU);
        $this->account->method('getAgency')->willReturn('12345');
        $this->account->method('getAgencyDigit')->willReturn('5');
        $this->account->method('getAccount')->willReturn('1234567');
        $this->account->method('getAccountDigit')->willReturn('9');

        $this->address = $this->createMock(Address::class);
        $this->address->method('getStreet')->willReturn('LOREM IPSUM');
        $this->address->method('getNumber')->willReturn('123');
        $this->address->method('getComplement')->willReturn('APTO 123');
        $this->address->method('getNeighborhood')->willReturn('LOREM IPSUM');
        $this->address->method('getCity')->willReturn('LOREM IPSUM');
        $this->address->method('getState')->willReturn('SP');
        $this->address->method('getZipCode')->willReturn('12345678');

        $this->payer = $this->createMock(Payer::class);
        $this->payer->method('getAccount')->willReturn($this->account);
        $this->payer->method('getAddress')->willReturn($this->address);
        $this->payer->method('getDocument')->willReturn('11111111000111');
        $this->payer->method('getName')->willReturn('LOREM IPSUM DOLOR SIT AMET    ');

        $this->bank = new Itau($this->payer);
        $this->bank->setShippingDate(new DateTime('2025-01-01 12:59:59'));

        $reflectionProperty = new ReflectionProperty($this->bank, 'endLine');
        $this->endLine = $reflectionProperty->getValue($this->bank);

        $this->receiver = $this->createMock(Receiver::class);
        $this->receiver->method('getId')->willReturn(123456789);
        $this->receiver->method('getAccount')->willReturn($this->account);
        $this->receiver->method('getAddress')->willReturn($this->address);
        $this->receiver->method('getDocument')->willReturn('11111111000111');
        $this->receiver->method('getName')->willReturn('LOREM IPSUM DOLOR SIT AMET CONSECTETUR');

        $this->payment = $this->createMock(Payment::class);
        $this->payment->method('getId')->willReturn(1);
        $this->payment->method('getReceiver')->willReturn($this->receiver);
        $this->payment->method('getDate')->willReturn(new DateTime('2025-01-01 12:59:59'));
        $this->payment->method('getFinality')->willReturn(Finality::PAGAMENTO_SALARIOS);
        $this->payment->method('getStatus')->willReturn(Status::REGISTRO);
        $this->payment->method('getAmount')->willReturn(1234.56);
        $this->payment->method('getDiscountAmount')->willReturn(1234.56);
        $this->payment->method('getInterestAmount')->willReturn(1234.56);
        $this->payment->method('getFineAmount')->willReturn(1234.56);
        $this->payment->method('getAbatementAmount')->willReturn(1234.56);

        $this->payment2 = $this->createMock(Payment::class);
        $this->payment2->method('getId')->willReturn(1);
        $this->payment2->method('getReceiver')->willReturn($this->receiver);
        $this->payment2->method('getDate')->willReturn(new DateTime('2025-01-01 12:59:59'));
        $this->payment2->method('getFinality')->willReturn(Finality::PAGAMENTO_SALARIOS);
        $this->payment2->method('getStatus')->willReturn(Status::REGISTRO);
        $this->payment2->method('getAmount')->willReturn(6543.21);
        $this->payment2->method('getDiscountAmount')->willReturn(6543.21);
        $this->payment2->method('getInterestAmount')->willReturn(6543.21);
        $this->payment2->method('getFineAmount')->willReturn(6543.21);
        $this->payment2->method('getAbatementAmount')->willReturn(6543.21);

        $this->bank->addPayment($this->payment);
        $this->bank->addPayment($this->payment2);
    }

    public function testSetClientCode()
    {
        $clientCode = '12345678901234567';
        $itau = new Itau($this->payer);
        $itau->setClientCode($clientCode);
        $reflectionMethod = new ReflectionMethod($itau, 'getClientCode');
        $this->assertEquals($clientCode, $reflectionMethod->invoke($itau));
    }

    public function testHeader()
    {
        $reflectionMethod = new ReflectionMethod($this->bank, 'header');
        $generated = $reflectionMethod->invoke($this->bank);

        $this->assertEquals($this->header, $generated);
        $this->assertEquals(240, strlen((string) $generated));
    }

    public function testHeaderBatch()
    {
        $reflectionMethod = new ReflectionMethod($this->bank, 'headerBatch');
        $generated = $reflectionMethod->invoke($this->bank);

        $this->assertEquals($this->headerBatch, $generated);
        $this->assertEquals(240, strlen((string) $generated));
    }

    public function testSegmentA()
    {
        $reflectionMethod = new ReflectionMethod($this->bank, 'segmentA');
        $generated = $reflectionMethod->invoke($this->bank, $this->payment, 1);

        $this->assertEquals($this->segmentA, $generated);
        $this->assertEquals(240, strlen((string) $generated));
    }

    public function testDetail()
    {
        $reflectionMethod = new ReflectionMethod($this->bank, 'detail');
        $generated = $reflectionMethod->invoke($this->bank, $this->payment, 1);

        $detail = $this->segmentA;

        $this->assertEquals($detail, $generated);
        $this->assertEquals(240, strlen((string) $generated));
    }

    public function testTrailerBatch()
    {
        $this->bank->generate();
        $reflectionMethod = new ReflectionMethod($this->bank, 'trailerBatch');
        $generated = $reflectionMethod->invoke($this->bank);

        $this->assertEquals($this->trailerBatch, $generated);
        $this->assertEquals(240, strlen((string) $generated));
    }

    public function testTrailer()
    {
        $exclusiveTrailer = '34199999         000001000005                                                                                                                                                                                                                   ';
        $reflectionMethod = new ReflectionMethod($this->bank, 'trailer');
        $generated = $reflectionMethod->invoke($this->bank);

        $this->assertEquals($exclusiveTrailer, $generated);
        $this->assertEquals(240, strlen((string) $generated));
    }

    public function testGenerate()
    {
        $generated = $this->bank->generate();

        $expected = $this->header .
            $this->endLine .
            $this->headerBatch .
            $this->endLine .
            $this->segmentA .
            $this->endLine .
            $this->segmentA2 .
            $this->endLine .
            $this->trailerBatch .
            $this->endLine .
            $this->trailer .
            $this->endLine;

        $this->assertEquals($expected, $generated);
        $this->assertEquals(1452, strlen((string) $generated));
    }

    public function testGetFinality()
    {
        $reflectionMethod = new ReflectionMethod($this->bank, 'getFinality');

        $this->assertEquals('00001', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_IMPOSTOS_E_TAXAS));
        $this->assertEquals('00002', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_CONCESSIONARIAS));
        $this->assertEquals('00003', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_DIVIDENDENDOS));
        $this->assertEquals('00004', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_SALARIOS));
        $this->assertEquals('00005', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_FORNECEDORES));
        $this->assertEquals('00006', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_HONORARIOS));
        $this->assertEquals('00007', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_ALUGUEIS_E_CONDOMINIOS));
        $this->assertEquals('00008', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_DUPLICATAS_E_TITULOS));
        $this->assertEquals('00009', $reflectionMethod->invoke($this->bank, Finality::PAGAMENTO_MENSALIDADE_ESCOLAR));
        $this->assertEquals('00010', $reflectionMethod->invoke($this->bank, Finality::CREDITO_CONTA));
    }

    public function testStatus()
    {
        $reflectionMethod = new ReflectionMethod($this->bank, 'getStatus');

        $this->assertEquals('517', $reflectionMethod->invoke($this->bank, Status::ALTERACAO));
        $this->assertEquals('999', $reflectionMethod->invoke($this->bank, Status::BAIXA));
        $this->assertEquals('519', $reflectionMethod->invoke($this->bank, Status::ALTERACAO_DATA));
        $this->assertEquals('000', $reflectionMethod->invoke($this->bank, Status::REGISTRO));
    }

    public function testAddPayment()
    {
        $this->assertEquals(2, count($this->bank->getPayments()));
        $this->assertNotEmpty($this->bank->getPayments());
        $this->assertContains($this->payment, $this->bank->getPayments());
    }
}
