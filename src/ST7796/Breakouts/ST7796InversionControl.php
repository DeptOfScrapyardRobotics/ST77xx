<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums\ST7796InversionMode;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** DIC (0xB4): how the drive polarity turns. */
readonly class ST7796InversionControl extends DataRegister
{
    public function __construct(
        public ST7796InversionMode $mode = ST7796InversionMode::ONE_DOT,
    ) {}

    public function toBits(): string
    {
        return sprintf('%08b', $this->mode->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(ST7796InversionMode::from($byte & 0x03));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
