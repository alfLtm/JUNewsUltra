# Embla Carousel a Floating UI

Uloženo pro pozdější použití. Obě knihovny fungují bez Reactu, jQuery i npm. Licence MIT.

Ukázka: otevřete `demo.html` v prohlížeči (funguje i z disku, bez serveru).

| Knihovna | Verze | Soubory ve `vendor/` |
|---|---|---|
| [Embla Carousel](https://github.com/davidjerleke/embla-carousel) | 8.6.0 | `embla-carousel.umd.js`, `embla-carousel-autoplay.umd.js` (jen pro automatické přehrávání) |
| [Floating UI](https://github.com/floating-ui/floating-ui) | 1.8.1 | `floating-ui.core.umd.min.js`, `floating-ui.dom.umd.min.js` (načíst v tomto pořadí) |

## Karusel

```html
<div class="embla">            <!-- overflow: hidden -->
  <div class="embla__track">   <!-- display: flex -->
    <div class="embla__slide">…</div>  <!-- flex: 0 0 100%; min-width: 0 -->
  </div>
</div>
<script>
  const api = EmblaCarousel(document.querySelector('.embla'), { loop: true });
  api.scrollNext();
</script>
```

## Tooltip

```js
const { computePosition, offset, flip, shift } = FloatingUIDOM;
computePosition(button, tooltip, {
  placement: 'top',
  middleware: [offset(8), flip(), shift({ padding: 8 })],
}).then(({ x, y }) => Object.assign(tooltip.style, { left: x + 'px', top: y + 'px' }));
```

Prvek s tooltipem musí mít `position: absolute; top: 0; left: 0;`.

## Než to půjde do modulu

Tato složka se do instalačního balíčku nedostane (`build.xml` bere jen `packages/` a `language/`).
Pro modul je potřeba soubory zkopírovat do `packages/` a načíst je ze šablony.
