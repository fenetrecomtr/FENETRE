<?php

namespace App\Support\Dashboard;

/** Bir ölçümün önceki döneme göre yönü. */
enum Direction: string
{
    case Up = 'up';
    case Down = 'down';
    case Flat = 'flat';
}
