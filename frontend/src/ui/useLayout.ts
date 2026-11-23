import { useWindowDimensions } from 'react-native';

/** Screen-size facts every screen lays itself out by. */
export function useLayout() {
  const { width } = useWindowDimensions();
  return {
    width,
    /** Portrait tablet or smaller: side-by-side panels no longer fit. */
    isNarrow: width < 900,
    /** Phone width: keep only the essentials on a row. */
    isPhone: width < 600,
  };
}
