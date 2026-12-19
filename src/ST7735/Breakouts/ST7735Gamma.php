<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/**
 * One polarity's gamma curve, commands 0xE0 and 0xE1: two resistors at its ends, and the voltage picked for each listed
 * gray level. Every field is six bits, in the order the chip takes them.
 */
readonly class ST7735Gamma
{
    /** @throws ST77xxException for a value over 63 */
    public function __construct(
        public int $high_resistor,
        public int $low_resistor,
        public int $v3,
        public int $v4,
        public int $v12,
        public int $v20,
        public int $v28,
        public int $v36,
        public int $v44,
        public int $v52,
        public int $v56,
        public int $v60,
        public int $v0,
        public int $v1,
        public int $v62,
        public int $v63,
    ) {
        foreach (get_object_vars($this) as $field => $value) {
            ST77xxException::ensureBetween("gamma {$field}", $value, 0, 0x3F);
        }
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        return array_values(get_object_vars($this));
    }

    /**
     * @param  list<int>  $bytes  the 16 parameter bytes, as a vendor's init code lists them
     *
     * @throws ST77xxException for another count
     */
    public static function fromBytes(array $bytes): static
    {
        return count($bytes) === 16 ? new static(...$bytes) : throw ST77xxException::wrongParameterCount('gamma', 16, count($bytes));
    }
}
