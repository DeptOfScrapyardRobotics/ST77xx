<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789VCOMVoltage;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** VCOMS (0xBB): the glass's common voltage. */
readonly class ST7789VCOM extends DataRegister
{
    public function __construct(
        public ST7789VCOMVoltage $voltage = ST7789VCOMVoltage::V0_725,
    ) {}

    public function toBits(): string
    {
        return sprintf('00%06b', $this->voltage->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(ST7789VCOMVoltage::from($byte & 0x3F));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
