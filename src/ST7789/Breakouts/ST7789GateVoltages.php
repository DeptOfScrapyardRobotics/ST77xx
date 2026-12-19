<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789GateHighVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789GateLowVoltage;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** GCTRL (0xB7): the voltages that switch the rows on and off. */
readonly class ST7789GateVoltages extends DataRegister
{
    public function __construct(
        public ST7789GateHighVoltage $high = ST7789GateHighVoltage::V13_26,
        public ST7789GateLowVoltage $low = ST7789GateLowVoltage::VN10_43,
    ) {}

    public function toBits(): string
    {
        return sprintf('0%03b0%03b', $this->high->value, $this->low->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(ST7789GateHighVoltage::from($byte >> 4 & 0x07), ST7789GateLowVoltage::from($byte & 0x07));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
