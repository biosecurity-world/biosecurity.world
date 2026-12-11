import {describe, expect, it} from "vitest"
import {formatLocalDate, formatRelative} from "./local-dates"

describe("formatLocalDate", () => {
    // The deploy that prompted this: 23:26 UTC on Dec 11 is already Dec 12 in Paris.
    const lateDeploy = new Date("2026-12-11T23:26:32Z")

    it("formats in the visitor's time zone, not UTC", () => {
        expect(formatLocalDate(lateDeploy, "UTC")).toBe("Dec 11, 2026")
        expect(formatLocalDate(lateDeploy, "Europe/Paris")).toBe("Dec 12, 2026")
        expect(formatLocalDate(lateDeploy, "America/New_York")).toBe("Dec 11, 2026")
    })
})

describe("formatRelative", () => {
    const now = new Date("2026-12-12T10:00:00Z")
    const ago = (seconds: number) => formatRelative(new Date(now.getTime() - seconds * 1000), now)

    it("picks the largest whole unit", () => {
        expect(ago(5)).toBe("5 seconds ago")
        expect(ago(3 * 60)).toBe("3 minutes ago")
        expect(ago(10.5 * 3600)).toBe("11 hours ago")
        expect(ago(24 * 3600)).toBe("yesterday")
        expect(ago(14 * 24 * 3600)).toBe("2 weeks ago")
        expect(ago(400 * 24 * 3600)).toBe("last year")
    })

    it("says now for the current instant", () => {
        expect(ago(0)).toBe("now")
    })
})
