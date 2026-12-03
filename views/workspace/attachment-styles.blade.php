@once('slms-attachment-styles')
<style>
    :is(.slms-manager, .slms-workspace) .evo-ui-field--modal:is(.evo-ui-field--name-attachments, .evo-ui-field--name-details-attachments) { grid-template-columns: minmax(0, 1fr) auto; gap: calc(6 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))) calc(10 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); align-items: center; }
    :is(.evo-ui-field--name-attachments, .evo-ui-field--name-details-attachments) > .evo-ui-field__label { grid-column: 1; grid-row: 1; }
    .slms-workspace__attachments-add { grid-column: 2; grid-row: 1; }
    .slms-workspace__attachments-add > .evo-ui-btn { min-height: calc(28 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); padding: calc(4 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))) calc(8 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); font-size: .875rem; line-height: 1.25; }
    .slms-workspace__attachments { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: stretch; gap: 0; min-width: 0; width: 100%; }
    .slms-workspace__attachments--empty > p { margin: 0; }
    .slms-workspace__attachment, .slms-workspace__attachment-head { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) calc(96 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); align-items: end; gap: calc(10 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); width: 100%; }
    .slms-workspace__attachment-head { padding: calc(3 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))) 0; color: var(--evo-ui-muted); font-size: .8rem; }
    .slms-workspace__attachment { padding: calc(6 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))) 0; border-bottom: 1px solid var(--evo-ui-border); }
    .slms-workspace__attachment > div { min-width: 0; }
    .slms-workspace__attachment .evo-ui-image-field--no-preview { grid-template-columns: minmax(0, 1fr); }
    .slms-workspace__attachment label { display: block; margin-bottom: calc(4 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); font-size: .8rem; }
    .slms-workspace__attachment .evo-ui-btn { width: calc(28 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); height: calc(28 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); min-width: 0; min-height: 0; flex-shrink: 0; padding: calc(4 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); }
    .slms-workspace__attachment .evo-ui-btn > svg { width: calc(16 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); height: calc(16 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); }
    .slms-workspace__attachment > .slms-workspace__attachment-actions { display: flex; align-items: center; justify-content: flex-end; gap: calc(6 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); flex-wrap: nowrap; }
    @media (min-width: 801px) {
        .slms-workspace__attachment-label { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    }
    @media (max-width: 800px) {
        .slms-workspace__attachment { grid-template-columns: minmax(0, 1fr); }
        .slms-workspace__attachment-head { display: none; }
    }
    @media (max-width: 480px) {
        .slms-workspace__attachments-add > .evo-ui-btn { width: calc(28 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); height: calc(28 * var(--slms-unit, var(--evo-ui-desktop-unit, 1px))); padding: 0; }
        .slms-workspace__attachments-add .evo-ui-btn__label { display: none; }
    }
</style>
@endonce
