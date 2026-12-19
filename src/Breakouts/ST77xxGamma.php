<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/**
 * One polarity's gamma curve on the ST7789 and ST7796, commands 0xE0 and 0xE1: the voltage picked for each listed gray
 * level, and two shape selectors between them. Its 14 bytes hold 18 fields.
 */
readonly class ST77xxGamma
{
    /** @throws ST77xxException for a value its field has no room for */
    public function __construct(
        public int $v0,
        public int $v1,
        public int $v2,
        public int $v4,
        public int $v6,
        public int $v13,
        public int $v20,
        public int $v27,
        public int $v36,
        public int $v43,
        public int $v50,
        public int $v57,
        public int $v59,
        public int $v61,
        public int $v62,
        public int $v63,
        public int $j0,
        public int $j1,
    ) {
        $most = [
            'v0' => 0x0F, 'v1' => 0x3F, 'v2' => 0x3F, 'v4' => 0x1F, 'v6' => 0x1F, 'v13' => 0x0F, 'v20' => 0x7F, 'v27' => 0x07, 'v36' => 0x07,
            'v43' => 0x7F, 'v50' => 0x0F, 'v57' => 0x1F, 'v59' => 0x1F, 'v61' => 0x3F, 'v62' => 0x3F, 'v63' => 0x0F, 'j0' => 0x03, 'j1' => 0x03,
        ];

        foreach ($most as $field => $limit) {
            ST77xxException::ensureBetween("gamma {$field}", $this->$field, 0, $limit);
        }
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        return [
            $this->v63 << 4 | $this->v0, $this->v1, $this->v2, $this->v4, $this->v6, $this->j0 << 4 | $this->v13, $this->v20,
            $this->v36 << 4 | $this->v27, $this->v43, $this->j1 << 4 | $this->v50, $this->v57, $this->v59, $this->v61, $this->v62,
        ];
    }

    /**
     * @param  list<int>  $bytes  the 14 parameter bytes, as a vendor's init code lists them
     *
     * @throws ST77xxException for another count, or a bit outside the fields
     */
    public static function fromBytes(array $bytes): static
    {
        if (count($bytes) !== 14) {
            throw ST77xxException::wrongParameterCount('gamma', 14, count($bytes));
        }

        [$b1, $b2, $b3, $b4, $b5, $b6, $b7, $b8, $b9, $b10, $b11, $b12, $b13, $b14] = $bytes;

        return new static(
            $b1 & 0x0F, $b2, $b3, $b4, $b5, $b6 & 0x0F, $b7, $b8 & 0x0F, $b8 >> 4, $b9, $b10 & 0x0F, $b11, $b12, $b13, $b14, $b1 >> 4, $b6 >> 4, $b10 >> 4,
        );
    }
}
