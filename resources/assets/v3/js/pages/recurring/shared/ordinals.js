/*
 * ordinals.js
 * The English repetition labels arrive as "the 1(st/nd/rd/th) day".
 */

function withOrdinals(label) {
    return label.replace(/(\d+)\(st\/nd\/rd\/th\)/g, (match, digits) => {
        const number = Number(digits);
        const teen = number % 100 >= 11 && number % 100 <= 13;
        return number + ((!teen && { 1: "st", 2: "nd", 3: "rd" }[number % 10]) || "th");
    });
}

export { withOrdinals };
