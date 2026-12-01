import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Smartphone, LogIn, UserPlus, KeyRound } from 'lucide-react';
import { apiFetch } from '../api';
import { useToast } from '../components/Toast';

export function LoginPage({ onLogin }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const { showToast } = useToast();

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await apiFetch('auth.php?action=login', {
        method: 'POST',
        body: JSON.stringify({ email, password }),
      });
      if (!res.success) {
        setError(res.message || 'Login gagal.');
        return;
      }
      onLogin(res.data.token, res.data.user);
      showToast(`Selamat datang, ${res.data.user.nama}!`, 'success');
      navigate(res.data.user.role === 'admin' ? '/admin/dashboard' : '/dashboard');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  function fillDemo(role) {
    if (role === 'admin') {
      setEmail('admin@spk.test');
      setPassword('admin123');
    } else {
      setEmail('user@spk.test');
      setPassword('user123');
    }
  }

  return (
    <div className="auth-wrapper">
      <div className="auth-card">
        <div className="auth-logo">
          <div className="auth-logo-icon">
            <Smartphone size={24} />
          </div>
          <div>
            <div style={{ fontWeight: 800, fontSize: 16 }}>SPK Smartphone</div>
            <div style={{ fontSize: 12, color: '#64748b' }}>Metode AHP – TOPSIS</div>
          </div>
        </div>

        <h2>Masuk ke Akun</h2>
        <p className="auth-subtitle">Silakan login untuk menggunakan Sistem Pendukung Keputusan.</p>

        {error && <div className="alert alert-danger">{error}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label>Email</label>
            <input
              type="email"
              className="form-control"
              placeholder="nama@email.com"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
            />
          </div>

          <div className="form-group">
            <label>Password</label>
            <input
              type="password"
              className="form-control"
              placeholder="Masukkan password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>

          <div style={{ textAlign: 'right', marginBottom: 16, fontSize: 13 }}>
            <Link to="/forgot-password">Lupa password?</Link>
          </div>

          <button type="submit" className="btn btn-primary" style={{ width: '100%' }} disabled={loading}>
            <LogIn size={16} />
            {loading ? 'Memproses...' : 'Login'}
          </button>
        </form>

        <div className="auth-demo-box">
          <div style={{ fontWeight: 600, marginBottom: 6, color: '#334155' }}>Akun Uji Cepat:</div>
          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <button type="button" className="btn btn-xs btn-secondary" onClick={() => fillDemo('user')}>
              Pengguna (user@spk.test)
            </button>
            <button type="button" className="btn btn-xs btn-secondary" onClick={() => fillDemo('admin')}>
              Admin (admin@spk.test)
            </button>
          </div>
        </div>

        <div className="auth-footer">
          Belum punya akun? <Link to="/register">Daftar di sini</Link>
        </div>
      </div>
    </div>
  );
}

export function RegisterPage() {
  const [nama, setNama] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const { showToast } = useToast();

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    if (password.length < 6) {
      setError('Password minimal terdiri dari 6 karakter.');
      return;
    }
    if (password !== konfirmasi) {
      setError('Konfirmasi password tidak cocok.');
      return;
    }
    setLoading(true);
    try {
      const res = await apiFetch('auth.php?action=register', {
        method: 'POST',
        body: JSON.stringify({ nama, email, password }),
      });
      if (!res.success) {
        setError(res.message || 'Registrasi gagal.');
        return;
      }
      showToast(res.message, 'success');
      navigate('/login');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="auth-wrapper">
      <div className="auth-card">
        <div className="auth-logo">
          <div className="auth-logo-icon">
            <Smartphone size={24} />
          </div>
          <div>
            <div style={{ fontWeight: 800, fontSize: 16 }}>SPK Smartphone</div>
            <div style={{ fontSize: 12, color: '#64748b' }}>Registrasi Pengguna Baru</div>
          </div>
        </div>

        <h2>Buat Akun Pengguna</h2>
        <p className="auth-subtitle">Daftar gratis untuk mencari rekomendasi smartphone terbaik.</p>

        {error && <div className="alert alert-danger">{error}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label>Nama Lengkap</label>
            <input
              type="text"
              className="form-control"
              placeholder="Contoh: Budi Santoso"
              value={nama}
              onChange={(e) => setNama(e.target.value)}
              required
            />
          </div>

          <div className="form-group">
            <label>Email</label>
            <input
              type="email"
              className="form-control"
              placeholder="budi@email.com"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
            />
          </div>

          <div className="form-group">
            <label>Password</label>
            <input
              type="password"
              className="form-control"
              placeholder="Minimal 6 karakter"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>

          <div className="form-group">
            <label>Konfirmasi Password</label>
            <input
              type="password"
              className="form-control"
              placeholder="Ulangi password"
              value={konfirmasi}
              onChange={(e) => setKonfirmasi(e.target.value)}
              required
            />
          </div>

          <button type="submit" className="btn btn-primary" style={{ width: '100%' }} disabled={loading}>
            <UserPlus size={16} />
            {loading ? 'Mendaftarkan...' : 'Daftar Sekarang'}
          </button>
        </form>

        <div className="auth-footer">
          Sudah punya akun? <Link to="/login">Kembali ke Login</Link>
        </div>
      </div>
    </div>
  );
}

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [passwordBaru, setPasswordBaru] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const { showToast } = useToast();

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    if (passwordBaru.length < 6) {
      setError('Password baru minimal 6 karakter.');
      return;
    }
    if (passwordBaru !== konfirmasi) {
      setError('Konfirmasi password baru tidak cocok.');
      return;
    }
    setLoading(true);
    try {
      const res = await apiFetch('auth.php?action=forgot', {
        method: 'POST',
        body: JSON.stringify({ email, password_baru: passwordBaru }),
      });
      if (!res.success) {
        setError(res.message || 'Gagal memperbarui password.');
        return;
      }
      showToast(res.message, 'success');
      navigate('/login');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="auth-wrapper">
      <div className="auth-card">
        <div className="auth-logo">
          <div className="auth-logo-icon">
            <KeyRound size={22} />
          </div>
          <div>
            <div style={{ fontWeight: 800, fontSize: 16 }}>Reset Password</div>
            <div style={{ fontSize: 12, color: '#64748b' }}>Pemulihan Akun SPK Smartphone</div>
          </div>
        </div>

        <h2>Lupa Password</h2>
        <p className="auth-subtitle">Masukkan email terdaftar Anda untuk mengatur password baru.</p>

        {error && <div className="alert alert-danger">{error}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label>Email Terdaftar</label>
            <input
              type="email"
              className="form-control"
              placeholder="user@spk.test"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
            />
          </div>

          <div className="form-group">
            <label>Password Baru</label>
            <input
              type="password"
              className="form-control"
              placeholder="Minimal 6 karakter"
              value={passwordBaru}
              onChange={(e) => setPasswordBaru(e.target.value)}
              required
            />
          </div>

          <div className="form-group">
            <label>Konfirmasi Password Baru</label>
            <input
              type="password"
              className="form-control"
              placeholder="Ulangi password baru"
              value={konfirmasi}
              onChange={(e) => setKonfirmasi(e.target.value)}
              required
            />
          </div>

          <button type="submit" className="btn btn-primary" style={{ width: '100%' }} disabled={loading}>
            <KeyRound size={16} />
            {loading ? 'Menyimpan...' : 'Perbarui Password'}
          </button>
        </form>

        <div className="auth-footer">
          Ingat password Anda? <Link to="/login">Kembali ke Login</Link>
        </div>
      </div>
    </div>
  );
}
