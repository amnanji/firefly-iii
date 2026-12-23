// Subscriptions, piggy banks and recent transactions.

import { differenceInCalendarDays } from "date-fns";
import { bar, choices, h } from "./dom.js";
import { day, iso } from "./context.js";

const REPEAT_DAYS = { weekly: 7, monthly: 30, quarterly: 91, "half-year": 182, yearly: 365 };

function halfRepeat({ repeat_freq: frequency, skip }) {
    return Math.floor(((REPEAT_DAYS[frequency] ?? 30) * ((skip ?? 0) + 1)) / 2);
}

export async function subscriptions(ctx, body, tools) {
    const data = await ctx.all("subscriptions", { start: ctx.startString, end: ctx.endString });
    tools.replaceChildren(h("span", { class: "bf-muted bf-small" }, ctx.periodLabel()));
    let paid = 0;
    const due = [];
    for (const { id, attributes } of data) {
        if (false === attributes.active) {
            continue;
        }
        const payments = (attributes.paid_dates ?? []).map((entry) => entry.date.slice(0, 10)).sort();
        paid += payments.length;
        const dates = (attributes.pay_dates ?? []).map((value) => value.slice(0, 10)).filter((value) => value >= ctx.startString && value <= ctx.endString);
        dates.sort();
        // The API has dropped every due date up to the last payment. A payment made
        // early still covers the next one, if it came within half a repeat of it.
        const early = payments.length > 0 && dates.length > 0 && differenceInCalendarDays(day(dates[0]), day(payments.at(-1))) <= halfRepeat(attributes);
        for (const date of dates.slice(early ? 1 : 0)) {
            due.push({ id, name: attributes.name, date, ...ctx.pick(attributes, "amount_avg") });
        }
    }
    const total = paid + due.length;
    if (0 === total) {
        body.replaceChildren(ctx.empty("no_subscriptions"));
        return;
    }
    due.sort((a, b) => a.date.localeCompare(b.date));
    const toGo = ctx
        .currencies(due.map((bill) => bill.code))
        .map((code) =>
            ctx.money(
                due.filter((bill) => bill.code === code).reduce((sum, bill) => sum + bill.amount, 0),
                code,
            ),
        )
        .join(", ");
    // one segment per payment, or a single bar when there are too many to tell apart
    const progress =
        total > 24
            ? bar((paid / total) * 100)
            : h(
                  "div",
                  { class: "bf-segments", "aria-hidden": "true" },
                  Array.from({ length: total }, (_, index) => h("span", { class: index < paid ? "bf-accent" : "bf-track" })),
              );

    body.replaceChildren(
        h("div", { class: "bf-line-row" }, h("span", { class: "bf-grow" }, ctx.t("paid_of", { paid, total })), h("span", { class: "bf-num bf-muted" }, due.length > 0 ? ctx.t("to_go", { amount: toGo }) : "")),
        progress,
        h(
            "div",
            { class: "bf-list bf-scroll" },
            due.map((bill) =>
                h(
                    "div",
                    { class: "bf-row" },
                    h("span", { class: `bf-date ${bill.date < iso(ctx.today) ? "bf-out" : ""}` }, ctx.date(bill.date, "MMM d")),
                    h("a", { class: "bf-grow", href: `./subscriptions/show/${bill.id}` }, bill.name),
                    h("span", { class: "bf-num" }, ctx.money(bill.amount, bill.code)),
                ),
            ),
        ),
    );
}

export async function piggyBanks(ctx, body, tools) {
    const data = await ctx.all("piggy-banks");
    const list = data.map(({ id, attributes }) => ({ id, ...attributes })).filter((piggy) => false !== piggy.active);
    tools.replaceChildren(h("span", { class: "bf-muted bf-small" }, ctx.t("goals", { count: list.length })));
    if (0 === list.length) {
        body.replaceChildren(ctx.empty("no_piggy_banks"));
        return;
    }
    body.replaceChildren(
        h(
            "div",
            { class: "bf-list bf-scroll" },
            list.map((piggy) => {
                const saved = ctx.pick(piggy, "current_amount");
                const target = null === piggy.target_amount ? null : ctx.pick(piggy, "target_amount");
                const percentage = target && target.amount > 0 ? (saved.amount / target.amount) * 100 : 0;
                let when = ctx.t("no_date");
                if (percentage >= 100) {
                    when = ctx.t("reached");
                } else if (piggy.target_date) {
                    when = ctx.t("target_date", { date: ctx.date(day(piggy.target_date), "MMM yyyy") });
                    const monthly = ctx.pick(piggy, "save_per_month");
                    if (monthly.amount > 0) {
                        when = `${when} · ${ctx.t("per_month", { amount: ctx.money(monthly.amount, monthly.code) })}`;
                    }
                }

                return h(
                    "div",
                    { class: "bf-stack" },
                    h(
                        "div",
                        { class: "bf-line-row" },
                        h("a", { class: "bf-grow", href: `./piggy-banks/show/${piggy.id}` }, piggy.name),
                        h("span", { class: "bf-num bf-small" }, h("span", { class: "bf-strong" }, ctx.money(saved.amount, saved.code)), h("span", { class: "bf-muted" }, target ? ` / ${ctx.money(target.amount, target.code)}` : " / ∞")),
                    ),
                    target ? bar(percentage) : null,
                    h("span", { class: "bf-muted bf-small" }, when),
                );
            }),
        ),
    );
}

// one line for a transaction group, seen from `account` when a chip is picked
function transactionRow(ctx, group, account) {
    const splits = group.attributes.transactions;
    const first = splits[0];
    const amount = splits.filter((split) => split.currency_code === first.currency_code).reduce((sum, split) => sum + Number(split.amount), 0);
    let code = first.currency_code;
    let value = amount;
    let sign = "";
    if ("withdrawal" === first.type) {
        sign = "−";
    } else if ("deposit" === first.type) {
        sign = "+";
    } else if (account && String(first.source_id) === String(account)) {
        sign = "−";
    } else if (account) {
        sign = "+";
        // money received in another currency
        if (null !== first.foreign_amount) {
            code = first.foreign_currency_code;
            value = splits.filter((split) => split.foreign_currency_code === code).reduce((sum, split) => sum + Number(split.foreign_amount), 0);
        }
    }
    const names = "deposit" === first.type ? first.destination_name : "transfer" === first.type ? `${first.source_name} → ${first.destination_name}` : first.source_name;

    return h(
        "div",
        { class: "bf-row" },
        h("span", { class: "bf-date" }, ctx.date(first.date, "MMM d")),
        h(
            "span",
            { class: "bf-grow" },
            h("a", { href: `./transactions/show/${group.id}` }, group.attributes.group_title || first.description),
            h("span", { class: "bf-muted bf-small" }, ` · ${[first.category_name, names].filter(Boolean).join(" · ")}`),
        ),
        h("span", { class: `bf-num bf-strong ${"+" === sign ? "bf-in" : ""}` }, `${sign}${ctx.money(value, code)}`),
    );
}

export async function recent(ctx, body, tools) {
    let request = 0;
    const draw = async (account) => {
        const current = ++request;
        tools.replaceChildren(h("span", { class: "bf-chips" }, ctx.accounts.length > 0 ? choices([{ value: null, label: ctx.t("all_accounts") }, ...ctx.accounts.map((entry) => ({ value: entry.id, label: entry.name }))], account, draw) : ""));
        const path = null === account ? "transactions" : `accounts/${account}/transactions`;
        const data = await ctx.get(path, { start: ctx.startString, end: ctx.endString, limit: 8 });
        if (current !== request) {
            return;
        }
        body.replaceChildren(
            data.data.length > 0
                ? h(
                      "div",
                      { class: "bf-list" },
                      data.data.map((group) => transactionRow(ctx, group, account)),
                  )
                : ctx.empty("no_transactions"),
        );
    };

    await draw(null);
}
