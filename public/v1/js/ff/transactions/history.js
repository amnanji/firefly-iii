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

// Filters the history of a transaction by who made the change and by split.
(function () {
    "use strict";
    var history = document.querySelector('.bf-history');
    if (null === history) {
        return;
    }
    var kind = 'all';
    var select = history.querySelector('.bf-history-split');

    function apply() {
        var split = null === select ? '' : select.value;
        var shown = 0;
        history.querySelectorAll('.bf-history-entry').forEach(function (entry) {
            var show = ('all' === kind || entry.dataset.kind === kind) && ('' === split || entry.dataset.split === split);
            entry.classList.toggle('d-none', !show);
            shown += show ? 1 : 0;
        });
        history.querySelectorAll('.bf-history-day').forEach(function (day) {
            day.classList.toggle('d-none', null === day.querySelector('.bf-history-entry:not(.d-none)'));
        });
        history.querySelector('.bf-history-nothing').classList.toggle('d-none', shown > 0);
    }

    history.querySelectorAll('.bf-history-who').forEach(function (button) {
        button.addEventListener('click', function () {
            kind = button.dataset.kind;
            history.querySelectorAll('.bf-history-who').forEach(function (other) {
                other.classList.toggle('active', other === button);
                other.setAttribute('aria-pressed', String(other === button));
            });
            apply();
        });
    });
    if (null !== select) {
        select.addEventListener('change', apply);
    }
})();
