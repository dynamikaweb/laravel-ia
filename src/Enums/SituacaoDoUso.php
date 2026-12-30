<?php

namespace DynamikaSolucoesWeb\Ia\Enums;

enum SituacaoDoUso: string
{
    case RESERVADO = 'reservado';
    case PRONTO = 'pronto';
    case CORTADO = 'cortado';
    case RECUSADO = 'recusado';
    case FORA_DO_FORMATO = 'fora_do_formato';
    case FALHOU = 'falhou';
}
