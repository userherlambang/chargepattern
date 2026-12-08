import React, { Component, Suspense, useEffect, useRef, useState } from 'react';
import * as THREE from 'three';
import { Canvas, useFrame, useThree } from '@react-three/fiber';
import { ContactShadows, Environment, Lightformer, useProgress } from '@react-three/drei';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { RotateCw, Eye, RefreshCw } from 'lucide-react';
import TeslaModelFBX from './TeslaModelFBX';

gsap.registerPlugin(ScrollTrigger);

class WebGLErrorBoundary extends Component {
  constructor(props) {
    super(props);
    this.state = { hasError: false };
  }
  static getDerivedStateFromError() {
    return { hasError: true };
  }
  render() {
    if (this.state.hasError) {
      return null;
    }
    return this.props.children;
  }
}

function getDefaultModelUrl() {
  if (typeof window !== 'undefined' && window.__CP_CONFIG__?.modelUrl) {
    return window.__CP_CONFIG__.modelUrl;
  }
  return './models/tesla-model-x.fbx';
}

const CAMERA_PRESETS = {
  scroll: { label: 'Auto Scroll' },
  hero34: { label: '3/4 View', rotY: -0.68, camY: 1.38, camZ: 6.3, scaleMul: 1.05 },
  side: { label: 'Samping', rotY: Math.PI / 2, camY: 1.15, camZ: 6.5, scaleMul: 1.0 },
  front: { label: 'Depan', rotY: 0, camY: 1.1, camZ: 6.2, scaleMul: 1.05 },
  top: { label: 'Atas', rotY: -0.45, camY: 4.8, camZ: 5.2, scaleMul: 0.95 }
};

function FuturisticEnergyFloor() {
  const ring1Ref = useRef(null);
  const ring2Ref = useRef(null);

  useFrame((_, delta) => {
    if (ring1Ref.current) ring1Ref.current.rotation.z += delta * 0.22;
    if (ring2Ref.current) ring2Ref.current.rotation.z -= delta * 0.14;
  });

  return (
    <group position={[0, -0.02, 0]}>
      <mesh ref={ring1Ref} rotation={[-Math.PI / 2, 0, 0]} position={[0, 0.015, 0]}>
        <ringGeometry args={[2.35, 2.52, 72]} />
        <meshBasicMaterial color="#22d3ee" transparent opacity={0.65} side={THREE.DoubleSide} />
      </mesh>
      <mesh ref={ring2Ref} rotation={[-Math.PI / 2, 0, 0]} position={[0, 0.008, 0]}>
        <ringGeometry args={[2.82, 2.9, 72]} />
        <meshBasicMaterial color="#38bdf8" transparent opacity={0.4} side={THREE.DoubleSide} />
      </mesh>
      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, 0, 0]}>
        <circleGeometry args={[3.5, 56]} />
        <meshBasicMaterial color="#07193d" transparent opacity={0.55} />
      </mesh>
    </group>
  );
}

function TeslaSceneRig({ modelUrl, isMobile, interactionRef, autoSpin, preset }) {
  const carGroupRef = useRef(null);
  const pointerRef = useRef({ x: 0, y: 0 });
  const spinOffsetRef = useRef(0);
  const { camera } = useThree();

  const rigRef = useRef({
    carX: isMobile ? 0 : 1.48,
    carY: isMobile ? -0.45 : -0.76,
    carZ: 0,
    rotY: -0.68,
    scale: isMobile ? 0.78 : 1.15,
    camX: 0,
    camY: 1.38,
    camZ: isMobile ? 7.6 : 6.45,
    lookY: 0.2
  });

  useEffect(() => {
    const onPointerMove = (e) => {
      pointerRef.current.x = (e.clientX / window.innerWidth) * 2 - 1;
      pointerRef.current.y = -(e.clientY / window.innerHeight) * 2 + 1;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    return () => window.removeEventListener('pointermove', onPointerMove);
  }, []);

  useEffect(() => {
    const rig = rigRef.current;
    rig.carX = isMobile ? 0 : 1.48;
    rig.carY = isMobile ? -0.45 : -0.76;
    rig.carZ = 0;
    rig.rotY = -0.68;
    rig.scale = isMobile ? 0.78 : 1.15;
    rig.camX = 0;
    rig.camY = 1.38;
    rig.camZ = isMobile ? 7.6 : 6.45;
    rig.lookY = 0.2;

    const ctx = gsap.context(() => {
      // 1. Hero -> Statistics: mobil berputar perlahan & tetap besar jelas
      if (document.getElementById('statistics')) {
        gsap.to(rig, {
          rotY: 1.15,
          carX: isMobile ? 0 : 1.05,
          carY: -0.82,
          scale: isMobile ? 0.68 : 0.96,
          camY: 1.62,
          camZ: isMobile ? 8.2 : 7.35,
          ease: 'none',
          scrollTrigger: {
            trigger: '#statistics',
            start: 'top bottom',
            end: 'top top',
            scrub: 1.0
          }
        });
      }

      // 2. Showcase & Explore: mobil bergeser ke samping kiri & berubah skala
      if (document.getElementById('showcase')) {
        gsap.to(rig, {
          rotY: 2.5,
          carX: isMobile ? 0 : -1.95,
          carY: -0.92,
          scale: isMobile ? 0.58 : 0.85,
          camX: isMobile ? 0 : -0.25,
          camY: 1.75,
          camZ: isMobile ? 8.8 : 8.0,
          immediateRender: false,
          ease: 'none',
          scrollTrigger: {
            trigger: '#showcase',
            start: 'top bottom',
            end: 'top top',
            scrub: 1.0
          }
        });
      }

      // 3. Data Mining (Apriori & Recommendations): kamera menjauh dan mobil mengecil namun tetap terlihat jelas
      if (document.getElementById('apriori')) {
        gsap.to(rig, {
          rotY: 3.85,
          carX: isMobile ? 0 : 1.55,
          carY: -1.0,
          scale: isMobile ? 0.48 : 0.66,
          camX: 0,
          camY: 2.35,
          camZ: isMobile ? 10.6 : 9.8,
          lookY: -0.1,
          immediateRender: false,
          ease: 'none',
          scrollTrigger: {
            trigger: '#apriori',
            start: 'top bottom',
            end: 'center center',
            scrub: 1.15
          }
        });
      }
    });

    return () => ctx.revert();
  }, [isMobile]);

  useFrame((state, delta) => {
    const dt = Math.min(delta, 0.05);
    const rig = rigRef.current;

    if (autoSpin) {
      spinOffsetRef.current += dt * 0.42;
    }

    const activePreset = preset !== 'scroll' ? CAMERA_PRESETS[preset] : null;
    const baseRotY = activePreset ? activePreset.rotY : rig.rotY;
    const baseCamY = activePreset ? activePreset.camY : rig.camY;
    const baseCamZ = activePreset ? activePreset.camZ : rig.camZ;
    const baseScale = activePreset ? (isMobile ? 0.78 : 1.1) * activePreset.scaleMul : rig.scale;
    const baseCarX = activePreset ? (isMobile ? 0 : 1.35) : rig.carX;
    const baseCarY = activePreset ? -0.75 : rig.carY;

    if (carGroupRef.current) {
      const floatY = Math.sin(state.clock.elapsedTime * 1.15) * 0.03;
      const dragYaw = interactionRef.current.yaw || 0;
      const dragPitch = interactionRef.current.pitch || 0;
      const targetRotY = baseRotY + dragYaw + spinOffsetRef.current + pointerRef.current.x * 0.1;

      carGroupRef.current.position.x = THREE.MathUtils.damp(carGroupRef.current.position.x, baseCarX, 4.8, dt);
      carGroupRef.current.position.y = THREE.MathUtils.damp(carGroupRef.current.position.y, baseCarY + floatY, 4.8, dt);
      carGroupRef.current.position.z = THREE.MathUtils.damp(carGroupRef.current.position.z, rig.carZ, 4.8, dt);
      carGroupRef.current.rotation.y = THREE.MathUtils.damp(carGroupRef.current.rotation.y, targetRotY, 5.2, dt);
      carGroupRef.current.rotation.x = THREE.MathUtils.damp(carGroupRef.current.rotation.x, dragPitch, 5.2, dt);

      const s = THREE.MathUtils.damp(carGroupRef.current.scale.x, baseScale, 4.8, dt);
      carGroupRef.current.scale.setScalar(s);
    }

    const targetCamX = (activePreset ? 0 : rig.camX) + pointerRef.current.x * 0.25;
    const targetCamY = baseCamY + pointerRef.current.y * 0.14;
    camera.position.x = THREE.MathUtils.damp(camera.position.x, targetCamX, 4.2, dt);
    camera.position.y = THREE.MathUtils.damp(camera.position.y, targetCamY, 4.2, dt);
    camera.position.z = THREE.MathUtils.damp(camera.position.z, baseCamZ, 4.2, dt);
    camera.lookAt(0, rig.lookY, 0);
  });

  return (
    <>
      <color attach="background" args={['#030712']} />
      <fog attach="fog" args={['#030712', 26, 62]} />

      {/* Pencahayaan studio cerah agar kontur bodi & velg Tesla terlihat tajam di tiap scroll */}
      <ambientLight intensity={0.75} color="#bfdbfe" />
      <hemisphereLight args={['#60a5fa', '#020617', 0.95]} />
      <directionalLight
        position={[5, 9, 6]}
        intensity={3.1}
        color="#f0f9ff"
        castShadow
        shadow-mapSize-width={1024}
        shadow-mapSize-height={1024}
      />
      <directionalLight position={[-6, 4, -4]} intensity={1.8} color="#38bdf8" />
      <spotLight position={[-5, 5, 5]} angle={0.6} penumbra={0.8} intensity={3.8} color="#0ea5e9" />
      <spotLight position={[6, 4, -4]} angle={0.55} penumbra={0.85} intensity={3.4} color="#22d3ee" />
      <pointLight position={[0, 1.5, 3.5]} intensity={1.9} distance={12} color="#67e8f9" />

      {/* Studio Lightformers prosedural untuk kilau metallic clearcoat */}
      <Environment resolution={256}>
        <Lightformer form="rect" intensity={3.2} color="#e0f2fe" position={[0, 7, 0]} scale={[14, 4, 1]} rotation={[Math.PI / 2, 0, 0]} />
        <Lightformer form="rect" intensity={2.8} color="#38bdf8" position={[0, 5, -6]} scale={[14, 3, 1]} rotation={[Math.PI / 4, 0, 0]} />
        <Lightformer form="rect" intensity={2.4} color="#22d3ee" position={[-7, 3, 2]} scale={[10, 2.5, 1]} rotation={[0, Math.PI / 2, 0]} />
        <Lightformer form="rect" intensity={2.2} color="#f8fafc" position={[7, 3, 4]} scale={[8, 2.5, 1]} rotation={[0, -Math.PI / 2, 0]} />
      </Environment>

      <group ref={carGroupRef}>
        <Suspense fallback={null}>
          <TeslaModelFBX modelUrl={modelUrl} />
        </Suspense>
        <FuturisticEnergyFloor />
        <ContactShadows position={[0, 0.01, 0]} opacity={0.6} scale={12} blur={2.0} far={4} color="#020617" />
      </group>
    </>
  );
}

function ModelLoadIndicator() {
  const { active, progress } = useProgress();
  if (!active) return null;
  return (
    <div className="fixed bottom-20 left-6 z-40 glass-panel rounded-2xl px-4 py-2.5 flex items-center gap-3 text-xs text-cyan-200 pointer-events-none">
      <span className="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping" />
      <span className="font-mono">Memuat 3D Tesla ({Math.round(progress)}%)</span>
    </div>
  );
}

export default function Tesla3DStage({ interactionRef }) {
  const [isMobile, setIsMobile] = useState(() =>
    typeof window !== 'undefined' ? window.innerWidth < 1024 : false
  );
  const [autoSpin, setAutoSpin] = useState(false);
  const [preset, setPreset] = useState('scroll');
  const modelUrl = getDefaultModelUrl();

  useEffect(() => {
    const onResize = () => setIsMobile(window.innerWidth < 1024);
    window.addEventListener('resize', onResize, { passive: true });
    return () => window.removeEventListener('resize', onResize);
  }, []);

  const resetInteraction = () => {
    interactionRef.current.yaw = 0;
    interactionRef.current.pitch = 0;
    setAutoSpin(false);
    setPreset('scroll');
  };

  return (
    <WebGLErrorBoundary>
      <div className="fixed inset-0 z-0 pointer-events-none" aria-hidden="true">
        <Canvas
          shadows
          dpr={[1, 1.65]}
          camera={{ position: [0, 1.38, isMobile ? 7.6 : 6.45], fov: 42, near: 0.1, far: 80 }}
          gl={{ antialias: true, alpha: true, powerPreference: 'high-performance' }}
        >
          <TeslaSceneRig
            modelUrl={modelUrl}
            isMobile={isMobile}
            interactionRef={interactionRef}
            autoSpin={autoSpin}
            preset={preset}
          />
        </Canvas>
        {/* Vignette ringan di sisi kiri agar teks tetap terbaca tanpa meredupkan mobil 3D */}
        <div className="absolute inset-0 bg-gradient-to-r from-[#030712]/40 via-transparent to-transparent" />
      </div>

      {/* Interactive 3D HUD Controller (selalu aktif di semua posisi scroll) */}
      <div className="fixed bottom-4 left-4 z-40 flex flex-wrap items-center gap-1 max-w-[calc(100vw-5.5rem)] glass-panel rounded-2xl p-1.5 border border-sky-400/30 shadow-xl">
        <span className="px-2.5 py-1 text-[10.5px] font-mono uppercase tracking-wider text-cyan-300 flex items-center gap-1.5">
          <Eye className="w-3.5 h-3.5" />
          <span>3D View</span>
        </span>
        {Object.entries(CAMERA_PRESETS).map(([key, cfg]) => (
          <button
            key={key}
            type="button"
            onClick={() => setPreset(key)}
            className={`px-2.5 py-1 rounded-xl text-[11px] font-semibold transition-colors ${
              preset === key
                ? 'bg-sky-500 text-slate-950 font-bold'
                : 'text-slate-300 hover:text-white hover:bg-white/5'
            }`}
          >
            {cfg.label}
          </button>
        ))}
        <button
          type="button"
          onClick={() => setAutoSpin((v) => !v)}
          className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[11px] font-semibold transition-colors ${
            autoSpin
              ? 'bg-cyan-400/25 text-cyan-200 border border-cyan-300/40'
              : 'text-slate-300 hover:text-white hover:bg-white/5'
          }`}
          title="Putar 3D otomatis"
        >
          <RotateCw className={`w-3 h-3 ${autoSpin ? 'animate-spin' : ''}`} />
          <span>Spin</span>
        </button>
        <button
          type="button"
          onClick={resetInteraction}
          className="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/5"
          title="Reset tampilan 3D"
        >
          <RefreshCw className="w-3.5 h-3.5" />
        </button>
      </div>

      <ModelLoadIndicator />
    </WebGLErrorBoundary>
  );
}
