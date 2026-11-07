/**
 * Camera-specific constraints and media helpers for the barcode scanner.
 */

import { requiredCanvasContext } from './dom';
import type { Dimensions } from './types';

/** Preferred rear-camera resolution, frame rate and facing direction. */
export const VIDEO_CONSTRAINTS: MediaTrackConstraints = {
    facingMode: { ideal: 'environment' },
    width: { ideal: 1280, max: 1920 },
    height: { ideal: 720, max: 1080 },
    frameRate: { ideal: 30 },
};

/** Optional camera capabilities that are not yet part of every DOM type set. */
interface FocusCapabilities extends MediaTrackCapabilities {
    focusMode?: string[];
}

/** Video element with the optional per-frame callback API. */
type FrameCallbackVideo = HTMLVideoElement & {
    requestVideoFrameCallback?: (callback: () => void) => number;
};

/** Still image of the confirmed frame shown after the camera is released. */
export interface FrozenFrame {
    capture(): void;
    show(): void;
    clear(): void;
    toDataUrl(): string;
    restore(dataUrl: string): Promise<boolean>;
}

/** JPEG quality used to keep a frozen frame for a later visit. */
const STORED_FRAME_QUALITY = 0.85;

/**
 * Reports whether a camera track can switch to continuous autofocus.
 *
 * @param track Active camera track.
 */
function supportsContinuousFocus(track: MediaStreamTrack): boolean {
    const capabilities = track.getCapabilities?.() as FocusCapabilities | undefined;

    return capabilities?.focusMode?.includes('continuous') === true;
}

/**
 * Enables continuous autofocus when the active browser and camera expose it.
 *
 * @param stream Active camera stream.
 */
export async function focusCamera(stream: MediaStream): Promise<void> {
    const cameraTrack = stream.getVideoTracks().at(0);

    if (cameraTrack === undefined || !supportsContinuousFocus(cameraTrack)) {
        return;
    }

    try {
        await cameraTrack.applyConstraints({
            advanced: [{ focusMode: 'continuous' } as MediaTrackConstraintSet],
        });
    } catch {
        // Continuous focus is an optional browser capability.
    }
}

/**
 * Waits for a presented video frame, with an animation-frame fallback.
 *
 * @param video Live camera video.
 */
export function nextVideoFrame(video: HTMLVideoElement): Promise<void> {
    return new Promise((resolve) => {
        const frameCallbackVideo: FrameCallbackVideo = video;

        if (frameCallbackVideo.requestVideoFrameCallback !== undefined) {
            frameCallbackVideo.requestVideoFrameCallback(resolve);

            return;
        }

        requestAnimationFrame(() => resolve());
    });
}

/**
 * Returns the rendered size of the video element in CSS pixels.
 *
 * @param video Camera video element.
 */
export function displayedVideoSize(video: HTMLVideoElement): Dimensions {
    return { width: video.clientWidth, height: video.clientHeight };
}

/**
 * Returns the intrinsic size of the current camera frames.
 *
 * @param video Camera video element.
 */
export function intrinsicVideoSize(video: HTMLVideoElement): Dimensions {
    return { width: video.videoWidth, height: video.videoHeight };
}

/**
 * Creates the frozen-frame controller that swaps between the live video and a
 * still copy of its last confirmed frame.
 *
 * @param video Live camera video.
 * @param canvas Canvas displayed after the stream is released.
 */
export function createFrozenFrame(video: HTMLVideoElement, canvas: HTMLCanvasElement): FrozenFrame {
    const context = requiredCanvasContext(canvas);

    return {
        /**
         * Copies the confirmed paused frame before its camera tracks are released.
         */
        capture(): void {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
        },

        /**
         * Displays the captured frame in place of the live video.
         */
        show(): void {
            canvas.hidden = false;
            video.hidden = true;
        },

        /**
         * Removes a previous frozen result and returns to the live video element.
         */
        clear(): void {
            canvas.hidden = true;
            video.hidden = false;
            context.clearRect(0, 0, canvas.width, canvas.height);
        },

        /**
         * Encodes the captured frame so a later visit can show it again.
         */
        toDataUrl(): string {
            return canvas.toDataURL('image/jpeg', STORED_FRAME_QUALITY);
        },

        /**
         * Draws a previously encoded frame and displays it in place of the video.
         *
         * @param dataUrl Frame encoded by toDataUrl.
         * @returns Whether the frame could be decoded.
         */
        async restore(dataUrl: string): Promise<boolean> {
            const image = new Image();
            // The load event, unlike decode(), also fires while the page is not rendering.
            const loaded = await new Promise<boolean>((resolve) => {
                image.onload = () => resolve(true);
                image.onerror = () => resolve(false);
                image.src = dataUrl;
            });

            if (!loaded) {
                return false;
            }

            canvas.width = image.naturalWidth;
            canvas.height = image.naturalHeight;
            context.drawImage(image, 0, 0);
            canvas.hidden = false;
            video.hidden = true;

            return true;
        },
    };
}

/**
 * Stops every track belonging to a camera stream.
 *
 * @param stream Stream that is no longer owned by an active scanner run.
 */
export function releaseStream(stream: MediaStream | null): void {
    stream?.getTracks().forEach((track) => track.stop());
}
