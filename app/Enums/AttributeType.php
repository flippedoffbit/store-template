<?php

namespace App\Enums;

enum AttributeType: string
{
    case Select = 'select';
    case Color = 'color';
    case Image = 'image';
    case Button = 'button';
    case Text = 'text';
}
