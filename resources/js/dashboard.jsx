import React from 'react';
import { createRoot } from 'react-dom/client';
import GlassDashboard from './components/dashboard/GlassDashboard';

const mountNode = document.getElementById('react-dashboard-root');
if (mountNode) {
  let payload = {};
  const payloadEl = document.getElementById('dashboard-payload');
  if (payloadEl && payloadEl.textContent) {
    try {
      payload = JSON.parse(payloadEl.textContent);
    } catch (err) {
      console.error('Gagal mem-parse payload dashboard:', err);
    }
  }
  createRoot(mountNode).render(
    <React.StrictMode>
      <GlassDashboard payload={payload} />
    </React.StrictMode>
  );
}
