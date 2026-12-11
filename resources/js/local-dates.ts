/*
 * Dates baked into the static export are formatted at build time, in UTC.
 * A deploy at 23:30 UTC would then read "yesterday" for a visitor in Paris,
 * and a "N minutes ago" tooltip would stay frozen at "0 seconds ago".
 * These helpers re-render them in the visitor's own time zone and clock.
 */

const DATE_FORMAT: Intl.DateTimeFormatOptions = {month: "short", day: "numeric", year: "numeric"}

/** "Dec 12, 2026", in the given time zone (the visitor's when omitted). */
export function formatLocalDate(date: Date, timeZone?: string): string {
    return new Intl.DateTimeFormat("en-US", {...DATE_FORMAT, timeZone}).format(date)
}

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ["year", 365 * 24 * 3600],
    ["month", 30 * 24 * 3600],
    ["week", 7 * 24 * 3600],
    ["day", 24 * 3600],
    ["hour", 3600],
    ["minute", 60],
    ["second", 1],
]

/** "3 hours ago", "yesterday", "2 weeks ago"…, measured from `now`. */
export function formatRelative(date: Date, now: Date): string {
    const seconds = Math.round((date.getTime() - now.getTime()) / 1000)
    const format = new Intl.RelativeTimeFormat("en", {numeric: "auto"})

    for (const [unit, size] of UNITS) {
        if (Math.abs(seconds) >= size || unit === "second") {
            // Round the magnitude: Math.round(-10.5) is -10, which would undercount the past.
            return format.format(Math.sign(seconds) * Math.round(Math.abs(seconds) / size), unit)
        }
    }

    return format.format(0, "second")
}

/** Rewrites every `<time data-local-date datetime="…">` with the visitor's local date. */
export function localizeTimes(root: ParentNode = document, now: Date = new Date()): void {
    root.querySelectorAll<HTMLTimeElement>("time[data-local-date]").forEach((el) => {
        const date = new Date(el.dateTime)
        if (Number.isNaN(date.getTime())) return

        el.textContent = formatLocalDate(date)
        el.title = formatRelative(date, now)
    })
}
