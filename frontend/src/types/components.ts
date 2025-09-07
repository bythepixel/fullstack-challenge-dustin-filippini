/**
 * Component-specific type definitions
 */

export interface ComponentEmits {
  'user-selected': [userId: number];
  'show-details': [userId: number];
  'update:visible': [value: boolean];
}

export interface TableProps {
  loading: boolean;
}

export interface DialogProps {
  visible: boolean;
}

// Event handler types
export type UserSelectedHandler = (userId: number) => void;
export type ShowDetailsHandler = (userId: number) => void;
export type VisibilityUpdateHandler = (visible: boolean) => void;