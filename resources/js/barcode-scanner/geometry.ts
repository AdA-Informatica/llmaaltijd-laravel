/**
 * Pure coordinate transformations shared by capture and overlay rendering.
 *
 * Geometry stays independent from the DOM so it can be verified without a browser.
 */

import type {
    BarcodeCorners,
    Box,
    CaptureRegion,
    CoverTransform,
    Dimensions,
    MeasuredBarcode,
    Point,
} from './types';

/** Width and height proportions of one responsive guide variant. */
interface GuideProportions {
    /** Guide width as a fraction of the scanner width. */
    widthRatio: number;
    /** Guide width divided by guide height. */
    aspectRatio: number;
    /** Largest guide height as a fraction of the scanner height. */
    maxHeightRatio: number;
}

const MAX_GUIDE_WIDTH = 520;
const MAX_GUIDE_HEIGHT = 180;

/** Widest scanner, in CSS pixels, that can use the compact portrait guide. */
const COMPACT_PORTRAIT_MAX_WIDTH = 640;

/** Height-to-width ratio below which the guide is vertically centered. */
const SHORT_SCANNER_MAX_RATIO = 0.75;

const COMPACT_PORTRAIT_GUIDE: GuideProportions = { widthRatio: 0.86, aspectRatio: 2.6, maxHeightRatio: 0.24 };
const REGULAR_GUIDE: GuideProportions = { widthRatio: 0.64, aspectRatio: 2.2, maxHeightRatio: 0.42 };

/** Fraction of the remaining vertical space above a compact portrait guide. */
const COMPACT_PORTRAIT_TOP_RATIO = 0.38;

/** Guide top offset as a fraction of a regular scanner's height. */
const REGULAR_TOP_RATIO = 0.26;

const MIN_BARCODE_PADDING = 18;
const MAX_BARCODE_PADDING = 40;

/** Padding around a detected barcode as a fraction of its shortest side. */
const BARCODE_PADDING_RATIO = 0.38;

/**
 * Calculates the visible scanning guide for the current scanner dimensions.
 *
 * Compact portrait screens receive a wider 2.6:1 barcode-shaped guide. Larger
 * and landscape containers retain the desktop proportions without allowing
 * either dimension to become excessive on a large scanner surface.
 *
 * @param width Scanner width in CSS pixels.
 * @param height Scanner height in CSS pixels.
 */
export function guideBox(width: number, height: number): Box {
    const usesCompactPortraitGuide = width <= COMPACT_PORTRAIT_MAX_WIDTH && height > width;
    const proportions = usesCompactPortraitGuide ? COMPACT_PORTRAIT_GUIDE : REGULAR_GUIDE;
    const guideWidth = Math.min(width * proportions.widthRatio, MAX_GUIDE_WIDTH);
    const guideHeight = Math.min(
        guideWidth / proportions.aspectRatio,
        height * proportions.maxHeightRatio,
        MAX_GUIDE_HEIGHT,
    );

    return {
        x: (width - guideWidth) / 2,
        y: guideTop(width, height, guideHeight, usesCompactPortraitGuide),
        width: guideWidth,
        height: guideHeight,
    };
}

/**
 * Places the guide vertically: centered in short scanners, slightly above
 * center in compact portrait scanners and at a fixed ratio otherwise.
 *
 * @param width Scanner width in CSS pixels.
 * @param height Scanner height in CSS pixels.
 * @param guideHeight Calculated guide height in CSS pixels.
 * @param usesCompactPortraitGuide Whether the compact portrait guide applies.
 */
function guideTop(
    width: number,
    height: number,
    guideHeight: number,
    usesCompactPortraitGuide: boolean,
): number {
    if (height / width < SHORT_SCANNER_MAX_RATIO) {
        return (height - guideHeight) / 2;
    }

    if (usesCompactPortraitGuide) {
        return (height - guideHeight) * COMPACT_PORTRAIT_TOP_RATIO;
    }

    return height * REGULAR_TOP_RATIO;
}

/**
 * Describes how an object-cover video is scaled and cropped in its container.
 *
 * @param display Video element dimensions in CSS pixels.
 * @param video Intrinsic video dimensions.
 */
function coverTransform(display: Dimensions, video: Dimensions): CoverTransform {
    const scale = Math.max(display.width / video.width, display.height / video.height);

    return {
        scale,
        offsetX: (display.width - (video.width * scale)) / 2,
        offsetY: (display.height - (video.height * scale)) / 2,
    };
}

/**
 * Applies the same point transformation to all four barcode corners.
 *
 * @param corners Ordered barcode corners.
 * @param transform Conversion applied to each corner.
 */
function mapCorners(corners: BarcodeCorners, transform: (point: Point) => Point): BarcodeCorners {
    const [topLeft, topRight, bottomRight, bottomLeft] = corners;

    return [transform(topLeft), transform(topRight), transform(bottomRight), transform(bottomLeft)];
}

/**
 * Converts the on-screen guide into the source-video region sent to the detector.
 *
 * @param guide Guide position in scanner coordinates.
 * @param display Video element dimensions in CSS pixels.
 * @param video Intrinsic video dimensions.
 * @param maxCaptureWidth Maximum detector canvas width.
 */
export function guideCaptureRegion(
    guide: Box,
    display: Dimensions,
    video: Dimensions,
    maxCaptureWidth: number,
): CaptureRegion {
    const transform = coverTransform(display, video);
    const left = Math.max(0, (guide.x - transform.offsetX) / transform.scale);
    const top = Math.max(0, (guide.y - transform.offsetY) / transform.scale);
    const right = Math.min(video.width, (guide.x + guide.width - transform.offsetX) / transform.scale);
    const bottom = Math.min(video.height, (guide.y + guide.height - transform.offsetY) / transform.scale);
    const width = right - left;
    const height = bottom - top;
    const outputScale = Math.min(1, maxCaptureWidth / width);

    return {
        left,
        top,
        width,
        height,
        outputScale,
        outputWidth: Math.round(width * outputScale),
        outputHeight: Math.round(height * outputScale),
    };
}

/**
 * Maps detector points from the cropped canvas back to source-video pixels.
 *
 * @param points Points returned by BarcodeDetector.
 * @param capture Capture region used for detection.
 */
export function capturePointsToVideo(points: BarcodeCorners, capture: CaptureRegion): BarcodeCorners {
    return mapCorners(points, (point) => ({
        x: capture.left + (point.x / capture.outputScale),
        y: capture.top + (point.y / capture.outputScale),
    }));
}

/**
 * Maps source-video points onto the object-cover video element.
 *
 * @param points Points in source-video pixels.
 * @param display Video element dimensions in CSS pixels.
 * @param video Intrinsic video dimensions.
 */
export function videoPointsToScreen(
    points: BarcodeCorners,
    display: Dimensions,
    video: Dimensions,
): BarcodeCorners {
    const transform = coverTransform(display, video);

    return mapCorners(points, (point) => ({
        x: transform.offsetX + (point.x * transform.scale),
        y: transform.offsetY + (point.y * transform.scale),
    }));
}

/**
 * Returns the straight-line distance between two points.
 *
 * @param first Start point.
 * @param second End point.
 */
function distance(first: Point, second: Point): number {
    return Math.hypot(second.x - first.x, second.y - first.y);
}

/**
 * Returns the average position of the barcode corners.
 *
 * @param points Barcode corners.
 */
function centroid(points: BarcodeCorners): Point {
    return points.reduce((total, point) => ({
        x: total.x + (point.x / points.length),
        y: total.y + (point.y / points.length),
    }), { x: 0, y: 0 });
}

/**
 * Builds a padded, rotated outline from four barcode corner points.
 *
 * Corner order must be top-left, top-right, bottom-right, bottom-left.
 *
 * @param points Barcode corners on screen.
 */
export function measuredBarcodeBox(points: BarcodeCorners): MeasuredBarcode {
    const [topLeft, topRight, bottomRight, bottomLeft] = points;
    const barcodeWidth = (distance(topLeft, topRight) + distance(bottomLeft, bottomRight)) / 2;
    const barcodeHeight = (distance(topLeft, bottomLeft) + distance(topRight, bottomRight)) / 2;
    const padding = Math.min(
        MAX_BARCODE_PADDING,
        Math.max(MIN_BARCODE_PADDING, Math.min(barcodeWidth, barcodeHeight) * BARCODE_PADDING_RATIO),
    );
    const width = barcodeWidth + (padding * 2);
    const height = barcodeHeight + (padding * 2);
    const center = centroid(points);

    return {
        box: {
            x: center.x - (width / 2),
            y: center.y - (height / 2),
            width,
            height,
        },
        angle: Math.atan2(topRight.y - topLeft.y, topRight.x - topLeft.x),
    };
}
