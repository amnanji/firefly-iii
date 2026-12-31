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
                    sessionStorage.setItem(key, target);
                    window.navigation.traverseTo(behind.key);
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
        var target = sessionStorage.getItem(key);
        if (null === target) {
            return;
        }
        sessionStorage.removeItem(key);
        if (page(window.location.href) === page(target)) {
            window.location.replace(target);
        }
    });

    // cancel goes back, so the form does not stay in the history.
    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-ff-cancel]');
        if (null === link || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        // without the Navigation API, the length of the history is all there is to go by.
        if (window.navigation ? window.navigation.canGoBack : window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    });
})();
