import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Notification from '@typo3/backend/notification.js';
import { computeCurve, formatLabel, matchesCardFilter } from '@webconsulting/t3ops/site-health-model.js';

const POLL_INTERVAL_MS = 5000;
// The worker runs once a minute.
const REFRESH_DEADLINE_MS = 90000;
const SVG_NS = 'http://www.w3.org/2000/svg';

class SiteHealthModule {
    constructor(root) {
        this.root = root;
        this.config = this.parseConfig();
        this.cards = this.config.cards || {};
        this.labels = this.config.labels || {};

        this.state = {
            query: '',
            filterState: 'all',
            selectedId: null,
            fineUserOpen: false,
            pollTimer: 0,
            refreshTimer: 0,
            linkRaf: 0,
        };

        this.els = {
            live: root.querySelector('[data-sh-live]'),
            queuedBar: root.querySelector('[data-sh-queued]'),
            filterWrap: root.querySelector('[data-sh-filter-wrap]'),
            filterInput: root.querySelector('[data-sh-filter-input]'),
            filterCount: root.querySelector('[data-sh-filter-count]'),
            filterClear: root.querySelector('[data-sh-filter-clear]'),
            stateSelect: root.querySelector('[data-sh-state-select]'),
            toolbarHint: root.querySelector('[data-sh-toolbar-hint]'),
            board: root.querySelector('[data-sh-board]'),
            linksLayer: root.querySelector('[data-sh-links-layer]'),
            selectionBar: root.querySelector('[data-sh-selection]'),
            selectionTitle: root.querySelector('[data-sh-selection-title]'),
            selectionRel: root.querySelector('[data-sh-selection-rel]'),
            selectionActionSlot: root.querySelector('[data-sh-selection-action-slot]'),
            selectionClear: root.querySelector('[data-sh-selection-clear]'),
            emptyNotice: root.querySelector('[data-sh-empty]'),
            emptyText: root.querySelector('[data-sh-empty-text]'),
            emptyReset: root.querySelector('[data-sh-empty-reset]'),
            calmBanner: root.querySelector('[data-sh-calm-banner]'),
            attentionSection: root.querySelector('[data-sh-attention-section]'),
            attentionCount: root.querySelector('[data-sh-attention-count]'),
            peekSection: root.querySelector('[data-sh-peek]'),
            peekCount: root.querySelector('[data-sh-peek-count]'),
            peekCards: root.querySelector('[data-sh-peek-cards]'),
            peekShowAll: root.querySelector('[data-sh-peek-show-all]'),
            fineDetails: root.querySelector('[data-sh-fine-details]'),
            checkNowButtons: Array.from(document.querySelectorAll('[data-t3ops-check-now]')),
        };

        this.init();
    }

    parseConfig() {
        try {
            return JSON.parse(this.root.dataset.siteHealthConfig || '{}');
        } catch {
            return {};
        }
    }

    init() {
        this.root.classList.add('mon-interactive');

        // Make server-rendered cards keyboard-selectable once JS is active.
        this.getOriginalCardElements().forEach((el) => {
            el.setAttribute('tabindex', '0');
        });

        this.bindEvents();
        this.applyState();
    }

    getOriginalCardElements() {
        if (!this.els.board) {
            return [];
        }
        return Array.from(this.els.board.querySelectorAll('[data-sh-card]:not([data-sh-peek-clone])'));
    }

    announce(message) {
        if (!this.els.live || !message) {
            return;
        }
        this.els.live.textContent = '';
        window.setTimeout(() => {
            this.els.live.textContent = message;
        }, 40);
    }

    bindEvents() {
        this.els.checkNowButtons.forEach((button) => button.addEventListener('click', () => this.queueCheckNow()));

        // Filter input
        if (this.els.filterInput) {
            this.els.filterInput.addEventListener('input', () => {
                this.state.query = this.els.filterInput.value;
                this.applyState();
                const visible = this.countVisibleCards();
                const total = Object.keys(this.cards).length;
                this.announce(formatLabel(this.labels.announceFilter, { shown: visible, total }));
            });

            this.els.filterInput.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && this.state.query !== '') {
                    event.preventDefault();
                    this.state.query = '';
                    this.els.filterInput.value = '';
                    this.applyState();
                }
            });
        }

        if (this.els.filterClear) {
            this.els.filterClear.addEventListener('click', () => {
                this.state.query = '';
                if (this.els.filterInput) {
                    this.els.filterInput.value = '';
                    this.els.filterInput.focus();
                }
                this.applyState();
            });
        }

        if (this.els.stateSelect) {
            this.els.stateSelect.addEventListener('change', () => {
                this.state.filterState = this.els.stateSelect.value;
                this.state.selectedId = null;
                this.applyState();
            });
        }

        if (this.els.emptyReset) {
            this.els.emptyReset.addEventListener('click', () => {
                this.state.query = '';
                this.state.filterState = 'all';
                if (this.els.filterInput) {
                    this.els.filterInput.value = '';
                    this.els.filterInput.focus();
                }
                if (this.els.stateSelect) {
                    this.els.stateSelect.value = 'all';
                }
                this.applyState();
            });
        }

        if (this.els.selectionClear) {
            this.els.selectionClear.addEventListener('click', () => {
                const previous = this.state.selectedId;
                this.clearSelection(previous);
            });
        }

        if (this.els.selectionBar) {
            this.els.selectionBar.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }
                const jumpBtn = event.target.closest('[data-sh-jump-card]');
                if (!jumpBtn) {
                    return;
                }
                const targetId = jumpBtn.dataset.shJumpCard;
                const targetEl = this.findVisibleCardElement(targetId);
                if (targetEl) {
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    targetEl.focus();
                }
            });
        }

        if (this.els.peekShowAll && this.els.fineDetails) {
            this.els.peekShowAll.addEventListener('click', () => {
                this.state.fineUserOpen = true;
                this.els.fineDetails.open = true;
                this.applyState();
            });
        }

        if (this.els.fineDetails) {
            this.els.fineDetails.addEventListener('toggle', () => {
                if (!this.isAutoOpenFine()) {
                    this.state.fineUserOpen = this.els.fineDetails.open;
                }
                this.updatePeekSection();
                this.scheduleLines();
            });
        }

        if (this.els.board) {
            this.els.board.querySelectorAll('details[data-sh-zone]').forEach((detailsEl) => {
                detailsEl.addEventListener('toggle', () => this.scheduleLines());
            });

            this.els.board.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }
                if (event.target.closest('[data-sh-card-action]')) {
                    return;
                }

                const relChip = event.target.closest('[data-sh-rel-select]');
                if (relChip) {
                    event.preventDefault();
                    event.stopPropagation();
                    this.toggleSelect(relChip.dataset.shRelSelect);
                    return;
                }

                const cardEl = event.target.closest('[data-sh-card]');
                if (cardEl) {
                    this.toggleSelect(cardEl.dataset.shCard);
                    return;
                }

                if (
                    this.state.selectedId
                    && !event.target.closest('.mon-selection, summary, button, a, input, select')
                ) {
                    this.clearSelection(null);
                }
            });

            this.els.board.addEventListener('keydown', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }
                const cardEl = event.target.closest('[data-sh-card]');
                if (cardEl && event.target === cardEl && (event.key === 'Enter' || event.key === ' ')) {
                    event.preventDefault();
                    this.toggleSelect(cardEl.dataset.shCard, { focus: true });
                }
            });

            if (typeof ResizeObserver === 'function') {
                new ResizeObserver(() => this.scheduleLines()).observe(this.els.board);
            }
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && this.state.selectedId) {
                const previous = this.state.selectedId;
                this.clearSelection(previous);
            }
        });

        window.addEventListener('resize', () => this.scheduleLines());
    }

    async queueCheckNow() {
        if (!this.config.queueUrl) {
            return;
        }
        this.setCheckNowBusy(true);

        try {
            const response = await new AjaxRequest(this.config.queueUrl).post({});
            const data = await response.resolve();
            if (!data || !data.ok) {
                throw new Error('Queue failed');
            }

            this.els.queuedBar.hidden = false;
            Notification.info(this.labels.queuedTitle, this.labels.queuedMessage);
            this.startPolling(data.runId);
        } catch {
            this.setCheckNowBusy(false);
            Notification.error(this.labels.checkNow, this.labels.queuedError);
        }
    }

    setCheckNowBusy(busy) {
        this.els.checkNowButtons.forEach((button) => {
            button.disabled = busy;
            const textNodes = Array.from(button.childNodes).filter((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '');
            const label = busy ? (this.labels.checking || 'Queueing…') : (this.labels.checkNow || 'Check now');
            if (textNodes.length > 0) {
                textNodes[textNodes.length - 1].textContent = ` ${label}`;
            }
        });
    }

    startPolling(runId) {
        window.clearInterval(this.state.pollTimer);
        window.clearTimeout(this.state.refreshTimer);

        this.state.refreshTimer = window.setTimeout(() => window.location.reload(), REFRESH_DEADLINE_MS);
        this.state.pollTimer = window.setInterval(async () => {
            try {
                const response = await new AjaxRequest(this.config.runStatusUrl).withQueryArguments({ id: runId }).get();
                if ((await response.resolve()).finished) {
                    window.location.reload();
                }
            } catch {
                // Keep waiting until the deadline refresh fires.
            }
        }, POLL_INTERVAL_MS);
    }

    isAutoOpenFine() {
        return this.state.filterState === 'fine' || this.state.query.trim() !== '';
    }

    countVisibleCards() {
        return this.getOriginalCardElements().filter((el) => !el.hidden).length;
    }

    toggleSelect(cardId, { focus = false } = {}) {
        const card = this.cards[cardId];
        if (!card) {
            return;
        }

        if (this.state.selectedId === cardId) {
            this.clearSelection(focus ? cardId : null);
            return;
        }

        this.state.selectedId = cardId;
        const relatedTitles = (card.related || [])
            .map((id) => this.cards[id]?.title)
            .filter(Boolean);

        const announcement = relatedTitles.length > 0
            ? formatLabel(this.labels.announceSelectedConnected, { title: card.title, names: relatedTitles.join(', ') })
            : formatLabel(this.labels.announceSelected, { title: card.title });

        this.announce(announcement);
        this.applyState();

        if (focus) {
            const targetEl = this.findVisibleCardElement(cardId);
            if (targetEl) {
                targetEl.focus({ preventScroll: true });
            }
        }
    }

    clearSelection(refocusCardId) {
        this.state.selectedId = null;
        this.announce(this.labels.announceCleared);
        this.applyState();

        if (refocusCardId) {
            const targetEl = this.findVisibleCardElement(refocusCardId);
            if (targetEl) {
                targetEl.focus({ preventScroll: true });
            }
        }
    }

    applyState() {
        if (!this.els.board) {
            return;
        }

        const total = Object.keys(this.cards).length;
        const queryActive = this.state.query.trim() !== '';
        const filterActive = queryActive || this.state.filterState !== 'all';

        let visibleTotal = 0;
        let visibleAttention = 0;
        let visibleFine = 0;
        const visibleChecks = new Set();

        this.getOriginalCardElements().forEach((el) => {
            const id = el.dataset.shCard;
            const card = this.cards[id];
            const visible = card ? matchesCardFilter(card, this.state.query, this.state.filterState) : false;
            el.hidden = !visible;
            if (visible) {
                visibleTotal += 1;
                visibleChecks.add(card.checkId);
                if (card.isProblem) {
                    visibleAttention += 1;
                } else {
                    visibleFine += 1;
                }
            }
        });

        // Show or hide overflow "and N more" cards alongside their parent check.
        this.els.board.querySelectorAll('[data-sh-more-for]').forEach((moreEl) => {
            const checkId = moreEl.dataset.shMoreFor;
            const moreState = moreEl.dataset.shState;
            const stateAllowed = this.state.filterState === 'all'
                || this.state.filterState === 'attention'
                || (this.state.filterState === 'unknown' && moreState === 'unknown');
            moreEl.hidden = queryActive || !stateAllowed || !visibleChecks.has(checkId);
        });

        // Update zone visibility and counts.
        this.els.board.querySelectorAll('details[data-sh-zone]').forEach((zoneEl) => {
            const realVisible = zoneEl.querySelectorAll('[data-sh-card]:not([hidden])').length;
            zoneEl.hidden = realVisible === 0;
            const countBadge = zoneEl.querySelector('[data-sh-zone-count]');
            if (countBadge) {
                countBadge.textContent = String(realVisible);
            }
        });

        if (this.els.attentionSection) {
            this.els.attentionSection.hidden = visibleAttention === 0;
        }
        if (this.els.attentionCount) {
            this.els.attentionCount.textContent = String(visibleAttention);
        }

        if (this.els.fineDetails) {
            this.els.fineDetails.hidden = visibleFine === 0;
            if (visibleFine > 0) {
                this.els.fineDetails.open = this.isAutoOpenFine() ? true : this.state.fineUserOpen;
            }
        }

        if (this.els.calmBanner) {
            this.els.calmBanner.hidden = filterActive;
        }

        if (this.els.filterWrap) {
            this.els.filterWrap.classList.toggle('mon-filter--active', queryActive);
        }
        if (this.els.filterClear) {
            this.els.filterClear.hidden = !queryActive;
        }
        if (this.els.filterCount) {
            this.els.filterCount.textContent = filterActive
                ? formatLabel(this.labels.filterMatch, { shown: visibleTotal, total })
                : '';
        }

        if (this.els.emptyNotice) {
            const isEmpty = visibleTotal === 0;
            this.els.emptyNotice.hidden = !isEmpty;
            if (isEmpty && this.els.emptyText) {
                this.els.emptyText.textContent = queryActive
                    ? formatLabel(this.labels.emptyFilterQuery, { query: this.state.query.trim() })
                    : (this.labels.emptyFilterState || '');
            }
        }

        // Clear selection if selected card was filtered out.
        if (this.state.selectedId) {
            const selectedOrig = this.els.board.querySelector(
                `[data-sh-card="${CSS.escape(this.state.selectedId)}"]:not([data-sh-peek-clone])`
            );
            if (!selectedOrig || selectedOrig.hidden) {
                this.state.selectedId = null;
            }
        }

        if (this.els.toolbarHint) {
            this.els.toolbarHint.hidden = Boolean(this.state.selectedId);
        }

        this.updatePeekSection();
        this.updateSelectionVisuals();
        this.renderSelectionBar();
        this.scheduleLines();
    }

    updatePeekSection() {
        if (!this.els.peekSection || !this.els.peekCards) {
            return;
        }

        const fineIsClosed = this.els.fineDetails && !this.els.fineDetails.hidden && !this.els.fineDetails.open;
        const selected = this.state.selectedId ? this.cards[this.state.selectedId] : null;

        if (!selected || !fineIsClosed) {
            this.els.peekSection.hidden = true;
            this.els.peekCards.innerHTML = '';
            return;
        }

        const peekIds = (selected.related || []).filter((relId) => {
            const relCard = this.cards[relId];
            if (!relCard || relCard.isProblem) {
                return false;
            }
            const orig = this.els.board.querySelector(
                `[data-sh-card="${CSS.escape(relId)}"]:not([data-sh-peek-clone])`
            );
            return Boolean(orig && !orig.hidden);
        });

        if (peekIds.length === 0) {
            this.els.peekSection.hidden = true;
            this.els.peekCards.innerHTML = '';
            return;
        }

        this.els.peekCards.innerHTML = '';
        peekIds.forEach((relId) => {
            const orig = this.els.board.querySelector(
                `[data-sh-card="${CSS.escape(relId)}"]:not([data-sh-peek-clone])`
            );
            if (!orig) {
                return;
            }
            const clone = orig.cloneNode(true);
            clone.removeAttribute('id');
            clone.dataset.shPeekClone = '1';
            const titleEl = clone.querySelector('.mon-card__title');
            if (titleEl) {
                titleEl.removeAttribute('id');
                clone.removeAttribute('aria-labelledby');
            }
            const top = clone.querySelector('.mon-card__top');
            const areaLabel = orig.dataset.shAreaLabel;
            if (top && areaLabel) {
                const tag = document.createElement('span');
                tag.className = 'mon-card__group-tag';
                tag.textContent = areaLabel;
                top.insertBefore(tag, top.children[1] || null);
            }
            this.els.peekCards.appendChild(clone);
        });

        if (this.els.peekCount) {
            this.els.peekCount.textContent = String(peekIds.length);
        }
        this.els.peekSection.hidden = false;
    }

    updateSelectionVisuals() {
        const selected = this.state.selectedId ? this.cards[this.state.selectedId] : null;
        const relatedSet = new Set(selected ? (selected.related || []) : []);

        this.els.board.querySelectorAll('[data-sh-card]').forEach((el) => {
            const id = el.dataset.shCard;
            const isSelected = Boolean(selected && id === selected.id);
            const isRelated = relatedSet.has(id);
            const isDimmed = Boolean(selected) && !isSelected && !isRelated;

            el.dataset.selected = isSelected ? 'true' : 'false';
            if (isSelected) {
                el.setAttribute('aria-current', 'true');
            } else {
                el.removeAttribute('aria-current');
            }
            el.classList.toggle('mon-card--related', isRelated);
            el.classList.toggle('mon-card--dimmed', isDimmed);

            const chip = el.querySelector('[data-sh-rel-select]');
            if (chip) {
                chip.setAttribute('aria-pressed', String(isSelected));
            }
        });

        this.els.board.querySelectorAll('[data-sh-more-for]').forEach((moreEl) => {
            moreEl.classList.toggle('mon-card--dimmed', Boolean(selected));
        });
    }

    renderSelectionBar() {
        if (!this.els.selectionBar) {
            return;
        }
        const selected = this.state.selectedId ? this.cards[this.state.selectedId] : null;
        if (!selected) {
            this.els.selectionBar.hidden = true;
            return;
        }

        this.els.selectionBar.hidden = false;
        if (this.els.selectionTitle) {
            this.els.selectionTitle.textContent = selected.title;
        }

        if (this.els.selectionRel) {
            this.els.selectionRel.innerHTML = '';
            const relatedCards = (selected.related || [])
                .map((id) => this.cards[id])
                .filter(Boolean);

            if (relatedCards.length > 0) {
                const prefix = document.createElement('span');
                prefix.textContent = this.labels.selectionConnectedTo || 'Connected to:';
                this.els.selectionRel.appendChild(prefix);

                relatedCards.forEach((rel) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'mon-selection__jump';
                    btn.dataset.shJumpCard = rel.id;
                    btn.textContent = rel.title;
                    this.els.selectionRel.appendChild(btn);
                });
            } else {
                const none = document.createElement('span');
                none.textContent = this.labels.selectionNone || 'No connected checks';
                this.els.selectionRel.appendChild(none);
            }
        }

        if (this.els.selectionActionSlot) {
            this.els.selectionActionSlot.innerHTML = '';
            if (selected.action && selected.action.url) {
                const link = document.createElement('a');
                link.className = 'mon-btn mon-btn--primary';
                link.href = selected.action.url;
                link.textContent = selected.action.label;
                if (selected.action.external) {
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                }
                this.els.selectionActionSlot.appendChild(link);
            } else if (selected.action && selected.action.label) {
                const note = document.createElement('span');
                note.className = 'mon-card__step-text';
                note.textContent = selected.action.label;
                this.els.selectionActionSlot.appendChild(note);
            }
        }
    }

    findVisibleCardElement(cardId) {
        if (!this.els.board || !cardId) {
            return null;
        }
        const escaped = CSS.escape(cardId);
        // Prefer an actually rendered visible card (peek clone when fine details is closed).
        const candidates = Array.from(this.els.board.querySelectorAll(`[data-sh-card="${escaped}"]`));
        return candidates.find((el) => el.offsetParent !== null && !el.hidden) || null;
    }

    drawRelationLines() {
        if (!this.els.linksLayer || !this.els.board) {
            return;
        }
        this.els.linksLayer.innerHTML = '';

        const selected = this.state.selectedId ? this.cards[this.state.selectedId] : null;
        if (!selected || !Array.isArray(selected.related) || selected.related.length === 0) {
            return;
        }

        const boardRect = this.els.board.getBoundingClientRect();
        if (boardRect.width === 0) {
            return;
        }

        const sourceEl = this.findVisibleCardElement(selected.id);
        if (!sourceEl) {
            return;
        }

        const relRect = (el) => {
            const rect = el.getBoundingClientRect();
            return {
                x: rect.left - boardRect.left,
                y: rect.top - boardRect.top,
                w: rect.width,
                h: rect.height,
            };
        };

        const fromRect = relRect(sourceEl);

        selected.related.forEach((targetId) => {
            const targetEl = this.findVisibleCardElement(targetId);
            if (!targetEl || targetEl === sourceEl) {
                return;
            }

            const toRect = relRect(targetEl);
            const { d, from } = computeCurve(fromRect, toRect, boardRect.width);

            const halo = document.createElementNS(SVG_NS, 'path');
            halo.setAttribute('class', 'mon-link-halo');
            halo.setAttribute('d', d);

            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('class', 'mon-link-path');
            path.setAttribute('d', d);
            path.setAttribute('marker-end', 'url(#t3ops-arrow)');

            const dot = document.createElementNS(SVG_NS, 'circle');
            dot.setAttribute('class', 'mon-link-dot');
            dot.setAttribute('cx', from.x.toFixed(1));
            dot.setAttribute('cy', from.y.toFixed(1));
            dot.setAttribute('r', '3.5');

            this.els.linksLayer.append(halo, path, dot);
        });
    }

    scheduleLines() {
        window.cancelAnimationFrame(this.state.linkRaf);
        this.state.linkRaf = window.requestAnimationFrame(() => this.drawRelationLines());
    }
}

document.querySelectorAll('[data-site-health]').forEach((root) => {
    new SiteHealthModule(root);
});
