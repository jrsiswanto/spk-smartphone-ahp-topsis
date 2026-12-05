import React, { useState } from 'react';
import { Save, UserCheck } from 'lucide-react';
import { apiFetch } from '../api';
import { useToast } from '../components/Toast';

export default function ProfilPage({ user, onUpdateUser }) {
  const [nama, setNama] = useState(user?.nama || '');
  const [email, setEmail] = useState(user?.email || '');
  const [passwordBaru, setPasswordBaru] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [loading, setLoading] = useState(false);
  const { showToast } = useToast();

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
    <div>
      <div className="page-header">
        <div>
          <h2>Profil Akun</h2>
          <p>Perbarui nama tampilan, alamat email, atau password akun Anda.</p>
        </div>
      </div>

      <div className="card" style={{ maxWidth: 620 }}>
        <div className="card-header">
          <h3>
            <UserCheck size={18} /> Informasi Akun ({user?.role === 'admin' ? 'Administrator' : 'Pengguna'})
          </h3>
          <span className={`badge ${user?.role === 'admin' ? 'badge-blue' : 'badge-green'}`}>
            {user?.role === 'admin' ? 'Admin' : 'Pengguna'}
          </span>
        </div>
        <div className="card-body">
          <form onSubmit={handleSubmit}>
            <div className="form-group">
              <label>Nama Lengkap</label>
              <input
                type="text"
                className="form-control"
                value={nama}
                onChange={(e) => setNama(e.target.value)}
                required
              />
            </div>

            <div className="form-group">
              <label>Alamat Email</label>
              <input
                type="email"
                className="form-control"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </div>

            <hr style={{ border: 0, borderTop: '1px solid #e2e8f0', margin: '18px 0' }} />

            <div className="form-group">
              <label>Password Baru (Opsional)</label>
              <input
                type="password"
                className="form-control"
                placeholder="Kosongkan jika tidak ingin mengganti password"
                value={passwordBaru}
                onChange={(e) => setPasswordBaru(e.target.value)}
                minLength={8}
              />
              <span className="form-hint">Minimal 8 karakter jika ingin mengubah password.</span>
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
              />
            </div>

            <button type="submit" className="btn btn-primary" disabled={loading}>
              <Save size={16} />
              {loading ? 'Menyimpan...' : 'Simpan Perubahan'}
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}
