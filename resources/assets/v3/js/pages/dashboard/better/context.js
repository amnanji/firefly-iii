// What every card needs: the page's settings, translated strings, money and
// date formatting, and access to the API.

import { differenceInCalendarDays, isSameMonth } from "date-fns";
import formatDate from "../../../util/format-date.js";
import { h } from "./dom.js";

// "2026-12-23" as a local date, so the day never shifts with the time zone
export function day(value) {
    const [year, month, date] = value.slice(0, 10).split("-").map(Number);
    return new Date(year, month - 1, date);
}

export function iso(date) {
    return formatDate(date, "yyyy-MM-dd", "enUS");
}

// Firefly stores "en_US"; the browser's Intl wants "en-US"
function locale() {
    return (window.__localeId__ || "en-US").replace("_", "-");
}

export function createContext(config) {
    const start = day(config.start);
    const end = day(config.end);
    const today = day(config.today);

    const context = {
        start,
        end,
        today,
        startString: config.start,
        endString: config.end,
        primary: config.primary,
        accounts: config.accounts,
        anonymous: false,
        convert: false,
        isCurrent: today >= start && today <= end,
        daysLeft: differenceInCalendarDays(end, today),

        t(key, replace = {}) {
            let text = config.text[key] ?? key;
            for (const [name, value] of Object.entries(replace)) {
                text = text.replaceAll(`:${name}`, value);
            }
            return text;
        },

        money(amount, code) {
            return this.anonymous ? "•••" : new Intl.NumberFormat(locale(), { style: "currency", currency: code, useGrouping: "always" }).format(Number(amount));
        },

        // short form for axis labels and column captions, such as "$24K"
        compact(amount, code) {
            return this.anonymous ? "•••" : new Intl.NumberFormat(locale(), { style: "currency", currency: code, currencyDisplay: "narrowSymbol", notation: "compact", maximumFractionDigits: 1 }).format(amount);
        },

        date(value, format) {
            return formatDate(value instanceof Date ? value : day(value), format);
        },

        // "December" for a calendar month, otherwise "Dec 1 – Jan 15"
        periodLabel() {
            const wholeMonth = 1 === start.getDate() && isSameMonth(start, end) && new Date(end.getFullYear(), end.getMonth() + 1, 0).getDate() === end.getDate();
            if (wholeMonth) {
                return this.date(start, start.getFullYear() === today.getFullYear() ? "LLLL" : "LLLL yyyy");
            }
            return `${this.date(start, "MMM d")} – ${this.date(end, "MMM d")}`;
        },

        // how far through [from, to] today is, as 0..1, or null when outside it
        pace(from, to) {
            if (today < from || today > to) {
                return null;
            }
            return (differenceInCalendarDays(today, from) + 1) / (differenceInCalendarDays(to, from) + 1);
        },

        // With "convert to primary currency" on, use the converted value.
        pick(record, field) {
            const converted = record[`pc_${field}`];
            // a converted zero for a real amount means no rate has been applied yet
            const missing = 0 === Number(converted) && 0 !== Number(record[field]);
            if (this.convert && record.currency_code !== this.primary && null !== converted && undefined !== converted && !missing) {
                return { amount: Number(converted), code: record.primary_currency_code ?? this.primary };
            }
            return { amount: Number(record[field]), code: record.currency_code ?? this.primary };
        },

        get(path, params = {}) {
            return window.axios.get(`./api/v1/${path}`, { params }).then((response) => response.data);
        },

        // income and spending between two dates, per currency
        async totals(from, to) {
            const summary = await this.get("summary/basic", { start: from, end: to });
            const totals = {};
            for (const entry of Object.values(summary)) {
                const match = /^(spent|earned)-in-/.exec(entry.key);
                if (match) {
                    totals[entry.currency_code] ??= { spent: 0, earned: 0 };
                    totals[entry.currency_code][match[1]] = Math.abs(Number(entry.monetary_value));
                }
            }
            return totals;
        },

        // every page of a paginated list
        async all(path, params = {}) {
            const first = await this.get(path, { ...params, limit: 100, page: 1 });
            const data = [...first.data];
            for (let page = 2; page <= (first.meta?.pagination?.total_pages ?? 1); page++) {
                data.push(...(await this.get(path, { ...params, limit: 100, page })).data);
            }
            return data;
        },

        empty(key) {
            return h("p", { class: "bf-empty" }, this.t(key));
        },

        // currencies present in a card's data, primary first
        currencies(codes) {
            return [...new Set(codes)].sort((a, b) => Number(b === this.primary) - Number(a === this.primary) || a.localeCompare(b));
        },
    };

    return context;
}
