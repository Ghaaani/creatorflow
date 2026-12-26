import rtlcss from 'postcss-rtlcss';

// Generates [dir="rtl"] / [dir="ltr"] variants in one stylesheet, so a single
// CSS bundle serves Arabic (RTL) and French/English (LTR) interfaces.
//
// designs.scss is excluded: post designs carry their own dir attribute
// (content language ≠ UI language) and are written with logical properties.
const rtl = rtlcss({ mode: 'combined' });

const scopedRtl = {
    postcssPlugin: 'creatorflow-scoped-rtl',
    Once(root, helpers) {
        const file = root.source?.input?.file || '';
        if (file.includes('designs.scss')) return;
        return rtl.Once(root, helpers);
    },
};

export default { plugins: [scopedRtl] };
