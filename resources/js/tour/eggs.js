const visitedStorageKey = "htl-os-visited-nodes";
const unlockedStorageKey = "htl-os-unlocked-eggs";

function readStoredList(key) {
    try {
        const raw = window.localStorage?.getItem(key);
        const parsed = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function writeStoredList(key, items) {
    try {
        window.localStorage?.setItem(key, JSON.stringify(items));
    } catch {
        // Ignore storage quota / private mode errors.
    }
}

export function createEggTracker({ onUnlock } = {}) {
    const visited = new Set(readStoredList(visitedStorageKey));
    const unlocked = new Set(readStoredList(unlockedStorageKey));
    let secretNodesByEgg = new Map();

    async function loadEggs() {
        try {
            const response = await fetch("/api/eggs");

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            const map = new Map();

            (payload.data ?? []).forEach((egg) => {
                if (egg?.name && egg?.reveal?.node) {
                    map.set(egg.reveal.node, egg.name);
                }
            });

            secretNodesByEgg = map;
        } catch {
            // Fail open on network issues only for non-secret nodes; secret map remains empty.
        }
    }

    function isNodeLocked(node) {
        if (!node?.name) {
            return false;
        }

        const eggName = secretNodesByEgg.get(node.name);

        return Boolean(eggName && !unlocked.has(eggName));
    }

    function showBunkerUnlock() {
        const banner = document.querySelector("#bunker-unlock");

        if (!banner) {
            return;
        }

        banner.hidden = false;
        window.setTimeout(() => {
            banner.hidden = true;
        }, 6000);
    }

    async function recordVisit(node) {
        if (!node?.name || visited.has(node.name)) {
            return;
        }

        visited.add(node.name);
        writeStoredList(visitedStorageKey, Array.from(visited));

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? "";
            const response = await fetch("/api/eggs/check", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({ visited: Array.from(visited) }),
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            let newlyUnlocked = false;

            (payload.unlocked ?? []).forEach((name) => {
                if (!unlocked.has(name)) {
                    unlocked.add(name);
                    newlyUnlocked = true;
                }
            });

            if (newlyUnlocked) {
                writeStoredList(unlockedStorageKey, Array.from(unlocked));
                showBunkerUnlock();
                onUnlock?.();
            }
        } catch {
            // Ignore transient network errors when checking eggs.
        }
    }

    return {
        loadEggs,
        isNodeLocked,
        recordVisit,
    };
}
