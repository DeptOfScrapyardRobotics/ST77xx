<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7735;

use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735Amplifiers;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735AnalogSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735FrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735Gamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735GateSupply;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735InversionControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735PartialFrameRate;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Breakouts\ST7735VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7735\Enums\ST7735OpCode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxPanel;

/** A color TFT of up to 132×162 pixels. */
class ST7735 extends ST77xxPanel
{
    protected static function configurationClass(): string
    {
        return ST7735Configuration::class;
    }

    protected static function ramGeometry(): array
    {
        return [132, 162];
    }

    protected static function pixelFormatByte(ST77xxColorMode $mode): int
    {
        return $mode->value;
    }

    protected static function settings(): array
    {
        return [
            ...parent::settings(),
            'frame_rate' => 'setFrameRate',
            'idle_frame_rate' => 'setIdleFrameRate',
            'partial_frame_rate' => 'setPartialFrameRate',
            'inversion_control' => 'setInversionControl',
            'analog_supply' => 'setAnalogSupply',
            'gate_supply' => 'setGateSupply',
            'amplifiers' => 'setAmplifiers',
            'idle_amplifiers' => 'setIdleAmplifiers',
            'partial_amplifiers' => 'setPartialAmplifiers',
            'v_com' => 'setVCOM',
            'gamma_positive' => 'setGammaPositive',
            'gamma_negative' => 'setGammaNegative',
        ];
    }

    public function setFrameRate(ST7735FrameRate $rate): void
    {
        $this->sendCommand(ST7735OpCode::FRAME_RATE_CONTROL_NORMAL, $rate->toBytes());
        $this->config()->set('frame_rate', $rate);
    }

    public function setIdleFrameRate(ST7735FrameRate $rate): void
    {
        $this->sendCommand(ST7735OpCode::FRAME_RATE_CONTROL_IDLE, $rate->toBytes());
        $this->config()->set('idle_frame_rate', $rate);
    }

    public function setPartialFrameRate(ST7735PartialFrameRate $rate): void
    {
        $this->sendCommand(ST7735OpCode::FRAME_RATE_CONTROL_PARTIAL, $rate->toBytes());
        $this->config()->set('partial_frame_rate', $rate);
    }

    public function setInversionControl(ST7735InversionControl $control): void
    {
        $this->sendCommand(ST7735OpCode::INVERSION_CONTROL, [$control->toByte()]);
        $this->config()->set('inversion_control', $control);
    }

    public function setAnalogSupply(ST7735AnalogSupply $supply): void
    {
        $this->sendCommand(ST7735OpCode::POWER_CONTROL_1, $supply->toBytes());
        $this->config()->set('analog_supply', $supply);
    }

    public function setGateSupply(ST7735GateSupply $supply): void
    {
        $this->sendCommand(ST7735OpCode::POWER_CONTROL_2, [$supply->toByte()]);
        $this->config()->set('gate_supply', $supply);
    }

    public function setAmplifiers(ST7735Amplifiers $amplifiers): void
    {
        $this->sendCommand(ST7735OpCode::POWER_CONTROL_3, $amplifiers->toBytes());
        $this->config()->set('amplifiers', $amplifiers);
    }

    public function setIdleAmplifiers(ST7735Amplifiers $amplifiers): void
    {
        $this->sendCommand(ST7735OpCode::POWER_CONTROL_4, $amplifiers->toBytes());
        $this->config()->set('idle_amplifiers', $amplifiers);
    }

    public function setPartialAmplifiers(ST7735Amplifiers $amplifiers): void
    {
        $this->sendCommand(ST7735OpCode::POWER_CONTROL_5, $amplifiers->toBytes());
        $this->config()->set('partial_amplifiers', $amplifiers);
    }

    public function setVCOM(ST7735VCOM $v_com): void
    {
        $this->sendCommand(ST7735OpCode::VCOM_CONTROL_1, [$v_com->toByte()]);
        $this->config()->set('v_com', $v_com);
    }

    public function setGammaPositive(ST7735Gamma $gamma): void
    {
        $this->sendCommand(ST7735OpCode::GAMMA_CORRECTION_POSITIVE, $gamma->toBytes());
        $this->config()->set('gamma_positive', $gamma);
    }

    public function setGammaNegative(ST7735Gamma $gamma): void
    {
        $this->sendCommand(ST7735OpCode::GAMMA_CORRECTION_NEGATIVE, $gamma->toBytes());
        $this->config()->set('gamma_negative', $gamma);
    }

    /** The reset and the whole init sequence as one transaction. */
    protected function _boot(): void
    {
        $config = $this->config();

        $this->transport()->batch(function () use ($config): void {
            $this->transport()->reset();
            $this->softwareReset();
            $this->transport()->pause(150_000);
            $this->sleepModeOff();
            $this->setFrameRate($config->get('frame_rate'));
            $this->setIdleFrameRate($config->get('idle_frame_rate'));
            $this->setPartialFrameRate($config->get('partial_frame_rate'));
            $this->setInversionControl($config->get('inversion_control'));
            $this->setAnalogSupply($config->get('analog_supply'));
            $this->setGateSupply($config->get('gate_supply'));
            $this->setAmplifiers($config->get('amplifiers'));
            $this->setIdleAmplifiers($config->get('idle_amplifiers'));
            $this->setPartialAmplifiers($config->get('partial_amplifiers'));
            $this->setVCOM($config->get('v_com'));
            $this->setDisplayInversion($config->get('invert_display'));
            $this->setMADControl($config->get('mad_ctrl'));
            $this->setPixelFormat($config->get('color_mode'));
            $this->setGammaPositive($config->get('gamma_positive'));
            $this->setGammaNegative($config->get('gamma_negative'));
            $this->setNormalDisplayMode(true);
            $this->transport()->pause(10_000);
            $this->displayOn();
            $this->transport()->pause(100_000);
        });
    }
}
