// Net worth over time, and the balances that make it up.

import { subMonths, subYears } from "date-fns";
import { choices, h, s } from "./dom.js";
import { day, iso } from "./context.js";

const RANGES = {
    "1M": { from: (today) => subMonths(today, 1), period: "1D" },
    "3M": { from: (today) => subMonths(today, 3), period: "1D" },
    "1Y": { from: (today) => subYears(today, 1), period: "1W" },
};

let accountsPromise = null;

// asset and liability accounts, shared by the two cards
function loadAccounts(ctx) {
    accountsPromise ??= Promise.all([ctx.all("accounts", { type: "asset" }), ctx.all("accounts", { type: "liabilities" })]).then(([assets, liabilities]) =>
        [...assets, ...liabilities].filter(({ attributes }) => false !== attributes.active).map(({ id, attributes }) => ({ id, ...attributes, balance: ctx.pick(attributes, "current_balance") })),
    );
    return accountsPromise;
}

export function resetAccounts() {
    accountsPromise = null;
}

export async function accounts(ctx, body, tools) {
    const list = await loadAccounts(ctx);
    tools.replaceChildren(h("span", { class: "bf-muted bf-small" }, String(list.length)));
    if (0 === list.length) {
        body.replaceChildren(ctx.empty("no_accounts"));
        return;
    }
    const kinds = { defaultAsset: "kind_default", sharedAsset: "kind_shared", savingAsset: "kind_savings", ccAsset: "kind_card", cashWalletAsset: "kind_cash" };
    body.replaceChildren(
        h(
            "div",
            { class: "bf-list bf-scroll" },
            list.map((account) =>
                h(
                    "div",
                    { class: "bf-row bf-top" },
                    h(
                        "span",
                        { class: "bf-grow" },
                        h("a", { href: `./accounts/show/${account.id}` }, account.name),
                        h("span", { class: "bf-sub" }, ctx.t(kinds[account.account_role] ?? ("asset" === account.type ? "kind_default" : "kind_liability"))),
                    ),
                    h("span", { class: `bf-num ${account.balance.amount < 0 ? "bf-out" : ""}` }, ctx.money(account.balance.amount, account.balance.code)),
                ),
            ),
        ),
    );
}

// [{date, value}] for one currency: the balances of its accounts added up
async function series(ctx, list, code, range) {
    const from = RANGES[range].from(ctx.today);
    const data = await ctx.get("chart/account/overview", {
        start: iso(from),
        end: iso(ctx.today),
        period: RANGES[range].period,
        accounts: list.map((account) => account.id),
    });
    const sums = new Map();
    for (const set of data) {
        const converted = ctx.convert && set.pc_entries && Object.keys(set.pc_entries).length > 0;
        const setCode = converted ? (set.primary_currency_code ?? ctx.primary) : set.currency_code;
        if (setCode !== code) {
            continue;
        }
        for (const [date, value] of Object.entries(converted ? set.pc_entries : set.entries)) {
            const key = date.slice(0, 10);
            sums.set(key, (sums.get(key) ?? 0) + Number(value));
        }
    }
    const points = [...sums.entries()].sort().map(([date, value]) => ({ date: day(date), value }));
    // weekly steps can stop short of today, so end on today's balances
    const now = list.filter((account) => account.balance.code === code).reduce((sum, account) => sum + account.balance.amount, 0);
    if (points.length > 0 && iso(points.at(-1).date) === iso(ctx.today)) {
        points.pop();
    }
    points.push({ date: ctx.today, value: now });
    return points;
}

function chart(ctx, points, code) {
    const values = points.map((point) => point.value);
    let low = Math.min(...values);
    let high = Math.max(...values);
    const pad = (high - low) * 0.12 || Math.abs(high) * 0.05 || 1;
    low -= pad;
    high += pad;
    const span = points.at(-1).date - points[0].date || 1;
    const x = (point) => ((point.date - points[0].date) / span) * 600;
    const y = (value) => 190 - ((value - low) / (high - low)) * 190;
    const line = points.map((point) => `${x(point).toFixed(1)},${y(point.value).toFixed(1)}`).join(" ");
    const cursor = h("div", { class: "bf-cursor", hidden: "" });
    const readout = h("div", { class: "bf-readout", hidden: "" });
    const plot = h(
        "div",
        {
            class: "bf-plot",
            role: "img",
            "aria-label": ctx.t("worth_chart", { from: ctx.date(points[0].date, "PP"), to: ctx.money(points.at(-1).value, code) }),
            onpointermove: (event) => {
                const box = plot.getBoundingClientRect();
                const at = ((event.clientX - box.left) / box.width) * 600;
                const point = points.reduce((best, next) => (Math.abs(x(next) - at) < Math.abs(x(best) - at) ? next : best));
                cursor.style.left = `${x(point) / 6}%`;
                readout.textContent = `${ctx.date(point.date, "PP")} · ${ctx.money(point.value, code)}`;
                cursor.hidden = false;
                readout.hidden = false;
            },
            onpointerleave: () => {
                cursor.hidden = true;
                readout.hidden = true;
            },
        },
        s(
            "svg",
            { viewBox: "0 0 600 190", preserveAspectRatio: "none", "aria-hidden": "true" },
            s("path", { class: "bf-area", d: `M0,190 L${line.replaceAll(" ", " L")} L600,190 Z` }),
            s("polyline", { class: "bf-line", points: line, "vector-effect": "non-scaling-stroke" }),
        ),
        h("div", { class: "bf-dot", style: { top: `${(y(points.at(-1).value) / 190) * 100}%` } }),
        cursor,
        readout,
    );

    const ticks = [0, 1 / 3, 2 / 3, 1].map((part) => new Date(points[0].date.getTime() + span * part));

    return h(
        "div",
        { class: "bf-chart" },
        h(
            "div",
            { class: "bf-y" },
            [high, (high + low) / 2, low].map((value) => h("span", {}, ctx.compact(value, code))),
        ),
        h(
            "div",
            { class: "bf-x-wrap" },
            plot,
            h(
                "div",
                { class: "bf-x" },
                ticks.map((tick) => h("span", {}, ctx.date(tick, span > 200 * 86400000 ? "MMM yy" : "MMM d"))),
            ),
        ),
    );
}

export async function netWorth(ctx, body, tools) {
    const list = (await loadAccounts(ctx)).filter((account) => false !== account.include_net_worth);
    const codes = ctx.currencies(list.map((account) => account.balance.code));
    if (0 === codes.length) {
        body.replaceChildren(ctx.empty("no_accounts"));
        return;
    }
    let code = codes[0];
    let range = "3M";
    let request = 0;

    const draw = async () => {
        const current = ++request;
        tools.replaceChildren(
            codes.length > 1
                ? h(
                      "span",
                      { class: "bf-chips" },
                      choices(
                          codes.map((value) => ({ value, label: value })),
                          code,
                          (value) => {
                              code = value;
                              draw();
                          },
                      ),
                  )
                : "",
            h(
                "span",
                { class: "bf-switch" },
                choices(
                    Object.keys(RANGES).map((value) => ({ value, label: value })),
                    range,
                    (value) => {
                        range = value;
                        draw();
                    },
                    "bf-switch-button",
                ),
            ),
        );
        const points = await series(ctx, list, code, range);
        if (current !== request) {
            return;
        }
        const change = points.at(-1).value - points[0].value;
        body.replaceChildren(
            h(
                "div",
                { class: "bf-headline" },
                h("span", { class: "bf-big" }, ctx.money(points.at(-1).value, code)),
                h("span", { class: change < 0 ? "bf-out bf-strong" : "bf-in bf-strong" }, ctx.t(`change_${range.toLowerCase()}`, { amount: `${change < 0 ? "−" : "+"}${ctx.money(Math.abs(change), code)}` })),
            ),
            chart(ctx, points, code),
        );
    };

    await draw();
}
