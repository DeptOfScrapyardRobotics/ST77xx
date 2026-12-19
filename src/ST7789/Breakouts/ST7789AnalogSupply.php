<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789AVCLVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789AVDDVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789VDSVoltage;

/** PWCTRL1 (0xD0): a fixed 0xA4, then the analog supplies: bits 7-6 positive, 5-4 negative, 1-0 the source driver's. */
readonly class ST7789AnalogSupply
{
    public function __construct(
        public ST7789AVDDVoltage $positive = ST7789AVDDVoltage::V6_8,
        public ST7789AVCLVoltage $negative = ST7789AVCLVoltage::VN4_8,
        public ST7789VDSVoltage $source = ST7789VDSVoltage::V2_3,
    ) {}

    /** @return list<int> */
    public function toBytes(): array
    {
        return [0xA4, $this->positive->value << 6 | $this->negative->value << 4 | $this->source->value];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        return new static(ST7789AVDDVoltage::from($bytes[1] >> 6), ST7789AVCLVoltage::from($bytes[1] >> 4 & 0x03), ST7789VDSVoltage::from($bytes[1] & 0x03));
    }
}
