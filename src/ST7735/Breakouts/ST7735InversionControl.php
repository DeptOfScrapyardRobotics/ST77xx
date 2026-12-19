<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** INVCTR (0xB4): which modes turn the drive polarity by column; the others turn it by dot. */
readonly class ST7735InversionControl extends DataRegister
{
    public function __construct(
        public bool $column_in_normal_mode = true,
        public bool $column_in_idle_mode = true,
        public bool $column_in_partial_mode = true,
    ) {}

    public function toBits(): string
    {
        return sprintf('00000%b%b%b', $this->column_in_normal_mode, $this->column_in_idle_mode, $this->column_in_partial_mode);
    }

    public static function fromByte(int $byte): static
    {
        return new static(($byte & 0x04) !== 0, ($byte & 0x02) !== 0, ($byte & 0x01) !== 0);
    }

    public static function none(): static
    {
        return new static(false, false, false);
    }
}
