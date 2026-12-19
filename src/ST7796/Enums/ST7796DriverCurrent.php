<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums;

/** How hard an output stage drives: SOP[1:0] and GOP[1:0] of PWR3. */
enum ST7796DriverCurrent: int
{
    case OFF = 0x00;
    case LOW = 0x01;
    case MEDIUM = 0x02;
    case HIGH = 0x03;
}
