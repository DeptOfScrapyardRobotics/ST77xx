<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums;

/** The ST7735's own commands; ST77xxOpCode has the shared ones. */
enum ST7735OpCode: int
{
    case FRAME_RATE_CONTROL_NORMAL = 0xB1;
    case FRAME_RATE_CONTROL_IDLE = 0xB2;
    case FRAME_RATE_CONTROL_PARTIAL = 0xB3;
    case INVERSION_CONTROL = 0xB4;
    case POWER_CONTROL_1 = 0xC0;
    case POWER_CONTROL_2 = 0xC1;
    case POWER_CONTROL_3 = 0xC2;
    case POWER_CONTROL_4 = 0xC3;
    case POWER_CONTROL_5 = 0xC4;
    case VCOM_CONTROL_1 = 0xC5;
    case GAMMA_CORRECTION_POSITIVE = 0xE0;
    case GAMMA_CORRECTION_NEGATIVE = 0xE1;
}
