<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums;

/** How the drive polarity turns: DINV[1:0] of DIC. */
enum ST7796InversionMode: int
{
    case COLUMN = 0x00;
    case ONE_DOT = 0x01;
    case TWO_DOT = 0x02;
}
