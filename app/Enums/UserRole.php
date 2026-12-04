<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Owner = 'owner';
}
