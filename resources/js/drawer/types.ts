/**
 * Shared contracts for the reusable drawer component and its consumers.
 */

/** Stable positions supported by the drawer. */
export type DrawerState = 'expanded' | 'split' | 'collapsed';

/** Event payload emitted after the drawer settles in a stable position. */
export interface DrawerStateChangedDetail {
    state: DrawerState;
}

/** Pointer positions recorded during one handle drag. */
export interface DragGesture {
    /** Pointer Y coordinate when the drag started. */
    startPointerY: number;
    /** Panel offset from the drawer top when the drag started. */
    startPanelTop: number;
    /** Most recent captured pointer Y coordinate. */
    lastPointerY: number;
    /** Whether the pointer moved far enough to suppress the following click. */
    didDrag: boolean;
}
