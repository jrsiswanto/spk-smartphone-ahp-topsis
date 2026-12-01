import React, { useCallback, useEffect, useState } from 'react';
import {
  Plus,
  Pencil,
  Trash2,
  Upload,
  Download,
  Search,
  Smartphone,
  X,
  CheckCircle2,
  AlertCircle,
} from 'lucide-react';
import { apiFetch, downloadCsv, formatRupiah } from '../../api';
import { useToast } from '../../components/Toast';
import ModalHapus from '../../components/ModalHapus';

const EMPTY_FORM = {
  id: null,
  kode: '',
  merek: '',
  model: '',
  chipset: '',
  tahun_rilis: 2024,
  status_aktif: 1,
  nilai: {},
};

export default function SmartphoneAdmin() {
  const [items, setItems] = useState([]);
  const [kriteria, setKriteria] = useState([]);
  const [merekList, setMerekList] = useState([]);
  const [search, setSearch] = useState('');
  const [merekFilter, setMerekFilter] = useState('');
  const [loading, setLoading] = useState(true);

  // Modal Tambah/Edit
  const [modalOpen, setModalOpen] = useState(false);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);

  // Modal Import CSV
  const [importOpen, setImportOpen] = useState(false);
  const [csvFile, setCsvFile] = useState(null);
  const [importing, setImporting] = useState(false);
  const [importReport, setImportReport] = useState(null);

  // Modal Hapus
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const { showToast } = useToast();

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (search.trim()) params.append('search', search.trim());
      if (merekFilter) params.append('merek', merekFilter);

      const res = await apiFetch(`smartphone.php?${params.toString()}`);
      if (res.success) {
        setItems(res.data.items || []);
        setKriteria(res.data.kriteria || []);
        setMerekList(res.data.merek_list || []);
      } else {
        showToast(res.message || 'Gagal memuat data smartphone.', 'error');
      }
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [search, merekFilter, showToast]);

  useEffect(() => {
    const t = setTimeout(loadData, 200);
    return () => clearTimeout(t);
  }, [loadData]);

  function openAdd() {
    const nextNum = items.length + 1;
    setForm({
      ...EMPTY_FORM,
      kode: `A${String(nextNum).padStart(2, '0')}`,
      nilai: {},
    });
    setModalOpen(true);
  }

  function openEdit(hp) {
    setForm({
      id: hp.id,
      kode: hp.kode,
      merek: hp.merek,
      model: hp.model,
      chipset: hp.chipset,
      tahun_rilis: hp.tahun_rilis,
      status_aktif: hp.status_aktif,
      nilai: { ...(hp.nilai || {}) },
    });
    setModalOpen(true);
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setSaving(true);
    try {
      const isEdit = Boolean(form.id);
      const res = await apiFetch('smartphone.php', {
        method: isEdit ? 'PUT' : 'POST',
        body: JSON.stringify(form),
      });
      if (!res.success) {
        showToast(res.message || 'Gagal menyimpan smartphone.', 'error');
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
      const res = await apiFetch(`smartphone.php?id=${deleteTarget.id}`, { method: 'DELETE' });
      if (!res.success) {
        showToast(res.message || 'Gagal menghapus smartphone.', 'error');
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

  async function handleDownloadTemplate() {
    try {
      await downloadCsv('smartphone.php?action=template_csv', 'template_import_smartphone.csv');
      showToast('Template CSV smartphone berhasil diunduh.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function handleImportCsv(e) {
    e.preventDefault();
    if (!csvFile) {
      showToast('Pilih file .csv terlebih dahulu.', 'error');
      return;
    }
    setImporting(true);
    setImportReport(null);
    try {
      const fd = new FormData();
      fd.append('file', csvFile);
      const res = await apiFetch('smartphone.php?action=import_csv', {
        method: 'POST',
        body: fd,
      });
      if (!res.success) {
        showToast(res.message || 'Gagal mengimpor CSV.', 'error');
        return;
      }
      setImportReport(res.data);
      showToast(res.message, 'success');
      loadData();
    } catch (err) {
      showToast(err.message, 'error');
    } finally {
      setImporting(false);
    }
  }

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Manajemen Data Smartphone</h2>
          <p>Kelola alternatif smartphone (A01–A50+), tambah satuan, atau import massal dari CSV.</p>
        </div>
        <div className="page-actions">
          <button
            type="button"
            className="btn btn-secondary"
            onClick={() => {
              setImportReport(null);
              setCsvFile(null);
              setImportOpen(true);
            }}
          >
            <Upload size={15} /> Import CSV
          </button>
          <button type="button" className="btn btn-primary" onClick={openAdd}>
            <Plus size={15} /> Tambah Smartphone
          </button>
        </div>
      </div>

      <div className="card">
        <div className="card-body">
          <div className="filter-bar" style={{ marginBottom: 0 }}>
            <div className="search-box">
              <Search size={16} />
              <input
                type="text"
                className="form-control"
                placeholder="Cari kode, merek, model, atau chipset..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <select
              className="form-control"
              style={{ width: 180 }}
              value={merekFilter}
              onChange={(e) => setMerekFilter(e.target.value)}
            >
              <option value="">Semua Merek</option>
              {merekList.map((m) => (
                <option key={m} value={m}>
                  {m}
                </option>
              ))}
            </select>
            <span className="badge badge-blue" style={{ padding: '7px 12px' }}>
              {items.length} Data
            </span>
          </div>
        </div>
      </div>

      <div className="card">
        <div className="card-header">
          <h3>
            <Smartphone size={17} /> Daftar Alternatif Smartphone
          </h3>
        </div>
        <div className="card-body" style={{ padding: 0 }}>
          {loading ? (
            <div className="empty-state">
              <div className="spinner" />
              <p>Memuat data smartphone...</p>
            </div>
          ) : items.length === 0 ? (
            <div className="empty-state">
              <p>Tidak ada smartphone yang cocok dengan pencarian.</p>
            </div>
          ) : (
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Merek</th>
                    <th>Model</th>
                    <th>Chipset</th>
                    <th className="center">Tahun</th>
                    <th className="num">Harga (C1)</th>
                    <th className="center">Status</th>
                    <th className="center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((hp) => (
                    <tr key={hp.id}>
                      <td>
                        <strong>{hp.kode}</strong>
                      </td>
                      <td>{hp.merek}</td>
                      <td>
                        <strong>{hp.model}</strong>
                      </td>
                      <td>{hp.chipset}</td>
                      <td className="center">{hp.tahun_rilis}</td>
                      <td className="num">{formatRupiah(hp.nilai_by_kode?.C1)}</td>
                      <td className="center">
                        <span
                          className={`badge ${hp.status_aktif === 1 ? 'badge-green' : 'badge-gray'}`}
                        >
                          {hp.status_aktif === 1 ? 'Aktif' : 'Nonaktif'}
                        </span>
                      </td>
                      <td className="center">
                        <div style={{ display: 'inline-flex', gap: 6 }}>
                          <button
                            type="button"
                            className="btn btn-xs btn-secondary"
                            onClick={() => openEdit(hp)}
                          >
                            <Pencil size={13} /> Edit
                          </button>
                          <button
                            type="button"
                            className="btn btn-xs btn-danger-outline"
                            onClick={() => setDeleteTarget(hp)}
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

      {/* Modal Tambah / Edit Smartphone */}
      {modalOpen && (
        <div className="modal-overlay" onClick={() => setModalOpen(false)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>{form.id ? `Edit Smartphone (${form.kode})` : 'Tambah Smartphone Baru'}</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setModalOpen(false)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleSubmit}>
              <div className="modal-body">
                <div className="grid-3">
                  <div className="form-group">
                    <label>Kode</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="A51"
                      value={form.kode}
                      onChange={(e) => setForm({ ...form, kode: e.target.value.toUpperCase() })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Merek</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Samsung / Apple / Xiaomi"
                      value={form.merek}
                      onChange={(e) => setForm({ ...form, merek: e.target.value })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Tahun Rilis</label>
                    <input
                      type="number"
                      className="form-control"
                      min="2000"
                      max="2100"
                      value={form.tahun_rilis}
                      onChange={(e) => setForm({ ...form, tahun_rilis: Number(e.target.value) })}
                      required
                    />
                  </div>
                </div>

                <div className="grid-2">
                  <div className="form-group">
                    <label>Model Smartphone</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Galaxy S25 256GB"
                      value={form.model}
                      onChange={(e) => setForm({ ...form, model: e.target.value })}
                      required
                    />
                  </div>
                  <div className="form-group">
                    <label>Chipset</label>
                    <input
                      type="text"
                      className="form-control"
                      placeholder="Snapdragon 8 Elite"
                      value={form.chipset}
                      onChange={(e) => setForm({ ...form, chipset: e.target.value })}
                      required
                    />
                  </div>
                </div>

                <div className="form-group">
                  <label>Status Aktif</label>
                  <select
                    className="form-control"
                    value={form.status_aktif}
                    onChange={(e) => setForm({ ...form, status_aktif: Number(e.target.value) })}
                  >
                    <option value={1}>Aktif</option>
                    <option value={0}>Nonaktif (Soft Delete)</option>
                  </select>
                </div>

                <hr style={{ border: 0, borderTop: '1px solid #e2e8f0', margin: '14px 0' }} />
                <div style={{ fontWeight: 700, marginBottom: 10 }}>
                  Nilai Spesifikasi Kriteria (Opsional, dapat diubah di menu Matriks Nilai)
                </div>

                <div className="grid-3">
                  {kriteria.map((k) => (
                    <div className="form-group" key={k.id}>
                      <label>
                        {k.kode} — {k.nama} ({k.satuan})
                      </label>
                      <input
                        type="number"
                        step="any"
                        min="0"
                        className="form-control"
                        placeholder={`Nilai ${k.satuan}`}
                        value={form.nilai?.[k.id] ?? ''}
                        onChange={(e) =>
                          setForm({
                            ...form,
                            nilai: { ...form.nilai, [k.id]: e.target.value },
                          })
                        }
                      />
                    </div>
                  ))}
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
                  {saving ? 'Menyimpan...' : 'Simpan Smartphone'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Import CSV Massal */}
      {importOpen && (
        <div className="modal-overlay" onClick={() => setImportOpen(false)}>
          <div className="modal-box modal-lg" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Import Massal Smartphone via CSV</h3>
              <button className="btn btn-xs btn-secondary" onClick={() => setImportOpen(false)}>
                <X size={15} />
              </button>
            </div>
            <form onSubmit={handleImportCsv}>
              <div className="modal-body">
                <div className="alert alert-info">
                  <div>
                    Gunakan file <code>.csv</code> dengan header wajib:{' '}
                    <code>kode,merek,model,chipset,tahun_rilis</code> serta opsional kode kriteria (
                    <code>{kriteria.map((k) => k.kode).join(',')}</code>). Baris duplikat atau tidak
                    valid akan otomatis dilewati dan dilaporkan.
                  </div>
                </div>

                <div style={{ marginBottom: 16 }}>
                  <button
                    type="button"
                    className="btn btn-sm btn-secondary"
                    onClick={handleDownloadTemplate}
                  >
                    <Download size={14} /> Unduh Template CSV Smartphone
                  </button>
                </div>

                <div className="form-group">
                  <label>Pilih File CSV</label>
                  <input
                    type="file"
                    accept=".csv,text/csv"
                    className="form-control"
                    onChange={(e) => setCsvFile(e.target.files?.[0] || null)}
                    required
                  />
                </div>

                {importReport && (
                  <div style={{ marginTop: 16 }}>
                    <div
                      className={`alert ${
                        importReport.gagal === 0 ? 'alert-success' : 'alert-warning'
                      }`}
                    >
                      {importReport.gagal === 0 ? (
                        <CheckCircle2 size={18} />
                      ) : (
                        <AlertCircle size={18} />
                      )}
                      <div>
                        <strong>Laporan Import CSV:</strong> Total {importReport.total_baris} baris
                        • Berhasil: <strong>{importReport.berhasil}</strong> • Gagal:{' '}
                        <strong>{importReport.gagal}</strong>
                      </div>
                    </div>

                    {importReport.detail_gagal?.length > 0 && (
                      <div className="table-wrap" style={{ maxHeight: 220, overflowY: 'auto' }}>
                        <table className="data-table">
                          <thead>
                            <tr>
                              <th>Baris</th>
                              <th>Kode</th>
                              <th>Alasan Gagal</th>
                            </tr>
                          </thead>
                          <tbody>
                            {importReport.detail_gagal.map((g, idx) => (
                              <tr key={idx}>
                                <td>#{g.baris}</td>
                                <td>
                                  <strong>{g.kode}</strong>
                                </td>
                                <td style={{ color: '#b91c1c' }}>{g.alasan}</td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    )}
                  </div>
                )}
              </div>
              <div className="modal-footer">
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setImportOpen(false)}
                >
                  Tutup
                </button>
                <button type="submit" className="btn btn-primary" disabled={importing}>
                  <Upload size={15} /> {importing ? 'Mengimpor...' : 'Jalankan Import CSV'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <ModalHapus
        open={Boolean(deleteTarget)}
        title="Hapus / Nonaktifkan Smartphone"
        message={`Anda yakin ingin menghapus smartphone "${deleteTarget?.kode} - ${deleteTarget?.merek} ${deleteTarget?.model}"? Jika sudah pernah dipakai pada riwayat perhitungan, data akan dinonaktifkan (soft delete).`}
        confirmText="Ya, Proses"
        loading={deleting}
        onConfirm={handleDelete}
        onClose={() => setDeleteTarget(null)}
      />
    </div>
  );
}
