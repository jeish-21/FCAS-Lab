<?php

namespace App\Enums;

enum SlotType: string
{
    case Consultation = 'Consultation';
    case Lecture = 'Lecture';
    case Break = 'Break';
    case Unavailable = 'Unavailable';
    case Empty = 'Empty';
    case Clear = 'Clear';
}