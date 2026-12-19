<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums\ST7796BlankOutput;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/** DFC (0xB6): which way the glass is scanned, how many rows are driven, and the RGB interface's path to RAM. */
readonly class ST7796DisplayFunction
{
    /**
     * @param  int  $driven_rows  8-480, in eights; at least the glass's rows
     * @param  int  $blank_scan_cycle  0-15, the code for how often the area outside partial mode's is refreshed when $blank_interval_scan is on
     * @param  bool  $rgb_bypasses_ram  as are the two after it, for a panel on the RGB interface
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $driven_rows = 480,
        public bool $gates_reversed = false,
        public bool $gates_interleaved = false,
        public bool $sources_reversed = false,
        public int $blank_scan_cycle = 2,
        public bool $blank_interval_scan = false,
        public ST7796BlankOutput $blank_output = ST7796BlankOutput::V63,
        public bool $rgb_bypasses_ram = true,
        public bool $rgb_sync_mode = false,
        public bool $rgb_writes_ram = false,
    ) {
        ST77xxException::ensureBetween('blank scan cycle', $blank_scan_cycle, 0, 15);
        ST77xxException::ensureBetween('driven rows', $driven_rows, 8, 480);

        if ($driven_rows % 8 !== 0) {
            throw ST77xxException::notInSteps('driven rows', $driven_rows, 8);
        }
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        return [
            $this->rgb_bypasses_ram << 7 | $this->rgb_sync_mode << 6 | $this->rgb_writes_ram << 5 | $this->blank_interval_scan << 3 | $this->blank_output->value,
            $this->gates_reversed << 6 | $this->sources_reversed << 5 | $this->gates_interleaved << 4 | $this->blank_scan_cycle,
            intdiv($this->driven_rows, 8) - 1,
        ];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        [$first, $second, $third] = $bytes;

        return new static(
            (($third & 0x3F) + 1) * 8,
            ($second & 0x40) !== 0,
            ($second & 0x10) !== 0,
            ($second & 0x20) !== 0,
            $second & 0x0F,
            ($first & 0x08) !== 0,
            ST7796BlankOutput::from($first & 0x03),
            ($first & 0x80) !== 0,
            ($first & 0x40) !== 0,
            ($first & 0x20) !== 0,
        );
    }
}
