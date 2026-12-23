<?php

namespace App\Services;

/**
 * CobrancaCsvParser
 *
 * Lógica pura de leitura do CSV de cobranças, extraída do
 * CobrancaService sem mudar o comportamento: a primeira linha é o
 * cabeçalho e é descartada, as colunas são separadas por vírgula na
 * ordem name,governmentId,email,debtAmount,debtDueDate,debtId e
 * linhas sem nome são ignoradas.
 *
 * @author Thyago H. Pacher <thyago.pacher@gmail.com>
 */
class CobrancaCsvParser
{
    /**
     * lines
     *
     * Quebra o conteúdo do arquivo em linhas e descarta o cabeçalho.
     *
     * @param string $contents
     * @return array
     */
    public static function lines(string $contents): array
    {
        $lines = explode("\n", $contents);

        //retirando linha de cabeçalho não é necessário processar isso.
        unset($lines[0]);

        return $lines;
    }

    /**
     * parseLine
     *
     * Converte uma linha do CSV no array da cobrança, ou null quando
     * a linha não tem nome (linha vazia, por exemplo).
     *
     * @param string $line
     * @return array|null
     */
    public static function parseLine(string $line): ?array
    {
        $separaLine = explode(",", $line);

        if (empty($separaLine[0])) {
            return null;
        }

        //name,governmentId,email,debtAmount,debtDueDate,debtId
        return [
            'name' => $separaLine[0],
            'governmentId' => $separaLine[1] ?? null,
            'email' => $separaLine[2] ?? null,
            'debtAmount' => (float) ($separaLine[3] ?? null),
            'debtDueDate' => $separaLine[4] ?? null,
            'debtId' => $separaLine[5] ?? null,
        ];
    }

    /**
     * parse
     *
     * Converte o conteúdo inteiro do CSV na lista de cobranças.
     *
     * @param string $contents
     * @return array
     */
    public static function parse(string $contents): array
    {
        $cobrancas = [];

        foreach (self::lines($contents) as $line) {
            $cobranca = self::parseLine($line);
            if ($cobranca !== null) {
                $cobrancas[] = $cobranca;
            }
        }

        return $cobrancas;
    }
}
