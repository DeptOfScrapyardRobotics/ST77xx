<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735InternalVGHVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735VGHGateDriveVoltageHigh;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735VGLGateDriveVoltageLow;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** PWCTR2 (0xC1): the voltages that switch the rows on and off. */
readonly class ST7735GateSupply extends DataRegister
{
    /** @param  ST7735InternalVGHVoltage  $reference  the voltage the $high formulas call VGH25 */
    public function __construct(
        public ST7735InternalVGHVoltage $reference = ST7735InternalVGHVoltage::V2_4,
        public ST7735VGLGateDriveVoltageLow $low = ST7735VGLGateDriveVoltageLow::N10_0,
        public ST7735VGHGateDriveVoltageHigh $high = ST7735VGHGateDriveVoltageHigh::TRIPLE_AVDD_MINUS_HALF,
    ) {}

    public function toBits(): string
    {
        return sprintf('%02b00%02b%02b', $this->reference->value, $this->low->value, $this->high->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(
            ST7735InternalVGHVoltage::from($byte >> 6 & 0x03),
            ST7735VGLGateDriveVoltageLow::from($byte >> 2 & 0x03),
            ST7735VGHGateDriveVoltageHigh::from($byte & 0x03),
        );
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
