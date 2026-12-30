<?php

namespace App\Enums;

enum FeatureStatus: string
{
    case Hidden = 'hidden';
    case Soon = 'soon';
    case Live = 'live';
}
