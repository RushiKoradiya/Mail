<?php

namespace App\Enums;

enum AnalysisStatus: string
{
    case Pending = 'pending';
    case Analysed = 'analysed';
    case Fallback = 'fallback';
}
