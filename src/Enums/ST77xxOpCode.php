<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\Enums;

/** The commands every ST77xx answers alike. */
enum ST77xxOpCode: int
{
    case SOFTWARE_RESET = 0x01;
    case ENTER_SLEEP_MODE = 0x10;
    case EXIT_SLEEP_MODE = 0x11;
    case PARTIAL_MODE_ON = 0x12;
    case NORMAL_MODE_ON = 0x13;
    case DISPLAY_INVERSION_OFF = 0x20;
    case DISPLAY_INVERSION_ON = 0x21;
    case TOGGLE_DISPLAY_OFF = 0x28;
    case TOGGLE_DISPLAY_ON = 0x29;
    case SET_COLUMN_ADDRESS = 0x2A;
    case SET_ROW_ADDRESS = 0x2B;
    case WRITE_MEMORY_START = 0x2C;
    case MEMORY_ACCESS_CONTROL = 0x36;
    case SET_PIXEL_FORMAT = 0x3A;
}
