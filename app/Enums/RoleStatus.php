<?php

namespace App\Enums;

enum RoleStatus: string
{
    case CUSTOMER = 'customer';
    case STAFF = 'staff';
    case ADMIN = 'admin';

}
