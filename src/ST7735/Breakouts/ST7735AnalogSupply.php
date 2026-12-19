<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735AnalogVoltageStepUpRatio;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735PowerMode;

/** PWCTR1 (0xC0): the analog supply, and the gamma reference of each polarity. A reference's top bit is in the third byte. */
readonly class ST7735AnalogSupply
{
    public function __construct(
        public ST7735AnalogVoltageStepUpRatio $avdd = ST7735AnalogVoltageStepUpRatio::V5_0,
        public ST7735GammaVoltage $positive_gamma = ST7735GammaVoltage::V4_60,
        public ST7735GammaVoltage $negative_gamma = ST7735GammaVoltage::V4_60,
        public ST7735PowerMode $power_mode = ST7735PowerMode::AUTO,
    ) {}

    /** @return list<int> */
    public function toBytes(): array
    {
        [$positive, $negative] = [$this->positive_gamma->value, $this->negative_gamma->value];

        return [
            $this->avdd->value << 5 | $positive & 0x1F,
            $negative & 0x1F,
            $this->power_mode->value << 6 | 0x04 | $negative >> 5 << 1 | $positive >> 5,
        ];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        [$first, $second, $third] = $bytes;

        return new static(
            ST7735AnalogVoltageStepUpRatio::from($first >> 5),
            ST7735GammaVoltage::from(($third & 0x01) << 5 | $first & 0x1F),
            ST7735GammaVoltage::from(($third >> 1 & 0x01) << 5 | $second & 0x1F),
            ST7735PowerMode::from($third >> 6),
        );
    }
}
