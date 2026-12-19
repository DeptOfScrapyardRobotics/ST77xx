<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

/** FRMCTR3 (0xB3): the partial mode's refresh, one rate for dot inversion and one for column inversion. */
readonly class ST7735PartialFrameRate
{
    public function __construct(
        public ST7735FrameRate $dot_inversion = new ST7735FrameRate,
        public ST7735FrameRate $column_inversion = new ST7735FrameRate,
    ) {}

    /** @return list<int> */
    public function toBytes(): array
    {
        return [...$this->dot_inversion->toBytes(), ...$this->column_inversion->toBytes()];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        return new static(...array_map(ST7735FrameRate::fromBytes(...), array_chunk($bytes, 3)));
    }
}
