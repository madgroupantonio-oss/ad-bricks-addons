## GSAP animations

This module requires Bricks and SNN Child, and replaces the hand-written `data-animate`.

1. In Bricks select an element and open the **SupermegaYeah Animation** group.
2. Choose a **Preset**.
3. If needed, change **When it starts**, duration, delay and curve. Empty means the preset's value.
4. Save and look at the page: the animation does not show in the editor.

| Preset group | Examples |
| --- | --- |
| Entrance | Fade, from below, zoom in, into focus, wipe |
| Scroll | Parallax, sideways slide, rotation, fade out |
| Continuous | Floating, swinging, pulsing |
| SVG | Path drawing |
| Interaction | Lift, magnet toward the mouse, 3D tilt |
| Layout and Custom | Layout change with a CSS class, values you write |

- **Children in sequence (stagger)**, on a container, animates the inner elements one after the other.
- **On tablet only**, **On phone only** and **Turn off on** change or remove the animation per device.
- If the element already has a hand-written `data-animate`, that one wins.
