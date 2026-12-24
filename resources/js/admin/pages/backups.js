/** A queued dump is being written: reload the list until it is done. */
const POLL_MS = 4000;

if (document.querySelector("[data-backups][data-pending]")) {
    setTimeout(() => location.reload(), POLL_MS);
}
