/**
 * Synchronized HTML border and SVG cutout rendering for scanner feedback.
 */

import { applyBoxStyle, prefersReducedMotion } from './dom';
import type { Box } from './types';

/** DOM elements required by the outline renderer. */
interface OutlineElements {
    root: HTMLElement;
    outline: HTMLElement;
    message: HTMLElement;
    successRing: HTMLElement;
    overlay: SVGSVGElement;
    maskBackground: SVGRectElement;
    maskCutout: SVGRectElement;
    overlayBackground: SVGRectElement;
}

/** Public operations exposed to the scanner orchestrator. */
export interface OutlineController {
    place(box: Box): void;
    fit(box: Box, angle: number): void;
    anchorMessage(): void;
    reveal(box: Box): Promise<void>;
    animateTo(box: Box, angle: number): Promise<void>;
    animateSuccess(): Promise<void>;
    reset(): void;
}

/** Scale of the confirmed outline at a point in the success pulse. */
interface PulseKeyframe {
    progress: number;
    scale: number;
}

/**
 * Renders one animation frame and reports whether another frame is needed.
 *
 * @param elapsed Milliseconds since the animation started.
 */
type AnimationFrame = (elapsed: number) => boolean;

/** Duration of the guide reveal and the morph onto a detected barcode. */
const MORPH_DURATION_MS = 300;

/** Duration of the scale pulse on the confirmed outline. */
const PULSE_DURATION_MS = 650;

/** Duration of the expanding success ring; the success sequence ends with it. */
const RING_DURATION_MS = 1000;

/** Extra scale the success ring has grown by when it disappears. */
const RING_GROWTH = 0.75;

/** Exponent shaping how quickly the success ring fades out. */
const RING_FADE_EXPONENT = 1.4;

/** Distance in CSS pixels between the message and the scanner edges or guide. */
const MESSAGE_SPACING = 16;

const PULSE_KEYFRAMES: readonly PulseKeyframe[] = [
    { progress: 0, scale: 1 },
    { progress: 0.33, scale: 1.1 },
    { progress: 0.66, scale: 0.96 },
    { progress: 1, scale: 1 },
];

/**
 * Decelerating cubic easing.
 *
 * @param progress Linear progress between 0 and 1.
 */
function easeOutCubic(progress: number): number {
    return 1 - ((1 - progress) ** 3);
}

/**
 * Symmetric sine easing.
 *
 * @param progress Linear progress between 0 and 1.
 */
function easeInOutSine(progress: number): number {
    return (1 - Math.cos(progress * Math.PI)) / 2;
}

/**
 * Interpolates every box dimension between two boxes.
 *
 * @param start Box at progress 0.
 * @param target Box at progress 1.
 * @param progress Eased progress between 0 and 1.
 */
function interpolateBox(start: Box, target: Box, progress: number): Box {
    return {
        x: start.x + ((target.x - start.x) * progress),
        y: start.y + ((target.y - start.y) * progress),
        width: start.width + ((target.width - start.width) * progress),
        height: start.height + ((target.height - start.height) * progress),
    };
}

/**
 * Returns the success-pulse scale for a point in the pulse.
 *
 * @param progress Linear pulse progress between 0 and 1.
 */
function pulseScale(progress: number): number {
    const endIndex = Math.max(
        1,
        PULSE_KEYFRAMES.findIndex((keyframe) => progress <= keyframe.progress),
    );
    const startKeyframe = PULSE_KEYFRAMES[endIndex - 1];
    const endKeyframe = PULSE_KEYFRAMES[endIndex];
    const segmentProgress = (progress - startKeyframe.progress)
        / (endKeyframe.progress - startKeyframe.progress);

    return startKeyframe.scale
        + ((endKeyframe.scale - startKeyframe.scale) * easeInOutSine(segmentProgress));
}

/**
 * Scales a box around its own center.
 *
 * @param box Box to scale.
 * @param scale Uniform scale factor.
 */
function scaleBoxFromCenter(box: Box, scale: number): Box {
    const centerX = box.x + (box.width / 2);
    const centerY = box.y + (box.height / 2);
    const width = box.width * scale;
    const height = box.height * scale;

    return {
        x: centerX - (width / 2),
        y: centerY - (height / 2),
        width,
        height,
    };
}

/**
 * Converts radians to the degrees expected by SVG transforms.
 *
 * @param angle Rotation in radians.
 */
function radiansToDegrees(angle: number): number {
    return angle * (180 / Math.PI);
}

/**
 * Owns the visible outline and SVG cutout as one geometry. Keeping these layers
 * together prevents their transitions from drifting apart.
 *
 * @param elements DOM elements used to render the scanner outline.
 */
export function createOutlineController(elements: OutlineElements): OutlineController {
    const {
        root,
        outline,
        message,
        successRing,
        overlay,
        maskBackground,
        maskCutout,
        overlayBackground,
    } = elements;

    let animationFrame: number | null = null;
    let animationResolver: (() => void) | null = null;
    let placedBox: Box | null = null;
    let placedAngle = 0;

    /**
     * Shows the message centred on a horizontal position without crossing the
     * scanner's horizontal edges.
     *
     * @param centerX Preferred horizontal centre.
     * @param top Top offset.
     * @param maxWidth Widest the message may wrap to.
     */
    const placeMessage = (centerX: number, top: number, maxWidth: number): void => {
        message.style.maxWidth = `${Math.min(maxWidth, root.clientWidth - (MESSAGE_SPACING * 2))}px`;
        message.hidden = false;

        const halfMessageWidth = message.offsetWidth / 2;
        const messageCenterX = Math.min(
            root.clientWidth - halfMessageWidth - MESSAGE_SPACING,
            Math.max(halfMessageWidth + MESSAGE_SPACING, centerX),
        );

        message.style.left = `${messageCenterX}px`;
        message.style.top = `${top}px`;
    };

    /**
     * Anchors the scanning instruction below the guide. The detection animation
     * does not move it; anchorMessage moves it to the confirmed barcode.
     *
     * @param box Unrotated guide geometry.
     */
    const positionMessage = (box: Box): void => {
        placeMessage(box.x + (box.width / 2), box.y + box.height + MESSAGE_SPACING, box.width);
    };

    /**
     * Places the message below the current outline, or above it when there is
     * no room below, using the outline's rotated bounds.
     */
    const anchorMessage = (): void => {
        if (placedBox === null) {
            return;
        }

        const { x, y, width, height } = placedBox;
        const centerY = y + (height / 2);
        const halfHeight = (Math.abs(width * Math.sin(placedAngle)) + Math.abs(height * Math.cos(placedAngle))) / 2;
        const below = centerY + halfHeight + MESSAGE_SPACING;

        placeMessage(x + (width / 2), below, root.clientWidth);

        const messageHeight = message.offsetHeight;

        if (below + messageHeight + MESSAGE_SPACING > root.clientHeight) {
            const above = centerY - halfHeight - MESSAGE_SPACING - messageHeight;
            const lowestVisible = root.clientHeight - messageHeight - MESSAGE_SPACING;

            message.style.top = `${Math.max(MESSAGE_SPACING, above >= MESSAGE_SPACING ? above : lowestVisible)}px`;
        }
    };

    /**
     * Keeps the dimmed SVG surround aligned with the visible outline.
     *
     * @param box Current outline geometry.
     * @param angle Rotation in radians.
     */
    const syncOverlay = ({ x, y, width, height }: Box, angle: number): void => {
        const centerX = x + (width / 2);
        const centerY = y + (height / 2);
        const scannerWidth = String(root.clientWidth);
        const scannerHeight = String(root.clientHeight);

        overlay.setAttribute('viewBox', `0 0 ${scannerWidth} ${scannerHeight}`);
        [maskBackground, overlayBackground].forEach((element) => {
            element.setAttribute('width', scannerWidth);
            element.setAttribute('height', scannerHeight);
        });
        maskCutout.setAttribute('x', String(x));
        maskCutout.setAttribute('y', String(y));
        maskCutout.setAttribute('width', String(width));
        maskCutout.setAttribute('height', String(height));
        maskCutout.setAttribute('transform', `rotate(${radiansToDegrees(angle)} ${centerX} ${centerY})`);
    };

    /**
     * Renders the border and dimmed cutout from the same geometry.
     *
     * @param box Current outline geometry.
     * @param angle Rotation in radians.
     */
    const render = (box: Box, angle = 0): void => {
        applyBoxStyle(outline, box);
        outline.style.transform = `rotate(${angle}rad)`;
        syncOverlay(box, angle);
        placedBox = { ...box };
        placedAngle = angle;
    };

    /**
     * Hides the success ring and removes its animated transform.
     */
    const hideSuccessRing = (): void => {
        successRing.style.opacity = '0';
        successRing.style.transform = '';
    };

    /**
     * Cancels a running animation while resolving its pending promise.
     */
    const cancel = (): void => {
        if (animationFrame !== null) {
            cancelAnimationFrame(animationFrame);
            animationFrame = null;
        }

        animationResolver?.();
        animationResolver = null;
        hideSuccessRing();
    };

    /**
     * Runs frames until the frame callback reports completion. The returned
     * promise also resolves when the animation is cancelled.
     *
     * @param frame Renders one frame and reports whether to continue.
     */
    const runAnimation = (frame: AnimationFrame): Promise<void> => new Promise((resolve) => {
        const startedAt = performance.now();
        animationResolver = resolve;

        const step = (now: number): void => {
            if (frame(now - startedAt)) {
                animationFrame = requestAnimationFrame(step);

                return;
            }

            animationFrame = null;
            animationResolver = null;
            resolve();
        };

        animationFrame = requestAnimationFrame(step);
    });

    /**
     * Immediately positions the unrotated scanning guide.
     *
     * @param box Target outline geometry.
     */
    const place = (box: Box): void => {
        cancel();
        positionMessage(box);
        render(box);
    };

    /**
     * Immediately moves the outline, its cutout and the message to new
     * geometry, for example after the scanner was resized. Running animations
     * end at their target.
     *
     * @param box Target outline geometry.
     * @param angle Target rotation in radians.
     */
    const fit = (box: Box, angle: number): void => {
        cancel();
        render(box, angle);
        anchorMessage();
    };

    /**
     * Morphs both the outline and its dimmed cutout over the same frames.
     *
     * @param targetBox Target outline geometry.
     * @param targetAngle Target rotation in radians.
     */
    const animateTo = (targetBox: Box, targetAngle: number): Promise<void> => {
        cancel();

        if (placedBox === null) {
            render(targetBox, targetAngle);

            return Promise.resolve();
        }

        const startBox = { ...placedBox };
        const startAngle = placedAngle;
        const shortestAngleDifference = Math.atan2(
            Math.sin(targetAngle - startAngle),
            Math.cos(targetAngle - startAngle),
        );

        return runAnimation((elapsed) => {
            const progress = Math.min(elapsed / MORPH_DURATION_MS, 1);
            const easedProgress = easeOutCubic(progress);

            render(
                interpolateBox(startBox, targetBox, easedProgress),
                startAngle + (shortestAngleDifference * easedProgress),
            );

            return progress < 1;
        });
    };

    /**
     * Reveals the initial guide by growing it from its center to the calculated
     * responsive dimensions. Reduced-motion users receive the final guide
     * immediately.
     *
     * @param box Calculated responsive guide geometry.
     */
    const reveal = (box: Box): Promise<void> => {
        if (prefersReducedMotion()) {
            place(box);

            return Promise.resolve();
        }

        cancel();
        positionMessage(box);
        render({
            x: box.x + (box.width / 2),
            y: box.y + (box.height / 2),
            width: 0,
            height: 0,
        });

        return animateTo(box, 0);
    };

    /**
     * Pulses the confirmed geometry while keeping the border, green fill and
     * surrounding SVG cutout on the same animation frames. An independent ring
     * expands from the original barcode geometry without inheriting the pulse.
     */
    const animateSuccess = (): Promise<void> => {
        cancel();

        if (placedBox === null || prefersReducedMotion()) {
            return Promise.resolve();
        }

        const baseBox = { ...placedBox };
        const baseAngle = placedAngle;

        applyBoxStyle(successRing, baseBox);

        return runAnimation((elapsed) => {
            const pulseProgress = Math.min(elapsed / PULSE_DURATION_MS, 1);
            const ringProgress = Math.min(elapsed / RING_DURATION_MS, 1);
            const ringScale = 1 + (RING_GROWTH * easeOutCubic(ringProgress));
            const ringOpacity = (1 - ringProgress) ** RING_FADE_EXPONENT;

            render(scaleBoxFromCenter(baseBox, pulseScale(pulseProgress)), baseAngle);
            successRing.style.opacity = String(ringOpacity);
            successRing.style.transform = `rotate(${baseAngle}rad) scale(${ringScale})`;

            if (ringProgress < 1) {
                return true;
            }

            hideSuccessRing();

            return false;
        });
    };

    /**
     * Clears animation state so a fresh scanner run starts from its guide.
     */
    const reset = (): void => {
        cancel();
        placedBox = null;
        placedAngle = 0;
        outline.style.transform = '';
        message.hidden = true;
    };

    return { place, fit, anchorMessage, reveal, animateTo, animateSuccess, reset };
}
