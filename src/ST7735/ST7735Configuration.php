<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735;

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735Amplifiers;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735AnalogSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735FrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735Gamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735GateSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735InversionControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735PartialFrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735BoosterClockDivider;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxConfiguration;

/** An ST7735's settings. The defaults drive a 128×128 module with a BGR glass. */
class ST7735Configuration extends ST77xxConfiguration
{
    protected ST7735Gamma $gamma_positive;

    protected ST7735Gamma $gamma_negative;

    /**
     * @param  bool  $bgr  the glass has its blue and red filters swapped
     * @param  bool  $refresh_bottom_to_top  the order the glass is refreshed in; the picture does not move
     * @param  bool  $refresh_right_to_left  likewise
     * @param  ?ST7735Gamma  $gamma_positive  null is the curve this package ships
     * @param  ?ST7735Gamma  $gamma_negative  null is the curve this package ships
     */
    public function __construct(
        int $width = 128,
        int $height = 128,
        int $x_offset = 0,
        int $y_offset = 0,
        int $max_packet_size = 2048,
        ST77xxOrientation $orientation = ST77xxOrientation::ROTATED_180,
        bool $bgr = true,
        bool $refresh_bottom_to_top = false,
        bool $refresh_right_to_left = false,
        ST77xxColorMode $color_mode = ST77xxColorMode::COLOR16,
        bool $invert_display = false,
        protected ST7735FrameRate $frame_rate = new ST7735FrameRate,
        protected ST7735FrameRate $idle_frame_rate = new ST7735FrameRate,
        protected ST7735PartialFrameRate $partial_frame_rate = new ST7735PartialFrameRate,
        protected ST7735InversionControl $inversion_control = new ST7735InversionControl,
        protected ST7735AnalogSupply $analog_supply = new ST7735AnalogSupply,
        protected ST7735GateSupply $gate_supply = new ST7735GateSupply,
        protected ST7735Amplifiers $amplifiers = new ST7735Amplifiers,
        protected ST7735Amplifiers $idle_amplifiers = new ST7735Amplifiers(
            booster_1: ST7735BoosterClockDivider::BCLK_DIV_2,
            booster_2: ST7735BoosterClockDivider::BCLK_DIV_2,
            booster_3: ST7735BoosterClockDivider::BCLK_DIV_2,
            booster_5: ST7735BoosterClockDivider::BCLK_DIV_2,
        ),
        protected ST7735Amplifiers $partial_amplifiers = new ST7735Amplifiers(
            booster_1: ST7735BoosterClockDivider::BCLK_DIV_2,
            booster_2: ST7735BoosterClockDivider::BCLK_DIV_4,
            booster_3: ST7735BoosterClockDivider::BCLK_DIV_2,
            booster_4: ST7735BoosterClockDivider::BCLK_DIV_2,
            booster_5: ST7735BoosterClockDivider::BCLK_DIV_2,
        ),
        protected ST7735VCOM $v_com = new ST7735VCOM,
        ?ST7735Gamma $gamma_positive = null,
        ?ST7735Gamma $gamma_negative = null,
    ) {
        parent::__construct(
            $width,
            $height,
            $x_offset,
            $y_offset,
            $max_packet_size,
            new ST77xxMADControl($orientation, $bgr, $refresh_bottom_to_top, $refresh_right_to_left),
            $color_mode,
            $invert_display,
        );

        $this->gamma_positive = $gamma_positive ?? ST7735Gamma::fromBytes([0x02, 0x1C, 0x07, 0x12, 0x37, 0x32, 0x29, 0x2D, 0x29, 0x25, 0x2B, 0x39, 0x00, 0x01, 0x03, 0x10]);
        $this->gamma_negative = $gamma_negative ?? ST7735Gamma::fromBytes([0x03, 0x1D, 0x07, 0x06, 0x2E, 0x2C, 0x29, 0x2D, 0x2E, 0x2E, 0x37, 0x3F, 0x00, 0x00, 0x02, 0x10]);
    }
}
