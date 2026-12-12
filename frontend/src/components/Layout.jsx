import React, { useState } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router-dom';
import {
  Smartphone,
  LayoutDashboard,
  Scale,
  Sparkles,
  BookOpen,
  History,
  User,
  SlidersHorizontal,
  Table2,
  Users,
  LogOut,
  Menu,
  X,
} from 'lucide-react';
import { apiFetch, clearSession } from '../api';
import { useToast } from './Toast';

const USER_MENU = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/ahp', label: 'Pembobotan AHP', icon: Scale },
  { to: '/rekomendasi', label: 'Cari Rekomendasi', icon: Sparkles },
  { to: '/katalog', label: 'Katalog Smartphone', icon: BookOpen },
  { to: '/riwayat', label: 'Riwayat Saya', icon: History },
  { to: '/profil', label: 'Profil Akun', icon: User },
];

const ADMIN_MENU = [
  { to: '/admin/dashboard', label: 'Dashboard Admin', icon: LayoutDashboard },
  { to: '/admin/kriteria', label: 'Data Kriteria', icon: SlidersHorizontal },
  { to: '/admin/smartphone', label: 'Data Smartphone', icon: Smartphone },
  { to: '/admin/nilai', label: 'Matriks Nilai', icon: Table2 },
  { to: '/admin/pengguna', label: 'Kelola Pengguna', icon: Users },
  { to: '/admin/riwayat', label: 'Rekap Riwayat', icon: History },
  { to: '/profil', label: 'Profil Admin', icon: User },
];

export default function Layout({ user, onLogout, children }) {
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const navigate = useNavigate();
  const location = useLocation();
  const { showToast } = useToast();

  const isAdmin = user?.role === 'admin';
  const menuItems = isAdmin ? ADMIN_MENU : USER_MENU;

  const activeItem = menuItems.find((m) => location.pathname.startsWith(m.to));
  const pageTitle = activeItem
    ? activeItem.label
    : location.pathname.includes('/langkah')
    ? 'Langkah Perhitungan TOPSIS'
    : 'SPK Smartphone AHP–TOPSIS';

  const initials = (user?.nama || 'U')
    .split(' ')
    .slice(0, 2)
    .map((w) => w[0]?.toUpperCase() || '')
    .join('');

  async function handleLogout() {
    try {
      await apiFetch('auth.php?action=logout', { method: 'POST' });
    } catch {
      // Tetap lanjut hapus sesi lokal
    }
    clearSession();
    onLogout();
    showToast('Anda telah keluar dari sistem.', 'info');
    navigate('/login');
  }

  return (
    <div className={`app-shell ${isAdmin ? 'admin-shell' : 'user-shell'}`}>
      {sidebarOpen && <div className="sidebar-backdrop" onClick={() => setSidebarOpen(false)} />}

      <aside className={`sidebar user-sidebar ${isAdmin ? 'admin-sidebar' : ''} ${sidebarOpen ? 'open' : ''}`}>
        <div className="sidebar-brand">
          <div className="sidebar-brand-icon">
            <Smartphone size={20} />
          </div>
          <div className="sidebar-brand-text">
            <h1>Smart<span className="user-brand-accent">Choice</span></h1>
            <span>Metode AHP &amp; TOPSIS</span>
          </div>
          <button
            className="menu-toggle-btn"
            style={{ marginLeft: 'auto', color: '#fff', borderColor: 'rgba(255,255,255,0.2)' }}
            onClick={() => setSidebarOpen(false)}
            aria-label="Tutup menu"
          >
            <X size={16} />
          </button>
        </div>

        <nav className="sidebar-nav">
          <div className="sidebar-section-label">
            {isAdmin ? 'Menu Administrator' : 'Menu Pengguna'}
          </div>
          {menuItems.map((item) => {
            const Icon = item.icon;
            return (
              <NavLink
                key={item.to}
                to={item.to}
                onClick={() => setSidebarOpen(false)}
                className={({ isActive }) => `sidebar-link ${isActive ? 'active' : ''}`}
              >
                <Icon size={17} />
                <span>{item.label}</span>
              </NavLink>
            );
          })}
        </nav>

        <div className="sidebar-footer user-sidebar-footer">
          <div className="user-role-card">
            <span>Role Aktif:</span>
            <strong className={isAdmin ? 'admin-role-card' : ''}><i />{isAdmin ? 'Administrator' : 'Pengguna'}</strong>
          </div>
        </div>
      </aside>

      <div className="main-area">
        <header className="topbar">
          <div className="topbar-left">
            <button
              className="menu-toggle-btn"
              onClick={() => setSidebarOpen(true)}
              aria-label="Buka menu"
            >
              <Menu size={18} />
            </button>
            <span className="topbar-title">{pageTitle}</span>
          </div>

          <div className="topbar-right">
            <div className="user-pill">
              <div className="user-avatar">{initials}</div>
              <div className="user-meta">
                <strong>{user?.nama}</strong>
                <span>{isAdmin ? 'Admin' : 'Pengguna'}</span>
              </div>
            </div>
            <button className="btn btn-sm btn-secondary" onClick={handleLogout} title="Keluar">
              <LogOut size={15} />
              <span>Logout</span>
            </button>
          </div>
        </header>

        <main className="page-content">{children}</main>
      </div>
    </div>
  );
}
