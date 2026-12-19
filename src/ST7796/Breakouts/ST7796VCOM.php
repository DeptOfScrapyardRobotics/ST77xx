<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** VCMPCTL (0xC5): the glass's common voltage. */
readonly class ST7796VCOM extends DataRegister
{
    /**
     * @param  int  $level  0-63, 25 mV a step from 0.3 V
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $level = 24,
    ) {
        ST77xxException::ensureBetween('VCOM level', $level, 0, 0x3F);
    }

    public function volts(): float
    {
        return round(0.3 + 0.025 * $this->level, 3);
    }

    public function toBits(): string
    {
        return sprintf('%08b', $this->level);
    }

    public static function fromByte(int $byte): static
    {
        return new static($byte & 0x3F);
    }

    public static function none(): static
    {
        return new static(0);
    }
}
