export interface ChartPalette {
    ink: string;
    muted: string;
    line: string;
    surface: string;
    income: string;
    expense: string;
    other: string;
    font: string;
}

/** Reads the current theme from the CSS variables, because a canvas cannot use them directly. */
export function readPalette(): ChartPalette {
    const styles = getComputedStyle(document.documentElement);
    const color = (name: string): string => styles.getPropertyValue(`--${name}`).trim();

    return {
        ink: color('ink'),
        muted: color('muted'),
        line: color('line'),
        surface: color('surface'),
        income: color('income'),
        expense: color('expense'),
        other: color('other'),
        font: getComputedStyle(document.body).fontFamily,
    };
}

/** Tooltip look shared by all charts. */
export const tooltipStyle = (palette: ChartPalette) => ({
    backgroundColor: palette.surface,
    titleColor: palette.ink,
    bodyColor: palette.ink,
    borderColor: palette.line,
    borderWidth: 1,
    padding: 10,
    boxPadding: 4,
    cornerRadius: 8,
    titleFont: { family: palette.font },
    bodyFont: { family: palette.font },
});
