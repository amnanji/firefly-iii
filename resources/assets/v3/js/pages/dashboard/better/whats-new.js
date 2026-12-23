// The "what's new" release notes dialog, as the upstream dashboard shows it.

import { Modal } from "bootstrap";
import i18next from "i18next";
import ReleaseNotes from "../../../api/system/release-notes.js";
import Post from "../../../api/preferences/post.js";
import { getVariables } from "../../../store/get-variables.js";

export default {
    verifyWhatsNewDialog() {
        // get config, then get preference.
        const version = document.head.querySelector('meta[name="x-firefly-iii-version"]').content;
        const whatsNewDialog = "wn_" + version;
        const lastTimeDialog = "lt_" + version;
        getVariables([whatsNewDialog, lastTimeDialog]).then((values) => {
            const shownWhatsNewDialog = true === values[whatsNewDialog];
            const lastShowTime = null === values[lastTimeDialog] ? 0 : parseInt(values[lastTimeDialog]) * 1000;
            let showNewFeatures = false;
            if (0 === lastShowTime && !shownWhatsNewDialog) {
                showNewFeatures = true;
            }
            if (!shownWhatsNewDialog && lastShowTime > 0) {
                const now = new Date().getTime();
                const diff = now - lastShowTime;
                const diffInDays = diff / (1000 * 60 * 60 * 24);
                if (diffInDays > 2) {
                    showNewFeatures = true;
                }
            }
            if (showNewFeatures) {
                this.showWhatsNewDialog(whatsNewDialog, lastTimeDialog);
            }
        });
    },
    showWhatsNewDialog(whatsNewDialog, lastTimeDialog) {
        new ReleaseNotes().get().then((notes) => {
            let releaseNotes = notes.data.release_notes;
            let version = notes.data.version;
            if (!version.startsWith("develop")) {
                version = "v" + version;
            }
            if (null === releaseNotes) {
                // console.log("Release notes are NULL");
                // mark as seen by submitting a preference.
                // TODO make a function.
                const now = parseInt(new Date().getTime() / 1000);
                new Post().post(whatsNewDialog, true);
                new Post().post(lastTimeDialog, now);
                window[whatsNewDialog] = true;
                window[lastTimeDialog] = now;
                window.store.set(whatsNewDialog, true);
                window.store.set(lastTimeDialog, now);
            }
            if (null !== releaseNotes) {
                let element = document.getElementById("releaseNotesModal");
                let modal = new Modal(element, {});
                element.querySelector(".modal-title").innerHTML = i18next.t("firefly.release_notes_title", {
                    version: version,
                });
                element.querySelector(".modal-body").innerHTML = releaseNotes;
                modal.show();
                element.addEventListener("hidden.bs.modal", function () {
                    let checkBox = document.getElementById("revisitCheckbox");
                    const revisit = !checkBox.checked;
                    const now = parseInt(new Date().getTime() / 1000);
                    new Post().post(whatsNewDialog, revisit);
                    new Post().post(lastTimeDialog, now);
                    window[whatsNewDialog] = revisit;
                    window[lastTimeDialog] = now;
                    window.store.set(whatsNewDialog, revisit);
                    window.store.set(lastTimeDialog, now);
                });
            }
        });
    },
};
