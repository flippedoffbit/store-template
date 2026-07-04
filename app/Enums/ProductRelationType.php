<?php

namespace App\Enums;

enum ProductRelationType: string
{
    case Related = 'related';
    case CrossSell = 'cross_sell';
    case UpSell = 'up_sell';
}
