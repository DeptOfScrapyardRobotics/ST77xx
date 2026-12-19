---
type: Reference
title: Panel settings
description: Properties and the setters behind them, MADCTL, and orientation with size and offsets following.
tags: [settings, properties, madctl, orientation]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T06:30:00Z }
sources:
  - id: api
    resource: src/Concerns/ST77xxAPI.php
    title: ST77xxAPI
  - id: mad
    resource: src/Breakouts/ST77xxMADControl.php
    title: ST77xxMADControl
  - id: orientation
    resource: src/Enums/ST77xxOrientation.php
    title: ST77xxOrientation
  - id: tests
    resource: tests/OrientationTest.php
    title: orientation tests
---

# Properties

`settings()` maps each key to its setter; `__get` and `__set` read that one map.[^api] A chip adds its registers to it ([controllers](/controllers.md)).

Shared: `display_on` → `setDisplay`; `sleep_mode_on` → `setSleepMode`; `invert_display` → `setDisplayInversion`; `orientation` → `setOrientation`; `mad_ctrl` → `setMADControl`; `color_mode` → `setPixelFormat`. Any other name → `invalidProperty`. Size and offsets: `width()`, `height()`, `config()->get()`.

A setter writes the chip, then the configuration. The driver never reads the controller.

# MADCTL

`ST77xxMADControl(orientation, bgr, refresh_bottom_to_top, refresh_right_to_left)` → bits 7–5 MY MX MV, 4 ML, 3 BGR, 2 MH.[^mad] `turnedTo()` changes the orientation and keeps the rest.

# Orientation

`ST77xxOrientation` is the eight values of MY MX MV.[^orientation]

| Case | MY MX MV |
|---|---|
| `NORMAL` | 000 |
| `TRANSPOSED` | 001 |
| `MIRRORED_LEFT_RIGHT` | 010 |
| `ROTATED_90` | 011 |
| `MIRRORED_TOP_BOTTOM` | 100 |
| `ROTATED_270` | 101 |
| `ROTATED_180` | 110 |
| `TRANSPOSED_180` | 111 |

Configured `width`, `height`, `x_offset`, `y_offset` and `orientation` describe one picture together. A later turn moves all four: the glass's window is found in RAM under the old orientation, then addressed under the new one. RAM: ST7735 132×162, ST7789 240×320, ST7796 320×480. MX mirrors RAM columns and MY RAM rows whatever MV does. Checked against Adafruit's 135×240 ST7789 rotations: `ROTATED_180` (52, 40), `ROTATED_270` (40, 53), `NORMAL` (53, 40), `ROTATED_90` (40, 52). A 240×240 glass has an offset, 80, only where MY is set.[^tests]

# Related

* [drawing](/drawing.md) · [controllers](/controllers.md)

[^api]: ST77xxAPI
[^mad]: ST77xxMADControl
[^orientation]: ST77xxOrientation
[^tests]: orientation tests
