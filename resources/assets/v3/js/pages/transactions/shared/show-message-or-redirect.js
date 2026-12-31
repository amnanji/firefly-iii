/*
 * show-message-or-redirect.js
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

import i18next from "i18next";
import Tags from "bootstrap5-tags";

export function showMessageOrRedirectUser() {
    if (false === this.formStates.storedGroup) {
        console.warn("The transaction group is not yet stored, return and do nothing.");
        return;
    }
    if (false === this.formStates.storedAttachments) {
        console.warn("Attachment(s) is/are not yet stored, return and do nothing.");
        return;
    }
    if (false === this.formStates.storedLinks) {
        console.warn("The transaction link(s) is/are not yet stored, return and do nothing.");
        return;
    }
    // disable all messages:
    this.notifications.error.show = false;
    this.notifications.success.show = false;
    this.notifications.wait.show = false;

    if (this.formStates.returnHereButton) {
        this.formStates.isSubmitting = false;
        this.notifications.success.show = true;
        this.notifications.success.url = "transactions/show/" + parseInt(this.groupProperties.id);

        let title = this.groupProperties.title;
        if ("" === title || null === title) {
            title = this.entries[0].description;
        }

        // title depends on form role.
        if ("create" === this.formBehaviour.formType) {
            this.notifications.success.text = i18next.t("firefly.stored_journal_js", { description: title, interpolation: { escapeValue: false } });
        }
        if ("edit" === this.formBehaviour.formType) {
            this.notifications.success.text = i18next.t("firefly.updated_journal_js", { description: title, interpolation: { escapeValue: false } });
        }
        if ("edit" === this.formBehaviour.formType && true === this.formStates.saveAsNewButton) {
            this.groupProperties.title = null;
        }
        // reset the form.
        if (true === this.formStates.resetButton) {
            this.entries = [];
            this.activeSplit = 0;
            this.links = [];
            this.preparedLinks = [];

            // make sure tags is empty.
            document.querySelectorAll(".ac-tags").forEach(function (el) {
                Tags.getInstance(el).clear();
            });
            this.groupProperties.totalAmount = 0;
            this.addSplit();
            this.detectTransactionType();
        }

        return;
    }
    // go to the transaction itself, and leave the form out of the history.
    const message = "edit" === this.formBehaviour.formType && false === this.formStates.saveAsNewButton ? "updated" : "created";
    const id = parseInt(this.groupProperties.id);
    window.ff3History.finish("transactions/show/" + id + "?transaction_group_id=" + id + "&message=" + message);
}
