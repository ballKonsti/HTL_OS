import { createEggTracker } from "./tour/eggs";

const tourImage = document.querySelector("#tour-image");
const tourCacheKey = "htl-os-tour-nodes";

function setBootState({ progress, text, canStart }) {
    const bootProgress = document.querySelector("#boot-progress");
    const bootText = document.querySelector("#boot-text");
    const startTour = document.querySelector("#start-tour");

    if (bootProgress?.style) {
        bootProgress.style.width = `${progress}%`;
    }

    if (bootText) {
        bootText.textContent = text;
    }

    if (startTour) {
        startTour.disabled = !canStart;
        startTour.setAttribute("aria-disabled", String(!canStart));
    }
}

async function fetchTourNodes() {
    const response = await fetch("/api/nodes");

    if (!response.ok) {
        throw new Error("Die Nodes konnten nicht geladen werden.");
    }

    const payload = await response.json();

    return payload.data;
}

function loadBootScreen() {
    const startTour = document.querySelector("#start-tour");

    if (!startTour?.addEventListener) {
        return;
    }

    setBootState({
        progress: 15,
        text: "Rundgang wird vorbereitet …",
        canStart: false,
    });

    fetchTourNodes()
        .then((nodes) => {
            const startNode = nodes.find((node) => node.start);

            if (!startNode?.pic_url) {
                throw new Error("Im Admin ist noch kein Startbild festgelegt.");
            }

            window.sessionStorage?.setItem(tourCacheKey, JSON.stringify(nodes));
            setBootState({
                progress: 100,
                text: `${nodes.length} Bilder bereit.`,
                canStart: true,
            });
        })
        .catch((error) => {
            setBootState({ progress: 0, text: error.message, canStart: false });
        });

    startTour.addEventListener("click", () => {
        if (!startTour.disabled) {
            window.location.assign(startTour.dataset.tourUrl);
        }
    });
}

function loadTour() {
    if (!tourImage) {
        return;
    }

    const directionButtons = Array.from(
        document.querySelectorAll("[data-arrow], [data-tour-direction]"),
    );
    const status = document.querySelector("#tour-status");
    const location = document.querySelector("#hud-location");
    const hint = document.querySelector("#hud-hint");
    const enterPrompt = document.querySelector("#enter-prompt");
    const roomView = document.querySelector("#room-view");
    const roomClose = document.querySelector("#room-close");
    const roomName = document.querySelector("#room-name");
    const roomTeacherName = document.querySelector("#room-teacher-name");
    const roomTeacherImage = document.querySelector("#room-teacher-image");
    const roomDialogue = document.querySelector("#room-dialogue");
    const roomGallery = document.querySelector("#room-gallery");

    let currentNode;
    let navigationToken = 0;
    let nodesById;
    let touchStart;
    const maxCachedImages = 40;
    const decodedImages = new Map();
    const readyImages = new Set();
    const eggTracker = createEggTracker({
        onUnlock: () => {
            if (currentNode) {
                prefetchImagesAhead(currentNode);
                updateTourUi();
            }
        },
    });

    function showStatus(message) {
        if (status) {
            status.textContent = message;
        }
    }

    function nodeForDirection(node, direction) {
        const target = nodesById.get(Number(node[`${direction}_id`]));

        if (!target || eggTracker.isNodeLocked(target)) {
            return undefined;
        }

        return target;
    }

    function resolveImageUrl(url) {
        return new URL(url, window.location.href).href;
    }

    function preloadImage(url) {
        const imageUrl = resolveImageUrl(url);

        if (decodedImages.has(imageUrl)) {
            const existing = decodedImages.get(imageUrl);
            decodedImages.delete(imageUrl);
            decodedImages.set(imageUrl, existing);

            return existing;
        }

        if (decodedImages.size >= maxCachedImages) {
            const oldestUrl = decodedImages.keys().next().value;
            decodedImages.delete(oldestUrl);
            readyImages.delete(oldestUrl);
        }

        const image = new Image();
        image.src = imageUrl;

        const promise = image
            .decode()
            .catch(() => new Promise((resolve, reject) => {
                if (image.complete && image.naturalWidth > 0) {
                    resolve();

                    return;
                }

                image.addEventListener("load", () => resolve(), { once: true });
                image.addEventListener("error", () => reject(new Error("Image load failed")), { once: true });
            }))
            .then(() => {
                readyImages.add(imageUrl);

                return image;
            })
            .catch((error) => {
                decodedImages.delete(imageUrl);
                readyImages.delete(imageUrl);
                throw error;
            });

        decodedImages.set(imageUrl, promise);

        return promise;
    }

    function preloadChain(startNode, direction, count) {
        let node = startNode;
        const visitedNodeIds = new Set([Number(startNode.id)]);

        for (let index = 0; index < count; index++) {
            const nextNode = nodeForDirection(node, direction);

            if (!nextNode?.pic_url || visitedNodeIds.has(Number(nextNode.id))) {
                break;
            }

            preloadImage(nextNode.pic_url).catch(() => {});
            visitedNodeIds.add(Number(nextNode.id));
            node = nextNode;
        }
    }

    function prefetchImagesAhead(startNode) {
        preloadChain(startNode, "forward", 8);
        preloadChain(startNode, "back", 4);

        ["left", "right"].forEach((direction) => {
            const nextNode = nodeForDirection(startNode, direction);

            if (nextNode?.pic_url) {
                preloadImage(nextNode.pic_url).catch(() => {});
            }
        });
    }

    function updateTourUi() {
        directionButtons.forEach((button) => {
            const direction = button.dataset.arrow || button.dataset.tourDirection;
            const nextNode = nodeForDirection(currentNode, direction);
            const isAvailable = Boolean(nextNode?.pic_url);

            button.hidden = !isAvailable;
            button.disabled = !isAvailable;
            button.setAttribute?.("aria-disabled", String(!isAvailable));

            if (direction === "forward") {
                button.textContent = "↑ Geradeaus";
            }

            if (direction === "back") {
                button.textContent = "↓ Zurück";
            }
        });

        if (location) {
            location.textContent = currentNode.department || currentNode.name;
        }

        if (hint) {
            hint.textContent = currentNode.node_type === "room"
                ? "E drücken, um den Raum zu öffnen"
                : "Mausrad, Pfeiltasten oder W/A/S/D verwenden";
        }

        if (enterPrompt) {
            enterPrompt.hidden = currentNode.node_type !== "room";
        }
    }

    function updateCurrentNode(node, imageUrl) {
        tourImage.src = imageUrl;
        tourImage.alt = `Rundgang: ${node.name}`;
        currentNode = node;
        eggTracker.recordVisit(currentNode);
        prefetchImagesAhead(currentNode);
        updateTourUi();
    }

    async function moveToDirection(direction) {
        if (roomView?.open) {
            return;
        }

        const nextNode = nodeForDirection(currentNode, direction);

        if (!nextNode?.pic_url) {
            return;
        }

        const token = ++navigationToken;
        const imageUrl = resolveImageUrl(nextNode.pic_url);

        if (readyImages.has(imageUrl)) {
            updateCurrentNode(nextNode, imageUrl);
            showStatus("");

            return;
        }

        try {
            await preloadImage(imageUrl);

            if (token !== navigationToken) {
                return;
            }

            updateCurrentNode(nextNode, imageUrl);
            showStatus("");
        } catch (error) {
            if (token !== navigationToken) {
                return;
            }

            console.error("Das nächste Bild konnte nicht geladen werden.", error);
            showStatus("Dieses Bild konnte nicht geladen werden.");
        }
    }

    function openRoom() {
        if (currentNode.node_type !== "room" || !roomView?.showModal) {
            return;
        }

        roomName.textContent = currentNode.room_name || currentNode.name;
        roomTeacherName.textContent = currentNode.teacher_name || "Information folgt";
        roomDialogue.textContent = currentNode.dialogue_text || "Zu diesem Raum sind noch keine Informationen hinterlegt.";

        if (roomTeacherImage) {
            roomTeacherImage.hidden = !currentNode.teacher_image;
            roomTeacherImage.src = currentNode.teacher_image || "";
        }

        if (roomGallery) {
            roomGallery.replaceChildren();

            currentNode.project_images?.forEach((imageUrl, index) => {
                const image = document.createElement("img");
                image.src = imageUrl;
                image.alt = `Projektbild ${index + 1}`;
                image.className = "aspect-video w-full rounded-xl object-cover";
                roomGallery.append(image);
            });
        }

        roomView.showModal();
    }

    function closeRoom() {
        if (roomView?.open) {
            roomView.close();
        }
    }

    function moveWithScroll(event) {
        event.preventDefault();

        if (Math.abs(event.deltaY) >= 20) {
            moveToDirection(event.deltaY > 0 ? "forward" : "back");
        }
    }

    function moveWithKeyboard(event) {
        const key = event.key.toLowerCase();
        const directionByKey = {
            arrowdown: "forward",
            arrowup: "back",
            arrowleft: "left",
            arrowright: "right",
            w: "forward",
            s: "back",
            a: "left",
            d: "right",
        };
        const direction = directionByKey[key];

        if (direction) {
            event.preventDefault();
            moveToDirection(direction);
        }

        if (key === "e") {
            openRoom();
        }

        if (event.key === "Escape") {
            closeRoom();
        }
    }

    directionButtons.forEach((button) => {
        button.addEventListener("click", () => {
            moveToDirection(button.dataset.arrow || button.dataset.tourDirection);
        });
    });

    enterPrompt?.addEventListener?.("click", openRoom);
    roomClose?.addEventListener?.("click", closeRoom);
    window.addEventListener("wheel", moveWithScroll, { passive: false });
    window.addEventListener("keydown", moveWithKeyboard);
    document.addEventListener?.("touchstart", (event) => {
        touchStart = event.touches[0];
    }, { passive: true });
    document.addEventListener?.("touchend", (event) => {
        if (!touchStart) {
            return;
        }

        const touchEnd = event.changedTouches[0];
        const deltaX = touchEnd.clientX - touchStart.clientX;
        const deltaY = touchEnd.clientY - touchStart.clientY;
        touchStart = null;

        if (Math.max(Math.abs(deltaX), Math.abs(deltaY)) < 50) {
            return;
        }

        if (Math.abs(deltaX) > Math.abs(deltaY)) {
            moveToDirection(deltaX > 0 ? "left" : "right");

            return;
        }

        moveToDirection(deltaY < 0 ? "forward" : "back");
    }, { passive: true });

    async function getTourNodes() {
        const cachedNodes = window.sessionStorage?.getItem(tourCacheKey);

        if (cachedNodes) {
            try {
                return JSON.parse(cachedNodes);
            } catch {
                window.sessionStorage?.removeItem(tourCacheKey);
            }
        }

        return fetchTourNodes();
    }

    Promise.all([getTourNodes(), eggTracker.loadEggs()])
        .then(([nodes]) => {
            nodesById = new Map(nodes.map((node) => [Number(node.id), node]));
            const startNode = nodes.find((node) => node.start);

            if (!startNode?.pic_url) {
                throw new Error("Im Admin ist kein Startbild festgelegt.");
            }

            updateCurrentNode(startNode, startNode.pic_url);
        })
        .catch((error) => {
            console.error(error);
            showStatus(error.message);
        });
}

loadBootScreen();
loadTour();
