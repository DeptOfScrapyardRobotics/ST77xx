---
type: Reference
title: Controllers: boot and registers
description: Boot sequence as sent, defaults and register breakouts of the ST7735, ST7789 and ST7796.
tags: [st7735, st7789, st7796, boot, configuration, registers]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T06:30:00Z }
sources:
  - id: st7735
    resource: src/ST7735/ST7735.php
    title: ST7735
  - id: st7789
    resource: src/ST7789/ST7789.php
    title: ST7789
  - id: st7796
    resource: src/ST7796/ST7796.php
    title: ST7796
  - id: tests
    resource: tests/BootTest.php
    title: boot tests
---

Each boot is one transaction, and starts with the transport's `reset()`. The bytes are the vendors' published init sequences.[^tests]

# ST7735

Boot:[^st7735] `01` +150 ms; `11` +120 ms; `B1`/`B2` `01 2C 2D`; `B3` `01 2C 2D 01 2C 2D`; `B4 07`; `C0 A2 02 84`; `C1 C5`; `C2 0A 00`; `C3 8A 2A`; `C4 8A EE`; `C5 0E`; `20|21`; `36 C8`; `3A 05`; `E0`/`E1` 16 bytes; `13` +10 ms; `29` +100 ms.

128×128, `ROTATED_180`, `bgr`, not inverted. RAM 132×162.

| Key | Breakout | Command |
|---|---|---|
| `frame_rate`, `idle_frame_rate` | `ST7735FrameRate` | `B1`, `B2` |
| `partial_frame_rate` | `ST7735PartialFrameRate` | `B3` |
| `inversion_control` | `ST7735InversionControl` | `B4` |
| `analog_supply`, `gate_supply` | `ST7735AnalogSupply`, `ST7735GateSupply` | `C0`, `C1` |
| `amplifiers`, `idle_amplifiers`, `partial_amplifiers` | `ST7735Amplifiers` | `C2`, `C3`, `C4` |
| `v_com` | `ST7735VCOM` | `C5` |
| `gamma_positive`, `gamma_negative` | `ST7735Gamma` | `E0`, `E1` |

# ST7789

Boot:[^st7789] `28`; `11` +120 ms; `36 00`; `3A 55`; `B2 0C 0C 00 33 33`; `B7 35`; `BB 19`; `C0 2C`; `C2 01 FF`; `C3 12`; `C4 20`; `C6 0F`; `D0 A4 A1`; `E0`/`E1` 14 bytes; `21|20`; `13`; `29`.

240×240, `NORMAL`, inverted (IPS). RAM 240×320.

| Key | Breakout | Command |
|---|---|---|
| `porches` | `ST7789Porches` | `B2` |
| `gate_voltages` | `ST7789GateVoltages` | `B7` |
| `v_com` | `ST7789VCOM` | `BB` |
| `lcm_control` | `ST7789LCMControl` | `C0` |
| `gamma_voltage` | `ST7789GammaVoltage` | `C2`, `C3`, `C4` together |
| `frame_rate` | `ST7789FrameRate` | `C6` |
| `analog_supply` | `ST7789AnalogSupply` | `D0` |
| `gamma_positive`, `gamma_negative` | `ST77xxGamma` | `E0`, `E1` |

# ST7796

Boot:[^st7796] `28`; `11` +120 ms; `F0 C3`; `F0 96`; `36 28`; `3A 55`; `B4 01`; `B6 80 02 3B`; `E8 40 8A 00 00 29 19 A5 33`; `C1 06`; `C2 A7`; `C5 18`; `E0`/`E1` 14 bytes; `F0 3C`; `F0 69`; `20|21`; `13`; `29`.

480×320, `TRANSPOSED`, `bgr`, not inverted, 4092-byte packets. RAM 320×480. No 12-bit mode: its datasheet lists 16 and 18 bits.

The chip takes its own registers only between the `F0` pairs. Each setter goes through `unlocked()`, which joins an unlock already open.

| Key | Breakout | Command |
|---|---|---|
| `inversion_control` | `ST7796InversionControl` | `B4` |
| `display_function` | `ST7796DisplayFunction` | `B6` |
| `output_timing` | `ST7796OutputTiming` | `E8` |
| `gamma_voltage` | `ST7796GammaVoltage` | `C1` |
| `driver_currents` | `ST7796DriverCurrents` | `C2` |
| `v_com` | `ST7796VCOM` | `C5` |
| `gamma_positive`, `gamma_negative` | `ST77xxGamma` | `E0`, `E1` |

# Related

* [settings](/settings.md) · [overview](/overview.md)

[^st7735]: ST7735
[^st7789]: ST7789
[^st7796]: ST7796
[^tests]: boot tests
