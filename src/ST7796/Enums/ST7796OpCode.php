<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums;

/** The ST7796's own commands; ST77xxOpCode has the shared ones. */
enum ST7796OpCode: int
{
    case DISPLAY_INVERSION_CONTROL = 0xB4;
    case DISPLAY_FUNCTION_CONTROL = 0xB6;
    case POWER_CONTROL_2 = 0xC1;
    case POWER_CONTROL_3 = 0xC2;
    case VCOM_CONTROL = 0xC5;
    case GAMMA_CORRECTION_POSITIVE = 0xE0;
    case GAMMA_CORRECTION_NEGATIVE = 0xE1;
    case DISPLAY_OUTPUT_CTRL_ADJUST = 0xE8;
    case COMMAND_SET_CONTROL = 0xF0;
}
