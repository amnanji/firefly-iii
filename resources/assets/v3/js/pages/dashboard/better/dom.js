// Small DOM builders for the dashboard. Text only ever goes in as text nodes,
// so names and descriptions from the database cannot inject markup.

function append(node, children) {
    for (const child of children.flat()) {
        if (null !== child && undefined !== child && false !== child) {
            node.append(child);
        }
    }
    return node;
}

function apply(node, props) {
    for (const [name, value] of Object.entries(props)) {
        if (null === value || undefined === value || false === value) {
            continue;
        }
        if ("style" === name) {
            // set through the CSSOM, which the content security policy allows
            for (const [property, v] of Object.entries(value)) {
                node.style.setProperty(property, v);
            }
        } else if (name.startsWith("on")) {
            node.addEventListener(name.slice(2), value);
        } else {
            node.setAttribute(name, value);
        }
    }
    return node;
}

export function h(tag, props = {}, ...children) {
    return append(apply(document.createElement(tag), props), children);
}

export function s(tag, props = {}, ...children) {
    return append(apply(document.createElementNS("http://www.w3.org/2000/svg", tag), props), children);
}

export function bar(percentage, tone = "accent", mark = null) {
    return h(
        "div",
        { class: "bf-bar", "aria-hidden": "true" },
        h("div", { class: `bf-fill bf-${tone}`, style: { width: `${Math.max(0, Math.min(100, percentage))}%` } }),
        null === mark ? null : h("div", { class: "bf-mark", style: { left: `${mark * 100}%` } }),
    );
}

// a row of buttons where one is pressed: currency chips and range switches
export function choices(options, selected, pick, className = "bf-chip") {
    return options.map((option) =>
        h(
            "button",
            {
                type: "button",
                class: className,
                "aria-pressed": option.value === selected ? "true" : "false",
                onclick: () => pick(option.value),
            },
            option.label,
        ),
    );
}
