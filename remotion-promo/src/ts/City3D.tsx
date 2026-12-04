import { useThree } from "@react-three/fiber";
import { ThreeCanvas } from "@remotion/three";
import React, { useMemo } from "react";
import * as THREE from "three";
import { interpolate, random, useCurrentFrame, useVideoConfig } from "remotion";
import { clamp, T } from "./kit";

type B = { x: number; z: number; w: number; d: number; h: number; hot: boolean; beam: number };

const useBuildings = () =>
  useMemo(() => {
    const list: B[] = [];
    const N = 7;
    for (let i = -N; i <= N; i++) {
      for (let j = -N; j <= N; j++) {
        if (i % 4 === 0 || j % 4 === 0) continue; // streets
        const r = random(`b${i}_${j}`);
        const dist = Math.hypot(i, j);
        const h = 0.6 + r * (dist < 4 ? 5.5 : 3.2);
        list.push({
          x: i * 1.5,
          z: j * 1.5,
          w: 0.9 + random(`w${i}_${j}`) * 0.35,
          d: 0.9 + random(`d${i}_${j}`) * 0.35,
          h,
          hot: random(`hot${i}_${j}`) < 0.1,
          beam: random(`beam${i}_${j}`) < 0.28 ? random(`bs${i}_${j}`) : -1,
        });
      }
    }
    return list;
  }, []);

const CameraRig: React.FC = () => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const { camera } = useThree();
  const a = 0.5 + frame * 0.0032;
  const radius = interpolate(frame, [0, durationInFrames], [17, 12], clamp);
  const y = interpolate(frame, [0, durationInFrames], [7, 15], clamp);
  camera.position.set(Math.cos(a) * radius, y, Math.sin(a) * radius);
  camera.lookAt(0, 1.2, 0);
  return null;
};

const Building: React.FC<{ readonly b: B; readonly glow: number }> = ({ b, glow }) => {
  const geo = useMemo(() => new THREE.BoxGeometry(b.w, b.h, b.d), [b]);
  const edges = useMemo(() => new THREE.EdgesGeometry(geo), [geo]);
  return (
    <group position={[b.x, b.h / 2, b.z]}>
      <mesh geometry={geo}>
        <meshStandardMaterial color="#1e2632" emissive="#0b0f15" roughness={0.6} metalness={0.3} />
      </mesh>
      <lineSegments geometry={edges}>
        <lineBasicMaterial
          color={b.hot ? T.orange : "#9fb3cc"}
          transparent
          opacity={b.hot ? 0.55 + glow * 0.45 : 0.22}
        />
      </lineSegments>
    </group>
  );
};

/** Search beams: each rising light is one Google search. */
const Beam: React.FC<{ readonly b: B; readonly start: number }> = ({ b, start }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const s = start + b.beam * 3 * fps;
  const p = interpolate(frame, [s, s + 0.8 * fps], [0, 1], clamp);
  if (p <= 0) return null;
  const len = 9 * p;
  return (
    <group position={[b.x, b.h, b.z]}>
      <mesh position={[0, len / 2, 0]}>
        <cylinderGeometry args={[0.05, 0.05, len, 8]} />
        <meshBasicMaterial color={T.orange2} transparent opacity={0.75} blending={THREE.AdditiveBlending} />
      </mesh>
      <mesh position={[0, len, 0]}>
        <sphereGeometry args={[0.16, 12, 12]} />
        <meshBasicMaterial color="#fff2d6" transparent opacity={0.9} blending={THREE.AdditiveBlending} />
      </mesh>
    </group>
  );
};

export const City3D: React.FC<{ readonly beamsFrom: number }> = ({ beamsFrom }) => {
  const frame = useCurrentFrame();
  const { width, height } = useVideoConfig();
  const buildings = useBuildings();
  const glow = 0.5 + 0.5 * Math.sin(frame / 8);
  return (
    <ThreeCanvas width={width} height={height}>
      <color attach="background" args={[T.bg]} />
      <fog attach="fog" args={[T.bg, 14, 42]} />
      <CameraRig />
      <ambientLight intensity={0.5} />
      <directionalLight position={[8, 14, 6]} intensity={1.1} />
      <pointLight position={[0, 6, 0]} intensity={40} distance={20} color={T.orange} />
      <mesh rotation={[-Math.PI / 2, 0, 0]}>
        <planeGeometry args={[80, 80]} />
        <meshStandardMaterial color="#0d1117" />
      </mesh>
      <gridHelper args={[48, 32, "#ff9a1f", "#2a3340"]} position={[0, 0.01, 0]} />
      {buildings.map((b, i) => (
        <Building key={i} b={b} glow={glow} />
      ))}
      {buildings
        .filter((b) => b.beam >= 0)
        .map((b, i) => (
          <Beam key={i} b={b} start={beamsFrom} />
        ))}
    </ThreeCanvas>
  );
};
