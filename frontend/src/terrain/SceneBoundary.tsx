import { Component, type ReactNode } from "react";

interface SceneBoundaryProps {
  children: ReactNode;
  /** Shown when the scene cannot be drawn, for example in a browser without WebGL. */
  fallback?: ReactNode;
}

/** Keeps the page alive when a three.js scene fails. */
export class SceneBoundary extends Component<SceneBoundaryProps, { failed: boolean }> {
  override state = { failed: false };

  static getDerivedStateFromError(): { failed: boolean } {
    return { failed: true };
  }

  override render(): ReactNode {
    return this.state.failed ? this.props.fallback : this.props.children;
  }
}
