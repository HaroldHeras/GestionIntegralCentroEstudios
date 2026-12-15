<?php

namespace App\models;

enum EstadoMatricula: string
{
    case Activa = 'activa';
    case Baja = 'baja';
    case Finalizada = 'finalizada';
}