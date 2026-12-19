<?php

namespace DeptOfScrapyardRobotics\Displays\ST77xx\ST7796;

use Closure;
use DeptOfScrapyardRobotics\Displays\ST77xx\Breakouts\ST77xxGamma;
use DeptOfScrapyardRobotics\Displays\ST77xx\Enums\ST77xxColorMode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796DisplayFunction;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796DriverCurrents;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796GammaVoltage;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796InversionControl;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796OutputTiming;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Breakouts\ST7796VCOM;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums\ST7796CommandSet;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST7796\Enums\ST7796OpCode;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxException;
use DeptOfScrapyardRobotics\Displays\ST77xx\ST77xxPanel;

/** A color TFT of up to 320×480 pixels, at 16 or 18 bits a pixel. */
class ST7796 extends ST77xxPanel
{
    private bool $unlocked = false;

    protected static function configurationClass(): string
    {
        return ST7796Configuration::class;
    }

    protected static function ramGeometry(): array
    {
        return [320, 480];
    }

    /** Both halves carry the depth: bits 6-4 for the RGB interface, bits 2-0 for this one. */
    protected static function pixelFormatByte(ST77xxColorMode $mode): int
    {
        return $mode === ST77xxColorMode::COLOR12 ? throw ST77xxException::invalidColorMode(12, 'ST7796') : $mode->value << 4 | $mode->value;
    }

    protected static function settings(): array
    {
        return [
            ...parent::settings(),
            'inversion_control' => 'setInversionControl',
            'display_function' => 'setDisplayFunction',
            'output_timing' => 'setOutputTiming',
            'gamma_voltage' => 'setGammaVoltage',
            'driver_currents' => 'setDriverCurrents',
            'v_com' => 'setVCOM',
            'gamma_positive' => 'setGammaPositive',
            'gamma_negative' => 'setGammaNegative',
        ];
    }

    /**
     * Everything sent inside $body with the chip's own registers unlocked, as one transaction. The chip ignores them
     * otherwise, so each setter below goes through here.
     *
     * @param  Closure(): void  $body
     */
    public function unlocked(Closure $body): void
    {
        if ($this->unlocked) {
            $body();

            return;
        }

        $this->unlocked = true;

        try {
            $this->transport()->batch(function () use ($body): void {
                $this->sendCommand(ST7796OpCode::COMMAND_SET_CONTROL, [ST7796CommandSet::ENABLE_EXTENSION_PART_1->value]);
                $this->sendCommand(ST7796OpCode::COMMAND_SET_CONTROL, [ST7796CommandSet::ENABLE_EXTENSION_PART_2->value]);
                $body();
                $this->sendCommand(ST7796OpCode::COMMAND_SET_CONTROL, [ST7796CommandSet::DISABLE_EXTENSION_PART_1->value]);
                $this->sendCommand(ST7796OpCode::COMMAND_SET_CONTROL, [ST7796CommandSet::DISABLE_EXTENSION_PART_2->value]);
            });
        } finally {
            $this->unlocked = false;
        }
    }

    public function setInversionControl(ST7796InversionControl $control): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::DISPLAY_INVERSION_CONTROL, [$control->toByte()]));
        $this->config()->set('inversion_control', $control);
    }

    public function setDisplayFunction(ST7796DisplayFunction $function): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::DISPLAY_FUNCTION_CONTROL, $function->toBytes()));
        $this->config()->set('display_function', $function);
    }

    public function setOutputTiming(ST7796OutputTiming $timing): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::DISPLAY_OUTPUT_CTRL_ADJUST, $timing->toBytes()));
        $this->config()->set('output_timing', $timing);
    }

    public function setGammaVoltage(ST7796GammaVoltage $voltage): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::POWER_CONTROL_2, [$voltage->toByte()]));
        $this->config()->set('gamma_voltage', $voltage);
    }

    public function setDriverCurrents(ST7796DriverCurrents $currents): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::POWER_CONTROL_3, [$currents->toByte()]));
        $this->config()->set('driver_currents', $currents);
    }

    public function setVCOM(ST7796VCOM $v_com): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::VCOM_CONTROL, [$v_com->toByte()]));
        $this->config()->set('v_com', $v_com);
    }

    public function setGammaPositive(ST77xxGamma $gamma): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::GAMMA_CORRECTION_POSITIVE, $gamma->toBytes()));
        $this->config()->set('gamma_positive', $gamma);
    }

    public function setGammaNegative(ST77xxGamma $gamma): void
    {
        $this->unlocked(fn () => $this->sendCommand(ST7796OpCode::GAMMA_CORRECTION_NEGATIVE, $gamma->toBytes()));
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
            $this->unlocked(function () use ($config): void {
                $this->setMADControl($config->get('mad_ctrl'));
                $this->setPixelFormat($config->get('color_mode'));
                $this->setInversionControl($config->get('inversion_control'));
                $this->setDisplayFunction($config->get('display_function'));
                $this->setOutputTiming($config->get('output_timing'));
                $this->setGammaVoltage($config->get('gamma_voltage'));
                $this->setDriverCurrents($config->get('driver_currents'));
                $this->setVCOM($config->get('v_com'));
                $this->setGammaPositive($config->get('gamma_positive'));
                $this->setGammaNegative($config->get('gamma_negative'));
            });
            $this->setDisplayInversion($config->get('invert_display'));
            $this->setNormalDisplayMode(true);
            $this->displayOn();
        });
    }
}
