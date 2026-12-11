/*
 * Small UI behaviours of the welcome page (formerly inline JS in
 * welcome.blade.php, moved here so the CSP can forbid inline scripts).
 *
 * Module scripts are deferred, so the DOM is already parsed when this runs.
 */

import {localizeTimes} from "@/local-dates"

/* Build-time dates (UTC) shown in the visitor's time zone */
localizeTimes()

/* Collapsible bands (filter panel, FAQ) */
function setupToggle(toggleId: string, contentId: string, chevronId: string, hintId: string) {
    const toggle = document.getElementById(toggleId)
    const content = document.getElementById(contentId)
    const chevron = document.getElementById(chevronId)
    const hint = document.getElementById(hintId)

    if (!toggle || !content || !chevron) return

    toggle.addEventListener("click", () => {
        const isExpanded = toggle.getAttribute("aria-expanded") === "true"
        toggle.setAttribute("aria-expanded", String(!isExpanded))
        content.classList.toggle("hidden")
        chevron.style.transform = isExpanded ? "" : "rotate(180deg)"
        if (hint) {
            hint.textContent = isExpanded ? "(click to expand)" : "(click to collapse)"
        }
    })
}

setupToggle("filters-toggle", "filters-content", "filters-chevron", "filters-hint")
setupToggle("faq-toggle", "faq-content", "faq-chevron", "faq-hint")

/* Collapsed location pills: "+ N…" reveals the rest of a region's locations */
document.querySelectorAll<HTMLButtonElement>(".location-more-toggle").forEach((btn) => {
    btn.addEventListener("click", () => {
        const expanded = btn.getAttribute("aria-expanded") === "true"
        btn.closest("ul")
            ?.querySelectorAll(".location-overflow")
            .forEach((li) => li.classList.toggle("hidden", expanded))
        btn.setAttribute("aria-expanded", String(!expanded))
        btn.textContent = expanded ? (btn.dataset.moreLabel ?? "") : "− less"
    })
})
