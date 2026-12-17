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

    private BankAccount $receiverAccount;

    private Itau $bank;

    private Address $address;

    private Receiver $receiver;

    private Payment $payment;

    private Payment $payment2;

    private string $header = '34100000      080211111111000111                    12345 000001234567 9LOREM IPSUM DOLOR SIT AMET    ITAU                                    10101202512595900000000000000                                                                     ';

    private string $headerBatch = '34100011C3001040 211111111000111                    12345 000001234567 9LOREM IPSUM DOLOR SIT AMET                                            LOREM IPSUM                   00123APTO 123       LOREM IPSUM         12345678SP                  ';

    private string $segmentA = '3410001300001A00000034101234 000000012345 9LOREM IPSUM DOLOR SIT AMET CON0000000000000000000101012025REA00000000  00000000000000123456                    00000000000000000000000                    0000001111111100011121          0          ';

    private string $segmentA2 = '3410001300002A00000034101234 000000012345 9LOREM IPSUM DOLOR SIT AMET CON0000000000000000000101012025REA00000000  00000000000000654321                    00000000000000000000000                    0000001111111100011121          0          ';

    private string $trailerBatch = '34100015         000004000000000000777777000000000000000000                                                                                                                                                                                     ';

    private string $trailer = '34199999         000001000006                                                                                                                                                                                                                   ';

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

        // Conta do favorecido no Itaú: agência de 4 dígitos e conta de 5, mais o dígito.
        $this->receiverAccount = $this->createMock(BankAccount::class);
        $this->receiverAccount->method('getBank')->willReturn(Bank::ITAU);
        $this->receiverAccount->method('getAgency')->willReturn('1234');
        $this->receiverAccount->method('getAgencyDigit')->willReturn(null);
        $this->receiverAccount->method('getAccount')->willReturn('12345');
        $this->receiverAccount->method('getAccountDigit')->willReturn('9');

        $this->receiver = $this->createMock(Receiver::class);
        $this->receiver->method('getId')->willReturn(123456789);
        $this->receiver->method('getAccount')->willReturn($this->receiverAccount);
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
        $exclusiveTrailer = '34199999         000001000004                                                                                                                                                                                                                   ';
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

    public function testGenerateTwiceReturnsSameFile()
    {
        $this->assertEquals($this->bank->generate(), $this->bank->generate());
    }

    public static function invalidReceiverAccounts(): array
    {
        return [
            'outro banco' => [Bank::BRADESCO, '1234', '12345', '9', 'não é do Itaú'],
            'agência com 5 dígitos' => [Bank::ITAU, '12345', '12345', '9', 'agência'],
            'conta com 7 dígitos' => [Bank::ITAU, '1234', '1234567', '9', 'tem que ter até 6 dígitos'],
            'conta sem dígito' => [Bank::ITAU, '1234', '12345', '', 'dígito da conta'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidReceiverAccounts')]
    public function testInvalidReceiverAccountThrows(Bank $bank, string $agency, string $number, string $digit, string $message)
    {
        $account = $this->createMock(BankAccount::class);
        $account->method('getBank')->willReturn($bank);
        $account->method('getAgency')->willReturn($agency);
        $account->method('getAccount')->willReturn($number);
        $account->method('getAccountDigit')->willReturn($digit);

        $receiver = $this->createMock(Receiver::class);
        $receiver->method('getAccount')->willReturn($account);
        $receiver->method('getName')->willReturn('FULANO');

        $payment = $this->createMock(Payment::class);
        $payment->method('getReceiver')->willReturn($receiver);
        $payment->method('getDate')->willReturn(new DateTime('2025-01-01'));
        $payment->method('getStatus')->willReturn(Status::REGISTRO);

        $itau = new Itau($this->payer);
        $itau->setShippingDate(new DateTime('2025-01-01'));
        $itau->addPayment($payment);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $itau->generate();
    }
}
