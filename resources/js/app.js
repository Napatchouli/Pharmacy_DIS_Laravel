import Quill from 'quill';
import TurndownService from 'turndown';
import { gfm } from 'turndown-plugin-gfm';
import 'quill/dist/quill.snow.css';

const turndown = new TurndownService({
    headingStyle: 'atx',
    bulletListMarker: '-',
    codeBlockStyle: 'fenced',
});
turndown.use(gfm);
turndown.addRule('quillTable', {
    filter: (node) => node.nodeName === 'TABLE',
    replacement: (_content, node) => {
        const rows = Array.from(node.querySelectorAll('tr'))
            .map((row) => Array.from(row.children).map((cell) => cell.textContent.replace(/\s+/g, ' ').trim()))
            .filter((row) => row.length > 0);

        if (rows.length === 0) {
            return '';
        }

        const width = Math.max(...rows.map((row) => row.length));
        const normalized = rows.map((row) => [...row, ...Array(width - row.length).fill('')]);
        const formatRow = (row) => `| ${row.map((cell) => cell.replace(/\|/g, '\\|')).join(' | ')} |`;

        return `\n\n${formatRow(normalized[0])}\n${formatRow(normalized[0].map(() => '---'))}\n${normalized.slice(1).map(formatRow).join('\n')}\n\n`;
    },
});

window.DisQuill = {
    mount(root, source) {
        if (root.dataset.quillReady === 'true') {
            return;
        }

        const editor = new Quill(root.querySelector('[data-quill-surface]'), {
            theme: 'snow',
            modules: {
                table: true,
                toolbar: {
                    container: [
                        [{ header: [1, 2, 3, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['blockquote', 'code-block', 'link'],
                        ['clean', 'insert-table'],
                    ],
                    handlers: {
                        'insert-table': function () {
                            this.quill.getModule('table').insertTable(2, 2);
                        },
                    },
                },
            },
            placeholder: root.dataset.quillPlaceholder || 'เขียนคำตอบหลักที่นี่…',
        });
        const tableButton = root.querySelector('.ql-insert-table');
        if (tableButton) {
            tableButton.type = 'button';
            tableButton.textContent = 'ตาราง';
            tableButton.setAttribute('aria-label', 'แทรกตาราง 2 คูณ 2');
        }

        const initialHtml = root.dataset.quillInitialHtml;
        if (initialHtml) {
            const bytes = Uint8Array.from(window.atob(initialHtml), (character) => character.charCodeAt(0));
            const decoded = new TextDecoder().decode(bytes);
            editor.clipboard.dangerouslyPasteHTML(decoded, 'silent');
        }

        const sync = () => {
            source.value = turndown.turndown(editor.root.innerHTML).trim();
            source.dispatchEvent(new Event('input', { bubbles: true }));
        };

        editor.on('text-change', sync);
        const label = root.dataset.quillLabelledby;
        if (label) {
            editor.root.setAttribute('role', 'textbox');
            editor.root.setAttribute('aria-multiline', 'true');
            editor.root.setAttribute('aria-labelledby', label);
        }
        root.dataset.quillReady = 'true';
    },
};

const disToastRoot = () => document.querySelector('[data-dis-toast-root]');

const disToastSeen = new Map();
const disToastExitDuration = 180;

const disToastIcon = (type) => {
    const icon = document.createElement('span');
    icon.className = 'dis-toast__icon';
    icon.setAttribute('aria-hidden', 'true');

    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('focusable', 'false');

    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', type === 'success'
        ? 'M5 12.5 9.5 17 19 7.5'
        : type === 'error'
            ? 'M12 7.5v5m0 4.25v.25'
            : 'M12 11v5m0-8.25v.25');
    path.setAttribute('stroke', 'currentColor');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    path.setAttribute('stroke-width', '2');
    svg.append(path);
    icon.append(svg);

    return icon;
};

const disToastFingerprint = (type, message) => `${type}:${message}`;

const disToastWasRecentlyShown = (fingerprint) => {
    const now = Date.now();

    for (const [key, shownAt] of disToastSeen.entries()) {
        if (now - shownAt > 2000) {
            disToastSeen.delete(key);
        }
    }

    const shownAt = disToastSeen.get(fingerprint);
    disToastSeen.set(fingerprint, now);

    return shownAt !== undefined && now - shownAt <= 2000;
};

const disDismissToast = (toast) => {
    if (!toast?.isConnected) {
        return;
    }

    toast.classList.add('is-leaving');
    window.setTimeout(() => toast.remove(), disToastExitDuration);
};

const disShowToast = ({ type = 'info', message = '' } = {}) => {
    const root = disToastRoot();
    const normalizedType = ['success', 'error', 'info'].includes(type) ? type : 'info';
    const normalizedMessage = String(message).trim();

    if (!root || !normalizedMessage) {
        return;
    }

    const fingerprint = disToastFingerprint(normalizedType, normalizedMessage);
    if (root.firstElementChild?.dataset.disToastFingerprint === fingerprint || disToastWasRecentlyShown(fingerprint)) {
        return;
    }

    root.replaceChildren();
    const toast = document.createElement('div');
    toast.className = `dis-toast dis-toast--${normalizedType}`;
    toast.dataset.disToastFingerprint = fingerprint;
    toast.setAttribute('role', normalizedType === 'error' ? 'alert' : 'status');
    toast.setAttribute('aria-atomic', 'true');

    const content = document.createElement('div');
    content.className = 'dis-toast__content';
    const title = document.createElement('strong');
    title.textContent = normalizedType === 'success' ? 'ดำเนินการสำเร็จ' : normalizedType === 'error' ? 'ดำเนินการไม่สำเร็จ' : 'แจ้งเตือน';
    const copy = document.createElement('span');
    copy.textContent = normalizedMessage;
    content.append(title, copy);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'dis-toast__close';
    close.textContent = 'ปิด';
    close.setAttribute('aria-label', 'ปิดการแจ้งเตือน');
    close.addEventListener('click', () => disDismissToast(toast));

    toast.append(disToastIcon(normalizedType), content, close);
    root.append(toast);

    if (normalizedType !== 'error') {
        window.setTimeout(() => disDismissToast(toast), 5000);
    }
};

const disFocusValidationField = (field) => {
    if (!field) {
        return;
    }

    window.setTimeout(() => {
        const target = [...document.querySelectorAll('[data-validation-field]')]
            .find((element) => element.dataset.validationField === field)
            ?? [...document.querySelectorAll('[data-validation-field]')]
                .find((element) => field.startsWith(`${element.dataset.validationField}.`));

        if (!target) {
            return;
        }

        const focusTarget = target.dataset.validationTarget
            ? target.querySelector(target.dataset.validationTarget)
            : target;

        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.setTimeout(() => focusTarget?.focus({ preventScroll: true }), 180);
    }, 60);
};

const disLivewireComponentFor = (element) => {
    const wireId = element.closest('[wire\\:id]')?.getAttribute('wire:id');

    return wireId && window.Livewire?.find ? window.Livewire.find(wireId) : null;
};

const disCommitTagInput = (input) => {
    const value = input.value.replace(/,\s*$/, '').trim();

    if (!value) {
        return;
    }

    input.value = value;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    const component = disLivewireComponentFor(input);

    if (component) {
        component.call('addTag', value);
    }
};

const disCloseComboboxes = () => {
    document.querySelectorAll('[data-dis-combobox]').forEach((root) => {
        root.dataset.disComboboxOpen = 'false';
        const trigger = root.querySelector('[data-dis-combobox-trigger]');
        const menu = root.querySelector('[data-dis-combobox-menu]');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        if (menu) menu.hidden = true;
    });
};

let disCasePopoverState = null;

const disCasePopoverRoots = (scope = document) => {
    const roots = [];

    if (scope?.matches?.('[data-dis-case-popover]')) {
        roots.push(scope);
    }

    scope?.querySelectorAll?.('[data-dis-case-popover]').forEach((root) => roots.push(root));

    return roots;
};

const disSetCasePopover = (root, open, returnFocus = false) => {
    const trigger = root?.querySelector('[data-dis-case-popover-trigger]');
    const panel = root?.querySelector('[data-dis-case-popover-panel]');

    if (!root || !trigger || !panel) {
        return;
    }

    root.dataset.disCasePopoverOpen = open ? 'true' : 'false';
    disCasePopoverState = open;
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;

    if (!open) {
        delete root.dataset.disCasePopoverHoverOpen;
        delete root.dataset.disCasePopoverPointer;
    }

    if (!open && returnFocus) {
        root.dataset.disCasePopoverIgnoreFocus = 'true';
        window.setTimeout(() => trigger.focus({ preventScroll: true }), 0);
    }
};

const disCloseCasePopovers = (except = null, returnFocus = false) => {
    disCasePopoverRoots().forEach((root) => {
        if (root !== except) {
            disSetCasePopover(root, false, returnFocus);
        }
    });
};

const disNotificationMenuRoots = (scope = document) => {
    const roots = [];

    if (scope?.matches?.('[data-dis-notification-menu]')) {
        roots.push(scope);
    }

    scope?.querySelectorAll?.('[data-dis-notification-menu]').forEach((root) => roots.push(root));

    return roots;
};

let disNotificationFocusFirstPending = false;
let disNotificationReturnFocusPending = false;

const disNotificationMenuItems = (root) => [...(root?.querySelectorAll?.('[data-dis-notification-menu-item]') ?? [])]
    .filter((item) => !item.hasAttribute('disabled'));

const disFocusNotificationItem = (root, index = 0) => {
    const item = disNotificationMenuItems(root)[index];

    if (item) {
        item.focus({ preventScroll: true });
    }
};

const disPositionNotificationMenu = (root) => {
    if (!root || !window.matchMedia?.('(max-width: 760px)').matches) {
        return;
    }

    const trigger = root.querySelector('[data-dis-notification-menu-trigger]');
    const panel = root.querySelector('[data-dis-notification-menu-panel]');

    if (!trigger || !panel) {
        return;
    }

    const rect = trigger.getBoundingClientRect();
    const panelWidth = Math.min(380, Math.max(0, window.innerWidth - 40));
    const left = Math.max(16, Math.min(rect.left, window.innerWidth - panelWidth - 16));
    const top = Math.max(16, Math.min(rect.bottom + 8, window.innerHeight - 104));

    root.style.setProperty('--dis-notification-menu-left', `${left}px`);
    root.style.setProperty('--dis-notification-menu-top', `${top}px`);
};

const disCloseNotificationMenu = (root, returnFocus = false) => {
    if (!root) {
        return;
    }

    disNotificationReturnFocusPending = returnFocus;
    root.dataset.disNotificationReturnFocus = returnFocus ? 'true' : 'false';
    disLivewireComponentFor(root)?.call('close');
};

document.addEventListener('keydown', (event) => {
    const tagInput = event.target.closest?.('[data-dis-tag-input]');

    if (tagInput && (event.key === ',' || event.key === 'Enter')) {
        event.preventDefault();
        disCommitTagInput(tagInput);
        return;
    }

    const notificationRoot = event.target.closest?.('[data-dis-notification-menu]');
    const notificationTrigger = event.target.closest?.('[data-dis-notification-menu-trigger]');
    const notificationOpen = notificationRoot?.dataset.disNotificationMenuOpen === 'true';

    const casePopoverRoot = event.target.closest?.('[data-dis-case-popover]');
    const casePopoverOpen = casePopoverRoot?.dataset.disCasePopoverOpen === 'true';

    if (casePopoverRoot && event.key === 'Escape' && casePopoverOpen) {
        event.preventDefault();
        event.stopPropagation();
        disSetCasePopover(casePopoverRoot, false, true);
        return;
    }

    if (notificationRoot && event.key === 'Escape' && notificationOpen) {
        event.preventDefault();
        disCloseComboboxes();
        disCloseNotificationMenu(notificationRoot, true);
        return;
    }

    if (notificationRoot && notificationTrigger && event.key === 'ArrowDown') {
        event.preventDefault();

        if (!notificationOpen) {
            disNotificationFocusFirstPending = true;
            notificationRoot.dataset.disNotificationFocusFirst = 'true';
            disLivewireComponentFor(notificationRoot)?.call('toggle');
        } else {
            disFocusNotificationItem(notificationRoot);
        }

        return;
    }

    if (notificationRoot && notificationOpen && ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        const items = disNotificationMenuItems(notificationRoot);
        const currentIndex = Math.max(items.indexOf(document.activeElement), 0);

        if (items.length > 0) {
            event.preventDefault();
            const nextIndex = event.key === 'Home'
                ? 0
                : event.key === 'End'
                    ? items.length - 1
                    : (currentIndex + (event.key === 'ArrowUp' ? -1 : 1) + items.length) % items.length;
            items[nextIndex].focus({ preventScroll: true });
        }

        return;
    }

    if (event.key === 'Escape') {
        disCloseComboboxes();
    }
});

document.addEventListener('click', (event) => {
    const casePopoverTrigger = event.target.closest?.('[data-dis-case-popover-trigger]');

    if (casePopoverTrigger) {
        const root = casePopoverTrigger.closest('[data-dis-case-popover]');

        // Mouse movement can open the popover before the click arrives. Keep
        // that first pointer activation open; a second click still toggles it.
        if (root?.dataset.disCasePopoverHoverOpen === 'true') {
            delete root.dataset.disCasePopoverHoverOpen;
            delete root.dataset.disCasePopoverPointer;
            return;
        }

        const willOpen = root?.dataset.disCasePopoverOpen !== 'true';
        disCloseCasePopovers(root);
        disSetCasePopover(root, willOpen);
        return;
    }

    if (!event.target.closest?.('[data-dis-case-popover]')) {
        disCloseCasePopovers();
    }

    const notificationTrigger = event.target.closest?.('[data-dis-notification-menu-trigger]');

    if (notificationTrigger) {
        const root = notificationTrigger.closest('[data-dis-notification-menu]');
        if (root?.dataset.disNotificationMenuOpen !== 'true') {
            disNotificationFocusFirstPending = true;
            root.dataset.disNotificationFocusFirst = 'true';
        } else {
            disNotificationReturnFocusPending = false;
        }
        return;
    }

    if (event.target.closest?.('[data-dis-notification-menu]')) {
        return;
    }

    document.querySelectorAll('[data-dis-notification-menu][data-dis-notification-menu-open="true"]').forEach((root) => {
        disCloseNotificationMenu(root);
    });

    const trigger = event.target.closest?.('[data-dis-combobox-trigger]');

    if (trigger) {
        const root = trigger.closest('[data-dis-combobox]');
        const menu = root?.querySelector('[data-dis-combobox-menu]');
        const willOpen = Boolean(menu?.hidden);
        disCloseComboboxes();
        if (root && menu) {
            root.dataset.disComboboxOpen = willOpen ? 'true' : 'false';
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            menu.hidden = !willOpen;
        }
        return;
    }

    if (!event.target.closest?.('[data-dis-combobox]')) {
        disCloseComboboxes();
    }
});

// A pointer click focuses the trigger before its click event. Defer to the
// click toggle so pointer activation does not open and immediately close it.
document.addEventListener('mousedown', (event) => {
    const trigger = event.target.closest?.('[data-dis-case-popover-trigger]');

    if (trigger) {
        trigger.closest('[data-dis-case-popover]')?.setAttribute('data-dis-case-popover-pointer', 'true');
    }
}, true);

document.addEventListener('focusin', (event) => {
    const root = event.target.closest?.('[data-dis-case-popover]');

    if (root && event.target.closest('[data-dis-case-popover-trigger]')) {
        if (root.dataset.disCasePopoverPointer === 'true') {
            delete root.dataset.disCasePopoverPointer;
            return;
        }

        if (root.dataset.disCasePopoverIgnoreFocus === 'true') {
            delete root.dataset.disCasePopoverIgnoreFocus;
            return;
        }
        disCloseCasePopovers(root);
        disSetCasePopover(root, true);
    } else if (!root) {
        disCloseCasePopovers();
    }
});

document.addEventListener('mouseenter', (event) => {
    const root = event.target.closest?.('[data-dis-case-popover]');

    if (root) {
        disCloseCasePopovers(root);
        root.dataset.disCasePopoverHoverOpen = 'true';
        disSetCasePopover(root, true);
    }
}, true);

document.addEventListener('livewire:init', () => {
    Livewire.on('dis-toast', (payload) => disShowToast(payload?.detail ?? payload));
    Livewire.on('dis-focus-validation', (payload) => disFocusValidationField((payload?.detail ?? payload)?.field));
    Livewire.hook('morph.updated', ({ el }) => {
        // Livewire may report only the smallest morphed subtree as `el`, so
        // resolve the trigger from the document to preserve it across any
        // component update.
        disCasePopoverRoots().forEach((root) => {
            const isOpen = disCasePopoverState ?? root.dataset.disCasePopoverOpen === 'true';
            disSetCasePopover(root, isOpen);
        });

        if (disCasePopoverState !== null) {
            window.setTimeout(() => {
                disCasePopoverRoots().forEach((root) => disSetCasePopover(root, disCasePopoverState));
            }, 0);
        }

        el.querySelectorAll?.('[data-dis-combobox][data-dis-combobox-open="true"]').forEach((root) => {
            const trigger = root.querySelector('[data-dis-combobox-trigger]');
            const menu = root.querySelector('[data-dis-combobox-menu]');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            if (menu) menu.hidden = false;
        });

        disNotificationMenuRoots(el).forEach((root) => {
            const trigger = root.querySelector('[data-dis-notification-menu-trigger]');
            const isOpen = root.dataset.disNotificationMenuOpen === 'true';

            if (trigger) {
                trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            if (isOpen) {
                disPositionNotificationMenu(root);
            }

            if (isOpen && (root.dataset.disNotificationFocusFirst === 'true' || disNotificationFocusFirstPending)) {
                disNotificationFocusFirstPending = false;
                delete root.dataset.disNotificationFocusFirst;
                window.setTimeout(() => disFocusNotificationItem(root), 0);
            }

            if (!isOpen && (root.dataset.disNotificationReturnFocus === 'true' || disNotificationReturnFocusPending)) {
                disNotificationReturnFocusPending = false;
                delete root.dataset.disNotificationReturnFocus;
                window.setTimeout(() => root.querySelector('[data-dis-notification-menu-trigger]')?.focus({ preventScroll: true }), 0);
            }
        });
    });

    const repositionOpenNotificationMenu = () => {
        document.querySelectorAll('[data-dis-notification-menu][data-dis-notification-menu-open="true"]').forEach((root) => {
            disPositionNotificationMenu(root);
        });
    };

    window.addEventListener('resize', repositionOpenNotificationMenu, { passive: true });
    window.addEventListener('scroll', repositionOpenNotificationMenu, { passive: true });
    document.querySelector('.dis-site-nav')?.addEventListener('scroll', repositionOpenNotificationMenu, { passive: true });

    const sessionToast = document.querySelector('[data-dis-session-toast]');
    if (sessionToast?.dataset.toastMessage) {
        disShowToast({ type: sessionToast.dataset.toastType, message: sessionToast.dataset.toastMessage });
        sessionToast.remove();
    }
});

window.DisKnowledgeGraph = {
    mount(root) {
        const graph = root?.querySelector?.('[data-dis-knowledge-graph]');

        if (!graph || graph.dataset.graphMounted === 'true') {
            return;
        }

        graph.dataset.graphMounted = 'true';
        const svg = graph.querySelector('[data-graph-svg]');
        const viewport = graph.querySelector('[data-graph-viewport]');
        const nodes = [...graph.querySelectorAll('[data-graph-node]')];
        const edges = [...graph.querySelectorAll('[data-graph-edge]')];
        const positions = new Map();
        let scale = 1;
        let panX = 0;
        let panY = 0;
        let activeNode = null;
        let pointerState = null;

        const parsePosition = (node) => {
            const match = node.getAttribute('transform')?.match(/translate\(([-\d.]+)\s+([-\d.]+)\)/);
            return { x: Number(match?.[1] ?? 0), y: Number(match?.[2] ?? 0) };
        };

        const renderViewport = () => {
            viewport?.setAttribute('transform', `translate(${panX} ${panY}) scale(${scale})`);
        };

        const renderEdges = () => {
            edges.forEach((edge) => {
                const source = positions.get(edge.dataset.source);
                const target = positions.get(edge.dataset.target);
                if (!source || !target) return;
                edge.setAttribute('x1', source.x);
                edge.setAttribute('y1', source.y);
                edge.setAttribute('x2', target.x);
                edge.setAttribute('y2', target.y);
            });
        };

        const svgPoint = (event) => {
            const point = svg.createSVGPoint();
            point.x = event.clientX;
            point.y = event.clientY;
            return point.matrixTransform(svg.getScreenCTM().inverse());
        };

        const setHighlight = (node) => {
            activeNode = activeNode === node ? null : node;
            const connected = new Set(activeNode ? [activeNode.dataset.nodeId] : []);

            edges.forEach((edge) => {
                const isConnected = !activeNode || edge.dataset.source === activeNode.dataset.nodeId || edge.dataset.target === activeNode.dataset.nodeId;
                if (activeNode && isConnected) {
                    connected.add(edge.dataset.source);
                    connected.add(edge.dataset.target);
                }
                edge.classList.toggle('is-dimmed', !isConnected);
            });
            nodes.forEach((candidate) => {
                candidate.classList.toggle('is-selected', candidate === activeNode);
                candidate.classList.toggle('is-dimmed', Boolean(activeNode) && !connected.has(candidate.dataset.nodeId));
                if (!candidate.dataset.nodeHref) candidate.setAttribute('aria-pressed', candidate === activeNode ? 'true' : 'false');
            });
        };

        const activateNode = (node) => {
            if (node.dataset.nodeHref) {
                window.location.href = node.dataset.nodeHref;
                return;
            }
            setHighlight(node);
        };

        nodes.forEach((node) => {
            positions.set(node.dataset.nodeId, parsePosition(node));
            node.dataset.graphOriginalTransform = node.getAttribute('transform');
            node.addEventListener('pointerdown', (event) => {
                event.stopPropagation();
                const point = svgPoint(event);
                pointerState = { kind: 'node', node, startX: point.x, startY: point.y, moved: false };
                node.setPointerCapture?.(event.pointerId);
            });
            node.addEventListener('pointerup', (event) => {
                if (pointerState?.node === node && !pointerState.moved) activateNode(node);
                pointerState = null;
                node.releasePointerCapture?.(event.pointerId);
            });
            node.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    activateNode(node);
                }
            });
        });

        svg.addEventListener('pointerdown', (event) => {
            if (event.target.closest('[data-graph-node]')) return;
            const point = svgPoint(event);
            pointerState = { kind: 'pan', startX: point.x, startY: point.y, initialPanX: panX, initialPanY: panY, moved: false };
            svg.setPointerCapture?.(event.pointerId);
        });
        svg.addEventListener('pointermove', (event) => {
            if (!pointerState) return;
            const point = svgPoint(event);
            const dx = point.x - pointerState.startX;
            const dy = point.y - pointerState.startY;
            if (Math.abs(dx) + Math.abs(dy) > 4) pointerState.moved = true;

            if (pointerState.kind === 'pan') {
                panX = pointerState.initialPanX + dx;
                panY = pointerState.initialPanY + dy;
                renderViewport();
                return;
            }

            const position = positions.get(pointerState.node.dataset.nodeId);
            const next = { x: position.x + dx / scale, y: position.y + dy / scale };
            positions.set(pointerState.node.dataset.nodeId, next);
            pointerState.node.setAttribute('transform', `translate(${next.x} ${next.y})`);
            pointerState.startX = point.x;
            pointerState.startY = point.y;
            renderEdges();
        });
        svg.addEventListener('pointerup', (event) => {
            pointerState = null;
            svg.releasePointerCapture?.(event.pointerId);
        });
        svg.addEventListener('wheel', (event) => {
            event.preventDefault();
            scale = Math.min(1.8, Math.max(.65, scale + (event.deltaY < 0 ? .1 : -.1)));
            renderViewport();
        }, { passive: false });

        graph.querySelector('[data-graph-clear]')?.addEventListener('click', () => setHighlight(null));
        graph.querySelector('[data-graph-reset]')?.addEventListener('click', () => {
            nodes.forEach((node) => {
                node.setAttribute('transform', node.dataset.graphOriginalTransform);
                positions.set(node.dataset.nodeId, parsePosition(node));
            });
            scale = 1;
            panX = 0;
            panY = 0;
            renderViewport();
            renderEdges();
            setHighlight(null);
        });

        renderViewport();
        renderEdges();
    },
};
