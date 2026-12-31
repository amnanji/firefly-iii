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
        tags: mode("tags_mode"),
        tagNames: [...tags.selectedOptions].map((option) => option.value).filter((value) => "" !== value),
    };
}

// The old value struck through next to the new one, when they differ. Says
// whether they do.
function preview(cell, before, after) {
    const none = "\u2014";
    cell.replaceChildren();
    if (null === after || before === after) {
        cell.textContent = before || none;
        return false;
    }
    const old = document.createElement("del");
    old.textContent = before || none;
    const next = document.createElement("ins");
    next.textContent = after || none;
    cell.append(old, " ", next);
    return true;
}

function refresh(form) {
    const choice = choices(form);
    for (const box of form.querySelectorAll(".bf-be-value")) {
        box.classList.toggle("d-none", !box.dataset.when.split(" ").includes(choice[box.dataset.for]));
    }

    // a choice without a value yet does nothing: only "clear" empties a field.
    const setCategory = "set" === choice.category && "" !== choice.categoryName;
    const changeCategory = setCategory || "clear" === choice.category;
    const setBudget = "set" === choice.budget && "0" !== choice.budgetId;
    const changeBudget = setBudget || "clear" === choice.budget;
    const addTags = "add" === choice.tags && choice.tagNames.length > 0;
    const replaceTags = "replace" === choice.tags && choice.tagNames.length > 0;
    const clearTags = "clear" === choice.tags;

    // what is submitted must be what is shown: a value typed before choosing
    // "clear" or "don't change" stays in its box, so leave that box out.
    form.querySelector('input[name="category"]').disabled = "set" !== choice.category;
    // (the tag widget does not recover from "disabled", so it loses its name.)
    form.querySelector("select.ac-tags").name = addTags || replaceTags ? "tags[]" : "";
    form.querySelector('input[name="ignore_category"]').value = changeCategory ? "0" : "1";
    form.querySelector('input[name="ignore_budget"]').value = changeBudget ? "0" : "1";
    form.querySelector('input[name="budget_id"]').value = setBudget ? choice.budgetId : "0";
    let tagsAction = "no_nothing";
    if (addTags) {
        tagsAction = "do_append";
    }
    if (replaceTags || clearTags) {
        tagsAction = "do_replace";
    }
    form.querySelector('input[name="tags_action"]').value = tagsAction;

    let changed = 0;
    for (const row of form.querySelectorAll(".bf-be-list tbody tr")) {
        const tags = JSON.parse(row.dataset.tags);
        let newTags = null;
        if (addTags) {
            newTags = [...tags, ...choice.tagNames.filter((name) => !tags.includes(name))];
        }
        if (replaceTags) {
            // the same tags in another order are no change.
            const same = tags.length === choice.tagNames.length && choice.tagNames.every((name) => tags.includes(name));
            newTags = same ? null : choice.tagNames;
        }
        if (clearTags) {
            newTags = [];
        }
        const category = setCategory ? choice.categoryName : "";
        const categoryChanged = preview(row.querySelector(".bf-be-category"), row.dataset.category, changeCategory ? category : null);
        // only withdrawals have a budget.
        const budget = setBudget ? choice.budgetName : "";
        const budgetChanged = preview(row.querySelector(".bf-be-budget"), row.dataset.budget, changeBudget && "1" === row.dataset.withdrawal ? budget : null);
        const tagsChanged = preview(row.querySelector(".bf-be-tags"), tags.join(", "), null === newTags ? null : newTags.join(", "));
        if (categoryChanged || budgetChanged || tagsChanged) {
            changed++;
        }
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
    if (replaceTags) {
        parts.push(text.replaceTags.replace(":value", () => list));
    }
    if (clearTags) {
        parts.push(text.removeTags);
    }
    let sentence = 0 === parts.length ? text.nothing : text.noEffect;
    if (changed > 0) {
        const template = 1 === changed ? text.summaryOne : text.summaryMany.replace("%count%", changed);
        sentence = template.replace(":changes", () => parts.join(", "));
    }
    summary.textContent = sentence;

    const button = form.querySelector('button[type="submit"]');
    button.disabled = 0 === changed;
    const label = 1 === changed ? button.dataset.updateOne : button.dataset.updateMany.replace("%count%", changed);
    button.textContent = 0 === changed ? button.dataset.none : label;
}

// Warn when a row is one part of a split whose other parts are not selected. The
// page only knows the selected parts, so ask for each group.
async function markSplits(form) {
    const warnings = [...form.querySelectorAll(".bf-be-split")];
    const groups = new Map();
    for (const warning of warnings) {
        const list = groups.get(warning.dataset.group) ?? [];
        groups.set(warning.dataset.group, [...list, warning]);
    }
    const token = document.head.querySelector('meta[name="csrf-token"]').content;
    const check = async ([group, selected]) => {
        try {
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
    };
    // a few at a time: a large selection should not take half a minute.
    const waiting = [...groups];
    while (waiting.length > 0) {
        await Promise.all(waiting.splice(0, 8).map(check));
    }
}

let edit = function () {
    return {
        init() {
            const form = this.$el;
            markSplits(form);
            // the autocomplete and tag widgets do not all send change events.
            let timer = 0;
            const later = () => {
                clearTimeout(timer);
                timer = setTimeout(() => refresh(form), 50);
            };
            for (const type of ["input", "change", "click", "keyup", "focusout"]) {
                document.addEventListener(type, later);
            }
            // Enter can submit before the timer has run.
            form.addEventListener("submit", (event) => {
                refresh(form);
                if (form.querySelector('button[type="submit"]').disabled) {
                    event.preventDefault();
                }
            });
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
