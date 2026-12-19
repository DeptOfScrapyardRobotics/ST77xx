---
type: Guide
title: Drawing frames
description: layout() and packing, transmit() windows, sends from memory, piping, fill(), live timings.
tags: [drawing, layout, transmit, rgb565, memory]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T06:30:00Z }
sources:
  - id: panel
    resource: src/ST77xxPanel.php
    title: ST77xxPanel
  - id: mode
    resource: src/Enums/ST77xxColorMode.php
    title: ST77xxColorMode
  - id: api
    resource: src/Concerns/ST77xxAPI.php
    title: setAddressWindow()
  - id: tests
    resource: tests/TransmitFromMemoryTest.php
    title: memory tests
---

# Layout

`layout()` follows `color_mode`.[^mode] Rows top to bottom, pixels left to right. Whoever produces the bytes packs them; the panel converts nothing.

| Mode | `PanelLayout` | Bytes |
|---|---|---|
| `COLOR12` | `RGB444_PACKED` | 3 for 2 pixels: `RG BR GB` |
| `COLOR16` | `RGB565_HIGH_BYTE_FIRST` | 2 |
| `COLOR18` | `RGB666_PADDED` | 3, each channel in the top six bits |

# Windows

`transmit(x, y, list, w, h)` and `transmitFrom(x, y, spans, w, h)` check the window is on the panel, its width a whole number of units (even at 12-bit) and the bytes exactly w × h, before anything is sent.[^panel] Then one transaction: `2A x0h x0l x1h x1l`, `2B y0h y0l y1h y1l`, `2C`, the bytes. The configured offsets are added to both addresses.[^api]

`transmitFrom()` sends `[address, length]` spans; no byte passes through PHP. Spans are cut by address at `max_packet_size`.[^tests] A bus without `WritesFromMemory` → `busCannotSend()`.

# Piping

`openWindow(x, y, w, h)` sends the window and `2C`, and leaves DC high. The bytes then go on `pixelBus()->writeFrom([[address, length], …])`. `pixelBus()` is null when the SPI transport cannot write from memory.

# fill()

`fill(r, g, b)`, channels 0–255, scaled to the mode in force. One window, one transaction.

# Live reference

2026-12-15, 16-bit, through `conjure()`:

| Bench | Boot | `fill()` | Frame from memory | Frame from a list | 64×64 | 8×8 |
|---|---|---|---|---|---|---|
| FT232H, ST7789 settings, 240×240 at 30 MHz, CS/DC/RST on unwired C0–C2, so no picture | 300 ms | 36 ms | 36.5 ms (wire 30.7) | 37.9 ms | 2.9 ms | 0.28 ms |
| Pi Zero 2 W spidev0.0, ST7789 hat, 240×240 at 32 MHz | 295 ms | 39 ms | 38 ms | 54 ms | 3.3 ms | 0.66 ms |
| the same at 8 MHz | 309 ms | 122 ms | 125 ms | 138 ms | 9.2 ms | 0.76 ms |
| Pi 5 spidev0.0, ST7796 settings, 480×320 at 10 MHz, nobody watching | 267 ms | 249 ms | 249 ms (wire 246) | 255 ms | 6.9 ms | 0.32 ms |

The hat's picture was photographed on 2026-12-15 in `NORMAL`: red border whole on all four sides, white F, blue field, not mirrored. It sat a quarter turn from the board's lettering. `ROTATED_270` reads upright with the K1–K4 labels, at RAM offset (80, 0), watched the same day at 32 MHz. The maker's code sends MADCTL `60` (`ROTATED_90`) and turns its pictures 180° before sending.

260 ms of a boot is waits: 140 in `reset()`, 120 after `11`.

# Related

* [settings](/settings.md) · [controllers](/controllers.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^panel]: ST77xxPanel
[^mode]: ST77xxColorMode
[^api]: setAddressWindow()
[^tests]: memory tests

# A panel the kernel drives

`ST77xxPanel::kernelFirmware($panel)` boots the chip onto `KernelFirmwareTransport`, which keeps the commands as the file `panel-mipi-dbi` loads: `MIPI DBI` padded to 15 bytes, version 1, then opcode, count, parameters. Opcode 0 is a pause of at most 255 ms. The reset is left out, because the driver pulses the line and waits 120 ms itself. 16-bit color only. The overlay's offsets, not the file, place the window.
