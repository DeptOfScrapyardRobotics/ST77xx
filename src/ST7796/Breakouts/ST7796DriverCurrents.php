<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums\ST7796DriverCurrent;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** PWR3 (0xC2): bits 3-2 the column outputs' drive, bits 1-0 the gamma outputs'. The datasheet lists no use for the high half; vendors send 0xA. */
readonly class ST7796DriverCurrents extends DataRegister
{
    public function __construct(
        public ST7796DriverCurrent $source = ST7796DriverCurrent::LOW,
        public ST7796DriverCurrent $gamma = ST7796DriverCurrent::HIGH,
    ) {}

    public function toBits(): string
    {
        return sprintf('1010%02b%02b', $this->source->value, $this->gamma->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(ST7796DriverCurrent::from($byte >> 2 & 0x03), ST7796DriverCurrent::from($byte & 0x03));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
