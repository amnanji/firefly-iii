// Better Firefly dashboard: boots the page like the upstream dashboard does,
// then fills each card from the API.

import "../../../boot/bootstrap.js";
import sidebar from "../../shared/sidebar.js";
import dates from "../../shared/dates.js";
import Alpine from "@alpinejs/csp";
import { getVariables } from "../../../store/get-variables.js";
import { setVariable } from "../../../store/set-variable.js";
import { createContext } from "./context.js";
import whatsNew from "./whats-new.js";
import { budgets, thisMonth } from "./cards-budgets.js";
import { accounts, netWorth, resetAccounts } from "./cards-worth.js";
import { cashFlow, moneyFlow, paidTo, receivedFrom, resetCategories, whereItWent } from "./cards-spending.js";
import { piggyBanks, recent, subscriptions } from "./cards-lists.js";

window.enableDates = true;

const CARDS = {
    "this-month": thisMonth,
    "net-worth": netWorth,
    accounts,
    budgets,
    subscriptions,
    "cash-flow": cashFlow,
    "where-it-went": whereItWent,
    "money-flow": moneyFlow,
    "piggy-banks": piggyBanks,
    "paid-to": paidTo,
    "received-from": receivedFrom,
    recent,
};

// The cards each switch in "Advanced options" shows. The first four reuse the
// preferences of the upstream dashboard.
const SWITCHES = {
    dashboard_account_chart: ["net-worth", "accounts"],
    dashboard_budget_chart: ["budgets"],
    dashboard_sankey_chart: ["money-flow"],
    dashboard_piggy_banks: ["piggy-banks"],
    dashboard_cash_flow: ["cash-flow"],
    dashboard_spending: ["where-it-went"],
    dashboard_subscriptions: ["subscriptions"],
    dashboard_paid_to: ["paid-to"],
    dashboard_received_from: ["received-from"],
};

async function start() {
    const root = document.getElementById("bf-dashboard");
    const ctx = createContext(JSON.parse(root.dataset.config));
    const preferences = await getVariables(["anonymous", "convert_to_primary", "locale", "language", ...Object.keys(SWITCHES)]);
    ctx.anonymous = true === preferences.anonymous;
    ctx.convert = true === preferences.convert_to_primary;
    const locale = window.store.get("locale");
    window.__localeId__ = !locale || "equal" === locale ? window.store.get("language") : locale;

    const hidden = new Set();
    const loaded = new Set();

    const load = async (name) => {
        const section = root.querySelector(`[data-card="${name}"]`);
        if (!section || hidden.has(name)) {
            return;
        }
        loaded.add(name);
        const body = section.querySelector(".card-body");
        try {
            await CARDS[name](ctx, body, section.querySelector(".bf-tools"));
        } catch (error) {
            console.error(`Dashboard card "${name}" failed.`, error);
            body.replaceChildren(ctx.empty("load_failed"));
        }
    };

    const show = (name, visible) => {
        const section = root.querySelector(`[data-card="${name}"]`);
        // there is no Subscriptions card without subscriptions
        if (section) {
            section.hidden = !visible;
        }
        if (visible) {
            hidden.delete(name);
        } else {
            hidden.add(name);
        }
    };

    for (const [preference, names] of Object.entries(SWITCHES)) {
        const visible = false !== preferences[preference];
        names.forEach((name) => show(name, visible));
        const input = document.getElementById(preference);
        if (!input) {
            continue;
        }
        input.checked = visible;
        input.addEventListener("change", () => {
            setVariable(preference, input.checked);
            names.forEach((name) => {
                show(name, input.checked);
                if (input.checked && !loaded.has(name)) {
                    load(name);
                }
            });
        });
    }

    const loadAll = () => {
        resetAccounts();
        resetCategories();
        loaded.clear();
        Object.keys(CARDS).forEach(load);
    };
    loadAll();

    // the store notifies on every write, so reload only when a value really changes
    for (const [preference, setting] of [
        ["anonymous", "anonymous"],
        ["convert_to_primary", "convert"],
    ]) {
        window.store.observe(preference, (value) => {
            if ((true === value) !== ctx[setting]) {
                ctx[setting] = true === value;
                loadAll();
            }
        });
    }
}

const index = {
    ...whatsNew,
    init() {
        // only if no tour!
        if (!window.showTour) {
            this.verifyWhatsNewDialog();
        }
        start();
    },
};

function loadPage() {
    for (const [name, component] of Object.entries({ index, sidebar: sidebar(), dates: dates() })) {
        Alpine.data(name, () => component);
    }
    Alpine.start();
}

// wait for load until bootstrapped event is received.
document.addEventListener("firefly-iii-bootstrapped", loadPage);
// or is bootstrapped before event is triggered.
if (window.bootstrapped) {
    loadPage();
}
