<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/** How fast the glass is refreshed in one display mode: FRMCTR1 (0xB1) in normal mode, FRMCTR2 (0xB2) in idle mode. */
readonly class ST7735FrameRate
{
    /**
     * @param  int  $line_period  0-15, longer lines as it rises
     * @param  int  $front_porch  1-63, blank lines before the picture
     * @param  int  $back_porch  1-63, blank lines after it
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $line_period = 1,
        public int $front_porch = 44,
        public int $back_porch = 45,
    ) {
        ST77xxException::ensureBetween('line period', $line_period, 0, 15);
        ST77xxException::ensureBetween('front porch', $front_porch, 1, 63);
        ST77xxException::ensureBetween('back porch', $back_porch, 1, 63);
    }

    /** Frames a second on a panel of $lines rows, at the chip's 850 kHz oscillator. */
    public function hertz(int $lines): float
    {
        return 850_000 / (($this->line_period * 2 + 40) * ($lines + $this->front_porch + $this->back_porch + 2));
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        return [$this->line_period, $this->front_porch, $this->back_porch];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        return new static(...$bytes);
    }
}
