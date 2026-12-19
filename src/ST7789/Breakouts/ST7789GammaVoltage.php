<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts;

use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;

/**
 * The gamma reference, over three commands: VDVVRHEN (0xC2) says where it comes from, VRHS (0xC3) its amplitude and VDVS
 * (0xC4) its offset.
 */
readonly class ST7789GammaVoltage
{
    /**
     * @param  int  $amplitude  0-39, 50 mV a step from 3.55 V
     * @param  int  $offset  0-63, 25 mV a step, 32 is none
     * @param  bool  $from_commands  off takes both from the chip's own memory
     *
     * @throws ST77xxException
     */
    public function __construct(
        public int $amplitude = 0x12,
        public int $offset = 0x20,
        public bool $from_commands = true,
    ) {
        ST77xxException::ensureBetween('gamma amplitude', $amplitude, 0, 0x27);
        ST77xxException::ensureBetween('gamma offset', $offset, 0, 0x3F);
    }

    public function amplitudeVolts(): float
    {
        return round(3.55 + 0.05 * $this->amplitude, 2);
    }

    public function offsetVolts(): float
    {
        return round(0.025 * ($this->offset - 0x20), 3);
    }
}
