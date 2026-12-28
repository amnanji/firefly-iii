// Cash flow, Where it went, Money flow, Paid to and Received from.

import { endOfMonth, subMonths, startOfMonth } from "date-fns";
import { bar, choices, h, s } from "./dom.js";
import { iso } from "./context.js";

// the splits of one transaction type in the period, fetched once
const splitsByType = new Map();

function loadSplits(ctx, type) {
    if (!splitsByType.has(type)) {
        splitsByType.set(
            type,
            ctx.all("transactions", { type, start: ctx.startString, end: ctx.endString }).then((groups) => groups.flatMap((group) => group.attributes.transactions)),
        );
    }
    return splitsByType.get(type);
}

// totals per name and currency, largest first
function sum(ctx, splits, idField, nameOf) {
    const sums = new Map();
    for (const split of splits) {
        const { amount, code } = converted(ctx, split);
        const key = `${split[idField] ?? ""}-${code}`;
        const entry = sums.get(key) ?? { id: split[idField], name: nameOf(split), code, amount: 0 };
        entry.amount += amount;
        sums.set(key, entry);
    }
    return [...sums.values()].filter((entry) => entry.amount > 0).sort((a, b) => b.amount - a.amount);
}

// spending per category in the period
function loadCategories(ctx) {
    return loadSplits(ctx, "withdrawal").then((splits) => sum(ctx, splits, "category_id", (split) => split.category_name ?? ctx.t("no_category")));
}

// the amount of a split in the currency the totals use
function converted(ctx, split) {
    if (ctx.convert && split.currency_code !== ctx.primary) {
        if (split.foreign_currency_code === ctx.primary && null !== split.foreign_amount) {
            return { amount: Math.abs(Number(split.foreign_amount)), code: ctx.primary };
        }
        if (null !== split.pc_amount && undefined !== split.pc_amount) {
            return { amount: Math.abs(Number(split.pc_amount)), code: ctx.primary };
        }
    }
    return { amount: Math.abs(Number(split.amount)), code: split.currency_code };
}

export function resetCategories() {
    splitsByType.clear();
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

// the largest entries of each currency, each with its share of the whole
function ranking(ctx, body, tools, all, url, emptyKey) {
    perCurrency(ctx, tools, ctx.currencies(all.map((entry) => entry.code)), ctx.periodLabel(), (code) => {
        const rows = all.filter((entry) => entry.code === code);
        if (0 === rows.length) {
            body.replaceChildren(ctx.empty(emptyKey));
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
                                h("a", { class: "bf-grow", href: url(entry) }, entry.name),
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

export async function whereItWent(ctx, body, tools) {
    ranking(ctx, body, tools, await loadCategories(ctx), (entry) => categoryUrl(ctx, entry), "no_spending");
}

const accountUrl = (entry) => `./accounts/show/${entry.id}`;

// spending by expense account
export async function paidTo(ctx, body, tools) {
    const splits = (await loadSplits(ctx, "withdrawal")).filter((split) => "Expense account" === split.destination_type);
    ranking(
        ctx,
        body,
        tools,
        sum(ctx, splits, "destination_id", (split) => split.destination_name),
        accountUrl,
        "no_spending",
    );
}

// income by revenue account
export async function receivedFrom(ctx, body, tools) {
    const splits = (await loadSplits(ctx, "deposit")).filter((split) => "Revenue account" === split.source_type);
    ranking(
        ctx,
        body,
        tools,
        sum(ctx, splits, "source_id", (split) => split.source_name),
        accountUrl,
        "no_income",
    );
}

export async function cashFlow(ctx, body, tools) {
    const last = ctx.end < ctx.today ? ctx.end : ctx.today;
    const rows = await Promise.all(
        Array.from({ length: 6 }, async (_, index) => {
            const month = startOfMonth(subMonths(last, 5 - index));
            return { month, totals: await ctx.totals(iso(month), iso(endOfMonth(month))) };
        }),
    );

    perCurrency(ctx, tools, ctx.currencies(rows.flatMap((row) => Object.keys(row.totals))), null, (code) => {
        const months = rows.map(({ month, totals }) => ({ month, in: totals[code]?.earned ?? 0, out: totals[code]?.spent ?? 0 }));
        const max = Math.max(...months.flatMap((row) => [row.in, row.out]));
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
        const figure = (amount, className, key) => h("div", { class: `bf-small ${className}`, "aria-label": `${ctx.t(key)} ${ctx.money(amount, code)}` }, ctx.compact(amount, code));

        body.replaceChildren(
            h("div", { class: "bf-key" }, h("span", {}, h("i", { class: "bf-context" }), ctx.t("money_in")), h("span", {}, h("i", { class: "bf-accent" }), ctx.t("money_out"))),
            h(
                "div",
                { class: "bf-columns" },
                months.map((row) =>
                    h(
                        "div",
                        { class: "bf-month-column" },
                        h("div", { class: "bf-pair" }, column(row.in, "context", "money_in"), column(row.out, "accent", "money_out")),
                        h("div", { class: "bf-muted bf-small" }, ctx.date(row.month, "MMM")),
                        figure(row.in, "bf-muted", "money_in"),
                        figure(row.out, "bf-figure", "money_out"),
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
    const [totals, categories] = await Promise.all([ctx.totals(ctx.startString, ctx.endString), loadCategories(ctx)]);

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
            const amount = ctx.money(group.amount, code);
            // about 6px a character at this size
            const room = Math.max(6, Math.floor((width - nodeX - 16) / 6) - amount.length - 1);
            const name = group.name.length > room ? `${group.name.slice(0, room - 1)}…` : group.name;
            const text = s("text", { class: group.kept ? "bf-flow-label bf-strong" : "bf-flow-label", x: nodeX + 16, y: label }, s("title", {}, group.name), `${name} ${amount}`);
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
                s("text", { class: "bf-flow-muted", x: 0, y: bottom + 20 }, spent > earned ? `${ctx.t("spent")} ${ctx.money(spent, code)}` : `${ctx.t("income")} ${ctx.money(earned, code)}`),
                parts,
            ),
            kept < -0.005 ? h("p", { class: "bf-note bf-out" }, ctx.t("overspent", { amount: ctx.money(-kept, code) })) : h("p", { class: "bf-note" }, ctx.t("flow_key")),
        );
    });
}
