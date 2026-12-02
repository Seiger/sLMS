<style>
    .slms-workspace { --slms-unit: var(--evo-ui-desktop-unit, 1px); min-width: 0; }
    .slms-workspace__header { display: flex; align-items: center; justify-content: space-between; gap: calc(16 * var(--slms-unit)); flex-wrap: wrap; padding: calc(18 * var(--slms-unit)) calc(22 * var(--slms-unit)); border-bottom: 1px solid var(--evo-ui-border); }
    .slms-workspace__heading { display: flex; align-items: center; gap: calc(14 * var(--slms-unit)); min-width: 0; flex: 1 1 320px; }
    .slms-workspace__heading > .evo-ui-btn { flex-shrink: 0; }
    .slms-workspace__heading > .evo-ui-btn > .evo-ui-btn__icon { width: calc(13 * var(--slms-unit)); height: calc(13 * var(--slms-unit)); flex-basis: calc(13 * var(--slms-unit)); opacity: .55; transition: opacity .14s ease; }
    .slms-workspace__heading > .evo-ui-btn:is(:hover, :focus-visible) > .evo-ui-btn__icon { opacity: .85; }
    .slms-workspace__header h2 { margin: 0; font-size: 1.25rem; min-width: 0; overflow-wrap: anywhere; }
    .slms-workspace__tabs { padding: 0 calc(22 * var(--slms-unit)); }
    .slms-workspace__layout { display: grid; grid-template-columns: minmax(calc(260 * var(--slms-unit)), calc(320 * var(--slms-unit))) minmax(0, 1fr); }
    .slms-workspace__layout--settings { grid-template-columns: calc(240 * var(--slms-unit)) minmax(0, 1fr); }
    .slms-workspace__outline { padding: calc(8 * var(--slms-unit)); border-right: 1px solid var(--evo-ui-border); align-self: start; position: sticky; top: 0; max-height: 100vh; overflow-y: auto; scrollbar-width: thin; }
    .slms-workspace__outline-header, .slms-workspace__editor-header { display: flex; align-items: center; justify-content: space-between; gap: calc(12 * var(--slms-unit)); margin-bottom: calc(18 * var(--slms-unit)); }
    .slms-workspace h3 { margin: 0; font-size: 1rem; }
    .slms-workspace__module { margin-bottom: calc(2 * var(--slms-unit)); }
    .slms-workspace__node { display: flex; align-items: center; min-width: 0; min-height: calc(30 * var(--slms-unit)); position: relative; border-radius: 4px; }
    .slms-workspace__node:hover { background: var(--evo-ui-surface-muted); }
    .slms-workspace__node.is-active { background: var(--evo-ui-primary-soft); color: var(--evo-ui-primary); }
    .slms-workspace__outline > .slms-workspace__link { width: 100%; min-height: calc(30 * var(--slms-unit)); padding: calc(4 * var(--slms-unit)) calc(8 * var(--slms-unit)); line-height: 1.25; border-radius: 4px; margin-bottom: calc(2 * var(--slms-unit)); }
    .slms-workspace__link.is-active { background: var(--evo-ui-primary-soft); color: var(--evo-ui-primary); }
    .slms-workspace__link, .slms-workspace__fold { display: flex; align-items: center; gap: calc(8 * var(--slms-unit)); border: 0; background: transparent; color: inherit; padding: calc(10 * var(--slms-unit)) calc(7 * var(--slms-unit)); cursor: pointer; }
    .slms-workspace__link { flex: 1; min-width: 0; text-align: left; overflow-wrap: anywhere; }
    .slms-workspace__link > svg { flex-shrink: 0; width: calc(18 * var(--slms-unit)); height: calc(18 * var(--slms-unit)); }
    /* Share a compact row rhythm between the outline and settings; keep editor spacing intact. */
    .slms-workspace__outline-header { margin-bottom: calc(8 * var(--slms-unit)); padding-inline: calc(4 * var(--slms-unit)); }
    .slms-workspace__outline-header > .evo-ui-btn { width: calc(30 * var(--slms-unit)); height: calc(30 * var(--slms-unit)); min-height: 0; padding: 0; }
    .slms-workspace__outline-header > .evo-ui-btn > .evo-ui-btn__icon { opacity: .55; transition: opacity .14s ease; }
    .slms-workspace__outline-header > .evo-ui-btn:is(:hover, :focus-visible) > .evo-ui-btn__icon { opacity: .85; }
    .slms-workspace__node > .slms-workspace__link { padding: calc(4 * var(--slms-unit)); line-height: 1.25; }
    .slms-workspace__node-text { display: flex; align-items: baseline; gap: calc(8 * var(--slms-unit)); min-width: 0; flex: 1; }
    .slms-workspace__node-title { display: block; flex: 1; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    [data-slms-outline-kind="lesson"] .slms-workspace__node-title { white-space: normal; overflow-wrap: break-word; }
    .slms-workspace__node-meta, .slms-workspace__node-count { flex: 0 0 auto; font-size: .75rem; line-height: 1.25; color: var(--evo-ui-muted); font-variant-numeric: tabular-nums; white-space: nowrap; }
    .slms-workspace__node-count { min-width: 1.6em; padding: 0 .3em; border: 1px solid var(--evo-ui-border); border-radius: 4px; text-align: center; }
    .slms-workspace__node-draft { display: block; font-size: .75rem; line-height: 1.25; color: var(--evo-ui-muted); }
    .slms-workspace__fold { padding: calc(4 * var(--slms-unit)) 0; flex: 0 0 calc(22 * var(--slms-unit)); justify-content: center; }
    .slms-workspace__fold > svg { width: calc(16 * var(--slms-unit)); height: calc(16 * var(--slms-unit)); }
    .slms-workspace__children { margin-inline-start: 1.5em; padding-inline-start: calc(22 * var(--slms-unit)); }
    .slms-workspace__node-icon { display: inline-flex; align-items: center; justify-content: center; align-self: flex-start; flex: 0 0 calc(24 * var(--slms-unit)); width: calc(24 * var(--slms-unit)); height: calc(28 * var(--slms-unit)); padding: 0; border: 0; border-radius: 4px; color: inherit; background: transparent; cursor: pointer; }
    .slms-workspace__node-icon[draggable="true"] { cursor: grab; touch-action: none; user-select: none; }
    .slms-workspace__node-icon[draggable="true"]:active { cursor: grabbing; }
    .slms-workspace__node-icon > svg { width: calc(18 * var(--slms-unit)); height: calc(18 * var(--slms-unit)); pointer-events: none; }
    .slms-workspace__link:focus-visible, .slms-workspace__fold:focus-visible, .slms-workspace__node-icon:focus-visible { outline: 2px solid var(--evo-ui-primary); outline-offset: -2px; border-radius: 5px; }
    .slms-workspace__context-menu { position: fixed; z-index: 1000; width: max-content; min-width: min(calc(230 * var(--slms-unit)), calc(100vw - 16px)); max-width: min(calc(320 * var(--slms-unit)), calc(100vw - 16px)); max-height: calc(100vh - 16px); overflow-y: auto; padding: calc(5 * var(--slms-unit)); border: 1px solid var(--evo-ui-border); border-radius: 6px; background: var(--evo-ui-bg); color: var(--evo-ui-text); box-shadow: 0 8px 24px #0003; }
    .slms-workspace__context-title { padding: calc(8 * var(--slms-unit)); color: var(--evo-ui-primary); font-size: .875rem; overflow-wrap: anywhere; }
    .slms-workspace__context-menu > button { display: flex; align-items: center; gap: calc(8 * var(--slms-unit)); width: 100%; padding: calc(8 * var(--slms-unit)); border: 0; border-radius: 4px; background: transparent; color: inherit; font: inherit; font-size: .875rem; text-align: start; cursor: pointer; }
    .slms-workspace__context-menu > button > svg { flex: 0 0 calc(18 * var(--slms-unit)); width: calc(18 * var(--slms-unit)); height: calc(18 * var(--slms-unit)); }
    .slms-workspace__context-menu > button:hover, .slms-workspace__context-menu > button:focus-visible { background: var(--evo-ui-primary-soft); color: var(--evo-ui-primary); outline: none; }
    .slms-workspace__context-menu > button:disabled { opacity: .4; cursor: default; }
    .slms-workspace__context-menu > [role="separator"] { border-top: 1px solid var(--evo-ui-border); margin: calc(4 * var(--slms-unit)) 0; }
    .slms-workspace__editor { min-width: 0; padding: calc(22 * var(--slms-unit)) calc(26 * var(--slms-unit)); }
    .slms-workspace__editor .evo-ui-table-wrap { position: relative; max-width: 100%; overflow-x: auto; }
    .slms-workspace__editor .evo-ui-table { min-width: 0; }
    .slms-workspace__form { display: flex; flex-direction: column; gap: calc(18 * var(--slms-unit)); }
    .slms-workspace__fields { display: grid; grid-template-columns: minmax(0, 1fr); gap: calc(20 * var(--slms-unit)); }
    .slms-workspace__form { max-width: calc(1320 * var(--slms-unit)); }
    .slms-workspace__form--lecture { width: 100%; max-width: none; gap: calc(12 * var(--slms-unit)); }
    .slms-workspace__form--lecture > .slms-workspace__fields,
    .slms-workspace__form--lecture .slms-workspace__lecture-heading-fields { row-gap: calc(12 * var(--slms-unit)); }
    .slms-workspace__form--lecture .slms-workspace__fields .evo-ui-field__label { min-height: 0; line-height: 1.3; }
    .slms-workspace__form--lecture .slms-workspace__fields > .evo-ui-field--name-published { grid-template-columns: max-content auto; justify-content: start; align-items: center; gap: calc(10 * var(--slms-unit)); }
    .slms-workspace__summary, .slms-workspace__muted { color: var(--evo-ui-muted); font-size: .875rem; }
    .slms-workspace__editor button.evo-ui-table-link { border: 0; background: transparent; font: inherit; color: var(--evo-ui-primary); padding: 0; text-align: left; cursor: pointer; }
    .slms-workspace__question-navigation { display: flex; align-items: center; gap: calc(10 * var(--slms-unit)); margin-bottom: calc(24 * var(--slms-unit)); flex-wrap: wrap; }
    .slms-workspace__question-navigation select { flex: 1; min-width: calc(180 * var(--slms-unit)); }
    .slms-workspace__fields > .evo-ui-field--modal.evo-ui-field--name-attachments { grid-template-columns: minmax(0, 1fr) auto; gap: calc(6 * var(--slms-unit)) calc(10 * var(--slms-unit)); align-items: center; }
    .slms-workspace__fields > .evo-ui-field--name-attachments > .evo-ui-field__label { grid-column: 1; grid-row: 1; }
    .slms-workspace__attachments-add { grid-column: 2; grid-row: 1; }
    .slms-workspace__attachments-add > .evo-ui-btn { min-height: calc(28 * var(--slms-unit)); padding: calc(4 * var(--slms-unit)) calc(8 * var(--slms-unit)); font-size: .875rem; line-height: 1.25; }
    .slms-workspace__attachments { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: stretch; gap: 0; min-width: 0; width: 100%; }
    .slms-workspace__attachments--empty > p { margin: 0; }
    .slms-workspace__attachment, .slms-workspace__attachment-head { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) calc(96 * var(--slms-unit)); align-items: end; gap: calc(10 * var(--slms-unit)); width: 100%; }
    .slms-workspace__attachment-head { padding: calc(3 * var(--slms-unit)) 0; color: var(--evo-ui-muted); font-size: .8rem; }
    .slms-workspace__attachment { padding: calc(6 * var(--slms-unit)) 0; border-bottom: 1px solid var(--evo-ui-border); }
    .slms-workspace__attachment > div { min-width: 0; }
    .slms-workspace__attachment label { display: block; margin-bottom: calc(4 * var(--slms-unit)); font-size: .8rem; }
    .slms-workspace__attachment .evo-ui-btn { width: calc(28 * var(--slms-unit)); height: calc(28 * var(--slms-unit)); min-width: 0; min-height: 0; flex-shrink: 0; padding: calc(4 * var(--slms-unit)); }
    .slms-workspace__attachment .evo-ui-btn > svg { width: calc(16 * var(--slms-unit)); height: calc(16 * var(--slms-unit)); }
    .slms-workspace__attachment > .slms-workspace__attachment-actions { justify-content: flex-end; gap: calc(6 * var(--slms-unit)); flex-wrap: nowrap; }
    .slms-workspace__lecture-heading { display: grid; grid-template-columns: minmax(0, 1fr) calc(154.88 * var(--slms-unit)); align-items: start; gap: calc(16 * var(--slms-unit)); min-width: 0; }
    .slms-workspace__lecture-heading-fields { display: grid; gap: calc(20 * var(--slms-unit)); min-width: 0; }
    .slms-workspace__lecture-heading > .evo-ui-field--name-details-image { gap: calc(8 * var(--slms-unit)); }
    .slms-workspace__lecture-heading > .evo-ui-field--name-details-image > label { font-size: .8rem; }
    .slms-workspace__lecture-image { position: relative; min-width: 0; }
    .slms-workspace__lecture-image > .evo-ui-image-field__preview { width: 100%; height: auto; aspect-ratio: 4 / 3; padding: calc(5 * var(--slms-unit)); }
    .slms-workspace__lecture-image img { width: 100%; height: 100%; object-fit: contain; }
    .slms-workspace__lecture-image-clear { position: absolute; top: calc(4 * var(--slms-unit)); right: calc(4 * var(--slms-unit)); display: grid; place-items: center; width: calc(24 * var(--slms-unit)); height: calc(24 * var(--slms-unit)); padding: 0; border: 1px solid var(--evo-ui-border); border-radius: 4px; background: var(--evo-ui-bg); color: var(--evo-ui-muted); cursor: pointer; }
    .slms-workspace__lecture-image-clear > svg { width: calc(14 * var(--slms-unit)); height: calc(14 * var(--slms-unit)); }
    .slms-workspace__lecture-image-clear:is(:hover, :focus-visible) { color: var(--evo-ui-text); border-color: var(--evo-ui-primary); }
    .slms-workspace__image-zoom { display: none; position: fixed; z-index: 1000; box-sizing: border-box; padding: 8px; border: 1px solid var(--evo-ui-border); border-radius: 8px; background: var(--evo-ui-bg); box-shadow: 0 8px 28px #0005; pointer-events: none; }
    .slms-workspace__image-zoom.is-open { display: block; }
    .slms-workspace__image-zoom > img { display: block; width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: contain; }
    .slms-workspace__navigation-toggle { display: none; }
    .slms-workspace__fields .evo-ui-field--modal { grid-template-columns: minmax(0, 1fr); }
    .slms-workspace__fields .evo-ui-field__label { justify-content: flex-start; text-align: left; }
    .slms-workspace__fields .evo-ui-field__label > span { justify-items: start; text-align: left; }
    .slms-workspace__fields > .evo-ui-field--modal.evo-ui-field--name-content { grid-template-columns: minmax(0, 1fr) auto; gap: calc(8 * var(--slms-unit)); }
    .slms-workspace__fields > .evo-ui-field--name-content > .evo-ui-field__label { grid-column: 1; grid-row: 1; }
    .slms-workspace__editor-picker { grid-column: 2; grid-row: 1; align-self: center; }
    .slms-workspace__editor-picker > select { min-height: calc(30 * var(--slms-unit)); height: auto; font-size: inherit; line-height: normal; }
    .slms-workspace__editor-mount { grid-column: 1 / -1; min-width: 0; }
    .slms-workspace__fields > .evo-ui-field--name-content > .evo-ui-field__error { grid-column: 1 / -1; }
    .slms-workspace__field-tabs { flex-wrap: wrap; }
    .slms-workspace__save { display: flex; align-items: center; justify-content: space-between; gap: calc(12 * var(--slms-unit)); border-top: 1px solid var(--evo-ui-border); padding: calc(16 * var(--slms-unit)) 0; flex-wrap: wrap; position: sticky; bottom: 0; background: var(--evo-ui-bg); z-index: 2; }
    .slms-workspace__save > span { font-size: .875rem; color: var(--evo-ui-muted); }
    .slms-workspace__actions { display: flex; align-items: center; flex-wrap: wrap; gap: calc(10 * var(--slms-unit)); }
    .slms-workspace__module-overview { width: 100%; max-width: none; }
    .slms-workspace__module-heading { display: grid; gap: calc(6 * var(--slms-unit)); }
    .slms-workspace__add { position: relative; }
    .slms-workspace__add-menu { position: absolute; top: calc(100% + 6 * var(--slms-unit)); right: 0; z-index: 20; min-width: calc(210 * var(--slms-unit)); padding: calc(5 * var(--slms-unit)); border: 1px solid var(--evo-ui-border); border-radius: 6px; background: var(--evo-ui-bg); box-shadow: 0 8px 24px #0003; }
    .slms-workspace__add-menu > button { display: flex; align-items: center; gap: calc(8 * var(--slms-unit)); width: 100%; border: 0; background: transparent; color: var(--evo-ui-text); padding: calc(8 * var(--slms-unit)); font: inherit; text-align: start; cursor: pointer; border-radius: 4px; }
    .slms-workspace__add-menu > button:hover:not(:disabled) { background: var(--evo-ui-primary-soft); color: var(--evo-ui-primary); }
    .slms-workspace__add-menu > button:disabled { opacity: .45; cursor: default; }
    .slms-workspace__add-menu small { margin-inline-start: auto; font-size: .75rem; white-space: nowrap; }
    .slms-workspace__add-menu svg { width: calc(17 * var(--slms-unit)); height: calc(17 * var(--slms-unit)); flex-shrink: 0; }
    .slms-workspace__trainers { display: flex; flex-wrap: wrap; align-items: flex-start; gap: calc(12 * var(--slms-unit)) calc(24 * var(--slms-unit)); margin-bottom: calc(16 * var(--slms-unit)); }
    .slms-workspace__trainer { display: flex; align-items: flex-start; gap: calc(8 * var(--slms-unit)); min-width: 0; max-width: 100%; }
    .slms-workspace__trainer > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: calc(4 * var(--slms-unit)) calc(8 * var(--slms-unit)); min-width: 0; overflow-wrap: anywhere; }
    .slms-workspace__trainer-avatar { display: grid; place-items: center; flex: 0 0 calc(28 * var(--slms-unit)); width: calc(28 * var(--slms-unit)); height: calc(28 * var(--slms-unit)); border-radius: 50%; object-fit: cover; background: var(--evo-ui-surface); color: var(--evo-ui-muted); font-size: .75rem; }
    .slms-workspace__lesson-list { border-top: 1px solid var(--evo-ui-border); }
    .slms-workspace__lesson-row { border-bottom: 1px solid var(--evo-ui-border); }
    .slms-workspace__lesson-summary { display: grid; grid-template-columns: calc(22 * var(--slms-unit)) minmax(0, 1fr) calc(52 * var(--slms-unit)) calc(26 * var(--slms-unit)) calc(30 * var(--slms-unit)); gap: calc(10 * var(--slms-unit)); align-items: start; width: 100%; padding: calc(12 * var(--slms-unit)) 0; line-height: 1.3; }
    .slms-workspace__lesson-index { color: var(--evo-ui-muted); font-size: .8rem; padding-top: calc(2 * var(--slms-unit)); font-variant-numeric: tabular-nums; }
    .slms-workspace__lesson-main { min-width: 0; }
    .slms-workspace__lesson-title { display: block; min-width: 0; max-width: 100%; padding: 0; border: 0; background: transparent; color: var(--evo-ui-text); font: inherit; text-align: start; overflow-wrap: anywhere; cursor: pointer; }
    .slms-workspace__lesson-title:hover, .slms-workspace__lesson-edit:hover { color: var(--evo-ui-primary); }
    .slms-workspace__lesson-duration { color: var(--evo-ui-muted); font-size: .8rem; font-variant-numeric: tabular-nums; text-align: end; white-space: nowrap; padding-top: calc(2 * var(--slms-unit)); }
    .slms-workspace__lesson-status, .slms-workspace__lesson-edit { display: flex; align-items: center; justify-content: center; color: var(--evo-ui-muted); padding: calc(2 * var(--slms-unit)); }
    .slms-workspace__lesson-status > svg, .slms-workspace__lesson-edit > svg { width: calc(15 * var(--slms-unit)); height: calc(15 * var(--slms-unit)); }
    .slms-workspace__lesson-edit { border: 0; background: transparent; cursor: pointer; }
    .slms-workspace__lesson-meta { display: flex; flex-wrap: wrap; align-items: flex-start; gap: calc(6 * var(--slms-unit)) calc(14 * var(--slms-unit)); margin-top: calc(5 * var(--slms-unit)); font-size: .8rem; color: var(--evo-ui-muted); }
    .slms-workspace__lesson-meta > a, .slms-workspace__lesson-meta summary { display: inline-flex; gap: calc(5 * var(--slms-unit)); align-items: center; color: inherit; }
    .slms-workspace__lesson-meta summary { cursor: pointer; }
    .slms-workspace__lesson-meta svg { width: calc(14 * var(--slms-unit)); height: calc(14 * var(--slms-unit)); }
    .slms-workspace__lesson-files { display: grid; gap: calc(6 * var(--slms-unit)); margin-top: calc(10 * var(--slms-unit)); overflow-wrap: anywhere; }
    .slms-workspace__inline-editor { padding: calc(4 * var(--slms-unit)) 0 calc(18 * var(--slms-unit)) calc(32 * var(--slms-unit)); }
    .slms-workspace__inline-editor .slms-workspace__fields { gap: calc(12 * var(--slms-unit)); }
    .slms-workspace__inline-editor .slms-workspace__lecture-heading-fields { gap: calc(12 * var(--slms-unit)); }
    .slms-workspace__inline-editor .slms-workspace__save { position: static; padding-bottom: 0; }
    .slms-workspace__module-test { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: calc(14 * var(--slms-unit)); padding: calc(14 * var(--slms-unit)) 0; }
    .slms-workspace__module-test-title { display: flex; gap: calc(12 * var(--slms-unit)); align-items: center; }
    .slms-workspace__module-test-title > svg { width: calc(20 * var(--slms-unit)); height: calc(20 * var(--slms-unit)); color: var(--evo-ui-muted); }
    .slms-workspace__module-test-title small { display: block; margin-top: calc(3 * var(--slms-unit)); }
    .slms-workspace__notice.evo-ui-alert { display: flex; flex-direction: row; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: calc(8 * var(--slms-unit)) calc(12 * var(--slms-unit)); width: 100%; max-width: none; margin: 0 0 calc(12 * var(--slms-unit)); padding: calc(8 * var(--slms-unit)) calc(12 * var(--slms-unit)); }
    .slms-workspace__notice > strong { font-size: .875rem; line-height: 1.3; }
    .slms-workspace__notice .slms-workspace__actions { gap: calc(6 * var(--slms-unit)); }
    .slms-workspace__notice .evo-ui-btn { min-height: calc(28 * var(--slms-unit)); padding: calc(4 * var(--slms-unit)) calc(8 * var(--slms-unit)); font-size: .875rem; line-height: 1.25; }
    .slms-workspace__empty { display: flex; flex-direction: column; align-items: flex-start; gap: calc(14 * var(--slms-unit)); }
    .slms-workspace__readonly { white-space: pre-wrap; overflow-wrap: anywhere; }
    @media (min-width: 2048px) {
        .slms-workspace__link, .slms-workspace__fold { font: inherit; }
    }
    @media (min-width: 1050px) {
        .slms-workspace__form--lecture > .slms-workspace__fields { grid-template-columns: minmax(0, 3fr) minmax(calc(180 * var(--slms-unit)), 1fr); }
        .slms-workspace__form--lecture > .slms-workspace__fields > * { grid-column: 1 / -1; }
        .slms-workspace__form--lecture > .slms-workspace__fields > .evo-ui-field--name-video_url { grid-column: 1; }
        .slms-workspace__form--lecture > .slms-workspace__fields > .evo-ui-field--name-duration { grid-column: 2; }
    }
    @media (min-width: 801px) {
        .slms-workspace__attachment-label { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    }
    @media (max-width: 800px) {
        .slms-workspace__lecture-heading { grid-template-columns: minmax(0, 1fr); }
        .slms-workspace__lecture-heading > .evo-ui-field--name-details-image { order: -1; width: calc(154.88 * var(--slms-unit)); max-width: 100%; justify-self: end; }
        .slms-workspace__layout { grid-template-columns: minmax(0, 1fr); }
        .slms-workspace__outline { display: none; position: static; max-height: none; border-right: 0; border-bottom: 1px solid var(--evo-ui-border); }
        .slms-workspace__outline.is-open { display: block; }
        .slms-workspace__navigation-toggle { display: inline-flex; margin: calc(14 * var(--slms-unit)); }
        .slms-workspace__attachment { grid-template-columns: minmax(0, 1fr); }
        .slms-workspace__attachment-head { display: none; }
        .slms-workspace__editor { padding: calc(18 * var(--slms-unit)) calc(14 * var(--slms-unit)); }
        .slms-workspace__editor-header { align-items: flex-start; flex-wrap: wrap; }
        .slms-workspace__header { padding: calc(16 * var(--slms-unit)) calc(14 * var(--slms-unit)); }
        .slms-workspace__tabs { padding: 0 calc(14 * var(--slms-unit)); flex-wrap: wrap; }
        .slms-workspace__module-overview > .slms-workspace__editor-header > .slms-workspace__actions { width: 100%; }
        .slms-workspace__add-menu { right: auto; left: 0; }
        .slms-workspace__lesson-summary { grid-template-columns: calc(18 * var(--slms-unit)) minmax(0, 1fr) calc(44 * var(--slms-unit)) calc(20 * var(--slms-unit)) calc(24 * var(--slms-unit)); gap: calc(6 * var(--slms-unit)); }
        .slms-workspace__inline-editor { padding-left: 0; }
    }
    @media (max-width: 480px) {
        .slms-workspace__attachments-add > .evo-ui-btn { width: calc(28 * var(--slms-unit)); height: calc(28 * var(--slms-unit)); padding: 0; }
        .slms-workspace__attachments-add .evo-ui-btn__label { display: none; }
    }
</style>
