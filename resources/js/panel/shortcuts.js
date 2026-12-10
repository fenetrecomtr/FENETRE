/**
 * Yönetim paneli klavye kısayolları.
 *
 * Tanımlar sunucudan gelir (App\Support\Shortcuts\ShortcutRegistry →
 * #panel-shortcuts-data JSON'u); bu dosya yalnızca onları uygular:
 *  - tek vuruş ("/", "?", "mod+k") ve iki tuşlu dizi ("g" sonra "d") desteklenir;
 *  - "mod" macOS'ta Cmd, diğer sistemlerde Ctrl'dir (ikisi de kabul edilir);
 *  - form alanındayken ve pencere açıkken yalnızca "mod" birleşimleri ile Esc çalışır.
 */

const DATA_SELECTOR = '#panel-shortcuts-data';
const SEARCH_INPUT_SELECTOR = '.fi-global-search input[type="search"]';
const HELP_MODAL_ID = 'shortcuts-help';
const SEQUENCE_TIMEOUT_MS = 1000;
const MODIFIER_KEYS = new Set(['Control', 'Meta', 'Alt', 'Shift', 'AltGraph']);
const EDITABLE_SELECTOR = 'input, textarea, select, [contenteditable=""], [contenteditable="true"], [role="textbox"], [role="combobox"]';

const isApplePlatform = /Mac|iPhone|iPad|iPod/i.test(navigator.userAgentData?.platform ?? navigator.platform ?? '');

let shortcuts = null;
let shortcutsSource = null;
let sequence = [];
let sequenceTimer = null;

/** Sunucunun gömdüğü kısayol listesini okur (öğe değişmedikçe önbellekten verir) ve tuş adımlarını ayrıştırır. */
function loadShortcuts() {
    // wire:navigate sayfa gövdesini değiştirir; veri öğesi yenilendiyse tablo yeniden okunur.
    const element = document.querySelector(DATA_SELECTOR);

    if (shortcuts !== null && element === shortcutsSource) {
        return shortcuts;
    }

    shortcutsSource = element;

    try {
        shortcuts = JSON.parse(element?.textContent ?? '[]').map((shortcut) => ({
            ...shortcut,
            steps: shortcut.keys.map(parseStep),
        }));
    } catch {
        shortcuts = [];
    }

    return shortcuts;
}

/** "mod+k" gibi bir adımı {mod, alt, shift, key} nesnesine çevirir. */
function parseStep(step) {
    const parts = step.toLowerCase().split('+');

    return {
        key: parts.pop(),
        mod: parts.includes('mod'),
        alt: parts.includes('alt'),
        shift: parts.includes('shift'),
    };
}

/** Olayın, bir adımla eşleşip eşleşmediğini söyler. */
function matchesStep(press, step) {
    if (press.key !== step.key || press.mod !== step.mod || press.alt !== step.alt) {
        return false;
    }

    // "?" gibi sembollerde Shift tuşun doğası gereğidir; yalnızca harflerde denetlenir.
    return /^[a-z]$/.test(step.key) ? press.shift === step.shift : true;
}

function describePress(event) {
    return {
        key: event.key.toLowerCase(),
        mod: event.ctrlKey || event.metaKey,
        alt: event.altKey,
        shift: event.shiftKey,
    };
}

function isEditable(element) {
    return element instanceof Element && element.closest(EDITABLE_SELECTOR) !== null;
}

function isVisible(element) {
    return element instanceof HTMLElement && element.getClientRects().length > 0;
}

/** Açık bir modal pencere var mı? (Filament modalları aria-modal taşır.) */
function isDialogOpen() {
    return Array.from(document.querySelectorAll('[aria-modal="true"]')).some(isVisible);
}

function resetSequence() {
    sequence = [];
    clearTimeout(sequenceTimer);
}

/** Genel arama alanına odaklanır; kenar çubuğu kapalıysa önce açar. */
function focusSearch() {
    const input = document.querySelector(SEARCH_INPUT_SELECTOR);

    if (!input) {
        return;
    }

    if (!isVisible(input)) {
        window.Alpine?.store('sidebar')?.open?.();
    }

    requestAnimationFrame(() => {
        input.focus();
        input.select();
    });
}

function openHelp() {
    window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: HELP_MODAL_ID } }));
}

/** Odak genel arama alanındaysa çıkar; diğer pencereleri Filament kapatır. */
function dismiss() {
    const active = document.activeElement;

    if (active instanceof HTMLElement && active.closest('.fi-global-search')) {
        active.blur();
    }
}

function click(selector) {
    const element = Array.from(document.querySelectorAll(selector)).find(isVisible);

    element?.click();
}

const actions = {
    'focus-search': focusSearch,
    'open-help': openHelp,
    dismiss,
    navigate: (shortcut) => shortcut.target && window.location.assign(shortcut.target),
    click: (shortcut) => shortcut.target && click(shortcut.target),
};

/** Bu kısayol form alanındayken / pencere açıkken de çalışmalı mı? */
function worksWhileTyping(shortcut) {
    return shortcut.steps.length === 1 && (shortcut.steps[0].mod || shortcut.action === 'dismiss');
}

function handleKeydown(event) {
    // Otomatik doldurma gibi sentetik olaylar `key` taşımayabilir; bunları yok say.
    if (typeof event.key !== 'string' || event.defaultPrevented || event.isComposing || event.repeat || MODIFIER_KEYS.has(event.key)) {
        return;
    }

    const blocked = isEditable(event.target) || isDialogOpen();
    const candidates = loadShortcuts().filter((shortcut) => !blocked || worksWhileTyping(shortcut));

    if (candidates.length === 0) {
        return;
    }

    const press = describePress(event);
    let pending = [...sequence, press];
    let matches = candidates.filter((shortcut) => pending.every((item, index) => shortcut.steps[index] && matchesStep(item, shortcut.steps[index])));

    // Dizi bozulduysa bu vuruşla yeniden başla ("g" sonra "x" → "x" tek başına denenir).
    if (matches.length === 0 && sequence.length > 0) {
        pending = [press];
        matches = candidates.filter((shortcut) => matchesStep(press, shortcut.steps[0]));
    }

    resetSequence();

    if (matches.length === 0) {
        return;
    }

    const complete = matches.find((shortcut) => shortcut.steps.length === pending.length);

    if (complete) {
        event.preventDefault();
        actions[complete.action]?.(complete);

        return;
    }

    sequence = pending;
    sequenceTimer = setTimeout(resetSequence, SEQUENCE_TIMEOUT_MS);
}

/** Yardım penceresindeki "mod" ve diğer tuş başlıklarını platforma göre yazar. */
function localizeKeyCaps() {
    if (!isApplePlatform) {
        return;
    }

    const symbols = { mod: '⌘', alt: '⌥', shift: '⇧' };

    document.querySelectorAll('[data-shortcut-key]').forEach((cap) => {
        cap.textContent = symbols[cap.dataset.shortcutKey] ?? cap.textContent;
    });
}

document.addEventListener('keydown', handleKeydown);
document.addEventListener('DOMContentLoaded', localizeKeyCaps);
// `wire:navigate` gezintisi gövdeyi yeniden çizer: tuş başlıkları her gezintide platforma göre yeniden yazılır.
document.addEventListener('livewire:navigated', localizeKeyCaps);
