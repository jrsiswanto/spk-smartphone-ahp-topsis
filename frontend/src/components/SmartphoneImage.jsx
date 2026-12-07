import React, { useEffect, useId, useState } from 'react';
import { resolveBackendAsset } from '../api';

const PALETTES = [
  ['#0f172a', '#334155', '#38bdf8'],
  ['#172554', '#1d4ed8', '#93c5fd'],
  ['#064e3b', '#059669', '#6ee7b7'],
  ['#581c87', '#9333ea', '#d8b4fe'],
  ['#7c2d12', '#ea580c', '#fdba74'],
];

function paletteFor(brand = '') {
  const hash = [...brand].reduce((value, char) => value + char.charCodeAt(0), 0);
  return PALETTES[hash % PALETTES.length];
}

export default function SmartphoneImage({ brand, model, image, compact = false }) {
  const [back, frame, screen] = paletteFor(brand);
  const gradientId = useId().replace(/:/g, '');
  const [imageFailed, setImageFailed] = useState(false);
  const title = [brand, model].filter(Boolean).join(' ');

  useEffect(() => setImageFailed(false), [image]);

  return (
    <div className={`smartphone-visual${compact ? ' compact' : ''}`} role="img" aria-label={`Ilustrasi smartphone ${title}`}>
      {image && !imageFailed ? (
        <img src={resolveBackendAsset(image)} alt={`Foto ${title}`} onError={() => setImageFailed(true)} />
      ) : (
      <svg viewBox="0 0 260 180" aria-hidden="true" focusable="false">
        <defs>
          <linearGradient id={`${gradientId}-phone-screen`} x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stopColor={screen} />
            <stop offset="100%" stopColor={frame} />
          </linearGradient>
          <linearGradient id={`${gradientId}-phone-glow`} x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stopColor="#ffffff" stopOpacity="0.85" />
            <stop offset="100%" stopColor="#ffffff" stopOpacity="0.08" />
          </linearGradient>
        </defs>
        <ellipse cx="132" cy="158" rx="81" ry="10" fill="#0f172a" opacity="0.12" />
        <g transform="rotate(-13 92 93)">
          <rect x="48" y="24" width="78" height="130" rx="15" fill={back} />
          <rect x="52" y="28" width="70" height="122" rx="12" fill={frame} />
          <rect x="59" y="36" width="34" height="34" rx="10" fill="#0f172a" opacity="0.3" />
          <circle cx="70" cy="47" r="6" fill="#111827" stroke="#94a3b8" strokeWidth="2" />
          <circle cx="84" cy="59" r="6" fill="#111827" stroke="#94a3b8" strokeWidth="2" />
          <circle cx="70" cy="64" r="4" fill="#e2e8f0" opacity="0.9" />
          <path d="M99 41c8 19 8 61-1 93" fill="none" stroke="#fff" strokeOpacity=".22" strokeWidth="4" />
        </g>
        <g transform="rotate(10 164 91)">
          <rect x="123" y="18" width="78" height="136" rx="16" fill="#0f172a" opacity="0.13" />
          <rect x="120" y="14" width="78" height="136" rx="16" fill="#111827" />
          <rect x="124" y="18" width="70" height="128" rx="12" fill={`url(#${gradientId}-phone-screen)`} />
          <path d="M126 110c18-29 44-42 68-41v66h-68z" fill={`url(#${gradientId}-phone-glow)`} opacity="0.45" />
          <path d="M126 124c21-24 46-27 68-17v35h-68z" fill="#fff" opacity="0.18" />
          <rect x="148" y="23" width="22" height="5" rx="2.5" fill="#0f172a" opacity="0.8" />
          <circle cx="176" cy="25.5" r="2" fill="#0f172a" opacity="0.8" />
          <rect x="149" y="139" width="20" height="2" rx="1" fill="#fff" opacity="0.7" />
        </g>
      </svg>
      )}
    </div>
  );
}
