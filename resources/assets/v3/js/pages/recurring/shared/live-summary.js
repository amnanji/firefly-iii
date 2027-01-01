/*
 * live-summary.js
 * The sentence above the recurring transaction form, and its next dates.
 */

import { api } from "../../../boot/axios";

const SHOWN = 5;

function startLiveSummary() {
    const sentence = document.getElementById("bf-rec-sentence");
    const list = document.getElementById("bf-rec-dates");
    if (null === sentence || null === list) {
        return;
    }
    const form = sentence.closest("form");
    const currencies = JSON.parse(sentence.dataset.currencies);
    const locale = document.documentElement.lang.replace("_", "-") || undefined;
    let timer = null;
    let lastQuery = null;
    let dates = [];

    const field = (id) => document.getElementById("ffInput_" + id);
    const value = (id) => field(id)?.value ?? "";
    const picked = (id) => field(id)?.selectedOptions[0]?.text.trim() ?? "";
    const fill = (template, values) => template.replace(/:(repeat|amount|from|to|skip|end|date|count)/g, (match, key) => values[key] ?? match);
    const parseDate = (text) => {
        const parts = /^(\d{4})-(\d{2})-(\d{2})/.exec(text);
        return null === parts ? null : new Date(Number(parts[1]), parts[2] - 1, Number(parts[3]));
    };
    // a date is typed digit by digit, so the year passes through 0002, 0020 and 0202.
    const usable = (text) => {
        const year = parseDate(text)?.getFullYear();
        return year >= 1970 && year <= 2200;
    };
    const showDate = (text, options) => {
        const date = parseDate(text);
        if (null === date) {
            return "";
        }
        try {
            return new Intl.DateTimeFormat(locale, options).format(date);
        } catch {
            return new Intl.DateTimeFormat(undefined, options).format(date);
        }
    };

    const amount = () => {
        const number = parseFloat(value("amount"));
        const currency = currencies[value("transaction_currency_id")];
        if (Number.isNaN(number) || undefined === currency) {
            return "";
        }
        const text = number.toLocaleString(undefined, { minimumFractionDigits: currency.dp, maximumFractionDigits: currency.dp });
        return currency.symbol + text;
    };

    const words = () => {
        const type = form.querySelector('input[name="transaction_type"]').value;
        const from = picked("deposit" === type ? "deposit_source_id" : "source_id");
        const to = picked("withdrawal" === type ? "withdrawal_destination_id" : "destination_id");
        const template = { withdrawal: sentence.dataset.paid, deposit: sentence.dataset.received, transfer: sentence.dataset.moved }[type];
        const repeat = picked("repetition_type");
        const first = usable(value("first_date")) ? showDate(value("first_date"), { dateStyle: "long" }) : "";
        if (!template || "" === amount() || "" === repeat || "" === first) {
            return sentence.dataset.incomplete;
        }
        let end = sentence.dataset.forever;
        if ("times" === value("repetition_end")) {
            const count = parseInt(value("repetitions"), 10);
            if (!(count >= 1)) {
                return sentence.dataset.incomplete;
            }
            end = fill(1 === count ? sentence.dataset.once : sentence.dataset.times, { count: count });
        }
        if ("until_date" === value("repetition_end")) {
            const until = showDate(value("repeat_until"), { dateStyle: "long" });
            end = "" === until ? "" : fill(sentence.dataset.until, { date: until });
        }
        const skip = parseInt(value("skip"), 10);
        let text = fill(template, {
            repeat: repeat,
            amount: amount(),
            // the cash account has no name of its own.
            from: from || sentence.dataset.cash,
            to: to || sentence.dataset.cash,
            skip: skip > 0 ? fill(sentence.dataset.skip, { count: skip }) : "",
            end: end,
            date: first,
        });
        if (false === field("active")?.checked) {
            text += " " + sentence.dataset.off;
        }
        return text;
    };

    const row = (left, right) => {
        const item = document.createElement("li");
        const first = document.createElement("span");
        first.textContent = left;
        item.append(first);
        if (right) {
            const second = document.createElement("span");
            second.className = "bf-rec-date-amount";
            second.textContent = right;
            item.append(second);
        }
        return item;
    };

    const drawDates = (note) => {
        if (note || 0 === dates.length) {
            list.replaceChildren(row(note || list.dataset.none));
            return;
        }
        list.replaceChildren(...dates.map((date) => row(showDate(date, { weekday: "short", year: "numeric", month: "short", day: "numeric" }), amount())));
    };

    const loadDates = () => {
        const ends = value("repetition_end");
        const first = value("first_date");
        const type = value("repetition_type");
        // nothing to ask for while a needed value is still missing.
        if (!usable(first) || "" === type || ("times" === ends && !(parseInt(value("repetitions"), 10) >= 1)) || ("until_date" === ends && !usable(value("repeat_until")))) {
            lastQuery = null;
            dates = [];
            drawDates();
            return;
        }
        // "forever" is looked far enough ahead to find five dates, skipped ones included.
        const perYear = { daily: 365, weekly: 52, monthly: 12, ndom: 12, yearly: 1 }[type.split(",")[0]] ?? 1;
        const skipped = Math.min(Math.max(parseInt(value("skip"), 10) || 0, 0), 31);
        const far = new Date();
        const ahead = Math.max(5, Math.ceil((SHOWN * (skipped + 1)) / perYear) + 1);
        const horizon = [far.getFullYear() + ahead, far.getMonth() + 1, Math.min(far.getDate(), 28)].map((part) => String(part).padStart(2, "0")).join("-");
        const params = {
            type: type,
            skip: value("skip"),
            ends: ends,
            end_date: "until_date" === ends ? value("repeat_until") : "forever" === ends ? horizon : "",
            reps: value("repetitions"),
            first_date: first,
            weekend: value("weekend"),
            upcoming: 1,
        };
        const query = JSON.stringify(params);
        if (query === lastQuery) {
            drawDates();
            return;
        }
        lastQuery = query;
        // marked as a background request, so a rejected form does not "go back" to it.
        api.get("./recurring/events", { params: params, headers: { "X-Requested-With": "XMLHttpRequest" } })
            .then((response) => {
                if (query !== lastQuery) {
                    return;
                }
                dates = Array.isArray(response.data) ? response.data.slice(0, SHOWN).map((event) => event.start) : [];
                drawDates();
            })
            .catch(() => {
                if (query !== lastQuery) {
                    return;
                }
                lastQuery = null;
                dates = [];
                drawDates(list.dataset.failed);
            });
    };

    const update = () => {
        sentence.querySelector(".bf-rec-words").textContent = words();
        // the end choices are buttons for the (hidden) select.
        for (const button of form.querySelectorAll(".bf-rec-end")) {
            const on = button.dataset.value === value("repetition_end");
            button.classList.toggle("btn-primary", on);
            button.classList.toggle("btn-secondary", !on);
            button.setAttribute("aria-pressed", String(on));
        }
        for (const button of form.querySelectorAll(".switch-button")) {
            button.setAttribute("aria-pressed", String(button.classList.contains("btn-primary")));
        }
        loadDates();
    };

    const later = () => {
        clearTimeout(timer);
        timer = setTimeout(update, 250);
    };

    for (const button of form.querySelectorAll(".bf-rec-end")) {
        button.addEventListener("click", () => {
            field("repetition_end").value = button.dataset.value;
            field("repetition_end").dispatchEvent(new Event("change", { bubbles: true }));
        });
    }
    form.addEventListener("input", later);
    form.addEventListener("change", later);
    form.addEventListener("click", later);
    // the repetition choices arrive after the first date is looked up.
    new MutationObserver(later).observe(field("repetition_type"), { childList: true });
    update();
}

export { startLiveSummary };
