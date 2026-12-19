<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735BoosterClockDivider;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735OperationalAmplifierCurrent;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735SourceAmplifierCurrent;

/**
 * The amplifier currents and booster clocks of one display mode: PWCTR3 (0xC2) in normal mode, PWCTR4 (0xC3) in idle
 * mode, PWCTR5 (0xC4) in partial mode. Booster clock 1 is the register's lowest bit pair, 5 its highest.
 */
readonly class ST7735Amplifiers
{
    public function __construct(
        public ST7735OperationalAmplifierCurrent $amplifier = ST7735OperationalAmplifierCurrent::MEDIUM_LOW,
        public ST7735SourceAmplifierCurrent $source_amplifier = ST7735SourceAmplifierCurrent::SMALL,
        public ST7735BoosterClockDivider $booster_1 = ST7735BoosterClockDivider::BCLK_DIV_1,
        public ST7735BoosterClockDivider $booster_2 = ST7735BoosterClockDivider::BCLK_DIV_1,
        public ST7735BoosterClockDivider $booster_3 = ST7735BoosterClockDivider::BCLK_DIV_1,
        public ST7735BoosterClockDivider $booster_4 = ST7735BoosterClockDivider::BCLK_DIV_3,
        public ST7735BoosterClockDivider $booster_5 = ST7735BoosterClockDivider::BCLK_DIV_1,
    ) {}

    /** @return list<int> */
    public function toBytes(): array
    {
        return [
            $this->booster_5->value << 6 | $this->source_amplifier->value << 3 | $this->amplifier->value,
            $this->booster_4->codeForPair4() << 6 | $this->booster_3->value << 4 | $this->booster_2->value << 2 | $this->booster_1->value,
        ];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        [$first, $second] = $bytes;

        return new static(
            ST7735OperationalAmplifierCurrent::from($first & 0x07),
            ST7735SourceAmplifierCurrent::from($first >> 3 & 0x07),
            ST7735BoosterClockDivider::from($second & 0x03),
            ST7735BoosterClockDivider::from($second >> 2 & 0x03),
            ST7735BoosterClockDivider::from($second >> 4 & 0x03),
            ST7735BoosterClockDivider::fromPair4($second >> 6),
            ST7735BoosterClockDivider::from($first >> 6),
        );
    }
}
