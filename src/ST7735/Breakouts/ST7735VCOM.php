<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735VCOMVoltage;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** VMCTR1 (0xC5): the glass's common voltage. */
readonly class ST7735VCOM extends DataRegister
{
    public function __construct(
        public ST7735VCOMVoltage $voltage = ST7735VCOMVoltage::VN0_775,
    ) {}

    public function toBits(): string
    {
        return sprintf('00%06b', $this->voltage->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(ST7735VCOMVoltage::from($byte & 0x3F));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
