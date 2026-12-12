<?php

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Faculty = 'faculty';
    case Admin = 'admin';
    case Superadmin = 'superadmin';
}