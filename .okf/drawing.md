---
type: Guide
title: Drawing frames
description: FormatSpec, packing, transmit() windows and offsets, mode-neutral fill(), color-mode switching, piping from memory, live timings.
tags: [drawing, formatspec, transmit, rgb565, framebuffer]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-02T03:49:30Z }
sources:
  - id: memory
    resource: src/Concerns/ST77xxMemoryWrites.php
    title: ST77xxMemoryWrites
  - id: panel
    resource: src/ST7789/ST7789.php
    title: ST7789::transmit() / generateFormatSpec()
  - id: api
    resource: src/ST7789/Concerns/ST7789API.php
    title: setAddressWindow()
  - id: fill
    resource: src/ST77xxFills.php
    title: ST77xxFills
  - id: native
    resource: venusian/topside:src/Surface/NutsAndBolts/FormatSpec.php
    title: Surface FormatSpec
  - id: pipes
    resource: src/Concerns/ST77xxPipes.php
    title: ST77xxPipes
---

# FormatSpec

`ROW_MAJOR`, `BitDepth::from(color_mode->bitsPerPixel())`, `TOP_TO_BOTTOM`, `Endianness::MSB`.[^panel] Built in ctor; rebuilt by `setPixelFormat()`.

16-bit: 2 bytes/pixel, high first (red = `F8 00`). 18-bit: 3 bytes, each channel left-aligned (`FC 00 00`). Row by row, left → right. 320×240 at 16-bit = 153 600 bytes.

# Packing

Whoever produces the bytes packs them per `formatSpec()`[^native]; the panel converts nothing. A window's bytes are its rows, w × h × bytes per pixel.

# transmit()

`transmit(int $origin_x, int $origin_y, array $raw_data, ?int $frame_width = null, ?int $frame_height = null)` → `setAddressWindow()` → `2C` → `data()`.[^panel]

Window:[^api] `2A x0h x0l x1h x1l`, `2B y0h y0l y1h y1l`; `x0 = x + x_offset`, `x1 = x0 + w − 1`, same for y.

# Piping

All three chips implement gpio/contracts `PipeablePanel` via `ST77xxPipes`.[^pipes] `openWindow(x, y, w, h)` → `setAddressWindow()` → `2C` → DC high (`beginData()`). Bytes then go on `pixelBus()->writeFrom([[address, length], …])`, read straight from memory. `pixelBus()` = the SPI transport when it implements `WritesFromMemory` (Pi spidev, `PosixSPITransport`), else `null` (FT232H). A caller drives it: one window + one `writeFrom()` per changed region.

# transmitFrom()

All three chips implement gpio/contracts `TransmitsFromMemory` through one trait, `ST77xxMemoryWrites`.[^memory] `transmitFrom(x, y, spans, w, h)` → refuses a width that is not a whole number of `formatSpec()->granularity()[0]` columns (`windowNotWholePixels()`, only at 12-bit) and a span total other than `formatSpec()->rowBytes(w) × h` (`wrongByteCount()`), both before any command → `setAddressWindow()` → `2C` → `transport()->dataFrom(spans)`. `dataFrom()` regroups spans into packets of at most `max_packet_size` bytes, cut by address; the SPI transport sends each with DC high as one `WritesFromMemory::writeFrom()`, checked (`spiWriteFailed`); a bus without the contract → `busCannotSendFromMemory()` naming bus class and contract. No byte read in PHP, no mode table in the chip. `transmit()`, `openWindow()` and `pixelBus()` unchanged. Pinned per chip by `TransmitFromMemoryTest`.

# fill()

`fill(int $red, int $green, int $blue)`, channels 0–255 else `invalidRegisterValue`. Unit from current `formatSpec()->bit_depth`:[^fill]

| Depth | Unit | Bytes |
|---|---|---|
| B12 | pixel pair | `RG BR GB` nibbles; odd count padded |
| B16 | pixel | RGB565 high, low |
| B18 | pixel | `R&FC G&FC B&FC` |

Full window, `2C`, chunks of whole units ≤ `max_packet_size`.

# Mode switching

`setPixelFormat()` / `color_mode` any time → COLMOD + FormatSpec rebuilt → next `fill()` / packer follows.

# Live reference

2026-10-04, 16-bit, 10 MHz, picture checked by eye:

| Bench | Boot | fill() | Full frame | 64×64 region | 10 frames |
|---|---|---|---|---|---|
| FT232H, ST7789 240×320, 2048-byte packets | 228 ms | 280–370 ms | 182–229 ms (153 600 B) | 17 ms | 5.4 fps |
| Pi 5 spidev0.0, ST7796 480×320, 4092-byte packets | 163 ms | 273–278 ms | 273–277 ms (307 200 B) | 8 ms | 3.7 fps |
| Pi 5 spidev0.0, ST7796 480×320, `transmitFrom()`, DC GPIO22, RST GPIO24 (bus took every write; watched on 2026-12-01: the eight bars and the bordered block shown as sent, colors, order and place right) | 166 ms | — | 250 ms (307 200 B) | 7 ms | — |

Pi frame ≈ 307 200 B × 8 / 10 MHz = 246 ms: clock-bound.

# Related

* [settings](/settings.md) · [controllers](/controllers.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^panel]: ST7789::transmit() / generateFormatSpec()
[^api]: setAddressWindow()
[^fill]: ST77xxFills
[^native]: Surface FormatSpec
[^memory]: ST77xxMemoryWrites
[^pipes]: ST77xxPipes
