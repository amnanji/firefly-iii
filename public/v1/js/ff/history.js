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
    var finished = 'ff3-finished';

    // the same page, whatever message it was asked to show.
    function page(address) {
        var url = new URL(address, document.baseURI);
        ['message', 'transaction_group_id', 'webhook_id', 'user_group_id', '_from'].forEach(function (name) {
            url.searchParams.delete(name);
        });
        return url.pathname + url.search;
    }

    // All notes are kept in localStorage. Firefox does not share sessionStorage with a page that
    // is reached by going back, so what a later page wrote would not be there. Tabs cannot read
    // each other's notes by mistake: each note belongs to one history entry, or goes stale.
    function read(name, empty) {
        return JSON.parse(window.localStorage.getItem(name)) || empty;
    }

    function write(name, value) {
        window.localStorage.setItem(name, JSON.stringify(value));
    }

    // leaves a note for a later page.
    function leave(name, value) {
        value.at = Date.now();
        write(name, value);
    }

    // reads a note and throws it away, when it is fresh and meant for this page.
    function take(name, seconds, isMine) {
        var value = read(name, null);
        if (null === value) {
            return null;
        }
        if (Date.now() - value.at > seconds * 1000) {
            window.localStorage.removeItem(name);
            return null;
        }
        if (!isMine(value)) {
            return null;
        }
        window.localStorage.removeItem(name);
        return value;
    }

    // a page, or one of the pages below it, such as the date ranges of a record's page.
    function within(address, base) {
        return undefined !== address && (address === base || 0 === address.indexOf(base + '/'));
    }

    // Firefly III sends "Referrer-Policy: no-referrer", which makes the browser hide the address
    // of every other history entry. So each page notes its own address under its entry.
    function known() {
        return read(pages, {});
    }

    function remember() {
        var all = known();
        all[window.navigation.currentEntry.key] = page(window.location.href);
        Object.keys(all).slice(0, -500).forEach(function (old) {
            delete all[old];
        });
        write(pages, all);
    }

    // entries of forms that are done with: going back to one of them goes on to the page before.
    function done() {
        return read(finished, []);
    }

    function markDone(entryKey, isDone) {
        var list = done().filter(function (other) {
            return other !== entryKey;
        });
        write(finished, (isDone ? list.concat(entryKey) : list).slice(-500));
    }

    // step back to an earlier entry, and once there open the address in its place.
    function stepBackTo(entry, entryPage, address, flash) {
        markDone(entry.key, false);
        leave(key, {entry: entry.key, on: entryPage, address: address, flash: flash});
        window.navigation.traverseTo(entry.key);
    }

    // after a posted form, the form is still behind the page the server answered with. Put
    // that answer where it belongs, so going back never opens the form again.
    function leaveSubmitted() {
        var index = window.navigation.currentEntry.index;
        var entries = window.navigation.entries();
        var note = take(submitted, 600, function (value) {
            return value.key === window.navigation.currentEntry.key || (entries[index - 1] && entries[index - 1].key === value.key);
        });
        if (null === note) {
            return false;
        }
        var loaded = window.performance.getEntriesByType('navigation')[0];
        // a followed link redirects nothing, and only the page after the form is its answer.
        if (!loaded || 0 === loaded.redirectCount || !entries[index - 1] || entries[index - 1].key !== note.key) {
            return false;
        }
        var here = page(window.location.href);
        var failed = null !== document.querySelector('[data-ff-errors]');
        var flash = Array.from(document.querySelectorAll('[data-ff-flash]'), function (element) {
            return element.outerHTML;
        }).join('');
        // "self" forms sit on a page and answer with that page, which must not be there twice.
        if ('self' === note.land) {
            if (!failed && within(note.form, here)) {
                stepBackTo(entries[index - 1], note.form, note.address, flash);
                return true;
            }
            // with errors the page stays, so the older copy of it is done with.
            if (within(note.form, here)) {
                markDone(note.key, true);
            }
            return false;
        }
        // the user is still in the form: it came back, or it has another step to go. A failed
        // validation only counts when it is this very form that came back.
        var sameKind = '' !== note.name && null !== document.querySelector('form[data-ff-done="' + note.name + '"]');
        var continues = null !== document.querySelector('form[data-ff-continue]');
        if (here === note.form || (!failed && (sameKind || continues))) {
            markDone(note.key, true);
            return false;
        }
        var seen = known();
        // a failed validation can answer with another page, even another record's form, when
        // one was opened in another tab. The errors belong on the form that was sent.
        if (failed) {
            stepBackTo(entries[index - 1], note.form, note.address, flash);
            return true;
        }
        var dead = note.dead.concat(note.form);
        var isDead = function (address) {
            return dead.some(function (base) {
                return within(address, base);
            });
        };
        var old = done();
        var first = index - 1;
        while (first > 0 && (isDead(seen[entries[first - 1].key]) || -1 !== old.indexOf(entries[first - 1].key))) {
            first--;
        }
        var before = entries[first - 1];
        // "answer" forms end on the page the server chose, others where the user started.
        if (before && seen[before.key] && ('answer' !== note.land || within(seen[before.key], here))) {
            stepBackTo(before, seen[before.key], new URL(seen[before.key], window.location.origin).href, flash);
            return true;
        }
        stepBackTo(entries[first], seen[entries[first].key], window.location.href, flash);
        return true;
    }

    function skipDone() {
        if (window.navigation.currentEntry.index > 0 && -1 !== done().indexOf(window.navigation.currentEntry.key)) {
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
        leave(submitted, {
            key: window.navigation.currentEntry.key,
            name: form.getAttribute('data-ff-done'),
            land: form.getAttribute('data-ff-land'),
            form: page(window.location.href),
            address: window.location.href,
            dead: dead.map(page)
        });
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
        },
        // Leave the page a record was just deleted from. None of the record's own pages may be
        // landed on, so step back past them; the fallback is for when nothing else is behind.
        deleted: function (fallback, gone) {
            var target = new URL(fallback, document.baseURI).href;
            if (window.navigation) {
                var dead = gone.map(page).concat(page(window.location.href));
                var entries = window.navigation.entries();
                var seen = known();
                var old = done();
                var index = window.navigation.currentEntry.index - 1;
                while (index >= 0 && (-1 !== old.indexOf(entries[index].key) || dead.some(function (base) {
                    return within(seen[entries[index].key], base);
                }))) {
                    index--;
                }
                if (index >= 0 && seen[entries[index].key]) {
                    var same = seen[entries[index].key] === page(target);
                    var address = same ? target : new URL(seen[entries[index].key], window.location.origin).href;
                    stepBackTo(entries[index], seen[entries[index].key], address, '');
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
        var arrival = window.navigation && take(key, 60, function (value) {
            return value.entry === window.navigation.currentEntry.key;
        });
        if (arrival && page(window.location.href) === arrival.on) {
            leave(messages, {on: page(arrival.address), flash: arrival.flash});
            window.location.replace(arrival.address);
            return;
        }
        if (window.navigation && (leaveSubmitted() || skipDone())) {
            return;
        }
        var message = take(messages, 60, function (value) {
            return value.on === page(window.location.href);
        });
        var content = document.querySelector('.app-content .container-fluid');
        if (null !== message && null !== content) {
            content.insertAdjacentHTML('afterbegin', message.flash);
            document.dispatchEvent(new CustomEvent('ff3:message'));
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
            // step over forms that are done with, and older copies of this one.
            var entries = window.navigation.entries();
            var seen = known();
            var old = done();
            var index = window.navigation.currentEntry.index - 1;
            while (index >= 0 && (-1 !== old.indexOf(entries[index].key) || seen[entries[index].key] === page(window.location.href))) {
                index--;
            }
            if (index >= 0) {
                event.preventDefault();
                window.navigation.traverseTo(entries[index].key);
            }
            return;
        }
        // without the Navigation API, the length of the history is all there is to go by.
        if (window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    });
})();
