<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums;

/** How the drive polarity turns in normal mode: NLA[2:0] of FRCTRL2. The other codes are not listed. */
enum ST7789InversionMode: int
{
    case DOT = 0x00;
    case COLUMN = 0x07;
}
