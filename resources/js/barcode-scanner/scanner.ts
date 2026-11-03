/**
 * Scanner lifecycle orchestrator connecting camera, detector and outline modules.
 */

import {
    createFrozenFrame,
    displayedVideoSize,
    focusCamera,
    intrinsicVideoSize,
    nextVideoFrame,
    releaseStream,
    VIDEO_CONSTRAINTS,
} from './camera';
import { createGuideDetector, readyDetector } from './detector';
import { requiredElement } from './dom';
import {
    guideBox,
    measuredBarcodeBox,
    videoPointsToScreen,
} from './geometry';
import { createOutlineController } from './outline';
import type {
    BarcodeDetectorInstance,
    BarcodeScannedDetail,
    Box,
    DetectedBarcode,
    MountedScanner,
    ScannerState,
} from './types';

/** Which message, if any, is announced to assistive technology. */
type Announcement = 'none' | 'default' | 'success';

/** How one scanner state is presented beyond the data-state attribute. */
interface StatePresentation {
    showsOutline: boolean;
    announcement: Announcement;
}

/** Presentation of every scanner state; component CSS styles the rest. */
const STATE_PRESENTATION: Record<ScannerState, StatePresentation> = {
    starting: { showsOutline: false, announcement: 'default' },
    searching: { showsOutline: true, announcement: 'default' },
    detected: { showsOutline: true, announcement: 'none' },
    success: { showsOutline: true, announcement: 'success' },
    complete: { showsOutline: true, announcement: 'success' },
    error: { showsOutline: false, announcement: 'default' },
    disabled: { showsOutline: false, announcement: 'default' },
};

const LOG_PREFIX = '[barcode-scanner]';

/**
 * Starts and owns one scanner component.
 *
 * The scanner starts automatically and owns its camera, listeners and
 * asynchronous work until destroy is called.
 *
 * Every asynchronous sequence captures a run identifier. Stopping, disabling
 * or restarting increments the current run, so stale sequences end at their
 * next checkpoint instead of touching the camera or the rendered state.
 *
 * @param root Scanner component root.
 */
export function mountScanner(root: HTMLElement): MountedScanner {
    const video = requiredElement<HTMLVideoElement>(root, '[data-camera-video]');
    const frozenFrameCanvas = requiredElement<HTMLCanvasElement>(root, '[data-camera-frame]');
    const outline = requiredElement<HTMLElement>(root, '[data-barcode-outline]');
    const message = requiredElement<HTMLElement>(root, '[data-barcode-message]');
    const messageAnnouncement = requiredElement<HTMLElement>(root, '[data-barcode-message-announcement]');
    const detectInGuide = createGuideDetector(video);
    const frozenFrame = createFrozenFrame(video, frozenFrameCanvas);
    const listenerController = new AbortController();
    const outlineController = createOutlineController({
        root,
        outline,
        message,
        successRing: requiredElement<HTMLElement>(root, '[data-barcode-success-ring]'),
        overlay: requiredElement<SVGSVGElement>(root, '[data-scan-overlay]'),
        maskBackground: requiredElement<SVGRectElement>(root, '[data-scan-mask-background]'),
        maskCutout: requiredElement<SVGRectElement>(root, '[data-scan-mask-cutout]'),
        overlayBackground: requiredElement<SVGRectElement>(root, '[data-scan-overlay-background]'),
    });

    let state: ScannerState = 'starting';
    let activeStream: MediaStream | null = null;
    let isEnabled = true;
    let hasRevealedGuide = false;
    let currentRun = 0;

    /**
     * Invalidates all pending asynchronous work and returns the new run identifier.
     */
    const invalidateRuns = (): number => ++currentRun;

    /**
     * Determines whether a captured run identifier is still current.
     *
     * @param run Captured asynchronous run identifier.
     */
    const isCurrentRun = (run: number): boolean => run === currentRun;

    /**
     * Determines whether a run is current and still owns its camera stream.
     *
     * @param run Captured asynchronous run identifier.
     * @param stream Stream belonging to that run.
     */
    const ownsStream = (run: number, stream: MediaStream): boolean => (
        isCurrentRun(run) && activeStream === stream
    );

    /**
     * Resolves the text announced to assistive technology.
     *
     * @param announcement Message kind for the current state.
     */
    const announcementText = (announcement: Announcement): string => {
        if (announcement === 'none') {
            return '';
        }

        if (announcement === 'success') {
            return message.dataset.successMessage ?? '';
        }

        return message.dataset.defaultMessage ?? '';
    };

    /**
     * Updates the visual state exposed to component CSS.
     *
     * @param nextState New scanner state.
     */
    const setState = (nextState: ScannerState): void => {
        const presentation = STATE_PRESENTATION[nextState];

        state = nextState;
        root.dataset.state = nextState;
        outline.hidden = !presentation.showsOutline;
        messageAnnouncement.textContent = announcementText(presentation.announcement);
    };

    /**
     * Calculates the guide against the scanner's latest dimensions.
     */
    const currentGuide = (): Box => guideBox(root.clientWidth, root.clientHeight);

    /**
     * Displays the responsive guide used for both user positioning and capture.
     * Only the first guide of a mounted scanner is revealed with an animation.
     */
    const showGuide = (): void => {
        const guide = currentGuide();

        if (hasRevealedGuide) {
            outlineController.place(guide);
        } else {
            hasRevealedGuide = true;
            void outlineController.reveal(guide);
        }

        setState('searching');
    };

    const resizeObserver = new ResizeObserver(() => {
        if (state === 'searching') {
            showGuide();
        }
    });

    /**
     * Stops a stream and removes it as the active stream only when this scanner
     * still owns that exact instance.
     *
     * @param stream Stream belonging to a specific asynchronous scanner run.
     */
    const releaseOwnedStream = (stream: MediaStream | null): void => {
        releaseStream(stream);

        if (activeStream === stream) {
            activeStream = null;
        }
    };

    /**
     * Releases a stream whose run was invalidated while it was starting.
     *
     * Returns true when the stream was stale and the caller must stop.
     *
     * @param run Captured asynchronous run identifier.
     * @param stream Stream belonging to that run.
     */
    const releaseStaleStream = (run: number, stream: MediaStream): boolean => {
        if (ownsStream(run, stream)) {
            return false;
        }

        releaseOwnedStream(stream);

        return true;
    };

    /**
     * Invalidates pending work, releases the camera and resets rendered media.
     */
    const stop = (): void => {
        invalidateRuns();
        releaseOwnedStream(activeStream);
        video.pause();
        video.srcObject = null;
        frozenFrame.clear();
        outlineController.reset();
    };

    /**
     * Logs a failure of the current run and shows the error state. Failures of
     * stale runs are expected side effects of stopping and are ignored.
     *
     * @param run Captured asynchronous run identifier.
     * @param error Failure raised by the run.
     */
    const failRun = (run: number, error: unknown): void => {
        if (!isCurrentRun(run)) {
            return;
        }

        console.error(LOG_PREFIX, error);
        stop();
        setState('error');
    };

    /**
     * Converts detected corners to screen coordinates and morphs the guide onto
     * the barcode's padded position and rotation.
     *
     * @param barcode Confirmed detector result in source-video coordinates.
     */
    const placeDetectedBarcode = (barcode: DetectedBarcode): Promise<void> => {
        const points = videoPointsToScreen(
            barcode.corners,
            displayedVideoSize(video),
            intrinsicVideoSize(video),
        );
        const measured = measuredBarcodeBox(points);

        return outlineController.animateTo(measured.box, measured.angle);
    };

    /**
     * Announces a confirmed barcode to the application.
     *
     * @param barcode Confirmed detector result.
     */
    const publishBarcode = (barcode: DetectedBarcode): void => {
        root.dispatchEvent(new CustomEvent<BarcodeScannedDetail>('barcode-scanned', {
            bubbles: true,
            detail: {
                barcode: barcode.value,
                format: barcode.format,
                cornerPoints: barcode.corners.map((point) => ({ ...point })),
            },
        }));
    };

    /**
     * Freezes the confirmed frame, releases the camera and starts morphing the
     * outline onto the barcode.
     *
     * The outline is measured before the video is hidden, because a hidden
     * video no longer has a rendered size.
     *
     * @param barcode Confirmed detector result.
     * @param stream Stream belonging to the confirming scanner run.
     */
    const freezeOnBarcode = (barcode: DetectedBarcode, stream: MediaStream): Promise<void> => {
        frozenFrame.capture();
        const outlineAnimation = placeDetectedBarcode(barcode);

        frozenFrame.show();
        releaseOwnedStream(stream);
        video.srcObject = null;
        setState('detected');

        return outlineAnimation;
    };

    /**
     * Publishes the confirmed barcode, freezes the frame and runs the success
     * sequence. The event fires first so consumers can begin their lookup while
     * the visual confirmation is playing.
     *
     * @param barcode Confirmed detector result.
     * @param stream Stream belonging to the confirming scanner run.
     * @param run Captured asynchronous run identifier.
     */
    const finish = async (
        barcode: DetectedBarcode,
        stream: MediaStream,
        run: number,
    ): Promise<void> => {
        publishBarcode(barcode);

        // Event listeners may synchronously disable or restart the scanner.
        if (!ownsStream(run, stream)) {
            return;
        }

        await freezeOnBarcode(barcode, stream);

        if (!isCurrentRun(run)) {
            return;
        }

        setState('success');
        await outlineController.animateSuccess();

        if (isCurrentRun(run)) {
            setState('complete');
        }
    };

    /**
     * Searches successive frames and verifies the first result once more on a
     * paused frame before accepting it.
     *
     * @param detector Active native or polyfilled barcode detector.
     * @param stream Stream belonging to the active scanner run.
     * @param run Captured asynchronous run identifier.
     */
    const scan = async (
        detector: BarcodeDetectorInstance,
        stream: MediaStream,
        run: number,
    ): Promise<void> => {
        while (ownsStream(run, stream)) {
            const candidate = await detectInGuide(detector, currentGuide());

            if (!ownsStream(run, stream)) {
                return;
            }

            if (candidate === null) {
                await nextVideoFrame(video);

                continue;
            }

            video.pause();
            const confirmedBarcode = await detectInGuide(detector, currentGuide());

            if (!ownsStream(run, stream)) {
                return;
            }

            if (confirmedBarcode === null || confirmedBarcode.value !== candidate.value) {
                await video.play();

                continue;
            }

            await finish(confirmedBarcode, stream, run);

            return;
        }
    };

    /**
     * Shows the guide and scans until a barcode is confirmed or the run ends.
     *
     * @param detector Active native or polyfilled barcode detector.
     * @param stream Stream belonging to the active scanner run.
     * @param run Captured asynchronous run identifier.
     */
    const startSearching = (
        detector: BarcodeDetectorInstance,
        stream: MediaStream,
        run: number,
    ): Promise<void> => {
        showGuide();

        return scan(detector, stream, run);
    };

    /**
     * Makes a new camera stream the active stream and shows it live.
     *
     * @param stream Newly opened camera stream.
     */
    const attachStream = (stream: MediaStream): void => {
        activeStream = stream;
        frozenFrame.clear();
        video.srcObject = stream;
    };

    /**
     * Requests camera access and begins scanning for the current component run.
     */
    const start = async (): Promise<void> => {
        if (!isEnabled) {
            return;
        }

        stop();
        const run = invalidateRuns();
        setState('starting');

        try {
            const detector = await readyDetector();

            if (!isCurrentRun(run)) {
                return;
            }

            const stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: VIDEO_CONSTRAINTS,
            });

            if (!isCurrentRun(run)) {
                releaseStream(stream);

                return;
            }

            attachStream(stream);
            await video.play();

            if (releaseStaleStream(run, stream)) {
                return;
            }

            await focusCamera(stream);

            if (releaseStaleStream(run, stream)) {
                return;
            }

            await startSearching(detector, stream, run);
        } catch (error: unknown) {
            failRun(run, error);
        }
    };

    /**
     * Resumes scanning on a camera stream that stayed open while disabled.
     *
     * @param stream Stream kept open by the disabled scanner.
     * @param run Captured asynchronous run identifier.
     */
    const resume = async (stream: MediaStream, run: number): Promise<void> => {
        try {
            const detector = await readyDetector();
            await video.play();

            if (!ownsStream(run, stream)) {
                return;
            }

            await startSearching(detector, stream, run);
        } catch (error: unknown) {
            failRun(run, error);
        }
    };

    /**
     * Pauses scanning without releasing the camera or unmounting the component.
     */
    const disable = (): void => {
        if (!isEnabled) {
            return;
        }

        isEnabled = false;
        invalidateRuns();
        setState('disabled');
    };

    /**
     * Resumes a scanner that was paused through disable, reusing its active
     * camera stream when one is still available.
     */
    const enable = (): void => {
        if (isEnabled) {
            return;
        }

        isEnabled = true;

        if (activeStream === null) {
            void start();

            return;
        }

        const stream = activeStream;
        const run = invalidateRuns();

        void Promise.resolve().then(() => resume(stream, run));
    };

    window.addEventListener('pagehide', stop, { signal: listenerController.signal });
    root.addEventListener('barcode-scanner:disable', disable, { signal: listenerController.signal });
    root.addEventListener('barcode-scanner:enable', enable, { signal: listenerController.signal });

    resizeObserver.observe(root);
    void start();

    return {
        enable,
        disable,

        /**
         * Releases all component resources and allows the root to be mounted again.
         */
        destroy(): void {
            isEnabled = false;
            stop();
            listenerController.abort();
            resizeObserver.disconnect();
        },
    };
}
