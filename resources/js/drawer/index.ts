import type { DragGesture, DrawerState, DrawerStateChangedDetail } from './types';

/**
 * Browser behavior for the reusable Blade drawer component.
 *
 * The module owns pointer, click and keyboard interactions while consumers can
 * react to stable positions through the drawer-state-changed event.
 */

/** Stable states ordered from the top of the drawer to the bottom. */
const STATES: readonly DrawerState[] = ['expanded', 'split', 'collapsed'];

/** Visible handle height in CSS pixels, matching h-10 in the Blade view. */
const HANDLE_HEIGHT = 40;

/** The split position sits one third down the drawer, matching top-1/3. */
const SPLIT_HEIGHT_DIVISOR = 3;

/** Pointer travel in CSS pixels after which the following click is suppressed. */
const DRAG_THRESHOLD = 8;

/** Pointer travel in CSS pixels that moves one state in the swipe direction. */
const SWIPE_THRESHOLD = 48;

/** State step for each arrow key: up moves toward expanded, down toward collapsed. */
const KEYBOARD_STEPS: ReadonlyMap<string, -1 | 1> = new Map([
    ['ArrowUp', -1],
    ['ArrowDown', 1],
]);

/**
 * Finds required drawer markup and reports a useful selector if Blade and
 * TypeScript drift apart.
 *
 * @param root Drawer component root.
 * @param selector Selector relative to the drawer root.
 */
function requiredElement<T extends Element>(root: HTMLElement, selector: string): T {
    const element = root.querySelector<T>(selector);

    if (element === null) {
        throw new Error(`Drawer component element is missing: ${selector}`);
    }

    return element;
}

/**
 * Determines whether a data attribute contains a supported drawer state.
 *
 * @param value Untrusted state read from component markup.
 */
function isDrawerState(value: string | undefined): value is DrawerState {
    return STATES.includes(value as DrawerState);
}

/**
 * Returns the neighbouring state in a direction, staying at the first or last
 * state when there is no neighbour.
 *
 * @param state Current stable state.
 * @param step -1 to move toward expanded, 1 to move toward collapsed.
 */
function adjacentState(state: DrawerState, step: -1 | 1): DrawerState {
    const targetIndex = Math.min(STATES.length - 1, Math.max(0, STATES.indexOf(state) + step));

    return STATES[targetIndex];
}

/**
 * Returns the state a handle click switches to: split and expanded toggle,
 * and a collapsed drawer opens to split.
 *
 * @param state Current stable state.
 */
function toggledState(state: DrawerState): DrawerState {
    return state === 'split' ? 'expanded' : 'split';
}

/**
 * Mounts the drag, click and keyboard interactions for a drawer component.
 *
 * @param root Drawer component root.
 */
function mountDrawer(root: HTMLElement): void {
    const background = requiredElement<HTMLElement>(root, '[data-drawer-background]');
    const panel = requiredElement<HTMLElement>(root, '[data-drawer-panel]');
    const handle = requiredElement<HTMLButtonElement>(root, '[data-drawer-handle]');

    const gesture: DragGesture = {
        startPointerY: 0,
        startPanelTop: 0,
        lastPointerY: 0,
        didDrag: false,
    };

    /**
     * Returns the current stable state, falling back to split for invalid
     * hand-authored component attributes.
     */
    const currentState = (): DrawerState => (
        isDrawerState(root.dataset.drawerState) ? root.dataset.drawerState : 'split'
    );

    /**
     * Determines whether a pointer drag is in progress.
     */
    const isDragging = (): boolean => root.dataset.drawerDragging === 'true';

    /**
     * Applies one stable position and announces the change to consumers.
     *
     * @param state New stable drawer position.
     */
    const setState = (state: DrawerState): void => {
        panel.style.removeProperty('top');
        background.style.removeProperty('height');
        root.dataset.drawerState = state;
        handle.setAttribute('aria-expanded', state === 'expanded' ? 'true' : 'false');
        root.dispatchEvent(new CustomEvent<DrawerStateChangedDetail>('drawer-state-changed', {
            bubbles: true,
            detail: { state },
        }));
    };

    /**
     * Returns the stable panel offsets for the current component height.
     */
    const snapPoints = (): Record<DrawerState, number> => ({
        expanded: 0,
        split: root.clientHeight / SPLIT_HEIGHT_DIVISOR,
        collapsed: root.clientHeight - HANDLE_HEIGHT,
    });

    /**
     * Finds the nearest stable state for a panel offset. Ties resolve to the
     * state closest to expanded.
     *
     * @param top Panel top offset in pixels.
     */
    const closestState = (top: number): DrawerState => {
        const points = snapPoints();

        return STATES.reduce((closest, state) => (
            Math.abs(points[state] - top) < Math.abs(points[closest] - top) ? state : closest
        ));
    };

    /**
     * Moves the panel and background boundary to a temporary offset.
     *
     * @param top Panel top offset in pixels.
     */
    const renderDragPosition = (top: number): void => {
        panel.style.top = `${top}px`;
        background.style.height = `${top}px`;
    };

    /**
     * Starts an exclusive pointer drag from the drawer handle.
     *
     * @param event Pointer event originating from the handle.
     */
    const beginDrag = (event: PointerEvent): void => {
        gesture.startPointerY = event.clientY;
        gesture.lastPointerY = event.clientY;
        gesture.startPanelTop = panel.getBoundingClientRect().top - root.getBoundingClientRect().top;
        gesture.didDrag = false;
        root.dataset.drawerDragging = 'true';
        handle.setPointerCapture(event.pointerId);
    };

    /**
     * Moves the panel and background boundary while dragging.
     *
     * @param event Captured pointer movement.
     */
    const drag = (event: PointerEvent): void => {
        if (!handle.hasPointerCapture(event.pointerId)) {
            return;
        }

        const points = snapPoints();
        const requestedTop = gesture.startPanelTop + event.clientY - gesture.startPointerY;
        const top = Math.min(points.collapsed, Math.max(points.expanded, requestedTop));

        gesture.lastPointerY = event.clientY;
        gesture.didDrag ||= Math.abs(gesture.lastPointerY - gesture.startPointerY) >= DRAG_THRESHOLD;
        renderDragPosition(top);
    };

    /**
     * Chooses the state a finished drag settles in: one step in the swipe
     * direction for a deliberate swipe, otherwise the nearest snap point.
     */
    const releasedState = (): DrawerState => {
        const movement = gesture.lastPointerY - gesture.startPointerY;

        if (Math.abs(movement) >= SWIPE_THRESHOLD) {
            return adjacentState(currentState(), movement > 0 ? 1 : -1);
        }

        return closestState(Number.parseFloat(panel.style.top) || gesture.startPanelTop);
    };

    /**
     * Snaps the drawer after a drag and respects a deliberate swipe direction.
     *
     * @param event Pointer event ending the captured interaction.
     */
    const endDrag = (event: PointerEvent): void => {
        if (!isDragging()) {
            return;
        }

        const state = releasedState();

        delete root.dataset.drawerDragging;

        if (handle.hasPointerCapture(event.pointerId)) {
            handle.releasePointerCapture(event.pointerId);
        }

        setState(state);
    };

    /**
     * Moves between stable states with the keyboard.
     *
     * @param event Keyboard input received by the drawer handle.
     */
    const moveWithKeyboard = (event: KeyboardEvent): void => {
        const step = KEYBOARD_STEPS.get(event.key);

        if (step === undefined) {
            return;
        }

        event.preventDefault();
        setState(adjacentState(currentState(), step));
    };

    /**
     * Toggles between split and expanded, unless the click ends a drag.
     *
     * @param event Click produced by the drawer handle.
     */
    const toggle = (event: MouseEvent): void => {
        if (gesture.didDrag) {
            event.preventDefault();
            gesture.didDrag = false;

            return;
        }

        setState(toggledState(currentState()));
    };

    handle.addEventListener('pointerdown', beginDrag);
    handle.addEventListener('pointermove', drag);
    handle.addEventListener('pointerup', endDrag);
    handle.addEventListener('pointercancel', endDrag);
    handle.addEventListener('keydown', moveWithKeyboard);
    handle.addEventListener('click', toggle);
}

document.querySelectorAll<HTMLElement>('[data-drawer]').forEach(mountDrawer);
