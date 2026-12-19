---
type: Runbook
title: Hardware smoke
description: Proving a change on a real panel with a scratch script booted through the real provider.
tags: [hardware, smoke, raspberry-pi, ft232h, spi]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T06:30:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresOverSPI.php
    title: ConjuresOverSPI
---

# Rule

The Pest suite stays hardware-free. Panels are proven by scratch scripts outside the repo, never committed. Someone watches the panel: a run with no eyes on it proves only that the bus took the bytes.

# Bench

| Panel | Bus | DC | RST | Backlight |
|---|---|---|---|---|
| ST7789 240×240 on the Seengreat 1.3-inch hat, Raspberry Pi Zero (`pi0`), driver `native` | spidev0.0 | GPIO25 | GPIO27 | GPIO24 |

The Pi 5's ST7796 belongs to the kernel's MIPI-DBI SPI driver: never drive it from here.

# Scratch project

A Composer project outside the repo: this package, the framework's `gpio/*` components and the adapter by path repository, pinned as the [testing](/runbooks/testing.md) workbench has them. A container with `config`, `circuit`, `gpio.spi` and `gpio.digital`, then this package's provider, then `app('circuit')->conjure('st7789')`.[^factory] Announce each run with `say` before the panel lights. Remove the copy from the Pi after.

# Checks

1. `conjure()`: booted, size, layout, boot time.
2. `fill()` red, green, blue: colors right (`bgr` and inversion).
3. A frame that no turn maps onto itself: a red border and a white F in the top left corner, from memory and from a list.
4. A 64×64 region: the rest unchanged.
5. Each rotation, the frame sent again after it.
6. 18-bit color and back; `invert_display`; `display_on` off and on; `close()`.

Expected numbers: [drawing live reference](/drawing.md#live-reference).

# Related

* [drawing](/drawing.md) · [connecting](/connecting.md) · [settings](/settings.md)

[^factory]: ConjuresOverSPI
