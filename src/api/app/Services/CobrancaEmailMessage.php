<?php

namespace App\Services;

/**
 * CobrancaEmailMessage
 *
 * Lógica pura da mensagem do e-mail de cobrança, extraída do
 * EmailService sem mudar o comportamento: mesmo assunto, mesmo
 * corpo e mesma data de vencimento no padrão d/m/Y.
 *
 * @author Thyago H. Pacher <thyago.pacher@gmail.com>
 */
class CobrancaEmailMessage
{
    /**
     * subject
     *
     * @return string
     */
    public static function subject(): string
    {
        return 'Cobrança vencendo em alguns dias';
    }

    /**
     * body
     *
     * @param array $email cobrança com name, debtDueDate e debtAmount
     * @return string
     */
    public static function body(array $email): string
    {
        $vencimentoTitulo = date("d/m/Y", strtotime($email['debtDueDate']));

        return "Olá {$email['name']} seu titulo esta vencido desde o dia {$vencimentoTitulo} no valor de R$ " . $email['debtAmount'];
    }

    /**
     * build
     *
     * Monta destinatário, assunto e corpo a partir da cobrança.
     *
     * @param array $email cobrança com name, email, debtDueDate e debtAmount
     * @return array
     */
    public static function build(array $email): array
    {
        return [
            'to' => $email['email'],
            'subject' => self::subject(),
            'message' => self::body($email),
        ];
    }
}
