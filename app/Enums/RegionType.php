<?php

namespace App\Enums;

enum RegionType: string
{
    case Republic = 'republic';
    case Province = 'province';
    case District = 'district';
    case City = 'city';
}
