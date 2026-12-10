import { useEffect, useRef } from 'react';
import * as THREE from 'three';

export default function LoginHeroScene() {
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
        scene.fog = new THREE.Fog(0x1a1f1a, 8, 18);

        const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 100);
        camera.position.set(0, 0.1, 8.6);

        const renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        container.appendChild(renderer.domElement);

        const ambientLight = new THREE.AmbientLight(0xffffff, 2.0);
        const keyLight = new THREE.PointLight(0xd4e157, 28, 30, 2);
        keyLight.position.set(-3.2, 2.4, 4.2);

        const rimLight = new THREE.PointLight(0xa3b18a, 24, 30, 2);
        rimLight.position.set(3.5, -1.4, 5.6);

        const fillLight = new THREE.PointLight(0x4a5240, 10, 25, 2);
        fillLight.position.set(0, 3, 3);

        scene.add(ambientLight, keyLight, rimLight, fillLight);

        const world = new THREE.Group();
        scene.add(world);

        const whatsappGroup = new THREE.Group();
        whatsappGroup.position.set(-2.65, 0.65, 0);
        world.add(whatsappGroup);

        const bubbleMaterial = new THREE.MeshPhysicalMaterial({
            color: 0x4a5240,
            emissive: 0x2d3328,
            roughness: 0.15,
            metalness: 0.05,
            clearcoat: 1.0,
            clearcoatRoughness: 0.12,
        });

        const bubble = new THREE.Mesh(
            new THREE.SphereGeometry(1.22, 48, 48),
            bubbleMaterial,
        );
        bubble.scale.set(1, 0.94, 0.78);
        whatsappGroup.add(bubble);

        const tail = new THREE.Mesh(
            new THREE.ConeGeometry(0.28, 0.78, 24),
            bubbleMaterial,
        );
        tail.rotation.z = -0.92;
        tail.position.set(-0.72, -0.86, -0.02);
        whatsappGroup.add(tail);

        const phoneCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-0.36, -0.12, 0.36),
            new THREE.Vector3(-0.2, 0.34, 0.22),
            new THREE.Vector3(0.12, 0.42, 0.1),
            new THREE.Vector3(0.34, 0.08, -0.04),
            new THREE.Vector3(0.18, -0.22, -0.12),
            new THREE.Vector3(-0.12, -0.32, 0.08),
        ]);

        const handset = new THREE.Mesh(
            new THREE.TubeGeometry(phoneCurve, 72, 0.09, 14, false),
            new THREE.MeshStandardMaterial({
                color: 0xd4e157,
                emissive: 0x8a9a2a,
                roughness: 0.2,
                metalness: 0.1,
            }),
        );
        handset.rotation.z = -0.35;
        whatsappGroup.add(handset);

        const whatsappRing = new THREE.Mesh(
            new THREE.TorusGeometry(1.65, 0.05, 16, 120),
            new THREE.MeshBasicMaterial({
                color: 0xa3b18a,
                transparent: true,
                opacity: 0.72,
            }),
        );
        whatsappRing.rotation.x = 1.15;
        whatsappRing.rotation.y = -0.25;
        whatsappGroup.add(whatsappRing);

        const aiGroup = new THREE.Group();
        aiGroup.position.set(2.55, -0.2, 0);
        world.add(aiGroup);

        const coreMaterial = new THREE.MeshPhysicalMaterial({
            color: 0x1a1f1a,
            emissive: 0x4a5240,
            roughness: 0.2,
            metalness: 0.65,
            transmission: 0.1,
            thickness: 0.6,
            transparent: true,
            opacity: 0.94,
        });

        const aiCore = new THREE.Mesh(
            new THREE.IcosahedronGeometry(1.05, 1),
            coreMaterial,
        );
        aiGroup.add(aiCore);

        const aiWire = new THREE.LineSegments(
            new THREE.EdgesGeometry(new THREE.IcosahedronGeometry(1.28, 0)),
            new THREE.LineBasicMaterial({
                color: 0xd4e157,
                transparent: true,
                opacity: 0.65,
            }),
        );
        aiGroup.add(aiWire);

        const halo = new THREE.Mesh(
            new THREE.TorusKnotGeometry(1.42, 0.08, 180, 18, 2, 5),
            new THREE.MeshStandardMaterial({
                color: 0xa3b18a,
                emissive: 0x4a5240,
                roughness: 0.25,
                metalness: 0.4,
            }),
        );
        halo.rotation.x = 0.9;
        halo.rotation.y = 0.4;
        aiGroup.add(halo);

        const orbiters = new THREE.Group();
        aiGroup.add(orbiters);

        const orbGeometry = new THREE.SphereGeometry(0.1, 18, 18);
        const orbMaterial = new THREE.MeshStandardMaterial({
            color: 0xd4e157,
            emissive: 0xa3b18a,
            roughness: 0.2,
        });

        const orbiterNodes = Array.from({ length: 6 }, (_, index) => {
            const node = new THREE.Mesh(orbGeometry, orbMaterial);
            orbiters.add(node);

            return { node, angle: (index / 6) * Math.PI * 2 };
        });

        const streamCurve = new THREE.CubicBezierCurve3(
            new THREE.Vector3(-1.25, 0.05, 0),
            new THREE.Vector3(-0.2, 1.35, 0.85),
            new THREE.Vector3(0.65, -1.1, -0.65),
            new THREE.Vector3(1.82, 0.14, 0),
        );
        const streamPoints = streamCurve.getPoints(150);
        const streamGeometry = new THREE.BufferGeometry().setFromPoints(
            streamPoints,
        );
        const streamLine = new THREE.Line(
            streamGeometry,
            new THREE.LineBasicMaterial({
                color: 0xa3b18a,
                transparent: true,
                opacity: 0.45,
            }),
        );
        world.add(streamLine);

        const particleCount = 180;
        const particleGeometry = new THREE.BufferGeometry();
        const particlePositions = new Float32Array(particleCount * 3);
        const particleSeeds = Array.from(
            { length: particleCount },
            (_, i) => i / particleCount,
        );

        particleGeometry.setAttribute(
            'position',
            new THREE.BufferAttribute(particlePositions, 3),
        );

        const particles = new THREE.Points(
            particleGeometry,
            new THREE.PointsMaterial({
                color: 0xd4e157,
                size: 0.045,
                transparent: true,
                opacity: 0.92,
                blending: THREE.AdditiveBlending,
                depthWrite: false,
            }),
        );
        world.add(particles);

        const backdrop = new THREE.Mesh(
            new THREE.PlaneGeometry(18, 12, 1, 1),
            new THREE.MeshBasicMaterial({
                color: 0x2d3328,
                transparent: true,
                opacity: 0.14,
            }),
        );
        backdrop.position.set(0, 0, -3.2);
        scene.add(backdrop);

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
            const motion = reduceMotion ? 0.22 : 1;

            whatsappGroup.rotation.y = elapsed * 0.42 * motion;
            whatsappGroup.rotation.x = Math.sin(elapsed * 0.7) * 0.18 * motion;
            whatsappGroup.position.y =
                0.65 + Math.sin(elapsed * 1.2) * 0.16 * motion;
            whatsappRing.rotation.z = elapsed * 0.55 * motion;

            aiGroup.rotation.y = -elapsed * 0.36 * motion;
            aiGroup.rotation.x = Math.cos(elapsed * 0.54) * 0.12 * motion;
            aiGroup.position.y = -0.2 + Math.cos(elapsed * 0.9) * 0.18 * motion;
            aiCore.rotation.x = elapsed * 0.35 * motion;
            aiCore.rotation.z = elapsed * 0.28 * motion;
            aiWire.rotation.y = elapsed * 0.48 * motion;
            halo.rotation.z = elapsed * 0.64 * motion;

            orbiterNodes.forEach(({ node, angle }, index) => {
                const radius = 1.8 + Math.sin(elapsed * 1.1 + index) * 0.08;
                const theta = angle + elapsed * (0.65 + index * 0.02) * motion;
                node.position.set(
                    Math.cos(theta) * radius,
                    Math.sin(theta * 1.28) * 0.55,
                    Math.sin(theta) * 0.7,
                );
            });

            particleSeeds.forEach((seed, index) => {
                const t = (seed + elapsed * 0.09 * motion) % 1;
                const point = streamCurve.getPoint(t);
                const wobble = Math.sin(elapsed * 2.2 + seed * 14) * 0.06;
                const base = index * 3;

                particlePositions[base] = point.x;
                particlePositions[base + 1] = point.y + wobble;
                particlePositions[base + 2] =
                    point.z + Math.cos(seed * 10 + elapsed) * 0.05;
            });

            particleGeometry.attributes.position.needsUpdate = true;
            world.rotation.z = Math.sin(elapsed * 0.2) * 0.025 * motion;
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
            className="h-full min-h-[320px] w-full rounded-md border border-white/10 bg-transparent"
            aria-hidden="true"
        />
    );
}
