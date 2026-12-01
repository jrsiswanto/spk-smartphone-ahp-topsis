import React, { useCallback, useEffect, useState } from 'react';
import {
  Users,
  Search,
  Power,
  KeyRound,
  Trash2,
  X,
} from 'lucide-react';
import { apiFetch, formatTanggal } from '../../api';
import { useToast } from '../../components/Toast';
import ModalHapus from '../../components/ModalHapus';

export default function PenggunaAdmin({ currentAdmin }) {
  const [list, setList] = useState([]);
  const [search, setSearch] = useState('');
  const [roleFilter, setRoleFilter] = useState('');
  const [loading, setLoading] = useState(true);

  const [resetTarget, setResetTarget] = useState(null);
  const [newPassword, setNewPassword] = useState('user123');
  const [submitting, setSubmitting] = useState(false);

  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);
  const { showToast } = useToast();

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.append('search', search.trim());
      if (roleFilter) params.append('role', roleFilter);

      const res = await apiFetch(`pengguna.php?${params.toString()}`);
      if (res.success) {
        setList(res.data || []);
      } else {
        showToast(res.message || 'Gagal memuat daftar pengguna.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [search, roleFilter, showToast]);

  useEffect(() => {
    const t = setTimeout(loadData, 200);
    return () => clearTimeout(t);
  }, [loadData]);

  async function handleToggleStatus(u) {
    try {
      const res = await apiFetch('pengguna.php', {
        method: 'PUT',
        body: JSON.stringify({ id: u.id, action: 'toggle_status' }),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal mengubah status akun.', 'error');
        return;
      }
      showToast(res.message, 'success');
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function handleResetPassword(e) {
    e.preventDefault();
    if (!resetTarget) return;
    if (newPassword.length < 6) {
      showToast('Password baru minimal 6 karakter.', 'error');
      return;
    }
    setSubmitting(true);
    try {
      const res = await apiFetch('pengguna.php', {
        method: 'PUT',
        body: JSON.stringify({
          id: resetTarget.id,
          action: 'reset_password',
          password_baru: newPassword,
        }),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal mereset password.', 'error');
        return;
      }
      showToast(res.message, 'success', 5500);
      setResetTarget(null);
      setNewPassword('user123');
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setSubmitting(false);
    }
  }

  async function handleDelete() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiFetch(`pengguna.php?id=${deleteTarget.id}`, { method: 'DELETE' });
      if (!res.success) {
        showToast(res.message || 'Gagal menghapus pengguna.', 'error');
        return;
      }
      showToast(res.message, 'success');
      setDeleteTarget(null);
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setDeleting(false);
    }
  }

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Kelola Pengguna</h2>
          <p>Aktifkan/nonaktifkan akun, reset password pengguna, dan pantau aktivitas SPK.</p>
        </div>
        <span className="badge badge-blue" style={{ padding: '7px 12px', fontSize: 13 }}>
          Total {list.length} Akun
        </span>
      </div>

      <div className="card">
        <div className="card-body">
          <div className="filter-bar" style={{ marginBottom: 0 }}>
            <div className="search-box">
              <Search size={16} />
              <input
                type="text"
                className="form-control"
                placeholder="Cari nama atau email pengguna..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <select
              className="form-control"
              style={{ width: 170 }}
              value={roleFilter}
              onChange={(e) => setRoleFilter(e.target.value)}
            >
              <option value="">Semua Peran</option>
              <option value="pengguna">Pengguna</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <Users size={17} /> Daftar Akun Terdaftar
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat daftar pengguna...</p>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Nama &amp; Email</th>
                    <th className="center">Peran</th>
                    <th className="center">Status Akun</th>
                    <th className="center">Status AHP</th>
                    <th className="center">Riwayat</th>
                    <th>Terdaftar</th>
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {list.map((u) => {
                    const isSelf = u.id === currentAdmin?.id;
                    return (
                      <tr key={u.id}>
                        <td>
                          <strong>{u.nama}</strong> {isSelf && <span className="badge badge-blue">Anda</span>}
                          <div style={{ fontSize: 12, color: '#64748b' }}>{u.email}</div>
                        </td>
                        <td className="center">
                          <span className={`badge ${u.role === 'admin' ? 'badge-blue' : 'badge-gray'}`}>
                            {u.role === 'admin' ? 'Admin' : 'Pengguna'}
                          </span>
                        </td>
                        <td className="center">
                          <span className={`badge ${u.status_aktif === 1 ? 'badge-green' : 'badge-red'}`}>
                            {u.status_aktif === 1 ? 'Aktif' : 'Nonaktif'}
                          </span>
                        </td>
                        <td className="center">
                          {u.role === 'admin' ? (
                            <span style={{ color: '#94a3b8' }}>—</span>
                          ) : (
                            <span
                              className={`badge ${
                                u.ahp_status === 'konsisten'
                                  ? 'badge-green'
                                  : u.ahp_status === 'kedaluwarsa'
                                  ? 'badge-amber'
                                  : 'badge-gray'
                              }`}
                            >
                              {u.ahp_status}
                            </span>
                          )}
                        </td>
                        <td className="center">{u.total_perhitungan}×</td>
                        <td style={{ fontSize: 12.5, color: '#64748b' }}>
                          {formatTanggal(u.created_at)}
                        </td>
                        <td className="center">
                          <div style={{ display: 'inline-flex', gap: 6 }}>
                            <button
                              type="button"
                              className="btn btn-xs btn-secondary"
                              disabled={isSelf}
                              onClick={() => handleToggleStatus(u)}
                              title={u.status_aktif === 1 ? 'Nonaktifkan Akun' : 'Aktifkan Akun'}
                            >
                              <Power size={13} /> {u.status_aktif === 1 ? 'Nonaktif' : 'Aktifkan'}
                            </button>
                            <button
                              type="button"
                              className="btn btn-xs btn-secondary"
                              onClick={() => {
                                setResetTarget(u);
                                setNewPassword('user123');
                              }}
                              title="Reset Password"
                            >
                              <KeyRound size={13} /> Reset PW
                            </button>
                            <button
                              type="button"
                              className="btn btn-xs btn-danger-outline"
                              disabled={isSelf}
                              onClick={() => setDeleteTarget(u)}
                              title="Hapus Pengguna"
                            >
                              <Trash2 size={13} />
                            </button>
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>

      {/* Modal Reset Password */}
      {resetTarget && (
        <div className="modal-overlay" onClick={() => setResetTarget(null)}>
          <div className="modal-box" style={{ maxWidth: 440 }} onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Reset Password Pengguna</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setResetTarget(null)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleResetPassword}>
              <div className="modal-body">
                <p style={{ marginBottom: 14, color: '#475569' }}>
                  Atur password baru untuk akun <strong>{resetTarget.nama}</strong> (
                  {resetTarget.email}). Sesi login aktif pengguna tersebut akan otomatis dikeluarkan.
                </p>
                <div className="form-group" style={{ marginBottom: 0 }}>
                  <label>Password Baru</label>
                  <input
                    type="text"
                    className="form-control"
                    value={newPassword}
                    onChange={(e) => setNewPassword(e.target.value)}
                    minLength={6}
                    required
                  />
                  <span className="form-hint">Default cepat: user123 (minimal 6 karakter).</span>
                </div>
              </div>
              <div className="modal-footer">
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setResetTarget(null)}
                >
                  Batal
                </button>
                <button type="submit" className="btn btn-primary" disabled={submitting}>
                  {submitting ? 'Memproses...' : 'Reset Password'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ModalHapus
        open={Boolean(deleteTarget)}
        title="Hapus Akun Pengguna"
        message={`Anda yakin ingin menghapus akun "${deleteTarget?.nama}" (${deleteTarget?.email})? Seluruh data bobot AHP dan riwayat perhitungan milik akun ini juga akan terhapus.`}
        loading={deleting}
        onConfirm={handleDelete}
        onClose={() => setDeleteTarget(null)}
      />
    </div>
  );
}
