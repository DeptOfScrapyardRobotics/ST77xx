<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums;

/** A booster circuit's step-up clock, as a division of BCLK: the code every bit pair but DCA[7:6] takes. */
enum ST7735BoosterClockDivider: int
{
    case BCLK_DIV_1 = 0x00;
    case BCLK_DIV_3 = 0x01;
    case BCLK_DIV_2 = 0x02;
    case BCLK_DIV_4 = 0x03;

    /** The code DCA[7:6] takes for the same division: its lowest bit is the other way round. */
    public function codeForPair4(): int
    {
        return $this->value ^ 0x01;
    }

    public static function fromPair4(int $code): self
    {
        return self::from($code ^ 0x01);
    }
}
