/*
 * history.js
 * Copyright (c) 2026 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

// Keeps finished forms out of the way of the back button.
(function () {
    "use strict";
    var key = 'ff3-arrive';
    var pages = 'ff3-pages';
    var submitted = 'ff3-submitted';
    var messages = 'ff3-messages';
    var copies = 'ff3-copies';

    // the same page, whatever message it was asked to show.
    function page(address) {
        var url = new URL(address, document.baseURI);
        ['message', 'transaction_group_id', '_from'].forEach(function (name) {
            url.searchParams.delete(name);
        });
        return url.pathname + url.search;
    }

    // Firefly III sends "Referrer-Policy: no-referrer", which makes the browser hide the address
    // of every other history entry. So each page notes its own address under its entry.
    function known() {
        return JSON.parse(sessionStorage.getItem(pages) || '{}');
    }

    function remember() {
        var all = known();
        all[window.navigation.currentEntry.key] = page(window.location.href);
        sessionStorage.setItem(pages, JSON.stringify(all));
    }

    // reads a note left by an earlier page, and throws it away.
    function take(name) {
        var value = JSON.parse(sessionStorage.getItem(name));
        sessionStorage.removeItem(name);
        return value;
    }

    // step back to an earlier entry, and once there open the address in its place.
    function stepBackTo(entry, entryPage, address, flash) {
        sessionStorage.setItem(key, JSON.stringify({on: entryPage, address: address, flash: flash}));
        window.navigation.traverseTo(entry.key);
    }

    // after a posted form, the form is still behind the page the server answered with. Step
    // back to where the user was before it, and skip pages of anything that was deleted.
    function leaveSubmitted() {
        var note = take(submitted);
        if (null === note) {
            return false;
        }
        var index = window.navigation.currentEntry.index;
        var entries = window.navigation.entries();
        var loaded = window.performance.getEntriesByType('navigation')[0];
        // a followed link redirects nothing, and only the page after the form is its answer.
        if (!loaded || 0 === loaded.redirectCount || !entries[index - 1] || entries[index - 1].key !== note.key) {
            return false;
        }
        // the form came back, so it was not finished. The older copy behind it is now in the way.
        if (page(window.location.href) === note.form) {
            sessionStorage.setItem(copies, JSON.stringify((JSON.parse(sessionStorage.getItem(copies)) || []).concat(note.key)));
            return false;
        }
        var seen = known();
        var flash = Array.from(document.querySelectorAll('[data-ff-flash]'), function (element) {
            return element.outerHTML;
        }).join('');
        // a failed validation can answer with another page, when one was opened in another tab.
        // The errors belong on the form.
        if (null !== document.querySelector('[data-ff-errors]')) {
            stepBackTo(entries[index - 1], note.form, new URL(note.form, window.location.origin).href, flash);
            return true;
        }
        var first = index - 1;
        while (first > 0 && -1 !== note.dead.concat(note.form).indexOf(seen[entries[first - 1].key])) {
            first--;
        }
        var before = entries[first - 1];
        if (before && seen[before.key]) {
            stepBackTo(before, seen[before.key], new URL(seen[before.key], window.location.origin).href, flash);
            return true;
        }
        // nothing to go back to: the answer takes the place of the form.
        stepBackTo(entries[first], seen[entries[first].key], window.location.href, flash);
        return true;
    }

    // going back from a form that came back with errors must not show that same form again.
    function skipCopy() {
        var index = window.navigation.currentEntry.index;
        var next = window.navigation.entries()[index + 1];
        var list = JSON.parse(sessionStorage.getItem(copies)) || [];
        if (index > 0 && next && -1 !== list.indexOf(window.navigation.currentEntry.key) && known()[next.key] === page(window.location.href)) {
            window.history.back();
            return true;
        }
        return false;
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!window.navigation || event.defaultPrevented || !form.matches('[data-ff-done]')) {
            return;
        }
        var dead = (form.getAttribute('data-ff-dead') || '').split(' ').filter(Boolean);
        sessionStorage.setItem(submitted, JSON.stringify({
            key: window.navigation.currentEntry.key,
            form: page(window.location.href),
            dead: dead.map(page)
        }));
    });

    if (window.navigation) {
        remember();
        // some lists change their own address without loading a new page.
        window.navigation.addEventListener('currententrychange', remember);
    }

    window.ff3History = {
        // Leave a finished form for the given page. When that page is directly behind the form,
        // step back to it and reload it there. Otherwise the page takes the form's place. Going
        // further back would skip the pages that were visited in between.
        finish: function (address) {
            var target = new URL(address, document.baseURI).href;
            if (window.navigation) {
                var behind = window.navigation.entries()[window.navigation.currentEntry.index - 1];
                if (behind && known()[behind.key] === page(target)) {
                    stepBackTo(behind, page(target), target, '');
                    return;
                }
            }
            window.location.replace(target);
        }
    };

    // also fires when the browser brings a page back from its cache.
    window.addEventListener('pageshow', function () {
        if (window.navigation) {
            remember();
        }
        var arrival = take(key);
        if (null !== arrival) {
            if (page(window.location.href) === arrival.on) {
                sessionStorage.setItem(messages, JSON.stringify({on: page(arrival.address), flash: arrival.flash}));
                window.location.replace(arrival.address);
                return;
            }
        }
        if (window.navigation && (leaveSubmitted() || skipCopy())) {
            return;
        }
        var message = take(messages);
        var content = document.querySelector('.app-content .container-fluid');
        if (null !== message && null !== content && page(window.location.href) === message.on) {
            content.insertAdjacentHTML('afterbegin', message.flash);
        }
    });

    // cancel goes back, so the form does not stay in the history.
    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-ff-cancel]');
        if (null === link || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        if (window.navigation) {
            if (!window.navigation.canGoBack) {
                return;
            }
            // step over older copies of this form, left by a failed validation.
            var entries = window.navigation.entries();
            var seen = known();
            var index = window.navigation.currentEntry.index - 1;
            while (index > 0 && seen[entries[index].key] === page(window.location.href)) {
                index--;
            }
            event.preventDefault();
            window.navigation.traverseTo(entries[index].key);
            return;
        }
        // without the Navigation API, the length of the history is all there is to go by.
        if (window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    });
})();
