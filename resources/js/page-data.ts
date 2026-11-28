/*
 * Reads the page data that welcome.blade.php ships as inert
 * <script type="application/json"> blocks and exposes it on `window`.
 *
 * The data used to be assigned by an inline <script>; keeping it as JSON lets
 * the Content-Security-Policy (public/_headers) forbid inline scripts entirely.
 *
 * Must be the first import of map.ts: ES modules evaluate in import order, so
 * this runs before any module that reads `window.nodes` / `window.filterData`.
 */

function readJson<T>(id: string): T {
    const el = document.getElementById(id)
    if (!el?.textContent) throw new Error(`Missing page data #${id}`)
    return JSON.parse(el.textContent) as T
}

window.nodes = readJson<Window["nodes"]>("map-nodes")
window.filterData = readJson<Window["filterData"]>("map-filter-data")
