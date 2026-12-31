/*
 * index.js
 * Copyright (c) 2019 james@firefly-iii.org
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
// The rules page: search and filters, folding groups, switches, the detail pane
// and drag to reorder.

var ruleFilter = {state: 'all', moment: '', words: []};

function createCookie(name, value, days) {
    "use strict";
    var expires = "";
    if (days) {
        var date = new Date();
        date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
        expires = "; expires=" + date.toGMTString();
    }
    document.cookie = encodeURIComponent(name) + "=" + encodeURIComponent(value) + expires + "; path=/";
}

function readCookie(name) {
    "use strict";
    var nameEQ = encodeURIComponent(name) + "=";
    var found = document.cookie.split(';').map(function (part) {
        return part.trim();
    }).find(function (part) {
        return 0 === part.indexOf(nameEQ);
    });
    return found ? decodeURIComponent(found.substring(nameEQ.length)) : null;
}

function isFiltering() {
    "use strict";
    return 'all' !== ruleFilter.state || '' !== ruleFilter.moment || 0 !== ruleFilter.words.length;
}

// Groups keep the fold the user chose; a search opens every group with a match.
function showFold(group) {
    "use strict";
    var saved = readCookie('rule-box-collapse-' + group.data('group'));
    var open = isFiltering() || (null === saved ? 1 === group.data('first') : 'expanded' === saved);
    group.toggleClass('bf-rules-group-open', open);
    group.find('.bf-rules-group-title').attr('aria-expanded', open ? 'true' : 'false');
}

function fold(group, open) {
    "use strict";
    createCookie('rule-box-collapse-' + group.data('group'), open ? 'expanded' : 'collapsed', 90);
    group.toggleClass('bf-rules-group-open', open);
    group.find('.bf-rules-group-title').attr('aria-expanded', open ? 'true' : 'false');
}

function applyFilter() {
    "use strict";
    var filtering = isFiltering();
    var shown = 0;
    var total = 0;
    $('.bf-rules-group').each(function () {
        var group = $(this);
        var hits = 0;
        group.find('.bf-rules-row').each(function () {
            var row = $(this);
            var text = String(row.data('search')).toLowerCase();
            var match = ('all' === ruleFilter.state || ('on' === ruleFilter.state) === ('1' === row.attr('data-active')))
                && ('' === ruleFilter.moment || ruleFilter.moment === row.attr('data-moment'))
                && ruleFilter.words.every(function (word) {
                    return text.indexOf(word) >= 0;
                });
            row.toggleClass('d-none', !match);
            hits += match ? 1 : 0;
        });
        var count = group.find('.bf-rules-group-count');
        count.text(filtering ? String(count.data('some')).replace(':shown', hits).replace(':total', count.data('total')) : count.data('all'));
        group.toggleClass('d-none', filtering && 0 === hits);
        shown += hits;
        total += group.find('.bf-rules-row').length;
        showFold(group);
    });
    var showing = $('#rules-showing');
    showing.text(filtering ? String(showing.data('text')).replace(':shown', shown).replace(':total', total) : '');
    $('#rules-none').toggleClass('d-none', !filtering || 0 !== shown);
    // a partial list cannot be reordered.
    $('.bf-rules').toggleClass('bf-rules-filtered', filtering);
    $('.bf-rules-row-list').sortable(filtering ? 'disable' : 'enable');
}

// The pane only exists beside the list on wide screens.
function paneShown() {
    "use strict";
    return $('#rules-pane').is(':visible');
}

function pick(row) {
    "use strict";
    $('.bf-rules-row').removeClass('bf-rules-row-picked');
    row.addClass('bf-rules-row-picked');
    var template = row.find('template.bf-rules-row-detail')[0];
    $('#rules-pane').empty().append(template.content.cloneNode(true));
}

// After saving or running a rule, the message names it: show that one.
function pickSaved() {
    "use strict";
    var row = $('.bf-rules-row[data-id="' + $('[data-ff-pick]').attr('data-ff-pick') + '"]');
    if (0 === row.length) {
        return;
    }
    pick(row);
    var group = row.closest('.bf-rules-group');
    group.addClass('bf-rules-group-open');
    group.find('.bf-rules-group-title').attr('aria-expanded', 'true');
    row[0].scrollIntoView({block: 'nearest'});
}

// Switching, copying and moving reload the page; the search, the filters and the
// rule in the pane stay.
function reloadKeepingFilter() {
    "use strict";
    sessionStorage.setItem('rules-filter', JSON.stringify({
        search: $('#rules-search').val(),
        state: ruleFilter.state,
        moment: ruleFilter.moment,
        picked: $('.bf-rules-row-picked').data('id'),
        group: $('.bf-rules-row-picked').closest('.bf-rules-group').data('group')
    }));
    location.reload();
}

// Returns what was saved before the reload, if anything.
function restoreFilter() {
    "use strict";
    var saved = sessionStorage.getItem('rules-filter');
    if (null === saved) {
        return null;
    }
    sessionStorage.removeItem('rules-filter');
    var filter = JSON.parse(saved);
    ruleFilter.state = filter.state;
    ruleFilter.moment = filter.moment;
    ruleFilter.words = filter.search.toLowerCase().split(/\s+/).filter(Boolean);
    $('#rules-search').val(filter.search);
    $('#rules-moment').val(filter.moment);
    $('.rules-state').removeClass('active').attr('aria-pressed', 'false');
    $('.rules-state[data-state="' + filter.state + '"]').addClass('active').attr('aria-pressed', 'true');
    applyFilter();
    return filter;
}

function toggleRule() {
    "use strict";
    var box = $(this);
    var row = box.closest('.bf-rules-row');
    var active = box.prop('checked');
    box.prop('disabled', true);
    $.ajax({
        url: 'api/v1/rules/' + row.data('id'),
        method: 'PUT',
        contentType: 'application/json',
        headers: {Accept: 'application/json', 'X-CSRF-TOKEN': token},
        data: JSON.stringify({active: active})
    }).done(function () {
        // the menu and the pane depend on the state, so take them from the server again.
        reloadKeepingFilter();
    }).fail(function () {
        box.prop('checked', !active).prop('disabled', false);
        alert('I failed :(');
    });
}

function moveRuleGroup(e) {
    "use strict";
    var box = $(e.currentTarget);
    $.post(moveRuleGroupUrl, {_token: token, direction: box.data('direction'), id: box.data('id')}).then(function () {
        reloadKeepingFilter();
    }).fail(function () {
        alert('I failed :(');
    });
    return false;
}

function duplicateRule(e) {
    "use strict";
    var box = $(e.currentTarget);
    $.post(duplicateRuleUrl, {_token: token, id: box.data('id')}).then(function () {
        reloadKeepingFilter();
    }).fail(function () {
        alert('I failed :(');
    });
    return false;
}

// Move to the end of another group.
function moveToGroup() {
    "use strict";
    var select = $(this);
    var groupId = parseInt(select.val(), 10);
    if (!groupId) {
        return;
    }
    var order = $('.bf-rules-row-list[data-group="' + groupId + '"] > .bf-rules-row').length + 1;
    $.post('rules/move-rule/' + select.data('id') + '/' + groupId, {order: order, _token: token}).then(function () {
        reloadKeepingFilter();
    }).fail(function () {
        alert('I failed :(');
    });
}

function testRuleTriggers(e) {
    "use strict";
    var link = $(e.currentTarget);
    var icon = $('span.bi', link);
    var modal = $("#testTriggerModal");
    icon.addClass('bi-hourglass').removeClass('bi-flask');
    $.get('rules/test-rule/' + parseInt(link.data('id'), 10)).done(function (data) {
        modal.find(".transactions-list").html(data.html);
        if (data.warning) {
            modal.find(".transaction-warning .warning-contents").text(data.warning);
        }
        modal.find(".transaction-warning").toggleClass('d-none', !data.warning);
        modal.modal('show');
    }).fail(function () {
        alert('Cannot get transactions for given triggers.');
    }).always(function () {
        icon.addClass('bi-flask').removeClass('bi-hourglass');
    });
    return false;
}

function sortStop(event, ui) {
    "use strict";
    var list = ui.item.parent();
    var order = list.children('.bf-rules-row').index(ui.item) + 1;
    $.post('rules/move-rule/' + ui.item.data('id') + '/' + list.data('group'), {order: order, _token: token}).fail(function () {
        alert('I failed :(');
        location.reload();
    });
}

$(function () {
    "use strict";
    $('.bf-rules-row-list').sortable({handle: '.rule-handle', cursor: 'move', stop: sortStop});

    $('.bf-rules-group').each(function () {
        showFold($(this));
    });
    var saved = restoreFilter();
    document.addEventListener('ff3:message', pickSaved);
    $('.bf-rules-group-title').on('click', function () {
        var group = $(this).closest('.bf-rules-group');
        fold(group, !group.hasClass('bf-rules-group-open'));
    });
    $('#rules-expand, #rules-collapse').on('click', function () {
        var open = 'rules-expand' === this.id;
        $('.bf-rules-group').each(function () {
            fold($(this), open);
        });
    });

    $('#rules-search').on('input', function () {
        ruleFilter.words = this.value.toLowerCase().split(/\s+/).filter(Boolean);
        applyFilter();
    });
    $('.rules-state').on('click', function () {
        $('.rules-state').removeClass('active').attr('aria-pressed', 'false');
        $(this).addClass('active').attr('aria-pressed', 'true');
        ruleFilter.state = $(this).data('state');
        applyFilter();
    });
    $('#rules-moment').on('change', function () {
        ruleFilter.moment = this.value;
        applyFilter();
    });

    $('.bf-rules-row-toggle').on('change', toggleRule);
    $('.bf-rules-row-name').on('click', function (e) {
        if (paneShown() && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
            e.preventDefault();
            pick($(this).closest('.bf-rules-row'));
        }
    });
    if (paneShown() && $('.bf-rules-row').length > 0) {
        var again = $('.bf-rules-row[data-id="' + (saved && saved.picked) + '"]');
        if (0 === again.length) {
            pick($('.bf-rules-row').first());
        } else {
            // a moved rule can land in a folded group: show it, but keep the saved folds.
            var group = again.closest('.bf-rules-group');
            if (group.data('group') !== saved.group) {
                group.addClass('bf-rules-group-open');
                group.find('.bf-rules-group-title').attr('aria-expanded', 'true');
            }
            pick(again);
        }
    }
    pickSaved();

    $(document).on('click', '.move-group', moveRuleGroup);
    $(document).on('click', '.duplicate-rule', duplicateRule);
    $(document).on('click', '.test_rule_triggers', testRuleTriggers);
    $(document).on('change', '.bf-rules-detail-move', moveToGroup);
});
