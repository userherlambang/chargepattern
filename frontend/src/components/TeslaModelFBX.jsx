import React, { useMemo } from 'react';
import * as THREE from 'three';
import { useFBX } from '@react-three/drei';

function upgradeMaterial(mat) {
  if (!mat) return mat;
  const name = (mat.name || '').toLowerCase();

  // Pertahankan tekstur asli (map, normalMap, dll.) dan tingkatkan ke MeshPhysicalMaterial
  // agar bereaksi terhadap Environment studio & electric-blue rim lighting.
  const baseParams = {
    name: mat.name,
    map: mat.map || null,
    normalMap: mat.normalMap || null,
    alphaMap: mat.alphaMap || null,
    transparent: Boolean(mat.transparent),
    opacity: typeof mat.opacity === 'number' ? mat.opacity : 1,
    side: mat.side ?? THREE.FrontSide
  };

  if (name.includes('emision') || name.includes('emission') || name.includes('light')) {
    return new THREE.MeshStandardMaterial({
      ...baseParams,
      color: new THREE.Color('#e0f2fe'),
      emissive: new THREE.Color('#67e8f9'),
      emissiveIntensity: 2.1,
      roughness: 0.2,
      metalness: 0.1,
      envMapIntensity: 1.5
    });
  }

  if (name.includes('window') || name.includes('glass')) {
    return new THREE.MeshPhysicalMaterial({
      ...baseParams,
      color: new THREE.Color(name.includes('window') ? '#0f172a' : '#bae6fd'),
      metalness: 0.88,
      roughness: 0.08,
      clearcoat: 1.0,
      clearcoatRoughness: 0.06,
      envMapIntensity: 3.0,
      transparent: name.includes('glass'),
      opacity: name.includes('glass') ? 0.55 : 1
    });
  }

  if (name.includes('metal')) {
    return new THREE.MeshStandardMaterial({
      ...baseParams,
      color: new THREE.Color('#cbd5e1'),
      metalness: 0.92,
      roughness: 0.18,
      envMapIntensity: 2.6
    });
  }

  if (name.includes('ruber') || name.includes('rubber') || name.includes('tire')) {
    return new THREE.MeshStandardMaterial({
      ...baseParams,
      color: new THREE.Color('#1e293b'),
      metalness: 0.15,
      roughness: 0.72,
      envMapIntensity: 1.35
    });
  }

  // Cat bodi utama ("Car test"): pertahankan tekstur asli + beri pantulan clearcoat electric sapphire
  const origColor = mat.color ? mat.color.clone() : new THREE.Color('#1d4ed8');
  if (origColor.r + origColor.g + origColor.b < 0.65) {
    origColor.lerp(new THREE.Color('#1d4ed8'), 0.62);
  }

  return new THREE.MeshPhysicalMaterial({
    ...baseParams,
    color: origColor,
    metalness: 0.72,
    roughness: 0.22,
    clearcoat: 1.0,
    clearcoatRoughness: 0.1,
    envMapIntensity: 2.8
  });
}

export default function TeslaModelFBX({ modelUrl }) {
  const fbx = useFBX(modelUrl);

  const normalized = useMemo(() => {
    const clone = fbx.clone(true);

    // Hitung bounding box asli model FBX agar posisi & skala selalu presisi
    clone.updateMatrixWorld(true);
    const box = new THREE.Box3().setFromObject(clone);
    const size = box.getSize(new THREE.Vector3());
    const center = box.getCenter(new THREE.Vector3());
    const maxDim = Math.max(size.x, size.y, size.z) || 1;
    const normScale = 4.8 / maxDim;

    clone.traverse((child) => {
      if (child.isMesh) {
        child.castShadow = true;
        child.receiveShadow = true;
        if (Array.isArray(child.material)) {
          child.material = child.material.map((m) => upgradeMaterial(m));
        } else if (child.material) {
          child.material = upgradeMaterial(child.material);
        }
      }
    });

    return {
      object: clone,
      scale: normScale,
      offsetX: -center.x * normScale,
      offsetY: -box.min.y * normScale,
      offsetZ: -center.z * normScale
    };
  }, [fbx]);

  return (
    <group position={[normalized.offsetX, normalized.offsetY, normalized.offsetZ]} scale={normalized.scale}>
      <primitive object={normalized.object} />
    </group>
  );
}
