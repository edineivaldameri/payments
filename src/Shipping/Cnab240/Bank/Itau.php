<?php

declare(strict_types=1);

namespace EdineiValdameri\Payments\Shipping\Cnab240\Bank;

use EdineiValdameri\Payments\Enum\Bank;
use EdineiValdameri\Payments\Enum\Status;
use EdineiValdameri\Payments\Helper\Useful;
use EdineiValdameri\Payments\Interface\Payer;
use EdineiValdameri\Payments\Interface\Payment;
use EdineiValdameri\Payments\Shipping\Cnab240\AbstractShipping;
use EdineiValdameri\Payments\ValueObject\Field;
use EdineiValdameri\Payments\ValueObject\Header;
use EdineiValdameri\Payments\ValueObject\HeaderBatch;
use EdineiValdameri\Payments\ValueObject\Segment;
use EdineiValdameri\Payments\ValueObject\Trailer;
use EdineiValdameri\Payments\ValueObject\TrailerBatch;
use InvalidArgumentException;

class Itau extends AbstractShipping
{
    protected array $wallets = [''];

    protected string $endLine = "\r\n";

    private string $clientCode;

    public function __construct(Payer $payer)
    {
        parent::__construct($payer);
        $this->bank = Bank::ITAU;
    }

    public function setClientCode(string $clientCode): void
    {
        $this->clientCode = $clientCode;
    }

    /**
     * Gera o arquivo do zero a cada chamada: o total e a sequência do lote não acumulam.
     */
    public function generate(): string
    {
        $this->amount = 0.00;
        $this->batchSequence = 1;

        return parent::generate();
    }

    protected function header(): string
    {
        $header = new Header();
        $header->addField(new Field(1, 3, $this->bank->value));
        $header->addField(new Field(4, 7, '0000'));
        $header->addField(new Field(8, 8, '0'));
        $header->addField(new Field(9, 14));
        $header->addField(new Field(15, 17, '080'));
        $header->addField(new Field(18, 18, strlen(Useful::onlyNumbers($this->payer->getDocument())) === 14 ? '2' : '1'));
        $header->addField(new Field(19, 32, Useful::formatCnab('9', Useful::onlyNumbers($this->payer->getDocument()), 14)));
        $header->addField(new Field(33, 52));
        $header->addField(new Field(53, 57, Useful::formatCnab('9', $this->payer->getAccount()->getAgency(), 5)));
        $header->addField(new Field(58, 58));
        $header->addField(new Field(59, 70, Useful::formatCnab('9', $this->payer->getAccount()->getAccount(), 12)));
        $header->addField(new Field(71, 71));
        $header->addField(new Field(72, 72, $this->payer->getAccount()->getAccountDigit()));
        $header->addField(new Field(73, 102, Useful::formatCnab('X', $this->payer->getName(), 30)));
        $header->addField(new Field(103, 132, Useful::formatCnab('X', $this->bank->name, 30)));
        $header->addField(new Field(133, 142));
        $header->addField(new Field(143, 143, '1'));
        $header->addField(new Field(144, 151, $this->shippingDate->format('dmY')));
        $header->addField(new Field(152, 157, $this->shippingDate->format('His')));
        $header->addField(new Field(158, 166, '000000000'));
        $header->addField(new Field(167, 171, '00000'));
        $header->addField(new Field(172, 240));

        return $header->generate();
    }

    protected function headerBatch(): string
    {
        $headerBatch = new HeaderBatch();
        $headerBatch->addField(new Field(1, 3, Useful::formatCnab('9', $this->bank->value, 3)));
        $headerBatch->addField(new Field(4, 7, '0001'));
        $headerBatch->addField(new Field(8, 8, '1'));
        $headerBatch->addField(new Field(9, 9, 'C'));
        $headerBatch->addField(new Field(10, 11, '30'));
        $headerBatch->addField(new Field(12, 13, '01'));
        $headerBatch->addField(new Field(14, 16, '040'));
        $headerBatch->addField(new Field(17, 17));
        $headerBatch->addField(new Field(18, 18, strlen(Useful::onlyNumbers($this->payer->getDocument())) === 14 ? '2' : '1'));
        $headerBatch->addField(new Field(19, 32, Useful::formatCnab('9', Useful::onlyNumbers($this->payer->getDocument()), 14)));
        $headerBatch->addField(new Field(33, 36));
        $headerBatch->addField(new Field(37, 52));
        $headerBatch->addField(new Field(53, 57, Useful::formatCnab('9', $this->payer->getAccount()->getAgency(), 5)));
        $headerBatch->addField(new Field(58, 58));
        $headerBatch->addField(new Field(59, 70, Useful::formatCnab('9', $this->payer->getAccount()->getAccount(), 12)));
        $headerBatch->addField(new Field(71, 71));
        $headerBatch->addField(new Field(72, 72, $this->payer->getAccount()->getAccountDigit()));
        $headerBatch->addField(new Field(73, 102, Useful::formatCnab('X', $this->payer->getName(), 30)));
        $headerBatch->addField(new Field(103, 132));
        $headerBatch->addField(new Field(133, 142));
        $headerBatch->addField(new Field(143, 172, Useful::formatCnab('X', $this->payer->getAddress()->getStreet(), 30)));
        $headerBatch->addField(new Field(173, 177, Useful::formatCnab('9', Useful::onlyNumbers($this->payer->getAddress()->getNumber()), 5)));
        $headerBatch->addField(new Field(178, 192, Useful::formatCnab('X', $this->payer->getAddress()->getComplement(), 15)));
        $headerBatch->addField(new Field(193, 212, Useful::formatCnab('X', $this->payer->getAddress()->getCity(), 20)));
        $headerBatch->addField(new Field(213, 217, Useful::formatCnab('9', Useful::onlyNumbers($this->payer->getAddress()->getZipCode()), 5)));
        $headerBatch->addField(new Field(218, 220, Useful::formatCnab('9', Useful::onlyNumbers(substr($this->payer->getAddress()->getZipCode(), -3)), 3)));
        $headerBatch->addField(new Field(221, 222, Useful::formatCnab('X', $this->payer->getAddress()->getState(), 2)));
        $headerBatch->addField(new Field(223, 230));
        $headerBatch->addField(new Field(231, 240));

        return $headerBatch->generate();
    }

    protected function detail(Payment $payment): string
    {
        $detail = $this->segmentA($payment, $this->batchSequence);
        $this->batchSequence++;

        return $detail;
    }

    protected function trailerBatch(): string
    {
        $trailerBatch = new TrailerBatch();
        $trailerBatch->addField(new Field(1, 3, Useful::formatCnab('9', $this->bank->value, 3)));
        $trailerBatch->addField(new Field(4, 7, '0001'));
        $trailerBatch->addField(new Field(8, 8, '5'));
        $trailerBatch->addField(new Field(9, 17));
        $trailerBatch->addField(new Field(18, 23, Useful::formatCnab('9', (string) ($this->batchSequence + 1), 6)));
        $trailerBatch->addField(new Field(24, 41, Useful::formatCnab('9', (string) $this->amount, 18, 2)));
        $trailerBatch->addField(new Field(42, 59, '000000000000000000'));
        $trailerBatch->addField(new Field(60, 230));
        $trailerBatch->addField(new Field(231, 240));

        return $trailerBatch->generate();
    }

    protected function trailer(): string
    {
        $trailer = new Trailer();
        $trailer->addField(new Field(1, 3, Useful::formatCnab('9', $this->bank->value, 3)));
        $trailer->addField(new Field(4, 7, '9999'));
        $trailer->addField(new Field(8, 8, '9'));
        $trailer->addField(new Field(9, 17));
        $trailer->addField(new Field(18, 23, Useful::formatCnab('9', '1', 6)));
        $trailer->addField(new Field(24, 29, Useful::formatCnab('9', (string) ($this->batchSequence + 3), 6)));
        $trailer->addField(new Field(30, 240));

        return $trailer->generate();
    }

    private function segmentA(Payment $payment, int $sequence): string
    {
        $this->validateReceiverAccount($payment);

        $segment = new Segment();
        $segment->addField(new Field(1, 3, Useful::formatCnab('9', $this->bank->value, 3)));
        $segment->addField(new Field(4, 7, '0001'));
        $segment->addField(new Field(8, 8, '3'));
        $segment->addField(new Field(9, 13, Useful::formatCnab('9', (string) $sequence, 5)));
        $segment->addField(new Field(14, 14, 'A'));
        $segment->addField(new Field(15, 17, $this->getStatus($payment->getStatus())));
        $segment->addField(new Field(18, 20, '000'));
        $segment->addField(new Field(21, 23, Useful::formatCnab('9', $payment->getReceiver()->getAccount()->getBank()->value, 3)));
        $segment->addField(new Field(24, 24, '0'));
        $segment->addField(new Field(25, 28, Useful::formatCnab('9', Useful::onlyNumbers($payment->getReceiver()->getAccount()->getAgency()), 4)));
        $segment->addField(new Field(29, 29));
        $segment->addField(new Field(30, 35, '000000'));
        $segment->addField(new Field(36, 41, Useful::formatCnab('9', Useful::onlyNumbers($payment->getReceiver()->getAccount()->getAccount()), 6)));
        $segment->addField(new Field(42, 42));
        $segment->addField(new Field(43, 43, Useful::formatCnab('9', $payment->getReceiver()->getAccount()->getAccountDigit(), 1)));
        $segment->addField(new Field(44, 73, Useful::formatCnab('X', $payment->getReceiver()->getName(), 30)));
        $segment->addField(new Field(74, 93, Useful::formatCnab('9', (string) $payment->getId(), 20)));
        $segment->addField(new Field(94, 101, $payment->getDate()->format('dmY')));
        $segment->addField(new Field(102, 104, 'REA'));
        $segment->addField(new Field(105, 112, '00000000'));
        $segment->addField(new Field(113, 114));
        $segment->addField(new Field(115, 119, '00000'));
        $segment->addField(new Field(120, 134, Useful::formatCnab('9', (string) $payment->getAmount(), 15, 2)));
        $segment->addField(new Field(135, 149));
        $segment->addField(new Field(150, 154));
        $segment->addField(new Field(155, 162, '00000000'));
        $segment->addField(new Field(163, 177, '000000000000000'));
        $segment->addField(new Field(178, 197));
        $segment->addField(new Field(198, 203, '000000'));
        $segment->addField(new Field(204, 217, Useful::formatCnab('9', Useful::onlyNumbers($payment->getReceiver()->getDocument()), 14)));
        // Status do funcionário (nota 30): 21 = efetivo privado, para salário (tipo 30) com crédito em conta Itaú (forma 01).
        $segment->addField(new Field(218, 219, '21'));
        // Finalidade da TED: só vale para TED; o lote é crédito em conta Itaú.
        $segment->addField(new Field(220, 224));
        $segment->addField(new Field(225, 229));
        // Aviso ao favorecido: 0 = não emite.
        $segment->addField(new Field(230, 230, '0'));
        $segment->addField(new Field(231, 240));

        return $segment->generate();
    }

    private function getStatus(Status $status): string
    {
        return match ($status) {
            Status::ALTERACAO => '517',
            Status::BAIXA => '999',
            Status::ALTERACAO_DATA => '519',
            default => '000',
        };
    }

    /**
     * O lote é de crédito em conta corrente no Itaú (forma 01): favorecido de outro banco ou agência/conta
     * fora do tamanho do layout não podem ir no arquivo, senão o crédito cai em outra conta ou é rejeitado.
     */
    private function validateReceiverAccount(Payment $payment): void
    {
        $receiver = $payment->getReceiver();
        $account = $receiver->getAccount();

        if ($account->getBank() !== Bank::ITAU) {
            throw new InvalidArgumentException("A conta de {$receiver->getName()} não é do Itaú.");
        }

        $agency = Useful::onlyNumbers($account->getAgency());
        $number = Useful::onlyNumbers($account->getAccount());
        $digit = Useful::onlyNumbers($account->getAccountDigit());

        if ($agency === '' || strlen($agency) > 4) {
            throw new InvalidArgumentException("A agência de {$receiver->getName()} tem que ter até 4 dígitos.");
        }

        if ($number === '' || strlen($number) > 6) {
            throw new InvalidArgumentException("A conta de {$receiver->getName()} tem que ter até 6 dígitos, sem o dígito verificador.");
        }

        if (strlen($digit) !== 1) {
            throw new InvalidArgumentException("O dígito da conta de {$receiver->getName()} tem que ter 1 número.");
        }
    }

    private function getClientCode(): string // @phpstan-ignore-line
    {
        return $this->clientCode;
    }
}
