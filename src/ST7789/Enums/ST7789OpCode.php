<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums;

/** The ST7789's own commands; ST77xxOpCode has the shared ones. */
enum ST7789OpCode: int
{
    case PORCH_CONTROL = 0xB2;
    case GATE_CONTROL = 0xB7;
    case VCOM_SETTING = 0xBB;
    case LCM_CONTROL = 0xC0;
    case VDV_VRH_COMMAND_ENABLE = 0xC2;
    case VRH_SET = 0xC3;
    case VDV_SET = 0xC4;
    case FRAME_RATE_CONTROL_NORMAL = 0xC6;
    case POWER_CONTROL_1 = 0xD0;
    case GAMMA_CORRECTION_POSITIVE = 0xE0;
    case GAMMA_CORRECTION_NEGATIVE = 0xE1;
}
