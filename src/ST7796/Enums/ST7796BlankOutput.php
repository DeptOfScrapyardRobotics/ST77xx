<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums;

/** What partial mode drives outside its area: PT[1:0] of DFC, as the gray level whose voltage it uses. */
enum ST7796BlankOutput: int
{
    case V63 = 0x00;
    case V0 = 0x01;
}
