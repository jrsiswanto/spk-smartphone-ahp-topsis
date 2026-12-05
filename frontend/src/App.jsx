import React, { useState } from 'react';
import { Navigate, Route, Routes, Link } from 'react-router-dom';
import { ShieldAlert, FileQuestion, ArrowLeft } from 'lucide-react';
import { getStoredUser, getToken, setSession, updateStoredUser } from './api';
import { ToastProvider } from './components/Toast';
import ErrorBoundary from './components/ErrorBoundary';
import Layout from './components/Layout';

import { LoginPage, RegisterPage, ForgotPasswordPage, VerifyEmailPage } from './pages/AuthPages';
import ProfilPage from './pages/ProfilPage';

import UserDashboard from './pages/user/UserDashboard';
import AhpPage from './pages/user/AhpPage';
import TopsisPage from './pages/user/TopsisPage';
import LangkahPage from './pages/user/LangkahPage';
import KatalogPage from './pages/user/KatalogPage';
import RiwayatUserPage from './pages/user/RiwayatUserPage';

import AdminDashboard from './pages/admin/AdminDashboard';
import KriteriaAdmin from './pages/admin/KriteriaAdmin';
import SmartphoneAdmin from './pages/admin/SmartphoneAdmin';
import NilaiAdmin from './pages/admin/NilaiAdmin';
import PenggunaAdmin from './pages/admin/PenggunaAdmin';
import RiwayatAdmin from './pages/admin/RiwayatAdmin';

function ForbiddenPage({ user }) {
  const homePath = user?.role === 'admin' ? '/admin/dashboard' : '/dashboard';
  return (
    <div className="error-page">
      <ShieldAlert size={54} color="#dc2626" style={{ marginBottom: 12 }} />
      <div className="error-code danger">403</div>
      <h2>Akses Ditolak (403 Forbidden)</h2>
      <p>
        Anda tidak memiliki izin untuk membuka halaman ini. Halaman administrasi hanya dapat diakses
        oleh akun dengan peran <strong>Admin</strong>.
      </p>
      <Link to={homePath} className="btn btn-primary">
        <ArrowLeft size={16} />
        Kembali ke Dashboard
      </Link>
    </div>
  );
}

function NotFoundPage({ user }) {
  const homePath = !user ? '/login' : user.role === 'admin' ? '/admin/dashboard' : '/dashboard';
  return (
    <div className="error-page">
      <FileQuestion size={54} color="#2563eb" style={{ marginBottom: 12 }} />
      <div className="error-code">404</div>
      <h2>Halaman Tidak Ditemukan (404 Not Found)</h2>
      <p>Maaf, alamat halaman yang Anda tuju tidak tersedia atau telah dipindahkan.</p>
      <Link to={homePath} className="btn btn-primary">
        <ArrowLeft size={16} />
        Kembali ke Halaman Utama
      </Link>
    </div>
  );
}

function ProtectedRoute({ user, allowedRoles, onLogout, children }) {
  if (!user || !getToken()) {
    return <Navigate to="/login" replace />;
  }
  if (allowedRoles && !allowedRoles.includes(user.role)) {
    return (
      <Layout user={user} onLogout={onLogout}>
        <ForbiddenPage user={user} />
      </Layout>
    );
  }
  return (
    <Layout user={user} onLogout={onLogout}>
      <ErrorBoundary>{children}</ErrorBoundary>
    </Layout>
  );
}

export default function App() {
  const [user, setUser] = useState(() => (getToken() ? getStoredUser() : null));

  function handleLoginSuccess(token, userData) {
    setSession(token, userData);
    setUser(userData);
  }

  function handleUserUpdate(updated) {
    updateStoredUser(updated);
    setUser(updated);
  }

  function handleLogout() {
    setUser(null);
  }

  const defaultHome = !user
    ? '/login'
    : user.role === 'admin'
    ? '/admin/dashboard'
    : '/dashboard';

  return (
    <ToastProvider>
      <Routes>
        <Route path="/" element={<Navigate to={defaultHome} replace />} />

        {/* Rute Publik (Tamu) */}
        <Route
          path="/login"
          element={
            user ? <Navigate to={defaultHome} replace /> : <ErrorBoundary><LoginPage onLogin={handleLoginSuccess} /></ErrorBoundary>
          }
        />
        <Route
          path="/register"
          element={user ? <Navigate to={defaultHome} replace /> : <ErrorBoundary><RegisterPage /></ErrorBoundary>}
        />
        <Route
          path="/forgot-password"
          element={user ? <Navigate to={defaultHome} replace /> : <ErrorBoundary><ForgotPasswordPage /></ErrorBoundary>}
        />
        <Route path="/verify-email" element={<ErrorBoundary><VerifyEmailPage /></ErrorBoundary>} />

        {/* Rute Pengguna */}
        <Route
          path="/dashboard"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna']} onLogout={handleLogout}>
              <UserDashboard user={user} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/ahp"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna']} onLogout={handleLogout}>
              <AhpPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/rekomendasi"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna']} onLogout={handleLogout}>
              <TopsisPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/rekomendasi/:id/langkah"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna', 'admin']} onLogout={handleLogout}>
              <LangkahPage user={user} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/katalog"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna']} onLogout={handleLogout}>
              <KatalogPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/riwayat"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna']} onLogout={handleLogout}>
              <RiwayatUserPage />
            </ProtectedRoute>
          }
        />

        {/* Rute Admin */}
        <Route
          path="/admin/dashboard"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <AdminDashboard />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/kriteria"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <KriteriaAdmin />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/smartphone"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <SmartphoneAdmin />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/nilai"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <NilaiAdmin />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/pengguna"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <PenggunaAdmin currentAdmin={user} />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/riwayat"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <RiwayatAdmin />
            </ProtectedRoute>
          }
        />
        <Route
          path="/admin/*"
          element={
            <ProtectedRoute user={user} allowedRoles={['admin']} onLogout={handleLogout}>
              <NotFoundPage user={user} />
            </ProtectedRoute>
          }
        />

        {/* Profil (Admin & Pengguna) */}
        <Route
          path="/profil"
          element={
            <ProtectedRoute user={user} allowedRoles={['pengguna', 'admin']} onLogout={handleLogout}>
              <ProfilPage user={user} onUpdateUser={handleUserUpdate} />
            </ProtectedRoute>
          }
        />

        {/* Halaman 403 eksplisit & 404 */}
        <Route
          path="/403"
          element={
            user ? (
              <Layout user={user} onLogout={handleLogout}>
                <ForbiddenPage user={user} />
              </Layout>
            ) : (
              <ForbiddenPage user={null} />
            )
          }
        />
        <Route
          path="*"
          element={
            user ? (
              <Layout user={user} onLogout={handleLogout}>
                <NotFoundPage user={user} />
              </Layout>
            ) : (
              <NotFoundPage user={null} />
            )
          }
        />
      </Routes>
    </ToastProvider>
  );
}
