import { autoUpdate } from '@floating-ui/dom'

function init() {
    if (document.querySelector('.ff-expand-panel')) return

    const panel = document.createElement('div')
    panel.className = 'ff-expand-panel'
    document.body.appendChild(panel)

    let activeTrigger = null
    let cleanupAutoUpdate = null

    // Cache: "recordId:field" → { text, promise }
    const cache = new Map()

    function cacheKey(trigger) {
        return `${trigger.dataset.recordId}:${trigger.dataset.field}`
    }

    function getLivewireComponent(trigger) {
        const wireEl = trigger.closest('[wire\\:id]')
        if (!wireEl) return null
        return window.Livewire.find(wireEl.getAttribute('wire:id'))
    }

    function prefetch(trigger) {
        const key = cacheKey(trigger)
        if (cache.has(key)) return

        const component = getLivewireComponent(trigger)
        if (!component) return

        const promise = component.call(
            'getExpandedText',
            trigger.dataset.recordId,
            trigger.dataset.field
        ).then(text => {
            cache.set(key, { text: text || '', promise: null })
            return text
        }).catch(() => {
            cache.delete(key)
        })

        cache.set(key, { text: null, promise })
    }

    function applyTheme() {
        const isDark = document.documentElement.classList.contains('dark')
        panel.style.background = isDark ? '#111827' : 'white'
        panel.style.color = isDark ? '#e5e7eb' : 'inherit'
        panel.style.borderColor = isDark ? 'rgba(255,255,255,0.1)' : '#e5e7eb'
    }

    function hide() {
        panel.style.display = 'none'
        panel.textContent = ''
        if (activeTrigger) {
            activeTrigger.style.visibility = 'visible'
        }
        activeTrigger = null
        if (cleanupAutoUpdate) {
            cleanupAutoUpdate()
            cleanupAutoUpdate = null
        }
    }

    function positionPanel(trigger) {
        const cell = trigger.closest('td') || trigger
        const rect = cell.getBoundingClientRect()
        Object.assign(panel.style, {
            left: `${rect.left}px`,
            top: `${rect.top}px`,
            width: `${rect.width}px`,
        })
    }

    async function show(trigger) {
        const key = cacheKey(trigger)
        activeTrigger = trigger
        applyTheme()
        positionPanel(trigger)
        trigger.style.visibility = 'hidden'

        const cached = cache.get(key)

        if (cached?.text !== null && cached?.text !== undefined) {
            // Already loaded — show instantly
            panel.textContent = cached.text || trigger.dataset.emptyLabel || '(empty)'
            panel.style.display = 'block'
        } else {
            // Still loading or not yet fetched — show loading, then update
            panel.textContent = '...'
            panel.style.display = 'block'

            // Start fetch if not already in progress
            if (!cached?.promise) {
                prefetch(trigger)
            }

            try {
                const entry = cache.get(key)
                if (entry?.promise) {
                    await entry.promise
                }

                if (activeTrigger !== trigger) return

                const result = cache.get(key)
                panel.textContent = result?.text || trigger.dataset.emptyLabel || '(empty)'
                positionPanel(trigger)
            } catch {
                if (activeTrigger === trigger) hide()
                return
            }
        }

        // Keep position in sync with scroll/resize
        if (cleanupAutoUpdate) cleanupAutoUpdate()
        cleanupAutoUpdate = autoUpdate(trigger, panel, () => positionPanel(trigger))
    }

    // Prefetch on hover (mouseover bubbles, mouseenter doesn't)
    document.addEventListener('mouseover', (e) => {
        const trigger = e.target.closest('[data-record-id][data-field]')
        if (trigger) prefetch(trigger)
    })

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-record-id][data-field]')

        if (!trigger) {
            if (e.target.closest('.ff-expand-panel')) return
            hide()
            return
        }

        e.preventDefault()
        e.stopPropagation()
        e.stopImmediatePropagation()

        if (activeTrigger === trigger) {
            hide()
            return
        }

        hide()
        show(trigger)
    }, true)

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hide()
    })

    // Dark mode observer
    const observer = new MutationObserver(applyTheme)
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })

    // Style the panel
    Object.assign(panel.style, {
        position: 'fixed',
        display: 'none',
        zIndex: '50',
        overflowY: 'auto',
        overflowWrap: 'break-word',
        maxHeight: '200px',
        fontSize: '0.875rem',
        lineHeight: '1.5',
        padding: '6px 8px',
        margin: '0',
        background: 'white',
        boxShadow: '0 4px 12px rgb(0 0 0 / 0.1)',
        borderRadius: '4px',
        border: '1px solid #e5e7eb',
    })
}

// Run immediately if DOM is ready, otherwise wait
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init)
} else {
    init()
}
