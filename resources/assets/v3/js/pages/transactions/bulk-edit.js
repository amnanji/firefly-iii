/*
 * bulk-edit.js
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

import "../../boot/bootstrap.js";
import sidebar from "../../pages/shared/sidebar.js";
import dates from "../shared/dates.js";
import Tags from "bootstrap5-tags";
import i18next from "i18next";
import { addAutocomplete } from "./shared/add-autocomplete.js";
import Alpine from "@alpinejs/csp";

window.enableDates = false;

// What each field will do, read from the form.
function choices(form) {
    const mode = (name) => form.querySelector(`input[name="${name}"]:checked`).value;
    const budget = form.querySelector('select[name="budget_choice"]');
    const tags = form.querySelector("select.ac-tags");
    return {
        category: mode("category_mode"),
        categoryName: form.querySelector('input[name="category"]').value.trim(),
        budget: mode("budget_mode"),
        budgetId: budget.value,
        budgetName: budget.selectedOptions[0]?.textContent.trim() ?? "",
        tags: mode("tags_action"),
        tagNames: [...tags.selectedOptions].map((option) => option.value).filter((value) => "" !== value),
    };
}

// The old value struck through next to the new one, when they differ.
function preview(cell, before, after) {
    const none = "\u2014";
    cell.replaceChildren();
    if (null === after || before === after) {
        cell.textContent = before || none;
        return;
    }
    const old = document.createElement("del");
    old.textContent = before || none;
    const next = document.createElement("ins");
    next.textContent = after || none;
    cell.append(old, " ", next);
}

function refresh(form) {
    const choice = choices(form);
    for (const box of form.querySelectorAll(".bf-be-value")) {
        const show = box.dataset.when ? choice[box.dataset.for] === box.dataset.when : "no_nothing" !== choice.tags;
        box.classList.toggle("d-none", !show);
    }

    // a choice without a value yet does nothing: "set to" never silently clears.
    const setCategory = "set" === choice.category && "" !== choice.categoryName;
    const changeCategory = setCategory || "clear" === choice.category;
    const setBudget = "set" === choice.budget && "0" !== choice.budgetId;
    const changeBudget = setBudget || "clear" === choice.budget;
    const addTags = "do_append" === choice.tags && choice.tagNames.length > 0;
    const changeTags = addTags || "do_replace" === choice.tags;

    form.querySelector('input[name="ignore_category"]').value = changeCategory ? "0" : "1";
    form.querySelector('input[name="ignore_budget"]').value = changeBudget ? "0" : "1";
    form.querySelector('input[name="budget_id"]').value = setBudget ? choice.budgetId : "0";

    for (const row of form.querySelectorAll(".bf-be-list tbody tr")) {
        const tags = JSON.parse(row.dataset.tags);
        let newTags = null;
        if (addTags) {
            newTags = [...tags, ...choice.tagNames.filter((name) => !tags.includes(name))];
        }
        if ("do_replace" === choice.tags) {
            newTags = choice.tagNames;
        }
        const category = setCategory ? choice.categoryName : "";
        preview(row.querySelector(".bf-be-category"), row.dataset.category, changeCategory ? category : null);
        // only withdrawals have a budget.
        const budget = setBudget ? choice.budgetName : "";
        preview(row.querySelector(".bf-be-budget"), row.dataset.budget, changeBudget && "1" === row.dataset.withdrawal ? budget : null);
        preview(row.querySelector(".bf-be-tags"), tags.join(", "), null === newTags ? null : newTags.join(", "));
    }

    const summary = form.querySelector(".bf-be-summary");
    const text = summary.dataset;
    const quoted = (value) => `\u201c${value}\u201d`;
    const list = choice.tagNames.map(quoted).join(", ");
    const parts = [];
    if (changeCategory) {
        parts.push(setCategory ? text.setCategory.replace(":value", () => quoted(choice.categoryName)) : text.clearCategory);
    }
    if (changeBudget) {
        parts.push(setBudget ? text.setBudget.replace(":value", () => quoted(choice.budgetName)) : text.clearBudget);
    }
    if (addTags) {
        parts.push(text.addTags.replace(":value", () => list));
    }
    if ("do_replace" === choice.tags) {
        parts.push("" === list ? text.removeTags : text.replaceTags.replace(":value", () => list));
    }
    summary.textContent = 0 === parts.length ? text.nothing : text.summary.replace(":changes", () => parts.join(", "));

    const button = form.querySelector('button[type="submit"]');
    button.disabled = 0 === parts.length;
    button.textContent = 0 === parts.length ? button.dataset.none : button.dataset.update;
}

// Warn when a row is one part of a split whose other parts are not selected. The
// page only knows the selected parts, so ask for each group, one at a time.
async function markSplits(form) {
    const warnings = [...form.querySelectorAll(".bf-be-split")];
    const groups = new Map();
    for (const warning of warnings) {
        const list = groups.get(warning.dataset.group) ?? [];
        groups.set(warning.dataset.group, [...list, warning]);
    }
    for (const [group, selected] of groups) {
        try {
            const token = document.head.querySelector('meta[name="csrf-token"]').content;
            const response = await fetch(`api/v1/transactions/${group}`, {
                headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
            });
            const size = (await response.json()).data.attributes.transactions.length;
            for (const warning of selected) {
                warning.classList.toggle("d-none", size <= selected.length);
            }
        } catch (error) {
            console.error("Could not check for a split", error);
        }
    }
}

let edit = function () {
    return {
        init() {
            const form = this.$el;
            markSplits(form);
            // the autocomplete and tag widgets do not all send change events.
            const later = () => setTimeout(() => refresh(form), 0);
            for (const type of ["input", "change", "click", "keyup", "focusout"]) {
                document.addEventListener(type, later);
            }
            // a restored page keeps the choices, so show them again.
            window.addEventListener("pageshow", later);
            addAutocomplete({
                selector: "input.ac-category",
                serverUrl: "/api/v1/autocomplete/categories",
                valueField: "name",
                labelField: "name",
            });

            Tags.init("select.ac-tags", {
                fixed: true,
                allowClear: true,
                server: "/api/v1/autocomplete/tags",
                liveServer: true,
                clearEnd: true,
                labelField: "tag",
                valueField: "tag",
                queryParam: "query",
                allowNew: true,
                notFoundMessage: i18next.t("firefly.nothing_found"),
                noCache: true,
                fetchOptions: {
                    headers: {
                        "X-CSRF-TOKEN": document.head.querySelector('meta[name="csrf-token"]').content,
                    },
                },
            });
        },
    };
};

const comps = {
    edit,
    sidebar,
    dates,
};

function loadPage(comps) {
    // console.log('loadPage');
    Object.keys(comps).forEach((comp) => {
        let data = comps[comp]();
        Alpine.data(comp, () => data);
        // console.log(comp);
    });
    Alpine.start();
}

// wait for load until bootstrapped event is received.
document.addEventListener("firefly-iii-bootstrapped", () => {
    // console.log('Loaded through event listener.');
    loadPage(comps);
});
// or is bootstrapped before event is triggered.
if (window.bootstrapped) {
    // console.log('Loaded through window variable.');
    loadPage(comps);
}
