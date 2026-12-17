<?php

declare(strict_types=1);

namespace EdineiValdameri\Payments\Receipt\Cnab240\Bank;

use EdineiValdameri\Payments\Enum\Bank;
use EdineiValdameri\Payments\Enum\Status;
use EdineiValdameri\Payments\Interface\Payer;
use EdineiValdameri\Payments\Receipt\Cnab240\AbstractReceipt;
use EdineiValdameri\Payments\Receipt\Cnab240\Detail;

/**
 * Retorno SISPAG CNAB 240 do Itaú (pagamentos por crédito em conta).
 */
class Itau extends AbstractReceipt
{
    protected string $endLine = "\r";

    /**
     * Ocorrências do retorno (nota 8 do layout SISPAG).
     *
     * @var array<string, string>
     */
    private array $occurrences = [
        '00' => 'PAGAMENTO EFETUADO',
        'AE' => 'DATA DE PAGAMENTO ALTERADA',
        'AG' => 'NÚMERO DO LOTE INVÁLIDO',
        'AH' => 'NÚMERO SEQUENCIAL DO REGISTRO NO LOTE INVÁLIDO',
        'AI' => 'PRODUTO DEMONSTRATIVO DE PAGAMENTO NÃO CONTRATADO',
        'AJ' => 'TIPO DE MOVIMENTO INVÁLIDO',
        'AL' => 'CÓDIGO DO BANCO FAVORECIDO INVÁLIDO',
        'AM' => 'AGÊNCIA DO FAVORECIDO INVÁLIDA',
        'AN' => 'CONTA CORRENTE DO FAVORECIDO INVÁLIDA',
        'AO' => 'NOME DO FAVORECIDO INVÁLIDO',
        'AP' => 'DATA DE PAGAMENTO / DATA DE VALIDADE / HORA DE LANÇAMENTO / ARRECADAÇÃO / APURAÇÃO INVÁLIDA',
        'AQ' => 'QUANTIDADE DE REGISTROS MAIOR QUE 999999',
        'AR' => 'VALOR ARRECADADO / LANÇAMENTO INVÁLIDO',
        'BC' => 'NOSSO NÚMERO INVÁLIDO',
        'BD' => 'PAGAMENTO AGENDADO',
        'BE' => 'PAGAMENTO AGENDADO COM FORMA ALTERADA PARA OP',
        'BI' => 'CNPJ / CPF DO FAVORECIDO NO SEGMENTO J-52 OU B INVÁLIDO / DOCUMENTO FAVORECIDO INVÁLIDO PIX',
        'BL' => 'VALOR DA PARCELA INVÁLIDO',
        'CD' => 'CNPJ / CPF INFORMADO DIVERGENTE DO CADASTRADO',
        'CE' => 'PAGAMENTO CANCELADO',
        'CF' => 'VALOR DO DOCUMENTO INVÁLIDO / VALOR DIVERGENTE DO QR CODE',
        'CG' => 'VALOR DO ABATIMENTO INVÁLIDO',
        'CH' => 'VALOR DO DESCONTO INVÁLIDO',
        'CI' => 'CNPJ / CPF / IDENTIFICADOR / INSCRIÇÃO ESTADUAL / INSCRIÇÃO NO CAD / ICMS INVÁLIDO',
        'CJ' => 'VALOR DA MULTA INVÁLIDO',
        'CK' => 'TIPO DE INSCRIÇÃO INVÁLIDA',
        'CL' => 'VALOR DO INSS INVÁLIDO',
        'CM' => 'VALOR DO COFINS INVÁLIDO',
        'CN' => 'CONTA NÃO CADASTRADA',
        'CO' => 'VALOR DE OUTRAS ENTIDADES INVÁLIDO',
        'CP' => 'CONFIRMAÇÃO DE OP CUMPRIDA',
        'CQ' => 'SOMA DAS FATURAS DIFERE DO PAGAMENTO',
        'CR' => 'VALOR DO CSLL INVÁLIDO',
        'CS' => 'DATA DE VENCIMENTO DA FATURA INVÁLIDA',
        'D0' => 'FINALIDADE DO HOLERITE INVÁLIDA',
        'D1' => 'MÊS DE COMPETENCIA DO HOLERITE INVÁLIDA',
        'D2' => 'DIA DA COMPETENCIA DO HOLETITE INVÁLIDA',
        'D3' => 'CENTRO DE CUSTO INVÁLIDO',
        'D4' => 'CAMPO NUMÉRICO DA FUNCIONAL INVÁLIDO',
        'D5' => 'DATA INÍCIO DE FÉRIAS NÃO NUMÉRICA',
        'D6' => 'DATA INÍCIO DE FÉRIAS INCONSISTENTE',
        'D7' => 'DATA FIM DE FÉRIAS NÃO NUMÉRICO',
        'D8' => 'DATA FIM DE FÉRIAS INCONSISTENTE',
        'D9' => 'NÚMERO DE DEPENDENTES IR INVÁLIDO',
        'DA' => 'NÚMERO DE DEPEND. SALÁRIO FAMILIA INVALIDO',
        'DB' => 'NÚMERO DE HORAS SEMANAIS INVÁLIDO',
        'DC' => 'SALÁRIO DE CONTRIBUIÇÃO INSS INVÁLIDO',
        'DD' => 'SALÁRIO DE CONTRIBUIÇÃO FGTS INVÁLIDO',
        'DE' => 'VALOR TOTAL DOS PROVENTOS INVÁLIDO',
        'DF' => 'VALOR TOTAL DOS DESCONTOS INVÁLIDO',
        'DG' => 'VALOR LÍQUIDO NÃO NUMÉRICO',
        'DH' => 'VALOR LIQ. INFORMADO DIFERE DO CALCULADO',
        'DI' => 'VALOR DO SALÁRIO-BASE INVÁLIDO',
        'DJ' => 'BASE DE CÁLCULO IRRF INVÁLIDA',
        'DK' => 'BASE DE CÁLCULO FGTS INVÁLIDA',
        'DL' => 'FORMA DE PAGAMENTO INCOMPATÍVEL COM HOLERITE',
        'DM' => 'E-MAIL DO FAVORECIDO INVÁLIDO',
        'DV' => 'DOC / TED DEVOLVIDO PELO BANCO FAVORECIDO',
        'E0' => 'TIPO DE MOVIMENTO HOLERITE INVÁLIDO',
        'E1' => 'VALOR 01 DO HOLERITE / INFORME INVÁLIDO',
        'E2' => 'VALOR 02 DO HOLERITE / INFORME INVÁLIDO',
        'E3' => 'VALOR 03 DO HOLERITE / INFORME INVÁLIDO',
        'E4' => 'VALOR 04 DO HOLERITE / INFORME INVÁLIDO',
        'EM' => 'CONFIRMAÇÃO DE OP EMITIDA',
        'EX' => 'DEVOLUÇÃO DE OP NÃO SACADA PELO FAVORECIDO',
        'FC' => 'PAGAMENTO EFETUADO ATRAVÉS DE FINANCIAMENTO COMPROR',
        'FD' => 'PAGAMENTO EFETUADO ATRAVÉS DE FINANCIAMENTO DESCOMPROR',
        'HA' => 'ERRO NO LOTE',
        'HM' => 'ERRO NO REGISTRO HEADER DE ARQUIVO',
        'IB' => 'VALOR DO DOCUMENTO INVÁLIDO',
        'IC' => 'VALOR DO ABATIMENTO INVÁLIDO',
        'ID' => 'VALOR DO DESCONTO INVÁLIDO',
        'IE' => 'VALOR DA MORA INVÁLIDO',
        'IF' => 'VALOR DA MULTA INVÁLIDO',
        'IG' => 'VALOR DA DEDUÇÃO INVÁLIDO',
        'IH' => 'VALOR DO ACRÉSCIMO INVÁLIDO',
        'II' => 'DATA DE VENCIMENTO INVÁLIDA / QR CODE EXPIRADO',
        'IJ' => 'COMPETÊNCIA / PERÍODO REFERÊNCIA / PARCELA INVÁLIDA',
        'IK' => 'TRIBUTO NÃO LIQUIDÁVEL VIA SISPAG OU NÃO CONVENIADO COM ITAÚ',
        'IL' => 'CÓDIGO DE PAGAMENTO / EMPRESA /RECEITA INVÁLIDO',
        'IM' => 'TIPO X FORMA NÃO COMPATÍVEL',
        'IN' => 'BANCO/AGÊNCIA NÃO CADASTRADOS',
        'IO' => 'DAC / VALOR / COMPETÊNCIA / IDENTIFICADOR DO LACRE INVÁLIDO / IDENTIFICAÇÃO DO QR CODE INVÁLIDO',
        'IP' => 'DAC DO CÓDIGO DE BARRAS INVÁLIDO / ERRO NA VALIDAÇÃO DO QR CODE',
        'IQ' => 'DÍVIDA ATIVA OU NÚMERO DE ETIQUETA INVÁLIDO',
        'IR' => 'PAGAMENTO ALTERADO',
        'IS' => 'CONCESSIONÁRIA NÃO CONVENIADA COM ITAÚ',
        'IT' => 'VALOR DO TRIBUTO INVÁLIDO',
        'IU' => 'VALOR DA RECEITA BRUTA ACUMULADA INVÁLIDO',
        'IV' => 'NÚMERO DO DOCUMENTO ORIGEM / REFERÊNCIA INVÁLIDO',
        'IX' => 'CÓDIGO DO PRODUTO INVÁLIDO',
        'LA' => 'DATA DE PAGAMENTO DE UM LOTE ALTERADA',
        'LC' => 'LOTE DE PAGAMENTOS CANCELADO',
        'NA' => 'PAGAMENTO CANCELADO POR FALTA DE AUTORIZAÇÃO',
        'NB' => 'IDENTIFICAÇÃO DO TRIBUTO INVÁLIDA',
        'NC' => 'EXERCÍCIO (ANO BASE) INVÁLIDO',
        'ND' => 'CÓDIGO RENAVAM NÃO ENCONTRADO/INVÁLIDO',
        'NE' => 'UF INVÁLIDA',
        'NF' => 'CÓDIGO DO MUNICÍPIO INVÁLIDO',
        'NG' => 'PLACA INVÁLIDA',
        'NH' => 'OPÇÃO/PARCELA DE PAGAMENTO INVÁLIDA',
        'NI' => 'TRIBUTO JÁ FOI PAGO OU ESTÁ VENCIDO',
        'NR' => 'OPERAÇÃO NÃO REALIZADA',
        'RJ' => 'REGISTRO REJEITADO',
        'TA' => 'LOTE NÃO ACEITO - TOTAIS DO LOTE COM DIFERENÇA',
        'TI' => 'TITULARIDADE INVÁLIDA',
        'X1' => 'FORMA INCOMPATÍVEL COM LAYOUT 010',
        'X2' => 'NÚMERO DA NOTA FISCAL INVÁLIDO',
        'X3' => 'IDENTIFICADOR DE NF/CNPJ INVÁLIDO',
        'X4' => 'FORMA 32 INVÁLIDA',
    ];

    /**
     * Pagamento efetuado fica liquidado; agendado continua como registro (aguarda a data); o resto foi
     * rejeitado ou cancelado.
     *
     * @var array<string, Status>
     */
    private array $statusByOccurrence = [
        '00' => Status::LIQUIDADO,
        'BD' => Status::REGISTRO,
        'BE' => Status::REGISTRO,
    ];

    public function __construct(
        Payer $payer,
        mixed $file,
    ) {
        parent::__construct($payer, $file);
        $this->bank = Bank::ITAU;
        $this->payments = collect(); // @phpstan-ignore-line
    }

    public function processHeader(string $data): void
    {
    }

    public function processHeaderBatch(string $data): void
    {
    }

    public function processDetail(string $data): void
    {
        // O retorno do crédito em conta só traz o segmento A; complementos (B etc.) não mudam a situação.
        if ($this->getValue(14, 14, $data)->getValue() === 'A') {
            $this->processDetailSegmentA($data);
        }
    }

    public function processTrailerBatch(string $data): void
    {
    }

    public function processTrailer(string $data): void
    {
    }

    private function processDetailSegmentA(string $data): void
    {
        $detail = new Detail();
        $detail->setId((int) $this->getValue(74, 93, $data)->getValue());

        // Até cinco ocorrências de dois caracteres; a primeira define a situação.
        $codes = array_values(array_filter(
            str_split(trim($this->getValue(231, 240, $data)->getValue()), 2),
            fn (string $code): bool => trim($code) !== '',
        ));
        $first = $codes[0] ?? '';

        $detail->setOccurrence(implode(' ', $codes));
        $detail->setMessage(implode('; ', array_map(
            fn (string $code): string => $this->occurrences[$code] ?? "OCORRÊNCIA {$code} NÃO ENCONTRADA",
            $codes,
        )));
        $detail->setStatus($this->statusByOccurrence[$first] ?? Status::CANCELADO);

        $this->addPayment($detail);
    }
}
