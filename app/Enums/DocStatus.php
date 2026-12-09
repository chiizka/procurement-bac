<?php

namespace App\Enums;

enum DocStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Created = 'created';    // for a PR this means "accepted by BAC"
    case Reopened = 'reopened';
}