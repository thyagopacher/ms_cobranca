<?php

use App\Services\CobrancaCsvParser;
use App\Services\CobrancaEmailMessage;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;

/**
 * Testes unitários da lógica pura de cobrança (parser do CSV e
 * mensagem do e-mail), sem banco, fila ou framework.
 */
class CobrancaCsvParserTest extends PhpUnitTestCase
{
    public function testParseIgnoraCabecalhoEMapeiaColunas()
    {
        $csv = "name,governmentId,email,debtAmount,debtDueDate,debtId\n"
            . "Maria Silva,12345678901,maria@example.com,150.75,2023-11-10,uuid-1";

        $cobrancas = CobrancaCsvParser::parse($csv);

        $this->assertCount(1, $cobrancas);
        $this->assertSame('Maria Silva', $cobrancas[0]['name']);
        $this->assertSame('12345678901', $cobrancas[0]['governmentId']);
        $this->assertSame('maria@example.com', $cobrancas[0]['email']);
        $this->assertSame(150.75, $cobrancas[0]['debtAmount']);
        $this->assertSame('2023-11-10', $cobrancas[0]['debtDueDate']);
        $this->assertSame('uuid-1', $cobrancas[0]['debtId']);
    }

    public function testParseConverteDebtAmountParaFloat()
    {
        $cobranca = CobrancaCsvParser::parseLine(
            'Joao Souza,98765432100,joao@example.com,200,2023-12-01,uuid-2'
        );

        $this->assertIsFloat($cobranca['debtAmount']);
        $this->assertSame(200.0, $cobranca['debtAmount']);
    }

    public function testParseIgnoraLinhasVaziasSemNome()
    {
        $csv = "name,governmentId,email,debtAmount,debtDueDate,debtId\n"
            . "Maria Silva,12345678901,maria@example.com,150.75,2023-11-10,uuid-1\n"
            . "\n"
            . ",12345678901,sem-nome@example.com,10,2023-11-10,uuid-2\n";

        $cobrancas = CobrancaCsvParser::parse($csv);

        $this->assertCount(1, $cobrancas);
        $this->assertSame('Maria Silva', $cobrancas[0]['name']);
        $this->assertNull(CobrancaCsvParser::parseLine(''));
    }

    public function testParseSoComCabecalhoRetornaVazio()
    {
        $csv = 'name,governmentId,email,debtAmount,debtDueDate,debtId';

        $this->assertSame([], CobrancaCsvParser::parse($csv));
        $this->assertSame([], CobrancaCsvParser::lines($csv));
    }

    public function testMensagemDeEmailMantemAssuntoECorpo()
    {
        $mensagem = CobrancaEmailMessage::build([
            'name' => 'Maria Silva',
            'email' => 'maria@example.com',
            'debtAmount' => 150.75,
            'debtDueDate' => '2023-11-10',
        ]);

        $this->assertSame('maria@example.com', $mensagem['to']);
        $this->assertSame('Cobrança vencendo em alguns dias', $mensagem['subject']);
        $this->assertSame(
            'Olá Maria Silva seu titulo esta vencido desde o dia 10/11/2023 no valor de R$ 150.75',
            $mensagem['message']
        );
    }
}
