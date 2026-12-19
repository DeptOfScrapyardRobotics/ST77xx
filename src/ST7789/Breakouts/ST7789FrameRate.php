<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789InversionMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** FRCTRL2 (0xC6): bits 7-5 how the drive polarity turns, bits 4-0 the line period. */
readonly class ST7789FrameRate extends DataRegister
{
    /**
     * @param  int  $line_period  0-31, slower as it rises: 119 to 39 Hz with the usual porches, 60 Hz at 15
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $line_period = 15,
        public ST7789InversionMode $inversion = ST7789InversionMode::DOT,
    ) {
        ST77xxException::ensureBetween('line period', $line_period, 0, 31);
    }

    /** Frames a second, at the chip's 10 MHz oscillator and 320 lines. */
    public function hertz(ST7789Porches $porches = new ST7789Porches): float
    {
        return 10_000_000 / ((320 + $porches->front + $porches->back) * (250 + $this->line_period * 16));
    }

    public function toBits(): string
    {
        return sprintf('%03b%05b', $this->inversion->value, $this->line_period);
    }

    public static function fromByte(int $byte): static
    {
        return new static($byte & 0x1F, ST7789InversionMode::from($byte >> 5 & 0x07));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
