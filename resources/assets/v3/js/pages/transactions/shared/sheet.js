/*
 * sheet.js
 * Copyright (c) 2026 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

// The transaction form is a sheet: one row per field, one column per split.
// Pinned fields go on top, in the order they were pinned, and are remembered per user.

import Preferences from "../../../api/preferences/index.js";

let keepScroll = null;
const PREFERENCE = "transaction_sheet_pins";
const DEFAULT_PINS = ["description", "amount", "source", "destination", "date", "category", "budget", "tags"];
const GROUPS = ["amount", "accounts", "when", "dates", "meta", "notes", "refs"];
// saves go one after the other, so the last click is what stays saved.
let saving = Promise.resolve();
let changed = false;

const CUSTOM_FIELDS = ["interest_date", "book_date", "process_date", "due_date", "payment_date", "invoice_date", "notes", "attachments", "internal_reference", "external_url", "links", "location"];

/**
 * Moves the rows into place. Moving the nodes (instead of styling their order)
 * keeps the tab order the same as what is on screen.
 */
function arrange(pins) {
    const sheet = document.getElementById("bf-sheet");
    if (null === sheet) {
        return;
    }
    const rows = new Map();
    for (const row of sheet.querySelectorAll(":scope > .bf-srow")) {
        rows.set(row.dataset.row, row);
    }
    const fields = [...rows.values()].filter((row) => row.classList.contains("bf-field"));
    // the order as printed by the server, so unpinned fields go back where they were.
    for (const [position, row] of fields.entries()) {
        row.dataset.position ??= String(position);
    }
    fields.sort((a, b) => Number(a.dataset.position) - Number(b.dataset.position));

    const order = [rows.get("head"), rows.get("group-pinned")];
    for (const field of pins) {
        if (rows.has(field)) {
            order.push(rows.get(field));
        }
    }
    for (const group of GROUPS) {
        order.push(rows.get("group-" + group));
        order.push(...fields.filter((row) => row.dataset.inGroup === group && !pins.includes(row.dataset.row)));
    }

    const focused = document.activeElement;
    let place = sheet.firstElementChild;
    for (const row of order.filter(Boolean)) {
        if (row === place) {
            place = place.nextElementSibling;
            continue;
        }
        sheet.insertBefore(row, place);
    }
    if (null !== focused && sheet.contains(focused) && focused !== document.activeElement) {
        focused.focus();
    }
}

export const sheet = {
    pins: [...DEFAULT_PINS],
    activeSplit: 0,
    pointerHeld: false,

    loadPins() {
        arrange(this.pins);
        new Preferences()
            .getByName(PREFERENCE)
            .then((response) => {
                const saved = response.data.data.attributes.data;
                if (Array.isArray(saved) && !changed) {
                    this.pins = saved;
                    arrange(this.pins);
                }
            })
            .catch(() => {
                // nothing saved yet: keep the starting set.
            });
    },

    setPins(pins) {
        changed = true;
        this.pins = pins;
        arrange(pins);
        const value = [...pins];
        saving = saving.then(() => new Preferences().postByName(PREFERENCE, value)).catch((error) => console.error("Could not save pinned fields", error));
    },

    isPinned(field) {
        return this.pins.includes(field);
    },

    togglePin(event) {
        const button = event.currentTarget;
        const field = button.dataset.field;
        this.setPins(this.isPinned(field) ? this.pins.filter((pin) => pin !== field) : [...this.pins, field]);
        button.focus();
    },

    resetPins() {
        this.setPins([...DEFAULT_PINS]);
    },

    // fields that have one value for the whole transaction.
    isShared(field) {
        const type = this.groupProperties.transactionType;
        if ("date" === field || "time" === field) {
            return true;
        }
        if ("source" === field) {
            return "withdrawal" === type || "transfer" === type;
        }
        if ("destination" === field) {
            return "deposit" === type || "transfer" === type;
        }
        return false;
    },

    fieldShown(field) {
        const type = this.groupProperties.transactionType;
        if ("reconciled" === field) {
            return this.entries.some((entry) => true === entry.ogReconciled);
        }
        if ("foreign" === field) {
            return true === this.formBehaviour.foreignCurrencyEnabled;
        }
        if ("budget" === field || "subscription" === field) {
            return "deposit" !== type && "transfer" !== type;
        }
        if ("piggy_bank" === field) {
            return "edit" !== this.formBehaviour.formType;
        }
        if (CUSTOM_FIELDS.includes(field)) {
            return true === this.formBehaviour.customFields[field];
        }
        return true;
    },

    // a group heading goes when all of its fields are hidden or pinned.
    groupShown(group) {
        const rows = document.querySelectorAll('#bf-sheet > .bf-field[data-in-group="' + group + '"]');
        let shown = false;
        for (const row of rows) {
            const pinned = this.isPinned(row.dataset.row);
            const visible = this.fieldShown(row.dataset.row);
            shown = shown || (visible && !pinned);
        }
        return shown;
    },

    cellShown(field, index) {
        return 0 === index || !this.isShared(field);
    },

    cellClass(field, index) {
        if (this.isShared(field)) {
            return "bf-shared";
        }
        return index === this.activeSplit ? "" : "bf-off";
    },

    sheetStyle() {
        return "--bf-splits: " + Math.max(this.entries.length, 1);
    },

    sheetClass() {
        return this.entries.length > 1 ? "bf-many" : "";
    },

    splitHasErrors(index) {
        const errors = this.entries[index]?.errors ?? {};
        return Object.values(errors).some((list) => list.length > 0);
    },

    splitTabClass(index) {
        return (index === this.activeSplit ? "active " : "") + (this.splitHasErrors(index) ? "bf-has-errors" : "");
    },

    showSplit(event) {
        this.activateSplit(parseInt(event.currentTarget.dataset.index));
    },

    activateSplit(index) {
        this.activeSplit = index;
        // a map that was hidden has to measure itself again.
        this.$nextTick(() => {
            if (Object.hasOwn(this.maps, index)) {
                this.maps[index].invalidateSize();
            }
        });
    },

    dropSplit(event) {
        this.removeSplit(parseInt(event.currentTarget.dataset.index));
        this.activateSplit(0);
    },

    holdPointer(event) {
        this.pointerHeld = true;
        // a shared date or time starts under the labels once the sheet is scrolled
        // sideways, and a browser scrolls back to it when clicked. Stay put.
        if (event.target.matches("input[type=date], input[type=time]")) {
            const scroller = event.currentTarget;
            const left = scroller.scrollLeft;
            keepScroll = () => (scroller.scrollLeft = left);
            scroller.addEventListener("scroll", keepScroll, { once: true });
        }
    },

    releasePointer(event) {
        this.pointerHeld = false;
        if (null !== keepScroll) {
            const listener = keepScroll;
            const scroller = event.currentTarget.document.querySelector(".bf-sheet-scroll");
            keepScroll = null;
            // the jump is reported a frame later, after a tap or a very quick click.
            requestAnimationFrame(() => requestAnimationFrame(() => scroller?.removeEventListener("scroll", listener)));
        }
    },

    // A focused field must not stay under the label column, which floats over the
    // sheet. Browsers leave a partly covered field where it is, so move it here.
    revealField(event) {
        const field = event.target;
        const scroller = event.currentTarget;
        // not for the mouse: moving the sheet under the pointer would lose the click.
        if (this.pointerHeld || null === field.closest(".bf-scell")) {
            return;
        }
        // after the browser's own scrolling to the focused field.
        setTimeout(() => {
            const labels = field.closest(".bf-srow").querySelector(".bf-rl").getBoundingClientRect();
            const box = field.getBoundingClientRect();
            // on the narrowest phones the label sits above the field, not beside it.
            if (box.top < labels.bottom && box.left < labels.right) {
                scroller.scrollLeft -= labels.right - box.left + 4;
            }
        }, 0);
    },

    // the date and the time are two rows, but one value.
    datePart(index) {
        return String(this.entries[index]?.date ?? "").split(/[ T]/)[0];
    },

    timePart(index) {
        return (String(this.entries[index]?.date ?? "").split(/[ T]/)[1] ?? "").slice(0, 5);
    },

    // While a field is being typed it can be empty: keep the value until it is
    // whole again, and put it back on screen if the field is left empty.
    setDatePart(event) {
        const index = parseInt(event.target.dataset.index);
        if ("" !== event.target.value) {
            this.entries[index].date = event.target.value + " " + (this.timePart(index) || "00:00");
        }
    },

    setTimePart(event) {
        const index = parseInt(event.target.dataset.index);
        if ("" !== event.target.value) {
            this.entries[index].date = this.datePart(index) + " " + event.target.value;
        }
    },

    restoreDatePart(event) {
        if ("" === event.target.value) {
            event.target.value = this.datePart(parseInt(event.target.dataset.index));
        }
    },

    restoreTimePart(event) {
        if ("" === event.target.value) {
            event.target.value = this.timePart(parseInt(event.target.dataset.index));
        }
    },

    // on a phone only one split is on screen: show the first one with a problem.
    showFirstError() {
        const index = this.entries.findIndex((entry, position) => this.splitHasErrors(position));
        if (index >= 0 && !this.splitHasErrors(this.activeSplit)) {
            this.activateSplit(index);
        }
    },
};
