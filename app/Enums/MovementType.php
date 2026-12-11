<?php

namespace App\Enums;

enum MovementType: string
{
    /** Recebimento de mercadoria: soma a quantidade ao estoque. */
    case Entrada = 'entrada';

    /** Retirada ou venda: subtrai a quantidade do estoque. */
    case Saida = 'saida';

    /** Inventário: a quantidade informada passa a ser o saldo do produto. */
    case Ajuste = 'ajuste';
}
