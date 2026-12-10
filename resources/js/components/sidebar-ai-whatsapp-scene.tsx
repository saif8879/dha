import { useEffect, useRef } from 'react';
import * as THREE from 'three';

export function SidebarAiWhatsAppScene() {
    const containerRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        const container = containerRef.current;

        if (!container) {
            return;
        }

        const reduceMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 100);
        camera.position.set(0, 0.15, 7.6);

        const renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        container.appendChild(renderer.domElement);

        const ambientLight = new THREE.AmbientLight(0xffffff, 1.4);
        const greenLight = new THREE.PointLight(0x4ade80, 18, 22, 2);
        greenLight.position.set(-2.4, 1.8, 3.4);

        const blueLight = new THREE.PointLight(0x38bdf8, 14, 20, 2);
        blueLight.position.set(2.6, -1.2, 3.8);

        scene.add(ambientLight, greenLight, blueLight);

        const world = new THREE.Group();
        scene.add(world);

        const whatsappMaterial = new THREE.MeshPhysicalMaterial({
            color: 0x22c55e,
            emissive: 0x14532d,
            roughness: 0.2,
            metalness: 0.04,
            clearcoat: 0.85,
            clearcoatRoughness: 0.18,
        });

        const bubble = new THREE.Mesh(
            new THREE.SphereGeometry(0.95, 36, 36),
            whatsappMaterial,
        );
        bubble.scale.set(1, 0.92, 0.72);
        bubble.position.set(-1.65, 0.4, 0);
        world.add(bubble);

        const tail = new THREE.Mesh(
            new THREE.ConeGeometry(0.2, 0.5, 22),
            whatsappMaterial,
        );
        tail.rotation.z = -0.9;
        tail.position.set(-2.15, -0.2, 0);
        world.add(tail);

        const aiCore = new THREE.Mesh(
            new THREE.IcosahedronGeometry(0.86, 0),
            new THREE.MeshPhysicalMaterial({
                color: 0x0f172a,
                emissive: 0x0f766e,
                roughness: 0.28,
                metalness: 0.72,
            }),
        );
        aiCore.position.set(1.75, -0.2, 0);
        world.add(aiCore);

        const aiWire = new THREE.LineSegments(
            new THREE.EdgesGeometry(new THREE.IcosahedronGeometry(1.08, 0)),
            new THREE.LineBasicMaterial({
                color: 0xa7f3d0,
                transparent: true,
                opacity: 0.65,
            }),
        );
        aiWire.position.copy(aiCore.position);
        world.add(aiWire);

        const streamCurve = new THREE.CubicBezierCurve3(
            new THREE.Vector3(-0.8, 0.22, 0),
            new THREE.Vector3(-0.2, 0.92, 0.5),
            new THREE.Vector3(0.6, -0.85, -0.45),
            new THREE.Vector3(1.05, -0.12, 0),
        );

        const streamLine = new THREE.Line(
            new THREE.BufferGeometry().setFromPoints(
                streamCurve.getPoints(120),
            ),
            new THREE.LineBasicMaterial({
                color: 0xd1fae5,
                transparent: true,
                opacity: 0.42,
            }),
        );
        world.add(streamLine);

        const particleCount = 56;
        const particlePositions = new Float32Array(particleCount * 3);
        const particleSeeds = Array.from(
            { length: particleCount },
            (_, i) => i / particleCount,
        );
        const particleGeometry = new THREE.BufferGeometry();
        particleGeometry.setAttribute(
            'position',
            new THREE.BufferAttribute(particlePositions, 3),
        );

        const particles = new THREE.Points(
            particleGeometry,
            new THREE.PointsMaterial({
                color: 0xf0fdf4,
                size: 0.05,
                transparent: true,
                opacity: 0.95,
                blending: THREE.AdditiveBlending,
                depthWrite: false,
            }),
        );
        world.add(particles);

        const halo = new THREE.Mesh(
            new THREE.TorusGeometry(1.32, 0.04, 12, 100),
            new THREE.MeshBasicMaterial({
                color: 0x34d399,
                transparent: true,
                opacity: 0.35,
            }),
        );
        halo.rotation.x = 1.05;
        halo.rotation.y = -0.25;
        halo.position.set(0.15, 0.08, -0.35);
        world.add(halo);

        const clock = new THREE.Clock();
        const setSize = () => {
            const { clientWidth, clientHeight } = container;
            camera.aspect = clientWidth / Math.max(clientHeight, 1);
            camera.updateProjectionMatrix();
            renderer.setSize(clientWidth, clientHeight, false);
        };

        const resizeObserver = new ResizeObserver(setSize);
        resizeObserver.observe(container);
        setSize();

        let frameId = 0;

        const renderFrame = () => {
            const elapsed = clock.getElapsedTime();
            const motion = reduceMotion ? 0.2 : 1;

            bubble.position.y = 0.4 + Math.sin(elapsed * 1.1) * 0.12 * motion;
            bubble.rotation.y = elapsed * 0.42 * motion;

            aiCore.position.y = -0.2 + Math.cos(elapsed * 0.95) * 0.14 * motion;
            aiCore.rotation.x = elapsed * 0.34 * motion;
            aiCore.rotation.y = elapsed * 0.28 * motion;

            aiWire.position.copy(aiCore.position);
            aiWire.rotation.x = aiCore.rotation.x;
            aiWire.rotation.y = aiCore.rotation.y + elapsed * 0.12 * motion;

            halo.rotation.z = elapsed * 0.4 * motion;

            particleSeeds.forEach((seed, index) => {
                const t = (seed + elapsed * 0.12 * motion) % 1;
                const point = streamCurve.getPoint(t);
                const base = index * 3;
                particlePositions[base] = point.x;
                particlePositions[base + 1] =
                    point.y + Math.sin(elapsed * 2 + seed * 10) * 0.04;
                particlePositions[base + 2] =
                    point.z + Math.cos(elapsed + seed * 12) * 0.03;
            });

            particleGeometry.attributes.position.needsUpdate = true;
            world.rotation.z = Math.sin(elapsed * 0.24) * 0.04 * motion;
            renderer.render(scene, camera);
            frameId = window.requestAnimationFrame(renderFrame);
        };

        renderFrame();

        return () => {
            window.cancelAnimationFrame(frameId);
            resizeObserver.disconnect();
            renderer.dispose();
            scene.traverse((object: THREE.Object3D) => {
                if (!(
                    object instanceof THREE.Mesh ||
                    object instanceof THREE.Line ||
                    object instanceof THREE.Points
                )) {
                    return;
                }

                object.geometry?.dispose();

                if (Array.isArray(object.material)) {
                    object.material.forEach((material: THREE.Material) =>
                        material.dispose(),
                    );

                    return;
                }

                object.material?.dispose();
            });
            container.removeChild(renderer.domElement);
        };
    }, []);

    return (
        <div
            ref={containerRef}
            className="h-36 w-full rounded-md"
            aria-hidden="true"
        />
    );
}
