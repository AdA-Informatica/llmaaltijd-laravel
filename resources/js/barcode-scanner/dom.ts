/**
 * Small DOM helpers shared by the scanner modules.
 */

import type { Box } from './types';

/**
 * Finds required component markup and fails with a useful selector when the
 * Blade contract and TypeScript implementation drift apart.
 *
 * @param root Scanner component root.
 * @param selector Selector relative to the scanner root.
 */
export function requiredElement<T extends Element>(root: HTMLElement, selector: string): T {
    const element = root.querySelector<T>(selector);

    if (element === null) {
        throw new Error(`Barcode scanner element is missing: ${selector}`);
    }

    return element;
}

/**
 * Returns a required canvas context with an error that identifies its purpose.
 *
 * @param canvas Canvas that owns the requested context.
 * @param options Optional rendering-context configuration.
 */
export function requiredCanvasContext(
    canvas: HTMLCanvasElement,
    options?: CanvasRenderingContext2DSettings,
): CanvasRenderingContext2D {
    const context = canvas.getContext('2d', options);

    if (context === null) {
        throw new Error('Barcode scanner could not create a 2D canvas context.');
    }

    return context;
}

/**
 * Applies a box as absolute CSS position and size.
 *
 * @param element Absolutely positioned element.
 * @param box Geometry in scanner CSS pixels.
 */
export function applyBoxStyle(element: HTMLElement, box: Box): void {
    element.style.left = `${box.x}px`;
    element.style.top = `${box.y}px`;
    element.style.width = `${box.width}px`;
    element.style.height = `${box.height}px`;
}

/**
 * Reports whether the user currently asks for reduced motion.
 */
export function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}
