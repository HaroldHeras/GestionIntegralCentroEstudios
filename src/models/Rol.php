<?php

namespace App\models;

enum Rol: string
{
    case Administrador = 'administrador';
    case Profesor = 'profesor';
}