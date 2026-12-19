<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** LCMCTRL (0xC0): flips set against MADCTL, display inversion and the gate scan, so a module can put its glass right once. */
readonly class ST7789LCMControl extends DataRegister
{
    /** @param  bool  $flip_source_order  takes effect only on the RGB interface without RAM */
    public function __construct(
        public bool $flip_rows = false,
        public bool $flip_bgr = true,
        public bool $flip_inversion = false,
        public bool $flip_columns = true,
        public bool $flip_source_order = true,
        public bool $flip_axes = false,
        public bool $flip_gate_scan = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('0%b%b%b%b%b%b%b', $this->flip_rows, $this->flip_bgr, $this->flip_inversion, $this->flip_columns, $this->flip_source_order, $this->flip_axes, $this->flip_gate_scan);
    }

    public static function fromByte(int $byte): static
    {
        return new static(...array_map(fn (int $bit): bool => ($byte >> $bit & 1) === 1, [6, 5, 4, 3, 2, 1, 0]));
    }

    public static function none(): static
    {
        return static::fromByte(0);
    }
}
