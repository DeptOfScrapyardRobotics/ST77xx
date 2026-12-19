<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** PWR2 (0xC1): the gamma reference's amplitude. */
readonly class ST7796GammaVoltage extends DataRegister
{
    /**
     * @param  int  $amplitude  0-39, 50 mV a step from 3.55 V
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $amplitude = 6,
    ) {
        ST77xxException::ensureBetween('gamma amplitude', $amplitude, 0, 0x27);
    }

    public function volts(): float
    {
        return round(3.55 + 0.05 * $this->amplitude, 2);
    }

    public function toBits(): string
    {
        return sprintf('%08b', $this->amplitude);
    }

    public static function fromByte(int $byte): static
    {
        return new static($byte & 0x7F);
    }

    public static function none(): static
    {
        return new static(0);
    }
}
