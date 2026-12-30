<?php

namespace DynamikaSolucoesWeb\Ia\Enums;

enum SituacaoDaResposta: string
{
    case PRONTA = 'pronta';
    case DESLIGADA = 'desligada';
    case SIGILOSA = 'sigilosa';
    case GRANDE_DEMAIS = 'grande_demais';
    case SEM_SALDO = 'sem_saldo';
    case FALHOU = 'falhou';
}
