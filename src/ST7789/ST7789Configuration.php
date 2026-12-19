<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789;

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxGamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxMADControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxOrientation;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789AnalogSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789FrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789GateVoltages;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789LCMControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789Porches;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxConfiguration;

/** An ST7789's settings. The defaults drive a 240×240 IPS module, which needs its colors inverted. */
class ST7789Configuration extends ST77xxConfiguration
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
        int $width = 240,
        int $height = 240,
        int $x_offset = 0,
        int $y_offset = 0,
        int $max_packet_size = 2048,
        ST77xxOrientation $orientation = ST77xxOrientation::NORMAL,
        bool $bgr = false,
        bool $refresh_bottom_to_top = false,
        bool $refresh_right_to_left = false,
        ST77xxColorMode $color_mode = ST77xxColorMode::COLOR16,
        bool $invert_display = true,
        protected ST7789Porches $porches = new ST7789Porches,
        protected ST7789GateVoltages $gate_voltages = new ST7789GateVoltages,
        protected ST7789VCOM $v_com = new ST7789VCOM,
        protected ST7789LCMControl $lcm_control = new ST7789LCMControl,
        protected ST7789GammaVoltage $gamma_voltage = new ST7789GammaVoltage,
        protected ST7789FrameRate $frame_rate = new ST7789FrameRate,
        protected ST7789AnalogSupply $analog_supply = new ST7789AnalogSupply,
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

        $this->gamma_positive = $gamma_positive ?? ST77xxGamma::fromBytes([0xD0, 0x04, 0x0D, 0x11, 0x13, 0x2B, 0x3F, 0x54, 0x4C, 0x18, 0x0D, 0x0B, 0x1F, 0x23]);
        $this->gamma_negative = $gamma_negative ?? ST77xxGamma::fromBytes([0xD0, 0x04, 0x0C, 0x11, 0x13, 0x2C, 0x3F, 0x44, 0x51, 0x2F, 0x1F, 0x1F, 0x20, 0x23]);
    }
}
