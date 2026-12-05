import * as THREE from "three";
import gsap from "gsap";
import { createEggTracker } from "./eggs";

const canvas = document.querySelector("#tour-canvas");

if (canvas) {
    const tourCacheKey = "htl-os-tour-nodes";
    const maxBitmaps = 16;
    const bitmapCache = new Map();
    const inFlightBitmaps = new Map();

    const directionButtons = Array.from(
        document.querySelectorAll("[data-arrow], [data-tour-direction]"),
    );
    const statusElement = document.querySelector("#tour-status");
    const locationElement = document.querySelector("#hud-location");
    const hintElement = document.querySelector("#hud-hint");
    const enterPrompt = document.querySelector("#enter-prompt");
    const stairwellMenu = document.querySelector("#stairwell-menu");
    const departmentButtons = Array.from(
        document.querySelectorAll("[data-department]"),
    );
    const roomView = document.querySelector("#room-view");
    const roomClose = document.querySelector("#room-close");
    const roomName = document.querySelector("#room-name");
    const roomTeacherName = document.querySelector("#room-teacher-name");
    const roomTeacherImage = document.querySelector("#room-teacher-image");
    const roomDialogue = document.querySelector("#room-dialogue");
    const roomGallery = document.querySelector("#room-gallery");

    const renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: true,
        powerPreference: "high-performance",
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(window.innerWidth, window.innerHeight, false);

    const scene = new THREE.Scene();
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 10);
    camera.position.z = 1;

    const geometry = new THREE.PlaneGeometry(2, 2);
    const baseMaterial = new THREE.MeshBasicMaterial({
        color: 0xffffff,
        transparent: true,
        opacity: 1,
    });
    const overlayMaterial = new THREE.MeshBasicMaterial({
        color: 0xffffff,
        transparent: true,
        opacity: 0,
    });

    const basePlane = new THREE.Mesh(geometry, baseMaterial);
    const overlayPlane = new THREE.Mesh(geometry, overlayMaterial);
    overlayPlane.position.z = 0.1;
    scene.add(basePlane, overlayPlane);

    let currentNode = null;
    let nodesById = new Map();
    let departmentEntryNodes = new Map();
    let isTransitioning = false;
    let touchStart = null;
    let animationFrameId = null;
    let currentTexture = null;
    let transitionTexture = null;

    const scheduleIdle = window.requestIdleCallback
        ? (callback) => window.requestIdleCallback(callback, { timeout: 600 })
        : (callback) => window.setTimeout(callback, 60);

    const eggTracker = createEggTracker({
        onUnlock: () => {
            if (currentNode) {
                schedulePrefetch(currentNode);
                updateUi();
            }
        },
    });

    function showStatus(message) {
        if (statusElement) {
            statusElement.textContent = message;
        }
    }

    function fitPlaneToImage(plane, width, height) {
        if (!width || !height) {
            return;
        }

        const viewportAspect = window.innerWidth / Math.max(window.innerHeight, 1);
        const imageAspect = width / height;

        if (viewportAspect > imageAspect) {
            plane.scale.set(1, viewportAspect / imageAspect, 1);
        } else {
            plane.scale.set(imageAspect / viewportAspect, 1, 1);
        }
    }

    function handleResize() {
        renderer.setSize(window.innerWidth, window.innerHeight, false);

        if (currentTexture?.image) {
            fitPlaneToImage(basePlane, currentTexture.image.width, currentTexture.image.height);
        }

        if (transitionTexture?.image) {
            fitPlaneToImage(overlayPlane, transitionTexture.image.width, transitionTexture.image.height);
        }
    }

    function resolveUrl(url) {
        return new URL(url, window.location.href).href;
    }

    async function loadBitmap(url) {
        const absoluteUrl = resolveUrl(url);

        if (bitmapCache.has(absoluteUrl)) {
            const bitmap = bitmapCache.get(absoluteUrl);
            bitmapCache.delete(absoluteUrl);
            bitmapCache.set(absoluteUrl, bitmap);

            return bitmap;
        }

        if (inFlightBitmaps.has(absoluteUrl)) {
            return inFlightBitmaps.get(absoluteUrl);
        }

        const promise = fetch(absoluteUrl)
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                return response.blob();
            })
            .then((blob) => createImageBitmap(blob))
            .then((bitmap) => {
                if (bitmapCache.size >= maxBitmaps) {
                    const oldestKey = bitmapCache.keys().next().value;
                    const oldestBitmap = bitmapCache.get(oldestKey);
                    bitmapCache.delete(oldestKey);
                    oldestBitmap?.close?.();
                }

                bitmapCache.set(absoluteUrl, bitmap);

                return bitmap;
            })
            .finally(() => {
                inFlightBitmaps.delete(absoluteUrl);
            });

        inFlightBitmaps.set(absoluteUrl, promise);

        return promise;
    }

    function nodeForDirection(node, direction) {
        const target = nodesById.get(Number(node?.[`${direction}_id`]));

        if (!target || eggTracker.isNodeLocked(target)) {
            return undefined;
        }

        return target;
    }

    function schedulePrefetch(startNode) {
        scheduleIdle(() => {
            let cursor = startNode;
            const visited = new Set([Number(startNode.id)]);

            for (let step = 0; step < 6; step++) {
                const next = nodeForDirection(cursor, "forward");

                if (!next?.pic_url || visited.has(Number(next.id))) {
                    break;
                }

                loadBitmap(next.pic_url).catch(() => {});
                visited.add(Number(next.id));
                cursor = next;
            }
        });

        scheduleIdle(() => {
            ["back", "left", "right"].forEach((direction) => {
                const neighbor = nodeForDirection(startNode, direction);

                if (neighbor?.pic_url) {
                    loadBitmap(neighbor.pic_url).catch(() => {});
                }
            });
        });
    }

    function createTextureFromBitmap(bitmap) {
        const texture = new THREE.Texture(bitmap);
        texture.colorSpace = THREE.SRGBColorSpace;
        texture.needsUpdate = true;
        texture.minFilter = THREE.LinearFilter;
        texture.magFilter = THREE.LinearFilter;

        return texture;
    }

    function updateUi() {
        directionButtons.forEach((button) => {
            const direction = button.dataset.arrow || button.dataset.tourDirection;
            const target = nodeForDirection(currentNode, direction);
            const available = Boolean(target?.pic_url);

            button.hidden = !available;
            button.disabled = !available;
            button.setAttribute?.("aria-disabled", String(!available));
        });

        if (locationElement) {
            locationElement.textContent = currentNode.department || currentNode.name;
        }

        if (hintElement) {
            hintElement.textContent = currentNode.node_type === "room"
                ? "E drücken, um den Raum zu öffnen"
                : "Mausrad, Pfeiltasten oder W/A/S/D verwenden";
        }

        if (enterPrompt) {
            enterPrompt.hidden = currentNode.node_type !== "room";
        }

        if (stairwellMenu) {
            stairwellMenu.hidden = currentNode.node_type !== "stairwell";
        }
    }

    async function transitionToNode(nextNode, { instant = false } = {}) {
        if (!nextNode?.pic_url || isTransitioning) {
            return;
        }

        isTransitioning = true;

        try {
            const bitmap = await loadBitmap(nextNode.pic_url);
            const nextTexture = createTextureFromBitmap(bitmap);

            if (instant || !currentTexture) {
                currentTexture?.dispose();
                currentTexture = nextTexture;
                baseMaterial.map = currentTexture;
                baseMaterial.needsUpdate = true;
                fitPlaneToImage(basePlane, bitmap.width, bitmap.height);
                overlayMaterial.opacity = 0;
            } else {
                transitionTexture?.dispose();
                transitionTexture = nextTexture;
                overlayMaterial.map = transitionTexture;
                overlayMaterial.opacity = 0;
                overlayMaterial.needsUpdate = true;
                fitPlaneToImage(overlayPlane, bitmap.width, bitmap.height);

                await new Promise((resolve) => {
                    gsap.to(overlayMaterial, {
                        opacity: 1,
                        duration: 0.4,
                        ease: "power2.out",
                        onComplete: resolve,
                    });
                });

                currentTexture?.dispose();
                currentTexture = transitionTexture;
                transitionTexture = null;
                baseMaterial.map = currentTexture;
                baseMaterial.needsUpdate = true;
                fitPlaneToImage(basePlane, bitmap.width, bitmap.height);
                overlayMaterial.map = null;
                overlayMaterial.opacity = 0;
                overlayMaterial.needsUpdate = true;
            }

            currentNode = nextNode;
            eggTracker.recordVisit(currentNode);
            schedulePrefetch(currentNode);
            updateUi();
            showStatus("");
        } catch (error) {
            console.error(error);
            showStatus("Dieses Bild konnte nicht geladen werden.");
        } finally {
            isTransitioning = false;
        }
    }

    function openRoom() {
        if (!currentNode || currentNode.node_type !== "room" || !roomView?.showModal) {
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

    function moveToDirection(direction) {
        if (roomView?.open || !currentNode) {
            return;
        }

        const nextNode = nodeForDirection(currentNode, direction);

        if (nextNode) {
            transitionToNode(nextNode);
        }
    }

    async function getTourNodes() {
        const cached = window.sessionStorage?.getItem(tourCacheKey);

        if (cached) {
            try {
                return JSON.parse(cached);
            } catch {
                window.sessionStorage?.removeItem(tourCacheKey);
            }
        }

        const response = await fetch("/api/nodes");

        if (!response.ok) {
            throw new Error("Die Nodes konnten nicht geladen werden.");
        }

        const payload = await response.json();
        window.sessionStorage?.setItem(tourCacheKey, JSON.stringify(payload.data));

        return payload.data;
    }

    function renderLoop() {
        renderer.render(scene, camera);
        animationFrameId = window.requestAnimationFrame(renderLoop);
    }

    function disposeResources() {
        if (animationFrameId !== null) {
            window.cancelAnimationFrame(animationFrameId);
        }

        currentTexture?.dispose();
        transitionTexture?.dispose();
        geometry.dispose();
        baseMaterial.dispose();
        overlayMaterial.dispose();

        bitmapCache.forEach((bitmap) => bitmap?.close?.());
        bitmapCache.clear();
        renderer.dispose();
    }

    directionButtons.forEach((button) => {
        button.addEventListener("click", () => {
            moveToDirection(button.dataset.arrow || button.dataset.tourDirection);
        });
    });

    departmentButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const target = departmentEntryNodes.get(button.dataset.department);

            if (target && !eggTracker.isNodeLocked(target)) {
                transitionToNode(target);
            }
        });
    });

    enterPrompt?.addEventListener?.("click", openRoom);
    roomClose?.addEventListener?.("click", closeRoom);
    window.addEventListener("resize", handleResize);
    window.addEventListener("pagehide", disposeResources);
    window.addEventListener("wheel", (event) => {
        event.preventDefault();

        if (Math.abs(event.deltaY) >= 20) {
            moveToDirection(event.deltaY > 0 ? "forward" : "back");
        }
    }, { passive: false });

    window.addEventListener("keydown", (event) => {
        const key = event.key.toLowerCase();
        const directionMap = {
            arrowdown: "forward",
            arrowup: "back",
            arrowleft: "left",
            arrowright: "right",
            w: "forward",
            s: "back",
            a: "left",
            d: "right",
        };

        if (directionMap[key]) {
            event.preventDefault();
            moveToDirection(directionMap[key]);
        } else if (key === "e") {
            openRoom();
        } else if (event.key === "Escape") {
            closeRoom();
        }
    });

    document.addEventListener("touchstart", (event) => {
        touchStart = event.touches[0];
    }, { passive: true });

    document.addEventListener("touchend", (event) => {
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
        } else {
            moveToDirection(deltaY < 0 ? "forward" : "back");
        }
    }, { passive: true });

    renderLoop();

    Promise.all([getTourNodes(), eggTracker.loadEggs()])
        .then(([nodes]) => {
            nodesById = new Map(nodes.map((node) => [Number(node.id), node]));

            nodes.forEach((node) => {
                if (node.department) {
                    const key = node.department.toLowerCase();

                    if (!departmentEntryNodes.has(key)) {
                        departmentEntryNodes.set(key, node);
                    }
                }
            });

            const startNode = nodes.find((node) => node.start) || nodes[0];

            if (!startNode?.pic_url) {
                throw new Error("Im Admin ist kein Startbild festgelegt.");
            }

            return transitionToNode(startNode, { instant: true });
        })
        .catch((error) => {
            console.error(error);
            showStatus(error.message);
        });
}
