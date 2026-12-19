<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7789;

use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxGamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789AnalogSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789FrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789GateVoltages;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789LCMControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789Porches;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Breakouts\ST7789VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7789\Enums\ST7789OpCode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxPanel;

/** A color TFT of up to 240×320 pixels. */
class ST7789 extends ST77xxPanel
{
    protected static function configurationClass(): string
    {
        return ST7789Configuration::class;
    }

    protected static function ramGeometry(): array
    {
        return [240, 320];
    }

    /** Bits 6-4 are the RGB interface's depth, which has no 12-bit code and no effect over SPI. */
    protected static function pixelFormatByte(ST77xxColorMode $mode): int
    {
        return ($mode === ST77xxColorMode::COLOR18 ? 0x60 : 0x50) | $mode->value;
    }

    protected static function settings(): array
    {
        return [
            ...parent::settings(),
            'porches' => 'setPorches',
            'gate_voltages' => 'setGateVoltages',
            'v_com' => 'setVCOM',
            'lcm_control' => 'setLCMControl',
            'gamma_voltage' => 'setGammaVoltage',
            'frame_rate' => 'setFrameRate',
            'analog_supply' => 'setAnalogSupply',
            'gamma_positive' => 'setGammaPositive',
            'gamma_negative' => 'setGammaNegative',
        ];
    }

    public function setPorches(ST7789Porches $porches): void
    {
        $this->sendCommand(ST7789OpCode::PORCH_CONTROL, $porches->toBytes());
        $this->config()->set('porches', $porches);
    }

    public function setGateVoltages(ST7789GateVoltages $voltages): void
    {
        $this->sendCommand(ST7789OpCode::GATE_CONTROL, [$voltages->toByte()]);
        $this->config()->set('gate_voltages', $voltages);
    }

    public function setVCOM(ST7789VCOM $v_com): void
    {
        $this->sendCommand(ST7789OpCode::VCOM_SETTING, [$v_com->toByte()]);
        $this->config()->set('v_com', $v_com);
    }

    public function setLCMControl(ST7789LCMControl $control): void
    {
        $this->sendCommand(ST7789OpCode::LCM_CONTROL, [$control->toByte()]);
        $this->config()->set('lcm_control', $control);
    }

    public function setGammaVoltage(ST7789GammaVoltage $voltage): void
    {
        $this->transport()->batch(function () use ($voltage): void {
            $this->sendCommand(ST7789OpCode::VDV_VRH_COMMAND_ENABLE, [(int) $voltage->from_commands, 0xFF]);
            $this->sendCommand(ST7789OpCode::VRH_SET, [$voltage->amplitude]);
            $this->sendCommand(ST7789OpCode::VDV_SET, [$voltage->offset]);
        });

        $this->config()->set('gamma_voltage', $voltage);
    }

    public function setFrameRate(ST7789FrameRate $rate): void
    {
        $this->sendCommand(ST7789OpCode::FRAME_RATE_CONTROL_NORMAL, [$rate->toByte()]);
        $this->config()->set('frame_rate', $rate);
    }

    public function setAnalogSupply(ST7789AnalogSupply $supply): void
    {
        $this->sendCommand(ST7789OpCode::POWER_CONTROL_1, $supply->toBytes());
        $this->config()->set('analog_supply', $supply);
    }

    public function setGammaPositive(ST77xxGamma $gamma): void
    {
        $this->sendCommand(ST7789OpCode::GAMMA_CORRECTION_POSITIVE, $gamma->toBytes());
        $this->config()->set('gamma_positive', $gamma);
    }

    public function setGammaNegative(ST77xxGamma $gamma): void
    {
        $this->sendCommand(ST7789OpCode::GAMMA_CORRECTION_NEGATIVE, $gamma->toBytes());
        $this->config()->set('gamma_negative', $gamma);
    }

    /** The reset and the whole init sequence as one transaction. */
    protected function _boot(): void
    {
        $config = $this->config();

        $this->transport()->batch(function () use ($config): void {
            $this->transport()->reset();
            $this->displayOff();
            $this->sleepModeOff();
            $this->setMADControl($config->get('mad_ctrl'));
            $this->setPixelFormat($config->get('color_mode'));
            $this->setPorches($config->get('porches'));
            $this->setGateVoltages($config->get('gate_voltages'));
            $this->setVCOM($config->get('v_com'));
            $this->setLCMControl($config->get('lcm_control'));
            $this->setGammaVoltage($config->get('gamma_voltage'));
            $this->setFrameRate($config->get('frame_rate'));
            $this->setAnalogSupply($config->get('analog_supply'));
            $this->setGammaPositive($config->get('gamma_positive'));
            $this->setGammaNegative($config->get('gamma_negative'));
            $this->setDisplayInversion($config->get('invert_display'));
            $this->setNormalDisplayMode(true);
            $this->displayOn();
        });
    }
}
