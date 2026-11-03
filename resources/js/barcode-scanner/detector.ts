/**
 * Native/polyfilled detector initialization and guide-region frame detection.
 */

import { displayedVideoSize, intrinsicVideoSize } from './camera';
import { requiredCanvasContext } from './dom';
import {
    capturePointsToVideo,
    guideCaptureRegion,
} from './geometry';
import type {
    BarcodeCorners,
    BarcodeDetectorGlobal,
    BarcodeDetectorInstance,
    Box,
    CaptureRegion,
    DetectedBarcode,
    Point,
} from './types';

/** Retail barcode formats requested from the detector when supported. */
const BARCODE_FORMATS = ['ean_8', 'ean_13', 'upc_a', 'upc_e'] as const;

/** Largest detector-canvas width; wider guide crops are scaled down. */
const MAX_CAPTURE_WIDTH = 960;

let detectorPromise: Promise<BarcodeDetectorInstance> | null = null;

/** Detects a barcode inside the guide region of the current video frame. */
export type GuideDetector = (
    detector: BarcodeDetectorInstance,
    guide: Box,
) => Promise<DetectedBarcode | null>;

/**
 * Returns the shared detector, initializing the polyfilled API when necessary.
 *
 * A failed initialization clears the cached promise so a later page load or
 * remount can try again.
 */
export async function readyDetector(): Promise<BarcodeDetectorInstance> {
    if (detectorPromise !== null) {
        return detectorPromise;
    }

    detectorPromise = Promise.resolve().then(createDetector).catch((error: unknown) => {
        detectorPromise = null;

        throw error;
    });

    return detectorPromise;
}

/**
 * Constructs a detector limited to the supported retail barcode formats.
 */
async function createDetector(): Promise<BarcodeDetectorInstance> {
    const barcodeGlobal = globalThis as typeof globalThis & BarcodeDetectorGlobal;
    const Detector = barcodeGlobal.BarcodeDetector;

    if (Detector === undefined) {
        throw new Error('BarcodeDetector is unavailable.');
    }

    const supportedFormats = await Detector.getSupportedFormats();
    const formats = BARCODE_FORMATS.filter((format) => supportedFormats.includes(format));

    return new Detector({ formats });
}

/**
 * Narrows detector corner points to the four corners the overlay can represent.
 *
 * @param points Corner points returned by BarcodeDetector.
 */
function hasFourCorners(points: Point[]): points is BarcodeCorners {
    return points.length === 4;
}

/**
 * Creates a detector for the guide region of a video, backed by one reusable
 * off-screen canvas.
 *
 * Results without the four corner points required by the rotating overlay are
 * ignored instead of being passed into geometry that cannot represent them.
 *
 * @param video Live camera video.
 */
export function createGuideDetector(video: HTMLVideoElement): GuideDetector {
    const canvas = document.createElement('canvas');
    const context = requiredCanvasContext(canvas, { willReadFrequently: true });

    /**
     * Draws the source-video crop onto the detection canvas, resizing it only
     * when the crop dimensions change.
     *
     * @param capture Source-video crop and its output dimensions.
     */
    const drawCapture = (capture: CaptureRegion): void => {
        if (canvas.width !== capture.outputWidth || canvas.height !== capture.outputHeight) {
            canvas.width = capture.outputWidth;
            canvas.height = capture.outputHeight;
        }

        context.drawImage(
            video,
            capture.left,
            capture.top,
            capture.width,
            capture.height,
            0,
            0,
            capture.outputWidth,
            capture.outputHeight,
        );
    };

    return async (detector, guide) => {
        const capture = guideCaptureRegion(
            guide,
            displayedVideoSize(video),
            intrinsicVideoSize(video),
            MAX_CAPTURE_WIDTH,
        );

        drawCapture(capture);

        const [barcode] = await detector.detect(canvas);

        if (barcode === undefined || !hasFourCorners(barcode.cornerPoints)) {
            return null;
        }

        return {
            value: barcode.rawValue,
            format: barcode.format,
            corners: capturePointsToVideo(barcode.cornerPoints, capture),
        };
    };
}
