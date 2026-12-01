import React, { useCallback, useEffect, useState } from 'react';
import { Plus, Pencil, Trash2, SlidersHorizontal, X, AlertTriangle } from 'lucide-react';
import { apiFetch } from '../../api';
import { useToast } from '../../components/Toast';
import ModalHapus from '../../components/ModalHapus';

const EMPTY_FORM = {
  id: null,
  kode: '',
  nama: '',
  jenis: 'benefit',
  satuan: '',
  keterangan: '',
  status_aktif: 1,
};

export default function KriteriaAdmin() {
  const [list, setList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);
  const { showToast } = useToast();

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiFetch('kriteria.php');
      if (res.success) {
        setList(res.data || []);
      } else {
        showToast(res.message || 'Gagal memuat kriteria.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const aktifCount = list.filter((k) => k.status_aktif === 1).length;

  function openAdd() {
    const nextNum = list.length + 1;
    setForm({ ...EMPTY_FORM, kode: `C${nextNum}` });
    setModalOpen(true);
  }

  function openEdit(k) {
    setForm({
      id: k.id,
      kode: k.kode,
      nama: k.nama,
      jenis: k.jenis,
      satuan: k.satuan,
      keterangan: k.keterangan || '',
      status_aktif: k.status_aktif,
    });
    setModalOpen(true);
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setSaving(true);
    try {
      const isEdit = Boolean(form.id);
      const res = await apiFetch('kriteria.php', {
        method: isEdit ? 'PUT' : 'POST',
        body: JSON.stringify(form),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal menyimpan kriteria.', 'error');
        return;
      }
      showToast(res.message, 'success');
      setModalOpen(false);
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setSaving(false);
    }
  }

  async function handleDelete() {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      const res = await apiFetch(`kriteria.php?id=${deleteTarget.id}`, { method: 'DELETE' });
      if (!res.success) {
        showToast(res.message || 'Gagal menghapus kriteria.', 'error');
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
          <h2>Manajemen Data Kriteria</h2>
          <p>
            Kelola kriteria penilaian smartphone (Benefit / Cost). Sistem wajib memiliki minimal 5
            kriteria aktif.
          </p>
        </div>
        <button type="button" className="btn btn-primary" onClick={openAdd}>
          <Plus size={16} /> Tambah Kriteria
        </button>
      </div>

      <div className="alert alert-info">
        <AlertTriangle size={18} style={{ flexShrink: 0, marginTop: 2 }} />
        <div>
          <strong>Aturan Konsistensi Otomatis:</strong> Setiap penambahan, perubahan jenis
          (Benefit/Cost), atau penonaktifan kriteria aktif akan otomatis menandai bobot AHP semua
          pengguna sebagai <strong>Kedaluwarsa</strong> agar dihitung ulang.
        </div>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <SlidersHorizontal size={17} /> Daftar Kriteria ({list.length} Total • {aktifCount} Aktif)
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat daftar kriteria...</p>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Nama Kriteria</th>
                    <th>Jenis</th>
                    <th>Satuan</th>
                    <th>Keterangan</th>
                    <th className="center">Status</th>
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {list.map((k) => (
                    <tr key={k.id}>
                      <td>
                        <strong>{k.kode}</strong>
                      </td>
                      <td>
                        <strong>{k.nama}</strong>
                      </td>
                      <td>
                        <span
                          className={`badge ${
                            k.jenis === 'benefit' ? 'badge-green' : 'badge-amber'
                          }`}
                        >
                          {k.jenis === 'benefit' ? 'Benefit (↑)' : 'Cost (↓)'}
                        </span>
                      </td>
                      <td>{k.satuan}</td>
                      <td style={{ maxWidth: 320, color: '#475569', fontSize: 13 }}>
                        {k.keterangan || '-'}
                      </td>
                      <td className="center">
                        <span
                          className={`badge ${k.status_aktif === 1 ? 'badge-blue' : 'badge-gray'}`}
                        >
                          {k.status_aktif === 1 ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </td>
                      <td className="center">
                        <div style={{ display: 'inline-flex', gap: 6 }}>
                          <button
                            type="button"
                            className="btn btn-xs btn-secondary"
                            onClick={() => openEdit(k)}
                          >
                            <Pencil size={13} /> Edit
                          </button>
                          <button
                            type="button"
                            className="btn btn-xs btn-danger-outline"
                            onClick={() => setDeleteTarget(k)}
                          >
                            <Trash2 size={13} /> Hapus
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      </div>

      {/* Modal Tambah / Edit Kriteria */}
      {modalOpen && (
        <div className="modal-overlay" onClick={() => setModalOpen(false)}>
          <div className="modal-box" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>{form.id ? 'Edit Data Kriteria' : 'Tambah Kriteria Baru'}</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setModalOpen(false)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleSubmit}>
              <div className="modal-body">
                <div className="grid-2">
                  <div className="form-group">
                    <label>Kode Kriteria</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Contoh: C7"
                      value={form.kode}
                      onChange={(e) => setForm({ ...form, kode: e.target.value.toUpperCase() })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Jenis Kriteria</label>
                    <select
                      className="form-control"
                      value={form.jenis}
                      onChange={(e) => setForm({ ...form, jenis: e.target.value })}
                    >
                      <option value="benefit">Benefit (Semakin besar semakin baik)</option>
                      <option value="cost">Cost (Semakin kecil semakin baik)</option>
                    </select>
                  </div>
                </div>

                <div className="grid-2">
                  <div className="form-group">
                    <label>Nama Kriteria</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Contoh: Refresh Rate Layar"
                      value={form.nama}
                      onChange={(e) => setForm({ ...form, nama: e.target.value })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Satuan</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Contoh: Hz / GB / Rupiah"
                      value={form.satuan}
                      onChange={(e) => setForm({ ...form, satuan: e.target.value })}
                      required
                    />
                  </div>
                </div>

                <div className="form-group">
                  <label>Keterangan</label>
                  <textarea
                    className="form-control"
                    rows={3}
                    placeholder="Penjelasan singkat kriteria..."
                    value={form.keterangan}
                    onChange={(e) => setForm({ ...form, keterangan: e.target.value })}
                  />
                </div>

                <div className="form-group" style={{ marginBottom: 0 }}>
                  <label>Status Aktif</label>
                  <select
                    className="form-control"
                    value={form.status_aktif}
                    onChange={(e) => setForm({ ...form, status_aktif: Number(e.target.value) })}
                  >
                    <option value={1}>Aktif (Dipakai dalam AHP & TOPSIS)</option>
                    <option value={0}>Nonaktif (Soft Delete / Disembunyikan)</option>
                  </select>
                </div>
              </div>
              <div className="modal-footer">
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setModalOpen(false)}
                >
                  Batal
                </button>
                <button type="submit" className="btn btn-primary" disabled={saving}>
                  {saving ? 'Menyimpan...' : 'Simpan Kriteria'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ModalHapus
        open={Boolean(deleteTarget)}
        title="Hapus / Nonaktifkan Kriteria"
        message={`Anda yakin ingin menghapus kriteria "${deleteTarget?.kode} - ${deleteTarget?.nama}"? Jika sudah pernah dipakai pada data/riwayat, kriteria akan otomatis dinonaktifkan (soft delete) agar riwayat tidak rusak.`}
        confirmText="Ya, Proses"
        loading={deleting}
        onConfirm={handleDelete}
        onClose={() => setDeleteTarget(null)}
      />
    </div>
  );
}
