<?php

namespace App\Enums;

enum AvatarKind: string
{
    case PresetFemale = 'preset_female';
    case PresetMale = 'preset_male';
    case Photo = 'photo';
}
