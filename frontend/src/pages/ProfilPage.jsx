import React, { useState } from 'react';
import { Save, UserRoundCog, UserRound, Mail, KeyRound, ShieldCheck, Eye, EyeOff } from 'lucide-react';
import { apiFetch } from '../api';
import { useToast } from '../components/Toast';

export default function ProfilPage({ user, onUpdateUser }) {
  const [nama, setNama] = useState(user?.nama || '');
  const [email, setEmail] = useState(user?.email || '');
  const [passwordBaru, setPasswordBaru] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [loading, setLoading] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmation, setShowConfirmation] = useState(false);
  const { showToast } = useToast();
  const isAdmin = user?.role === 'admin';
  const roleLabel = isAdmin ? 'Administrator' : 'Pengguna';
  const initials = (user?.nama || 'P').trim().charAt(0).toUpperCase();

  async function handleSubmit(e) {
    e.preventDefault();
    if (passwordBaru && passwordBaru.length < 8) {
      showToast('Password baru minimal 8 karakter.', 'error');
      return;
    }
    if (passwordBaru && passwordBaru !== konfirmasi) {
      showToast('Konfirmasi password baru tidak cocok.', 'error');
      return;
    }

    setLoading(true);
    try {
      const res = await apiFetch('auth.php?action=profil', {
        method: 'POST',
        body: JSON.stringify({
          nama,
          email,
          password_baru: passwordBaru,
        }),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal memperbarui profil.', 'error');
        return;
      }
      onUpdateUser(res.data.user);
      setPasswordBaru('');
      setKonfirmasi('');
      showToast('Profil akun berhasil diperbarui.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }

  return (
      <div className={`profile-user-page ${isAdmin ? 'profile-admin-page' : ''}`}>
        <div className="page-header">
          <div>
            <h2>Profil Akun</h2>
            <p>Perbarui nama tampilan, alamat email, atau password akun Anda.</p>
          </div>
        </div>

        <div className="profile-user-grid">
          <section className="profile-user-summary">
            <div className="profile-user-cover" />
            <div className="profile-user-avatar">{initials}</div>
            <span className="profile-user-role"><i />{roleLabel}</span>
            <div className="profile-user-identity">
              <strong>{user?.nama}</strong>
              <span>{user?.email}</span>
            </div>
            <div className="profile-user-facts">
              <div><span>Role Akun</span><strong>{roleLabel}</strong></div>
              <div><span>Status Akses</span><strong className="profile-user-active">Aktif</strong></div>
              <div><span>Metode SPK</span><strong className="profile-user-method">AHP &amp; TOPSIS</strong></div>
            </div>
          </section>

          <section className="profile-user-form-card">
            <div className="profile-user-card-header">
              <span className="profile-user-header-icon"><UserRoundCog size={17} /></span>
              <div>
                <strong>Informasi Akun ({roleLabel})</strong>
                <span>Kelola identitas tampilan dan keamanan kata sandi Anda.</span>
              </div>
              <span className="profile-user-role profile-user-role-header"><i />{roleLabel}</span>
            </div>

            <form onSubmit={handleSubmit}>
              <div className="profile-user-form-body">
                <div className="profile-user-fields">
                  <div className="form-group">
                    <label>Nama Lengkap</label>
                    <div className="profile-user-input-wrap">
                      <UserRound size={15} />
                      <input className="form-control" type="text" value={nama} onChange={(e) => setNama(e.target.value)} required />
                    </div>
                  </div>
                  <div className="form-group">
                    <label>Alamat Email</label>
                    <div className="profile-user-input-wrap">
                      <Mail size={15} />
                      <input className="form-control" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
                    </div>
                  </div>
                </div>

                <div className="profile-user-divider" />
                <h3 className="profile-user-security-title"><KeyRound size={15} />Keamanan Password</h3>

                <div className="form-group">
                  <label>Password Baru (Opsional)</label>
                  <div className="profile-user-input-wrap">
                    <KeyRound size={15} />
                    <input
                      className="form-control"
                      type={showPassword ? 'text' : 'password'}
                      placeholder="Kosongkan jika tidak ingin mengganti password"
                      value={passwordBaru}
                      onChange={(e) => setPasswordBaru(e.target.value)}
                      minLength={8}
                    />
                    <button type="button" className="profile-user-eye" onClick={() => setShowPassword((value) => !value)} aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}>
                      {showPassword ? <EyeOff size={15} /> : <Eye size={15} />}
                    </button>
                  </div>
                  <span className="form-hint">Minimal 8 karakter jika ingin mengubah password.</span>
                </div>

                <div className="form-group profile-user-confirm-group">
                  <label>Konfirmasi Password Baru</label>
                  <div className="profile-user-input-wrap">
                    <ShieldCheck size={15} />
                    <input
                      className="form-control"
                      type={showConfirmation ? 'text' : 'password'}
                      placeholder="Ulangi password baru"
                      value={konfirmasi}
                      onChange={(e) => setKonfirmasi(e.target.value)}
                      minLength={8}
                    />
                    <button type="button" className="profile-user-eye" onClick={() => setShowConfirmation((value) => !value)} aria-label={showConfirmation ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'}>
                      {showConfirmation ? <EyeOff size={15} /> : <Eye size={15} />}
                    </button>
                  </div>
                </div>
              </div>

              <div className="profile-user-form-footer">
                <span>Pastikan alamat email aktif untuk pemulihan akun.</span>
                <button type="submit" className="btn btn-primary" disabled={loading}>
                  <Save size={15} />
                  {loading ? 'Menyimpan...' : 'Simpan Perubahan'}
                </button>
              </div>
            </form>
          </section>
        </div>
      </div>
    );
}
