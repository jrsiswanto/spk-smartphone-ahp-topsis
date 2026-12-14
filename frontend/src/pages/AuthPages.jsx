import React, { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { Smartphone, LogIn, UserPlus, KeyRound, Mail, LockKeyhole, Eye, EyeOff } from 'lucide-react';
import { apiFetch } from '../api';
import { useToast } from '../components/Toast';

export function LoginPage({ onLogin }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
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
    <div className="auth-wrapper auth-login-wrapper">
      <div className="auth-card">
        <div className="auth-logo">
          <div className="auth-logo-icon">
            <Smartphone size={24} />
          </div>
          <div>
            <div className="auth-login-brand-name">SmartChoice</div>
            <div className="auth-login-brand-subtitle">Metode AHP &amp; TOPSIS</div>
          </div>
        </div>

        <h2>Masuk ke Akun</h2>
        <p className="auth-subtitle">Silakan login untuk menggunakan Sistem Pendukung Keputusan.</p>

        {error && <div className="alert alert-danger">{error}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label>Email</label>
            <div className="auth-login-input-wrap">
              <Mail size={15} />
              <input
                type="email"
                className="form-control"
                placeholder="nama@email.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </div>
          </div>

          <div className="form-group">
            <label>Password</label>
            <div className="auth-login-input-wrap">
              <LockKeyhole size={15} />
              <input
                type={showPassword ? 'text' : 'password'}
                className="form-control"
                placeholder="Masukkan password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />
              <button type="button" className="auth-login-eye" onClick={() => setShowPassword((value) => !value)} aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}>
                {showPassword ? <EyeOff size={15} /> : <Eye size={15} />}
              </button>
            </div>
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
          <div className="auth-login-demo-list">
            <button type="button" className="auth-login-demo-row" onClick={() => fillDemo('user')}>
              <span>Pengguna</span><small>user@spk.test</small>
            </button>
            <button type="button" className="auth-login-demo-row" onClick={() => fillDemo('admin')}>
              <span>Admin</span><small>admin@spk.test</small>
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
    if (password.length < 8) {
      setError('Password minimal terdiri dari 8 karakter.');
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
    <div className="auth-wrapper auth-register-wrapper">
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
              placeholder="Minimal 8 karakter"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              minLength={8}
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
              minLength={8}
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

export function VerifyEmailPage() {
  const [message, setMessage] = useState('Memverifikasi tautan akun...');
  const [ok, setOk] = useState(false);
  const [params] = useSearchParams();
  useEffect(() => {
    let active = true;
    const token = params.get('token');
    if (!token) { setMessage('Tautan aktivasi tidak memiliki token.'); return () => { active = false; }; }
    apiFetch(`auth.php?action=activate&token=${encodeURIComponent(token)}`)
      .then((res) => { if (active) { setOk(Boolean(res.success)); setMessage(res.message || 'Aktivasi selesai.'); } })
      .catch((err) => { if (active) setMessage(err.message); });
    return () => { active = false; };
  }, [params]);
  return <div className="auth-wrapper"><div className="auth-card"><h2>{ok ? 'Email Terverifikasi' : 'Verifikasi Email'}</h2><p className={ok ? 'alert alert-success' : 'alert alert-info'}>{message}</p><Link className="btn btn-primary" to="/login">Ke halaman login</Link></div></div>;
}

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [passwordBaru, setPasswordBaru] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [requestSent, setRequestSent] = useState(false);
  const [searchParams] = useSearchParams();
  const resetToken = searchParams.get('token') || '';
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const { showToast } = useToast();

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    if (resetToken) {
      if (passwordBaru.length < 8) {
        setError('Password baru minimal 8 karakter.');
        return;
      }
      if (passwordBaru !== konfirmasi) {
        setError('Konfirmasi password baru tidak cocok.');
        return;
      }
    }
    setLoading(true);
    try {
      const res = await apiFetch(resetToken ? 'auth.php?action=reset' : 'auth.php?action=forgot', {
        method: 'POST',
        body: JSON.stringify(
          resetToken ? { token: resetToken, password_baru: passwordBaru } : { email }
        ),
      });
      if (!res.success) {
        setError(res.message || 'Gagal memperbarui password.');
        return;
      }
      showToast(res.message, 'success');
      if (resetToken) navigate('/login');
      else setRequestSent(true);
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

        <h2>{resetToken ? 'Buat Password Baru' : 'Lupa Password'}</h2>
        <p className="auth-subtitle">
          {resetToken
            ? 'Tautan reset terverifikasi. Masukkan password baru minimal 8 karakter.'
            : 'Masukkan email terdaftar untuk menerima tautan verifikasi reset password.'}
        </p>

        {error && <div className="alert alert-danger">{error}</div>}

        {requestSent ? (
          <div className="alert alert-success">
            Jika email terdaftar, tautan reset sudah dikirim. Periksa inbox dan folder spam.
          </div>
        ) : (
          <form onSubmit={handleSubmit}>
            {!resetToken && (
              <div className="form-group">
                <label>Email Terdaftar</label>
                <input
                  type="email"
                  className="form-control"
                  placeholder="nama@email.com"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  required
                />
              </div>
            )}

            {resetToken && (
              <>
                <div className="form-group">
                  <label>Password Baru</label>
                  <input
                    type="password"
                    className="form-control"
                    placeholder="Minimal 8 karakter"
                    value={passwordBaru}
                    onChange={(e) => setPasswordBaru(e.target.value)}
                    minLength={8}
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
                    minLength={8}
                    required
                  />
                </div>
              </>
            )}

            <button type="submit" className="btn btn-primary" style={{ width: '100%' }} disabled={loading}>
              <KeyRound size={16} />
              {loading
                ? 'Memproses...'
                : resetToken
                ? 'Perbarui Password'
                : 'Kirim Tautan Reset'}
            </button>
          </form>
        )}

        <div className="auth-footer">
          Ingat password Anda? <Link to="/login">Kembali ke Login</Link>
        </div>
      </div>
    </div>
  );
}
