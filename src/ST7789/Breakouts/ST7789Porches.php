<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/** PORCTRL (0xB2): the blank lines around each refresh. Idle and partial mode use the normal ones unless $separate is on. */
readonly class ST7789Porches
{
    /**
     * @param  int  $back  1-127, lines
     * @param  int  $front  1-127, lines
     * @param  int  $idle_back  1-15, as are the three after it
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $back = 12,
        public int $front = 12,
        public bool $separate = false,
        public int $idle_back = 3,
        public int $idle_front = 3,
        public int $partial_back = 3,
        public int $partial_front = 3,
    ) {
        ST77xxException::ensureBetween('back porch', $back, 1, 127);
        ST77xxException::ensureBetween('front porch', $front, 1, 127);

        foreach (['idle back' => $idle_back, 'idle front' => $idle_front, 'partial back' => $partial_back, 'partial front' => $partial_front] as $which => $lines) {
            ST77xxException::ensureBetween("{$which} porch", $lines, 1, 15);
        }
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        return [
            $this->back,
            $this->front,
            (int) $this->separate,
            $this->idle_back << 4 | $this->idle_front,
            $this->partial_back << 4 | $this->partial_front,
        ];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        [$back, $front, $separate, $idle, $partial] = $bytes;

        return new static($back, $front, $separate === 1, $idle >> 4, $idle & 0x0F, $partial >> 4, $partial & 0x0F);
    }
}
