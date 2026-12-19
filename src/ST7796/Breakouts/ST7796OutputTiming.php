<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/** DOCA (0xE8): when each row's gate opens and closes, and how long the column outputs are evened out first. Its other bits are fixed. */
readonly class ST7796OutputTiming
{
    /**
     * @param  int  $source_equalize  0-15, 1.5 µs a step from 9 µs
     * @param  int  $gate_start  0-63, in the chip's timing clocks
     * @param  int  $gate_end  0-63, likewise
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $source_equalize = 9,
        public int $gate_start = 25,
        public int $gate_end = 37,
        public bool $gate_equalize = true,
    ) {
        ST77xxException::ensureBetween('source equalize', $source_equalize, 0, 15);
        ST77xxException::ensureBetween('gate start', $gate_start, 0, 63);
        ST77xxException::ensureBetween('gate end', $gate_end, 0, 63);
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        return [0x40, 0x8A, 0x00, 0x00, 0x20 | $this->source_equalize, $this->gate_start, $this->gate_equalize << 7 | $this->gate_end, 0x33];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        return new static($bytes[4] & 0x0F, $bytes[5] & 0x3F, $bytes[6] & 0x3F, ($bytes[6] & 0x80) !== 0);
    }
}
