// "This month" and "Budgets": both read the budget limits of the period.

import { bar, choices, h } from "./dom.js";
import { day } from "./context.js";

// one entry per budget and currency, adding up limits that fall in the period
async function loadBudgets(ctx) {
    const range = { start: ctx.startString, end: ctx.endString };
    const [limits, budgets] = await Promise.all([ctx.all("budget-limits", range), ctx.all("budgets")]);
    const byId = new Map(budgets.map((budget) => [String(budget.id), budget.attributes]));
    const result = new Map();

    for (const { attributes: limit } of limits) {
        const budget = byId.get(String(limit.budget_id));
        if (!budget || false === budget.active) {
            continue;
        }
        const amount = ctx.pick(limit, "amount");
        const spentList = (ctx.convert && limit.pc_spent?.length > 0 ? limit.pc_spent : limit.spent) ?? [];
        const spent = spentList.filter((entry) => entry.currency_code === amount.code).reduce((sum, entry) => sum + Math.abs(Number(entry.sum)), 0);
        const key = `${limit.budget_id}-${amount.code}`;
        const row = result.get(key) ?? {
            id: limit.budget_id,
            name: budget.name,
            order: budget.order,
            code: amount.code,
            limit: 0,
            spent: 0,
            from: day(limit.start),
            to: day(limit.end),
        };
        row.limit += amount.amount;
        row.spent += spent;
        row.from = day(limit.start) < row.from ? day(limit.start) : row.from;
        row.to = day(limit.end) > row.to ? day(limit.end) : row.to;
        result.set(key, row);
    }

    return [...result.values()].sort((a, b) => a.order - b.order);
}

function sentence(ctx, key, amount, replace = {}) {
    const [before, after] = ctx.t(key, replace).split(":amount");
    return h("p", { class: "bf-sentence" }, before, h("strong", { class: "bf-figure" }, amount), after ?? "");
}

export async function thisMonth(ctx, body) {
    const range = { start: ctx.startString, end: ctx.endString };
    const [summary, budgets] = await Promise.all([ctx.get("summary/basic", range), loadBudgets(ctx)]);
    const totals = {};
    for (const entry of Object.values(summary)) {
        const match = /^(spent|earned)-in-/.exec(entry.key);
        if (match) {
            totals[entry.currency_code] ??= { spent: 0, earned: 0 };
            totals[entry.currency_code][match[1]] = Math.abs(Number(entry.monetary_value));
        }
    }
    const code = totals[ctx.primary] ? ctx.primary : (Object.keys(totals)[0] ?? ctx.primary);
    const total = totals[code] ?? { spent: 0, earned: 0 };
    const own = budgets.filter((budget) => budget.code === code);
    const limit = own.reduce((sum, budget) => sum + budget.limit, 0);
    const spent = own.reduce((sum, budget) => sum + budget.spent, 0);
    const period = ctx.periodLabel();
    const main = [];

    if (limit > 0) {
        const left = limit - spent;
        const mark = ctx.pace(ctx.start, ctx.end);
        const used = Math.round((spent / limit) * 100);
        if (left < 0) {
            main.push(sentence(ctx, "over_budget", ctx.money(-left, code), { period }));
        } else if (ctx.isCurrent && ctx.daysLeft > 1) {
            main.push(sentence(ctx, "left_days", ctx.money(left, code), { period, days: ctx.daysLeft }));
        } else if (ctx.end < ctx.today) {
            main.push(sentence(ctx, "left_past", ctx.money(left, code), { period }));
        } else {
            main.push(sentence(ctx, "left_period", ctx.money(left, code), { period }));
        }
        main.push(bar((spent / limit) * 100, left < 0 ? "negative" : "accent", mark));
        main.push(h("p", { class: "bf-note" }, null === mark ? ctx.t("budget_used", { used }) : ctx.t("budget_used_today", { used, gone: Math.round(mark * 100) })));
    } else {
        main.push(sentence(ctx, "spent_period", ctx.money(total.spent, code), { period }));
        main.push(h("p", { class: "bf-note" }, h("a", { href: "./budgets" }, ctx.t("set_budget"))));
    }

    const others = Object.entries(totals).filter(([other, values]) => other !== code && values.spent > 0);
    const row = (label, value, tone) => h("div", { class: "bf-row" }, h("span", { class: "bf-grow" }, label), h("span", { class: `bf-num ${tone}` }, value));

    body.replaceChildren(
        h(
            "div",
            { class: "bf-month" },
            h("div", { class: "bf-month-main" }, ...main),
            h(
                "div",
                { class: "bf-month-side" },
                row(ctx.t("income"), `+${ctx.money(total.earned, code)}`, "bf-in"),
                row(ctx.t("spent"), `−${ctx.money(total.spent, code)}`, ""),
                others.length > 0
                    ? row(
                          ctx.t("also"),
                          others.map(([other, values]) => h("span", { class: "bf-chip" }, ctx.t("amount_spent", { amount: ctx.money(values.spent, other) }))),
                          "bf-chips",
                      )
                    : null,
            ),
        ),
    );
}

export async function budgets(ctx, body, tools) {
    const all = await loadBudgets(ctx);
    const codes = ctx.currencies(all.map((budget) => budget.code));

    const draw = (code) => {
        tools.replaceChildren(
            ...(codes.length > 1
                ? choices(
                      codes.map((value) => ({ value, label: value })),
                      code,
                      draw,
                  )
                : []),
        );
        const rows = all.filter((budget) => budget.code === code);
        if (0 === rows.length) {
            body.replaceChildren(ctx.empty("no_budgets"));
            return;
        }
        body.replaceChildren(
            h(
                "div",
                { class: "bf-list bf-budgets" },
                rows.map((budget) => {
                    const left = budget.limit - budget.spent;
                    const used = budget.limit > 0 ? (budget.spent / budget.limit) * 100 : 100;
                    const mark = ctx.pace(budget.from, budget.to);
                    const over = left < -0.005;
                    const paid = !over && left < 0.005;
                    const ahead = !over && !paid && null !== mark && used > mark * 100 + 10;
                    const daysLeft = Math.round((budget.to - ctx.today) / 86400000);
                    let note = ctx.t("amount_left", { amount: ctx.money(left, code) });
                    if (over) {
                        note = ctx.t("over_by", { amount: ctx.money(-left, code) });
                    } else if (paid) {
                        note = ctx.t("all_spent");
                    } else if (null !== mark && daysLeft > 0) {
                        note = ctx.t("per_day", { amount: ctx.money(left / daysLeft, code) });
                    }

                    return h(
                        "div",
                        { class: "bf-budget" },
                        h("a", { class: "bf-budget-name", href: `./budgets/show/${budget.id}` }, budget.name),
                        bar(used, over ? "negative" : ahead ? "warning" : "accent", mark),
                        h("span", { class: "bf-num" }, h("span", { class: over ? "bf-strong bf-out" : "bf-strong" }, ctx.money(budget.spent, code)), h("span", { class: "bf-muted" }, ` / ${ctx.money(budget.limit, code)}`)),
                        h("span", { class: `bf-num bf-small ${over ? "bf-out" : "bf-muted"}` }, note),
                    );
                }),
            ),
            h("p", { class: "bf-note" }, ctx.t("budget_key")),
        );
    };

    draw(codes[0] ?? ctx.primary);
}
