// Cash flow, Where it went and Money flow.

import { subMonths, startOfMonth } from "date-fns";
import { bar, choices, h, s } from "./dom.js";
import { day, iso } from "./context.js";

// spending per category in the period, largest first, per currency
let categoriesPromise = null;

function loadCategories(ctx) {
    const range = { start: ctx.startString, end: ctx.endString };
    categoriesPromise ??= Promise.all([ctx.get("insight/expense/category", range), ctx.get("insight/expense/no-category", range)]).then(([named, unnamed]) =>
        [...named, ...unnamed.map((entry) => ({ ...entry, id: null, name: ctx.t("no_category") }))]
            .map((entry) => ({ id: entry.id, name: entry.name, code: entry.currency_code, amount: Math.abs(Number(entry.difference_float)) }))
            .filter((entry) => entry.amount > 0)
            .sort((a, b) => b.amount - a.amount),
    );
    return categoriesPromise;
}

export function resetCategories() {
    categoriesPromise = null;
}

// chips for the card's currencies, then draw the chosen one
function perCurrency(ctx, tools, codes, label, draw) {
    const pick = (code) => {
        tools.replaceChildren(
            codes.length > 1
                ? h(
                      "span",
                      { class: "bf-chips" },
                      choices(
                          codes.map((value) => ({ value, label: value })),
                          code,
                          pick,
                      ),
                  )
                : "",
            label ? h("span", { class: "bf-muted bf-small" }, label) : "",
        );
        draw(code);
    };
    pick(codes[0] ?? ctx.primary);
}

const categoryUrl = (ctx, category) => (category.id ? `./categories/show/${category.id}` : "./categories/list/no-category");

export async function whereItWent(ctx, body, tools) {
    const all = await loadCategories(ctx);
    perCurrency(ctx, tools, ctx.currencies(all.map((entry) => entry.code)), ctx.periodLabel(), (code) => {
        const rows = all.filter((entry) => entry.code === code);
        if (0 === rows.length) {
            body.replaceChildren(ctx.empty("no_spending"));
            return;
        }
        const total = rows.reduce((sum, entry) => sum + entry.amount, 0);
        body.replaceChildren(
            h(
                "div",
                { class: "bf-list" },
                rows
                    .slice(0, 6)
                    .map((entry, index) =>
                        h(
                            "div",
                            { class: "bf-stack" },
                            h(
                                "div",
                                { class: "bf-line-row" },
                                h("a", { class: "bf-grow", href: categoryUrl(ctx, entry) }, entry.name),
                                h("span", { class: "bf-muted bf-small" }, `${Math.round((entry.amount / total) * 100)}%`),
                                h("span", { class: "bf-num" }, ctx.money(entry.amount, code)),
                            ),
                            bar((entry.amount / rows[0].amount) * 100, 0 === index ? "accent" : "context"),
                        ),
                    ),
            ),
        );
    });
}

export async function cashFlow(ctx, body, tools) {
    const last = ctx.end < ctx.today ? ctx.end : ctx.today;
    const first = startOfMonth(subMonths(last, 5));
    const data = await ctx.get("chart/balance/balance", { start: iso(first), end: iso(last), period: "1M", preselected: "all" });
    const sets = data.map((set) => {
        const converted = ctx.convert && set.pc_entries && Object.keys(set.pc_entries).length > 0;
        const entries = Object.entries(converted ? set.pc_entries : set.entries).map(([date, value]) => [date.slice(0, 7), Math.abs(Number(value))]);
        return { label: set.label, code: converted ? set.primary_currency_code : set.currency_code, entries };
    });
    const months = Array.from({ length: 6 }, (_, index) => iso(startOfMonth(subMonths(last, 5 - index))).slice(0, 7));

    perCurrency(ctx, tools, ctx.currencies(sets.map((set) => set.code)), null, (code) => {
        const value = (label, month) =>
            sets
                .filter((set) => set.code === code && set.label === label)
                .flatMap((set) => set.entries)
                .filter(([key]) => key === month)
                .reduce((sum, [, amount]) => sum + amount, 0);
        const rows = months.map((month) => ({ month, in: value("earned", month), out: value("spent", month) }));
        const max = Math.max(...rows.flatMap((row) => [row.in, row.out]));
        if (!(max > 0)) {
            body.replaceChildren(ctx.empty("no_cash_flow"));
            return;
        }
        const column = (amount, tone, key) =>
            h("div", {
                class: `bf-column bf-${tone}`,
                style: { height: `${(amount / max) * 100}%` },
                title: `${ctx.t(key)} ${ctx.money(amount, code)}`,
            });

        body.replaceChildren(
            h("div", { class: "bf-key" }, h("span", {}, h("i", { class: "bf-context" }), ctx.t("money_in")), h("span", {}, h("i", { class: "bf-accent" }), ctx.t("money_out"))),
            h(
                "div",
                { class: "bf-columns" },
                rows.map((row) =>
                    h(
                        "div",
                        { class: "bf-month-column" },
                        h("div", { class: "bf-pair" }, column(row.in, "context", "money_in"), column(row.out, "accent", "money_out")),
                        h("div", { class: "bf-muted bf-small" }, ctx.date(day(`${row.month}-01`), "MMM")),
                        h("div", { class: `bf-small bf-strong ${row.in - row.out < 0 ? "bf-out" : "bf-in"}` }, `${row.in - row.out < 0 ? "−" : "+"}${ctx.compact(Math.abs(row.in - row.out), code)}`),
                    ),
                ),
            ),
            h("p", { class: "bf-note" }, ctx.t("cash_flow_key")),
        );
    });
}

function ribbon(y1, y2, x, height, tone) {
    const middle = (10 + x) / 2;
    return s("path", { class: tone, d: `M10,${y1} C${middle},${y1} ${middle},${y2} ${x},${y2} L${x},${y2 + height} C${middle},${y2 + height} ${middle},${y1 + height} 10,${y1 + height} Z` });
}

export async function moneyFlow(ctx, body, tools) {
    const range = { start: ctx.startString, end: ctx.endString };
    const [summary, categories] = await Promise.all([ctx.get("summary/basic", range), loadCategories(ctx)]);
    const totals = {};
    for (const entry of Object.values(summary)) {
        const match = /^(spent|earned)-in-/.exec(entry.key);
        if (match) {
            totals[entry.currency_code] ??= { spent: 0, earned: 0 };
            totals[entry.currency_code][match[1]] = Math.abs(Number(entry.monetary_value));
        }
    }

    perCurrency(ctx, tools, ctx.currencies(Object.keys(totals)), ctx.periodLabel(), (code) => {
        const { spent = 0, earned = 0 } = totals[code] ?? {};
        if (!(spent > 0 || earned > 0)) {
            body.replaceChildren(ctx.empty("no_spending"));
            return;
        }
        const groups = categories.filter((entry) => entry.code === code).slice(0, 4);
        const rest = spent - groups.reduce((sum, entry) => sum + entry.amount, 0);
        if (rest > 0.005) {
            groups.push({ name: ctx.t("other_spending"), amount: rest });
        }
        const kept = earned - spent;
        if (kept > 0.005) {
            groups.push({ name: ctx.t("kept"), amount: kept, kept: true });
        }

        // drawn at the card's own size, so the labels stay readable on a phone
        const width = Math.max(260, Math.min(560, body.clientWidth || 560));
        const nodeX = Math.max(60, width - 190);
        const total = Math.max(earned, spent);
        const gap = 9;
        const height = 170;
        const scale = (height - gap * (groups.length - 1)) / total;
        let source = 10;
        let target = 10;
        let label = 0;
        const parts = [];
        for (const group of groups) {
            const size = group.amount * scale;
            const tone = group.kept ? "bf-flow-kept" : "bf-flow-spent";
            label = Math.max(target + size / 2 + 4, label + 15);
            parts.push(ribbon(source, target, nodeX, size, tone), s("rect", { class: group.kept ? "bf-node-kept" : "bf-node", x: nodeX, y: target, width: 8, height: Math.max(size, 1), rx: 2 }));
            const text = s("text", { class: group.kept ? "bf-flow-label bf-strong" : "bf-flow-label", x: nodeX + 16, y: label }, `${group.name} ${ctx.money(group.amount, code)}`);
            parts.push(undefined !== group.id ? s("a", { href: categoryUrl(ctx, group) }, text) : text);
            source += size;
            target += size + gap;
        }
        const bottom = Math.max(target - gap, label);

        body.replaceChildren(
            s(
                "svg",
                { class: "bf-flow", width, height: bottom + 26, viewBox: `0 0 ${width} ${bottom + 26}`, role: "group", "aria-label": ctx.t("flow_chart", { amount: ctx.money(earned, code) }) },
                s("rect", { class: "bf-source", x: 0, y: 10, width: 10, height: source - 10, rx: 3 }),
                s("text", { class: "bf-flow-muted", x: 0, y: bottom + 20 }, `${ctx.t("income")} ${ctx.money(earned, code)}`),
                parts,
            ),
            kept < -0.005 ? h("p", { class: "bf-note bf-out" }, ctx.t("overspent", { amount: ctx.money(-kept, code) })) : h("p", { class: "bf-note" }, ctx.t("flow_key")),
        );
    });
}
