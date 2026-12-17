const SCOPE_SELECTOR = '.filaforms';

const prefixSelector = require('postcss-prefix-selector');

const plugins = [
    require('@tailwindcss/postcss'),
    prefixSelector({
        prefix: SCOPE_SELECTOR,
        transform(prefix, selector, prefixedSelector, filePath, rule) {
            // Don't prefix @keyframes internal selectors
            if (rule.parent?.type === 'atrule' && rule.parent?.name === 'keyframes') {
                return selector;
            }

            // Global selectors that can't be descendants of .filaforms --
            // replace them WITH .filaforms instead of making them descendants
            const globalSelectors = [':root', ':host', 'html', 'body'];
            const trimmed = selector.trim();

            if (globalSelectors.includes(trimmed)) {
                return prefix;
            }

            // Handle compound selectors containing global parts, e.g. ":root, :host"
            if (globalSelectors.some((gs) => trimmed.split(',').some((s) => s.trim() === gs))) {
                return trimmed
                    .split(',')
                    .map((s) => {
                        const part = s.trim();
                        if (globalSelectors.includes(part)) {
                            return prefix;
                        }
                        return `${prefix} ${part}`;
                    })
                    .join(', ');
            }

            // CSS nesting `&` at top-level resolves to `:scope` which,
            // when prefixed, creates unmatchable selectors like
            // `.filaforms :scope .fi-dropdown-panel` — strip it out.
            return prefixedSelector.replace(/:scope\s*/g, '');
        },
    }),
];

if (process.env.NODE_ENV === 'production') {
    plugins.push(require('cssnano'));
}

module.exports = { plugins };
