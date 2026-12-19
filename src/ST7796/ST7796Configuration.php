<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796;

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxGamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796DisplayFunction;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796DriverCurrents;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796InversionControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796OutputTiming;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxConfiguration;

/** An ST7796's settings. The defaults drive a 320×480 module lying on its side. */
class ST7796Configuration extends ST77xxConfiguration
{
    protected ST77xxGamma $gamma_positive;

    protected ST77xxGamma $gamma_negative;

    /**
     * @param  bool  $bgr  the glass has its blue and red filters swapped
     * @param  bool  $refresh_bottom_to_top  the order the glass is refreshed in; the picture does not move
     * @param  bool  $refresh_right_to_left  likewise
     * @param  ?ST77xxGamma  $gamma_positive  null is the curve this package ships
     * @param  ?ST77xxGamma  $gamma_negative  null is the curve this package ships
     */
    public function __construct(
        int $width = 480,
        int $height = 320,
        int $x_offset = 0,
        int $y_offset = 0,
        int $max_packet_size = 4092,
        ST77xxOrientation $orientation = ST77xxOrientation::TRANSPOSED,
        bool $bgr = true,
        bool $refresh_bottom_to_top = false,
        bool $refresh_right_to_left = false,
        ST77xxColorMode $color_mode = ST77xxColorMode::COLOR16,
        bool $invert_display = false,
        protected ST7796InversionControl $inversion_control = new ST7796InversionControl,
        protected ST7796DisplayFunction $display_function = new ST7796DisplayFunction,
        protected ST7796OutputTiming $output_timing = new ST7796OutputTiming,
        protected ST7796GammaVoltage $gamma_voltage = new ST7796GammaVoltage,
        protected ST7796DriverCurrents $driver_currents = new ST7796DriverCurrents,
        protected ST7796VCOM $v_com = new ST7796VCOM,
        ?ST77xxGamma $gamma_positive = null,
        ?ST77xxGamma $gamma_negative = null,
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

        $this->gamma_positive = $gamma_positive ?? ST77xxGamma::fromBytes([0xF0, 0x09, 0x0B, 0x06, 0x04, 0x15, 0x2F, 0x54, 0x42, 0x3C, 0x17, 0x14, 0x18, 0x1B]);
        $this->gamma_negative = $gamma_negative ?? ST77xxGamma::fromBytes([0xE0, 0x09, 0x0B, 0x06, 0x04, 0x03, 0x2B, 0x43, 0x42, 0x3B, 0x16, 0x14, 0x17, 0x1B]);
    }
}
