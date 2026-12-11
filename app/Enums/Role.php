<?php

namespace App\Enums;

enum Role: string
{
    /** Gerencia cadastros, usuários e faz ajustes de inventário. */
    case Admin = 'admin';

    /** Consulta cadastros e registra entradas e saídas. */
    case Operador = 'operador';
}
