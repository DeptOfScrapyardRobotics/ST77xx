<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums;

/**
 * GVDD, and GVCL with the sign turned: the gamma reference voltages, VRHP[5:0] and VRHN[5:0] of PWCTR1. Codes above
 * 0x25 are not listed.
 */
enum ST7735GammaVoltage: int
{
    case V4_70 = 0x00;
    case V4_65 = 0x01;
    case V4_60 = 0x02;
    case V4_55 = 0x03;
    case V4_50 = 0x04;
    case V4_45 = 0x05;
    case V4_40 = 0x06;
    case V4_35 = 0x07;
    case V4_30 = 0x08;
    case V4_25 = 0x09;
    case V4_20 = 0x0A;
    case V4_15 = 0x0B;
    case V4_10 = 0x0C;
    case V4_05 = 0x0D;
    case V4_00 = 0x0E;
    case V3_95 = 0x0F;
    case V3_90 = 0x10;
    case V3_85 = 0x11;
    case V3_80 = 0x12;
    case V3_75 = 0x13;
    case V3_70 = 0x14;
    case V3_65 = 0x15;
    case V3_60 = 0x16;
    case V3_55 = 0x17;
    case V3_50 = 0x18;
    case V3_45 = 0x19;
    case V3_40 = 0x1A;
    case V3_35 = 0x1B;
    case V3_30 = 0x1C;
    case V3_25 = 0x1D;
    case V3_20 = 0x1E;
    case V3_15 = 0x1F;
    case V5_00 = 0x20;
    case V4_95 = 0x21;
    case V4_90 = 0x22;
    case V4_85 = 0x23;
    case V4_80 = 0x24;
    case V4_75 = 0x25;
}
